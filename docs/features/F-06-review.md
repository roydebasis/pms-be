# F-06 — Code review record

- **Reviewer:** orchestrator agent (doc 19 §6)
- **State reviewed:** staff CRUD, role templates/bundles, controllers, policies,
  requests, resources, tests and OpenAPI export
- **Rubric version:** [doc 19 §6](../19-agentic-delivery-workflow.md#6-code-review-rubric)

## Findings

| # | Severity | Area | Issue | Resolution | Status |
|---|----------|------|-------|------------|--------|
| 1 | Minor | Cross-org users | `UserPolicy::view` denied foreign users with 403, revealing existence. | Controllers now assert active-org membership and return 404 before authorization. | Fixed in F-06 |
| 2 | Minor | Spatie guard | Role/user policies initially used `$user->can()` against the `sanctum` guard name. | All policies use `hasPermissionTo($permission, 'web')`. | Fixed in F-06 |
| 3 | Minor | Invitations | No mailer is configured, so v1 creates staff accounts with an admin-supplied password rather than emailing an invite. | Documented in `docs/api/F-06-staff-roles.md`; revisit when mail is configured. | Accepted |
| 4 | Minor | Templates | Adding `owner`/`manager`/`accountant` increases default roles per org from 5 to 8. | Provisioning action is idempotent; docs and seeder comments updated. | Accepted |

No Blocker or Major findings.

## Verification performed

| Check | Result |
|-------|--------|
| `php artisan test --compact tests/Feature/StaffRoleManagementTest.php` | 6 tests, 33 assertions, passing |
| `php artisan test --compact` | 63 tests, 202 assertions, passing |
| `vendor/bin/pint --test` | Green |
| `composer docs:api` | Staff spec regenerated with user CRUD and role endpoints |

## Invariant checks

- [x] Isolation (doc 18 §5.1) — active-org membership checks; cross-org ids 404.
- [x] Guard separation (§5.2) — staff surface only.
- [x] Client IDs not authority (§5.3) — `organization_id` prohibited; role/user orgs validated server-side.
- [x] No enumeration (§5.4) — cross-org users/roles return 404.
- [x] Verification + consent (§5.5) — not applicable to staff accounts.
- [x] Idempotency (§5.6) — role sync and provisioning are idempotent.
- [x] Envelope + error codes (§5.7) — `ApiResponse` and resources everywhere.
- [x] Config over literals (§5.8) — bundles/templates in config.
- [x] Artifacts present (§5.9) — spec, plan, tests, API doc and OpenAPI export exist.
- [x] Test + Pint green (§5.10).
- [x] AD-16 — Sanctum tokens unchanged; no Passport introduced.

## Verdict

**APPROVED.** F-06 may be marked released.
