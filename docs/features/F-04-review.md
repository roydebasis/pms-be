# F-04 — Code review record

- **Reviewer:** orchestrator agent (doc 19 §6)
- **State reviewed:** plans schema, read models, metadata service, platform
  controllers/routes, ability tests and OpenAPI export
- **Rubric version:** [doc 19 §6](../19-agentic-delivery-workflow.md#6-code-review-rubric)

## Findings

| # | Severity | Area | Issue | Resolution | Status |
|---|----------|------|-------|------------|--------|
| 1 | Minor | Test isolation | Laravel's auth guard cached the first platform admin between token switches, masking the agent's missing ability. | Test calls `forgetGuards()` before switching tokens. | Fixed in test |
| 2 | Minor | Plans | Existing organizations have `plan_id = NULL` until assigned; metadata returns `plan_name = null`. | Accepted: nullable FK, no forced migration of demo data. | Accepted |
| 3 | Minor | Migration order | `add_plan_id_to_organizations_table` must run after `create_plans_table`; initial timestamps were reversed. | Renamed the create migration to an earlier timestamp. | Fixed in F-04 |

No Blocker or Major findings.

## Verification performed

| Check | Result |
|-------|--------|
| `php artisan test --compact tests/Feature/PlatformMetadataTest.php` | 5 tests, 22 assertions, passing |
| `php artisan test --compact` | 51 tests, 132 assertions, passing |
| `vendor/bin/pint --test` | Green |
| `php artisan route:list --path=api/v1/platform` | `/me`, `/organizations`, `/organizations/{organization}`, `/plans`, `/plans/{plan}` |
| `composer docs:api` | `platform.json` contains exactly those five paths |

## Invariant checks

- [x] Isolation (doc 18 §5.1) — agents filtered by active grants; foreign org returns 404.
- [x] Guard separation (§5.2) — staff/renter tokens rejected by real-token tests.
- [x] Client IDs not authority (§5.3) — organization id comes from route binding plus grant check.
- [x] No enumeration (§5.4) — agent list/show use the same 404 behaviour.
- [x] Verification + consent (§5.5) — not applicable.
- [x] Idempotency (§5.6) — plan writes are ordinary CRUD; no money transitions.
- [x] Envelope + error codes (§5.7) — all responses use `ApiResponse`.
- [x] Config over literals (§5.8) — abilities come from config/registry.
- [x] Artifacts present (§5.9) — spec, plan, tests, API doc and OpenAPI export exist.
- [x] Test + Pint green (§5.10).
- [x] AD-05 metadata-only — response key contract test asserts exact whitelist; no operational models serialized.

## Verdict

**APPROVED.** F-04 may be marked released.
