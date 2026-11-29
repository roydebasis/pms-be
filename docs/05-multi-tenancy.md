# 05 — Multi-Tenancy and Data Isolation

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

## 1. Strategy

Zoniq uses a **single database with row-level isolation**. Every
organization-owned table carries an `organization_id` column; queries are
automatically constrained to the authenticated user's organization.

This is implemented by `App\Models\Concerns\BelongsToOrganization` in two parts:

1. **`OrganizationScope` (global scope)** — on every query for a model using the
   trait, adds `where <table>.organization_id = <current user's organization_id>`
   when there is an authenticated user with an organization.
2. **Auto-fill on create** — when creating a model, if `organization_id` is not
   set and the authenticated user has one, it is filled automatically.

```php
// app/Models/Concerns/BelongsToOrganization.php (behaviour summary)
static::addGlobalScope(new OrganizationScope);

static::creating(function (Model $model) {
    if (! $model->organization_id && auth()->check() && auth()->user()->organization_id) {
        $model->organization_id = auth()->user()->organization_id;
    }
});

// OrganizationScope::apply()
if (auth()->check() && auth()->user()->organization_id) {
    $builder->where($model->getTable().'.organization_id', auth()->user()->organization_id);
}
// Platform admins (organization_id === null) and unauthenticated contexts: no constraint.
```

## 2. Which models are scoped

| Model | Uses `BelongsToOrganization` | Has `organization_id` | Notes |
|-------|------------------------------|------------------------|-------|
| `Property` | Yes | Yes | Also has `owner_id` → User. |
| `Unit` | Yes | Yes | Also hangs off a property. |
| `Lease` | Yes | Yes | |
| `LeaseRentRevision` | Yes | Yes | |
| `RentIncrementProposal` | Yes | Yes | |
| `RentCharge` | Yes | Yes | |
| `Payment` | Yes | Yes | |
| `MaintenanceRequest` | Yes | Yes | |
| `Organization` | No (is the scope target) | — | |
| `User` | No | Yes | Queried by policy/controller with explicit org checks. |
| `Role` | No | Yes | Custom `findByName()` scopes by current org. |
| `Tenant` (renter) | **No — deliberate** | No | Can belong to several organizations via leases. |
| Pivot/financial support tables | No model using trait | Mostly via parent | `lease_renters`, comments, attachments, pivots. |

## 3. Scope behaviour matrix

| Context | `auth()->check()` | User `organization_id` | Result |
|---------|-------------------|------------------------|--------|
| Normal staff request | true | e.g. 5 | All queries restricted to `organization_id = 5`; new rows auto-filled with 5. |
| Platform admin request | true | `null` (`is_platform_admin=true`) | **No filter** — sees all organizations; new rows are *not* auto-filled. |
| Unauthenticated (seeders, tinker, jobs) | false | — | **No filter** — must set `organization_id` manually. |
| Renter (`tenant` guard) request | true (Tenant model) | property does not exist | No filter. Renter endpoints must add explicit lease-membership constraints (see §6). |

> **DQ-02 (ACCEPTED / RESOLVED; implemented in F-01):** the platform-admin row above
> describes historical code only. `users.is_platform_admin` and `Gate::before` were
> removed; platform staff are now a separate `platform_admins` identity on the
> `platform` guard with explicit `platform.*` abilities and metadata-only projections.
>
> **Security note:** the scope is only as strong as its use. Any code path that
> calls `withoutGlobalScopes()` (jobs, reports) becomes responsible for filtering.
> Any query on models **without** the trait (`User`, `Role`, pivot tables) must be
> explicitly scoped in the controller/policy.

## 4. Organization lifecycle and provisioning

```
POST /api/v1/auth/register
  → LandlordRegisterAction
      → Organization::create()                 (slug generated on creating)
          → Organization::created hook
              → ProvisionDefaultRolesForOrganizationAction
                  → 5 org-scoped roles with config/role_templates permissions
      → User::create(organization_id = org.id)  (owner / first admin)
      → user->createToken('api-token')
```

- Slug generation is idempotent-ish: it loops until a free slug is found
  (`acme`, `acme-2`, …).
- Re-running the role provisioning action is safe (`firstOrCreate` +
  `syncPermissions`) — config template changes propagate to existing orgs when
  the action is re-run.
- Deleting an organization cascades to almost all child rows (see doc 8 / 4).

## 5. Background jobs and the scope

`ApplyDueRentIncrementsJob` runs daily at 02:00 with no authenticated user, so the
global scope would normally be a no-op. It explicitly calls:

```php
Lease::withoutGlobalScopes()
    ->where('status', 'active')
    ->whereIn('rent_increment_mode', ['auto', 'manual_approval'])
    ->whereNotNull('next_increment_due_date')
    ->where('next_increment_due_date', '<=', now()->toDateString())
    ->chunkById(100, ...);
```

