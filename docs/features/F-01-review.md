# F-01 — Code review record

- **Reviewer:** orchestrator agent (doc 19 §6)
- **State reviewed:** platform identity, guard, abilities, middleware, `/platform/me`,
  support grants, legacy bypass removal, tests and OpenAPI export
- **Rubric version:** [doc 19 §6](../19-agentic-delivery-workflow.md#6-code-review-rubric)

## Findings

| # | Severity | Area | Issue | Resolution | Status |
|---|----------|------|-------|------------|--------|
| 1 | Minor | `auth:sanctum` guard | Before F-01 the staff Sanctum guard had no explicit provider, so any tokenable model could authenticate on staff routes. | Declared an explicit `sanctum` guard bound to the `users` provider. Verified by a real-token cross-surface test. | Fixed in F-01 |
| 2 | Minor | Platform password reset | No password broker for `platform_admins` yet. | Deferred: F-01 covers identity/abilities only; login/reset UI is outside this feature. | Accepted |
| 3 | Minor | SupportGrant | Grants reference organization/lease/reason but no ticket entity exists. | Full ticket-bound lifecycle is F-21; the model/casts/active state are ready. | Accepted |

No Blocker or Major findings.

## Verification performed

| Check | Result |
|-------|--------|
| `php artisan test --compact tests/Feature/PlatformAdminTest.php` | 9 tests, 18 assertions, passing |
| `php artisan test --compact` | 30 tests, 72 assertions, passing |
| Pint on all changed PHP files | Clean |
| `php artisan route:list --path=api/v1/platform` | `GET /api/v1/platform/me` registered |
| `composer docs:api` | Four OpenAPI files regenerated; `platform.json` contains only `/me` |
| `grep is_platform_admin` in application code | Only historical migrations and the removal migration remain; no runtime references |

## Invariant checks

- [x] Isolation (doc 18 §5.1) — platform code has no tenant-scoped data access; `/platform/me` returns only identity metadata.
- [x] Guard separation (§5.2) — tested with real tokens in both directions; explicit providers on `sanctum` and `platform`.
- [x] Client IDs not authority (§5.3) — no client input can set admin identity, role, abilities or grant scope.
- [x] No enumeration (§5.4) — no email lookup endpoint added.
- [x] Verification + consent (§5.5) — not applicable; no renter association changed.
- [x] Idempotency (§5.6) — no state transitions added beyond grant creation/factory states.
- [x] Envelope + error codes (§5.7) — `/platform/me` uses `ApiResponse`.
- [x] Config over literals (§5.8) — role→ability map in `config/platform.php`.
- [x] Artifacts present (§5.9) — spec, plan, tests, API doc and OpenAPI export exist.
- [x] Test + Pint green (§5.10).
- [x] AD-15 tenant boundary — platform identity is control-plane only; no `TenantContext` selection.

## Verdict

**APPROVED.** F-01 may be marked released.
