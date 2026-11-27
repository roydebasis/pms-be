# 02 — Requirements

Requirement IDs are stable and intended to be referenced from tickets and tests.
Each functional requirement states the expected behaviour; acceptance criteria are
given for the most important flows. *(Implemented / Stub / Planned)* indicates the
state of the current scaffold — see [README.md](README.md) conventions.

---

## 1. Functional requirements

### FR-ORG — Companies / organizations

| ID | Requirement | State |
|----|-------------|-------|
| FR-ORG-01 | The system must support multiple independent organizations in one deployment, each with its own data, roles and billing profile. | Implemented (schema/scope) |
| FR-ORG-02 | An organization has `name`, unique `slug`, `billing_email`, `stripe_customer_id`, `subscription_status`, `trial_ends_at`, `settings`. | Implemented |
| FR-ORG-03 | A slug must be generated from the name on create and be unique (suffix `-2`, `-3`, … on collision). | Implemented |
| FR-ORG-04 | Registration must create an organization, its first staff user (owner), a default 15-day trial and an API token. | Implemented |
| FR-ORG-05 | Creating an organization must automatically provision its own copies of the five default roles. | Implemented |
| FR-ORG-06 | A user must be able to manage several companies/organizations under one account (product brief). | **Planned — not implemented** (DQ-01 **ACCEPTED / RESOLVED**: membership pivot `organization_user` + active-org session; never mutate a single `organization_id`) |
| FR-ORG-07 | Subscription/plan status must gate access when expired or out of credits. | Planned (middleware exists but unwired/incorrect) |

### FR-AUTH — Authentication

| ID | Requirement | State |
|----|-------------|-------|
| FR-AUTH-01 | Staff must register with organization name, owner name, email, billing email, password and phone. | Implemented |
| FR-AUTH-02 | Password rules: min 8 chars, mixed case, letters, numbers, symbols, not compromised; confirmed. | Implemented |
| FR-AUTH-03 | Staff log in with email + password and receive a Sanctum bearer token (expiry configurable, default 7 days). | Implemented |
| FR-AUTH-04 | Issuing a new login token must revoke the user's previous tokens. | Implemented |
| FR-AUTH-05 | Forgot-password and reset-password flows must use the `users` broker and the `password_reset_tokens` table. | Implemented |
| FR-AUTH-06 | Logout must invalidate the current token; requires authentication. | Implemented |
| FR-AUTH-07 | Email verification endpoint exists as a stub; verification flow is not yet defined. | Stub |
| FR-AUTH-08 | Renters must authenticate on a **separate** guard/provider/password broker (`tenant`). | Config implemented; no tenant endpoints |
| FR-AUTH-09 | API errors must be JSON with stable codes even for unauthenticated requests. | Implemented |

**Acceptance criteria — staff registration**
- `POST /api/v1/auth/register` with valid data → `201`, envelope `status: success`,
  returns `user.id`, `user.email`, `token`, `token_type: Bearer`.
- Duplicate `organization_name` or `email` → `422 VALIDATION_ERROR` with field errors.
- The created organization has a slug and five system roles (`org_admin`,
  `property_manager`, `landlord`, `tenant`, `maintenance_staff`).
- The created user has `organization_id` set and is not a platform admin.

**Acceptance criteria — login**
- Wrong credentials → `401 INVALID_CREDENTIALS`.
- Success → token with abilities `['*']`, token usable on all protected `/api/v1` routes.
- After a second login, the first token no longer authenticates.

### FR-USR — Staff user management

| ID | Requirement | State |
|----|-------------|-------|
| FR-USR-01 | An org admin can list users in their organization. | Planned (`users.view` permission) |
| FR-USR-02 | An org admin can invite/create users. | Planned (`users.invite`) |
| FR-USR-03 | An org admin can update a user in their own organization. | Partly implemented (role assignment only) |
| FR-USR-04 | Assigning a role to a user must reject a role from another organization. | Implemented (`UserRoleController`) |
| FR-USR-05 | A user can hold multiple roles (Spatie `syncRoles`). | Implemented |
| FR-USR-06 | Users are soft-deletable. | Implemented (schema/trait) |

### FR-RBAC — Roles and permissions

