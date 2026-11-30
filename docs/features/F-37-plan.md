# F-37 — Implementation plan

Status: **completed 2026-11-30** (spec frozen 2026-11-30; review `APPROVED`).

## Files to create / modify
- `app/Http/Controllers/Api/V1/Renter/LoginController.php` — tenant credential
  check, token rotation, tenant metadata response.
- `app/Http/Controllers/Api/V1/Platform/LoginController.php` — platform admin
  credential check, active flag, token rotation, metadata + abilities response.
- `routes/v1/api_v1_renter.php` — public `POST /auth/login` in the existing
  `throttle:6,1` group.
- `routes/v1/api_v1_platform.php` — public `POST /auth/login` with `throttle:6,1`,
  before the `auth:platform` group.
- `tests/Feature/RenterAndPlatformLoginTest.php` — spec §9 matrix.
- `docs/api/F-37-renter-and-platform-auth.md`, docs 06/07/20,
  `docs/api/_conventions.md`.
- `docs/18-feature-release-plan.md` (F-37 card/status), `docs/PROGRESS.md`,
  `README.md`, `docs/README.md`.
- OpenAPI renter/platform specs regenerated via `composer docs:api`.

## Sequence
1. Add both controllers following `Auth\LoginController` conventions.
2. Register public throttled routes; verify no auth middleware wraps them.
3. Write feature tests; run narrow tests, full suite and Pint.
4. Regenerate OpenAPI; write API/docs updates and status docs.
5. Independent review; fix findings; finalize status docs and frontend handoff.

## Risks and mitigations
- Enumeration → uniform 401 `INVALID_CREDENTIALS` for unknown/wrong/inactive.
- Guard crossing → separate guards and route files; explicit cross-guard tests.
- Verification bypass → response includes status only; `AssociateRenterAction`
  remains authoritative.
- Token leakage → token only in success payload, never logged; per-surface storage
  documented for frontend.
- No schema/dependency changes.

## Decisions still open (must be zero to implement)
- None. Product owner approved F-37 on 2026-11-30. Multi-origin CORS is out of
  scope; single origin with path routing is the documented v1 choice.
