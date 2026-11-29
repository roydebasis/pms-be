# 13 — Gaps, Discrepancies, Defects and Open Questions

This document began as the **action list** produced by comparing `zoniq_erd.html`,
the product brief and the Laravel scaffold. All items are now resolved in
F-00…F-35; the only deferred items are the maintenance attachment upload endpoints
and the dedicated lease credit-balance projection. Current status is tracked in
[PROGRESS.md](PROGRESS.md).

## 1. ERD ↔ implementation discrepancies

| ID | ERD says | Code does | Impact / decision |
|----|----------|-----------|-------------------|
| D-01 | `LEASE_TENANT` links `USER` via `user_id` | Separate `tenants` table; pivot uses `tenant_id` | **Code is intentional** (renters can span orgs). Update ERD to add `TENANT` and change the relationship. |
| D-02 | `USER` is the renter in `LEASE_TENANT` | `User` = staff, `Tenant` = renter, separate guards | Documented terminology (doc 1). Product must confirm. |
| D-03 | `PAYMENT.paid_by_user_id` → user | Same, plus `paid_by_tenant_id` for renter payers | Resolved by DQ-05, implemented in F-13. |
| D-04 | `LEASE` shows `rent_increment_mode`, `next_increment_due_date` only | Code adds percent/flat/frequency fields | ERD is an abbreviation; code is richer. |
| D-05 | `RENT_CHARGE` has `due_date`, `amount_due`, `status` | Code adds period bounds, `amount_paid`, `late_fee_applied` | Needed for proration/partial payments — keep. |
| D-06 | `MAINTENANCE_REQUEST_COMMENT` = id + FK only | Adds `user_id`, `body` | Keep; required for comments. |
| D-07 | No `model_has_permissions`, attachments, reset/session/notification tables | Code-only tables exist | Update ERD diagram to reflect full schema. |
| D-08 | `PERSONAL_ACCESS_TOKEN` simplified (`tokenable_id`, `token`) | Full Sanctum morphs + abilities/expiry | Keep. |

## 2. Previously unimplemented / stub components (all resolved)

| ID | Component | State | Resolved by |
|----|-----------|-------|-------------|
| D-09 | `PropertyController`, `UnitController`, `LeaseController`, `MaintenanceRequestController` | Implemented | F-05 (CRUD), F-20 (maintenance) |
| D-10 | `PaymentController::createIntent`, `index` | Implemented | F-13/F-14 |
| D-11 | Manual payment endpoint, allocation action, partial-payment status updates | Implemented | F-13 |
| D-12 | Stripe webhook route + signature verification + idempotency | Implemented | F-14 |
| D-13 | Monthly rent-charge generation scheduler | Implemented | F-12 (charges), F-16 (delivery) |
| D-14 | Late-fee posting command | Implemented (`PostLateFees`) | F-13 |
| D-15 | Invoice PDF generation (dompdf) | Implemented | F-16 |
| D-16 | Renter auth endpoints + renter portal (`tenant` guard) | Implemented | F-09/F-10/F-11 |
| D-17 | User invitation/management endpoints (list/create/update) | Implemented | F-06 |
| D-18 | Renter email verification (signed URL); staff v1 does not require verification | Implemented | F-11 |
| D-19 | Dashboard summary endpoint | Implemented | F-17 |
| D-20 | Maintenance comments/assignment endpoints | Implemented | F-20; attachment upload still planned |
| D-21 | Policies for Property, Unit, RentCharge, Payment, MaintenanceRequest | Implemented | F-03/F-05/F-13/F-20 |
| D-22 | SLA breach, rent-due, lease-expiry jobs & notifications | Implemented | F-22 |
| D-23 | "Multiple companies under one login" | Implemented | F-02 |
| D-24 | Factories/seeds for Tenant, Property, Lease, charges, payments | Implemented | F-03 |

## 3. Known defects in existing code

| ID | Location | Problem | Fix direction | Status |
|----|----------|---------|---------------|--------|
| D-25 | `ReviewRentIncrementProposalAction::notifyTenants()` | Type-hints `App\Models\User` but iterates `Tenant` models → `TypeError` when approving. | Accept `Tenant` (or notifiable union). | Fixed (regression test green) |
| D-26 | `LeasePolicy::view()` | Checks `$lease->tenants()->where('users.id', $user->id)` but pivot references `tenants`. | Use lease-membership predicate. | Fixed (regression test green) |
| D-27 | `DatabaseSeeder` | Creates a **User** as "Tom Tenant" and attaches it to a FK referencing `tenants.id`. | Seed a real `Tenant` row. | Fixed (regression test green) |
| D-28 | `RaiseRentIncrementProposalAction` | Job role lookup fails outside an authenticated request. | Query roles with explicit `organization_id`. | Fixed (regression test green) |
| D-29 | `CheckPlanStatus` | Reads `$user->plan_expires_at` / `$user->credits`; not wired. | Read `organizations.subscription_status` / `trial_ends_at`; wire middleware. | Fixed in F-03 |
| D-30 | `PaymentStatus` enum `label()` | Copy-paste error labels. | Correct labels. | Fixed in F-03 |
| D-31 | `LandlordRegisterAction` docblock | Describes rent increments, not registration. | Fix comment. | Fixed |
| D-32 | README | Stale `routes/api.php`, `super_admin`, `is_platform_admin` wording. | Update README. | Fixed in F-03 |
| D-33 | `GenerateRentChargeAction` | No duplicate guard / unique index for `(lease, period)`. | Unique index + action-level guard. | DB index fixed in F-03; action guard in F-12 |
| D-34 | `Organization::creating` | Always overwrote an explicit slug. | Honour supplied slug. | Fixed in F-03 |
| D-35 | `ApiResponse::error()` | `errors` defaulted to `null`. | Standardise to `[]`. | Fixed in F-03 |