| ID | Requirement | State |
|----|-------------|-------|
| FR-RBAC-01 | Permissions form a **single global catalog** defined in code; orgs cannot create new permissions. | Implemented |
| FR-RBAC-02 | Roles are **org-scoped**: each org has its own role rows (incl. default ones). | Implemented |
| FR-RBAC-03 | Five default roles are auto-provisioned with the permission sets in `config/role_templates.php`. | Implemented |
| FR-RBAC-04 | System roles (`is_system = true`) can have permissions edited but cannot be deleted or renamed. | Implemented (delete blocked; no rename endpoint) |
| FR-RBAC-05 | Org admins can create custom roles with any subset of valid permissions. | Implemented |
| FR-RBAC-06 | Invalid permission names are rejected with `422`. | Implemented |
| FR-RBAC-07 | Deleting a role still assigned to a user is rejected. | Implemented |
| FR-RBAC-08 | A platform admin (`is_platform_admin`) bypasses every ability. | Implemented (Gate::before) |
| FR-RBAC-09 | Outside an authenticated request, role lookup by name is ambiguous; actions must pass a Role instance. | Implemented / documented |
| FR-RBAC-10 | Renters do not use Spatie roles; access is lease-membership based. | Implemented (design) |

**Coverage note (product-owner requirement 1):** organizations creating custom roles and
assigning permissions is **already specified** here (FR-RBAC-02, FR-RBAC-05), in doc 06 §3.3
and in doc 07 §8 — no new requirement is needed.

### FR-PROP — Properties

| ID | Requirement | State |
|----|-------------|-------|
| FR-PROP-01 | An org can create/read/update/delete properties. | Schema + routes exist; **controller stub** |
| FR-PROP-02 | A property has name, type (`residential`/`commercial`/`mixed`), full address, optional geo-coordinates and an optional owner (staff user). | Implemented (schema) |
| FR-PROP-03 | All property queries are org-scoped. | Implemented (global scope) |
| FR-PROP-04 | The system can compute occupancy rate = occupied units / total units × 100 (1 decimal). | Implemented (`Property::occupancyRate()`) |
| FR-PROP-05 | Deleting an organization cascades to its properties. | Implemented (FK) |

### FR-UNIT — Units

| ID | Requirement | State |
|----|-------------|-------|
| FR-UNIT-01 | A property contains many units. | Implemented |
| FR-UNIT-02 | A unit has unit number (unique per property), bedrooms, bathrooms, square feet, base rent, status. | Implemented |
| FR-UNIT-03 | Status values: `vacant`, `occupied`, `under_maintenance`, `listed`. | Implemented |
| FR-UNIT-04 | The system can find a unit's active (latest, `active`) lease. | Implemented (`Unit::activeLease()`) |
| FR-UNIT-05 | Unit CRUD is exposed as shallow nested API resources under properties. | Routes exist; **controller stub** |
| FR-UNIT-06 | Units are org-scoped (own `organization_id` plus property FK). | Implemented |

### FR-LEASE — Leases and renters

| ID | Requirement | State |
|----|-------------|-------|
| FR-LEASE-01 | A lease belongs to one unit and one organization, has start/end dates, rent, deposit and terms. | Implemented |
| FR-LEASE-02 | Status values: `draft`, `active`, `renewal_pending`, `expired`, `terminated`. | Implemented |
| FR-LEASE-03 | A lease may have **several renters**, one of which can be flagged primary. | Implemented (`lease_tenants`) |
| FR-LEASE-04 | A renter can hold leases with **different** organizations (renter is not org-scoped). | Implemented by design |
| FR-LEASE-05 | Rent due day, late-fee grace days, late-fee type/amount are configurable per lease. | Implemented (schema) |
| FR-LEASE-06 | A lease can record signature time and a document path. | Implemented (schema) |
| FR-LEASE-07 | Leases can be terminated through the API, guarded by `leases.terminate`. | Route + policy exist; **controller stub** |
| FR-LEASE-08 | The system can flag leases expiring within N days. | Implemented (`isExpiringWithin`) |
| FR-LEASE-09 | Renter portal: renters view their own leases only. | Planned (permission `leases.view_own` exists; guard/policy work needed) |

