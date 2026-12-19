# Zoniq — Multi-Tenant Property Management SaaS (`pms-be`)

A Laravel 13 backend for property management: multiple property-management
companies (organizations) in one deployment with row-level isolation,
role-based access, lease/rent lifecycle management with full rent-history
tracking, an auto/manual-approval rent increment workflow, Stripe and SSLCommerz
payments, and maintenance request tracking.

This repository is the API backend. The Vue SPA lives in the sibling
`zoniq-ui` (`pms-fe`) repository. All released features **F-00…F-38** are
reviewed `APPROVED`; no feature is currently planned. Start with
[`docs/PROGRESS.md`](docs/PROGRESS.md) and
[`docs/18-feature-release-plan.md`](docs/18-feature-release-plan.md). Further
backend features require a new product decision.

## Requirements

- PHP 8.3+ (Laravel 13 requires 8.3–8.5; verified here on PHP 8.5.13)
- Composer
- MySQL 8+ or PostgreSQL 14+
- Redis (queue driver; cache and sessions use the database driver)

No Node.js or asset build is required — this repository serves the API only.
The root route renders a short static introduction.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# set DB_*, REDIS_*, APP_URL and FRONTEND_URL in .env, plus the payment
# credentials you need (STRIPE_* and/or SSLCZ_*), then:
php artisan migrate --seed
php artisan notifications:table
php artisan migrate

# optional: sample org/users/properties/leases/payments/etc. for local demos
php artisan db:seed --class=Database\\Seeders\\DemoDataSeeder

