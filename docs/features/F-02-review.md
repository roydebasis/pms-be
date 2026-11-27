# F-02 — Code review record

- **Reviewer:** orchestrator agent (doc 19 §6)
- **State reviewed:** membership pivot, TenantContext/OrganizationContext,
  middleware, scope rewiring, token/session active org, activate endpoint,
  login/register payload, backfill, tests and OpenAPI export
- **Rubric version:** [doc 19 §6](../19-agentic-delivery-workflow.md#6-code-review-rubric)

## Findings

| # | Severity | Area | Issue | Resolution | Status |
|---|----------|------|-------|------------|--------|
| 1 | Minor | Context resolver | Mocked Sanctum tokens (used by existing tests) expose `active_organization_id = 0`, which resolved to a bogus org 0. | Resolver now requires a numeric id greater than zero before trusting a token. | Fixed in F-02 |
| 2 | Minor | Test isolation | Laravel's auth guard caches a user between requests in one test process, so a second token read the previous token's org. | Test calls `forgetGuards()` before switching tokens; production requests resolve per request. | Fixed in test |
| 3 | Minor | Legacy column | `users.organization_id` retained for fixture/backward compatibility. | Runtime scope and resolver never read it; backfill migration and a UserFactory shim create pivot rows from it. | Accepted |
| 4 | Minor | Old tokens | Existing tokens have `active_organization_id = NULL`. | Resolver falls back to the first active membership; no forced logout. | Accepted |

No Blocker or Major findings.

## Verification performed

| Check | Result |
|-------|--------|
| `php artisan test --compact tests/Feature/OrganizationContextTest.php` | 6 tests, 15 assertions, passing |
| `php artisan test --compact` | 36 tests, 87 assertions, passing |
| Pint on all changed PHP files | Clean |
| `php artisan route:list --path=api/v1/organizations` | `POST /organizations/{organization}/activate` registered |
| `composer docs:api` | Four specs regenerated; staff spec includes `/organizations/{organization}/activate` and updated login schema |

## Invariant checks

- [x] Isolation (doc 18 §5.1) — scoped queries filter by resolved org; foreign activation returns 404.
- [x] Guard separation (§5.2) — staff token routes only; platform/renter surfaces unchanged.
- [x] Client IDs not authority (§5.3) — active org is validated against membership server-side; token/session store it.
- [x] No enumeration (§5.4) — non-member activation and member activation share the same 404 behaviour.
- [x] Verification + consent (§5.5) — not applicable to staff membership.
- [x] Idempotency (§5.6) — activation is an idempotent token update.
- [x] Envelope + error codes (§5.7) — new endpoint uses `ApiResponse`.
- [x] Config over literals (§5.8) — no new hard-coded policy values.
- [x] Artifacts present (§5.9) — spec, plan, tests, API doc and OpenAPI export exist.
- [x] Test + Pint green (§5.10).
- [x] AD-15 tenant boundary — `TenantContext` carries a nullable connection; no database switching added.

## Verdict

**APPROVED.** F-02 may be marked released.
