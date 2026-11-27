# F-13 — Code review record

Verdict: APPROVED (batch confirmation through F-15).

Implemented `AllocatePaymentAction` with row-locked allocation, partial/full
statuses, overpayment remainder in meta, refunds as negative rows, and dual
payer columns (`paid_by_user_id` / `paid_by_tenant_id`, DQ-05). Payment guard
rejects non-positive payments and non-negative refunds.

Verification: 3 tests / 11 assertions; full suite green.
