# 04 — Database Schema (Implemented)

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

Source: `database/migrations/*` in this repository. This document describes the
**implemented** schema, not just the ERD. Types are MySQL-style Eloquent schema
types. `bigint id PK` is an auto-incrementing unsigned big integer (`$table->id()`).
Soft-deleted tables carry `deleted_at` (nullable timestamp). `timestamps()` adds
`created_at` / `updated_at`.

## 1. Table inventory

| Group | Tables |
|-------|--------|
| Core tenancy / auth | `organizations`, `users`, `tenants`, `password_reset_tokens`, `tenant_password_reset_tokens`, `sessions`, `personal_access_tokens` |
| Property hierarchy | `properties`, `units` |
| Leasing & rent | `leases`, `lease_renters`, `lease_rent_revisions`, `rent_increment_proposals`, `rent_charges`, `payments` |
| Maintenance | `maintenance_requests`, `maintenance_request_attachments`, `maintenance_request_comments` |
| Expenses / reports | `expenses` |
| Payment proof | `payment_proofs` |
| Audit | `audit_events` |
| Gateway sessions/refunds | `payment_sessions`, `payment_refunds` |
| RBAC (Spatie) | `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` |
| Framework | `notifications`, `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks` |

---

## 2. Core tenancy and authentication

### 2.1 `organizations` — `2026_09_01_000001_create_organizations_table.php`

| Column | Type | Null | Notes |
|--------|------|------|-------|
| `id` | bigint PK | no | |
| `name` | string | no | Unique validated at registration. |
| `slug` | string | no | **Unique**; generated on create only when not supplied (append `-2`, `-3`, … on collision; F-03). |
| `billing_email` | string | yes | |
| `stripe_customer_id` | string | yes | Indexed. |
| `plan_id` | bigint FK → `plans`, nullable | yes | Added in `2026_11_27_150513`; `nullOnDelete` (F-04). |
| `subscription_status` | string | no | Default `trialing`. |
| `trial_ends_at` | timestamp | yes | |
| `settings` | json | yes | Cast to array in model. |
| `created_at`, `updated_at` | timestamp | | |
| `deleted_at` | timestamp | yes | Soft deletes. |

**Model behaviour:** `Organization::creating` generates a slug only when none
was supplied; `Organization::created` provisions default roles; `isOnTrial()`
checks status `trialing` and future trial date.

### 2.2 `plans` — `2026_11_27_150512_create_plans_table.php` (F-04)

| Column | Type | Null | Notes |
|--------|------|------|-------|
| `id` | bigint PK | no | |
| `name` | string | no | |
| `slug` | string | no | **Unique**. |
| `amount` | decimal(10,2) | no | Default 0. |
| `currency` | string(3) | no | Default `BDT` (AD-12). |
| `billing_interval` | enum | no | `monthly` (default) / `yearly`. |
| `trial_days` | unsignedSmallInt | no | Default 0. |
| `is_active` | boolean | no | Default true. |
| timestamps | | | |

### 2.2 `users` — `2026_09_01_000002_create_users_table.php`

| Column | Type | Null | Notes |
|--------|------|------|-------|
| `id` | bigint PK | no | |
| `organization_id` | bigint FK → `organizations` | yes | `nullOnDelete`. Indexed. Null = platform admin. |
| `name` | string | no | |
| `email` | string | no | **Unique**. |
| `email_verified_at` | timestamp | yes | |
| `password` | string | no | Hashed cast. |
| `phone` | string | yes | |
| `is_platform_admin` | bool | no | Default `false`; bypasses all abilities via `Gate::before`. |
| `remember_token` | string | yes | |
| `created_at`, `updated_at`, `deleted_at` | | | Soft deletes. |

**Indexes:** `organization_id`. **Traits:** `HasApiTokens`, `HasFactory`,
`HasRoles`, `Notifiable`, `SoftDeletes`. **Relations:** `organization()`,
`ownedProperties()` (via `properties.owner_id`), `isSuperAdmin()`.

