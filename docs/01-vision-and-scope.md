# 01 â€” Vision, Scope and Glossary

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

## 1. Product vision

> One platform that lets a property-management business run **all of its client
> companies, properties and tenants** from a single account â€” with correct,
> auditable rent and payment history â€” and lets each renter self-serve their own
> lease, invoices and payments.

Zoniq is a **multi-tenant SaaS** where the "tenant" of the software is a
property-management **company/organization**. A single staff user may belong to
one organization at a time (switchable in a future iteration) and, within it,
manage an arbitrary number of properties, units, leases and renters.

## 2. Core product concepts (important naming note)

The word **"tenant"** is overloaded, so this specification fixes the terms:

| Term used here | Meaning | Code representation |
|----------------|---------|---------------------|
| **Organization / Company** | The SaaS customer: a property-management business or landlord company. The unit of data isolation and billing. | `organizations` table, `App\Models\Organization` |
| **Staff user / User** | An employee/manager/owner who logs into the staff application and belongs to an organization. | `users` table, `App\Models\User`, `web`/`sanctum` guard |
| **Renter / Tenant** | The person who rents a unit. May rent from several organizations at once. | `tenants` table, `App\Models\Tenant`, `tenant` guard (ERD calls this row `USER` in `LEASE_TENANT`) |
| **Property** | A building or complex owned/managed by an organization. | `properties` table |
| **Unit** | An individual rentable dwelling/space inside a property. | `units` table |
| **Lease** | The legal agreement between one or more renters and one unit. | `leases` table |
| **Rent charge / Invoice** | A billed period for a lease (usually one month). | `rent_charges` table |
| **Payment** | Money received against a lease, optionally allocated to a charge. | `payments` table |

> **Decision needed (DQ-01):** the product owner's brief says "tenants can manage
> multiple companies and multiple properties under each company". In the
> property-management domain this reads as *management-company accounts* owning
> multiple client companies. The current schema models one `organization_id` per
> staff user, i.e. **one active company per user**. Supporting "multiple companies
> under one login" requires either (a) a user â†” organization membership table,
> or (b) an explicit "switch organization" mechanism that changes the user's
> `organization_id`. See [13-gaps-and-open-questions.md](13-gaps-and-open-questions.md).

## 3. Personas

### 3.1 Platform administrator ("super admin")
- Belongs to **no** organization (`organization_id = null`, `is_platform_admin = true`).
- Bypasses every permission check via `Gate::before`.
- Can see all organizations' data (global scope does not constrain them).
- Responsibilities: provision/suspend organizations, resolve support issues,
  oversee subscriptions. (Most of this UI is not yet specified/implemented.)

### 3.2 Organization administrator (`org_admin`)
- Owns/administers one organization and its billing.
- Manages properties, units, leases, staff users and roles.
- Reviews rent-increment proposals, records manual payments, views reports.

### 3.3 Property manager (`property_manager`)
- Day-to-day management of assigned properties/units/leases.
- Creates leases and charges, records payments, manages maintenance requests,
  reviews rent increments (default template grants `rent_increment_proposals.review`).

### 3.4 Landlord / owner (`landlord`)
- Read-only-ish stakeholder: views properties, units, leases, charges, payments,
  maintenance requests and increment proposals. Default template is view-only.
- `properties.owner_id` may point at a staff user to flag the owner of a property.

### 3.5 Maintenance staff (`maintenance_staff`)
- Sees only maintenance requests assigned to them and can update those.
- Default permission set: `maintenance_requests.view_assigned`,
  `maintenance_requests.update_assigned`.

### 3.6 Renter / Tenant (software user on the `tenant` guard)
- Authenticates separately from staff (own table, own guard, own password-reset broker).
- Can view **their own** leases, rent charges and payments; can create their own
  maintenance requests; gets notified when an increment is approved.
- Does **not** receive Spatie roles: access is checked by "is this renter attached
  to this lease?" (`lease_renters` membership), not by role membership.

## 4. Goals

