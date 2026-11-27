## Charges, payments and webhooks

### Charges (F-12)
`POST /api/v1/rent-charges` creates a manual charge (lease_id, period_start,
period_end, due_date, amount_due). Scheduled commands:
`rent:generate-charges` (monthly, config `billing.invoice.day_of_month/time`)
and `rent:post-late-fees` (daily). Unique `(lease_id, period_start)`; duplicate
generation is skipped.

### Payments (F-13)
`POST /api/v1/payments` records a manual payment with allocation. Body:
`lease_id`, `amount`, `method` (`cash`, `bank_transfer`, `bkash`, `nagad`,
`card`, `ach`, `check`, `other`), either `paid_by_user_id` or
`paid_by_tenant_id`, optional `rent_charge_id`. Partial payments set charge
status `partial`; full payments `paid`; overpayment remainder is returned in
`meta.unallocated`. Refunds are negative rows with `status: refunded`.

`POST /api/v1/payments/intent` (F-14) returns `{payment_intent_id,
client_secret}` via the `PaymentGateway` contract.

### Webhook (F-14)
`POST /api/v1/webhooks/stripe` verifies `Stripe-Signature` with
`services.stripe.webhook_secret`. Handles `payment_intent.succeeded` and
`payment_intent.payment_failed`; replays are ignored by
`stripe_payment_intent_id`. Invalid signatures return `400`.
