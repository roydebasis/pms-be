# 03 — Domain Model

## 1. Conceptual model as provided (`zoniq_erd.html`)

The source ERD declares the following entities and relationships (verbatim in
meaning; `LEASE_TENANT` is drawn as a link between `USER` and `LEASE`):

```mermaid
erDiagram
    ORGANIZATION ||--o{ USER : employs
    ORGANIZATION ||--o{ PROPERTY : owns
    ORGANIZATION ||--o{ LEASE : owns
    ORGANIZATION ||--o{ ROLE : "scopes"
    PROPERTY     ||--o{ UNIT : contains
    UNIT         ||--o{ LEASE : "rented via"
    LEASE        ||--o{ LEASE_TENANT : includes
    USER         ||--o{ LEASE_TENANT : "is tenant on"
    LEASE        ||--o{ LEASE_RENT_REVISION : "rate history"
    LEASE        ||--o{ RENT_INCREMENT_PROPOSAL : raises
    LEASE        ||--o{ RENT_CHARGE : generates
    RENT_CHARGE  ||--o{ PAYMENT : "paid by"
    UNIT         ||--o{ MAINTENANCE_REQUEST : has
    MAINTENANCE_REQUEST ||--o{ MAINTENANCE_REQUEST_COMMENT : has
    ROLE         ||--o{ MODEL_HAS_ROLE : "assigned via"
    USER         ||--o{ MODEL_HAS_ROLE : holds
    ROLE         ||--o{ ROLE_HAS_PERMISSION : grants
    PERMISSION   ||--o{ ROLE_HAS_PERMISSION : "granted by"
    USER         ||--o{ PERSONAL_ACCESS_TOKEN : owns
```

Conceptual attributes from the ERD:

| Entity | Attributes shown |
|--------|------------------|
| ORGANIZATION | id, name, subscription_status |
| USER | id, organization_id, email, is_platform_admin |
| PROPERTY | id, organization_id, name, city |
| UNIT | id, property_id, unit_number, base_rent, status |
| LEASE | id, unit_id, monthly_rent, rent_increment_mode, next_increment_due_date, status |
| LEASE_TENANT | lease_id, user_id, is_primary |
| LEASE_RENT_REVISION | id, lease_id, monthly_rent, effective_from, effective_to |
| RENT_INCREMENT_PROPOSAL | id, lease_id, proposed_rent, approved_rent, status |
| RENT_CHARGE | id, lease_id, due_date, amount_due, status |
| PAYMENT | id, rent_charge_id, paid_by_user_id, amount, status |
| MAINTENANCE_REQUEST | id, unit_id, priority, status |
| MAINTENANCE_REQUEST_COMMENT | id, maintenance_request_id |
| ROLE | id, organization_id, name, is_system |
| PERMISSION | id, name |
| MODEL_HAS_ROLE | role_id, model_id |
| ROLE_HAS_PERMISSION | role_id, permission_id |
| PERSONAL_ACCESS_TOKEN | id, tokenable_id, token |

## 2. Implemented model (authoritative)

The code refines the ERD in three important ways:

1. **Renters are a separate authenticatable model (`TENANT`), not `USER`.**
   `lease_renters.tenant_id` references `tenants.id`, not `users.id`. This allows a
   renter to have leases with several organizations while each `Lease` remains
   org-scoped. The ERD's `LEASE_TENANT.user_id` is therefore **ERD-only**.
2. **Every financial/operational table is org-scoped directly** (`organization_id`
   on `units`, `leases`, `rent_charges`, `payments`, `maintenance_requests`,
   `lease_rent_revisions`, `rent_increment_proposals`) in addition to being
   reachable through parent FKs. This supports row-level isolation and cheap
   filtering.
3. **Several supporting tables are code-only**: `model_has_permissions`,
   `maintenance_request_attachments`, `tenant_password_reset_tokens`,
   `notifications`, `sessions`, `password_reset_tokens`, plus a much richer
   column set on most entities.

