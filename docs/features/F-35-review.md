# F-35 — Code review record

- Reviewer: independent review subagent (read-only)
- Commit/state reviewed: working-tree refactor of F-35 on 2026-11-29
- Rubric version: doc 19 §6
- Verdict: **APPROVED WITH MINOR NOTES** (no Blocker or Major)

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|
| 1 | Minor | `docs/features/F-35-plan.md:3` | Plan still said "pending implementation" during review | Set to completed at DoD | Fixed |

## Invariant checks
- [x] Spec fidelity — AD-18 refactor only; no endpoint, payload, directory, validation value, TTL or audit change.
- [x] Architecture — `App\Shared\Uploads\PrivateUpload` primitive; twelve thin controllers via constructor injection.
- [x] Tenancy/authorization/identity — untouched by the refactor; existing tests cover them.
- [x] Security — explicit `local` disk everywhere; no storage path in metadata; no new path leaks in audit.
- [x] Transactions — stale-file deletion remains after DB commit.
- [x] Data integrity — no migrations, no dependency changes.
- [x] Config — controllers still supply their existing config values to `rules()`.
- [x] Tests — 186 tests / 785 assertions green; Pint green; focused helper suite 4 tests / 15 assertions.
- [x] API docs — regenerated OpenAPI has zero diff; no new/changed endpoints.

Additional verification: no method-level `PrivateUpload` parameters remain (Scramble
would otherwise emit bogus query params); zero direct `Storage::` calls in the
twelve refactored controllers; remaining app-level `Storage::` uses belong to
out-of-scope generated-invoice code; download filenames and validation arrays
are byte-equivalent; legacy expense-receipt audit `path` key preserved.

## Verdict
APPROVED. No Blocker or Major findings; the only minor note was resolved.
