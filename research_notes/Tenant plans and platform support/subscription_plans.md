# Subscription Plans & Billing for Multi-Tenant SaaS Tenants (Paying Organizations)

## 1. How platforms model plans/tiers, trials, add-ons, seats, per-unit pricing, usage billing, and monthly vs annual

### Takeaway
Established practice is to separate the *plan* (a stable product/tier identity) from *prices* (currency + billing-interval + pricing-model variants), represent seat/door counts as a **quantity** on a priced item, and handle metered consumption through separate meters/usage records. Vendor pricing pages show a strong property-management convention of **per-unit/per-door pricing with minimums and volume breaks**, layered on 3 named tiers plus à-la-carte add-ons. (Method note: WebSearch returned no results in this environment; findings come from direct fetches of official documentation and vendor pricing pages, dated 2026 where the pages show it.)

### Cited Findings
- Stripe's four recurring pricing models are **flat rate** (customer picks a service tier such as Basic/Starter/Enterprise and pays a flat rate), **per-seat** (each pricing unit represents one user/license), **tiered** (unit cost changes with quantity/usage), and **usage-based** (fixed fee + overage, pay-as-you-go, or credit burndown) — [Stripe pricing models](https://docs.stripe.com/products-prices/pricing-models).
- Stripe's design guide gives concrete tiered examples: **volume pricing** charges one rate for the whole quantity at the tier reached (25 seats × $10 = $250); **graduated pricing** charges each tranche at its own rate (25 seats = 10×$15 + 10×$12 + 5×$10 = $320) — [Stripe design a subscriptions integration](https://docs.stripe.com/billing/subscriptions/design-an-integration).
- Flat-rate plans are conventionally offered at two intervals: e.g. Standard $20/month or $200/year, Pro $50/month or $500/year — [Stripe design a subscriptions integration](https://docs.stripe.com/billing/subscriptions/design-an-integration).
- Monthly and yearly prices for the same tier are grouped under a single Stripe Product; Cashier's example groups `price_basic_monthly` and `price_basic_yearly` under product `pro_basic`, with a separate `pro_expert` product — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).
- Chargebee models a **Plan** separately from multiple **price points**: one plan can have price points per currency × billing frequency (monthly USD, yearly USD, monthly INR, etc.); you cannot assign two price points to the same billing frequency within one plan — [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).
- Chargebee price points can include a **trial period**, **free quantity** (e.g. price $2/GB, 10 GB free, 100 GB subscribed → charge 90 × $2 = $180), a **fixed number of billing cycles or forever**, tax profiles, and accounting metadata (SKU, accounting code, category) — [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).
- Chargebee supports **Flat Fee, Per Unit, Tiered, Volume, Stairstep, and Package** pricing models; add-ons and charges are separate catalog objects that can be attached to a subscription alongside the single plan — [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).
- Cashier supports add-ons as multiple products/prices on one subscription (base $10/month + live-chat add-on $15/month), with `addPrice`, `addPriceAndInvoice`, `removePrice`, and per-price quantities — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Quantity/seat billing in Cashier: `quantity(5)` at creation and `incrementQuantity` / `decrementQuantity` / `updateQuantity` later; with multiple prices, quantity is supplied per price ID — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Stripe warns that when you swap a price, **quantity resets to 1** unless explicitly included in the update — [Stripe change price](https://docs.stripe.com/billing/subscriptions/change-price).
- Usage-based billing in Stripe uses **Billing Meters**; Cashier requires creating a product with a usage-based model and a meter, then `meteredPrice(...)` on the subscription and `reportMeterEvent('emails-sent', quantity: 15)` to report consumption — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Stripe describes three usage-billing models with numbers: fixed fee + overage ($100 for 100 tokens, $2/token beyond → 105 tokens = $110), pay-as-you-go ($2/token → 105 tokens = $210), and credit burndown (prepay $100, $2/token, then top up when exhausted) — [Stripe design a subscriptions integration](https://docs.stripe.com/billing/subscriptions/design-an-integration).
- Trials: Stripe subscription status is `trialing` during the trial and converts to `active` when the first payment succeeds; `customer.subscription.trial_will_end` fires **3 days before** trial end (immediately for shorter trials) — [Stripe subscription lifecycle](https://docs.stripe.com/billing/subscriptions/overview); [Stripe webhooks](https://docs.stripe.com/billing/subscriptions/webhooks).
- Cashier supports trials with payment method up front (`trialDays(5)`), without payment method up front, and extending trials — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).
- Billing model options are pay up front, free trial (collect payment details but don't charge), and freemium (provision access, collect payment before trial ends) — [Stripe design a subscriptions integration](https://docs.stripe.com/billing/subscriptions/design-an-integration).

**Property-management vendor examples (per-unit/per-door pricing):**
- AppFolio Property Manager: **Core $1.49/unit/month** (50-unit minimum, minimum spend), **Plus $3.20/unit/month**, **Max $5.00/unit/month** (minimum spend and units apply); feature stacking is explicit ("Everything in Core, and…", "Everything in Plus, and…"), with read-only API in Plus and read/write API + dedicated CSM in Max — [AppFolio pricing](https://www.appfolio.com/pricing/).
- DoorLoop: **One $2.50/unit/month**, **Connect $4.00**, **Multiply $5.00**, "as low as $1.50 per unit above 100"; minimum spend/units apply; yearly is cheaper per unit/month ("Save up to 25% on Yearly"), monthly available on all plans; unlimited users, storage, and API access are included in the base tier — [DoorLoop pricing](https://www.doorloop.com/pricing).
- Buildium uses tiered starting prices **Essential $65/month, Growth $202/month, Premium $420/month**, with the signup form asking "Number of Units"; >5,000 units or community associations require a phone quote — [Buildium pricing](https://www.buildium.com/pricing/).
- Rent Manager exposes three **bundles** (Basic, Plus, Premium), with Basic explicitly scoped to portfolios "up to 100 units"; add-on services (Open API, call center, websites, VoIP, integrations) are available with every bundle — [Rent Manager pricing](https://www.rentmanager.com/pricing/).

### Inferences
- Established pattern for a property-management SaaS: one `plan` (tier identity + entitlements) × one `price` per billing interval × `quantity` = number of doors/units, optionally plus metered add-ons (screenshots, messages, EFT transactions). This is directly transferable: Stripe's per-seat model is structurally identical to per-unit, only the unit label changes. (Inference from Stripe/Cashier/Chargebee docs + AppFolio/DoorLoop prices.)
- Volume breaks ("as low as $1.50 per unit above 100") can be implemented with Stripe/Chargebee tiered or graduated pricing rather than bespoke discount logic. (Inference from Stripe tiered examples and DoorLoop pricing.)
- Minimum spend and unit minimums are commercial terms not natively expressed by Stripe's price object in the docs reviewed; they likely need application-level enforcement or negotiated quantities. (Inference — marked as such because no vendor doc showed the implementation.)
- Annual-vs-monthly discounting is a *price-point* concern, not a plan concern — keep a single plan and attach monthly/yearly prices. (Inference from Cashier grouping and Chargebee price points.)

### Gaps
- No reliable source found for **Yardi** or **Propertyware** current public pricing tiers (their pricing is quote-only / not published on pages fetched).
- No vendor documentation found explaining how internal **plan metadata is exposed to their own support/platform staff** (admin tooling schemas); only customer-facing feature matrices and support-tier differences were visible.
- Exact database implementation of per-unit minimum spend and graduated volume discounts in these vendors is not public.
- Recurly's detailed plan/subscription guidance could not be retrieved (documentation hub found, but deep pages 404'd from this environment) — only its product structure and dunning product are confirmed from its docs hub.

## 2. Entitlements/feature gates in code and request-time enforcement (middleware, policies, quotas)

### Takeaway
Two established approaches coexist: (a) vendor-managed entitlements — map features to Stripe/Chargebee products and grant/revoke access from entitlement webhooks; (b) application-local feature/permission tables — Cashier's `subscribed*` checks behind middleware plus Spatie Permission's role/permission system. Stripe explicitly recommends **persisting entitlements internally** for fast resolution.

### Cited Findings
- Stripe Entitlements: create a **Feature** with a unique `lookup_key` (examples given: API access, AI assistant, premium support, advanced reporting, extended data retention), attach features to Products, and Stripe creates an **Active Entitlement** per customer/feature; fire `entitlements.active_entitlement_summary.updated` on upgrade, downgrade, cancel, or payment-failure cancellation — [Stripe Entitlements API](https://docs.stripe.com/billing/entitlements.md?dashboard-or-api=api).
- Entitlement webhook payload contains `entitlements.data[].lookup_key`; summary is capped at **10 entitlements** — beyond that use the paginated `entitlements.url` / List Active Entitlements API — [Stripe Entitlements API](https://docs.stripe.com/billing/entitlements.md?dashboard-or-api=api).
- Stripe's explicit recommendation: "We recommend you persist these entitlements internally for faster resolution"; the List Active Entitlements API is suggested for authorization checks and reconciliation after webhook delivery failure — [Stripe Entitlements API](https://docs.stripe.com/billing/entitlements.md?dashboard-or-api=api).
- Feature changes to a product create active entitlements for **existing subscriptions at the start of the next billing period** — [Stripe Entitlements API](https://docs.stripe.com/billing/entitlements.md?dashboard-or-api=api).
- Cashier provides `subscribed()`, `subscribedToProduct('pro_basic')`, and `subscribedToPrice('price_basic_monthly')` checks; the docs show a `Subscribed` middleware that redirects unsubscribed users to `/billing` and applying it per route — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).
- Cashier keeps local tables in sync via webhooks: "when a user cancels their subscription via Stripe's Customer Billing Portal, Cashier will receive the corresponding webhook and mark the subscription as 'canceled' in your application's database" — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).
- Stripe's own recommendation for access provisioning is to store an access-expiration timestamp on the customer, check it at login, extend it on `invoice.paid` (after confirming subscription `active`), and revoke on `canceled`/`unpaid` — [Stripe webhooks guide](https://docs.stripe.com/billing/subscriptions/webhooks).
- Spatie Permission stores roles/permissions in the database; all permissions register on Laravel's Gate so `$user->can('edit articles')` and `@can(...)` work; it includes teams permissions, middleware, policies, Blade directives, and super-admin support — [Spatie laravel-permission v6 intro](https://spatie.be/docs/laravel-permission/v6/introduction).
- Chargebee has a dedicated entitlements subsystem: Features, Product Entitlements, Subscription/Customer Entitlements, and **Grandfathering Entitlements**, meaning entitlements are modeled explicitly rather than inferred from plan name — [Chargebee docs navigation](https://www.chargebee.com/docs/billing/2.0/entitlements/grandfathering-entitlements).
- Buildium publishes a **feature matrix** by tier (e.g. Customized User Roles and Permissions only on Premium, Open API only on Premium, priority support included in Premium) — this is the customer-facing representation of entitlements — [Buildium pricing](https://www.buildium.com/pricing/).

### Inferences
- For Laravel + Spatie: a clean separation is to treat **Stripe/Cashier as billing truth** and **Spatie roles/permissions as in-tenant authorization**, with a plan→entitlement mapping materialized locally (e.g. a features/entitlements table) so gates can be checked without an API call. This follows Stripe's "persist internally" recommendation and Cashier's webhook sync model. (Inference.)
- Use middleware for coarse "active subscription?" gating (as Cashier documents) and policies/Gate for resource-level checks; Spatie's Gate integration makes both patterns compatible. (Inference from the two docs.)
- `active` does not guarantee all invoices are paid when Stripe status resolution uses "most recent invoice", so request-time checks should key off subscription status/entitlements rather than a single paid-invoice flag — [Stripe subscription overview](https://docs.stripe.com/billing/subscriptions/overview). (Fact + inference.)

### Gaps
- No authoritative source found for a canonical **quota/limit** implementation pattern (e.g. "max 50 units" enforced at request time) beyond Stripe's metered/included-usage features and Chargebee's included-usage grandfathering. Treat quota enforcement design as opinion/inference.
- No source found on how the property-management vendors implement feature gates internally (flags vs entitlements tables).

## 3. What Stripe Billing, Laravel Cashier/Spark, Chargebee, Recurly and similar tools recommend (plans, subscriptions, invoices, webhooks, proration, trials, upgrade/downgrade)

### Takeaway
All major billing systems converge on: define catalog objects once; let the billing provider own invoice generation, retries and status transitions; drive provisioning/deprovisioning from webhooks; and treat upgrades/downgrades as an in-place subscription-item price change with proration (optionally previewed or deferred).

### Cited Findings
- Stripe Billing automates recurring payments, custom pricing plans, billing periods (trials/renewals), invoicing, quotes, and Smart Retries; products/prices are the building blocks — [Stripe Billing](https://docs.stripe.com/billing).
- Subscriptions move through statuses `incomplete`, `trialing`, `active`, `past_due`, `unpaid`, `canceled`, `paused`, `incomplete_expired`; Stripe handles payment retry logic, dunning, and status transitions — [Stripe subscription lifecycle](https://docs.stripe.com/billing/subscriptions/overview).
- Stripe requires webhooks for most subscription activity; recommended events include `customer.subscription.created/updated/deleted/paused/resumed/trial_will_end`, `invoice.created/finalized/finalization_failed/paid/payment_failed/payment_action_required/upcoming/updated`, plus dispute/refund/fraud events and `customer.updated` — [Stripe subscription webhooks](https://docs.stripe.com/billing/subscriptions/webhooks).
- Upgrades/downgrades: Stripe says change the **subscription item's price**, and you must pass the item ID or Stripe *adds* a second price instead of replacing; quantity resets to 1 unless specified — [Stripe change price](https://docs.stripe.com/billing/subscriptions/change-price).
- Proration: changing prices usually prorates; preview proration first, use `proration_behavior=always_invoice` to invoice immediately (combine with pending updates so the change applies only if payment succeeds), use subscription schedules for end-of-period changes, and credit prorations apply on downgrade/cancellation — [Stripe change price](https://docs.stripe.com/billing/subscriptions/change-price).
- Cashier's equivalents: `swap`, `swapAndInvoice`, `skipTrial`, `noProrate`, `addPrice`, `removePrice`, `findItemOrFail(...)->swap(...)`; Stripe prorates by default and `noProrate()` opts out — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Cashier handles coupons, subscription swapping, subscription quantities, cancellation grace periods, and invoice PDFs; supports Stripe Tax via `Cashier::calculateTaxes()` — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).
- Cashier's webhook controller dispatches a `WebhookReceived` event for custom handlers and includes signature-verifying middleware enabled by `STRIPE_WEBHOOK_SECRET` — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Laravel Spark is a paid billing-management panel built on Cashier (Stripe or Paddle as merchant of record) for monthly/yearly plans, payment method changes, plan changes, and invoice downloads; custom payment providers are not supported — [Laravel Spark docs](https://spark.laravel.com/docs).
- Chargebee catalog = Product Families, Plans, Addons, Charges, Coupons/Coupon Sets; one subscription has one plan but multiple addons/charges; plans are archived (not deleted) when subscriptions exist, and existing subscriptions keep renewing at the old price — [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).
- Recurly's documentation is organized into Subscriptions (plans, billing, payments, analytics), Recover (standalone dunning/retry engine for past-due invoices), Engage, Commerce, and RevRec products — [Recurly documentation hub](https://recurly.com/docs/).
- Stripe Checkout limitations in Cashier: `anchorBillingCycleOn`, proration behavior, and payment behavior settings have no effect during Checkout sessions — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).

### Inferences
- For a Laravel 13 app, Cashier is the lowest-friction path (local subscription/item tables, webhook sync, billing portal), with Stripe Billing Meters for usage and Stripe Entitlements *optional* if you prefer provider-owned feature mapping; Chargebee/Recurly add richer catalog/dunning but increase integration surface. (Opinion/inference grounded in the cited feature sets.)
- Use Stripe Customer Billing Portal for self-service plan changes/invoices since Cashier syncs the resulting webhooks automatically; build custom flows only for per-unit quantity changes that need app validation. (Inference.)

### Gaps
- Recurly API-level recommendations for proration, plan change, and webhook semantics were not retrievable; only its docs hub was accessible.
- No direct comparison of Cashier vs Chargebee pricing/operational cost was researched.

## 4. Common database shapes (plans, subscriptions, subscription_items, entitlements, usage records, invoices)

### Takeaway
The dominant shape is a small local mirror of provider objects: a billable-model column set, a `subscriptions` table, a `subscription_items` table for multiple prices, and provider-side entitlements/invoices/usage records that are referenced (and optionally cached locally) rather than fully duplicated.

### Cited Findings
- Cashier migrations add several columns to the billable table (users by default) and create **`subscriptions`** plus **`subscription_items`** (the latter "for subscriptions with multiple prices") — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).
- `subscriptions.type` is an internal type string (`default`, `primary`, `swimming`) that must not contain spaces and should never change after creation; `subscription_items` holds `stripe_price` and `quantity` per price — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- With multiple prices, `stripe_price` and `quantity` on the parent `Subscription` are `null`; item attributes are accessed via the `items` relationship / `findItemOrFail` — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Stripe stores Stripe IDs case-sensitively; Cashier docs recommend MySQL `utf8_bin` collation for `stripe_id` columns — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).
- Stripe's Subscription object contains `items.data[]` with `id` (subscription item ID) and `price.id`; a price change must reference the item ID — [Stripe change price](https://docs.stripe.com/billing/subscriptions/change-price).
- Stripe invoices progress draft → finalized/open → paid/void/uncollectible; invoices are generated automatically by subscriptions; webhook payloads expose `parent.subscription_details.subscription` (API 2025-03-31.basil+) to link an invoice to its subscription — [Stripe subscription webhooks](https://docs.stripe.com/billing/subscriptions/webhooks); [Stripe subscription overview](https://docs.stripe.com/billing/subscriptions/overview).
- Cashier exposes invoices locally via `invoices()`, upcoming invoices, preview invoice, and PDF generation; one-off "tab" invoices support up to 250 items — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Entitlements shape (Stripe): `Feature { id, name, lookup_key }`, `ProductFeature { entitlement_feature }`, `ActiveEntitlement { feature, lookup_key }`, and `active_entitlement_summary` — [Stripe Entitlements API](https://docs.stripe.com/billing/entitlements.md?dashboard-or-api=api).
- Usage shape (Cashier/Stripe): a Billing Meter with an event name; `reportMeterEvent('emails-sent', quantity: 15)` emits events that Stripe aggregates; `meterEventSummaries($meterId)` returns `aggregated_value` — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- Chargebee exposes an explicit **Object Relationship Model** and item-based catalog of plans/addons/charges with price points, with custom fields available for plans/addons/price points — [Chargebee docs navigation](https://www.chargebee.com/docs/billing/2.0/entitlements/grandfathering-entitlements); [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).
- Billable metadata can be attached at checkout/subscription creation: Cashier's `metadata` array (e.g. `order_id`) flows to Stripe and back via webhooks — [Laravel 13.x Cashier docs](https://laravel.com/docs/13.x/billing).

### Inferences
- A transferable Laravel schema: `plans` (tier identity, feature/archived flags), `plan_prices` (stripe_price_id, interval, currency, unit amount), `subscriptions` (tenant/organization id, type, status, stripe ids, trial/cancel timestamps), `subscription_items` (price id, quantity = doors/seats), `entitlements` (lookup_key → plan mapping, materialized), `usage_events`/meter summaries, `invoices` (stripe id, status, period). This mirrors Cashier + Stripe Entitlements exactly. (Inference — not a quote from a source.)
- Bill at the **tenant/organization**, not the individual user: Cashier supports changing the billable model via `Cashier::useCustomerModel(...)`, and the objective is tenant organizations; Stripe/Chargebee treat the customer as the subscription owner. (Inference from Cashier custom billable model docs + Chargebee plans doc.)
- Avoid making price IDs literal plan identities; Stripe and Chargebee both separate product/plan from price, so a `plan_prices` mapping avoids breakage when a new yearly price is added. (Inference.)

### Gaps
- No public vendor schema for property-management plan metadata/support tooling was found (AppFolio/Buildium/etc. expose only pricing pages, not internal DB design).
- No source confirmed an off-the-shelf Laravel package for quota/limit tracking tied to Cashier.

## 5. Property-management SaaS pricing/tiering by units and plan metadata exposed to staff

### Takeaway
The clear market pattern is **per-unit/per-month pricing with 3 cumulative tiers, minimums, and add-on/usage fees**; feature and support differences are published as a matrix. Public pages do *not* describe the internal plan metadata or staff-facing tooling.

### Cited Findings
- AppFolio: Core/Plus/Max at $1.49/$3.20/$5.00 per unit/month, minimums stated, cumulative feature sets, API read-only → read/write, dedicated CSM at Max — [AppFolio pricing](https://www.appfolio.com/pricing/).
- DoorLoop: One/Connect/Multiply at $2.50/$4.00/$5.00 per unit/month; volume break to $1.50 above 100 units; monthly and annual available, annual cheaper; "Existing customers can keep their current plans and pricing" (grandfathering promise); per-feature usage allowances shown for messages (5/10/20) and per-screening fees ($35) — [DoorLoop pricing](https://www.doorloop.com/pricing).
- Buildium: Essential/Growth/Premium starting at $65/$202/$420 per month; trial asks for "Number of Units"; tier-specific transaction fees (incoming EFT $2.35 / $1.35 / first 12 months free), eSignature $5 / $1 / unlimited per document, bank-account allowances 1 / 10 / 100, support ticket-only vs live phone vs priority, mandatory onboarding for Growth/Premium — [Buildium pricing](https://www.buildium.com/pricing/).
- Rent Manager: Basic/Plus/Premium bundles, Basic limited to ≤100 units, add-ons (Open API, call center, websites, phones, integrations) available on every bundle; no public prices — [Rent Manager pricing](https://www.rentmanager.com/pricing/).
- Chargebee's plan metadata that is staff-visible in the product catalog includes internal name, plan ID, description, metered flag, customer-facing display flags (portal/checkout), redirect URL, price-point IDs, trial configuration, tax profile, and accounting fields (SKU, accounting code, accounting category), plus arbitrary custom fields — [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).
- Chargebee supports archiving a plan/price point to stop new sales without affecting existing subscriptions — a staff-facing lifecycle operation — [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).

### Inferences
- Feature matrices, unit minimums, per-transaction fees, and support tiers should be first-class plan metadata in a platform-support/admin view, not hard-coded copy. (Inference from Buildium/DoorLoop/AppFolio matrices and Chargebee catalog fields.)
- A support-facing "plan detail" view would need: plan ID/name, status (active/archived/grandfathered), price points/intervals, unit minimum & volume breaks, included usage/quotas, feature/entitlement list, add-on eligibility, support level, and linked Stripe price IDs. (Inference assembled from cited vendor/catalog data — no vendor doc confirms this exact screen.)

### Gaps
- **No public source found** describing how AppFolio, Buildium, DoorLoop, Rent Manager, Yardi or Propertyware expose plan metadata to their own support/platform staff. This must be labeled inference in the final report.
- Yardi and Propertyware pricing/tier structures were not verifiable from retrieved pages.
- Some vendor prices are "starting at" and exclude minimum spend, so exact effective pricing cannot be compared across vendors.

## 6. Pitfalls: grandfathered plans, failed payments/dunning, trial expiry, plan limits vs feature flags, idempotent webhooks

### Takeaway
These are well-documented failure modes with provider-supported mitigations: archive plans rather than delete/change in place; use provider dunning and revoke access only at defined statuses; handle trial end explicitly; separate boolean entitlements from numeric quotas; and make webhook handlers idempotent.

### Cited Findings
- **Grandfathering:** Chargebee offers "Grandfathering Entitlements" to add/remove features or change pricing for new customers only while existing subscribers keep original benefits; included usage of metered features is grandfathered by default; grandfathering interacts with transfer configurations and product bundling — [Chargebee Grandfathering Entitlements](https://www.chargebee.com/docs/billing/2.0/entitlements/grandfathering-entitlements).
- Chargebee's "Change Price" applies only to new subscriptions; existing subscriptions renew at the old price; plans with subscriptions must be **archived**, not deleted — [Chargebee Plans](https://www.chargebee.com/docs/billing/2.0/product-catalog/plans).
- DoorLoop publicly promises "Existing customers can keep their current plans and pricing" — [DoorLoop pricing](https://www.doorloop.com/pricing).
- **Failed payments/dunning:** failed renewal → `past_due`; Stripe retries per Smart Retries/custom rules; after final retry, Dashboard settings decide `past_due`, `unpaid`, or `canceled`; revoke access on `unpaid` or `canceled` — [Stripe subscription overview](https://docs.stripe.com/billing/subscriptions/overview); [Stripe webhooks](https://docs.stripe.com/billing/subscriptions/webhooks).
- Initial payment failure within 23 hours → `incomplete` then `incomplete_expired` (void invoice); Smart Retries do not retry the initial payment — your app must collect a new payment method — [Stripe subscription overview](https://docs.stripe.com/billing/subscriptions/overview).
- Subscription status resolution can use "most recent invoice" (default) or "all invoices": with all invoices, any applicable outstanding invoice keeps the subscription from becoming `active`; Stripe checks applicable invoices from the previous 37 months — [Stripe subscription overview](https://docs.stripe.com/billing/subscriptions/overview).
- Cashier throws `IncompletePayment` on failed subscription creation/swaps; the app can redirect to Cashier's `cashier.payment` confirmation page for re-entry/3DS; `hasIncompletePayment()` detects these states and `swap`/`updateQuantity` throw while incomplete — [Laravel Cashier docs](https://laravel.com/docs/12.x/billing).
- **Trial expiry:** `customer.subscription.trial_will_end` fires 3 days before end; verify a payment method exists. If a free trial ends with no payment method, `end_behavior.missing_payment_method` can set status `paused` (no invoices) until a payment method is attached and the subscription resumed — [Stripe webhooks](https://docs.stripe.com/billing/subscriptions/webhooks); [Stripe subscription overview](https://docs.stripe.com/billing/subscriptions/overview).
- Invoice finalization failure is a silent revenue leak: subscriptions remain active while no payment can be collected; handle `invoice.finalization_failed` and inspect `last_finalization_error` / `automatic_tax.status` — [Stripe subscription webhooks](https://docs.stripe.com/billing/subscriptions/webhooks).
- **Plan limits vs feature flags:** Stripe Entitlements model boolean features via `lookup_key`, while included usage/quotas are separate metered-feature concepts; Chargebee has distinct "Features/Entitlements" and "Usage Based Billing / included usage" subsystems, with grandfathering of included usage — [Stripe Entitlements API](https://docs.stripe.com/billing/entitlements.md?dashboard-or-api=api); [Chargebee Grandfathering Entitlements](https://www.chargebee.com/docs/billing/2.0/entitlements/grandfathering-entitlements).
- **Idempotent webhooks:** Stripe may deliver the same event more than once; log processed event IDs and skip duplicates (for two distinct Event objects with same payload, use `data.object` ID + `event.type`); verify signatures first, return 200 for already-processed events, process asynchronously via a queue, return 2xx quickly, and only subscribe to needed event types — [Stripe webhook best practices](https://docs.stripe.com/events/manage-webhook-endpoints).
- Stripe retries undelivered webhooks up to 3 days in live mode (three times over a few hours in sandbox); failed `invoice.created` responses can delay invoice finalization up to 72 hours — [Stripe webhooks guide](https://docs.stripe.com/billing/subscriptions/webhooks).
- Webhook security: verify signature with raw body + `Stripe-Signature` + endpoint secret, optionally allowlist Stripe IPs, rotate signing secrets periodically, and exempt the webhook route from CSRF protection — [Stripe webhook endpoints](https://docs.stripe.com/events/manage-webhook-endpoints).

### Inferences
- Grandfathering should be modeled as **subscription-level entitlement overrides** (snapshot at signup) rather than reading the current plan definition at request time; otherwise an entitlement change silently changes existing tenants' access. (Inference from Chargebee grandfathering docs.)
- Quotas (units, users, messages) and features (API access, advanced reporting) need different storage/queries: quotas are mutable counters with reset periods, features are boolean lookup keys — conflating them causes incorrect gating. (Inference from Stripe/Chargebee separation.)
- In a Laravel app, a `webhook_events(event_id)` dedup table + queued handlers + signature middleware + CSRF exception covers Stripe's documented idempotency and delivery requirements; Cashier's built-in signature middleware handles only the signature part. (Inference from Stripe best practices + Cashier docs.)

### Gaps
- No source quantified how often duplicate Stripe events occur or which events are most commonly duplicated.
- No source found on legal/contractual handling of grandfathered price increases beyond the general "consult legal counsel" note in Stripe's Entitlements docs.
- Trial-to-paid conversion benchmarks for property-management SaaS were not researched (out of scope of billing mechanics).
