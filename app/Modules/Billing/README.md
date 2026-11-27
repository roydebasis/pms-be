# Billing module

**Feature IDs:** F-12…F-16, F-27, F-30.

**Owns:** rent charges, invoices/PDFs, payment allocation, refunds, overpayment
credits, Stripe intents/webhooks, rent increment proposals, payment methods and
proof, money/currency rules.

**Does not own:** lease membership, renter identities, expenses.

**Allowed imports:** `App\Shared`, this module only. Lease/tenancy data is
read through a contract or an event payload.

**Notes:** money is a decimal string with 2 digits, default currency `BDT`
(AD-12); money-state transitions must be atomic and idempotent.
