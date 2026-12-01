# F-38 — Code review record

- Reviewer: independent review subagent (read-only), two passes
- Commit/state reviewed: working-tree implementation of F-38 on 2026-12-01
- Rubric version: doc 19 §6
- First verdict: **CHANGES REQUIRED** (no Blocker, 2 Major, 1 Minor, 2 informational)
- Final verdict: **APPROVED**

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|
| M1 | Major | `tests/Feature/RentGenerationTest.php` | Historical-rate test still wall-clock dependent; on 2026-05-30/31 `subMonths(3)` overflows and the 1500 revision is skipped | Froze clock to 2026-06-15 with `try/finally` | Fixed, passing |
| M2 | Major | `app/Shared/Authorization/LeaseVisibility.php`, `tests/Feature/RenterAccessControlTest.php` | Cross-org isolation asserted only on detail, not on the list predicate changed by F-38 | Derived org IDs from tenant profiles and added `whereIn('organization_id', …)`; cross-org test now asserts list absence | Fixed, passing |
| m1 | Minor | release docs | Status docs not yet updated | Updated at release step 8 | Fixed |
| — | Info | `LeaseVisibility.php` | Inline comment documents a non-obvious security invariant | Retained; PHPDoc preference noted, no defect | Accepted |
| — | Info | query predicate | `DATE()`/`strftime()` forfeits index use on window columns | Acceptable at current scale; out of F-38 scope | Accepted |

## Root cause (verified)
Laravel's `date` cast serializes to `Y-m-d H:i:s`. SQLite stores that full string in
`DATE` columns, so on the first of a month `'2026-12-01 00:00:00' > '2026-12-01'`
and tenancies starting exactly today were filtered out of `LeaseVisibility`.
`whereDate`/`orWhereDate` normalizes both sides on MySQL (`date(col)`) and SQLite
(`strftime('%Y-%m-%d', col)`), restoring inclusive boundaries on both drivers.

## Invariant checks
- [x] Spec fidelity — both root causes and §9 matrix covered; no out-of-scope behavior.
- [x] Architecture — change stays in the designated `Shared/Authorization` primitive.
- [x] Tenancy — no `withoutGlobalScopes()`, no client-supplied org authority.
- [x] Authorization — AD-04 list/detail parity on calendar dates *and* organization scope.
- [x] Identity — unchanged (`tenants` only for renter surface).
- [x] Security — foreign-org lease no longer leaks via list; no new enumeration.
- [x] Transactions — N/A (read-only query + tests).
- [x] Data integrity — no migrations, no destructive edits.
- [x] Config — no new literals; `$today` captured once, closing a midnight race.
- [x] Tests — narrowed 32 tests / 143 assertions; full suite 210 tests / 900 assertions; Pint green.
- [x] API docs — N/A; no route or payload changes.
- [x] Docs parity — doc 18 §4/§7, `PROGRESS.md`, READMEs updated at step 8.

## Verdict
APPROVED. No Blocker or Major findings remain.