```mermaid
erDiagram
    ORGANIZATION ||--o{ USER : employs
    ORGANIZATION ||--o{ PROPERTY : owns
    ORGANIZATION ||--o{ LEASE : owns
    ORGANIZATION ||--o{ UNIT : "owns (denormalized)"
    ORGANIZATION ||--o{ RENT_CHARGE : owns
    ORGANIZATION ||--o{ PAYMENT : owns
    ORGANIZATION ||--o{ MAINTENANCE_REQUEST : owns
    ORGANIZATION ||--o{ LEASE_RENT_REVISION : owns
    ORGANIZATION ||--o{ RENT_INCREMENT_PROPOSAL : owns
    ORGANIZATION ||--o{ ROLE : scopes
    USER         ||--o{ PROPERTY : "may own"
    PROPERTY     ||--o{ UNIT : contains
    UNIT         ||--o{ LEASE : "rented via"
    LEASE        ||--o{ LEASE_TENANT : includes
    TENANT       ||--o{ LEASE_TENANT : "is renter on"
    LEASE        ||--o{ LEASE_RENT_REVISION : "rate history"
    LEASE        ||--o{ RENT_INCREMENT_PROPOSAL : raises
    LEASE        ||--o{ RENT_CHARGE : generates
    LEASE        ||--o{ PAYMENT : "received for"
    RENT_CHARGE  ||--o{ PAYMENT : "allocated to"
    USER         ||--o{ PAYMENT : "recorded by"
    UNIT         ||--o{ MAINTENANCE_REQUEST : has
    USER         ||--o{ MAINTENANCE_REQUEST : "reports / assigned"
    MAINTENANCE_REQUEST ||--o{ MAINTENANCE_REQUEST_COMMENT : has
    MAINTENANCE_REQUEST ||--o{ MAINTENANCE_REQUEST_ATTACHMENT : has
    USER         ||--o{ MAINTENANCE_REQUEST_COMMENT : writes
    ROLE         ||--o{ MODEL_HAS_ROLE : "assigned via"
    USER         ||--o{ MODEL_HAS_ROLE : holds
    ROLE         ||--o{ MODEL_HAS_PERMISSION : grants
    PERMISSION   ||--o{ MODEL_HAS_PERMISSION : "direct grant"
    ROLE         ||--o{ ROLE_HAS_PERMISSION : grants
    PERMISSION   ||--o{ ROLE_HAS_PERMISSION : "granted by"
    USER         ||--o{ PERSONAL_ACCESS_TOKEN : owns
    TENANT       ||--o{ PERSONAL_ACCESS_TOKEN : "may own"

    ORGANIZATION {
        bigint id PK
        string name
        string slug UK
        string billing_email
        string stripe_customer_id
        string subscription_status
        datetime trial_ends_at
        json settings
    }
    USER {
        bigint id PK
        bigint organization_id FK
        string name
        string email UK
        string password
        string phone
        boolean is_platform_admin
    }
    TENANT {
        bigint id PK
        string name
        string email UK
        string password
        string phone
    }
    PROPERTY {
        bigint id PK
        bigint organization_id FK
        bigint owner_id FK
        string name
        string type
        string address_line_1
        string city
        string country
    }
    UNIT {
        bigint id PK
        bigint organization_id FK
        bigint property_id FK
        string unit_number
        decimal base_rent
        string status
    }
    LEASE {
        bigint id PK
        bigint organization_id FK
        bigint unit_id FK
        date start_date
        date end_date
        decimal monthly_rent
        decimal security_deposit
        tinyint rent_due_day
        string late_fee_type
        decimal late_fee_amount
        string rent_increment_mode
        decimal rent_increment_percent
        decimal rent_increment_flat_amount
        smallint rent_increment_frequency_months
        date next_increment_due_date
        string status
    }
    LEASE_TENANT {
        bigint id PK
        bigint lease_id FK
        bigint tenant_id FK
        boolean is_primary
    }
    LEASE_RENT_REVISION {
        bigint id PK
        bigint organization_id FK
        bigint lease_id FK
        decimal monthly_rent
        date effective_from
        date effective_to
        string reason
        bigint created_by_user_id FK
    }
    RENT_INCREMENT_PROPOSAL {
        bigint id PK
        bigint organization_id FK
        bigint lease_id FK
        decimal current_rent
        decimal proposed_rent
        decimal approved_rent
        date effective_from
        string basis
        string status
        bigint reviewed_by_user_id FK
        datetime reviewed_at
        text review_note
    }
    RENT_CHARGE {
        bigint id PK
        bigint organization_id FK
        bigint lease_id FK
        date period_start
        date period_end
        date due_date
        decimal amount_due
        decimal amount_paid
        decimal late_fee_applied
        string status
    }
    PAYMENT {
        bigint id PK
        bigint organization_id FK
        bigint lease_id FK
        bigint rent_charge_id FK
        bigint paid_by_user_id FK
        decimal amount
        string currency
        string method
        string status
        string stripe_payment_intent_id
        string stripe_charge_id
        json meta
    }
    MAINTENANCE_REQUEST {
        bigint id PK
        bigint organization_id FK
        bigint unit_id FK
        bigint reported_by_user_id FK
        bigint assigned_to_user_id FK
        string title
        string category
        string priority
        string status
        datetime sla_due_at
        datetime resolved_at
    }
    MAINTENANCE_REQUEST_COMMENT {
        bigint id PK
        bigint maintenance_request_id FK
        bigint user_id FK
        text body
    }
    MAINTENANCE_REQUEST_ATTACHMENT {
        bigint id PK
        bigint maintenance_request_id FK
        string path
        string original_name
    }
    ROLE {
        bigint id PK
        bigint organization_id FK
        string name
        string guard_name
        boolean is_system
    }
    PERMISSION {
        bigint id PK
        string name
        string guard_name
    }
    MODEL_HAS_ROLE {
        bigint role_id FK
        string model_type
        bigint model_id FK
    }
    MODEL_HAS_PERMISSION {
        bigint permission_id FK
        string model_type
        bigint model_id FK
    }
    ROLE_HAS_PERMISSION {
        bigint permission_id FK
        bigint role_id FK
    }
    PERSONAL_ACCESS_TOKEN {
        bigint id PK
        string tokenable_type
        bigint tokenable_id FK
        string name
        string token UK
        text abilities
        datetime expires_at
    }
```

