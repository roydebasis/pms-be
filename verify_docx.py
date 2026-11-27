"""Verify that the generated .docx preserves all Markdown source content."""
import html
import re
import sys
import zipfile
from xml.etree import ElementTree as ET

SRC = r"D:\Projects\HERD\zoniq\reports\Bangladesh software employer benefits guide.md"
DOCX = r"D:\Bangladesh software employer benefits guide.docx"
W = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"
R = "{http://schemas.openxmlformats.org/officeDocument/2006/relationships}"


def norm(s):
    return re.sub(r"\s+", " ", s).strip()


def md_units(md):
    """Return every textual unit from the Markdown (headings, paragraphs, cells)."""
    units = []
    for line in md.replace("\r\n", "\n").split("\n"):
        line = line.strip()
        if not line:
            continue
        if re.match(r"^#{1,6}\s+", line):
            line = re.sub(r"^#{1,6}\s+", "", line)
        if line.startswith("|"):
            cells = line.strip("|").split("|")
            for c in cells:
                c = c.strip()
                if not re.match(r"^:?-{3,}:?$", c):
                    units.append(("cell", c))
            continue
        units.append(("para", line))
    return units


def strip_md(s):
    s = re.sub(r"\*\*(.+?)\*\*", r"\1", s)
    s = re.sub(r"(?<!\*)\*([^*]+?)\*(?!\*)", r"\1", s)
    s = re.sub(r"`([^`]+)`", r"\1", s)
    s = re.sub(r"\[([^\]]+)\]\(https?://[^)\s]+\)", r"\1", s)
    return norm(s)


with zipfile.ZipFile(DOCX) as z:
    bad = z.testzip()
    if bad:
        print("ZIP ERROR:", bad)
        sys.exit(1)
    xml = z.read("word/document.xml")
    rels = z.read("word/_rels/document.xml.rels").decode("utf-8")

root = ET.fromstring(xml)

# Extract text grouped by paragraph.
paras = []
for p in root.iter(W + "p"):
    txt = "".join(t.text or "" for t in p.iter(W + "t"))
    if txt.strip():
        paras.append(norm(txt))
alltext = norm(" ".join(paras))

md = open(SRC, encoding="utf-8").read()
units = md_units(md)

missing = []
for kind, raw in units:
    plain = strip_md(raw)
    if len(plain) < 4:
        continue
    if plain not in alltext:
        missing.append((kind, plain[:180]))

# Every source URL must be present either as readable text (bare URLs) or
# as a clickable external relationship target (Markdown link destinations).
urls = re.findall(r"https?://[^\s)\]]+", md)
rels_text = html.unescape(rels)
missing_urls = []
for u in set(urls):
    u = u.rstrip(".,;:!?")
    if u and u not in alltext and u not in rels_text:
        missing_urls.append(u)

hyperlinks = sum(1 for _ in root.iter(W + "hyperlink"))
rels_links = len(re.findall(r'TargetMode="External"', rels))
tables = sum(1 for _ in root.iter(W + "tbl"))
sections = sum(1 for _ in root.iter(W + "sectPr"))

print(f"ZIP: valid; entries OK")
print(f"Source units checked: {len(units)}")
print(f"Missing text units: {len(missing)}")
for k, t in missing[:25]:
    print(f"  [{k}] {t}")
print(f"Unique source URLs: {len(set(urls))}; missing from doc text: {len(missing_urls)}")
for u in missing_urls[:15]:
    print("  ", u)
print(f"Tables in docx: {tables}")
print(f"Hyperlink elements: {hyperlinks}; external relationship targets: {rels_links}")
print(f"Section properties: {sections}")
print(f"Document text characters: {len(alltext)}")

if missing or missing_urls:
    sys.exit(2)
print("CONTENT CHECK: PASS")
