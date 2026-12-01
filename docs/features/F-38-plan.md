# F-38 — Implementation plan

Status: **completed 2026-12-01** (spec frozen 2026-12-01; review `APPROVED`).

## Files to create / modify
- `app/Shared/Authorization/LeaseVisibility.php` — compare tenancy window columns
  with `whereDate`/`orWhereDate` against a single `$today` value.
- `tests/Feature/RenterAccessControlTest.php` — frozen-clock boundary cases for
  list/detail parity on exact start/end dates.
- `tests/Feature/RentGenerationTest.php` — `Carbon::setTestNow()` around the
  existing 30-day case; add a 31-day case pinning production proration math.
- `docs/18-feature-release-plan.md` — F-38 card and status row.
- `docs/PROGRESS.md`, `README.md`, `docs/README.md` — status and test counts.
- `docs/features/F-38-review.md` — independent review verdict after implementation.

## Sequence
1. Fix `LeaseVisibility` query predicate (no schema change).
2. Add boundary regression tests; run the narrowest test files.
3. Make `RentGenerationTest` deterministic; add 31-day case.
4. Run full suite and Pint; verify the five original failures are gone.
5. Independent review; fix findings; finalize status docs.
6. Commit and push; verify CI Pint/Pest green.

## Risks and mitigations
- `whereDate` portability → Laravel translates it to `DATE()` on MySQL and
  `strftime()` on SQLite; both test and production drivers are covered.
- List/detail drift → both paths already use this single scope; boundary test
  asserts parity explicitly (AD-04).
- Frozen-clock leakage → every `Carbon::setTestNow()` is restored in `finally`.
- Scope creep → other date comparisons recorded in the review doc as informational;
  no changes to commands, jobs, dashboard or reminders in this feature.
- No API docs / OpenAPI work: no route or payload changes.

## Decisions still open (must be zero to implement)
- None. Product owner confirmed the fix on 2026-12-01.