### 2.3 `tenants` — `2026_09_01_000005_create_tenants_table.php`

| Column | Type | Null | Notes |
|--------|------|------|-------|
| `id` | bigint PK | no | |
| `name` | string | no | |
| `email` | string | yes | **Unique** (nullable). |
| `phone` | string | yes | |
| `email_verified_at` | timestamp | yes | |
| `password` | string | no | Hashed. |
| `remember_token` | string | yes | |
| `created_at`, `updated_at`, `deleted_at` | | | Soft deletes. |

**Key design note (in migration comment):** renters are deliberately **not** in
`users` and carry no `organization_id`; one renter can have leases with several
organizations. They authenticate on the `tenant` guard. No Spatie roles.

### 2.4 Auth support tables

| Table | Columns | Notes |
|-------|---------|-------|
| `password_reset_tokens` | `email` (PK), `token`, `created_at` | Staff broker (`users`). |
| `tenant_password_reset_tokens` | `email` (PK), `token`, `created_at` | Renter broker (`tenants`). |
| `sessions` | `id` (PK), `user_id` (indexed, nullable), `ip_address(45)`, `user_agent`, `payload` (longText), `last_activity` (indexed) | Session driver storage. |
| `personal_access_tokens` | `id`, `tokenable_type`, `tokenable_id` (morphs), `name`, `token` (64, **unique**), `abilities` (text), `last_used_at`, `expires_at` (indexed), timestamps | Sanctum. `tokenable` may be `User` or `Tenant`. |

---

## 3. Property hierarchy

### 3.1 `properties` — `2026_09_01_000003_create_properties_table.php`

| Column | Type | Null | Notes |
|--------|------|------|-------|
| `id` | bigint PK | no | |
| `organization_id` | bigint FK → `organizations` | no | `cascadeOnDelete`. Indexed. |
| `owner_id` | bigint FK → `users` | yes | `nullOnDelete`. Optional staff owner/landlord. |
| `name` | string | no | |
| `type` | enum | no | `residential` (default) / `commercial` / `mixed`. |
| `address_line_1` | string | no | |
| `address_line_2` | string | yes | |
| `city` | string | no | |
| `state` | string | yes | |
| `postal_code` | string | yes | |
| `country` | string(2) | no | Default `US`. |
| `lat`, `lng` | decimal(10,7) | yes | Optional geo-coordinates. |
| timestamps, soft deletes | | | |

### 3.2 `units` — `2026_09_01_000004_create_units_table.php`

| Column | Type | Null | Notes |
|--------|------|------|-------|
| `id` | bigint PK | no | |
| `organization_id` | bigint FK → `organizations` | no | `cascadeOnDelete`. |
| `property_id` | bigint FK → `properties` | no | `cascadeOnDelete`. |
| `unit_number` | string | no | **Unique with `property_id`.** |
| `bedrooms` | unsignedTinyInt | no | Default 0. |
| `bathrooms` | decimal(3,1) | no | Default 0. |
| `square_feet` | unsignedInt | yes | |
| `base_rent` | decimal(10,2) | no | |
| `status` | enum | no | `vacant` (default) / `occupied` / `under_maintenance` / `listed`. |
| timestamps, soft deletes | | | |

**Indexes:** `(property_id, unit_number)` unique; `(organization_id, status)`.

---

## 4. Leasing, rent and payments

### 4.1 `leases` — `2026_09_01_000006_create_leases_table.php` + `…000010_add_rent_increment_policy_to_leases_table.php`

