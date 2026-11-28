## Payment methods & proof

- **Feature:** F-27
- **Guards:** `auth:sanctum` (staff) / `auth:tenant` (renter)

| Method | Staff path | Renter path |
|--------|-----------|-------------|
| GET | `/api/v1/payment-methods` | `/api/v1/renter/payment-methods` |
| POST | `/api/v1/payments/{payment}/proof` | `/api/v1/renter/payments/{payment}/proof` |
| GET | `/api/v1/payments/{payment}/proof` | `/api/v1/renter/payments/{payment}/proof` |
| GET | `/api/v1/payment-proofs/{proof}/serve` (signed) | `/api/v1/renter/payment-proofs/{proof}/serve` (signed) |

The catalogue reads `billing.payment_methods` (`cash`, `bank_transfer`,
`bkash`, `nagad`, `card`, `ach`, `check`, `other`) and returns
`[{value, label}]`. Payment creation accepts an optional `reference`, stored in
`payment.meta.reference`; an unknown `method` returns `422`.

Proof upload takes a multipart `file` (pdf/jpg/jpeg/png, max 10 MB) and returns
proof metadata (`id`, `payment_id`, `lease_id`, `original_name`, `mime`, `size`,
`uploaded_at`) — never the storage path. The signed-URL response adds `url`.

Staff must have an active org membership plus `payments.view`/`payments.create`;
renters must be the payment's payer with active lease access. Signed URLs embed
the actor id and **recheck** access at serve time: revoking membership returns
`404`. Every upload/link appends a `payment_proof.*` audit event with ids only.
