# 09 — Payments (Online, Manual and Partial)

## 1. Scope

Payments record money received against a lease, optionally allocated to a rent
charge (invoice). The system must support:

- **Online payments** via Stripe (card/ACH) — PaymentIntent + webhook.
- **Manual payments** recorded by staff (cash, check, other, or manually-entered card).
- **Partial payments** — multiple payments contributing to one charge with an
  accurate outstanding balance.
- **Refunds / failed payments** as explicit states.

Current state: implemented in F-13 (manual/partial/refunds + allocation), F-14
(Stripe), F-27 (method catalogue + proofs) and F-31 (SSLCommerz). This document
records the resulting contract.

## 2. Payment record (`payments` table)

| Field | Spec |
|-------|------|
| `organization_id` | Required; auto-filled from auth user / copied from lease. |
| `lease_id` | Required — every payment is tied to a lease. |
| `rent_charge_id` | Optional — null means unallocated (e.g. advance payment). |
| `paid_by_user_id` | Staff payer. DQ-05 **implemented in F-13**: nullable polymorphic payer — `paid_by_tenant_id` alongside `paid_by_user_id` — so renters can pay directly. |
| `amount` | decimal(10,2), must be > 0 for a normal payment. |
| `currency` | string(3), default `BDT`. |
| `method` | `cash`, `bank_transfer`, `bkash`, `nagad`, `sslcommerz`, `card`, `ach`, `check`, `other` (F-27/F-31); `gateway` selects `stripe` / `sslcommerz` / `null`. |
| `status` | `pending` / `succeeded` / `failed` / `refunded`. |
| `stripe_payment_intent_id` | Nullable, indexed — idempotency key for online flows. |
| `stripe_charge_id` | Nullable, indexed. |
| `meta` | JSON — gateway payload / manual reference / notes. |

Model relations: `lease()`, `rentCharge()`, `payer()` (User).

## 3. Payment method taxonomy

| Method | Channel | Flow |
|--------|---------|------|
| `card` | Online (Stripe) or manual entry | `POST /payments/intent` → Stripe PaymentIntent → webhook marks `succeeded`. Manual card: staff records directly. |
| `ach` | Online (Stripe) | Same as card; ACH may settle asynchronously → webhook-driven status. |
| `cash` | Manual | Staff records amount + optional note in `meta`. |
| `check` | Manual | Staff records amount + check number in `meta`. |
| `other` | Manual | Staff records amount + description in `meta`. |

## 4. Payment lifecycle

```mermaid
stateDiagram-v2
    [*] --> pending: intent created / manual entry
    pending --> succeeded: Stripe webhook succeeded / staff confirms
    pending --> failed: Stripe webhook failed
    succeeded --> refunded: refund issued
    failed --> pending: retry (new payment row recommended)
```

- A payment row is **immutable** after success except for `status` transitions to
  `refunded`. Corrections are made with new rows (negative/refund rows), not by
  editing amounts.
- `pending` payments must **not** increase `rent_charges.amount_paid`.
- `failed` and `refunded` payments must **not** count toward a charge balance
  (refund should decrease it — see §7).

## 5. Partial payment specification

### 5.1 Definitions

```
balanceDue(charge) = amount_due + late_fee_applied − amount_paid
```

A payment is **partial** when `0 < amount_paid < amount_due + late_fee_applied`.
The charge status becomes `partial`. When `amount_paid >= amount_due + late_fee_applied`,
the charge becomes `paid`.

### 5.2 Allocation algorithm (to implement)

For a payment aimed at a specific `rent_charge_id`:

```
DB::transaction:
  1. lock charge row (lockForUpdate)
  2. verify charge.organization_id == payment.organization_id
     and charge.lease_id == payment.lease_id
  3. create Payment row with status = succeeded
  4. charge.amount_paid += payment.amount
  5. recompute status:
       if amount_paid >= amount_due + late_fee_applied → 'paid'
       elseif amount_paid > 0                         → 'partial'
       else                                           → 'pending'
  6. save charge
```

For an **unallocated** payment (`rent_charge_id = null`), the payment is recorded
only; a subsequent "allocate payment" action must apply the same transaction
against a chosen charge.

### 5.3 Worked example (partial → paid)

Charge: `amount_due = 1000.00`, `late_fee_applied = 0`, `amount_paid = 0`, status `pending`.

| Step | Payment | `amount_paid` | `balanceDue()` | Status |
|------|---------|---------------|----------------|--------|
| 1 | cash 400.00 | 400.00 | 600.00 | `partial` |
| 2 | check 250.00 | 650.00 | 350.00 | `partial` |
| 3 | card 350.00 (online) | 1000.00 | 0.00 | `paid` |

