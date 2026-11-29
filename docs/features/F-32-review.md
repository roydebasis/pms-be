# F-32 — Code review record

- Reviewer: independent review subagent (read-only), two passes
- Commit/state reviewed: working-tree implementation of F-32 on 2026-11-29
- Rubric version: doc 19 §6
- First verdict: **CHANGES REQUIRED** (5 Major, no Blocker)
- Final verdict: **APPROVED** (all Major/Blocker findings fixed; minor notes below)

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|
| M1 | Major | `OccupantController.php:112,121-122,138,164` | Upload used explicit `local` disk but existence/delete/download used the default disk, breaking downloads and replacement cleanup when `FILESYSTEM_DISK` changes | All operations now use `Storage::disk('local')` | Fixed, verified |
| M2 | Major | `tests/Feature/OccupantsGuarantorsTest.php` | Cross-org isolation row of §9 was untested | Added test: foreign-org occupant → 404 on POST, GET and signed serve | Fixed, passing |
| M3 | Major | same | Expired/altered signed URL row of §9 was only partly covered (malformed signature) | Added tests: expired `expires` and altered `user_id` → 403 | Fixed, passing |
| M4 | Major | same | Download test did not assert original filename or audit payload safety | Assert `Content-Disposition` contains `nid.pdf`, viewed audit has ids and no path, and no extra audit on rejected requests | Fixed, passing |
| M5 | Major | `config/scramble.php`, `ApiDocumentationServiceProvider.php:27` | Regeneration leaked developer `APP_URL` (`zoniq.test`) into all four specs | Pinned `scramble.server_base_url` to `http://localhost:8000`; all four specs and the F-32 example use localhost | Fixed, verified |
| m1 | Minor | `OccupantController.php:157` | `withoutGlobalScopes()` bypassed soft deletes | `User::query()->find()` with explicit membership/org guard | Fixed |
| m2 | Minor | `:113-128` | Multi-row write not atomic; stale file deleted before commit | `DB::transaction()` around update + audit; stale file deleted after commit | Fixed |
| m3 | Minor | `:140` | Viewed audit written at URL issuance, not actual access | Moved audit into `serve` with the resolved user id | Fixed, tested |
| m4 | Minor | `docs/18-feature-release-plan.md:483` | Status marked Released/APPROVED before review passed | Changed to “implemented, review pending” during review; released after this verdict | Fixed |
| m5 | Minor | `OccupantController.php:112` | File is stored before the DB transaction; a rollback can leave an orphan new file | Deferred: low risk, no data loss, cleanup of stale file is correct | Accepted |
| m6 | Note | working tree | Reviewer-feedback docs edits bundled with F-32 | Intentional: reviewer feedback from the earlier cleanup commit applied in the same working tree | Accepted |

## Invariant checks
- [x] Isolation (doc 18 §5.1) — cross-lease and cross-org 404 asserted.
- [x] Guard separation (§5.2) — staff-only; no renter/platform routes added.
- [x] Client IDs not authority (§5.3) — foreign IDs cannot override lease/org.
- [x] No enumeration (§5.4) — 404 for foreign occupants.
- [x] Verification + consent (§5.5) — config-driven MIME/size, signed URL.
- [x] Idempotency (§5.6) — replacement keeps one slot and removes old file.
- [x] Envelope + error codes (§5.7) — no new `ApiErrorCode` cases required.
- [x] Config over literals (§5.8) — mimes/max/TTL in `config/renter.php`.
- [x] Artifacts present (§5.9) — spec, plan, API doc, OpenAPI, this record.
- [x] Test + Pint green (§5.10) — 154 tests / 630 assertions; Pint green.

Additional verification: single optional slot; no storage path in `OccupantResource`
or audit meta; migration additive and reversible; MySQL-safe Blueprint syntax;
signature + active membership + `leases.view` rechecked at serve; generated staff
spec has both new paths; all four spec servers pinned to localhost.

## Verdict
APPROVED. No Blocker or Major findings remain; minor notes m5/m6 are accepted.
