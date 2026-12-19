# 06 — Authentication and Authorization

## 1. Authentication configuration

### 1.1 Guards and providers (`config/auth.php`)

| Guard | Driver | Provider | Model | Used by |
|-------|--------|----------|-------|---------|
| `web` (default) | session | `users` | `App\Models\User` | Staff SPA session auth, Spatie `guard_name = 'web'`. |
| `tenant` | session | `tenants` | `App\Models\Tenant` | Renter portal (separate login/session). |
| `sanctum` | Sanctum | `users` (explicit since F-01) | `User` | All staff `/api/v1` protected routes (`auth:sanctum`). |
| `platform` | Sanctum | `platform_admins` | `App\Models\PlatformAdmin` | `/api/v1/platform/*`; separate platform identity (F-01). |

| Provider | Driver | Model |
|----------|--------|-------|
| `users` | eloquent | `App\Models\User` (`env('AUTH_MODEL', User::class)`) |
| `tenants` | eloquent | `App\Models\Tenant` |
| `platform_admins` | eloquent | `App\Models\PlatformAdmin` |

> **AD-16 (accepted 2026-11-27):** Sanctum remains the only auth mechanism.
> Passport/OAuth2 is not introduced, and v1 has no refresh tokens — API tokens
> expire after 7 days (`config/sanctum.php`) and clients re-authenticate. Revisit
> only for third-party delegated access or OAuth2/OIDC compliance.

### 1.2 Password brokers

| Broker | Provider | Table | Expire | Throttle |
|--------|----------|-------|--------|----------|
| `users` (default) | `users` | `password_reset_tokens` | 60 min | 60 s |
| `tenants` | `tenants` | `tenant_password_reset_tokens` | 60 min | 60 s |

### 1.3 Sanctum

- `config/sanctum.php`: `guard = ['web']`; `expiration = 60*24*7` (7 days) and
  custom `expiry_days = env('TOKEN_EXPIRATION_DAYS', 7)` used by `LoginController`.
- `stateful` domains from `SANCTUM_STATEFUL_DOMAINS` are retained for first-party
  Blade sessions; the decoupled Vue SPA uses bearer tokens and does not call
  `/sanctum/csrf-cookie` or send credentials.
- `personal_access_tokens` table stores tokens with morphable `tokenable`
  (User or Tenant), `abilities`, `last_used_at`, `expires_at`.
- `routes/console.php` schedules `sanctum:prune-expired --hours=24` daily.

## 2. Authentication flows (implemented)

### 2.1 Registration — `POST /api/v1/auth/register`

```
RegisterRequest (validation)
  → LandlordRegisterAction::execute()
      Organization::create(name, billing_email, trial_ends_at = now + trial_days(15))
        → slug generated; 5 default roles provisioned
      User::create(organization_id, owner_name, email, password, phone)
      user->createToken('api-token')->plainTextToken
  → ApiResponse::success(201)
      { status, message: "Registration successful",
        data: { user: {id, email}, token, token_type: "Bearer" } }
```

Validation rules (`RegisterRequest`):
- `organization_name`: required, string, max 250, unique in `organizations.name`.
- `owner_name`: required, string, max 250.
- `email`: required, email, unique in `users.email`.
- `billing_email`: required, email.
- `password`: required, confirmed, `Password::min(8)->mixedCase()->letters()->numbers()->symbols()->uncompromised()`.
- `phone`: required, numeric.

### 2.2 Login — `POST /api/v1/auth/login`

- `LoginRequest`: `email` required string; `password` required string min 6.
- Looks up `User::where('email', …)`, checks `Hash::check`.
- Wrong credentials → `401 INVALID_CREDENTIALS`.
- **Deletes all existing tokens** for the user, then creates a new token with
  abilities `['*']` and expiry `now + config('sanctum.expiry_days')`.
- Response: `200` envelope with `user.id`, `user.email`, `token`, `token_type`.
- Surface-specific logins (F-37): `POST /api/v1/renter/auth/login` and
  `POST /api/v1/platform/auth/login` use the same credential rules, token rotation
  and `INVALID_CREDENTIALS` response, but authenticate `Tenant` / `PlatformAdmin`
  on their own guards. See `docs/api/F-37-renter-and-platform-auth.md`.

### 2.3 Password reset

- `POST /api/v1/auth/forgot-password` → `Password::sendResetLink()` using the
  default `users` broker; success message or `422 RESET_LINK_FAILED`.