**Acceptance criteria — lease creation (planned controller)**
- Requires `leases.create`; organization_id is auto-filled from the authenticated user.
- Unit must belong to the same organization (global scope + explicit check).
- Attaching system-user participants writes membership rows with a per-lease role —
  currently `lease_tenants.is_primary`; target `lease_renters.renter_role` = `primary` /
  `co_tenant` / `guarantor` — with at most one primary per lease. Occupants / family members
  are recorded separately in `lease_occupants` and are never auto-created as tenants.
- A successful creation sets status `draft` (default) and can then be activated.

### FR-RP — Renter self-service additions (participant roles & occupants)

> **Confirmed participant taxonomy:** a lease's *system-user* participants live in
> `lease_renters` with roles `primary` / `co_tenant` / `guarantor` (optionally `other`) —
> each has a global `tenants` row and (for primary/co-tenant) portal access. **Occupants /
> family members** are non-user household members recorded in the separate
> `lease_occupants` entity and are **not** tenants by default. A guarantor may also live
> in its own `lease_guarantors` relationship (accepted decision DQ-45 — now normative).

| ID | Requirement | State |
|----|-------------|-------|
| FR-RP-38 | A renter can add, edit and view **occupants / family members (non-user participants)** on their own lease in `lease_occupants`, storing only: name, phone, mobile, optional identity document type (NID / passport / birth certificate) with document number, and optional date of birth. Such a person has **no** global `tenants` row, no portal login, no invitation and no access to any data; they must not be automatically treated as a tenant. This is distinct from system-user co-tenants/guarantors on `lease_renters`. | **Proposed** (specified in docs 15/16; not implemented) |
| FR-RP-39 | Occupant information is strict PII: encrypted/sensitive attributes; readable only by the lease's organization staff and the submitting renter; never shown to other co-tenants; append-only audit on create/update/delete; identity documents never in API responses except via a dedicated authorized document endpoint. An occupant can become a system user **only** through an explicit, separate invitation → verification → global account → org profile → `lease_renters` membership — never automatically. | **Proposed** (specified in docs 15/16; not implemented) |

### FR-RENT — Rent, charges and increments

| ID | Requirement | State |
|----|-------------|-------|
| FR-RENT-01 | Rent is stored as a **history of dated revisions**, never as a single mutable value. | Implemented |
| FR-RENT-02 | A charge for a period uses the rent rate effective on that period's start date. | Implemented (`rentEffectiveOn`) |
| FR-RENT-03 | Partial periods are prorated by days. | Implemented (`GenerateRentChargeAction`) |
| FR-RENT-04 | Charges have `pending`, `partial`, `paid`, `overdue`, `waived` states and track `amount_due`, `amount_paid`, `late_fee_applied`. | Implemented (schema/model) |
| FR-RENT-05 | Charge balance = `amount_due + late_fee_applied − amount_paid`. | Implemented (`balanceDue`) |
| FR-RENT-06 | Each lease has an increment policy: mode (`auto`/`manual_approval`/`none`), percent or flat amount, frequency in months, next due date, and `rent_increment_proposal_lead_days` (default **7**, `0` = on the due date; optional org default in `organizations.settings`). | Lead-time field **Planned — not implemented** (DQ-43); other fields Implemented |
| FR-RENT-07 | A daily job processes increments: `auto` applies **on the due date**; `manual_approval` raises exactly one pending proposal `rent_increment_proposal_lead_days` days **before** the due date (default 7) and skips while a proposal is pending. The proposal's `effective_from` stays the original due date. | Early trigger **Planned — not implemented** (DQ-43); on-due behaviour Implemented |
| FR-RENT-08 | A manager can approve (accept proposed or override fixed/%) or reject a proposal; both proposed and approved rents are stored. | Implemented |
| FR-RENT-09 | On approval, a new revision is created, `next_increment_due_date` advances, and renters are notified. | Implemented (notification has a type bug — see doc 13) |
| FR-RENT-10 | On rejection, rent is unchanged and the next due date is rescheduled. | Implemented |
| FR-RENT-11 | Historical invoices must not be modified by later rent changes. | Implemented by design |
| FR-RENT-12 | A link/record for an actual **invoice document** (PDF) per charge. | Planned (dompdf installed, no use) |
| FR-RENT-13 | Automatic late-fee posting when grace period lapses. | Planned |
| FR-RENT-14 | An organization can configure when rent invoices/charges are generated and delivered: generation day/time and timezone, delivery channels (email + in-app), invoice template, and failure/retry handling. DQ-07 is resolved with the recommendation: org-level configurable schedule, default **1st of the month at 09:00 in the organization's timezone**, charges generated by `GenerateRentChargeAction` and emailed with the PDF invoice (FR-RENT-12 / DQ-27), idempotent per `(lease, period)`. See doc 8 §10 and doc 11 N-09. | **Planned — not implemented** (DQ-07 resolved; **DQ-44 ACCEPTED / RESOLVED** — normative retry policy: max 3 attempts — initial + 2 retries — with 15-minute then 1-hour backoff; hard bounce stops retries; final failure marks `invoice_delivery_failed`, alerts admins in-app/by email and exposes a manual "resend invoice" action) |
| FR-RENT-15 | An organization can configure who is notified when a `manual_approval` rent-increment proposal is raised (at minimum which roles/individuals receive `RentIncrementProposalRaised`), per organization. Per **DQ-43** (ACCEPTED, planned) that proposal is raised early — default 7 days before the due date, configurable per lease with an org default — and these notifications are sent at raise time; the tenant approval notification still uses the effective date. The current notification path has blocking defects D-25/D-28. | **Proposed / Planned — not implemented** (DQ-43 resolved) |

