# 13 — Gaps, Discrepancies, Defects and Open Questions

This document is the **action list** produced by comparing `zoniq_erd.html`, the
product brief and the current Laravel scaffold. Nothing here has been fixed —
this step is specification only.

## 1. ERD ↔ implementation discrepancies

| ID | ERD says | Code does | Impact / decision |
|----|----------|-----------|-------------------|
| D-01 | `LEASE_TENANT` links `USER` via `user_id` | Separate `tenants` table; pivot uses `tenant_id` | **Code is intentional** (renters can span orgs). Update ERD to add `TENANT` and change the relationship. |
| D-02 | `USER` is the renter in `LEASE_TENANT` | `User` = staff, `Tenant` = renter, separate guards | Documented terminology (doc 1). Product must confirm. |
| D-03 | `PAYMENT.paid_by_user_id` → user | Same, pointing at staff `users` | Renter-initiated online payments use the accepted DQ-05 polymorphic payer (Planned). |
| D-04 | `LEASE` shows `rent_increment_mode`, `next_increment_due_date` only | Code adds percent/flat/frequency fields | ERD is an abbreviation; code is richer. |
| D-05 | `RENT_CHARGE` has `due_date`, `amount_due`, `status` | Code adds period bounds, `amount_paid`, `late_fee_applied` | Needed for proration/partial payments — keep. |
| D-06 | `MAINTENANCE_REQUEST_COMMENT` = id + FK only | Adds `user_id`, `body` | Keep; required for comments. |
| D-07 | No `model_has_permissions`, attachments, reset/session/notification tables | Code-only tables exist | Update ERD diagram to reflect full schema. |
| D-08 | `PERSONAL_ACCESS_TOKEN` simplified (`tokenable_id`, `token`) | Full Sanctum morphs + abilities/expiry | Keep. |

## 2. Unimplemented / stub components (by priority)

