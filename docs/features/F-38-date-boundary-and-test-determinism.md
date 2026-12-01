# F-38 — Date-boundary lease visibility and deterministic rent test

## 1. Confirmation
- Confirmed by: product owner on 2026-12-01 (`i choose option 1` — fix both CI
  failures through the full feature loop).
- Source card: `docs/18-feature-release-plan.md` §4 F-38 (added with this spec).
- Trigger: CI Pest failed on 2026-12-01 after the date rolled into a new month;
  the same five failures reproduce locally, so they are pre-existing and not
  caused by the `.env.example` release (`0594ae9`).

## 2. Goal and user value
On the first day of a month, renters could not see their own lease, documents,
lease documents or ledger: four renter endpoints returned empty results or 404.
Separately, a rent-proration test hardcoded a 30-day month and failed whenever
the current month had 31 days. This fix restores correct access on every
calendar date and makes the test suite independent of the wall clock. No API
contract, schema or dependency changes are involved.

## 3. Normative references
- Decisions: AD-04 (single query-level predicate for list and detail access).
- Requirement IDs: NFR-DATA (date integrity), cross-feature invariant §5.3
  (client IDs are selectors, never authority).
- Spec sections: doc 08 (rent), doc 17 (renter tenancy access), doc 19 §3/§5/§6/§7.

## 4. Scope
### In
- `LeaseVisibility::scopeForTenant()` compares `effective_from`/`effective_to`
  as calendar dates, so a tenancy is visible on its inclusive start and end dates
  regardless of the stored representation (`DATE` in MySQL, text in SQLite).
- A regression test freezing time to the first of a month and asserting list/detail
  parity for tenancies starting or ending that same day.
- Rent-generation test frozen to a fixed clock; explicit 30-day and 31-day cases.
- Status and release docs (doc 18, `PROGRESS.md`).

### Out
- Other query-level date comparisons outside `LeaseVisibility` (commands, job,
  dashboard and reminder queries) — recorded as an informational follow-up, not
  changed here.
- API contract changes, OpenAPI regeneration, migrations, dependencies, new endpoints.
- Changes to staff login or F-37 behavior.

## 5. Dependencies
- Requires released: F-16 (`LeaseVisibility` / AD-04), F-27 (document categories),
  F-31…F-34 (typed lease documents), F-37 (latest release).
- Blocks: none.

## 6. Data model changes
| Table | Change | Migration file | Reversible? |
|-------|--------|----------------|-------------|
| — | None | — | — |

## 7. API surface
No new or changed routes. Behavior is restored on existing endpoints:
`GET /api/v1/renter/documents/tenant`, `/api/v1/renter/properties/{property}/documents`,
`/api/v1/renter/leases/{lease}/documents`, `/api/v1/renter/leases/{lease}/ledger`,
plus any other consumer of `LeaseVisibility::scopeForTenant()`.

## 8. Behaviour rules
1. `LeaseVisibility::scopeForTenant()` MUST treat `effective_from` and
   `effective_to` as calendar dates, not raw stored strings.
2. A tenancy MUST be visible when today equals `effective_from` or `effective_to`
   (inclusive boundaries).
3. A tenancy MUST remain invisible outside its window, and list/detail checks
   MUST continue to derive from one predicate (AD-04).
4. Rent proration MUST use the actual number of days in the period month.
5. Tests MUST NOT depend on the wall clock; time-dependent cases MUST use
   `Carbon::setTestNow()` and restore it in `finally`.

## 9. Test matrix
- Happy path: tenancy starting today is visible in list and detail checks.
- Boundary: tenancy ending today is visible; starting tomorrow / ended yesterday
  are invisible.
- Isolation: cross-organization tenancy remains invisible.
- Proration: 16 of 30 days = 880.00; 16 of 31 days = 851.61.
- Regression: the five tests that failed on 2026-12-01 pass; full suite green.

## 10. Configuration
| Key | Default | Purpose |
|-----|---------|---------|
| — | — | No new configuration. |

## 11. Exit criteria
- Five failing tests pass; full suite green; Pint green; CI green.
- Review verdict `APPROVED`; doc 18 §7 and `PROGRESS.md` updated.
- No schema, dependency, route or OpenAPI changes.