**Acceptance criteria — charge generation**
- Full month → `amount_due` = effective monthly rent.
- Partial month → `round(rate / daysInMonth * daysBilled, 2)`.
- `due_date` = `periodStart` with day `min(lease.rent_due_day, daysInMonth)`.
- Generating the same period twice must not create duplicates (DQ-06 **ACCEPTED / RESOLVED**: both a DB unique index on `(lease_id, period_start)` and an action-level guard; not yet enforced in DB).
- With the configured schedule (FR-RENT-14), a re-run of the generation job at the same
  `(lease, period)` creates no second charge and sends no second delivery for that charge.

### FR-PAY — Payments (online, manual, partial)

| ID | Requirement | State |
|----|-------------|-------|
| FR-PAY-01 | A payment records `amount`, `currency`, `method`, `status`, payer and optional charge allocation. | Implemented (schema/model) |
| FR-PAY-02 | Methods: `card`, `ach`, `cash`, `check`, `other`. | Implemented |
| FR-PAY-03 | Statuses: `pending`, `succeeded`, `failed`, `refunded`. | Implemented |
| FR-PAY-04 | Online card/ACH payments create a Stripe PaymentIntent; intent + charge IDs are stored. | Planned / partial (controller stub) |
| FR-PAY-05 | Stripe webhook verifies signatures and is idempotent (replayed event ⇒ one payment row). | Planned (README states intent; no code) |
| FR-PAY-06 | Staff can record manual payments (cash/check/other) against a charge. | Planned (no endpoint/action) |
| FR-PAY-07 | **Partial payments** are supported: multiple payments can contribute to one charge; charge becomes `partial` then `paid` when balance reaches zero. | Schema supports; **allocation logic missing** |
| FR-PAY-08 | Overpayments / refunds are represented by `refunded` payments and negative balance handling (rule TBD). | Planned — DQ |
| FR-PAY-09 | Payments are org-scoped and carry `lease_id` plus optional `rent_charge_id`. | Implemented |
| FR-PAY-10 | Payer is a staff `User` (`paid_by_user_id`); renter-initiated payments need a design decision. | Implemented / DQ |
| FR-PAY-11 | Payment list endpoint exists. | Route + stub controller |

**Acceptance criteria — partial payment**
- Given a charge of 1000.00, a manual payment of 400.00 → `amount_paid = 400.00`,
  `status = partial`, `balanceDue() = 600.00`.
- A second payment of 600.00 → `amount_paid = 1000.00`, `status = paid`,
  `balanceDue() = 0.00`.