| ID | Goal |
|----|------|
| G-1 | Support many independent property-management companies in one deployment with **hard row-level data isolation**. |
| G-2 | Let an org manage an unlimited hierarchy: Organization â†’ Property â†’ Unit â†’ Lease â†’ Renter(s). |
| G-3 | Keep a complete, immutable **history of rent rates** so historical invoices never change when rent is increased. |
| G-4 | Support **partial, online (Stripe) and manual** payments with a clear payment/charge state model. |
| G-5 | Automate rent increments with `auto` and `manual_approval` policies, with an auditable review step and renter notification. |
| G-6 | Provide role-based, org-customizable authorization with a platform-admin bypass. |
| G-7 | Track maintenance requests with priorities, SLA targets, assignment, comments and attachments. |
| G-8 | Expose all of the above through a versioned JSON API (`/api/v1`) for a decoupled SPA. |
| G-9 | Produce consistent JSON success/error envelopes and stable machine-readable error codes. |

## 5. Non-goals (out of scope for the current phase)

- Accounting-ledger double entry, tax filing and general-ledger export.
- Lease document e-signature integration (a `document_path`/`signed_at` pair exists,
  but no signature provider is integrated).
- Bank reconciliation for ACH/check beyond recording a `Payment` row.
- Renters paying via multiple currencies in one charge (currency is a payment-level
  field defaulting to `BDT`; multi-currency pricing is not specified).
- Automated late-fee calculation and posting (fields exist; the job/rule is not implemented).
- A full reporting/BI module (dashboard endpoint is stubbed).
- Mobile native apps (Sanctum tokens make them possible later, not planned now).
- Changing application code as part of this step â€” this deliverable is **specification only**.

## 6. Subscription / commercial model

- `organizations` carries `subscription_status` (default `trialing`), `trial_ends_at`,
  `stripe_customer_id`, and `billing_email`.
- Registration gives a 15-day trial by default (`LandlordRegisterAction`).
- `Organization::isOnTrial()` returns true only when status is `trialing` **and**
  the trial end is in the future.
- A `CheckPlanStatus` middleware exists to block requests after plan expiry /
  credit exhaustion, but (as written) references columns that do not exist and is
  **not attached to any route** â€” see document 13. The intended behaviour is
  `402 PLAN_EXPIRED` / `402 INSUFFICIENT_CREDIT`.

## 7. High-level solution shape

```
Browser / SPA
   | Bearer token (Sanctum) or stateful session cookie
   v
/api/v1  (routes/v1/api_v1.php)   --auth:sanctum-->
   Controllers  --authorize()-->  Policies  --can()-->  Spatie roles/permissions
       |
       +--> Actions (one business operation each)
       +--> Eloquent Models (+ BelongsToOrganization global scope)
       +--> Jobs (scheduled: daily rent-increment scan, token pruning)
       +--> Support::ApiResponse (uniform JSON)
   MySQL/Postgres  |  Redis (queue/cache/session)  |  Stripe (online payments)
```

## 8. Glossary

| Term | Definition |
|------|------------|
| **Charge / Rent charge / Invoice** | A `rent_charges` row representing one billed period for a lease. Amount is snapshotted at creation. |
| **Proration** | Charging a fraction of monthly rent for a partial period (e.g. move-in mid-month), computed as `rate / daysInMonth * daysBilled`. |
| **Rent revision** | A dated row in `lease_rent_revisions`; the only sanctioned way to change rent. New revision closes the previous one's `effective_to` to the day before. |
| **Effective rent** | `Lease::rentEffectiveOn(date)`: the revision whose `[effective_from, effective_to]` window contains the date; falls back to `lease.monthly_rent`. |
| **Increment proposal** | A pending `rent_increment_proposals` row generated for `manual_approval` leases; reviewed (approve/reject) by a manager. |
| **Override** | A manager's edited increment amount at review time: `fixed` (absolute new rent) or `percentage` (applied to `current_rent`). |
| **Primary tenant** | `lease_renters.renter_role = primary`; the main renter on a lease (e.g. for notices). |
| **SLA** | Target resolution time for a maintenance request by priority: emergency 4h, high 24h, medium 72h, low 168h. |
| **Manual payment** | A payment recorded by staff for offline money (cash, check, other) â€” or `card` entered manually; no Stripe intent required. |
| **Online payment** | A Stripe PaymentIntent created by the API; `stripe_payment_intent_id`/`stripe_charge_id` recorded for idempotency. |
| **Partial payment** | A payment whose `amount` is less than the charge balance; charge becomes `partial` until `amount_paid` reaches `amount_due + late_fee_applied`. |
| **Global scope** | Eloquent scope from `BelongsToOrganization` that automatically filters every query by the authenticated user's `organization_id`. |
