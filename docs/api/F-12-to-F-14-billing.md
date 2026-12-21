## Charges, payments and webhooks

### Charges (F-12)
`POST /api/v1/rent-charges` creates a manual charge (lease_id, period_start,
period_end, due_date, amount_due). Scheduled commands:
`rent:generate-charges` (monthly, config `billing.invoice.day_of_month/time`)
and `rent:post-late-fees` (daily). Unique `(lease_id, period_start)`; duplicate
generation is skipped.

`GET /api/v1/rent-charges` lists charges in the active organization, paginated
20 per page and ordered by `due_date` descending then `id` descending. Requires
an active membership and the `rent_charges.view` permission. Each row includes
`lease`, `unit`, `property`, `tenant`, and latest `payment` projections alongside
the standard charge fields.

| Query | Values | Behaviour |
|-------|--------|-----------|
| `q` | string | Toolbar global search: resident name/email/phone (tenant or organization renter profile), unit number, property name, or invoice ID (`1`, `CHG-0001`, `#CHG-0001`) |
| `status` | `all` (default), `paid`, `pending`, `overdue` | `paid` = stored paid; `pending` = pending/partial and due today or later; `overdue` = unpaid and due before today |
| `resident` | string | Advanced resident search on name/email/phone |
| `property_id` | integer | Advanced org-scoped property filter |
| `due_from`, `due_to` | `YYYY-MM-DD` | Inclusive due-date range; `due_to` must be on or after `due_from` |
| `amount_min`, `amount_max` | number >= 0 | Inclusive `amount_due` range; `amount_max` must be >= `amount_min` |
| `preset` | `all_time`, `this_month`, `last_month`, `this_year` | Optional server-side date shortcut; explicit `due_from`/`due_to` win. Frontend quick presets should set the due-date range directly |

Invalid filter values or reversed date/amount ranges return `422
VALIDATION_ERROR`. Missing/invalid tokens return `401 UNAUTHENTICATED`; staff
without `rent_charges.view` return `403 UNAUTHORIZED`. Only charges belonging to
the active organization are returned.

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