## 4. Data-integrity gaps

| ID | Gap | Reference | Status after F-03 |
|----|-----|-----------|-------------------|
| D-36 | At most one primary renter per lease | BR-08 | Enforced by `Lease::attachTenant()` on `lease_renters` (F-07) |
| D-37 | `rent_increment_percent` XOR `rent_increment_flat_amount` | BR-14 | Model saving guard |
| D-38 | Unique rent charge per `(lease_id, period_start)` | BR-09 / D-33 | Unique DB index |
| D-39 | Consistency of `organization_id` across parent/child | BR-01 | Factories align parent/child; policy checks use active membership |
| D-40 | Payment amount > 0; allocation to same lease/org | BR-24/26 | Model creating guard |
| D-41 | Deleting a lease cascades financial history | NFR-AUD-01 | Lease deleting guard blocks deletion when charges/payments exist |

## 5. Decisions (DQ) — all accepted; none open

| ID | Question | Resolution (ACCEPTED / RESOLVED — now normative) | Owner / status |
|----|----------|---------------------------------------------------|----------------|
| DQ-01 **(ACCEPTED / RESOLVED — implemented in F-02)** | How does one user manage **multiple companies**? | **Resolution:** Membership pivot (`organization_user`) + per-token/session active organization; `users.organization_id` is legacy data only, never runtime authority. | Product (accepted 2026-11-24; implemented 2026-11-27 in F-02) |
| DQ-02 **(ACCEPTED / RESOLVED — implemented in F-01)** | Should platform admins be a role or keep the boolean bypass? | **Resolution:** Separate platform identity/guard + `platform_admins` table; remove the `is_platform_admin` boolean + `Gate::before` bypass from the target design. Platform staff get explicit `platform.*` abilities and metadata-only projections. | Product (accepted 2026-11-24; implemented 2026-11-27 in F-01) |
| DQ-03 **(ACCEPTED / RESOLVED — implemented in F-03)** | Which org data does subscription gating check (trial vs paid, credits)? | **Resolution:** Subscription gating reads `organizations.subscription_status` + `trial_ends_at`; no `credits` column in v1. `CheckPlanStatus` was fixed in F-03. | Product/billing (accepted 2026-11-24; implemented 2026-11-27 in F-03) |
| DQ-04 **(ACCEPTED / RESOLVED — confirmed brief)** | Do renters get Spatie roles or strict lease-membership checks? | **Resolution:** Resolved by confirmed brief — renters use lease-membership (ReBAC) checks; no Spatie roles on the `tenant` guard. | Product/security (resolved by confirmed brief) |
| DQ-05 **(ACCEPTED / RESOLVED — implemented in F-13)** | How are renter-initiated online payments represented as payer? | **Resolution:** Nullable polymorphic payer on payments (`paid_by_tenant_id` alongside `paid_by_user_id`), so renters can pay directly. | Payments design (accepted 2026-11-24; implemented in F-13) |
| DQ-06 **(ACCEPTED / RESOLVED — implemented in F-03/F-12)** | Prevent duplicate rent charges per period? | **Resolution:** Both a DB unique index on `(lease_id, period_start)` and an action-level guard for charges. | Rent work (accepted 2026-11-24; implemented in F-03/F-12) |
| DQ-07 **(RESOLVED — implemented in F-12/F-16)** | When/how are monthly charges generated and delivered? | **Resolution:** organization-level configurable schedule; default **1st of the month at 09:00 in the organization's timezone**. Charges are generated with `GenerateRentChargeAction`, the invoice PDF is produced per FR-RENT-12 / DQ-27, and the invoice is delivered by **email (with PDF) + in-app** notification. Generation/delivery is idempotent per `(lease, period)` (also DQ-06) with the accepted DQ-44 retry policy (doc 8 §10). | Product (resolved 2026-11-24; implemented in F-12/F-16) |
| DQ-08 **(ACCEPTED / RESOLVED — implemented in F-13)** | Late-fee formula & posting timing (grace days, flat vs % base). | **Resolution:** Late fee = flat `late_fee_amount` (or % of `amount_due` when `late_fee_type=percentage`), applied ONCE per charge after `late_fee_grace_days` past due, posted via `PostLateFees`; no compounding; default 0 disables it. | Product (accepted 2026-11-24; implemented in F-13) |
| DQ-09 **(ACCEPTED / RESOLVED — implemented in F-15)** | Backdated increments: what if review happens after `effective_from`? | **Resolution:** If a proposal is reviewed after `effective_from`, clamp the new rate's effective date to the review date; no retroactive re-billing; manager may create a separate adjustment charge. | Product/accounting (accepted 2026-11-24; implemented in F-15) |
| DQ-10 **(ACCEPTED / RESOLVED — implemented in F-13/F-31)** | Refund representation and effect on `amount_paid`. | **Resolution:** Refunds are new rows with `status=refunded` and a negative allocation against `amount_paid`; original payment amount is never mutated. | Payments/accounting (accepted 2026-11-24; implemented in F-13/F-31) |
| DQ-11 **(ACCEPTED / RESOLVED — partial in F-13)** | Overpayment handling. | **Resolution:** Overpayments are tracked in F-13 allocation; a dedicated lease-level credit-balance projection/display remains deferred. | Payments/accounting (accepted 2026-11-24; partial implementation) |
| DQ-12 **(ACCEPTED / RESOLVED — implemented in F-20)** | SLA clock: wall-clock hours or business hours/holidays? | **Resolution:** SLA clock = wall-clock hours (`+N` hours by priority) in UTC; business-hours calendar deferred. | Product (accepted 2026-11-24; implemented in F-20) |
| DQ-13 **(ACCEPTED / RESOLVED — partial in F-20)** | Who authors maintenance comments/attachments (User only vs polymorphic)? | **Resolution:** Maintenance comments accept `User` or `Tenant` authors (F-20); attachment upload endpoints remain planned. | Product (accepted 2026-11-24; partial implementation) |
| DQ-43 **(ACCEPTED / RESOLVED — implemented in F-15)** | Should a `manual_approval` rent-increment proposal be raised **before** the increment due date? | **Resolution:** per-lease `rent_increment_proposal_lead_days` (default **7**, `0` = on due date); job triggers when `next_increment_due_date − lead_days <= today`, skips pending proposals, and applies only to `manual_approval`. `effective_from` remains the original due date. Notification timing unchanged. | Product (resolved 2026-11-24; implemented in F-15) |
| DQ-44 **(ACCEPTED / RESOLVED — implemented in F-16)** | Exact failure/retry policy for invoice generation and delivery (FR-RENT-14, DQ-07). | **Resolution:** max **3 attempts total** (initial + 2 retries), backoff **15 minutes then 1 hour**, hard bounce stops retries; after final failure `invoice_delivery_failed`, admin alerts in-app and by email, manual "resend invoice" action. Failed email never suppresses the in-app notification; outcomes are audit-logged. `DeliverInvoiceJob` implements the policy. | Product / notifications (resolved 2026-11-24; implemented in F-16) |
| DQ-45 **(ACCEPTED / NORMATIVE — recommendation accepted)** | Do **guarantors** get their own relationship entity, and do they receive portal access by default? | **Resolution (now normative):** add a separate `lease_guarantors` relationship (distinct from tenant membership); portal access **OFF** by default, opt-in only through an explicit invitation → verification → global `tenants` account → org profile → `lease_renters` membership. `lease_renters` may still carry `renter_role = guarantor` for guarantors who *are* platform users. | Product / renter architecture (resolved 2026-11-24) |