- A payment record is created for each transaction (never mutate the original amount).
- Allocations are atomic (transaction) and idempotent for online events.

### FR-MAINT — Maintenance

| ID | Requirement | State |
|----|-------------|-------|
| FR-MAINT-01 | A maintenance request is raised against a unit with title, description, category and priority. | Implemented (schema/model) |
| FR-MAINT-02 | Categories: plumbing, electrical, hvac, appliance, structural, pest, other. | Implemented |
| FR-MAINT-03 | Priorities: low, medium, high, emergency. | Implemented |
| FR-MAINT-04 | Statuses: open, in_progress, on_hold, resolved, closed. | Implemented |
| FR-MAINT-05 | SLA due time is derived from priority (4h/24h/72h/168h) and breach can be detected. | Constants + `isSlaBreached()` implemented; auto-set job planned |
| FR-MAINT-06 | Requests can be assigned to a staff user; comments and attachments are supported. | Implemented (schema/models) |
| FR-MAINT-07 | Maintenance CRUD is exposed via API with `authorizeResource`-style policies. | Route + **stub controller** |
| FR-MAINT-08 | Maintenance staff see only assigned requests. | Permission template + policy design; policy not yet implemented |
| FR-MAINT-09 | A scheduled job should auto-detect SLA breaches and notify. | Planned |

### FR-NOTIF — Notifications

| ID | Requirement | State |
|----|-------------|-------|
| FR-NOTIF-01 | Raising a proposal notifies org admins and property managers (mail + database). | Implemented |
| FR-NOTIF-02 | Approving a proposal notifies all renters on the lease (mail + database). | Implemented (type bug — doc 13) |
| FR-NOTIF-03 | Rent-due reminders and lease-expiry warnings are planned. | Planned |
| FR-NOTIF-04 | Database notifications table exists. | Implemented |

### FR-API — API contract

| ID | Requirement | State |
|----|-------------|-------|
| FR-API-01 | All endpoints are under `/api/v1` and return JSON. | Implemented |
| FR-API-02 | Success envelope: `{status, message, data}`; error envelope: `{status, error_code, message, errors}`. | Implemented (`ApiResponse`) |
| FR-API-03 | Stable error codes defined in `ApiErrorCode` (validation, auth, not-found, plan, etc.). | Implemented |
| FR-API-04 | Resource routes exist for properties, units (shallow nested), leases, maintenance requests; custom routes for payments, proposals, roles, user-role assignment. | Implemented (controllers mostly stub) |
| FR-API-05 | API versioning leaves room for `/api/v2`. | Implemented (bootstrap comment) |
| FR-API-06 | endpoints should support filtering/pagination where lists grow (proposals paginate 20). | Partly implemented |

---

## 2. Non-functional requirements

| ID | Requirement | Notes |
|----|-------------|-------|
| NFR-SEC-01 | All `/api/v1` protected routes require `auth:sanctum`. | In place |
| NFR-SEC-02 | Cross-organization data access must be impossible, including via direct model queries. | Global scope; test explicitly (including `withoutGlobalScopes` misuse) |
| NFR-SEC-03 | Password hashing via Laravel `hashed` cast / `Hash::make`; never store plain text. | In place |
| NFR-SEC-04 | Tokens expire (default 7 days) and old tokens are revoked on login. | In place |
| NFR-SEC-05 | Stripe webhooks must verify signatures and be idempotent. | Planned |
| NFR-SEC-06 | Authorization must use permissions, not hardcoded role-name checks, so org customisation is respected. | Policies use `$user->can()` |
| NFR-SEC-07 | Occupant (`lease_occupants`) PII must be stored as encrypted/sensitive attributes and be visible only to the lease's organization staff and the submitting renter — never to other co-tenants. No global account, invitation or portal access is created for an occupant. | Proposed (FR-RP-39) |
| NFR-AUD-01 | Rent changes must be append-only revisions with `reason` and `created_by_user_id`. | In place |
| NFR-AUD-02 | Increment proposals store current, proposed and approved rents plus reviewer, time and note. | In place |
| NFR-AUD-03 | Payments store gateway identifiers and `meta` JSON for traceability. | In place |
| NFR-AUD-04 | Occupant (`lease_occupants`) create/update/delete emits an append-only audit event (actor, organization, lease, action, time) with no identity-document values in the payload. | Proposed (FR-RP-39) |
| NFR-REL-01 | Historical invoices remain correct after rate changes. | Guaranteed by `rentEffectiveOn` + charge snapshots |
| NFR-REL-02 | Scheduled job must be safe to re-run (no duplicate proposals). | Implemented via pending check |
| NFR-PERF-01 | Rent-increment job must `chunkById(100)` over leases to bound memory. | Implemented |
| NFR-PERF-02 | Tenant-owned tables must be indexed on `organization_id` and common filter columns. | Mostly in place (verify payments/maintenance) |
| NFR-INT-01 | API responses must use one envelope so the SPA can parse uniformly. | In place |
| NFR-INT-02 | Errors must expose stable `error_code` values, never internal exception text in production. | In place |
| NFR-CFG-01 | Environment-driven DB, Redis, mail, Stripe, Sanctum and frontend settings. | `.env.example` present |
| NFR-TEST-01 | Pest coverage for proration, effective rent, increment flow, webhook idempotency and tenant isolation. | Planned (doc 14) |
| NFR-DOC-01 | Specification must remain the single reference during implementation; code changes must be reflected here. | This deliverable |