- `POST /api/v1/auth/reset-password` → `Password::reset()`; on success force-fills
  hashed password, new remember token, fires `PasswordReset` event; failure
  → `422 INVALID_RESET_TOKEN`.

### 2.4 Logout — `POST /api/v1/auth/logout` (auth required)

`LogoutController` invalidates the current token. (Implementation is a thin
controller; confirm exact token deletion behaviour during coding.)

### 2.5 Email verification

Staff registration does not require email verification in v1; no
verification-required middleware is applied and `users.email_verified_at` is
fixture data only. Renter verification **is implemented** (F-11):
`GET /api/v1/renter/auth/verify/{tenant}` is a signed route that sets
`tenants.email_verified_at` and appends a `tenant.email_verified` audit event.
(FR-AUTH-07.)

### 2.6 Renter authentication

Implemented in F-09…F-11: `Tenant` is `Authenticatable` with `HasApiTokens`,
`Notifiable` and `SoftDeletes`, on its own guard/provider with a password broker
and reset-token table. `POST /api/v1/renter/auth/register` creates the account,
returns a bearer token and a signed verification URL; all authenticated renter
routes use `auth:tenant`. A staff token cannot authenticate there (AD-03).

### 2.7 Staff identity — `GET /api/v1/auth/me`

`auth:sanctum` only. Returns the current staff user's identity, active
organization, active memberships and the roles/permissions effective in the
active organization. The active organization is read from the current token (or
the first active membership when no token organization is set); roles and
permissions from other organizations are never returned. Missing, expired,
renter or platform tokens receive `401 UNAUTHENTICATED`.

## 3. Authorization model

Three layers combine:

```
1. Tenancy       → BelongsToOrganization global scope (row-level)
2. Authentication→ auth:sanctum on all /api/v1 protected routes
3. Authorization → Policies ($this->authorize) + Spatie permissions ($user->can)
                   + explicit platform.* abilities (no Gate::before bypass)
```

### 3.1 Permission catalog (global, code-owned)

Seeded by `PermissionSeeder::PERMISSIONS`, guard `web`. 41 permissions:

| Domain | Permissions |
|--------|-------------|
| Properties | `properties.view`, `properties.create`, `properties.update`, `properties.delete` |
| Units | `units.view`, `units.create`, `units.update`, `units.delete` |
| Leases | `leases.view`, `leases.view_own`, `leases.create`, `leases.update`, `leases.terminate` |
| Rent charges | `rent_charges.view`, `rent_charges.view_own` |
| Payments | `payments.view`, `payments.view_own`, `payments.create`, `payments.create_own` |
| Maintenance | `maintenance_requests.view`, `maintenance_requests.view_own`, `maintenance_requests.view_assigned`, `maintenance_requests.create`, `maintenance_requests.update`, `maintenance_requests.update_assigned`, `maintenance_requests.assign` |
| Increments | `rent_increment_proposals.view`, `rent_increment_proposals.review` |
| Expenses | `expenses.view`, `expenses.create`, `expenses.update`, `expenses.delete` |
| Reports & audit | `reports.view`, `reports.export`, `audit.view` |
| Roles | `roles.view`, `roles.manage` |
| Users | `users.view`, `users.invite`, `users.update`, `users.delete` |

Orgs cannot invent new permissions; every entry maps to an actual authorization
check. If a check is added, the catalog + seeder must be updated.

### 3.2 Default roles (`config/role_templates.php`)

Roles are **org-scoped copies** created by `ProvisionDefaultRolesForOrganizationAction`
on `Organization::created`. `is_system = true` protects them from deletion.
F-06 added the source document's personas and three named bundles in
`config/permission_bundles.php`.

| Role | Bundle / permissions |
|------|----------------------|
| `org_admin`, `owner` | `full_access` — all staff permissions including `users.delete` |
| `property_manager`, `manager` | `edit_financials` — property/unit/lease updates, payments, increments, maintenance; no user/role management |
| `landlord`, `accountant` | `view_only` — read-only property/lease/financial views |
| `tenant` | `leases.view_own`, `rent_charges.view_own`, `payments.view_own`, `payments.create_own`, `maintenance_requests.view_own`, `maintenance_requests.create`. **Note:** renters do not receive Spatie roles. |
| `maintenance_staff` | `maintenance_requests.view_assigned`, `maintenance_requests.update_assigned`. |

### 3.3 Custom role management (implemented)

