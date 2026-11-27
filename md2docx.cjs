/**
 * Convert the Bangladesh software employer benefits Markdown report into a
 * professionally formatted Word document using docx-js.
 *
 * Reads the Markdown from disk (no content is transcribed or summarized),
 * maps headings to styled Heading levels, tables to real Word tables,
 * Markdown links and bare URLs to clickable hyperlinks, and uses landscape
 * sections for the wide employer-ranking tables.
 */
const fs = require("fs");
const {
  Document,
  Packer,
  Paragraph,
  TextRun,
  ExternalHyperlink,
  Table,
  TableRow,
  TableCell,
  WidthType,
  ShadingType,
  BorderStyle,
  AlignmentType,
  HeadingLevel,
  LevelFormat,
  PageOrientation,
  PageNumber,
  Footer,
  UnderlineType,
  VerticalAlign,
} = require("docx");

const SRC =
  "D:\\Projects\\HERD\\zoniq\\reports\\Bangladesh software employer benefits guide.md";
const OUT = "D:\\Bangladesh software employer benefits guide.docx";

/* ------------------------------------------------------------------ */
/* Markdown parsing                                                     */
/* ------------------------------------------------------------------ */

function parseBlocks(markdown) {
  const lines = markdown.replace(/\r\n?/g, "\n").split("\n");
  const blocks = [];
  let i = 0;

  const isHeading = (l) => /^#{1,6}\s+/.test(l);
  const isTable = (l) => /^\s*\|/.test(l);
  const isList = (l) => /^\s*(?:[-*+]|\d+\.)\s+/.test(l);

  while (i < lines.length) {
    const line = lines[i];
    if (line.trim() === "") {
      i++;
      continue;
    }

    if (isHeading(line)) {
      const m = line.match(/^(#{1,6})\s+(.*)$/);
      blocks.push({ type: "heading", level: m[1].length, text: m[2].trim() });
      i++;
      continue;
    }

    if (isTable(line)) {
      const raw = [];
      while (i < lines.length && isTable(lines[i])) {
        raw.push(lines[i]);
        i++;
      }
      blocks.push({ type: "table", raw });
      continue;
    }

    if (isList(line)) {
      const items = [];
      while (i < lines.length && isList(lines[i])) {
        const m = lines[i].match(/^\s*(?:([-*+])|(\d+\.))\s+(.*)$/);
        items.push({
          ordered: Boolean(m[2]),
          text: m[3].trim(),
        });
        i++;
      }
      blocks.push({ type: "list", items });
      continue;
    }

    // Ordinary paragraph: join consecutive, non-empty, non-special lines.
    const parts = [];
    while (
      i < lines.length &&
      lines[i].trim() !== "" &&
      !isHeading(lines[i]) &&
      !isTable(lines[i]) &&
      !isList(lines[i])
    ) {
      parts.push(lines[i].trim());
      i++;
    }
    blocks.push({ type: "paragraph", text: parts.join(" ") });
  }

  return blocks;
}

function parseTable(raw) {
  const rows = raw.map((line) =>
    line
      .trim()
      .replace(/^\|/, "")
      .replace(/\|$/, "")
      .split("|")
      .map((cell) => cell.trim())
  );
  const isSep = (row) => row.length && row.every((c) => /^:?-{3,}:?$/.test(c));
  const header = rows[0] || [];
  const data = rows.slice(1).filter((row) => !isSep(row));
  return { header, data, numCols: header.length };
}

/* ------------------------------------------------------------------ */
/* Inline Markdown -> docx runs                                         */
/* ------------------------------------------------------------------ */

// Order matters: bold, italic, inline code, [label](url), bare URL.
const INLINE_RE =
  /(\*\*([^*]+)\*\*)|(\*([^*]+)\*)|(`([^`]+)`)|(\[([^\]]+)\]\((https?:\/\/[^)\s]+)\))|(https?:\/\/[^\s)]+)/g;

function cleanText(s) {
  return String(s).replace(/\r?\n/g, " ").replace(/\s+/g, " ");
}

function makeTextRun(text, opts, extra = {}) {
  const cfg = {
    text: cleanText(text),
    ...(opts.size ? { size: opts.size } : {}),
    ...(opts.color ? { color: opts.color } : {}),
    ...(opts.bold ? { bold: true } : {}),
    ...(opts.italics ? { italics: true } : {}),
    ...extra,
  };
  return new TextRun(cfg);
}

function makeLink(display, url, opts) {
  return new ExternalHyperlink({
    link: url,
    children: [
      new TextRun({
        text: cleanText(display),
        ...(opts.size ? { size: opts.size } : {}),
        color: "0563C1",
        underline: { type: UnderlineType.SINGLE },
        style: "Hyperlink",
      }),
    ],
  });
}

function inlineRuns(text, opts = {}) {
  const runs = [];
  const re = new RegExp(INLINE_RE.source, "g");
  let last = 0;
  let m;

  while ((m = re.exec(text)) !== null) {
    if (m.index > last) {
      runs.push(makeTextRun(text.slice(last, m.index), opts));
    }

    if (m[1]) {
      runs.push(makeTextRun(m[2], opts, { bold: true }));
    } else if (m[3]) {
      runs.push(makeTextRun(m[4], opts, { italics: true }));
    } else if (m[5]) {
      runs.push(
        makeTextRun(m[6], opts, {
          font: "Consolas",
          shading: { type: ShadingType.CLEAR, fill: "EDF1F7" },
        })
      );
    } else if (m[7]) {
      runs.push(makeLink(m[8], m[9], opts));
    } else if (m[10]) {
      // Bare URL: keep the URL readable and clickable, but strip trailing
      // sentence punctuation out of the hyperlink target and re-emit it.
      const raw = m[10];
      const url = raw.replace(/[.,;:!?]+$/, "");
      const tail = raw.slice(url.length);
      runs.push(makeLink(url, url, opts));
      if (tail) runs.push(makeTextRun(tail, opts));
    }

    last = re.lastIndex;
  }

  if (last < text.length) {
    runs.push(makeTextRun(text.slice(last), opts));
  }
  if (runs.length === 0) {
    runs.push(makeTextRun("", opts));
  }
  return runs;
}

/* ------------------------------------------------------------------ */
/* Table widths                                                         */
/* ------------------------------------------------------------------ */

// Landscape usable width: 15840 - 2*1080 = 13680 dxa.
// Portrait usable width:  12240 - 2*1080 = 10080 dxa.
const PORTRAIT_WIDTH = 10080;
const LANDSCAPE_WIDTH = 13680;

const WIDE_PROFILES = {
  9: [480, 1180, 1300, 1850, 1600, 2050, 2350, 1150, 1720], // sum 13680
  8: [480, 1100, 2200, 1900, 2200, 2000, 1400, 2400], // sum 13680
};
const SALARY_PROFILE = [1500, 2300, 2500, 2200, 1580]; // sum 10080

function pickWidths(numCols) {
  if (numCols === 9) return WIDE_PROFILES[9];
  if (numCols === 8) return WIDE_PROFILES[8];
  if (numCols === 5) return SALARY_PROFILE;

  // Generic fallback: distribute the landscape width evenly.
  const base = Math.floor(LANDSCAPE_WIDTH / numCols);
  const widths = new Array(numCols).fill(base);
  widths[numCols - 1] += LANDSCAPE_WIDTH - base * numCols;
  return widths;
}

/* ------------------------------------------------------------------ */
/* Block builders                                                       */
/* ------------------------------------------------------------------ */

const CELL_BORDERS = {
  top: { style: BorderStyle.SINGLE, size: 2, color: "D6DEEB" },
  bottom: { style: BorderStyle.SINGLE, size: 2, color: "D6DEEB" },
  left: { style: BorderStyle.SINGLE, size: 2, color: "D6DEEB" },
  right: { style: BorderStyle.SINGLE, size: 2, color: "D6DEEB" },
};

function buildTable(block) {
  const { header, data, numCols } = parseTable(block.raw);
  const widths = pickWidths(numCols);
  const totalWidth = widths.reduce((a, b) => a + b, 0);

  const makeCell = (text, index, isHeader, rowIndex) =>
    new TableCell({
      width: { size: widths[index], type: WidthType.DXA },
      shading: {
        type: ShadingType.CLEAR,
        fill: isHeader
          ? "1F3864"
          : rowIndex % 2 === 0
            ? "FFFFFF"
            : "F3F6FB",
      },
      margins: { top: 70, bottom: 70, left: 90, right: 90 },
      verticalAlign: VerticalAlign.CENTER,
      borders: CELL_BORDERS,
      children: [
        new Paragraph({
          spacing: { before: 0, after: 0, line: 240 },
          alignment: isHeader ? AlignmentType.CENTER : AlignmentType.LEFT,
          children: inlineRuns(text, {
            size: isHeader ? 17 : 16,
            color: isHeader ? "FFFFFF" : "1F2933",
            bold: isHeader,
          }),
        }),
      ],
    });

  const headerRow = new TableRow({
    tableHeader: true,
    cantSplit: true,
    children: header.map((cell, idx) => makeCell(cell, idx, true, 0)),
  });

  const bodyRows = data.map(
    (row, rowIndex) =>
      new TableRow({
        cantSplit: false,
        children: widths.map((_, idx) =>
          makeCell(row[idx] === undefined ? "" : row[idx], idx, false, rowIndex)
        ),
      })
  );

  return new Table({
    width: { size: totalWidth, type: WidthType.DXA },
    columnWidths: widths,
    rows: [headerRow, ...bodyRows],
  });
}

function buildBlock(block) {
  if (block.type === "table") {
    return buildTable(block);
  }

  if (block.type === "heading") {
    const level = Math.min(block.level, 3);
    const headingLevel =
      level === 1
        ? HeadingLevel.HEADING_1
        : level === 2
          ? HeadingLevel.HEADING_2
          : HeadingLevel.HEADING_3;
    return new Paragraph({
      heading: headingLevel,
      ...(level === 1
        ? {
            alignment: AlignmentType.CENTER,
            border: {
              bottom: {
                style: BorderStyle.SINGLE,
                size: 12,
                color: "2E75B6",
                space: 8,
              },
            },
          }
        : {}),
      // No explicit run size here: let the styled Heading level supply it.
      children: inlineRuns(block.text),
    });
  }

  if (block.type === "list") {
    return block.items.map(
      (item) =>
        new Paragraph({
          numbering: {
            reference: item.ordered ? "ordered-list" : "bullet-list",
            level: 0,
          },
          spacing: { after: 80 },
          children: inlineRuns(item.text),
        })
    );
  }

  // Default: body paragraph.
  return new Paragraph({
    spacing: { after: 160, line: 288 },
    alignment: AlignmentType.JUSTIFIED,
    children: inlineRuns(block.text),
  });
}

/* ------------------------------------------------------------------ */
/* Document assembly                                                    */
/* ------------------------------------------------------------------ */

const MARGINS = {
  top: 1080,
  bottom: 1080,
  left: 1080,
  right: 1080,
  header: 540,
  footer: 540,
};

const PORTRAIT_PROPERTIES = {
  page: {
    size: { width: 12240, height: 15840 },
    margin: MARGINS,
  },
};

const LANDSCAPE_PROPERTIES = {
  page: {
    size: {
      width: 12240,
      height: 15840,
      orientation: PageOrientation.LANDSCAPE,
    },
    margin: MARGINS,
  },
};

function makeFooter() {
  return new Footer({
    children: [
      new Paragraph({
        alignment: AlignmentType.CENTER,
        border: {
          top: { style: BorderStyle.SINGLE, size: 4, color: "D6DEEB", space: 6 },
        },
        children: [
          new TextRun({
            text: "Bangladesh Software Employer Benefits Guide  |  Page ",
            size: 16,
            color: "6B7280",
          }),
          new TextRun({
            children: [PageNumber.CURRENT],
            size: 16,
            color: "6B7280",
          }),
        ],
      }),
    ],
  });
}

function buildSections(blocks) {
  const sections = [];
  const footer = makeFooter();
  let portraitChildren = [];

  const flushPortrait = () => {
    if (portraitChildren.length) {
      sections.push({
        properties: PORTRAIT_PROPERTIES,
        footers: { default: footer },
        children: portraitChildren,
      });
      portraitChildren = [];
    }
  };

  for (const block of blocks) {
    if (block.type === "table" && parseTable(block.raw).numCols >= 8) {
      // Wide ranking tables get a full landscape section for readability.
      flushPortrait();
      sections.push({
        properties: LANDSCAPE_PROPERTIES,
        footers: { default: footer },
        children: [buildTable(block)],
      });
      continue;
    }

    const built = buildBlock(block);
    if (Array.isArray(built)) {
      portraitChildren.push(...built);
    } else {
      portraitChildren.push(built);
    }
  }

  flushPortrait();
  return sections;
}

function main() {
  const markdown = fs.readFileSync(SRC, "utf8");
  const blocks = parseBlocks(markdown);
  const sections = buildSections(blocks);

  const doc = new Document({
    creator: "Research",
    title: "Ranking Bangladesh's Top-Paying Software Employers",
    subject: "Bangladesh software employer benefits guide",
    description:
      "Ranked guide to pay, benefits and work models at software employers in Bangladesh.",
    styles: {
      default: {
        document: {
          run: { font: "Calibri", size: 21, color: "1F2933" },
          paragraph: { spacing: { after: 160, line: 288 } },
        },
        title: {
          run: {
            font: "Calibri",
            size: 36,
            bold: true,
            color: "1F3864",
          },
          paragraph: {
            alignment: AlignmentType.CENTER,
            spacing: { before: 240, after: 360 },
            keepNext: true,
          },
        },
        heading1: {
          run: {
            font: "Calibri",
            size: 36,
            bold: true,
            color: "1F3864",
          },
          paragraph: {
            alignment: AlignmentType.CENTER,
            spacing: { before: 240, after: 360 },
            keepNext: true,
          },
        },
        heading2: {
          run: {
            font: "Calibri",
            size: 28,
            bold: true,
            color: "1F3864",
          },
          paragraph: {
            spacing: { before: 320, after: 160 },
            keepNext: true,
          },
        },
        heading3: {
          run: {
            font: "Calibri",
            size: 24,
            bold: true,
            color: "2E75B6",
          },
          paragraph: {
            spacing: { before: 240, after: 120 },
            keepNext: true,
          },
        },
        hyperlink: {
          run: {
            color: "0563C1",
            underline: { type: UnderlineType.SINGLE },
          },
        },
      },
    },
    numbering: {
      config: [
        {
          reference: "bullet-list",
          levels: [
            {
              level: 0,
              format: LevelFormat.BULLET,
              text: "\u2022",
              alignment: AlignmentType.LEFT,
              style: {
                paragraph: { indent: { left: 720, hanging: 360 } },
              },
            },
          ],
        },
        {
          reference: "ordered-list",
          levels: [
            {
              level: 0,
              format: LevelFormat.DECIMAL,
              text: "%1.",
              alignment: AlignmentType.LEFT,
              style: {
                paragraph: { indent: { left: 720, hanging: 360 } },
              },
            },
          ],
        },
      ],
    },
    sections,
  });

  Packer.toBuffer(doc).then((buffer) => {
    fs.writeFileSync(OUT, buffer);
    console.log(`WROTE ${OUT}`);
    console.log(`BYTES ${buffer.length}`);
    console.log(
      `BLOCKS ${blocks.length} (tables: ${blocks.filter((b) => b.type === "table").length}, ` +
        `headings: ${blocks.filter((b) => b.type === "heading").length}, ` +
        `paragraphs: ${blocks.filter((b) => b.type === "paragraph").length})`
    );
    console.log(`SECTIONS ${sections.length}`);
  });
}

main();