| Column | Type | Null | Notes |
|--------|------|------|-------|
| `id` | bigint PK | no | |
| `organization_id` | bigint FK → `organizations` | no | `cascadeOnDelete`. |
| `unit_id` | bigint FK → `units` | no | `cascadeOnDelete`. |
| `start_date`, `end_date` | date | no | |
| `monthly_rent` | decimal(10,2) | no | **Display cache only** — billing uses revisions. |
| `security_deposit` | decimal(10,2) | no | Default 0. |
| `security_deposit_refunded` | decimal(10,2) | yes | |
| `rent_due_day` | unsignedTinyInt | no | Default 1; clamped to days in month when generating charges. |
| `late_fee_grace_days` | unsignedTinyInt | no | Default 3. |
| `late_fee_type` | enum | no | `flat` (default) / `percentage`. |
| `late_fee_amount` | decimal(10,2) | no | Default 0. |
| `status` | enum | no | `draft` (default) / `active` / `renewal_pending` / `expired` / `terminated`. |
| `signed_at` | timestamp | yes | |
| `document_path` | string | yes | |
| `rent_increment_mode` | enum | no | `auto` / `manual_approval` (default) / `none`. |
| `rent_increment_percent` | decimal(5,2) | yes | Mutually exclusive with flat amount (rule BR-14). |
| `rent_increment_flat_amount` | decimal(10,2) | yes | |
| `rent_increment_frequency_months` | unsignedSmallInt | no | Default 12. |
| `rent_increment_proposal_lead_days` | unsignedSmallInt | no | Default 7 (F-15); 0 = raise on due date. |
| `next_increment_due_date` | date | yes | **Indexed**; job filters on `<= today`. |
| timestamps, soft deletes | | | |

**Indexes:** `(organization_id, status)`, `end_date`, `next_increment_due_date`.

### 4.2 `lease_renters` — `2026_11_27_154946_create_lease_renters_table.php` (F-07)

Effective-dated, org-scoped membership; replaces the old `lease_tenants` pivot.

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → `organizations` | `BelongsToOrganization`. |
| `lease_id` | bigint FK → `leases` | `cascadeOnDelete`. |
| `organization_renter_id` | bigint FK → `organization_renters` | The org's profile, not the global tenant. |
| `tenant_id` | bigint FK → `tenants`, nullable | Denormalized global renter id used by the `Tenant ↔ Lease` pivot relations; backfilled and kept in sync by the single write path. |
| `renter_role` | string enum | `primary`/`co_tenant`/`guarantor`/`other`. |
| `invitation_status` | string enum | `not_invited`/`pending`/`accepted`/`declined`/`expired`/`cancelled`. |
| `tenancy_access_status` | string enum | `pending`/`active`/`window`/`read_only`/`ended`/`revoked`. |
| `effective_from`, `effective_to` | date, nullable | Membership validity window. |
| `started_at`, `ended_at`, `revoked_at` | timestamp, nullable | Lifecycle audit. |
| timestamps | | |

**Unique:** `(organization_id, lease_id, organization_renter_id)`. Indexes on
`(organization_id, lease_id)`, `(organization_renter_id, tenancy_access_status)`
and `(lease_id, tenant_id)`.

### 4.2a Participant tables (F-08)

- `lease_occupants`: org/lease scoped; `submitted_by_tenant_id` (nullable), name,
  phone, mobile, email, relationship, `identity_document_type` (nullable),
  `identity_document_number` (nullable, **encrypted cast**), `date_of_birth`.
  Information only — no account or invitation.
- `lease_guarantors`: org/lease scoped; name, email, phone, `portal_access`
  (default false). Separate from tenant membership.
- `renter_audit_logs`: append-only event table (`event_type`, `actor_type`,
  `actor_id`, org/tenant/profile/lease/invitation refs, `meta` JSON, ip,
  user_agent, `created_at`). Used by invitations and participant mutations.
- `renter_invitations` (F-10): org + profile scoped, normalized email, unique
  SHA-256 token hash, `invitation_type`, `status`, `expires_at`, `accepted_at`,
  `invited_by_user_id`, `context` JSON. Tokens are single-use and expiring.
- `documents` (F-19): org/lease scoped, `category`, `name`, private `path`,
  `uploaded_by_user_id`. Served only via signed URLs.
