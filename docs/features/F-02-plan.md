# F-02 â€” Implementation plan

> **Status: implementing** after `proceed with F-02`.

## Files to create / modify

1. **Migrations** â€” `create_organization_user_table`,
   `add_active_organization_id_to_personal_access_tokens_table`,
   `backfill_organization_memberships`.
2. **Models** â€” `OrganizationMembership`; extend `User` and `Organization` with
   membership relations; update `BelongsToOrganization`/`OrganizationScope`.
3. **Shared kernel** â€” `app/Shared/Tenancy/TenantContext.php` and
   `app/Shared/Tenancy/OrganizationContext.php`.
4. **Middleware** â€” `app/Http/Middleware/ResolveOrganization.php` + alias.
5. **Auth** â€” `LoginController`, `LandlordRegisterAction` set token's active org
   and return available organizations.
6. **Endpoint** â€” `ActivateOrganizationController`, `OrganizationPolicy`,
   route in `routes/v1/api_v1.php`.
7. **Compatibility** â€” `UserFactory` creates a membership when `organization_id`
   is supplied (fixture shim only).
8. **Tests** â€” `tests/Feature/OrganizationContextTest.php`; update existing
   tests only if the new scope changes their expected results.
9. **Docs** â€” API doc, review record, status files.

## Sequence

1. Migrations + models + factory shim.
2. Context classes + middleware + scope rewiring.
3. Login/register payload + activate endpoint.
4. Tests, full suite, Pint, OpenAPI regeneration.

## Risks / mitigations

| Risk | Mitigation |
|------|------------|
| Existing tests/users rely on `users.organization_id` | Backfill migration + UserFactory membership shim; resolver never reads the legacy column |
| Middleware ordering resolves context before auth | Register `resolve.organization` after `auth:sanctum` in the protected route group |
| Context leaks between requests or jobs | `Context::forgetHidden(...)` at middleware entry; hidden key captured automatically by queued jobs |
| Stale token has no active org | Resolver falls back to first active membership |

## Verification

`php artisan test --compact`, Pint on changed files, `composer docs:api`.
