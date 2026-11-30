# F-37 — Code review record

- Reviewer: independent review subagent (read-only), three passes
- Commit/state reviewed: working-tree implementation of F-37 on 2026-11-30
- Rubric version: doc 19 §6
- First verdict: **CHANGES REQUIRED** (3 Major, 4 Minor, no Blocker)
- Final verdict: **APPROVED**

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|
| M1 | Major | `tests/Feature/RenterAndPlatformLoginTest.php` | Platform unknown-email negative case missing | Added `unknown` dataset case | Fixed, passing |
| M2 | Major | same | Guard separation covered only 3 of 6 directions | Added all 6 cross-surface checks plus positive controls | Fixed, passing |
| M3 | Major | same | Platform token rotation untested | Added two-login rotation test | Fixed, passing |
| m1 | Minor | same | Uniform 401 body not asserted | Assert `message` on both surfaces | Fixed |
| m2 | Minor | same | Expiry from config not pinned | Frozen-time exact `expires_at` test | Fixed |
| m3 | Minor | `Platform/LoginController.php` | Timing side-channel for inactive admins | Always `Hash::check` with dummy hash | Fixed |
| m4 | Minor | F-37 spec §12 | Error message wording divergence | Aligned to "The provided credentials are incorrect." | Fixed |
| m5 | Minor | `Renter/LoginController.php` | Same timing side-channel as platform | Mirrored dummy-hash pattern | Fixed |
| m6 | Minor | tests | Date-granular expiry assertion | Exact ISO assertion with `Carbon::setTestNow()` | Fixed |
| m7 | Minor | both controllers | Inline comment on constant | PHPDoc blocks | Fixed |
| — | Info | OpenAPI | `data.tenant.email` schema nullable | Harmless generator artifact; no change | Accepted |

## Invariant checks
- [x] Spec fidelity — both endpoints, payloads, error shape and token behavior match spec.
- [x] Architecture — thin invokable controllers; no cross-module data access.
- [x] Tenancy — no client-supplied org; no new global-scope bypass.
- [x] Authorization — guards remain separate; all six cross-surface directions return 401.
- [x] Identity — staff/tenant/platform providers and tokenables unchanged (AD-03).
- [x] Security — uniform `INVALID_CREDENTIALS`, uniform timing, throttled public routes, no token logging.
- [x] Transactions — N/A (no multi-row writes).
- [x] Data integrity — no migrations or dependency changes.
- [x] Config — `sanctum.expiry_days` and existing `throttle:6,1` reused; exact expiry tested.
- [x] Tests — 208 tests / 890 assertions green; Pint green; focused suite 14 tests / 56 assertions.
- [x] API docs — exact JSON; renter/platform OpenAPI regenerated (33 / 11 paths).
- [x] Docs parity — docs 06/07/20/conventions updated; release docs finalized at step 8.

## Verdict
APPROVED. No Blocker, Major or Minor findings remain.