- `rent_charges` invoice fields (F-16): `invoice_delivery_status` (`not_sent`/
  `sent`/`failed`), `invoice_delivery_attempts`, `invoice_delivery_failed_at`,
  `invoice_pdf_path`.

> **Cutover (complete):** `2026_11_27_154947` renamed the old pivot to
> `lease_tenants_legacy` and backfilled `lease_renters`. F-23
> (`2026_11_28_044832`) dropped the read-only `lease_tenants` compatibility
> view after `tenant_id` was added to `lease_renters`
> (`2026_11_28_045730`). The legacy table is retained for history only;
> all reads and writes use `lease_renters`. No dual writes.

### 4.2.1 R6 additions (F-24…F-27)

- `expenses`: `organization_id`, `property_id` (both cascade), `category`
  (`maintenance`/`utilities`/`repairs`/`other`), `amount`, `spent_at`,
  `vendor`, `note`, private `receipt_path`; indexes on
  `(organization_id, category)`, `(organization_id, spent_at)`,
  `(property_id, spent_at)`.
- `payment_proofs`: `organization_id`, `payment_id`, `lease_id` (cascade),
  nullable `uploaded_by_user_id` / `uploaded_by_tenant_id` (null on delete),
  private `path`, `original_name`, `mime`, `size`; indexes on
  `(organization_id, payment_id)` and `payment_id`. Storage paths are never
  serialized to API responses.
- `units` gains `type` (`flat`/`shop`/`office`/`other`, default `flat`),
  nullable `floor` and nullable `vacant_since`, plus index
  `(organization_id, status, vacant_since)`. Existing vacant units were
  backfilled with `created_at`.
- `organization_renters.nid` is optional and hidden from all API serialization;
  `documents` gains nullable `organization_renter_id` and `property_id` with
  category-scoped indexes.
- `audit_events` is append-only: nullable `organization_id`, `actor_type`,
  `actor_id`, `entity_type`, `entity_id`, `action`, JSON `before`/`after`, `ip`,
  `user_agent`, `created_at`; indexes on `(organization_id, created_at)`,
  `(organization_id, entity_type, entity_id)` and `(actor_type, actor_id)`.
- `rent_charges` gains `currency` (default `BDT`), `vat_rate` and `vat_amount`
  (both default `0`); balances include VAT and never mix currencies.
- F-31: `payment_sessions` holds the local SSLCommerz session (`tran_id` unique,
  `sessionkey`, `val_id`, `bank_tran_id`, `status`, `allocated_at`, `meta`,
  `expires_at`); `payment_refunds` holds refund lifecycle (`refund_trans_id`
  unique, `refund_ref_id` unique, `status`, `applied_at`).
  `payments.method` accepts `sslcommerz` in addition to the prior methods.

### 4.3 `lease_rent_revisions` — `…000009_create_lease_rent_revisions_table.php`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → `organizations` | `cascadeOnDelete`. |
| `lease_id` | bigint FK → `leases` | `cascadeOnDelete`. |
| `monthly_rent` | decimal(10,2) | New rate. |
| `effective_from` | date | Start of validity. |
| `effective_to` | date, nullable | End of validity; null = open-ended current rate. |
| `reason` | string, nullable | e.g. "Annual increment", "Manager-adjusted increment (fixed)". |
| `created_by_user_id` | bigint FK → `users`, nullable | `nullOnDelete`. Audit. |
| timestamps | | |

**Index:** `(lease_id, effective_from)`. **No soft deletes** — append-only audit data.

