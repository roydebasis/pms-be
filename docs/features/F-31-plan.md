# F-31 — Implementation plan

Status: **completed 2026-11-28**.

## Resolved choices

- The frontend picks the gateway explicitly via `payment.method`, using the
  `gateway` field returned by `GET /payment-methods`.
- Stripe remains available for `card`; all other gateway methods route to
  SSLCommerz.
- Sandbox credentials are supplied by the operator through `.env`; no secret is
  committed.

## 1. Configuration and gateway boundary

- `config/sslcommerz.php`: `test_mode`, credentials (env), sandbox/live domains,
  endpoint paths (`gwprocess/v4/api.php`, `validationserverAPI.php`,
  `merchantTransIDvalidationAPI.php`), callback paths, HTTP timeout,
  `risk_hold` flag, method-to-channel aliases (`bkash`, `nagad`).
- New `App\Shared\Contracts\SessionPaymentGateway` interface alongside the
  existing `PaymentGateway` (Stripe remains unchanged). Methods with documented
  array shapes: `createSession`, `validate`, `queryBySession`, `queryByTranId`,
  `initiateRefund`, `queryRefund`.
- `App\Modules\Billing\SslCommerzGateway` implements it using `Http` facade;
  bind in `AppServiceProvider`. No new dependency.
- Extend `AuditRecorder` redaction with `store_passwd`, `verify_sign`,
  `sessionkey`, `val_id`.

## 2. Data model

- `payment_sessions`: `organization_id`, unique `tran_id`, `lease_id`,
  `rent_charge_id`, `amount`, `currency`, `method`, `payer_type`/`payer_id`,
  `status` (`pending`/`valid`/`failed`/`cancelled`/`expired`/`unattempted`/
  `risk_hold`), `sessionkey`, `val_id`, `bank_tran_id`, `meta`, `expires_at`,
  timestamps. Indexes on `tran_id` (unique), `sessionkey`,
  `(organization_id, status)`.
- `payment_refunds`: `organization_id`, `payment_id`, unique `refund_trans_id`,
  `refund_ref_id`, `amount`, `remarks`, `status`, `requested_by_type`/`id`,
  timestamps. Indexes on `refund_ref_id`, `(organization_id, payment_id)`.
- Models + factories; keep all write paths idempotent by unique ids.

## 3. Session initiation (staff + renter surfaces)

- `POST /api/v1/payments/sslcommerz/session`
- `POST /api/v1/renter/payments/sslcommerz/session`
- Validate lease/charge/payer with the same rules as `StorePaymentRequest`;
  `method` may be `sslcommerz`, `bkash` or `nagad` (alias → channel hint).
- Create the local `payment_sessions` row **before** calling SSLCommerz, then
  call `createSession`; persist `sessionkey` and return
  `{session_key, redirect_url, logo, status}` for the frontend to redirect.

## 4. Callbacks and IPN (public, no auth, CSRF-exempt)

- `POST /api/v1/webhooks/sslcommerz/ipn` — authoritative:
  1. reject unknown/duplicate `tran_id`;
  2. compare amount/currency/`value_*` with the local session;
  3. call `validate($val_id)`; only `VALID`/`VALIDATED` proceed;
  4. `risk_level = 1` → `risk_hold`, no allocation;
  5. allocate via `AllocatePaymentAction` exactly once; mark session `valid`.
- `GET|POST /api/v1/webhooks/sslcommerz/{success,fail,cancel}` — redirect-only,
  advisory status for the frontend. Never allocate money here.

## 5. Reconciliation

- `payments:reconcile-sslcommerz` command: query `PENDING` sessions by
  `sessionkey` (fallback `tran_id`), then run the same validation/allocation
  path as IPN. Schedule hourly. Log via `AuditEvent`.

## 6. Refunds (in scope now)

- `POST /api/v1/payments/{payment}/refunds` — initiate via
  `initiateRefund($bank_tran_id, $refund_trans_id, amount, remarks, refe_id)`;
  persist `payment_refunds`.
- `GET /api/v1/payments/{payment}/refunds` and
  `GET /api/v1/payment-refunds/{refund}` — scoped to the active org.
- `payments:refresh-sslcommerz-refunds` (hourly): query each non-final refund by
  `refund_ref_id`; on `refunded`, post one negative payment via
  `AllocatePaymentAction` with `meta.refund_ref_id` for dedupe.

## 7. Tests (all HTTP faked)

- Session creation: valid, amount out of range, unknown method, alias mapping,
  API failure, local session persisted before remote call.
- IPN: invalid/unknown `tran_id`, amount mismatch, invalid `val_id`,
  `VALIDATED` accepted, `risk_level=1` hold, duplicate IPN allocates once,
  fail/cancel/expired statuses.
- Redirect callbacks do not mutate payment state.
- Reconciliation resolves a `PENDING` session and is idempotent.
- Refund: initiate, query status, exactly one negative payment on completion,
  cross-org refund ids return `404`, secret redaction in audit rows.

## 8. Docs and release

- Spec/plan/review for F-31; `docs/api/F-31-sslcommerz.md`; update
  `_conventions.md`, doc 20, doc 04 (new tables), `PROGRESS.md`, release plan,
  runbook (IPN URL, firewall IPs, env keys, new scheduled commands).
- `composer docs:api`; full Pest suite + Pint; push to `development`; verify CI.

## Open items to confirm during implementation

- Whether `card` stays on Stripe while all other methods route to SSLCommerz
  (recommended given decision 3), or whether the frontend chooses a gateway.
- IPN route being publicly reachable in staging before go-live.