| Endpoint | Action | Rules |
|----------|--------|-------|
| `GET /roles` | `RoleController::index` | Roles in the active organization from `TenantContext`, with permissions. |
| `GET /roles/available-permissions` | `availablePermissions` | Full permission name list (for checkbox UI). |
| `POST /roles` | `CreateCustomRoleAction` | `name` + non-empty `permissions[]`; duplicate name in org → 422; unknown permission → 422; `is_system = false`, guard `web`. |
| `PUT /roles/{role}` | `UpdateRolePermissionsAction` | Replaces permissions; allowed even on system roles. |
| `DELETE /roles/{role}` | `DeleteRoleAction` | System role → 422; still assigned to a user → 422; otherwise deletes. |
| `POST /users/{targetUser}/role` | `UserRoleController::assign` | `role_id` required; role's org must equal target user's org, else 422; `syncRoles([$role])`. |

**Role lookup caveat:** because role names are no longer globally unique,
`App\Models\Role` overrides `findByName()` to scope by the resolved `TenantContext` organization (F-02)
(when authenticated) and `findById()` to match id + guard. Inside a request this
works; in seeders/jobs pass a **Role instance** rather than a name string.

### 3.4 Policies (per model)

Policies layer permission checks on top of tenancy. All use `$user->can(...)`, so
an org that customizes which role carries a permission is respected.

| Policy | Ability | Rule |
|--------|---------|------|
| `LeasePolicy` | `viewAny` | `leases.view` OR `leases.view_own`. |
| | `view` | `leases.view` → allow; else `leases.view_own` AND user is attached to the lease. **Note: current code queries `users.id` on the pivot which references `tenants` — see doc 13.** |
| | `create` | `leases.create`. |
| | `update` | `leases.update`. |
| | `terminate` | `leases.terminate`. |
| `RentIncrementProposalPolicy` | `viewAny` | `rent_increment_proposals.view`. |
| | `update` | `rent_increment_proposals.review` (review = approve/reject). |
| `RolePolicy` | `viewAny/create` | `roles.view` / `roles.manage`. |
| | `view/update/delete` | Same org as role AND corresponding permission. |
| `UserPolicy` | `viewAny` | `users.view`. |
| | `view` | Same org AND `users.view`. |
| | `update` | Same org AND `users.update`. |

Policies for Property, Unit, RentCharge, Payment and MaintenanceRequest are
implemented (F-03/F-05/F-13/F-20); their resource routes are live.

### 3.5 Platform identity and explicit abilities (F-01, implemented)

The former `is_platform_admin` boolean and `Gate::before` bypass were removed in
F-01 (DQ-02). Platform staff now authenticate as `PlatformAdmin` records on the
`platform` guard and receive only the explicit abilities defined in
`config/platform.php`:

- Roles: `admin` (`*`), `lead` (metadata + support + audit), `agent` (metadata
  read + grant; organization visibility only via an active support grant).
- Abilities are `platform.*` strings from `App\Shared\Authorization\PlatformAbilities`,
  registered individually with `Gate::define`. There is no blanket bypass.
- `GET /api/v1/platform/me` returns identity metadata and effective abilities.
- `SupportGrant` is a time-boxed, ticket-bound org/lease scope for agents.
- A `PlatformAdmin` is created only when `PLATFORM_ADMIN_EMAIL` and
  `PLATFORM_ADMIN_PASSWORD` are supplied; no credential is committed.
- Platform code must read metadata-only projections and must never touch
  tenant-scoped tables (AD-05).

### 3.6 Plan gating (implemented in F-03)

`CheckPlanStatus` (alias `check.plan`) is attached to the staff API middleware
group. It reads `organizations.subscription_status` and `trial_ends_at` and
returns 402 `PLAN_EXPIRED` where applicable. Credits are not used in v1
(DQ-03 accepted/resolved; no `credits` column).

## 4. Error responses relevant to auth

| Situation | HTTP | `error_code` |
|-----------|------|--------------|
| Bad login credentials | 401 | `INVALID_CREDENTIALS` |
| Missing/invalid token | 401 | `UNAUTHENTICATED` |
| Policy/permission denial | 403 | `UNAUTHORIZED` |
| Validation failure | 422 | `VALIDATION_ERROR` (with `errors` map) |
| Reset link failure | 422 | `RESET_LINK_FAILED` |
| Invalid reset token | 422 | `INVALID_RESET_TOKEN` |
| Plan expired / no credits | 402 | `PLAN_EXPIRED` / `INSUFFICIENT_CREDIT` |
