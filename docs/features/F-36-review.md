# F-36 — Code review record

- Reviewer: independent review subagent (read-only), two passes
- Commit/state reviewed: working-tree implementation of F-36 on 2026-11-29
- Rubric version: doc 19 §6
- First verdict: **CHANGES REQUIRED** (1 Major, 3 Minor, no Blocker)
- Final verdict: **APPROVED**

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|
| M1 | Major | `tests/Feature/StaffDashboardTest.php` | `[]` vs `null` contract, per-section gating and five-row limit untested | Added empty-org, mixed-permission and >5-row ordering tests | Fixed, passing |
| m1 | Minor | `StaffDashboardService.php` | Inline currency fallback bypassed AD-12 `Money` primitive | Inject `Money`; use `currencyFor()` and `format()` | Fixed |
| m2 | Minor | `StaffDashboardService.php` | Tied timestamps gave non-deterministic section order | Add `id` tiebreakers to all four ordered queries | Fixed |
| m3 | Minor | `docs/api/_conventions.md` | Missing F-36 `null`/`[]` rule | Added bullet mirroring doc 20 | Fixed |

## Invariant checks
- [x] Spec fidelity — endpoint, KPI math, permission gates and read-only behavior match spec.
- [x] Architecture — read model in `Reporting`, thin controller, no cross-module joins.
- [x] Tenancy — all queries org-scoped via `OrganizationContext`; cross-org test green.
- [x] Authorization — `reports.view` for the endpoint; `hasPermissionTo(..., 'web')` per section.
- [x] Identity — staff surface only; no token crossing (AD-03/AD-05).
- [x] Security — no client input widens scope; no secrets; no enumeration.
- [x] Transactions — N/A (read-only).
- [x] Data integrity — no migrations or dependency changes.
- [x] Config — section limit is a class constant; currency via AD-12 config.
- [x] Tests — 194 tests / 834 assertions green; Pint green; focused suite 8 tests / 49 assertions.
- [x] API docs — exact JSON example; new staff OpenAPI path; docs 07/20/conventions updated.

## Verdict
APPROVED. No Blocker, Major or Minor findings remain. F-36 is ready for release step 8.
