# F-06 — Implementation plan

> **Status: implementing** after the F-06 confirmation.

## Files to create / modify

1. **Config/seed** — `config/role_templates.php` adds `owner`, `manager`,
   `accountant`; `PermissionSeeder` adds `users.delete`.
2. **Provisioning** — update the default-role docblock; roles now 8 per org.
3. **Requests/resources** — Store/UpdateUserRequest, Store/UpdateRoleRequest,
   `RoleResource`, `UserResource`.
4. **Controllers** — implement `UserController`; rewire `RoleController` and
   `UserRoleController` to the active org and `ApiResponse`.
5. **Policies** — RolePolicy/UserPolicy use active membership + explicit `web`
   guard permissions.
6. **Tests** — `tests/Feature/StaffRoleManagementTest.php`.
7. **Docs** — `docs/api/F-06-staff-roles.md`, docs 02/06, review, tracker.

## Sequence

1. Permission catalog + templates + provisioning.
2. Policies and resources.
3. Controllers/requests/routes.
4. Tests, full suite, Pint, OpenAPI regeneration.

## Risks / mitigations

| Risk | Mitigation |
|------|------------|
| Role/permission guard mismatch | Policies use `hasPermissionTo(..., 'web')` |
| Cross-org role assignment | Validate role org and target user membership against active org |
| Template change affects existing orgs | Provisioning action is idempotent and re-syncs on org creation |
| Removed delete permission breaks delete endpoint | Add `users.delete` to catalog and full-access bundles |

## Verification

`php artisan test --compact`, `vendor/bin/pint --test`, `composer docs:api`.