Each `Lease` carries its `organization_id`, and the actions copy it onto every
created revision/proposal/charge (`'organization_id' => $lease->organization_id`).
Notifications to org admins are found with
`User::where('organization_id', $lease->organization_id)->role([...])` — an
explicit org filter, because `User` has no global scope.

**Rule for future jobs:** any new job must either (a) run `withoutGlobalScopes()`
and set `organization_id` from the parent entity, or (b) impersonate a user of
the target org. Never rely on `auth()` inside a queued job.

## 6. Renters (cross-organization identities)

A `Tenant` has no `organization_id`. The link to an organization is through the
lease:

```
Tenant ──< lease_renters >── Lease(organization_id) ──> Organization
```

Consequences:

- A renter can hold leases with organization A and organization B simultaneously.
- Renter-facing queries must be constrained by `whereHas('leases', ...)` /
  `lease_renters` membership, e.g.
  `$tenant->leases()->where('organization_id', $orgId)`.
- The `tenant` guard authenticates a different model; if staff-scoped models with
  the global scope are used in a renter portal, ensure no accidental unrestricted
  access — prefer explicit `lease_renters` checks (via `RenterLeaseAccess`, as
  `LeasePolicy::view` intends).
- `paid_by_user_id` on payments currently points at a **staff** `User`. DQ-05 is
  **ACCEPTED / RESOLVED** (Planned): nullable polymorphic payer — `paid_by_tenant_id`
  alongside `paid_by_user_id` — so renters can pay directly.

## 7. "Multiple companies under one login" (DQ-01)

The product brief asks for users who manage *multiple companies*. **DQ-01 is
ACCEPTED / RESOLVED and implemented in F-02:** option A — the membership pivot
(`organization_user`) plus a per-token/session active organization, never using
`users.organization_id` as runtime authority. The two candidate designs below
are kept for historical context; option B is not the target design.

| Option | Shape | Pros | Cons |
|--------|-------|------|------|
| A — Membership pivot | `organization_user(organization_id, user_id, role…)`; active org held in session. | True multi-org per user; no mutation of identity. | Requires changes to scope (session-based org resolution), role lookup, login payload and every org check. |
| B — Switchable `organization_id` | User keeps one `organization_id`; "switch company" updates it (and re-issues token/session). | Minimal schema change; current scope works unchanged. | Only one active company at a time; user must switch; needs care with concurrent sessions. |

The legacy `users.organization_id` column remains only as backfilled fixture
data; `OrganizationContext` resolves the active organization from token →
session → first active membership, and publishes it into hidden Context for
queued jobs. `POST /api/v1/organizations/{organization}/activate` switches the
current token only. Acceptance criteria are in FR-ORG-06 / US-10.

## 8. Isolation test checklist (for the implementation phase)

- User in org A cannot list, fetch, update or delete org B's properties, units,
  leases, charges, payments, revisions, proposals or maintenance requests.
- Role from org B cannot be assigned to a user in org A (`UserRoleController` already checks).
- `User::where(...)` and `Role::where(...)` queries in controllers include explicit
  org constraints.
- A job run with no auth never mixes data between leases of different orgs.
- Platform admin sees all orgs; a non-admin with `organization_id = null` is not
  accidentally created.
- Direct model queries (not just HTTP endpoints) obey the scope — Pest feature
  tests should assert this.

## 9. Future isolation roadmap (AD-15, accepted 2026-11-27)

The current single-database, row-level strategy is retained. It is the best fit
for this product because the renter portal and reporting deliberately aggregate
across organizations; physically partitioning every organization would turn the
core cross-org views into N-database fan-out.

The accepted evolution path is:

1. **Now:** shared MySQL database, `organization_id` scopes, centralized
   authorization and the cross-org test matrix in doc 18 §5.
2. **F-02:** introduce `TenantContext`, resolving `{ organization_id, connection }`.
   The `connection` is always `null` today; every scope, policy and job reads the
   context instead of reaching for `auth()->user()->organization_id` directly.
3. **Cross-org reads:** the renter portal (F-17/F-18) and reports (F-25) consume
   projections/read models rather than joining operational tables across orgs.
   This keeps a future fan-out behind a contract.
4. **If stronger isolation becomes required:** prefer **PostgreSQL with row-level
   security** (same schema, DB-enforced tenant filter) or PostgreSQL schemas.
   MySQL has no RLS; its only equivalent is a whole database per tenant.
5. **Only for exceptional tenants:** dedicated databases as a hybrid exception
   (very large tenants, data residency, per-tenant backup/restore). Shared tenants
   remain on the common database.

**Explicitly not adopted:** one database per organization by default. It would
require a control-plane database for organizations/plans/platform admins and the
global `tenants` identity, would break the `organization_renters.tenant_id →
tenants.id` foreign key, and would make the cross-org renter portal and F-25
reports materially harder. The `TenantContext` abstraction is the cheap hedge
that keeps all of these options open without paying their cost today.