### 4.4 `rent_increment_proposals` — `…000011_create_rent_increment_proposals_table.php`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → `organizations` | `cascadeOnDelete`. |
| `lease_id` | bigint FK → `leases` | `cascadeOnDelete`. |
| `current_rent` | decimal(10,2) | Effective rent when raised. |
| `proposed_rent` | decimal(10,2) | System suggestion. |
| `approved_rent` | decimal(10,2), nullable | Final amount applied after review. |
| `effective_from` | date | Intended effective date. |
| `basis` | string, nullable | e.g. "10% annual increment". |
| `status` | enum | `pending` (default) / `approved` / `rejected`. |
| `reviewed_by_user_id` | bigint FK → `users`, nullable | `nullOnDelete`. |
| `reviewed_at` | timestamp, nullable | |
| `review_note` | text, nullable | |
| timestamps | | |

**Indexes:** `(organization_id, status)`, `(lease_id, status)`. "Only one pending
proposal per lease" is enforced in `ApplyDueRentIncrementsJob`, not by a DB
constraint (migration comment explains portability).

### 4.5 `rent_charges` — `…000007_create_rent_charges_and_payments_tables.php`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → `organizations` | `cascadeOnDelete`. |
| `lease_id` | bigint FK → `leases` | `cascadeOnDelete`. |
| `period_start`, `period_end` | date | Billed period. |
| `due_date` | date | Derived from `lease.rent_due_day`. |
| `amount_due` | decimal(10,2) | **Snapshot** at generation. |
| `amount_paid` | decimal(10,2) | Default 0; updated as payments are allocated. |
| `late_fee_applied` | decimal(10,2) | Default 0. |
| `status` | enum | `pending` (default) / `partial` / `paid` / `overdue` / `waived`. |
| timestamps | | |

**Indexes:** `(organization_id, status, due_date)` and **unique `(lease_id, period_start)`** (D-38). No soft deletes.

### 4.6 `payments` — same migration

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → `organizations` | `cascadeOnDelete`. |
| `lease_id` | bigint FK → `leases` | `cascadeOnDelete`. |
| `rent_charge_id` | bigint FK → `rent_charges`, nullable | `nullOnDelete`; unallocated payments allowed. |
| `paid_by_user_id` | bigint FK → `users`, nullable | `nullOnDelete`. Payer may be a staff user. |
| `paid_by_tenant_id` | bigint FK → `tenants`, nullable | `nullOnDelete`. Renter payer (DQ-05, F-13). |
| `amount` | decimal(10,2) | |
| `currency` | string(3) | Default `BDT`. |
| `method` | enum | `card` (default) / `ach` / `cash` / `check` / `bank_transfer` / `bkash` / `nagad` / `other`. |
| `status` | enum | `pending` (default) / `succeeded` / `failed` / `refunded`. |
| `stripe_payment_intent_id` | string, nullable | **Indexed**; idempotency key. |
| `stripe_charge_id` | string, nullable | Indexed. |
| `meta` | json, nullable | Cast to array. |
| timestamps | | |

**Index:** `(organization_id, status)`. No soft deletes.

---

## 5. Maintenance

### 5.1 `maintenance_requests` — `…000008_create_maintenance_requests_table.php`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → `organizations` | `cascadeOnDelete`. |
| `unit_id` | bigint FK → `units` | `cascadeOnDelete`. |
| `reported_by_user_id` | bigint FK → `users` | `cascadeOnDelete`. |
| `assigned_to_user_id` | bigint FK → `users`, nullable | `nullOnDelete`. |
| `title` | string | |
| `description` | text | |
| `category` | enum | `plumbing` / `electrical` / `hvac` / `appliance` / `structural` / `pest` / `other` (default). |
| `priority` | enum | `low` / `medium` (default) / `high` / `emergency`. |
| `status` | enum | `open` (default) / `in_progress` / `on_hold` / `resolved` / `closed`. |
| `sla_due_at` | timestamp, nullable | |
| `resolved_at` | timestamp, nullable | |
| timestamps | | |

**Indexes:** `(organization_id, status)`, `sla_due_at`. No soft deletes.

### 5.2 `maintenance_request_attachments`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `maintenance_request_id` | bigint FK | `cascadeOnDelete`. |
| `path` | string | Storage path. |
| `original_name` | string | Original filename. |
| timestamps | | |