| ID | Component | State | Needed for |
|----|-----------|-------|------------|
| D-09 | `PropertyController`, `UnitController`, `LeaseController`, `MaintenanceRequestController` | Empty stubs, routes registered | Core CRUD (FR-PROP/UNIT/LEASE/MAINT) |
| D-10 | `PaymentController::createIntent`, `index` | Empty stubs, routes registered | Online + list payments |
| D-11 | Manual payment endpoint, allocation action, partial-payment status updates | Missing | FR-PAY-06/07 |
| D-12 | Stripe webhook route + signature verification + idempotency | Missing | FR-PAY-04/05 |
| D-13 | Monthly rent-charge generation scheduler | Missing (action exists); DQ-07 now resolved, still **planned, not implemented** | FR-RENT-03, FR-RENT-14 |
| D-14 | Late-fee calculation job | Missing | FR-RENT-13 |
| D-15 | Invoice PDF generation (dompdf installed) | Missing | FR-RENT-12 |
| D-16 | Renter auth endpoints + renter portal (`tenant` guard) | Config only | FR-AUTH-08, US-7 |
| D-17 | User invitation/management endpoints (list/create/update) | Missing | FR-USR-01/02 |
| D-18 | Email verification controller/routes | Stub | FR-AUTH-07 |
| D-19 | Dashboard summary endpoint | Commented out | Reporting |
| D-20 | Maintenance comments/attachments/assignment endpoints | Missing | FR-MAINT-06 |
| D-21 | Policies for Property, Unit, RentCharge, Payment, MaintenanceRequest | Missing | Authorization completeness |
| D-22 | SLA breach, rent-due, lease-expiry jobs & notifications | Planned only | FR-NOTIF-03, FR-MAINT-09 |
| D-23 | "Multiple companies under one login" | Missing | FR-ORG-06 / product brief |
| D-24 | Factories/seeds for Tenant, Property, Lease, charges, payments (and consistent demo data) | Partial (UserFactory + demo seeder) | Testing/demo |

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
| DQ-03 **(ACCEPTED / RESOLVED)** | Which org data does subscription gating check (trial vs paid, credits)? | **Resolution:** Subscription gating reads `organizations.subscription_status` + `trial_ends_at`; add a `credits` column to organizations only if usage billing is later adopted; fix/replace `CheckPlanStatus`. Planned. | Product/billing (accepted 2026-11-24; Planned — not implemented) |
| DQ-04 **(ACCEPTED / RESOLVED — confirmed brief)** | Do renters get Spatie roles or strict lease-membership checks? | **Resolution:** Resolved by confirmed brief — renters use lease-membership (ReBAC) checks; no Spatie roles on the `tenant` guard. | Product/security (resolved by confirmed brief) |
| DQ-05 **(ACCEPTED / RESOLVED)** | How are renter-initiated online payments represented as payer? | **Resolution:** Nullable polymorphic payer on payments (`paid_by_tenant_id` alongside `paid_by_user_id`), so renters can pay directly. Planned. | Payments design (accepted 2026-11-24; Planned — not implemented) |
| DQ-06 **(ACCEPTED / RESOLVED)** | Prevent duplicate rent charges per period? | **Resolution:** Both a DB unique index on `(lease_id, period_start)` and an action-level guard for charges. | Rent work (accepted 2026-11-24; Planned — not implemented) |
| DQ-07 **(RESOLVED — recommendation accepted; planned feature, not implemented)** | When/how are monthly charges generated and delivered? | **Resolution:** organization-level configurable schedule; default **1st of the month at 09:00 in the organization's timezone**. Charges are generated with the existing `GenerateRentChargeAction` rules, the invoice PDF is produced per FR-RENT-12 / DQ-27, and the invoice is delivered by **email (with PDF) + in-app** notification. Generation/delivery must be **idempotent per `(lease, period)`** (also DQ-06). Failure/retry handling is specified in doc 8 §10 using the **accepted DQ-44 policy** (max 3 attempts — initial + 2 retries — with 15-minute then 1-hour backoff). Status: **planned, not implemented** (FR-RENT-14, doc 8 §10, doc 11 N-09). | Product (resolved 2026-11-24) |
| DQ-08 **(ACCEPTED / RESOLVED)** | Late-fee formula & posting timing (grace days, flat vs % base). | **Resolution:** Late fee = flat `late_fee_amount` (or % of `amount_due` when `late_fee_type=percentage`), applied ONCE per charge after `late_fee_grace_days` past due; posted as its own append-only ledger line; no compounding; default 0 disables it. Planned. | Product (accepted 2026-11-24; Planned — not implemented) |
| DQ-09 **(ACCEPTED / RESOLVED)** | Backdated increments: what if review happens after `effective_from`? | **Resolution:** If a proposal is reviewed after `effective_from`, clamp the new rate's effective date to the review date (later of proposal effective date and approval date); no retroactive re-billing; manager may create a separate adjustment charge. | Product/accounting (accepted 2026-11-24; Planned — not implemented) |
| DQ-10 **(ACCEPTED / RESOLVED)** | Refund representation and effect on `amount_paid`. | **Resolution:** Refunds are new rows with `status=refunded` and a negative allocation against `amount_paid`; original payment amount is never mutated. | Payments/accounting (accepted 2026-11-24; Planned — not implemented) |
| DQ-11 **(ACCEPTED / RESOLVED)** | Overpayment handling. | **Resolution:** Overpayments become a lease-level credit balance, applied to oldest open charges first, then the next due charge; displayed separately. | Payments/accounting (accepted 2026-11-24; Planned — not implemented) |
| DQ-12 **(ACCEPTED / RESOLVED)** | SLA clock: wall-clock hours or business hours/holidays? | **Resolution:** SLA clock = wall-clock hours (`+N` hours by priority) in UTC; business-hours calendar deferred. | Product (accepted 2026-11-24; Planned — not implemented) |
| DQ-13 **(ACCEPTED / RESOLVED)** | Who authors maintenance comments/attachments (User only vs polymorphic)? | **Resolution:** Maintenance comments/attachments use a polymorphic author (`User` or `Tenant`) so renters can participate. | Product (accepted 2026-11-24; Planned — not implemented) |
| DQ-43 **(ACCEPTED / RESOLVED — recommendation accepted; planned feature, not implemented)** | Should a `manual_approval` rent-increment proposal be raised **before** the increment due date instead of only on/after the due date? | **Resolution:** the proposal is raised a configurable number of days **before** `next_increment_due_date`. Per-lease field `rent_increment_proposal_lead_days`, default **7**, with `0` = raise on the due date; an optional org-level default lives in `organizations.settings`. Job trigger becomes `next_increment_due_date − lead_days <= today`; still skip when a pending proposal exists; still applies to `manual_approval` (`auto` mode still applies on the due date itself). The proposal's `effective_from` remains the **original due date**, not the early notice date. Org admin/manager notifications are sent **at proposal-raise time** (now early); the tenant approval notification still uses the effective date. Post-review due-date behaviour is unchanged. **Status: Planned — not implemented** (doc 8 §7–§8, doc 11 §2.1, FR-RENT-06/07/15). | Product (resolved 2026-11-24) |
| DQ-44 **(ACCEPTED / RESOLVED — recommendation accepted; planned feature, not implemented)** | Exact **failure/retry policy** for configured invoice generation and delivery (FR-RENT-14, DQ-07): max attempts, backoff interval and escalation threshold. | **Resolution (now normative):** max **3 attempts total** (initial delivery + 2 retries). Retry intervals: **15 minutes, then 1 hour**. A **hard bounce stops retries immediately**. After final failure: mark the delivery as `invoice_delivery_failed`, alert org admins **in-app and by email**, and expose a manual **"resend invoice"** action. A failed email **never suppresses the in-app notification**; every outcome is **audit-logged**. Retries apply to **delivery only** — never regenerate the charge or re-notify a channel that already succeeded. **Generation failures** get the same bounded retry/backoff; after final failure, alert admins and skip that `(lease, period)` without creating a partial/zero charge. Status: **planned, not implemented** (FR-RENT-14, doc 8 §10, doc 11 N-09). | Product / notifications (resolved 2026-11-24) |
| DQ-45 **(ACCEPTED / NORMATIVE — recommendation accepted)** | Do **guarantors** get their own relationship entity, and do they receive portal access by default? | **Resolution (now normative):** add a separate `lease_guarantors` relationship (distinct from tenant membership); portal access **OFF** by default, opt-in only through an explicit invitation → verification → global `tenants` account → org profile → `lease_renters` membership. `lease_renters` may still carry `renter_role = guarantor` for guarantors who *are* platform users. | Product / renter architecture (resolved 2026-11-24) |

