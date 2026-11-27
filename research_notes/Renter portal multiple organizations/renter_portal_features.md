# Renter / Tenant Self-Service Portals in Property-Management SaaS — Feature Inventory, UX Patterns & Evidence

> Scope note: research conducted Nov 2026. Preference was given to 2024–2026 vendor help-center and feature pages. **Labels used below:** `[VERIFIED]` = vendor help-center / support documentation describing concrete UI behavior or steps; `[MARKETING]` = vendor marketing/feature/slogan page or app-store description; `[THIRD-PARTY]` = review site, aggregator, forum, or non-vendor blog. Inferences and gaps are kept in their own subsections. All URLs point to the actual pages consulted.

## Key Question 1: What exactly can a renter see and do in these portals?

### Takeaway
Across all major platforms the tenant portal is a standard bundle: view lease terms + documents, see balance/charges/payment history, pay rent (one-time + autopay), submit/track maintenance, and message management. Nearly every capability that touches visibility (ledger, documents, even whether online payment is offered) is gated by a manager-controlled setting, so "the portal" is really a configurable shell whose contents vary by property and by management company.

### Cited Findings

**AppFolio (FolioSpace / "Online Portal by AppFolio")**
- `[MARKETING]` FolioSpace (formerly Online Portal by AppFolio) app description lists: pay rent/dues + set up automatic payments; submit and monitor maintenance requests; access important documents (inspection reports for tenants, meeting minutes for homeowners); **"View and download your lease agreement"**; homeowners submit architectural requests and view association events. 1M+ downloads, updated Nov 11 2026. — [Google Play – FolioSpace](https://play.google.com/store/apps/details?id=com.appfolio.resident_portal&hl=en-US)
- `[MARKETING]` A property manager using AppFolio describes tenant portal access as: pay monthly rent, submit maintenance requests, submit a notice to move-out, and view documents. — [Complete Realty Solutions](https://info.completerealtysolutionsstl.com/appfolio)
- `[VERIFIED]` AppFolio help snippet: if a resident's portal says they cannot make online payments, "this is a service [the property manager] can choose whether or not to offer their residents." — [AppFolio Help – Online Portal](https://www.appfolio.com/help/online-portal)
- `[VERIFIED]` Tenant e-signs lease through the portal during move-in; manager then counter-signs. — [APM Help – AppFolio Tutorial Ep.17](https://www.apmhelp.com/educational-videos/appfolio-tutorials-ep-17-rental-applications-and-features)

**Buildium (Resident Center, powered by Buildium)**
- `[VERIFIED]` Free portal for residents to "view their financial transactions, submit maintenance requests, and make payments online." — [Buildium Help – Resident Center](https://help.buildium.com/hc/s/article/Resident-Center)
- `[VERIFIED]` Detailed resident-site FAQ inventory: dashboard shows lease information and current balance; Documents tab = all docs the manager shared, filterable by date uploaded and category; Contacts directory; Announcements (recent on dashboard, full chronological list); Payments page = one-time payments, autopay, full previous transaction/payment history; Requests = maintenance requests + "general inquiry" with subject/description/photo attachments, entry permission and pet notes, open + historical closed requests, with status/messages; Violations = HOA violations with open/closed sorting and "report as resolved." Contact info + emergency contacts editable under "my account." — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` Payment amount selector offers "current balance" or "other amount"; payment methods credit card or checking/savings bank account; scheduled future payments only via bank account (credit card immediate); autopay only via bank account (card "coming soon"), with frequencies daily / weekly / biweekly / monthly / bimonthly / quarterly / semiannually / yearly; multiple autopays allowed; cannot skip a payment in an autopay series; cannot split a payment between two residents; cannot stop/cancel in-progress payment. — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` "Late fee policies are determined by your property manager and the details of the late fee policy can be viewed on the payments page." — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[MARKETING]` Buildium offers "free, unlimited file and document storage" to "upload leases... keep copies of invoices handy." — [Buildium Help – Resident Portal topic](https://support.buildium.com/hc/en-us/topic/resident-portal) (aggregated from DDG)
- `[VERIFIED]` "When the lease starts and it's time to post the charges, all the transactions will get added to the lease ledger and tenants will be able to log in to their portals and pay." — [Buildium Help – Ledgers and Payments in Applicant Center](https://help.buildium.com/hc/s/article/Ledgers-and-Payments-in-Applicant-Center)

**DoorLoop**
- `[VERIFIED]` Tenant portal: pay rent online, view payment history, upload proof of insurance, submit requests, view announcements. Optional AI Assistant add-on answers routine questions, troubleshoots maintenance, and submits fully detailed requests. — [DoorLoop – Tenant Portal Overview](https://support.doorloop.com/en/articles/6337601-tenant-portal-overview) (updated Aug 31 2026)
- `[VERIFIED]` Activating the portal gives: pay rent online, view payment history, set up automatic payments, submit maintenance requests, obtain renters insurance, receive announcements. — [DoorLoop – Accept Your Tenant Portal Invite](https://support.doorloop.com/en/articles/8042443-how-to-accept-your-tenant-portal-invite-step-by-step) (Sept 9 2026)
- `[VERIFIED]` Payments tab = "entire lease ledger" including charges, payments, and credits; manager may attach files to charges/manual payments (paper-clip icon, downloadable); tenant can download an Account Statement from the Payment History section. — [DoorLoop Tenant Help – View Your Payments](https://intercom.help/tenant/en/articles/8843257-how-to-view-your-payments-on-the-tenant-portal) (June 11 2026)
- `[VERIFIED]` A "lease account statement (also called the tenant ledger or lease ledger) summarizes all charges and payments posted to a tenant's lease"; found on tenant portal under Payments tab; tenant can download a copy there. Automatic statements/receipts/invoices can be sent to tenants. — [DoorLoop – Download a Lease Account Statement](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- `[VERIFIED]` Partial payments are supported ("Don't need to make a full payment this month?"). — [DoorLoop Tenant Help – Payments collection](https://intercom.help/tenant/en/collections/5718288-tenant-portal-payments)
- `[MARKETING]` "pay rent, submit maintenance requests, review lease details, and message their management team." — [DoorLoop – The tenant experience](https://www.doorloop.com/roles/tenant)
- `[VERIFIED]` Portal settings configurable at company or per-property level (e.g., allow partial payments for some properties but not others; custom branding/URL). — [DoorLoop – Tenant Portal Overview](https://support.doorloop.com/en/articles/6337601-tenant-portal-overview)

**Rent Manager (Tenant Web Access / TWA + rmResident app)**
- `[MARKETING]` TWA is "a secure portal that allows your customers to access their account online and complete necessary tasks" including applications, signed leases, etc. — [Rent Manager – Prospect & Tenant Portal](https://www.rentmanager.com/prospect-tenant-portal/)
- `[MARKETING]` Signable Documents: "electronic, signable leases and documents ... that prospects, tenants, and owners can access and sign through their online portal accounts"; Online Leasing & Renewals: "new leases to prospects and updated leases to renewing tenants that can be readily accessed and signed through their online portal accounts." — [Rent Manager – Prospect & Tenant Portal](https://www.rentmanager.com/prospect-tenant-portal/)
- `[MARKETING]` rmResident app "leveraging the power of our Tenant Web Access (TWA) portal... make and view payments, review the status of existing maintenance requests, submit new work orders, and more." — [Rent Manager – Resident App](https://www.rentmanager.com/resident-app/)
- `[VERIFIED]` TWA login screens say "Please use your account number and email address to register for an account." — [Rent Manager TWA login example](https://teneremg.twa.rentmanager.com/) (also `alda.twa.rentmanager.com`, `royalpm.twa.rentmanager.com`)

**Yardi (Breeze / Breeze Premier / Voyager family incl. RentCafe, CommercialCafe)**
- `[MARKETING]` Yardi Breeze: "Manage online rent payments, lease tracking, maintenance requests, tenant screening and detailed financial reporting." — [Yardi Breeze](https://www.yardibreeze.com/)
- `[MARKETING]` "Tenants can use the tenant portal to access important documents and make payments" and portals "improve communication between tenants, stakeholders and staff." — [Yardi Breeze Canada blog, Dec 2025](https://www.yardibreeze.ca/blog/2025/12/tools-in-breeze-premier/)
- `[MARKETING]` CommercialCafe: "SECURE ACCESS — Tenants can use the CommercialCafe tenant portal and mobile app to view statements and documents at any time." — [Yardi – CommercialCafe for Breeze Premier](https://resources.yardi.com/documents/commercialcafe-for-yardi-breeze-premier/)
- `[VERIFIED]` RentCafe (Yardi trademark) resident portal lists "Make Payments — Pay online, check the status of your payments and review your payment history." — [RentCafe user login portal](https://www.rentcafe.com/residentservices/apartmentsforrent/userloginportal.aspx)
- `[THIRD-PARTY]` A third-party "Yardi Breeze Tenant Portal Features and Setup" guide exists, but it is an investor blog, not vendor documentation. — [PortfolioRental blog](https://portfoliorental.com/blog/yardi-breeze-tenant-portal-features-and-setup)

**Propertyware (Yardi)**
- `[MARKETING]` Tenant/Owner portals "improve visibility and communication by giving tenants and rental owners access to information they need 24/7." — [Propertyware – Tenant Portals](https://www.propertyware.com/tenant-portals/)
- `[VERIFIED]` Tenant ledger steps: "Click My Account tab → Under Account Summary, click the Property address → On My Rentals Page, you will see the Tenant's Ledger." — [Propertyware Support – View Ledger on Tenant Portal](https://support.propertyware.com/s/article/How-can-a-Tenant-View-the-Ledger-on-the-Tenant-Portal)
- `[VERIFIED]` Propertyware tenant portal guide: "real time access to lease information... review and edit contact information, create and manage service requests, view your ledger, give notice, and review documents shared by the owner/property management company"; "When a new document is uploaded to the Tenant Portal, you receive an email notification... link to the document along with its size, date uploaded, and the name of the person who uploaded it." — [Propertyware Tenant Portal Guide (PDF)](https://www.marchantpm.com/files/tenant_portal_guide.pdf)
- `[VERIFIED]` "The Tenant Ledger is not always available depending on how your management team has setup the portals. The ledger includes the details of payments and adjustments on the lease, including deposits." — [Propertyware Tenant Portal Guide (PDF), Select Homes](https://select-homes.net/wp-content/uploads/tenant_portal_guide.pdf)

**Hemlane**
- `[MARKETING]` "Instant Lease Access — View lease terms, reports, & documents anytime without back-and-forth emails"; "Full Payment History — Track payments, share records with landlords"; "Streamlined Rent Payments — Set up auto-pay, receive reminders, and enjoy $0 ACH fees"; "Flexible Payment Options — Split rent, manage deposits, pay via bank transfer or credit card"; "Earn Rewards for On-Time Payments"; "Boost Your Credit Score." — [Hemlane – For Tenants](https://www.hemlane.com/for-tenants/)
- `[VERIFIED]` Tenant dashboard top shows "lease terms, total amount due, and the number of open maintenance requests"; quick links for outstanding tasks (pay a balance, add bank account); message management or submit maintenance from dashboard; Payments tab shows all transactions and lets tenant select one and "Make Payment"; maintenance tab allows request with photo upload and scheduling contact selection; category-specific troubleshooting steps may be required. — [Hemlane Support – What Do Tenants See on Their Portal](https://support.hemlane.com/hc/en-us/articles/360060911232-What-Do-Tenants-See-on-Their-Hemlane-Portal) (Oct 15 2026)
- `[VERIFIED]` Hemlane allows uploading lease/other documents for tenants to view, plus private documents tenants cannot see. — [Hemlane Support – Upload tenant documents](https://support.hemlane.com/hc/en-us/articles/360041858311-How-do-I-upload-tenant-documents-lease-or-other-docs)

**Zillow Rental Manager**
- `[MARKETING]` Landlord tool to "list rental properties, screen tenants, create leases and collect rent." — [Zillow Rental Manager](https://www.zillow.com/rental-manager/)
- `[VERIFIED]` Landlord enters tenant's email; "We will send an email inviting them to complete the process. The tenant will accept the invitation to set up payments on your property, confirm rent details, and enter their payment method (credit, debit or ACH) and frequency (one-time or recurring)." — [Zillow – Online Rent Payments FAQ](https://www.zillow.com/rental-manager/online-payments-faq/)
- `[VERIFIED]` Lease portal supports uploading a lease for e-signing plus up to ten additional documents, one at a time. — [Zillow Help Center – Upload lease for e-signing](https://help.zillowrentalmanager.com/hc/en-us/articles/360061174914-How-do-I-upload-my-lease-for-e-signing)
- `[VERIFIED]` Zillow help article covers "how renters set up payments, how rent changes are accepted, how long deposits take, and how to resolve billing issues," plus "payment options for one-time charges" and reminder emails to renters. — [Zillow Help – How do rent payments work](https://www.zillow.help/article/How-do-rent-payments-work-in-Zillow-Rental-Manager)
- `[VERIFIED]` Payment/installment plans for missed rent can be set up through Zillow Rental Manager; amounts at tenant's discretion as long as total repaid equals missed rent and all amounts owed are repaid before lease end. — [Zillow Help – Rent payments with Rental Protection](https://zillow.zendesk.com/hc/en-us/articles/31448542757011-Rent-payments-with-Rental-Protection)

**Innago**
- `[MARKETING]` Tenant app: "Pay rent, submit maintenance requests, sign leases, and message landlords — everything tenants need in one easy-to-use mobile app." — [Innago – Tenant App](https://innago.com/tenant-app/)
- `[VERIFIED]` When a larger platform migrated tenants to Innago, new features included "Credit reporting — opt in to have your on-time rent payments reported to the credit bureaus," "Maintenance requests — submit and track repair requests," and "Digital document signing." — [Payload support – Your Rent Portal Has Moved to Innago (Tenant FAQ)](https://support.payload.com/hc/en-us/articles/50246219728659-Your-Rent-Portal-Has-Moved-to-Innago-Tenant-FAQ)

**TenantCloud**
- `[MARKETING]` "Your TenantCloud Profile is your all-in-one tenant portal... signing lease agreements online and paying rent payments to submitting maintenance requests and messaging your landlord." — [TenantCloud – Tenant](https://www.tenantcloud.com/tenant)
- `[VERIFIED]` If tenant is connected and a lease shared, tenant can see "lease information, lease public attachments, lease transactions (one-time and recurring), and any maintenance requests linked to the leased rental, if you shared those with the tenant"; if connected but no lease shared, tenant sees only own portal info and can message via Messenger. Landlords can set up a test Tenant Portal. — [TenantCloud Support – What does my tenant see?](https://support.tenantcloud.com/en/articles/11897503-what-does-my-tenant-see) (May 6 2026)
- `[VERIFIED]` Registration is optional: "If you don't want your tenants to have a Tenant Portal... do not send them an invitation to connect in regard to the lease." — [TenantCloud Support – What does my tenant see?](https://support.tenantcloud.com/en/articles/11897503-what-does-my-tenant-see)

**Avail (Realtor.com)**
- `[MARKETING]` "Access your dedicated tenant portal to pay rent online, submit maintenance requests, and report payments to credit bureaus — all in one platform." — [Avail – Tenant Portal Features](https://www.avail.com/tenants/features)
- `[VERIFIED]` Avail support has a dedicated "Tenant Customer Care & Product Support" section and a "Pay your rent online" article covering scheduling payments and managing transaction history. — [Avail Support – Tenants](https://support.avail.com/Tenants); [Avail Support – Pay your rent online](https://support.avail.com/article/pay-your-rent-online)
- `[VERIFIED]` Setup: landlord enters monthly rent amount, lease start/end dates, and tenant's full name and email; "Our system handles the rest of the communication." — [Realtor.com/Avail support](https://support.realtor.com/s/article/Learn-how-to-set-up-automated-online-rent-collection-through-Avail-on-Realtor-com-Get-paid-faster-and-offer-flexible-payment-options-to-your-tenants)

**Cozy (now defunct — important negative finding)**
- `[THIRD-PARTY]` Cozy ceased operation: "On July 28, 2021, your rent payments will no longer process on Cozy. The last day your renter can send a payment is July 27, 2021." — [Reddit r/Landlord – Cozy End Of Service](https://www.reddit.com/r/Landlord/comments/o4xl7b/general_psa_cozy_end_of_service_all/)
- `[THIRD-PARTY]` Cozy's user base moved to Apartments.com; "Rent collection through Apartments.com now has landlord fees ($2-$4/month...) and tenant card fees (2.99%)." — [VerticalRent – Cozy App Alternative](https://www.verticalrent.com/cozy-app-alternative)
- `[THIRD-PARTY]` "now defunct Cozy" — [DoorLoop blog – 11 Best Cozy Alternatives](https://www.doorloop.com/blog/cozy-alternatives)

### Inferences
- The common feature set is near-universal and can be treated as table stakes for a tenant portal: (1) lease terms/dates, (2) rent amount & due day, (3) documents, (4) balance + charges + payments, (5) pay rent/autopay, (6) maintenance submit/track, (7) messages/notices, (8) insurance.
- Differentiation is in *granularity of financial transparency* (full ledger + downloadable statement vs. just a current-balance number) and in *configurability* (per-property/per-lease toggles).
- A multi-organization/multi-lease SaaS needs a per-lease visibility model: the tools consistently gate document and ledger visibility at the manager-to-tenant "share" level (TenantCloud, Buildium, Hemlane), suggesting a permission/entitlement layer per lease rather than a blanket tenant account.
- "Total amount due," "current balance," and "lease ledger" are distinct UI concepts in these products and should be modeled separately.

### Gaps
- No primary-source confirmation found for a dedicated **Stessa** tenant portal (Stessa is primarily an owner/investor accounting product) — not verified as having a renter-facing portal.
- Zillow Rental Manager's exact post-login renter dashboard layout (what a renter sees beyond paying) was not verifiable from the help pages found; content is mostly landlord-side.
- Rent Manager's exact tenant-side ledger/statement view, late-fee breakdown, and deposit application UI were not documented in the pages found.
- No vendor page found that explicitly enumerates "download lease **addenda**" as distinct from the lease agreement — addenda are typically included in the shared-documents list.

## Key Question 2: How is "outstanding balance" presented?

### Takeaway
The strongest products expose a running, itemized lease ledger (charges, payments, credits, sometimes deposits and attached invoices) with a downloadable statement, plus a prominently displayed current/total-due figure. Weaker products expose only a single balance number. Future/unnposted charges, invoice-level detail, late-fee breakdown, and deposit application are inconsistently documented.

### Cited Findings

- `[VERIFIED]` **Buildium**: "Where can I see my current balance?" → visible on the dashboard, and on the payments page "where you will be able to see your current balance as well as previous payment history." Payment amount selection: "Choose current balance or select other amount." — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` **Buildium** late fees: "Late fee policies are determined by your property manager and the details of the late fee policy can be viewed on the payments page of the resident site" — i.e., policy text is shown, but no itemized late-fee ledger line is documented. — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` **DoorLoop**: Payments tab shows "your entire lease ledger. This includes any charges, payments, and credits"; "history of all your charges and payments"; manager-attached files viewable/downloadable per charge or manual payment; Account Statement downloadable. Available **only if the property manager enabled it**. — [DoorLoop Tenant Help – View Your Payments](https://intercom.help/tenant/en/articles/8843257-how-to-view-your-payments-on-the-tenant-portal)
- `[VERIFIED]` **DoorLoop** account statement = "lease ledger," "shows all transactions that have occurred on a lease since the beginning... all payments and charges," exportable (also Excel-compatible via Reports); "the Lease Account Statement (Lease Ledger) can be found on the tenant portal under the Payments tab." — [DoorLoop – Download a Lease Account Statement](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- `[VERIFIED]` **DoorLoop** deposit edge case: "A security deposit will only appear once both the deposit charge has been posted *and* a payment or credit has been applied to it. If the statement shows the deposit charge with an open balance but no payment, the payment hasn't been recorded yet." — [DoorLoop – Download a Lease Account Statement](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)
- `[VERIFIED]` **Propertyware**: "The Tenant Ledger is not always available depending on how your management team has setup the portals. The ledger includes the details of payments and adjustments on the lease, including deposits." — [Propertyware Tenant Portal Guide (PDF)](https://select-homes.net/wp-content/uploads/tenant_portal_guide.pdf)
- `[VERIFIED]` **Hemlane**: dashboard displays "total amount due"; Payments tab "view all transactions, select the one you wish to pay, and click Make Payment" — i.e., **transaction/invoice-level selection** rather than a single lump sum. — [Hemlane Support – What Do Tenants See](https://support.hemlane.com/hc/en-us/articles/360060911232-What-Do-Tenants-See-on-Their-Hemlane-Portal)
- `[VERIFIED]` **TenantCloud**: tenant sees "lease transactions (one-time and recurring)" when a lease is shared. — [TenantCloud Support – What does my tenant see?](https://support.tenantcloud.com/en/articles/11897503-what-does-my-tenant-see)
- `[VERIFIED]` **Zillow**: help covers "one-time charges" and "how to resolve billing issues"; payment plans for missed rent where "the amount of each payment is up to you, as long as the total amount to repay is the same as the missed rent, and all amounts owed are repaid before the end of the lease." — [Zillow Help – How do rent payments work](https://www.zillow.help/article/How-do-rent-payments-work-in-Zillow-Rental-Manager); [Zillow – Rent payments with Rental Protection](https://zillow.zendesk.com/hc/en-us/articles/31448542757011-Rent-payments-with-Rental-Protection)
- `[VERIFIED]` **AppFolio** (real-user report, not vendor doc): prepaid rent is "listed as a positive balance and allows me to schedule or cancel payments" — evidence of credit/prepaid-rent balance display. — [Avvo legal Q&A](https://www.avvo.com/legal-answers/new-apt-owner-refusing-to-credit-me-for-a-previous-5519858.html)
- `[VERIFIED]` **Buildium**: "all the transactions will get added to the lease ledger and tenants will be able to login to their portals and pay" once charges post at lease start. — [Buildium Help – Ledgers and Payments in Applicant Center](https://help.buildium.com/hc/s/article/Ledgers-and-Payments-in-Applicant-Center)

### Inferences
- Best-in-class pattern for a new build: dashboard shows a **current/total-due headline figure**, with a drill-down **ledger of dated line items** (charge / payment / credit / deposit), per-line attached invoices/files, a downloadable statement, and a pay action that can target either the whole balance or a specific line item (Hemlane's "select the one you wish to pay").
- "Current balance" appears to be an aggregate of posted ledger items; future/posted-later charges are generally **not** clearly separated in the documentation found — a likely source of the balance-confusion complaints (see Key Question 6).
- Security deposits appear on ledgers inconsistently and can display as an open charge until a payment/credit is recorded (DoorLoop); this is a concrete edge case to handle explicitly.
- Partial payments and payment/installment plans are supported by DoorLoop and Zillow respectively, suggesting they are expected capabilities rather than outliers.

### Gaps
- **No vendor documentation found** that explicitly distinguishes "current balance" from "future/scheduled charges" or shows a future-charges preview.
- No explicit "dispute a charge" workflow found in any tenant portal documentation (this may exist only via generic "general inquiry"/message flows).
- No explicit, itemized "late fee breakdown" UI documented beyond showing the policy text (Buildium) and late-fee charges appearing as ledger lines.
- No documentation found on how security-deposit *application/deduction at move-out* is surfaced to the tenant (as opposed to the initial deposit charge/payment).
- No confirmation of invoice-level detail for AppFolio, Rent Manager, Yardi Breeze, or Innago specifically.

## Key Question 3: What is read-only vs. actionable?

### Takeaway
Tenant portals are action-oriented, not just document viewers: paying, autopay, maintenance, messaging, insurance, and e-signing are standard. But the manager controls which actions and views are enabled, and some actions are explicitly impossible (splitting payments, editing manager-entered data, disputing charges, some cancellations).

### Cited Findings

**Read / view-only capabilities (typically read-only):**
- `[VERIFIED]` Lease information, documents, contacts, announcements, current balance, payment history, request history — all view/download only. — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` Lease agreement "View and download." — [Google Play – FolioSpace](https://play.google.com/store/apps/details?id=com.appfolio.resident_portal&hl=en-US)
- `[VERIFIED]` Statements/ledger: view + download (PDF/Excel-compatible), not editable by tenant. — [DoorLoop – Download a Lease Account Statement](https://support.doorloop.com/en/articles/9048756-download-a-lease-account-statement-for-your-tenants)

**Actionable capabilities:**
- `[VERIFIED]` Pay rent (one-time, "current balance" or other amount), schedule future bank payments, set up/edit/cancel autopay (multiple schedules), add/edit bank accounts and cards. — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/); [Hemlane Support – What Do Tenants See](https://support.hemlane.com/hc/en-us/articles/360060911232-What-Do-Tenants-See-on-Their-Hemlane-Portal)
- `[VERIFIED]` Submit and track maintenance requests with photos; send messages to manager about requests; submit "general inquiry"; "report as resolved" for HOA violations. — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` Upload documents / proof of insurance; e-sign leases and addenda/signable docs. — [DoorLoop – Tenant Portal Overview](https://support.doorloop.com/en/articles/6337601-tenant-portal-overview); [Rent Manager – Prospect & Tenant Portal](https://www.rentmanager.com/prospect-tenant-portal/)
- `[VERIFIED]` Edit own contact information and emergency contacts. — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` Give notice (Propertyware), report violation resolved (Buildium), opt into credit reporting (Innago, Hemlane marketing). — [Propertyware Tenant Portal Guide (PDF)](https://www.marchantpm.com/files/tenant_portal_guide.pdf); [Payload/Innago Tenant FAQ](https://support.payload.com/hc/en-us/articles/50246219728659-Your-Rent-Portal-Has-Moved-to-Innago-Tenant-FAQ)

**Explicitly NOT possible / read-only-for-tenant:**
- `[VERIFIED]` Cannot split a payment between two residents; cannot skip a payment in an autopay series; cannot stop/cancel an in-progress payment (Buildium). — [Buildium Resident Site Help Center](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[VERIFIED]` Tenants cannot see "private" documents or private notes the manager marks as such. — [Hemlane – Upload tenant documents](https://support.hemlane.com/hc/en-us/articles/360041858311-How-do-I-upload-tenant-documents-lease-or-other-docs); [Hemlane Support – Add Private Notes](https://support.hemlane.com/hc/en-us/articles/360041858611-How-Do-I-Add-Private-Notes-the-Tenant-Won-t-See)
- `[VERIFIED]` Rental application timeline is private — "only landlords/property managers can see it." — [TenantCloud Support – What does my tenant see?](https://support.tenantcloud.com/en/articles/11897503-what-does-my-tenant-see)
- `[VERIFIED]` Vendor disclaimer: AppFolio "provides the software... but we do not have the authority to make accounting changes to which charges your payments apply to. You will have to reach out to your property manager directly." — [ComplaintsBoard – AppFolio (vendor reply)](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[VERIFIED]` Online payments may be withheld entirely at manager discretion. — [AppFolio Help – Online Portal](https://www.appfolio.com/help/online-portal)

### Inferences
- Design rule: separate **visible** from **editable** at the field level. Tenants can update their own contact info but not manager-entered lease data; they can view documents but not alter them.
- "Dispute a charge" is not a first-class workflow in any documented portal; it collapses into a generic inquiry/message. This is a notable gap/opportunity.
- Document uploads by tenants exist (insurance proof, maintenance photos) but are narrower than manager uploads.

### Gaps
- No documentation found on tenant-initiated **e-signing of arbitrary new documents/addenda** (vs. signing documents a manager sends).
- No documented tenant ability to download a *combined* "move-out packet" (deposit accounting, final statement, forward-address).
- No documented "dispute charge" or "appeal late fee" flow in official help content.

## Key Question 4: How do renters authenticate and how are they linked to their lease?

### Takeaway
The dominant model is manager-initiated invite (email, sometimes SMS) → tenant registers/sets a password (or uses a one-time code) → account is linked to one or more leases. Linking is via the lease record and/or an account number + email; self-registration without an invite generally does not grant lease data.

### Cited Findings

- `[VERIFIED]` **DoorLoop**: invite can be email **or text/SMS**; email invite subject "Join Your Tenant Portal" / "Your Tenant Portal is Ready"; tenant can also go directly to `app.doorloop.com/tenant-portal/login`; email flow = enter email → "Send Code" → one-time password via email → verify T&C; SMS flow = select phone option → enter phone → code via SMS. "To activate your account, you must first accept an invitation from your property manager and complete your password setup." — [DoorLoop – Accept Your Tenant Portal Invite](https://support.doorloop.com/en/articles/8042443-how-to-accept-your-tenant-portal-invite-step-by-step); [DoorLoop – Log Into Your Account](https://support.doorloop.com/en/articles/8148968-log-into-your-doorloop-account)
- `[VERIFIED]` **DoorLoop** invites can be issued during lease creation, after lease creation, or bulk-invite multiple tenants; invite status tracked in Communications Log / tenant list. — [DoorLoop – Tenant Portal Overview](https://support.doorloop.com/en/articles/6337601-tenant-portal-overview)
- `[VERIFIED]` **Rent Manager**: "Please use your account number and email address to register for an account" — lease/account number acts as the linking key. — [Rent Manager TWA login example](https://teneremg.twa.rentmanager.com/)
- `[VERIFIED]` **Hemlane**: manager invites via Tenants and Leases tab → email invitation to register; tenant registers, then Dashboard prompts them to **accept the invitation to their rental**; after accepting, "Dashboard will update to reflect their proper lease terms." If having trouble with the email, tenant can self-register at `hemlane.com/users/sign_up` but **must use the exact invited email address** for the account to connect to the rental property. — [Hemlane Support – What Do Tenants See](https://support.hemlane.com/hc/en-us/articles/360060911232-What-Do-Tenants-See-on-Their-Hemlane-Portal)
- `[VERIFIED]` **TenantCloud**: "Every registered tenant at the system has their own unique login and password"; connecting requires a manager-sent invitation tied to the lease; without that invitation the tenant gets no notification and no portal. — [TenantCloud Support – What does my tenant see?](https://support.tenantcloud.com/en/articles/11897503-what-does-my-tenant-see)
- `[VERIFIED]` **Zillow**: landlord enters tenant's email in Payments tab; Zillow emails an invitation; tenant accepts invitation, confirms rent details, enters payment method/frequency. — [Zillow – Online Rent Payments FAQ](https://www.zillow.com/rental-manager/online-payments-faq/)
- `[VERIFIED]` **Buildium** has a global resident sign-in (`signin.managebuilding.com/Resident/portal/global-login`), i.e., one resident identity across managed properties. — [Buildium website](https://www.buildium.com/resident-site-help-center/resident-site-help-center/)
- `[MARKETING]` **Avail**: landlord enters tenant's full name, email, rent amount, and lease start/end dates; system handles communication. — [Realtor.com/Avail support](https://support.realtor.com/s/article/Learn-how-to-set-up-automated-online-rent-collection-through-Avail-on-Realtor-com-Get-paid-faster-and-offer-flexible-payment-options-to-your-tenants)
- `[VERIFIED]` AppFolio user complaints reveal the downside of one-email/one-manager binding: a tenant could not attach one email to two different property managers and had to deactivate/reactivate with a new email via the property manager. — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)

### Inferences
- A robust design should support: invite by email **and** SMS; self-registration with exact-email matching; one tenant identity linked to **many leases across many organizations/managers** (the multi-org use case); and explicit lease-sharing permissions per lease.
- Account-number + email (Rent Manager) is an alternative linking key useful when invitations fail or for legacy tenant import.
- "One email = one portal identity" is a real pain point; multi-org tenants need account switching.

### Gaps
- **No SSO (Google/Apple/Microsoft social login) found** in any vendor's tenant-portal documentation. Password/one-time-code by email or SMS is the norm.
- True passwordless magic-link-only flows were not documented (DoorLoop's OTP is closest).
- No documented flow for a tenant being linked to multiple leases across multiple *different* property managers in a single account, beyond user complaints about its absence in AppFolio.
- No documentation on identity verification/KYC for tenant registration.

## Key Question 5: Document retention & access after a lease ends / move-out

### Takeaway
Access for former tenants is **usually terminated at move-out by default**; a few vendors offer a configurable grace window (commonly 30 days) so former tenants can pay final charges or download statements. Long-term retention is a manager/legal obligation handled on the back end, not a tenant self-service guarantee. Locking a tenant out of the portal can itself be a legal risk.

### Cited Findings

- `[VERIFIED]` **DoorLoop**: "By default, tenant portal access ends immediately when a lease ends or a tenant moves out." Managers can enable "Extend access to the tenant portal even after a tenant has moved out," with configurable "Extension Length" — **default 30 days** — set at company, property, or lease level. Purpose stated: so former tenants can "view final charges, make payments, or download statements." — [DoorLoop – Enable Access After Lease Ends/Move Out](https://support.doorloop.com/en/articles/13226645-enable-access-to-the-tenant-portal-after-a-lease-ends-or-a-tenant-moves-out) (updated ~Nov 2026)
- `[VERIFIED]` **Buildium**: "Buildium provides this feature by granting tenants a 30-day access period to their portal following the lease expiration date" so they can settle outstanding balances. — [Buildium Help – How long can a tenant access Resident Center after move-out](https://help.buildium.com/hc/s/article/How-long-can-a-tenant-access-Resident-Center-to-make-a-payment-after-they-move-out)
- `[VERIFIED]` **Propertyware**: for terminated leases without a processed move-out, managers must "disable the Portal Access of the tenant/s" — implying access otherwise persists and must be revoked manually. — [Propertyware Support – Tenant from terminated lease able to access portal](https://support.propertyware.com/s/article/How-did-a-tenant-from-a-terminated-lease-able-to-access-his-her-portal)
- `[VERIFIED]` **Hemlane** has "Archive or Move Out Tenants" and "Restore an Archived Tenant" support articles, indicating an archive state distinct from deletion. — [Hemlane Support – Tenants & Leases section](https://support.hemlane.com/hc/en-us/sections/115002084447-Tenants-Leases)
- `[THIRD-PARTY]` Legal-risk signal: "Locking a tenant out of their rental portal can be a form of self-help eviction, especially if it's used to pressure the tenant to move out... to prevent the tenant from paying rent or accessing important lease information." — [Landers & Sternberg](https://www.landersandsternberg.com/tenants-the-importance-of-keeping-copy-of-your-lease-and-portal-records/)
- `[THIRD-PARTY]` Retention guidance: "Most documents should be retained for three to seven years after a tenancy ends, depending on document type and state statute of limitations"; HUD multifamily guidance cited as "minimum of three years after move-out." — [Cloud Rental Manager](https://cloudrentalmanager.com/tenant-document-retention/); [HUD Exchange Module 5.3](https://www.hudexchange.info/trainings/service-coordinators-in-multifamily-housing-online-learning-tool/module-5.3.html)
- `[THIRD-PARTY]` Cozy's shutdown meant "ALL Documents/Reports" loss risk for users, illustrating the danger of tenants relying on a vendor portal as their only record. — [Reddit r/Landlord – Cozy End of Service](https://www.reddit.com/r/Landlord/comments/o4xl7b/general_psa_cozy_end_of_service_all/)
- `[VERIFIED]` AppFolio vendor reply confirms managers—not the vendor—control accounting/payment application, reinforcing that former-tenant financial questions must route to the manager. — [ComplaintsBoard – AppFolio (vendor reply)](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)

### Inferences
- A defensible design: default to immediate revocation at lease end but offer a manager-configurable grace period (e.g., 30 days, per lease/property/company) during which former tenants retain **read + pay + download-statement** access.
- Long-term document retention should be a back-end/legal-feature concern (3–7 years per third-party guidance), with clear messaging that the portal is not a permanent document vault; encourage tenants to download their own copies.
- Because of the self-help-eviction risk, access revocation should be an explicit, auditable manager action rather than an accidental side effect of status changes.

### Gaps
- No vendor statement found explicitly addressing **indefinite/lifetime** former-tenant access to old leases/ledgers beyond the ~30-day windows.
- No documentation found on what happens to a tenant's downloaded documents or account after a vendor sunsets (Cozy case) beyond community reports.
- No vendor-specific document-retention *policy* (how long the SaaS stores leases/ledgers) found in the portals reviewed.

## Key Question 6: Common limitations & complaints from user reviews

### Takeaway
The recurring complaint themes are balance/charge confusion, payment failures and fees, login/account-switching friction, document-viewing bugs, and weak support. These are disproportionately from AppFolio's FolioSpace app on ComplaintsBoard (2.9/5, 18 reviews + 19 complaints), so they should be read as illustrative of tenant-portal failure modes, not as a representative cross-platform survey.

### Cited Findings

- `[THIRD-PARTY]` AppFolio portal/reviews: overall **2.9 stars from 18 reviews and 19 complaints** on ComplaintsBoard (updated May 18 2026). — [ComplaintsBoard – Online Portal by AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Balance confusion**: "The tenant portal constantly states that your payments are past due, that you have a balance, and shows previous months. This has been like this for over a year... unnecessarily confusing and incorrect all the time." Vendor reply: they lack authority to change accounting/application of charges; tenant must contact manager. — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Payment application/fees**: "Unforgiving eCheck setup results in $25 fee" — all-or-nothing transaction, single wrong digit triggers NSF fee; app/email only say "insufficient funds" and app removes erroneous account data so it can't be verified. Multiple complaints of **late fees erroneously charged** on early/on-time payments and autopay silently failing, then late fees assessed. — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Credit/account display**: "if credit is used to make new payment, payment does not appear in 'past payments'"; "user interface makes it easy to inadvertently make double payments and company... will not refund payments, only credit account." — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Multi-org/account switching**: tenant could not bind one email to two property managers, needed manager to deactivate/reactivate, and password-keychain confusion forced monthly resets. — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Document viewing bugs**: "If you use this App & open one document, there is no way within the App to close that document and open a second document... only solution is to force close the App"; another user could not close/print/send downloaded documents. — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Missing tenant capabilities (user-requested, not verified as absent in all products)**: no option to amend lease/rental agreement; no option for tenants to upload documents; no way to email documents for printing; no option to schedule a rent payment in advance (only pay now/autopay); no security code/Face ID; unclear fees. — [ComplaintsBoard – AppFolio review](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Login/2FA friction**: password reset emails not arriving; "setting up 2 factor authentication is confusing... code it gave me... wasn't a 6 digit code." — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[THIRD-PARTY]` **Credit-card fees**: 3% or $3.50 minimum on credit cards, $10 per debit-card rent payment, $10 even on a $39 water bill — frequently cited as a top complaint. — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[VERIFIED]` Vendor-side acknowledgment of configuration dependence: "This is a setting that is controlled by your property management company" (re online payments removed) — meaning feature availability confusion is partly a manager-configuration issue. — [ComplaintsBoard – AppFolio (vendor reply)](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)
- `[VERIFIED]` Positive signal amid complaints: one tenant praised being able to "see what's left to pay as a whole" with roommates — supporting a shared-household/group balance view. — [ComplaintsBoard – AppFolio](https://www.complaintsboard.com/online-portal-by-appfolio-b149916)

### Inferences
- Highest-value differentiators for a new product: (a) an unambiguous, itemized, always-correct balance with explained charge application; (b) reliable payments with clear fee disclosure, receipts, and protection against double charges; (c) robust multi-org/multi-lease account switching; (d) a document viewer that supports open/close/download/email of multiple documents; (e) configurable, visible access-expiry rules.
- Several "missing" capabilities in complaints (tenant document upload, advance scheduling, 2FA) are already present in other products (Buildium, DoorLoop, Hemlane), reinforcing that these are expected table stakes.
- Because managers control settings, the product should clearly label *why* a feature is unavailable ("managed by your property manager") to reduce support load.

### Gaps
- Complaint data is heavily skewed to one product/source (ComplaintsBoard/AppFolio); no comparable structured complaint corpus found for Buildium, DoorLoop, Rent Manager, Yardi, etc.
- No 2024–2026 app-store review breakdown (Google Play/iOS star ratings + themes) was retrieved for the other portals.
- No quantitative data on how often balance/payment confusion drives support contacts.
