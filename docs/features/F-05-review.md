# F-05 — Code review record

- **Reviewer:** orchestrator agent (doc 19 §6)
- **State reviewed:** resource controllers, requests, API resources, policies,
  tests and OpenAPI export
- **Rubric version:** [doc 19 §6](../19-agentic-delivery-workflow.md#6-code-review-rubric)

## Findings

| # | Severity | Area | Issue | Resolution | Status |
|---|----------|------|-------|------------|--------|
| 1 | Minor | Spatie guard | `$user->can()` resolved roles against the `sanctum` guard name while roles are stored with `guard_name = web`, causing 403 for valid admins. | Policies now call `hasPermissionTo($permission, 'web')` explicitly. | Fixed in F-05 |
| 2 | Minor | Increment guard | F-03's XOR guard rejected a lease with **neither** increment value when mode defaulted to `manual_approval`, breaking updates. | Guard now rejects only when both are set; "neither" means no increment policy configured. | Fixed in F-05 |
| 3 | Minor | Pagination | The paginated resource collection serializes as a flat array inside the envelope rather than a paginator object. | Documented in `docs/api/F-05-core-resources.md`; contract test asserts `data.0`. | Accepted |
| 4 | Minor | Factories | `UnitFactory`/`LeaseFactory` copy organization from parent; tests must use parent factories rather than `for($organization)` directly. | Documented in the test setup and factory guards. | Accepted |

No Blocker or Major findings.

## Verification performed

| Check | Result |
|-------|--------|
| `php artisan test --compact tests/Feature/CoreResourceApiTest.php` | 6 tests, 37 assertions, passing |
| `php artisan test --compact` | 57 tests, 169 assertions, passing |
| `vendor/bin/pint --test` | Green |
| `composer docs:api` | Staff spec regenerated with all CRUD routes |

## Invariant checks

- [x] Isolation (doc 18 §5.1) — global scope + policy membership checks; cross-org ids 404.
- [x] Guard separation (§5.2) — staff surface only.
- [x] Client IDs not authority (§5.3) — `organization_id`/`property_id` prohibited in requests.
- [x] No enumeration (§5.4) — cross-org ids indistinguishable from missing ids.
- [x] Verification + consent (§5.5) — not applicable.
- [x] Idempotency (§5.6) — one-primary guard prevents duplicate primary tenants.
- [x] Envelope + error codes (§5.7) — `ApiResponse` everywhere.
- [x] Config over literals (§5.8) — no new hard-coded policy values.
- [x] Artifacts present (§5.9) — spec, plan, tests, API doc and OpenAPI export exist.
- [x] Test + Pint green (§5.10).

## Verdict

**APPROVED.** F-05 may be marked released.