### 5.3 `maintenance_request_comments`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `maintenance_request_id` | bigint FK | `cascadeOnDelete`. |
| `user_id` | bigint FK → `users` | `cascadeOnDelete`. Author. |
| `body` | text | |
| timestamps | | |

---

## 6. RBAC (Spatie, customized)

### 6.1 `permissions`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `name` | string | Global catalog, seeded from `PermissionSeeder`. |
| `guard_name` | string | `web`. |
| timestamps | | |

**Unique:** `(name, guard_name)`.

### 6.2 `roles`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → `organizations`, nullable | `cascadeOnDelete`. Null reserved for system-level roles (none by default). |
| `name` | string | e.g. `org_admin`; not globally unique. |
| `guard_name` | string | `web`. |
| `is_system` | bool | Default false; true for seeded defaults (undeletable). |
| timestamps | | |

**Unique:** `(organization_id, name, guard_name)`. Custom `App\Models\Role`
extends Spatie's model and overrides `findByName()` to scope by the current
user's organization. `config/permission.php` sets `models.role = App\Models\Role`,
`teams = false`, and a custom `team_foreign_key = organization_id` (unused).

### 6.3 Pivot tables

| Table | Columns | Keys / FKs |
|-------|---------|------------|
| `model_has_roles` | `role_id`, `model_type`, `model_id` | PK `(role_id, model_id, model_type)`; FK role_id → roles cascade; index `(model_id, model_type)`. |
| `model_has_permissions` | `permission_id`, `model_type`, `model_id` | PK `(permission_id, model_id, model_type)`; FK cascade; index `(model_id, model_type)`. |
| `role_has_permissions` | `permission_id`, `role_id` | PK `(permission_id, role_id)`; both FKs cascade. |

---

## 7. Framework tables

| Table | Key columns | Purpose |
|-------|-------------|---------|
| `notifications` | `id` (uuid PK), `type`, `notifiable_type`, `notifiable_id` (morphs), `data` (text), `read_at`, timestamps | Database notifications. |
| `jobs` | `id`, `queue` (indexed), `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` | Queue. |
| `job_batches` | `id` (string PK), `name`, job counts, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at` | Batch jobs. |
| `failed_jobs` | `id`, `uuid` (unique), `connection`, `queue`, `payload`, `exception`, `failed_at` | Failed queue jobs; index `(connection, queue, failed_at)`. |
| `cache` | `key` (PK), `value`, `expiration` (indexed) | Cache store. |
| `cache_locks` | `key` (PK), `owner`, `expiration` (indexed) | Cache locks. |

---

## 8. Cross-cutting schema observations

- **Soft deletes** are enabled on `organizations`, `users`, `tenants`, `properties`,
  `units`, `leases`. Financial/history tables (`rent_charges`, `payments`,
  `lease_rent_revisions`, `rent_increment_proposals`) are hard-deleted only via
  cascade — appropriate for audit integrity, but note that deleting a lease
  destroys its financial history (no explicit restriction exists yet).
- **Cascade rules:** deleting an organization cascades to properties, units,
  leases, charges, payments, revisions, proposals, maintenance requests and
  org-scoped roles. Deleting a `User` nulls `properties.owner_id`,
  `maintenance_requests.assigned_to_user_id`, revision `created_by_user_id`,
  proposal `reviewed_by_user_id`; other user references cascade.
- **Money precision:** `decimal(10,2)` throughout (max 99,999,999.99 per field);
  percentage fields use `decimal(5,2)`.
- **Missing constraints to consider (see doc 13):** unique charge per
  `(lease_id, period_start)`; at most one primary renter; payment amount > 0;
  mutual exclusivity of increment percent/flat; org-consistency checks between a
  child and its parent (e.g. `unit.organization_id = property.organization_id`)
  are not enforced by DB constraints — they rely on application logic and the
  global scope.
