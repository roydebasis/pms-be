# PropManage â€” Multi-Tenant Property Management SaaS

A Laravel 13 property management system: multiple property management
companies (organizations) in one deployment, role-based access, lease/rent
lifecycle management with full rent-history tracking, an auto/manual-approval
rent increment workflow, Stripe payments, and maintenance request tracking.

> **Note on this scaffold:** hand-built (models, migrations, actions,
> policies, jobs, notifications) rather than generated via `laravel new`,
> because the environment it was created in had no access to packagist.org.
> Run the setup steps below on your own machine â€” Composer works normally there.
>
> Targets **Laravel 13** (current major as of March 2026 â€” Laravel 11 hit
> end-of-security-support on March 12, 2026, so 13 is the right default for
> a new project, not just the newest). If `composer install` flags any one
> package as not yet supporting Laravel 13, paste the exact error back and
> that single constraint can be pinned precisely rather than guessed at.

## Requirements
- PHP 8.3+ (Laravel 13 requires 8.3â€“8.5)
- Composer
- MySQL 8+ or PostgreSQL 14+
- Redis (queues, cache, sessions)
- Node 18+ (frontend assets)

## Setup

## Windows note (ext-pcntl / Horizon)

`laravel/horizon` isn't in `composer.json` by default â€” it depends on
PHP's `pcntl` extension, which only exists on Linux/macOS (it's not
available on native Windows PHP builds at all, including Herd on Windows).
For local queue processing, just use:

```bash
php artisan queue:work
```

If you deploy to Linux (or develop inside WSL2/Docker), you can add
Horizon back for the nicer dashboard:

```bash
composer require laravel/horizon
php artisan horizon:install
```


```bash
composer install
cp .env.example .env
php artisan key:generate

# set DB_* and REDIS_* values in .env, then:
php artisan migrate --seed

php artisan notifications:table
php artisan migrate

npm install && npm run build
php artisan serve
```

> This scaffold ships its own `database/migrations/..._create_permission_tables.php`
> (already includes the `organization_id`/`is_system` columns on `roles`) and
> its own `config/permission.php` â€” you do **not** need to run
> `vendor:publish` for spatie/laravel-permission; doing so would overwrite
> these with the package's unmodified stubs.

To run the daily rent-increment check locally:
```bash
php artisan schedule:work
```

Demo logins (password: `password`), created by the seeder:

| Role | Email |
|---|---|
| Platform Admin | set `PLATFORM_ADMIN_EMAIL` / `PLATFORM_ADMIN_PASSWORD` |
| Org Admin | orgadmin@acme.test |
| Tenant | tenant@acme.test |

The seeded lease is set to `manual_approval` with a 10% annual increment,
due 9 months from now â€” dispatch `ApplyDueRentIncrementsJob` manually (or
temporarily backdate `next_increment_due_date` in tinker) to see a proposal
get created end-to-end.

## Architecture

**Multi-tenancy** â€” single database, row-level isolation via `organization_id`
on every tenant-owned table, enforced by `App\Models\Concerns\BelongsToOrganization`
using the resolved `TenantContext`. Staff belong to organizations through the
`organization_user` pivot; the active organization is stored per Sanctum token
and propagated to queued jobs via hidden Context (AD-15). `users.organization_id`
is legacy fixture data only. Platform staff are a separate `PlatformAdmin`
identity with metadata-only access. See `docs/05-multi-tenancy.md`.

**Authorization** â€” Laravel Policies per model (`app/Policies`) combined with
`spatie/laravel-permission` roles. Org isolation is structural; policies
layer role rules on top.

**Business logic** lives in single-purpose Action classes (`app/Actions`),
not controllers:

| Action | Responsibility |
|---|---|
| `GenerateRentChargeAction` | Creates a period's `RentCharge`, prorating for partial months, using the rent rate that was actually effective for that period |
| `ApplyRentIncrementAction` | Records a new `LeaseRentRevision` and updates the lease's cached current rent |
| `RaiseRentIncrementProposalAction` | Creates a pending `RentIncrementProposal` and notifies org admins/property managers |
| `ReviewRentIncrementProposalAction` | Approves (optionally with a manager override â€” fixed or percentage) or rejects a proposal; notifies tenants on approval |

### Rent history & increments

Rent is never a single mutable value â€” it's a **history of dated revisions**:

- `lease_rent_revisions` â€” one row per rate change, with `effective_from`/`effective_to`.
  `Lease::rentEffectiveOn($date)` looks up whichever revision was active on
  that date. `RentCharge` rows snapshot `amount_due` at creation time, so a
  regenerated invoice for a past period is unaffected by later rent changes.
- Each lease has an increment **policy**: `rent_increment_mode`
  (`auto` | `manual_approval` | `none`), `rent_increment_percent` or
  `rent_increment_flat_amount` (exactly one), and `rent_increment_frequency_months`.
- `ApplyDueRentIncrementsJob` runs daily (`routes/console.php`), finds leases
  whose `next_increment_due_date` has arrived, and:
  - **`auto`** â†’ applies the increment immediately via `ApplyRentIncrementAction`.
  - **`manual_approval`** â†’ creates a `RentIncrementProposal` (pending) and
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

**Payments** â€” Stripe PaymentIntents + webhook handler that verifies
signatures and is idempotent (checks `stripe_payment_intent_id` before
recording a payment twice).

**API** â€” JSON API v1 with four surfaces: staff (`routes/v1/api_v1.php`,
`auth:sanctum`), renter (`routes/v1/api_v1_renter.php`, `auth:tenant`), platform
(`routes/v1/api_v1_platform.php`, `auth:platform`) and signature-verified webhooks
(`routes/v1/api_v1_webhooks.php`). OpenAPI specs live in `docs/api/openapi/`.