## 3. Entity descriptions

| Entity | Purpose | Key behaviours |
|--------|---------|----------------|
| **Organization** | Tenant of the SaaS; billing + isolation boundary. | Generates unique slug on create; auto-provisions 5 default roles; `isOnTrial()`. |
| **User** | Staff member of one organization (or platform admin with no org). | Belongs to org; has Spatie roles; `isSuperAdmin()`. |
| **Tenant** | Renter; separate auth identity, not org-scoped. | Belongs to many leases through `lease_renters` memberships. |
| **Property** | Building/complex managed by an org. | `units()`, `occupancyRate()`, optional `owner()` (User). |
| **Unit** | Rentable space in a property. | `activeLease()`, `maintenanceRequests()`, unique unit number per property. |
| **Lease** | Agreement on a unit; holds rent policy and terms. | `rentEffectiveOn()`, `calculateNextRent()`, `isExpiringWithin()`, relations to renters/charges/revisions/proposals. |
| **LeaseTenant** (pivot) | Links renters to leases with `is_primary`. | Unique `(lease_id, tenant_id)`. |
| **LeaseRentRevision** | Append-only history of rent rates with validity window. | `createFor()` closes prior open revision to the day before. |
| **RentIncrementProposal** | Suggested (and optionally overridden) increase awaiting review. | Status pending/approved/rejected; reviewer audit fields. |
| **RentCharge** | One billed period/invoice for a lease. | `balanceDue()`, `isOverdue()`; snapshots `amount_due`. |
| **Payment** | Money received, online or manual, optionally allocated to a charge. | Links lease, charge, payer; gateway IDs + `meta`. |
| **MaintenanceRequest** | Issue reported against a unit. | SLA constants, `isSlaBreached()`, assignment, comments, attachments. |
| **Role / Permission / pivots** | Spatie RBAC, roles org-scoped, permission catalog global. | Custom `Role::findByName()` scopes by current org. |
| **PersonalAccessToken** | Sanctum API tokens for users/tenants. | Expiry via Sanctum config. |