---

## 3. Key user stories (with acceptance criteria)

### US-1 — Register my management company
> As a landlord, I want to register my company so I can start adding properties.

- Given valid registration data, when I submit, then an org, owner user and token are created.
- The org receives a trial ending in 15 days and five default roles.
- Validation errors use the standard error envelope.

### US-2 — Add a property and its units
> As an org admin, I want to add a property and its units so I can track rentals.

- I can create a property with address and type; it is scoped to my org.
- I can add units with unit numbers unique within the property.
- Occupancy percentage updates as unit statuses change.

### US-3 — Create a lease with two renters
> As a property manager, I want to lease a unit to two people with one primary, so notices go to the right person.

- Both renter rows exist in `tenants`, linked via `lease_tenants`; one has `is_primary`.
- Renters are not required to belong to my organization.
- The lease stores rent, deposit, due day and late-fee terms.

### US-4 — Generate a rent invoice for a partial month
> As a manager, I want an invoice prorated from move-in date so the tenant pays only for days occupied.

- Given period 15–30 Sep (16 days) and rent 1650.00 in a 30-day month, amount = 880.00.
- The charge stores both period bounds and due date.

### US-5 — Rent increases automatically or after approval
> As an owner, I want the configured annual increase applied on its due date, with optional manager approval.

- `auto`: job creates a revision and advances the next due date.
- `manual_approval`: exactly one pending proposal per lease; notification sent; rent unchanged until review.
- Approval stores proposed and approved rent and notifies all renters.
- Rejection leaves rent unchanged and reschedules.

### US-6 — Receive a partial payment
> As an org admin, I want to record a part payment so the outstanding balance is accurate.

- Each payment is a separate row linked to the charge.
- Charge `amount_paid` and `status` (`partial`/`paid`) update atomically.
- Balance = due + late fee − paid.

### US-7 — Pay online
> As a renter, I want to pay my invoice by card so it is recorded automatically.

- API creates a Stripe PaymentIntent; the webhook records a `succeeded` payment idempotently.
- Failed payments are stored with `status = failed`.

### US-8 — Report a maintenance issue
> As a renter, I want to report a broken appliance and attach a photo so staff can act.

- Request created against the correct unit, priority/category set, SLA due time computed.
- Comments and attachments can be added; SLA breach is detectable.

### US-9 — Customize roles per company
> As an org admin, I want to remove "terminate lease" from my property managers without changing code.

- I edit the `property_manager` role's permissions via `PUT /roles/{role}`.
- The policy check uses permissions, so the change takes effect immediately for all holders.
- Default roles remain undeletable; custom roles can be deleted when unused.

### US-10 — Isolate companies
> As a platform operator, I want absolute separation so company A never sees company B's data.

- Every query on tenant-owned models is filtered by `organization_id`.
- Platform admins are the only exception.
- Queued jobs bypass the scope explicitly and are tested for correct org assignment.
