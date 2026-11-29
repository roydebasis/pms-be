# F-34 — Code review record

- Reviewer: independent review subagent (read-only), two passes
- Commit/state reviewed: working-tree implementation of F-34 on 2026-11-29
- Rubric version: doc 19 §6
- First verdict: **CHANGES REQUIRED** (2 Major, 4 Minor, no Blocker)
- Final verdict: **APPROVED**

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|
| M1 | Major | `tests/Feature/AvatarsAndLogosTest.php` | Foreign staff user 404 path untested | Added test: actor in org A POSTs/GETs `/users/{userB}/avatar` → 404 | Fixed, passing |
| M2 | Major | same | Expired and revoked paths untested | Added expired signed URL → 403; staff membership deactivate, tenant soft-delete and platform admin deactivate → 404 | Fixed, passing |
| m1 | Minor | `Platform/AvatarController.php` | Deactivated admin could still stream a valid signed URL | Added `abort_unless($admin->is_active, 404)` before streaming | Fixed, tested |
| m2 | Minor | `AvatarsAndLogosTest.php` | Replacement cleanup only asserted for staff user | Added cleanup assertions for org logo, tenant avatar and platform avatar | Fixed, passing |
| m3 | Minor | same | No-path audit assertion only for user avatar | Added id-key/no-path assertions for all four audit event families | Fixed, passing |
| m4 | Minor | status docs | Plan/PROGRESS/review artifact pending | Finalized at DoD | Fixed |

## Invariant checks
- [x] Isolation (doc 18 §5.1) — foreign user/org/tenant/admin → 404.
- [x] Guard separation (§5.2) — staff, renter and platform surfaces distinct; serve routes signature-only.
- [x] Client IDs not authority (§5.3) — self-service uses authenticated identity.
- [x] No enumeration (§5.4) — 404 for foreign entities.
- [x] Verification + consent (§5.5) — image validation and signed URLs.
- [x] Idempotency (§5.6) — one slot per entity, stale file deleted after commit.
- [x] Envelope + error codes (§5.7) — no new `ApiErrorCode` cases required.
- [x] Config over literals (§5.8) — `config/avatars.php` for mimes/max/TTL.
- [x] Artifacts present (§5.9) — spec, plan, API doc, OpenAPI, this record.
- [x] Test + Pint green (§5.10) — 182 tests / 770 assertions; Pint green.

Additional verification: explicit `local` disk for all storage operations; no
storage path in metadata or audit; expired/tampered signatures → 403; deactivated
or soft-deleted actors → 404; migrations additive and reversible; four OpenAPI
surfaces regenerated with pinned localhost servers.

## Verdict
APPROVED. No Blocker or Major findings remain.
