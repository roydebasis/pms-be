# Renter-facing billing, balances and statements — research notes

Scope note: findings below are split between **verified vendor behaviour** (documented in vendor help/docs) and **general accounting/Stripe practice**. Where a source is a vendor blog/dictionary or a search snippet rather than a product doc, that is stated. All URLs were live at research time (Nov 2026). No application code was written.

## Q1 — What is the canonical "balance due" in a rental ledger, and how are charge types distinguished?

### Takeaway
Vendors converge on a single **tenant/lease ledger with a running balance** (charges + adjustments − payments; deposits tracked separately), but the renter-facing UI deliberately exposes **more than one "balance"**: a narrow *Balance Due* (past + current bills) versus a *Full Balance* (past + current + unposted/future recurring bills). There is no single universal formula in the docs.

### Cited Findings
- **Buildium (vendor dictionary, published 2026-08-02):** a tenant ledger is "a running financial record that tracks every charge, payment, and balance for each tenant throughout their lease" and "the single source of truth that tracks every charge, payment, and balance." [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- Buildium's four transaction types: **Charges** (monthly rent, late fees, pet fees, utility pass-throughs, parking); **Payments** (date received, exact amount, method, confirmation/reference numbers); **Adjustments** (credits for tenant-handled repairs, move-in concessions, billing corrections); and a **running balance** updated after each transaction showing "the real-time amount owed or any overpayment." Five core elements when deposits are included: charges, payments, adjustments, **deposits** (security/pet deposits plus final disposition and deductions), balance. [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- Buildium's example line types: Charge "Monthly rent $1,200"; Payment "ACH payment $1,200"; Adjustment "Repair credit $50"; Deposit "Security deposit $1,200 — tracked separately for move-out"; Balance "$0.00 — shows tenant is current." [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- **AppFolio FolioSpace (resident help):** on login the Home tab shows "your current balance owed and details of current and future charges broken down by month." At checkout, where payments must be made in full, the resident chooses between **"Balance Due, which includes past and current bills"** and **"Full Balance, which includes past, current, and any upcoming bills, including unposted, recurring bills."** [Source](https://www.appfolio.com/help/online-portal)
- **DoorLoop:** the lease account statement (aka tenant ledger/lease ledger) "summarizes all charges and payments posted to a tenant's lease." A security deposit "will only appear once both the deposit charge has been posted *and* a payment or credit has been applied to it"; if it shows an open balance with no payment, the payment has not been recorded. [Source](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- **Buildium tenant statement report** (help article): "shows all charges, credits, and payments made for a tenant over a period of time. It also displays security deposits held, in addition to security deposit refunds." [Source](https://help.buildium.com/hc/s/article/Tenant-statement) — *finding taken from the indexed search snippet; the article body returned a loading/CSS error on direct fetch, so treat as lower-confidence vendor documentation.*
- **Stripe (contrast/general practice):** separates **invoice balance** (credit/debit adjustments applied to future invoices), **billing credits** (prepaid/promotional usage credit via credit grants), **cash balance** (bank-transfer funds), and invoice-level `amount_due` / `amount_remaining`. These are explicitly different ledgers, not one number. [Source](https://docs.stripe.com/billing/customer/balance)

### Inferences
- A feature spec should define at least three distinct numbers: (1) posted running ledger balance, (2) "due now" (past-due + current), (3) "full/open + future/unposted" balance. Conflating them reproduces the ambiguity the vendors solved by showing two options.
- Late fees, utilities, parking, pet fees etc. are ordinary **charge line types**, not separate balance buckets. Security deposits are the main item tracked outside the spendable balance and surfaced only at move-in/move-out disposition.
- "Credits/prepayments" should be represented as their own transaction/adjustment type with a visible reference, because both Buildium and Stripe treat adjustments as first-class ledger entries rather than edits to a stored balance.

### Gaps
- No vendor doc found states an authoritative formula settling whether unposted recurring charges count as "due"; AppFolio's two-choice UI suggests the definition is configurable or intentionally ambiguous.
- Could not verify from primary docs whether every vendor excludes deposit liability from "balance due"; DoorLoop implies a deposit charge can appear with an open balance until a payment is recorded.
- No published data model/field list for the exact breakdown buckets (current rent vs past-due rent vs late fees vs utilities) was found; labels are inferred from the charge categories vendors list.

## Q2 — How do itemized statements/ledgers work, and what does a renter see for a partially paid charge?

### Takeaway
The standard artifact is a **full transaction-history statement/ledger** (all charges and payments since lease start, with a running balance), generated as a PDF/export and available in the portal; vendors also auto-email it. Partial payment is shown as a reduced outstanding balance / remaining amount with its own transaction lines, not by rewriting the original charge.

### Cited Findings
- **DoorLoop:** an account statement "shows all transactions that have occurred on a lease since the beginning. That includes all payments and charges." It is exported via Leases → Transactions → Actions → **Export statement**; bulk/Excel-compatible version via Reports → Lease Account Statements Report. The "From" field is generated from default Company Information or the property's tenant-portal contact (address, email, company name). [Source](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- DoorLoop: the Lease Account Statement (Lease Ledger) **is available to the tenant under the Payments tab**, "list[s] all their charges and payments on their account," and the tenant "can also download a copy of their account statement from the Payments tab." [Source](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- **AppFolio:** "View Payment History → click **View full account ledger** to see a detailed account of all charges and payments posted to your account"; residents are told to contact the property manager with questions about displayed transactions. A printed receipt is provided by the manager; alternatively the resident gets an email confirmation and "can also see a record of your payments on the **Account Ledger** found in the Payments tab." [Source](https://www.appfolio.com/help/online-portal)
- **Buildium:** Resident Center "allows tenants to view their payment history, check their current balance, and pay rent or additional fees online"; late fees "post as separate line-item charges on the date they are assessed based on rules you configure"; partial payments "reduce the outstanding balance and get allocated according to your settings, typically applying first to fees, then to the oldest charges." [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- **DoorLoop auto-delivery:** settings under Settings → Rent & Payment Notifications can **attach an invoice** and/or **attach an account statement** to the rent-charge email (one invoice "for each charge posted between the last rent charge and the current one"); a **payment receipt** email is sent whenever a tenant makes an online payment; settings can be customized per property/lease. [Source](https://support.doorloop.com/en/articles/8843341-automatically-send-receipts-account-statements-and-invoices-to-tenants)
- DoorLoop's tenant-facing document set is explicitly Invoices, Account Statements and Receipts. [Source](https://support.doorloop.com/en/collections/14206806-tenant-invoices-and-statements)
- **Stripe (partial payment customer view):** after a customer partially pays, "they see the remaining amount on the invoice and a `partially paid` status in their customer portal"; the Dashboard can add an **Amount remaining** column. Each attempt is stored in the invoice's `payments` list; `amount_paid` and `amount_remaining` update on success; `status` becomes `paid` only when fully paid. [Source](https://docs.stripe.com/invoicing/partial-payments)
- **Stripe hosted invoice page:** the customer can "view the details, amounts, and status of the invoice," pay, and "download PDF copies of the invoice and receipt." [Source](https://docs.stripe.com/invoicing/hosted-invoice-page)

### Inferences
- A renter-facing statement should be an append-only list of dated transactions with a running balance, a document reference/receipt number, and a downloadable PDF/CSV — not just a single current-balance number.
- For a partially paid charge, the pattern to copy is: keep the original charge line intact, add payment/allocation lines, and display **amount remaining + "partially paid" status**. Rental vendors add an allocation rule (fees first, then oldest charges) that Stripe does not need to define.
- Receipt availability is a real product requirement in this market: vendors auto-email receipts and expose them in the ledger, and some jurisdictions legally require them (see Q6).

### Gaps
- The exact column layout of the vendor statements (running-balance column, transaction date, reference/invoice number, aging buckets) is only visible in DoorLoop's screenshots, which were not machine-readable through the fetch tool — not verified.
- No vendor doc found describes a renter-facing "disputed"/"under review" flag on an individual charge (see Q5).
- No verified detail on how a partially paid charge is *aged* (e.g. does the unpaid remainder keep the original due date for late-fee purposes) in vendor docs; Buildium says allocation is configurable but not how aging is recomputed.

## Q3 — Payment plans / installments / partial payments, and what happens to invoice status

### Takeaway
Rental systems generally treat a plan as a **recurring/autopay schedule or configurable allocation rule** rather than a reorganised invoice; Stripe treats partial payment as multiple `InvoicePayment`s where the invoice stays `open`/`partially paid` until fully settled. Neither vendor set documents a distinct "payment-plan invoice status."

### Cited Findings
- **AppFolio:** residents can set Autopay for "a fixed amount or your outstanding balance"; if paying outstanding balance, a **maximum limit** field is shown; pay-in-full autopay requires a max limit to prevent unexpected amounts. Transaction fees are **not** included in the autopay maximum. Scheduled payments can be skipped/edited/deleted; roommates' autopays cannot be edited by another resident. [Source](https://www.appfolio.com/help/online-portal)
- **Buildium:** "Partial payments also follow predetermined rules. You might allocate partial payments first to late fees, then to the oldest charges. Whatever you decide, automation helps make sure every partial payment is handled the same way." Grace period and flat-fee vs percentage late-fee rules are configured once. [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- **Stripe:** partial payments are supported by charging "any amount less than or equal to the total of the remaining balance on the invoice," creating a PaymentIntent, attaching it to the invoice, and letting Stripe create an `InvoicePayment`. "Invoices are considered paid only when they're fully paid" (`amount_remaining` = 0, `status=paid`). A partially paid invoice shows `partially paid` in the customer portal; `overdue` takes precedence if payments are past the due date. [Source](https://docs.stripe.com/invoicing/partial-payments)
- Stripe: an invoice with `open` or `paid` payments **cannot be voided or edited**; with `open` payments it cannot be marked uncollectible; a payment can be canceled only for non-default PaymentIntents. [Source](https://docs.stripe.com/invoicing/partial-payments)
- Stripe: partial payments are available for invoices sent to active subscriptions (`collection_method=send_invoice`) but **not** for automatically charged subscriptions (`charge_automatically`) outside private preview. [Source](https://docs.stripe.com/invoicing/partial-payments)
- Stripe: invoice statuses are `draft` → `open` → `paid`, with `void` and `uncollectible` as terminal-ish alternatives; `paid` is terminal; open invoices can show badges such as `Past due` or `Retrying` in the Dashboard. Finalized invoices cannot be substantively edited — corrections require a new invoice or credit note. [Source](https://docs.stripe.com/invoicing/overview)

### Inferences
- For installments, the borrowable model is: **multiple payment records against one immutable charge/invoice**, explicit remaining amount, and a status transition only at full settlement — plus a tenant-visible "partially paid / balance remaining" label.
- Rental-specific addition: a documented, deterministic **allocation order** (fees → oldest charges) must be exposed or at least reproducible, because renters dispute where their money went.
- Avoid presenting a plan as a new "Paid" status; both Stripe and the rental ledger pattern keep the obligation open until zero.

### Gaps
- No verified vendor documentation found on a dedicated **rent payment plan / installment plan** object in AppFolio, Buildium, DoorLoop, Rent Manager or Yardi, or on what invoice/charge status such a plan shows the renter. AppFolio's fixed-amount autopay is the closest documented analogue.
- No source found describing whether accepting partial rent waives collection/eviction rights beyond a general warning that it is state-specific; one compiled legal guide notes Florida's specific partial-rent receipt steps after a 3-day notice. [Source](https://legaltemplatevault.com/rent-receipt/)
- Stripe's card **installments** feature was referenced in the hosted-invoice doc but not researched in depth; whether it maps cleanly to rent installments is unverified.

## Q4 — Refunds, overpayments and deposit refunds in the renter-facing view

### Takeaway
Systems avoid mutating original charges: overpayments become a **credit balance**, corrections become **credit notes/adjustments**, and money back becomes a **refund**. Security deposits are shown as a separate held amount with a deduction/refund disposition at move-out; legal regimes often demand an itemized statement.

### Cited Findings
- **Stripe overpayment:** "When an overpayment happens, Stripe automatically credits the excess funds to the customer's credit balance" with balance transaction type `invoice_overpaid`; an `invoice.overpaid` webhook exists. A documented refund flow checks `amount_overpaid` and the customer's `invoice_credit_balance` before adjusting the balance and issuing a refund. [Source](https://docs.stripe.com/invoicing/partial-payments)
- **Stripe credit notes** reduce a finalized invoice without voiding/replacing it: on an **open** invoice they reduce amount due (to `paid` if zero); on a **paid** invoice the credit can be refunded to the original payment method, applied to the customer's credit balance, or handled outside Stripe. Use cases include correcting an overcharge, undelivered services, negotiated discount, or refunding a paid invoice. [Source](https://docs.stripe.com/invoicing/overview)
- **Stripe balance ledger:** invoice balance is "computed from a ledger — an immutable list of debit and credit transactions — [which] provides an audit trail"; negative values are credits, positive are debits. Reversal is done by **creating an opposite adjustment**, not editing the original. Billing credits, cash balance and refunds are separate mechanisms. [Source](https://docs.stripe.com/billing/customer/balance)
- **Stripe void vs credit note:** voiding keeps a paper trail, is treated as zero-value, retains the hosted page with a voided message, but is only allowed on `open`/`uncollectible` invoices; a paid invoice cannot be voided — use a credit note. Stripe explicitly warns to consult local regulations about amending/canceling invoices. [Source](https://docs.stripe.com/invoicing/overview)
- **Buildium:** the ledger captures the "final disposition of these deposits at move-out showing any deductions," and "the ledger then shows the security deposit disposition: the original amount, any deductions with explanations, and the final refund amount." [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- **Buildium tenant statement report** displays "security deposits held, in addition to security deposit refunds." [Source](https://help.buildium.com/hc/s/article/Tenant-statement) — *indexed snippet; article body not retrievable.*
- **DoorLoop:** a security deposit appears on the statement only when both the deposit **charge** and a **payment or credit** against it are posted. [Source](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- **California (consumer protection):** within **21 days** of move-out the landlord must return the deposit or send an **itemized statement** of deductions (with receipts/invoices for deductions over $125 under §1950.5(g)(2)); the statement must show work done, time spent and hourly rate if the landlord did repairs; bad faith can trigger up to 2× the deposit as statutory damages. [Source: CA AG "Know Your Rights"](https://oag.ca.gov/system/files/media/Know-Your-Rights-Security-Deposits-English.pdf); [Source: CA Courts self-help](https://selfhelp.courts.ca.gov/guide-security-deposits-california); [Source: Cal. Civ. Code §1950.5](https://california.public.law/codes/civil_code_section_1950.5)
- **UK:** deposit must be protected in an authorised scheme and prescribed information served; deductions must be itemised with supporting evidence, and tenants can dispute via the scheme's free adjudication. [Source: GOV.UK](https://www.gov.uk/tenancy-deposit-protection); [Source: TDS deductions template](https://custodial.tenancydepositscheme.com/tools-and-guides/user-guides/all-users/deposit-deductions-template/); [Source: mydeposits](https://www.mydeposits.co.uk/content-hub/rules-of-claiming-for-deposit-deductions/)

### Inferences
- A renter-facing view should separate three concepts that vendors keep distinct: (a) a **credit/prepayment** that offsets future charges, (b) a **correction/credit note** that reduces a specific posted charge, (c) a **refund** that returns money. Showing only one "refund" number loses auditability.
- Deposit UI needs its own section: amount held, itemised deductions with evidence, refund amount, and dated disposition — not merely a negative line in rent balance.
- Overpayment handling should be automatic (excess → credit balance) with a visible transaction, matching both Stripe and the ledger model.

### Gaps
- No vendor help doc found showing the actual renter-facing **overpayment** screen for AppFolio/Buildium/DoorLoop; behaviour is inferred from the running-balance/overpayment wording and Stripe's explicit credit-balance flow.
- No verified detail on how rental systems present a **failed/returned refund** to a renter.
- Deposit interest, statutory interest, and jurisdiction-specific release deadlines are not covered by the vendor docs reviewed.

## Q5 — Accuracy and auditability: immutable ledger vs mutable balance, who can adjust, disputes/corrections

### Takeaway
The credible pattern is **immutable transaction ledger + derived balance**, with adjustments posted as new entries carrying timestamps and actor attribution. Mutable single-number balances are explicitly criticised; no rental vendor doc found offers a tenant-visible dispute-status workflow.

### Cited Findings
- **Buildium:** "Every automated ledger entry creates an audit trail. Timestamps show exactly when each transaction posted, and user attribution reveals who made each entry or adjustment." Spreadsheets are criticised because "without an audit trail, you cannot answer questions about changes or prove what happened during disputes." [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- Buildium: adjustments are a first-class transaction type for "credits for repairs the tenant handled, move-in concessions, or billing corrections when errors occur"; export to CSV/PDF and retrieval via reports/API is supported, though the guide cautions to "verify the specific fields included before relying on exports for audits." [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- Buildium: a tenant ledger is used for "tenant disputes, collections, move-out," and late fees/partial payments follow configured rules so "every partial payment is handled the same way, removing guesswork." [Source](https://www.buildium.com/dictionary/tenant-ledger/)
- **Stripe:** customer invoice balance is "computed from a ledger — an immutable list of debit and credit transactions — [providing] an audit trail"; balance transactions can reference the related object (credit note, customer) or metadata; after creation only `description`/`metadata` can be updated — other properties cannot be edited and transactions cannot be deleted. [Source](https://docs.stripe.com/billing/customer/balance)
- Stripe: Dashboard balance adjustments require an adjustment type (credit/debit), currency, amount, and an **internal note "Visible to Dashboard users, but not to the customer"** — i.e. a deliberate private/public note split. [Source](https://docs.stripe.com/billing/customer/balance)
- Stripe: finalized invoices cannot be substantively edited; "to make more substantive changes, create a new invoice and void the old one" (or issue a credit note); voiding "maintains a paper trail, which allows you to look up the invoice by number." [Source](https://docs.stripe.com/invoicing/overview)
- Stripe: hosted invoice pages have unique, long random URLs, expire 30 days after due date (never longer than 120 days), and after expiry redirect to a recovery page or an expired-notice with business contact info. [Source](https://docs.stripe.com/invoicing/hosted-invoice-page)
- **AppFolio:** when a resident disputes a displayed transaction, the documented path is "please contact your property manager if you have any questions about the transactions displayed" — no in-portal dispute object is described. [Source](https://www.appfolio.com/help/online-portal)

### Inferences
- Spec language should require: append-only entries; derived (not stored) balance; immutable posted charges with correction via credit/adjustment entries; timestamp + actor + reference on every line; and an internal-note vs tenant-visible-note distinction.
- Dispute/correction surfacing can be borrowed from Stripe's credit-note + paper-trail model: a correction appears as its own dated entry referencing the original charge, rather than silently changing it.
- Roommate/shared-lease nuance matters: AppFolio prevents residents from editing each other's autopays, implying ledger visibility is per-lease but actions are per-person.

### Gaps
- No vendor doc found describing a **tenant-visible dispute flag, status, or resolution timeline** on a charge — significant for a feature spec.
- No verified info on who specifically may post adjustments in rental systems (role/permission matrix); only "user attribution" is documented.
- No source found on correction notification requirements (i.e. whether the renter must be notified when a charge is corrected).
- No retention period for audit records in rental vendor docs (general bookkeeping guidance exists but was not researched here).

## Q6 — Regulatory / consumer-protection expectations for rental statements

### Takeaway
US rules are state/local and centre on **receipts, deposit itemisation and deadlines**, not a general federal "monthly statement" mandate. Notice before late fees is mostly a lease/state-law matter. The UK adds deposit protection and evidence-backed itemisation with free adjudication.

### Cited Findings
- **Rent receipts (US):** a compiled, statute-linked survey (last verified Oct 2026) identifies **16 state/D.C. statewide receipt rules**; examples: NY RPL §235-e (date, amount, premises and period, signature and title of receiver; immediately in person / 15 days otherwise); Texas Prop. Code §92.011 (cash; greater of one month's rent or $500 per violation plus fees); Minnesota §504B.118 (as of 2026-08-01, cash receipt failure is an affirmative defense to nonpayment eviction); DC 14 DCMR §306 (receipt must state "any amounts still due which are attributable to late charges, court costs, or any other such charge in excess of rent"); Colorado C.R.S. §38-12-802 (electronic receipts allowed; account statement may serve); Oregon ORS 90.140 (an account statement may serve). [Source](https://legaltemplatevault.com/rent-receipt/) — *secondary compilation that links each underlying statute; treat statute links as primary.*
- Receipt content best practice from the same survey: date received, amount, **purpose (rent / deposit / late fee)**, rental period, property address, tenant/payer, payment method and reference, "paid in full or balance still due and its due date," and other charges still owed. [Source](https://legaltemplatevault.com/rent-receipt/)
- **Late fees:** Delaware 25 Del. C. §5501(d) caps a late charge at **5% of monthly rent** and bars imposing it within **5 days** of the due date; Minnesota (2026) bars filing eviction or charging late fees while a required free alternative to a broken digital payment platform is unavailable. [Source](https://legaltemplatevault.com/rent-receipt/)
- **Partial payments:** Florida §83.56(5)(a) allows, after a 3-day notice, a receipt stating "the date and amount received and the agreed-upon date and balance of rent due before filing an action for possession"; Maine requires a separate receipt per cash installment. [Source](https://legaltemplatevault.com/rent-receipt/)
- **Deposit itemisation (California):** 21-day deadline, itemised statement of deductions, receipts/invoices for deductions over $125, work/time/rate detail, up to 2× statutory damages for bad faith. [Source: CA AG](https://oag.ca.gov/system/files/media/Know-Your-Rights-Security-Deposits-English.pdf); [Source: CA Courts](https://selfhelp.courts.ca.gov/guide-security-deposits-california)
- **Deposit itemisation (UK/England):** tenancy deposits must be protected in an authorised scheme within 30 days with prescribed information; deductions must be explicit and evidenced; tenants can dispute via scheme adjudication; failure to protect can expose the landlord to 1–3× the deposit and affect possession orders. [Source: GOV.UK](https://www.gov.uk/tenancy-deposit-protection); [Source: TDS](https://custodial.tenancydepositscheme.com/tools-and-guides/user-guides/all-users/deposit-deductions-template/); [secondary for 30-day/1–3× figures: LetsafeUK](https://letsafeuk.co.uk/guides/deposit-deductions-landlord-guide-uk)
- Vendor practice aligns with these expectations: DoorLoop auto-emails **receipts on every online payment** and **statements/invoices on rent charge**; Buildium states automated ledgers produce receipts and audit trails. [Source: DoorLoop](https://support.doorloop.com/en/articles/8843341-automatically-send-receipts-account-statements-and-invoices-to-tenants); [Source: Buildium](https://www.buildium.com/dictionary/tenant-ledger/)

### Inferences
- A compliant renter-facing design should, at minimum: give a dated itemised statement with charges/credits/payments separated by purpose; give an on-demand and auto-emailed receipt with balance-due and due date; keep late fees on their own line; and produce an itemised, evidence-linked deposit disposition within the local statutory window.
- "Notice before late fees" is best operationalised as a configurable grace period plus an advance notice/reminder (AppFolio supports payment reminders; Buildium supports configured grace periods), with jurisdiction-specific rules layered on.
- Multi-jurisdiction products need rules keyed to property location, since obligations (receipt timing, late-fee caps, deposit deadlines) vary by state/country.

### Gaps
- No single federal US source found that mandates a **monthly itemised rental statement**; the requirement appears to be lease/contract and state-law driven. This should be verified by counsel before asserting a universal obligation.
- Only California and England were researched in depth; other US states and other markets (EU, Canada, Australia) were not covered.
- Whether vendor-generated PDF statements satisfy specific statutory "itemised statement" definitions was not verified.

## Q7 — Stripe Billing/invoicing vs rental-ledger systems: what the customer sees, and what can be borrowed

### Takeaway
Stripe shows a **single invoice** (status, amount due/paid, hosted payment page, PDF invoice + receipt, credit notes) with a customer-level credit balance; rental ledgers show a **continuous whole-tenancy running balance** with deposits, recurring charges, adjustments, and allocation rules. Borrow Stripe's immutability, status vocabulary, partial-payment/remainder display, credit-note corrections and hosted-document UX; add the rental ledger's continuity and deposit handling.

### Cited Findings
- **Stripe customer view:** hosted page shows details, amounts and status of the invoice, supports payment by enabled methods, and PDF download of **invoice and receipt**; page can be branded (colour, logo, icon) and supports local currency, SCA/3DS, and saved payment methods with explicit consent options. [Source](https://docs.stripe.com/invoicing/hosted-invoice-page)
- **Stripe status vocabulary:** `draft`, `open`, `paid`, `void`, `uncollectible`; Dashboard badges such as `Past due`/`Retrying`/`Pending`; terminal `paid` can only be reopened by unapplying payments. [Source](https://docs.stripe.com/invoicing/overview)
- **Stripe partials:** `partially paid` status, `amount_remaining`, `amount_overpaid`, invoice-level `payments` list, automatic excess → credit balance. [Source](https://docs.stripe.com/invoicing/partial-payments)
- **Stripe corrections:** credit notes reduce an invoice without replacing it; adjustments to customer balance are ledgered, immutable, reversible only by opposite entries, with internal notes hidden from the customer. [Source](https://docs.stripe.com/invoicing/overview); [Source](https://docs.stripe.com/billing/customer/balance)
- **Rental vendors' customer view:** AppFolio Home shows current balance owed plus current/future charges by month, Payments tab shows full account ledger and payment history; DoorLoop tenant Payments tab shows the full lease ledger with a downloadable statement; Buildium Resident Center shows balance, payment history and online payment. [Source: AppFolio](https://www.appfolio.com/help/online-portal); [Source: DoorLoop](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants); [Source: Buildium](https://www.buildium.com/dictionary/tenant-ledger/)
- **Rental-specific data Stripe has no native equivalent for:** security deposits held and refunded, utility pass-throughs, late-fee rules/grace periods, partial-payment allocation order, and lease-wide continuity across renewals/move-out. [Source: Buildium](https://www.buildium.com/dictionary/tenant-ledger/); [Source: DoorLoop](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- **Rental-specific delivery cadence:** statements/invoices attached to the monthly rent-charge email, receipts on each online payment, per-property/lease customisation. [Source: DoorLoop](https://support.doorloop.com/en/articles/8843341-automatically-send-receipts-account-statements-and-invoices-to-tenants)

### Inferences
- Recommended hybrid for a renter portal: **ledger-first UI** (running balance, dated transactions, deposit section) + **Stripe-style vocabulary and artifacts** (Paid / Partially paid / Open / Past due / Credit balance, downloadable invoice PDF, receipt PDF, credit-note-style corrections).
- Stripe's "finalized invoices are immutable; correct via credit note" is directly transferable and resolves the "who can adjust a charge" concern better than a mutable balance field.
- Stripe's internal-note vs customer-visible split is a useful pattern for property-manager-only annotations on a charge.
- Differences to *not* copy blindly: Stripe's per-invoice lifecycle and 30-day hosted URL expiry do not fit an ongoing tenancy; renters need persistent access to the full lease history and deposit record.

### Gaps
- No direct comparison or migration guidance from Stripe or rental vendors was found; this section synthesises two separate doc sets.
- No verified evidence that any of the named rental vendors actually uses Stripe Billing as its ledger engine; do not assume integration.
- Stripe's rent-specific suitability (recurring charges, proration, deposit trust accounting) was not assessed beyond the docs read.

## Cross-cutting gaps and cautions
- Search integration (`websearch`) returned no results; research was conducted via DuckDuckGo HTML and direct `webfetch`. Bing results were polluted/irrelevant and not used. Google-indexed snippets were used only where the target article body could not be fetched, and are labelled.
- Buildium help-centre articles returned 401/loading errors on direct fetch; DoorLoop and AppFolio docs were fully retrievable.
- No official Yardi or Rent Manager renter-portal documentation was successfully retrieved; their portal descriptions here come only from third-party/property-site snippets and are not used as cited facts beyond the general "check balance / view ledger" capability.
- No vendor documentation found that enumerates the exact renter-visible fields for "current month rent vs past-due rent vs late fees vs utilities vs credits vs prepayments" as a fixed schema; a feature spec will need to define this taxonomy itself, informed by the charge categories vendors list.
- All legal citations are informational; jurisdiction-specific counsel review is required before encoding compliance rules.