### 5.4 Rules

| ID | Rule |
|----|------|
| BR-15 | Balance = due + late fee − paid. |
| BR-16 | Status transitions as defined in §5.2. |
| BR-17 | Online webhook events are idempotent by `stripe_payment_intent_id` — a replayed event must not create a second payment or double-increment `amount_paid`. |
| BR-23 | Allocation and payment creation are one DB transaction with a row lock. |
| BR-24 | A payment cannot be allocated to a charge from a different organization or lease. |
| BR-25 | Only `succeeded` payments affect charge balances. |
| BR-26 | Payment amounts > 0; overpayment handling per DQ-11 **ACCEPTED / RESOLVED**. |

## 6. Online payment flow (Stripe)

```mermaid
sequenceDiagram
    participant UI as Renter/Staff UI
    participant API as PaymentController
    participant Stripe
    participant Webhook as Stripe Webhook
    participant DB

    UI->>API: POST /payments/intent {rent_charge_id, amount}
    API->>Stripe: create PaymentIntent(amount, currency)
    Stripe-->>API: client_secret, intent id
    API-->>UI: client_secret
    UI->>Stripe: confirm card/ACH payment
    Stripe-->>Webhook: payment_intent.succeeded
    Webhook->>Webhook: verify signature
    Webhook->>DB: intent already recorded?
    alt not recorded
        DB->>DB: create Payment(succeeded) + allocate to charge
    else replay
        Webhook->>Webhook: ignore (idempotent)
    end
```

**Required implementation details:**
- `POST /payments/intent` validates amount against `charge.balanceDue()`.
- Store `stripe_payment_intent_id` at intent creation (status `pending`) or at
  webhook time; either way the webhook checks for an existing row first.
- Webhook route (e.g. `POST /webhooks/stripe`) must be excluded from
  `auth:sanctum` and use raw body + `STRIPE_WEBHOOK_SECRET` signature verification.
- Handle `payment_intent.succeeded`, `payment_intent.payment_failed`, and
  `charge.refunded` events.
- `stripe-php` is already a dependency; `STRIPE_KEY/SECRET/WEBHOOK_SECRET` are in
  `.env.example`.

## 7. Manual payment flow (to implement)

`POST /payments` (staff only, `payments.create`):
Body: `{ lease_id, rent_charge_id?, amount, method: cash|check|other|card,
note?, reference? }`.

- Creates a `Payment` with `status = succeeded` immediately (offline money is
  considered settled at recording time).
- If `rent_charge_id` provided → allocate per §5.2 in a transaction.
- Store note/check number in `meta`.
- Return the payment and updated charge balance.

**Role permissions:** `payments.create` for staff (`org_admin`, `property_manager`);
`payments.create_own` planned for renter-initiated payments (payer design settled by
accepted DQ-05: `paid_by_tenant_id` alongside `paid_by_user_id`).

## 8. Refunds and overpayments

- Refund: create a new `Payment` with `method` of the original, `amount` = refunded
  amount, `status = refunded`, linked to the same charge, with a negative effect on
  `amount_paid`. **DQ-10 ACCEPTED / RESOLVED:** refunds are new rows with
  `status=refunded` and a negative allocation against `amount_paid`; original payment
  amount is never mutated (implemented in F-13/F-31).
- Overpayment. **DQ-11 ACCEPTED / RESOLVED:** overpayments become a lease-level credit
  balance, applied to oldest open charges first, then the next due charge; displayed
  separately (partial in F-13: overpayments tracked; dedicated credit-balance projection deferred).
- `payments.status = refunded` is used by refund actions (F-13/F-31).

## 9. Reporting / queries

- `GET /payments` — list with filters `lease_id`, `rent_charge_id`, `status`,
  `method`, date range; org-scoped.
- Implemented: "payments received vs outstanding" and per-charge payment history
  (F-17/F-18); only the per-tenant statement remains deferred.

## 10. Tests required (for implementation phase)

- Recording a 400 payment on a 1000 charge → `partial`, balance 600.
- Two payments whose sum equals the charge → `paid`, balance 0.
- Manual payment with `method = cash` persists `meta` note.
- Webhook replay with same `stripe_payment_intent_id` → exactly one payment row and
  one `amount_paid` increment.
- Webhook with invalid signature → 400, no DB writes.
- Allocation to a charge from another org/lease → rejected.
- Failed payment does not change charge balance.
- Refund reduces the balance per the chosen rule (once decided).
