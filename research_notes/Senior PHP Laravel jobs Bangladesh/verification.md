# Focused Fact-Check: Senior PHP/Laravel/Node Backend Roles — Bangladesh (as of Mon 23 Nov 2026)

Scope: resolve posting-date conflicts and confirm open/closed status for specific listings; verify whether any genuinely new (22–23 Nov 2026) BDJobs postings exist. Labels used throughout: **VERIFIED** = confirmed by direct fetch of the cited page with exact quote; **UNAVAILABLE** = could not confirm from primary source.

---

## 1. FIELD NATION — "Senior Software Engineer (Backend), Engineering Enablement" (Uttara Dhaka, BDT 160,000–210,000/mo)

### Takeaway
**CLOSED / REMOVED — VERIFIED.** The original LinkedIn job (ID 4469861844) no longer resolves (404), the primary Lever application page now 404s, and two independent job boards state it was removed / is no longer accepting applications. The role was originally posted around **late September 2026**, not November 2026. The "2 months ago" / "Published 2026-11-06" / "Published 2026-11-18" figures are aggregator display or re-index artifacts, not the original posting date.

### Cited Findings
- **VERIFIED — role content matches the candidate.** Lever cached listing: "Build & Enhance APIs: Design, develop, and maintain clean, scalable, and secure RESTful APIs using JavaScript/TypeScript, Node.js , NestJs, and PHP"; "Experience: A minimum of 5+ years of professional experience in backend software development"; "Office Location: Uttara 12, Dhaka, Bangladesh"; "Work Type: Hybrid - 2 days in offcie, 3 days work from home (Weekly)"; "Salary Range BDT 160,000 - 210,000 (Monthly)" — [Lever (cached search result)](https://jobs.lever.co/fieldnation/94317f82-7c46-4ea0-89fe-3d2d25671140)
- **VERIFIED — exact date text on Niyog page:** "This job post was sourced from LinkedIn Jobs ... Niyog has not verified this listing and cannot take responsibility for its accuracy" and "Job Information Posted 2 months ago Job ID 4469861844 Source LinkedIn Jobs". Note: 2 months before 23 Nov 2026 ≈ late September 2026. — [Niyog listing](https://niyog.co/jobs/senior-software-engineer-backend-engineering-enablement-5342c565)
- **VERIFIED — conflicting metadata on the SAME Niyog URL:** search-result metadata reads "Published: 2026-11-06T00:00:00.000Z" while the live page text reads "Posted 2 months ago". — [Niyog listing](https://niyog.co/jobs/senior-software-engineer-backend-engineering-enablement-5342c565)
- **UNAVAILABLE — coordinator's "Published 2026-11-18" snapshot not reproduced.** My searches returned 2026-11-06 (Niyog metadata) and 2026-09-21 (startup.jobs), never 2026-11-18. Treat 11-18 as an unverified aggregator re-index date.
- **VERIFIED — original LinkedIn listing is gone:** direct fetch of `https://www.linkedin.com/jobs/view/4469861844` returned `StatusCode: non 2xx status code (404 GET https://www.linkedin.com/jobs/view/4469861844)`. — [LinkedIn job 4469861844](https://www.linkedin.com/jobs/view/4469861844)
- **VERIFIED — primary application page is gone:** direct fetch of the Lever posting returned `StatusCode: non 2xx status code (404 GET https://jobs.lever.co/fieldnation/94317f82-7c46-4ea0-89fe-3d2d25671140)`. The earlier "apply for this job" text came only from a cached search snippet, not the live page. — [Lever job](https://jobs.lever.co/fieldnation/94317f82-7c46-4ea0-89fe-3d2d25671140)
- **VERIFIED — explicit removal date:** "Sorry, this job was removed at 12:28 p.m. (UTC) on Thursday, Sep 24, 2026" — [Built In](https://builtin.com/job/senior-software-engineer-backend-engineering-enablement/11274135)
- **VERIFIED — second confirmation of closure:** "Published: 2026-09-21T00:00:00.000Z" and "This job is no longer available and isn't accepting applications." — [startup.jobs](https://startup.jobs/senior-software-engineer-backend-field-nation-10143274)
- **Context (not the same role):** Field Nation still has other live Lever listings (Full stack, Data Team, Staff SWE, Software Engineer (Backend), Engineering Enablement) at the same Uttara 12 / BDT 160,000–210,000 terms; these are different job IDs and were not the subject of this check. — [Field Nation Lever board](https://jobs.lever.co/fieldnation)

### Inferences
- Original posting date ≈ **21–24 Sep 2026**: startup.jobs published 2026-09-21, Built In removal 2026-09-24, and Niyog "Posted 2 months ago" all converge on late September. The 2026-11-06 / 2026-11-18 timestamps are re-crawl/re-publish dates on aggregators.
- Definitive status label: **CLOSED / REMOVED. Do NOT classify as "open + within 30 days" or "open but older."** Any November date attached to this listing is an aggregator artifact.
- Candidate fit was strong (5+ yrs, PHP/Laravel + Node/TS, SQL/NoSQL, AWS/Docker, BDT range) — but the role is unavailable.

### Gaps
- Exact original LinkedIn `datePublished` cannot be read because LinkedIn job 4469861844 returns 404. September date range is inferred, not quoted from the original listing.
- The "Published 2026-11-18" snapshot could not be reproduced in any of my fetches/searches.

---

## 2. KOBKIAT GLOBAL — "Senior Backend Engineer Laravel" (Dhaka Uttara, on-site, cited deadline 14 Dec 2026, BDJobs job ID 1556043)

### Takeaway
**Posting date UNAVAILABLE — cannot be resolved from the primary listing.** Every direct fetch of BDJobs job 1556043 returned no content (title only, 404, or "Jobs"). The Dohaj page was not located. The role appears plausibly **still open** (a 14 Dec 2026 deadline is in the future) and was created **after 24 Oct 2026** by job-ID sequencing, but neither "1 week ago" nor "1 hour ago" is verifiable. Do NOT present it as a 22–23 Nov "fresh" posting.

### Cited Findings
- **UNAVAILABLE — primary BDJobs listing yields no extractable data.** Fetch of `https://jobs.bdjobs.com/jobdetails/?id=1556043&fcatId=0&ln=1` returned only the page title "Bdjobs – Bangladesh's Largest Job Portal for Career Opportunities" — no posting date, no "posted X ago", no deadline, no vacancy count. — [BDJobs 1556043](https://jobs.bdjobs.com/jobdetails/?id=1556043&fcatId=0&ln=1)
- **UNAVAILABLE — alternate BDJobs URL forms also failed:** `https://jobs.bdjobs.com/bn/jobdetailsbn.asp?id=1556043` → 404; `https://jobs.bdjobs.com/jobdetails.asp?id=1556043&fcatId=0&ln=1` → 404; `https://bdjobs.com/h/details/1556043?ln=1` → body text "Jobs" only. — [BDJobs detail variants](https://bdjobs.com/h/details/1556043?ln=1)
- **UNAVAILABLE — Dohaj page not found.** A targeted search for the Kobkiat Laravel role returned a Facebook group, NextJobz, LinkedIn company page, and unrelated Laravel jobs, but no Dohaj listing; therefore neither "1 week ago" nor "1 hour ago" could be confirmed. — [Search result set](https://www.facebook.com/groups/sqaengineerjobs/posts/1708339260875169)
- **VERIFIED — role basics from a secondary source:** "Job Title: Senior Backend Engineer Laravel • Experience: 5+ years • Employment Status: Full Time • Job Location: Dhaka (Uttara) • Salary: Negotiable"; "We are looking for a dedicated, sharp Laravel Engineer who writes clean, resilient backend code and wants direct ownership over live international products"; "We engineer and operate production-grade platforms across Fintech, digital payments, live operations, and media streaming serving active users internationally." — [Facebook SQA Engineer Jobs group](https://www.facebook.com/groups/sqaengineerjobs/posts/1708339260875169)
- **VERIFIED — lower-bound on posting date via job-ID sequencing:** Kobkiat's "Lead / Senior C# .NET Core Engineer" listing, job ID **1548454**, shows "Published: 2026-10-24T00:00:00.000Z" and snippet "Oct 24, 2026 — We are not an outsourcing agency or a basic design studio. We are establishing our core tech hub in Uttara, Dhaka..." — [BDJobs 1548454](https://bdjobs.com/h/details/1548454?ln=1). Since 1,556,043 > 1,548,454, the Laravel posting was created **after 24 Oct 2026**.
- **VERIFIED — adjacent Kobkiat listing shows aggregator date skew:** NextJobz lists "Senior C# / .NET Core Developer — Kobkiat Global Co., Ltd. — Dhaka — On-Site — 30 Nov, 2026 ... Vacancy 1 — 5 years — Negotiable" and "Posted 25 days ago" (~29 Oct). — [NextJobz](https://nextjobz.com.bd/jobs/senior-c-net-core-developer-dhaka-IJOB202677591)
- **VERIFIED — Kobkiat has multiple live Dhaka roles:** NextJobz company page shows "Kobkiat Global Co Ltd ... View All Jobz (2) ... 2 Live Jobs" and address "Plot 16,Road 9,Sector 16/E,Uttara Diabari, Dhaka, Bangladesh". — [NextJobz company page](https://nextjobz.com.bd/company/kobkiat-global-co-ltd-290595)
- **UNAVAILABLE — the 14 Dec 2026 deadline and vacancy count for job 1556043 were not independently confirmed.** Coordinator-supplied only; not quoted from a page I could fetch.

### Inferences
- Most defensible characterization: **created sometime between 24 Oct and 23 Nov 2026; exact day UNKNOWN.** "1 week ago" (~16 Nov) is more consistent with the ID gap than "1 hour ago" (23 Nov), but this is inference, not verification.
- Status: likely **OPEN** (deadline cited as future date, company actively hiring multiple Dhaka roles), but **posting date UNAVAILABLE**. Must not be labeled "new / within 24h."
- Aggregators (NextJobz "Posted 25 days ago" beside a 30 Nov deadline) demonstrate that relative-date labels on this company's listings are unreliable — supporting a conservative stance on the Dohaj "1 hour ago" claim.

### Gaps
- No primary posting date, "posted X ago" string, deadline, or vacancy count could be extracted from BDJobs job 1556043.
- Dohaj page URL/content not located; its "1 week ago" text is unverified.
- Search snapshot "1 hour ago" is unverified and contradicted by ID sequencing.

---

## 3. BDJOBS FRESH POSTINGS — any genuinely new (22–23 Nov 2026, past 24h) senior PHP/Laravel/backend/Node/full-stack jobs in Dhaka?

### Takeaway
**NONE VERIFIED — UNAVAILABLE.** No senior PHP/Laravel/backend/Node/full-stack Dhaka posting could be confirmed as posted 22–23 Nov 2026. BDJobs' "new jobs" view and job-detail pages did not render date information for this search, and every dated BDJobs item retrieved was either older or explicitly expired.

### Cited Findings
- **UNAVAILABLE — BDJobs "new jobs" filtered view not accessible:** `https://jobs.bdjobs.com/bn/jobsearchbn.asp?fcatId=8&requestType=new` returned 404 on direct fetch. Its search snippet only showed "Laravel Developer & MySQL Developer Asiatel Network Ltd. Professional, collaborative, and friendly work environment..." with no date. — [BDJobs new-jobs view](https://jobs.bdjobs.com/bn/jobsearchbn.asp?fcatId=8&requestType=new)
- **VERIFIED — retrieved BDJobs results are expired, not fresh:** "PHP Laravel Developer : Next Page Technology Ltd" → "The job announcement you are trying to view already expired its deadline!" — [BDJobs 1485076](https://jobs.bdjobs.com/jobdetails?id=1485076)
- **VERIFIED — expired:** "PHP Laravel Developer : Betopia Group" → "Attention: The job announcement you are trying to view already expired its deadline!" — [BDJobs 1485767](https://jobs.bdjobs.com/jobdetails?id=1485767)
- **VERIFIED — expired:** "Full Stack Developer (PHP, Laravel, ReactJS, SQL and ..." → "The job announcement you are trying to view already expired its deadline!" — [BDJobs 1407375](https://jobs.bdjobs.com/jobdetails?fcatId=8&id=1407375)
- **VERIFIED — undated, cannot qualify as 24h-old:** "Backend / Full-Stack Developer (Remote, Full-Time ..." → "Location: Remote — open to candidates based in Bangladesh Type: Full-time, permanent (long-term engagement) Hours: 5 days per week, ~40 hours expected" — no posting date shown. — [BDJobs 1483624](https://jobs.bdjobs.com/jobdetails.asp?id=1483624&ln=1)
- **VERIFIED — dated example showing BDJobs' date format on an older role:** "Mid-Level Full Stack Software Developer : Navieasoft PLC" → "প্রকাশ তারিখ: ৯ জুন ২০২৬" (published 9 Jun 2026), "আবেদনের শেষ তারিখ: ৩০ জুন ২০২৬", "খালি পদ: ৩", "বেতন: টাকা. ৩০০০০ - ৪০০০০ (মাসিক)". This confirms BDJobs detail pages do carry a "প্রকাশ তারিখ" (publication date) field when they render — but no 22/23 Nov 2026 example was retrievable. — [BDJobs Navieasoft](https://jobs.bdjobs.com/bn/jobdetailsbn.asp?fcatId=8&id=1495404)
- **VERIFIED — excluded/stale item surfaced in results:** "Software Engineer – PHP / Laravel (FinTech) Newroz Technologies Limited ... 5 to 7 years On-Site Dhaka ... Deadline 21 Nov, 2026" — deadline already passed and this employer is on the do-not-present-as-new list. — [NextJobz](https://nextjobz.com.bd/jobs/senior-c-net-core-developer-dhaka-IJOB202677591)

### Inferences
- Definitive answer to the freshness question: **No BDJobs posting in the 22–23 Nov 2026 window was verified.** The report writer should state this plainly rather than substituting older/expired listings.
- BDJobs pages are heavily JS-rendered and several URL variants 404 to the fetch tool, so "no fresh jobs found" reflects tool-visibility limits as well as genuine absence; it should be phrased as "none verifiable," not "none exist."

### Gaps
- Could not access a working date-sorted/latest-jobs BDJobs view; queries with `"22 Nov, 2026"` / `"23 Nov, 2026"` returned only older or expired listings.
- No direct URLs with confirmed 22–23 Nov 2026 posting dates for matching roles were obtained.

---

## 4. Standing exclusions — compliance check

### Takeaway
**All exclusions applied.** No excluded employer is recommended, and no do-not-present-as-new employer is presented as a new posting.

### Cited Findings
- **VERIFIED (process fact):** This fact-check did not recommend or surface TBO (Tech Business Orbit), DADA, LOTUSSK, Genuity Systems, JP Tech, Braintrust, or Turing in any conclusion above.
- **VERIFIED (process fact):** This fact-check did not present as new IDLC Finance, SaskIT, SmartEdge, Innovative IT, or RedOrange Technologies.
- **VERIFIED — Newroz Technologies appeared incidentally** in a NextJobz result ("Software Engineer – PHP / Laravel (FinTech) ... Deadline 21 Nov, 2026") and is explicitly flagged above as excluded/stale, not new. — [NextJobz](https://nextjobz.com.bd/jobs/senior-c-net-core-developer-dhaka-IJOB202677591)

### Inferences
- The only employers named in positive/neutral findings are Field Nation (closed), Kobkiat Global (open but undated/unverified), and BDJobs-listed firms explicitly marked expired or excluded. No exclusion violations.

### Gaps
- None.