php artisan serve
```

`FRONTEND_URL` must be the Vue app's exact origin (scheme, host, port — no
path). It is used for CORS; see [Frontend authentication](#frontend-authentication).

> This scaffold ships its own `database/migrations/..._create_permission_tables.php`
> (already includes the `organization_id`/`is_system` columns on `roles`) and
> its own `config/permission.php` — you do **not** need to run
> `vendor:publish` for spatie/laravel-permission; doing so would overwrite
> these with the package's unmodified stubs.

To run the daily rent-increment check locally:

```bash
php artisan schedule:work
```

`DatabaseSeeder` intentionally seeds only base/system data (permissions, plans,
and a platform admin when `PLATFORM_ADMIN_*` is set). Demo business data is
separate and explicit:

```bash
php artisan db:seed --class=Database\\Seeders\\DemoDataSeeder
```

Demo logins (password: `password`), created by `DemoDataSeeder`:

| Role | Email |
|------|-------|
| Platform Admin | set `PLATFORM_ADMIN_EMAIL` / `PLATFORM_ADMIN_PASSWORD` before seeding |
| Org Admin | orgadmin@acme.test |
| Property Manager | manager@acme.test |
| Accountant | accountant@acme.test |
| Maintenance | maintenance@acme.test |
| Tenant | tenant@acme.test |

The demo lease is set to `manual_approval` with a 10% annual increment,
due 9 months from now — dispatch `ApplyDueRentIncrementsJob` manually (or
temporarily backdate `next_increment_due_date` in tinker) to see a proposal
get created end-to-end.

### Windows note (ext-pcntl / Horizon)

`laravel/horizon` isn't in `composer.json` by default — it depends on PHP's
`pcntl` extension, which only exists on Linux/macOS (it is not available on
native Windows PHP builds, including Herd on Windows). For local queue
processing, use:

```bash
php artisan queue:work
```

If you deploy to Linux (or develop inside WSL2/Docker), you can add Horizon
back for the dashboard:

```bash
composer require laravel/horizon
php artisan horizon:install
```

## Architecture

**Multi-tenancy** — single database, row-level isolation via `organization_id`
on every tenant-owned table, enforced by `App\Models\Concerns\BelongsToOrganization`
using the resolved `TenantContext`. Staff belong to organizations through the
`organization_user` pivot; the active organization is stored per Sanctum token
and propagated to queued jobs via hidden Context (AD-15). `users.organization_id`
is legacy fixture data only. Platform staff are a separate `PlatformAdmin`
identity with metadata-only access. See `docs/05-multi-tenancy.md`.

**Authorization** — Laravel Policies per model (`app/Policies`) combined with
`spatie/laravel-permission` roles. Org isolation is structural; policies
layer role rules on top.

**Business logic** lives in single-purpose Action classes (`app/Actions`),
not controllers:

| Action | Responsibility |
|--------|----------------|
| `GenerateRentChargeAction` | Creates a period's `RentCharge`, prorating for partial months, using the rent rate that was actually effective for that period |
| `ApplyRentIncrementAction` | Records a new `LeaseRentRevision` and updates the lease's cached current rent |
| `RaiseRentIncrementProposalAction` | Creates a pending `RentIncrementProposal` and notifies org admins/property managers |
| `ReviewRentIncrementProposalAction` | Approves (optionally with a manager override — fixed or percentage) or rejects a proposal; notifies tenants on approval |

### Rent history & increments

Rent is never a single mutable value — it's a **history of dated revisions**:

- `lease_rent_revisions` — one row per rate change, with `effective_from`/`effective_to`.
  `Lease::rentEffectiveOn($date)` looks up whichever revision was active on
  that date. `RentCharge` rows snapshot `amount_due` at creation time, so a
  regenerated invoice for a past period is unaffected by later rent changes.
- Each lease has an increment **policy**: `rent_increment_mode`
  (`auto` | `manual_approval` | `none`), `rent_increment_percent` or
  `rent_increment_flat_amount` (exactly one), and `rent_increment_frequency_months`.
- `ApplyDueRentIncrementsJob` runs daily (`routes/console.php`), finds leases
  whose `next_increment_due_date` has arrived, and:
  - **`auto`** → applies the increment immediately via `ApplyRentIncrementAction`.
  - **`manual_approval`** → creates a `RentIncrementProposal` (pending) and
    emails/notifies org admins & property managers. Nothing else happens
    until it's reviewed.
- A manager reviews via `POST /rent-increment-proposals/{id}/approve` or
  `/reject`. Approving can accept the system's `proposed_rent` as-is, or
  override it with `{"override_type": "fixed", "override_value": 12000}` or
  `{"override_type": "percentage", "override_value": 8}`. Both the original
  suggestion (`proposed_rent`) and what was actually applied (`approved_rent`)
  are stored for audit purposes. On approval, every tenant on the lease
  (co-tenants included) gets notified of the old rent, new rent, and
  effective date via `TenantRentIncrementApproved`.

### Roles & permissions (org-customizable)

- **Permissions are a single global catalog**, defined in code
  (`database/seeders/PermissionSeeder.php`) — each one maps to a real
  `$user->can('...')` check somewhere (e.g. `leases.create`,
  `rent_increment_proposals.review`). Orgs can't invent new permissions;
  that list is owned by what the app actually knows how to check.
- **Roles are org-scoped.** The `roles` table has an `organization_id`
  column — every org gets its *own* `org_admin`, `property_manager`,
  `landlord`, `tenant`, and `maintenance_staff` rows (not shared globally),
  auto-created the moment an `Organization` is created
  (`Organization::booted()` → `ProvisionDefaultRolesForOrganizationAction`,
  using the permission sets defined in `config/role_templates.php`).
- **Org admins can create custom roles** (`POST /roles`) and assign any
  subset of the global permission catalog to them
  (`CreateCustomRoleAction`), or edit an existing role's permissions,
  including the default ones (`PUT /roles/{role}`, `UpdateRolePermissionsAction`)
  — so an org can decide, say, that their `property_manager`s shouldn't be
  able to terminate leases, without touching code.
- **Default roles are protected from deletion**, not from editing —
  `is_system = true` blocks `DELETE /roles/{role}` (`DeleteRoleAction`) so
  nothing else in the app that assumes `org_admin` exists breaks, but their
  permission set is fully editable.
- **Platform-level admin** is a separate `PlatformAdmin` identity on the
  `platform` guard with explicit `platform.*` abilities from
  `config/platform.php`. There is no `users.is_platform_admin` flag and no
  `Gate::before` bypass. Role names remain org-scoped.
- **Technical caveat worth knowing:** because role *names* are no longer
  globally unique (every org has its own `org_admin`), spatie's built-in
  `Role::findByName('org_admin')` — used internally by `assignRole('name')`
  — is overridden in `App\Models\Role` to scope by the current
  authenticated user's organization automatically. That works fine inside a
  request. Outside one (seeders, queued jobs, tinker), pass a `Role`
  *instance* instead of a bare string — see how `DemoDataSeeder` does it —
  or the lookup has no organization to scope by.

### Payments

Two gateways are supported (F-14 and F-31):

- **Stripe** — PaymentIntents (`POST /payments/intent`) plus a signature-verified,
  idempotent webhook handler that checks `stripe_payment_intent_id` before
  recording a payment twice.
- **SSLCommerz** — hosted redirect sessions (`POST /payments/sslcommerz/session`,
  with a renter equivalent). A redirect is advisory only: settlement happens
  through IPN **plus** the Order Validation API, with an hourly reconciliation
  job, optional risk hold (`SSLCZ_RISK_HOLD`) and a refund API
  (`POST /payments/{payment}/refunds`). Credentials and callback URLs come
  from `config/sslcommerz.php` (`SSLCZ_*` env vars); the IPN URL must also be
  registered in the SSLCommerz merchant panel. Never commit store credentials.
- **bKash / Nagad** are display aliases routed through SSLCommerz in v1.
  The client selects a gateway explicitly via the payment method's `gateway`
  field (`stripe`, `sslcommerz` or `null`); SSLCommerz accepts BDT only.

See `docs/09-payments.md` and `app/Modules/Billing/SslCommerzPaymentService.php`.

### Money, dates and localization

Default currency is **BDT** (`config/localization.php`); an organization may
override it, but a single balance never mixes currencies. Money is exposed as
a decimal string with two digits; rent charges also carry `currency`,
`vat_rate`, `vat_amount` and `total_due` (VAT zero by default). Dates are
`YYYY-MM-DD`, timestamps are ISO-8601 with offset.

### API

JSON API v1 with four surfaces, each with its own guard and OpenAPI document:

| Surface | Prefix | Guard | Route file | Live document |
|---------|--------|-------|------------|---------------|
| Staff | `/api/v1` | `auth:sanctum` | `routes/v1/api_v1.php` | `APP_URL/docs/api.json` |
| Renter | `/api/v1/renter` | `auth:tenant` | `routes/v1/api_v1_renter.php` | `APP_URL/docs/renter.json` |
| Platform | `/api/v1/platform` | `auth:platform` | `routes/v1/api_v1_platform.php` | `APP_URL/docs/platform.json` |
| Webhooks | `/api/v1/webhooks` | signature only | `routes/v1/api_v1_webhooks.php` | `APP_URL/docs/webhooks.json` |

A token from one surface must never work on another; the separate documents
(AD-03) make that explicit. The documents are generated by Scramble and
pinned in `docs/api/openapi/`. After changing contracts locally, run
`php artisan scramble:clear` before re-exporting (`composer docs:api`).
Response conventions are summarized in `docs/api/_conventions.md` and
`docs/20-api-documentation-contract.md`: success
`{status, message, data}`, errors `{status: "error", error_code, message,
errors}` (branch on `error_code`, never message text), lists return `data`
as an array plus `meta`/`links`, `?page=` only, 20 per page.

### Frontend authentication

The Vue SPA authenticates with **Sanctum bearer tokens**, not session
cookies. `POST /api/v1/auth/login` returns a token (`token_type: Bearer`),
which the client sends as `Authorization: Bearer <token>`. The token records
the active organization, so no CSRF cookie, `withCredentials` or
`SANCTUM_STATEFUL_DOMAINS` are needed for the SPA.

- `config/cors.php` has `supports_credentials = false` and allows only the
  exact origin in `FRONTEND_URL` (a wildcard is not accepted by browsers when
  credentials are enabled, and is unnecessary for bearer tokens).
- The `sanctum` guard is explicitly bound to the `users` provider; renter and
  platform tokens cannot authenticate on the staff surface.
- `config/sanctum.php` still supports stateful cookie domains for
  first-party Blade sessions; the decoupled SPA does not use them.

**Why `guard_name` is unchanged:** spatie/laravel-permission matches a role by
the guard's *provider*, not its literal name. Staff roles use `guard_name =
'web'` and the `web`/`sanctum` guards both resolve the `users` provider.
Platform admins and renters are separate Authenticatable models on their own
guards/providers and deliberately have **no** Spatie roles; they use explicit
abilities and lease-membership checks respectively.

## Project status & documentation

All released features are reviewed `APPROVED` (F-00…F-21 on 2026-11-27,
F-22…F-31 on 2026-11-28, F-32…F-36 on 2026-11-29, F-37 on 2026-11-30,
F-38 on 2026-12-01).
Verification as of 2026-12-01: **210 tests / 900 assertions** passing with Pest, Pint green,
GitHub Actions CI green. Decisions AD-01…AD-19 and DQ-01…DQ-45 are accepted.
No feature is currently planned — new backend work requires a product decision.

| Document | Purpose |
|----------|---------|
| `docs/PROGRESS.md` | Single status file; read it before starting work |
| `docs/18-feature-release-plan.md` | F-00…F-31 release status |
| `docs/01-vision-and-scope.md` … `docs/22-deployment-runbook.md` | Product, domain, API and deployment specs |
| `docs/09-payments.md`, `docs/20-api-documentation-contract.md` | Payment and API contract details |
| `docs/api/openapi/` | Generated OpenAPI documents for all four surfaces |

## Testing focus areas

- `GenerateRentChargeAction` proration math, including a period that spans
  a rent-revision boundary
- `Lease::rentEffectiveOn()` returning the correct historical rate
- Rent increment flow: auto-apply advances `next_increment_due_date`;
  manual-approval creates exactly one pending proposal even if the job runs
  twice before review; approve with an override stores both `proposed_rent`
  and `approved_rent` correctly; reject leaves rent unchanged and reschedules
- Stripe webhook idempotency (replay same event twice → one `Payment` row)
- SSLCommerz settlement only after IPN + validation, risk hold and refunds
- Cross-tenant isolation — a `User` in org A cannot see/query org B's data,
  even via direct model queries
- Token isolation across the staff, renter and platform surfaces

Run the suite with `php artisan test --compact`, check style with
`vendor/bin/pint --test`, and regenerate contracts with `composer docs:api`.
