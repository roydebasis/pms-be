# F-31 — SSLCommerz gateway

Status: **released 2026-11-28**. Gate was `proceed with F-31`.

## Confirmed product decisions

1. Integration mode: **Hosted redirect** (backend returns `GatewayPageURL`;
   frontend redirects). No Easy Checkout popup in v1.
2. Payment methods: add `sslcommerz`; keep `bkash` and `nagad` as **alias
   labels** routed through SSLCommerz channels. No separate bKash/Nagad
   integrations.
3. Stripe stays installed and usable for `card`; no removal or rewrite.
4. Refund API is **in scope now** (initiate + status query + reconciliation).

## Scope

Add a session-based payment gateway alongside `PaymentGateway` (Stripe):
create session, IPN listener, mandatory Order Validation API call, transaction
query for reconciliation, and refund lifecycle. Everything stays server-side
using Laravel's HTTP client — no new composer dependency (the official Laravel
library only supports v5.6–v10).

References:
- <https://developer.sslcommerz.com/doc/v4/>
- <https://github.com/sslcommerz/SSLCommerz-Laravel>

## Hard requirements from the documentation

- Sandbox `https://sandbox.sslcommerz.com`, live `https://securepay.sslcommerz.com`;
  TLS 1.2 or above.
- Store ID / Store Password from env only; never committed.
- `total_amount` between **10.00 and 500000.00 BDT**; `tran_id` unique.
- Mandatory initiation fields: store credentials, amount, currency, tran_id,
  product fields, customer fields, success/fail/cancel URLs, `ipn_url`.
  Use `product_profile = non-physical-goods` for rent (no shipping fields).
- Carry `organization_id`, `lease_id`, `rent_charge_id` and payer id in
  `value_a`…`value_d` (max 255 chars each).
- IPN is a server-to-server POST with **no user session**; it must be publicly
  reachable on 80/443. Register it in the merchant panel as well.
- **Always validate IPN via the Order Validation API** (`val_id`) before
  changing any local state. Check `status`, `amount`, currency and `risk_level`.
- `risk_level = 1` means a risky payment: hold service pending verification.
- Success/fail/cancel redirects are advisory only, never authoritative.
- Refund initiation requires `bank_tran_id`, `refund_trans_id` (mandatory since
  2025-02-24), `refund_amount`, `refund_remarks`; production needs the public IP
  registered.
- Firewall: sandbox `103.26.139.87`; live `103.26.139.81`, `103.26.139.148`,
  `103.132.153.81`, `103.132.153.148`.
