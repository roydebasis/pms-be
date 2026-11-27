# F-06 — Staff users & custom roles

## 1. Confirmation

- **Confirmed by:** product owner — `proceed with the implementation` after the
  Sanctum decision (2026-11-27), continuing the approved feature sequence with F-06.
- **Source card:** [docs/18 §4 F-06](../18-feature-release-plan.md#f-06--staff-users--custom-roles).

## 2. Goal

Provide org-scoped staff lifecycle (list/create/show/update/delete), custom
roles with validated permission sets, and the three role templates from the
source document (`owner`/`manager`/`accountant` mapped to `full_access`/
`edit_financials`/`view_only` bundles).

## 3. Scope

**In:** `UserController` CRUD, `Store/UpdateUserRequest`, role resource,
`RoleController` rewired to active org + envelopes, role/ user FormRequests,
role templates and permission catalog updates, hardened Role/User policies,
`UserRoleController` scoping, tests and API docs.

**Out:** email invitations (no mailer configured; admin sets initial password),
platform staff (F-01), renter identity.

## 4. Behaviour rules

1. All staff/role queries use the resolved active organization, never `users.organization_id`.
2. Permissions come from the global catalog; orgs may only bundle existing permissions.
3. System roles can have permissions edited but cannot be renamed or deleted.
4. A role still assigned to a user cannot be deleted.
5. Role assignment validates that both user and role belong to the active org.
6. `owner` = `org_admin` / `full_access`, `manager` = `property_manager` /
   `edit_financials`, `accountant` = financial-only `view_only` bundle.
7. Responses use `ApiResponse` and explicit resources.

## 5. Test matrix

Staff CRUD happy paths; validation failures; cross-org user/role ids; permission
denials; invalid permission name; system-role deletion blocked; assigned-role
deletion blocked; role templates provisioned; full suite and OpenAPI.
