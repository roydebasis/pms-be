## SSLCommerz gateway

- **Feature:** F-31
- **Guards:** `auth:sanctum` / `auth:tenant` for session creation; public for IPN/redirects.

| Method | Path | Purpose |
|--------|------|---------|
| POST | `/api/v1/payments/sslcommerz/session` | Staff session creation |
| POST | `/api/v1/renter/payments/sslcommerz/session` | Renter session creation |
| GET | `/api/v1/payments/sslcommerz/sessions/{session}` | Session state |
| POST | `/api/v1/webhooks/sslcommerz/ipn` | Authoritative server-to-server notification |
| GET/POST | `/api/v1/webhooks/sslcommerz/{success,fail,cancel}` | Advisory browser redirects |
| POST | `/api/v1/payments/{payment}/refunds` | Initiate refund |
| GET | `/api/v1/payments/{payment}/refunds` | List refunds (F-23 envelope) |
| GET | `/api/v1/payment-refunds/{refund}` | Refund detail |

### Gateway selection

`GET /api/v1/payment-methods` (and the renter equivalent) returns
`{value, label, gateway}`. The frontend chooses the gateway explicitly by
posting the corresponding `method`:
- `card` → `stripe`
- `sslcommerz`, `bkash`, `nagad`, `bank_transfer` → `sslcommerz`
- offline methods → `null`

`bkash` and `nagad` are alias labels only; SSLCommerz supplies those channels.

### Session creation body

`lease_id`, `amount` (10.00–500000.00), `currency` (`BDT` only in v1),
`method` (one of the gateway methods above), optional `rent_charge_id` and
`reference`. `organization_id` is prohibited and derived server-side. Payer ids
are accepted on the staff surface and forbidden on the renter surface (derived
from the tenant token).

Response: F-23 envelope with session fields plus `session_key`, `redirect_url`
(the SSLCommerz `GatewayPageURL`) and `logo`. The frontend redirects the user to
`redirect_url`; do **not** treat the success/cancel redirect as proof of payment.

### Settlement rules

- IPN must carry `status=VALID`; amount and currency are compared to the local
  session, then `val_id` is verified via the Order Validation API.
- Only `VALID` / `VALIDATED` verification results allocate a payment, once per
  `tran_id`. `risk_level = 1` is held (`risk_hold`) when `SSLCZ_RISK_HOLD=true`.
- `payments:reconcile-sslcommerz` (hourly) resolves `pending` sessions by
  `sessionkey`.
- Refunds use `bank_tran_id` + a generated `refund_trans_id`; local state is
  `processing` until `payments:refresh-sslcommerz-refunds` (hourly) sees
  `refunded`, at which point exactly one negative payment is posted.

Audit events record reconciliation/refund counts; gateway secrets are redacted.