## 4. Aggregate boundaries

```
Organization (aggregate root)
├── Users, Roles (org-scoped)
└── Properties
    └── Units
        ├── Leases
        │   ├── LeaseTenants (Tenant references are cross-aggregate)
        │   ├── LeaseRentRevisions (append-only; managed by actions)
        │   ├── RentIncrementProposals
        │   ├── RentCharges
        │   │   └── Payments
        │   └── Payments (may exist without a charge allocation)
        └── MaintenanceRequests
            ├── Comments
            └── Attachments
```

- **Rent integrity boundary:** `Lease` + its `LeaseRentRevisions` + `RentCharges`.
  Only the sanctioned actions may write revision or charge rows; `lease.monthly_rent`
  is a display cache, not the billing source of truth.
- **Payment boundary:** a `Payment` may exist without a `rent_charge_id`
  (unallocated payment) but must always have a `lease_id` and `organization_id`.
- **Cross-aggregate references:** `Tenant` is deliberately outside the organization
  aggregate; `lease_renters` (with its `tenant_id` and org profile) is the only bridge.

## 5. Domain rules / invariants

| ID | Rule |
|----|------|
| BR-01 | A user sees only rows whose `organization_id` equals their own; platform admins see all. |
| BR-02 | An organization's slug is unique; name collisions get `-2`, `-3`, … suffixes. |
| BR-03 | Each organization owns its own copies of default roles; role names are unique per org + guard. |
| BR-04 | A role marked `is_system` cannot be deleted; its permissions can be edited. |
| BR-05 | A role cannot be deleted while assigned to any user. |
| BR-06 | A role assigned to a user must belong to the same organization as that user. |
| BR-07 | Unit numbers are unique within a property. |
| BR-08 | A lease has at most one `primary` membership; enforced by the single `Lease::attachTenant()` write path (no portable DB partial unique index). |
| BR-09 | Rent for a period comes from the revision effective at `period_start`, never from `lease.monthly_rent`. |
| BR-10 | Creating a revision closes the previous open revision at `effective_from − 1 day`. |
| BR-11 | A `manual_approval` lease has at most one pending proposal; the job re-run must not create duplicates. |
| BR-12 | Approving a proposal creates a revision, sets `approved_rent`, advances `next_increment_due_date` by `frequency_months`, and notifies renters. |
| BR-13 | Rejecting a proposal leaves rent unchanged and reschedules the next due date. |
| BR-14 | `rent_increment_percent` and `rent_increment_flat_amount` are mutually exclusive (application rule — DQ). |
| BR-15 | Charge balance = `amount_due + late_fee_applied − amount_paid`. |
| BR-16 | A charge is `paid` when balance ≤ 0, `partial` when 0 < paid < due, `pending` when unpaid, `overdue` when past due and unpaid (state update logic implemented in F-12/F-13). |
| BR-17 | Online payment webhook events are idempotent by `stripe_payment_intent_id`. |
| BR-18 | Maintenance SLA due = created/lodged time + 4h/24h/72h/168h by priority. |
| BR-19 | SLA is breached when unresolved and `sla_due_at` is past. |
| BR-20 | Historical charges/invoices are immutable with respect to later rent changes. |
| BR-21 | Jobs run outside a request: they bypass the org scope explicitly and must set `organization_id` from the lease. |
| BR-22 | Platform admin bypasses all abilities; no org-scoped role is needed for them. |