> **All DQs 01–45 are now ACCEPTED / RESOLVED.** DQ-01…DQ-13 above (except DQ-07, already
> resolved) and DQ-15/16/17/19/20/21/22/24/25/26/27/28 in doc 15 §14 are accepted / resolved
> with the normative resolutions recorded in those tables; where the feature is not yet built,
> status is **Planned — not implemented**. DQ-29…DQ-42 are accepted and normative (doc 15 §14.1,
> doc 17 §12). DQ-43 is **ACCEPTED / RESOLVED** (planned, not implemented); DQ-44 is **ACCEPTED /
> RESOLVED** (recommendation accepted; planned, not implemented) with the normative retry policy
> above; DQ-45 is **ACCEPTED / NORMATIVE** (recommendation accepted). DQ-14, DQ-18 and DQ-23
> were resolved by the confirmed brief. No DQ in the DQ-01…DQ-45 sequence remains open.
> "Planned — not implemented" marks future release work (F-24 onward), not an open decision.
>
> **Confirmed (not open):** the participant role taxonomy in docs 15–17 — **primary
> tenant / co-tenant / occupant (family member) / guarantor** — replaces the earlier
> single "non-user co-renter" concept. The guarantor entity/default-access
> question above (DQ-45) is now a decided, accepted policy — no longer a choice.

## 6. Recommended resolution order

1. Fix defects that block existing flows: D-25, D-27, D-28 (increment approval end-to-end).
2. DQ-01, DQ-04, DQ-05 (tenancy/auth shape) are **ACCEPTED / RESOLVED**; apply their normative resolutions before building user/renter APIs.
3. Implement missing controllers (D-09/10) with policies (D-21) and uniform envelopes.
4. Build payment allocation + webhook (D-11/12) per accepted DQ-10/11.
5. Add scheduled jobs (D-13/14/22 — late fees per DQ-08, SLA clock per DQ-12) and notifications, then invoice PDFs (D-15 per DQ-27).
6. Tighten DB constraints (D-36…D-41) and update the ERD/source docs (D-01…D-08, D-32).