> **All DQs 01–45 are ACCEPTED / RESOLVED.** They are implemented in F-00…F-35
> except for the explicitly deferred items: the dedicated lease-level
> credit-balance projection (DQ-11, partial) and maintenance attachment upload
> endpoints (DQ-13, partial). DQ-29…DQ-42 are accepted and normative (doc 15
> §14.1, doc 17 §12); DQ-43 and DQ-44 were implemented in F-15/F-16; DQ-45 is
> accepted/normative. DQ-14, DQ-18 and DQ-23 were resolved by the confirmed
> brief. No DQ remains open. "Planned" wording in older feature specs is
> historical, not a current status.
>
> **Confirmed (not open):** the participant role taxonomy in docs 15–17 — **primary
> tenant / co-tenant / occupant (family member) / guarantor** — replaces the earlier
> single "non-user co-renter" concept. The guarantor entity/default-access
> question above (DQ-45) is now a decided, accepted policy — no longer a choice.

## 6. Historical resolution order (all steps completed)

> Retained for traceability; every step below was completed in F-00…F-35.

1. Fix defects that block existing flows: D-25, D-27, D-28 (increment approval end-to-end).
2. DQ-01, DQ-04, DQ-05 (tenancy/auth shape) are **ACCEPTED / RESOLVED**; apply their normative resolutions before building user/renter APIs.
3. Implement missing controllers (D-09/10) with policies (D-21) and uniform envelopes.
4. Build payment allocation + webhook (D-11/12) per accepted DQ-10/11.
5. Add scheduled jobs (D-13/14/22 — late fees per DQ-08, SLA clock per DQ-12) and notifications, then invoice PDFs (D-15 per DQ-27).
6. Tighten DB constraints (D-36…D-41) and update the ERD/source docs (D-01…D-08, D-32).