### Roles & permissions (org-customizable)

- **Permissions are a single global catalog**, defined in code
  (`database/seeders/PermissionSeeder.php`) â€” each one maps to a real
  `$user->can('...')` check somewhere (e.g. `leases.create`,
  `rent_increment_proposals.review`). Orgs can't invent new permissions;
  that list is owned by what the app actually knows how to check.
- **Roles are org-scoped.** The `roles` table has an `organization_id`
  column â€” every org gets its *own* `org_admin`, `property_manager`,
  `landlord`, `tenant`, and `maintenance_staff` rows (not shared globally),
  auto-created the moment an `Organization` is created
  (`Organization::booted()` â†’ `ProvisionDefaultRolesForOrganizationAction`,
  using the permission sets defined in `config/role_templates.php`).
- **Org admins can create custom roles** (`POST /roles`) and assign any
  subset of the global permission catalog to them
  (`CreateCustomRoleAction`), or edit an existing role's permissions,
  including the default ones (`PUT /roles/{role}`, `UpdateRolePermissionsAction`)
  â€” so an org can decide, say, that their `property_manager`s shouldn't be
  able to terminate leases, without touching code.
- **Default roles are protected from deletion**, not from editing â€”
  `is_system = true` blocks `DELETE /roles/{role}` (`DeleteRoleAction`) so
  nothing else in the app that assumes `org_admin` exists breaks, but their
  permission set is fully editable.
- **Platform-level admin** is a separate `PlatformAdmin` identity on the
  `platform` guard with explicit `platform.*` abilities from
  `config/platform.php`. There is no `users.is_platform_admin` flag and no
  `Gate::before` bypass. Role names remain org-scoped.
- **Technical caveat worth knowing:** because role *names* are no longer
  globally unique (every org has its own `org_admin`), spatie's built-in
  `Role::findByName('org_admin')` â€” used internally by `assignRole('name')`
  â€” is overridden in `App\Models\Role` to scope by the current
  authenticated user's organization automatically. That works fine inside a
  request. Outside one (seeders, queued jobs, tinker), pass a `Role`
  *instance* instead of a bare string â€” see how `DatabaseSeeder` does it â€”
  or the lookup has no organization to scope by.

### Decoupled Vue SPA frontend (Sanctum)

If the frontend is a separate Vue app rather than server-rendered
Blade/Inertia, use **Sanctum's SPA authentication**, not API tokens â€” it's
first-party (your own frontend), so it should authenticate the same way a
monolithic app would: via a session cookie, not a Bearer token. This also
means every role/permission in this scaffold keeps `guard_name = 'web'`
unchanged â€” see the caveat below for why.

1. **`.env`** â€” list the Vue app's origin (scheme+host+port, no path):
   ```
   SANCTUM_STATEFUL_DOMAINS=localhost:5173
   SESSION_DOMAIN=localhost
   ```
2. **CORS** (`config/cors.php`) â€” `supports_credentials` must be `true`, and
   `allowed_origins` must list the Vue app's exact origin (not `*` â€” cookies
   don't work with a wildcard origin).
3. **Vue side** â€” before logging in, `GET /sanctum/csrf-cookie`, then POST
   to your login route. Every request needs `withCredentials: true` (axios)
   or `credentials: 'include'` (fetch) so the session cookie is sent.
4. Protect staff API routes with `auth:sanctum` in `routes/v1/api_v1.php`. The
   `sanctum` guard is explicitly bound to the `users` provider; renter and
   platform tokens cannot authenticate there.

**Why `guard_name` is unchanged:** spatie/laravel-permission matches a role by
the guard's *provider*, not its literal name. Staff roles use `guard_name =
'web'` and the `web`/`sanctum` guards both resolve the `users` provider.
Platform admins and renters are separate Authenticatable models on their own
guards/providers and deliberately have **no** Spatie roles; they use explicit
abilities and lease-membership checks respectively.

## Suggested next steps (in build order)

1. Auth scaffolding: install Sanctum, add login/register controllers.
2. `PropertyController`, `UnitController`, `LeaseController` (CRUD + policies
   wired via `authorizeResource`) â€” referenced in `routes/v1/api_v1.php` and
   scheduled in F-05 of `docs/18-feature-release-plan.md`.
3. Stripe: PaymentIntent creation endpoint + webhook handler + `Payment`
   recording, tested with the Stripe CLI.
4. `SendRentDueReminder` / `SendLeaseExpiryWarning` queued jobs, scheduled
   alongside `ApplyDueRentIncrementsJob`.
5. Maintenance request flow + SLA breach detection job.
6. Dashboard summary endpoint (occupancy %, rent collected vs outstanding).
7. Pest tests â€” see focus areas below.
8. Docker + GitHub Actions CI + deploy.

## Testing focus areas (what actually demonstrates rigor)

- `GenerateRentChargeAction` proration math, including a period that spans
  a rent-revision boundary
- `Lease::rentEffectiveOn()` returning the correct historical rate
- Rent increment flow: auto-apply advances `next_increment_due_date`;
  manual-approval creates exactly one pending proposal even if the job runs
  twice before review; approve with an override stores both `proposed_rent`
  and `approved_rent` correctly; reject leaves rent unchanged and reschedules
- Stripe webhook idempotency (replay same event twice â†’ one `Payment` row)
- Cross-tenant isolation â€” a `User` in org A cannot see/query org B's data,
  even via direct model queries
