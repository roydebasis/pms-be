# F-03 — Foundation hardening & CI baseline

## 1. Confirmation

- **Confirmed by:** product owner — `proceed with F-03` (2026-11-27), with
  permission to change base tables and re-migrate because the project is early.
- **Source card:** [docs/18 §4 F-03](../18-feature-release-plan.md#f-03--foundation-hardening--ci-baseline).

## 2. Goal

Close the remaining scaffold defects (D-29…D-41), add missing factories and
policies, enforce data-integrity rules, wire subscription gating, and add a CI
workflow. D-25…D-28 are already fixed and must remain green.

## 3. Scope

**In:** `PaymentStatus::label()` (D-30), explicit slug support (D-34),
`ApiResponse::error()` default `errors: []` (D-35), org-based `CheckPlanStatus`
(DQ-03), README/docblock cleanup (D-31/D-32), factories for Property/Unit/Lease/
RentCharge/Payment, missing policies, DB/application constraints D-36…D-41,
CI workflow, docs 04/07/13 sync.

**Out:** controller business behaviour (F-05), payment allocation/webhook (F-13/F-14),
billing automation (F-12…F-16).

## 4. Key rules

1. D-38: unique `(lease_id, period_start)` on `rent_charges`.
2. D-40: payments must have a positive amount and allocate within the same org/lease.
3. D-37: rent increment percent and flat amount are mutually exclusive.
4. D-41: a lease with rent charges or payments cannot be deleted.
5. D-36/D-39: one primary tenant per lease and parent/child org consistency are
   enforced in application guards + tests where the DBMS lacks portable partial indexes.
6. All new policies use active-org membership from `OrganizationContext`, never `users.organization_id`.
7. Subscription gating reads `organizations.subscription_status` / `trial_ends_at`.

## 5. Test matrix

Enum labels, slug behaviour, envelope default, plan middleware state matrix,
policy cross-org denial, factory validity, unique charge period, positive payment,
increment XOR, lease deletion guard, full suite and Pint.
