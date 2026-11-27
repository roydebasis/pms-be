# Cross-Organization Renter Identity and Account Models

> Scope note: "Verified facts" below are drawn from vendor help centers/product pages (primary for product behavior), a government rule page (primary for regulation), and one independent architecture reference site. Vendors do **not** publish their internal identity data models; where a model is inferred from product behavior it is labelled as an inference. Two caveats on source quality: (1) `syntaqx.com` is an independent, apparently AI-authored architecture "book", not vendor documentation — its vendor comparison table is secondary and its schema/design rules are the author's opinion, useful as a design reference only; (2) several consumer "rental resume" products below are low-authority marketing pages, some with dates in 2026 that could not be independently corroborated — they are cited as evidence that a product category exists, not as proof of adoption or scale.

---

## Q1. Do property-management platforms provide one renter identity across multiple management companies, or a separate account per company/portal?

### Takeaway
Vendor portals overwhelmingly provide **one identity per management company (operator)**, not one renter identity across companies. Even where a vendor advertises "one login", it means *within one operator's portfolio* or *across the applicant→resident lifecycle for that operator*. Cross-company consumer apps exist (Zillow, Apartments.com/Cozy, Rentberry) but are application/marketplace layers, not shared property-management systems of record.

### Cited Findings
**Yardi / RentCafe — one login within one operator, no evidence of cross-operator renter identity**
- RentCafe Resident Portal gives residents "one connected place" for payments, maintenance, renewals; "Residents use the same login credentials from their RentCafe Applicant Portal experience, with no new account required", with Google/Apple/email passwordless sign-in — [Yardi RentCafe Resident Portal](https://www.yardi.com/product/rentcafe-resident-portal/)
- The portal is "part of Virtuoso Enterprise" and "connects directly with Voyager" — i.e. the identity and ledger live inside one operator's Yardi deployment — [Yardi RentCafe Resident Portal](https://www.yardi.com/product/rentcafe-resident-portal/)
- 2026 product refresh: "one login and no duplicate data entry" and "a single login, consistent interface and shared data" describe the **applicant-to-resident transition**, not a cross-company identity — [Yardi blog, 2026-04-01](https://www.yardi.com/blog/modern-rentcafe-portals/)
- RentCafe Suite: "Simplify portal access with one login across the renter journey" — again scoped to the renter journey within a deployment — [Yardi RentCafe Suite](https://www.yardi.com/suite/rentcafe-suite/)
- "One record for every renter across your portfolio... Whether a prospect toured two communities, has an open balance from a prior tenancy or has an application in progress elsewhere in your portfolio, your team sees all of it" — this is a **staff-side** cross-property view (CRM IQ), not a renter-facing cross-company account — [Yardi CRM IQ](https://www.yardi.com/product/crm-iq/)
- "Does Yardi require multiple logins for each type of property managed? No" — refers to staff accessing functions across property types within one Yardi system — [Yardi Mixed Portfolios](https://www.yardi.com/me/market/mixed-portfolios/)
- Yardi deployment guidance describes RentCafe rollout "across portfolio" for a single operator — [BC Solutions RentCafe guide, 2026-03-19](https://www.bcsolut.com/resources/rentcafe-guide)

**AppFolio — explicitly one account per management company; merging across companies is impossible**
- Residents receive an activation email/text "from your property management company"; the portal URL is unique to the property manager: `[Your-Property-Managers-Account-Name].appfolio.com/connect` — [AppFolio Help: Online Portal](https://www.appfolio.com/help/online-portal); [Next Step PM AppFolio help](https://nextsteppm.com/appfolio-overview-and-help/)
- FAQ: "I Have Two (or More) Foliospace Accounts, But I'd Like to Have Them Combined Into One. How Do I Do This? — Only your property manager is capable of combining your FolioSpace accounts... **Your accounts must be managed by the same company in order to combine them.**" — [AppFolio Help: Online Portal](https://www.appfolio.com/help/online-portal)
- FAQ: "I no longer rent with this property manager. How do I delete my account? — Please contact your property manager and ask them to delete the login information associated with your account." — [Next Step PM AppFolio help](https://nextsteppm.com/appfolio-overview-and-help/)
- "View Another Unit — If you rent multiple units from your property management company... Each unit must be activated separately" — multiple leases are supported *within* one company account — [AppFolio Help](https://www.appfolio.com/help/online-portal)
- The mobile app is "for residents whose management company uses AppFolio Property Manager" — [Google Play, FolioSpace](https://play.google.com/store/apps/details?hl=en_US&id=com.appfolio.resident_portal)
- The consumer brand is being renamed FolioSpace (formerly "Online Portal by AppFolio"), with no new account required for existing users — [AppFolio resident experience](https://www.appfolio.com/property-manager/resident-experience)

**Buildium — consumer-facing Resident Center, but account is matched to one property manager**
- Residents self-register at ResidentCenter.com; "If you already have the tenant's email on file, they will be matched to your account as the property manager. If you do not have their email address already on file, we will then ask the registering user to enter their unit address. Using that information, we will match them to your account as the property manager" — [Buildium Help: Resident self-registration](https://buildium.my.site.com/HC/s/article/Resident-Center-Resident-self-registration)
- "Once they have been matched with their property manager, we will require them to verify their account" (email link, then password) — [Buildium Help](https://buildium.my.site.com/HC/s/article/Resident-Center-Resident-self-registration)
- "Available services and features vary by community and may depend on your property management company or association's settings"; the portal can be white-labelled to the manager's brand — [ResidentCenter.com](https://www.residentcenter.com/); [Buildium Resident Center](https://www.buildium.com/features/resident-center/)
- tenant records exported from one Buildium account "cannot be directly imported into another Buildium account" — relevant when a property changes manager — [Buildium Help: Splitting a Buildium account](https://help.buildium.com/hc/s/article/Splitting-a-Buildium-account-1557493001722)

**Zillow / Cozy / Apartments.com — cross-landlord consumer app, not a management-system identity**
- Zillow Rental Manager: landlord invites the tenant by email; tenant completes payment setup through Zillow — [Zillow: Collect rent online](https://www.zillow.com/rental-manager/collect-rent-online/)
- Zillow's $40 application fee "allows them to apply to your listing and an unlimited number of participating rentals for 30 days" — a consumer-side, multi-landlord application pass — [Zillow: Tenant screening](https://www.zillow.com/rental-manager/tenant-screening/)
- Cozy was acquired by CoStar in 2018 and accounts were migrated to Apartments.com Rental Manager on 28 July 2021; "the Cozy tenant portal will no longer be accessible" and tenants could no longer view payment history — [SoftwareConnect: Cozy discontinued](https://softwareconnect.com/reviews/cozy-property-management/)
- Practitioner discussion treats Zillow and Apartments.com (which absorbed Cozy) as the two largest cross-landlord rent-collection networks — [BiggerPockets forum](https://www.biggerpockets.com/forums/52/topics/1000040-on-line-rental-manager-platforms-zillow-vs-apartmentscom)

**Rentberry — one consumer marketplace account across landlords, with role switching**
- "Create an account on Rentberry in a few simple steps, find your landlord's property, and apply for it" — [Rentberry FAQ](https://help.rentberry.com/en/articles/2495023-frequently-asked-faqs)
- Users can "Switch to Landlord/Tenant" from the profile menu — a single identity with role switching, not separate accounts — [Rentberry Help](https://help.rentberry.com/en/articles/2510010-how-to-switch-between-landlord-and-tenant-accounts)
- The online application invites "references from previous landlords and solid rental history" as portable credentials — [Rentberry: Online rental application](https://rentberry.com/online-rental-application)

**Independent architecture reference (secondary/opinion)**
- A property-tech architecture reference states: "Inside one operator, the app switches between leases; across operators, they're separate tenants and separate accounts, because the data belongs to each operator" — [syntaqx: Resident Experience](https://www.syntaqx.com/books/property-tech/resident-experience)
- Its vendor table states AppFolio configuration is "Not published", Buildium "Not published", Yardi "Not published (yardi.com blocks automated reading)" — i.e. internal models are not public — [syntaqx: Platform Architecture](https://www.syntaqx.com/books/property-tech/platform-architecture)

### Inferences
- "One login" in vendor marketing is an **operator-scoped** claim. RentCafe's single login unifies application→residency for one operator; it is not evidence of a global renter identity that follows a person to a different operator.
- AppFolio is the clearest verified counterexample to a global renter identity: the explicit rule that accounts can only be merged if "managed by the same company" means a renter moving to a different AppFolio customer starts a new account.
- Buildium's consumer URL (residentcenter.com) plus per-manager matching suggests a *technically* shared consumer identity provider with per-manager account matching, but the published flow only describes matching to "your account as the property manager" — likely a many-to-many mapping awaiting confirmation.
- Zillow/Rentberry/Clara-style products achieve cross-landlord continuity because they are the **front door** (application/payments), not the ledger of record; this is why they can offer a reusable profile where management suites cannot.

### Gaps
- No vendor publishes whether the same person's credentials can be reused across two different customer organizations. Confirmed only for AppFolio (no) and unconfirmed for Yardi, Buildium, Entrata, RealPage, DoorLoop.
- No public source confirms whether a single Buildium Resident Center login can hold leases under two unrelated management companies simultaneously.
- RentCafe/Screen&Verify cross-property application reuse could not be confirmed from vendor sources; search results surfaced only generic screening and rentCafe policy PDFs, not an explicit cross-operator application-portability feature.
- No public data on how often renters actually have simultaneous leases with two management companies.

---

## Q2. How are renter accounts linked to leases and organizations? Global identity, org-scoped account, or many-to-many membership? What happens when a person moves companies?

### Takeaway
The dominant *data model* implied by products (and explicitly recommended by architecture references) is a **global login identity + per-organization user/membership + relationship-derived lease access**. Actual vendor implementations range from org-scoped accounts (AppFolio) to per-manager matched accounts (Buildium); none exposes a portable "rental record" that moves with the tenant between operators.

### Cited Findings
- Explicit architecture recommendation: "One person, several tenants. A resident who rents from two managers, a vendor who serves ten, an investor in funds run by two sponsors: **one login identity, a separate user in each tenant, and a tenant picker at sign-in. Nothing a person does in one tenant is visible in another**" — [syntaqx: Platform Architecture](https://www.syntaqx.com/books/property-tech/platform-architecture)
- Same reference's SQL model: `identities` (platform-wide login, `issuer`+`subject`), `users` (an identity's membership in one `tenant_id`, `UNIQUE (tenant_id, identity_id)`), roles/grants per tenant, and `derived_access` computed from `lease_members` with `valid_during` ranges — [syntaqx: Platform Architecture](https://www.syntaqx.com/books/property-tech/platform-architecture)
- "**Identity follows the lease, not the email address.** A portal account belongs to a `people` row, and what it can see comes from that person's current `lease_members` roles: a leaseholder sees the ledger and signs; an adult occupant may submit requests but not see the balance... When a roommate leaves mid-lease, their access to the household's records ends that day, and their own history stays available to them." Rule given: derive permissions from `lease_members.valid_during` and role on every request, never copy onto the account — [syntaqx: Resident Experience](https://www.syntaqx.com/books/property-tech/resident-experience)
- "A person can be a leaseholder at one property, a guarantor at another and a former resident at a third, sometimes under different operators that happen to use the same suite" — [syntaqx: Resident Experience](https://www.syntaqx.com/books/property-tech/resident-experience)
- Yardi staff-side equivalent: CRM IQ holds "one record for every renter across your portfolio", including "an open balance from a prior tenancy" — [Yardi CRM IQ](https://www.yardi.com/product/crm-iq/)
- AppFolio: accounts are per company, cannot be combined across companies; the property manager controls deletion when the tenancy ends — [AppFolio Help](https://www.appfolio.com/help/online-portal); [Next Step PM](https://nextsteppm.com/appfolio-overview-and-help/)
- Buildium: matching to "your account as the property manager" uses tenant email or unit address — [Buildium Help](https://buildium.my.site.com/HC/s/article/Resident-Center-Resident-self-registration)
- When a property changes managers, the old operator's tenant data is **not** transferred automatically: Buildium tenant export files "cannot be directly imported into another Buildium account", and financial data must be imported manually — [Buildium Help](https://help.buildium.com/hc/s/article/Splitting-a-Buildium-account-1557493001722)
- Architecture reference: "A property that changes managers leaves one tenant and arrives in another as new records. The old tenant keeps its history read-only, because it stays answerable for the period it managed" — [syntaqx: Platform Architecture](https://www.syntaqx.com/books/property-tech/platform-architecture)

### Inferences
- The realistic normalized model is `Person/Identity (1) —— (N) OrganizationMembership (N) —— (N) Lease`, with access computed from a dated lease-membership relationship rather than stored on the login. This gives both a unified sign-in and per-org isolation.
- If Zoniq currently stores one global renter with leases pointing directly to organizations (model A), the missing layer is the **membership/tenant context** and per-org query scoping; adding it later requires backfilling one membership row per (renter, org) pair.
- Moving from company A to B under model B means a brand-new account and loss of continuity of documents; under model C the same identity gets a second membership and A's history remains readable only while A's lease-membership window/retention policy allows.
- "Old lease documents" are not portable today: vendors keep them inside the former operator's tenant, and consumer rental-resume products reconstruct history by asking the tenant to self-report and invite old landlords to verify (see Q5).

### Gaps
- No vendor documents whether a former tenant's *documents* remain in their portal after the lease ends and the account is "closed" — policies differ by product (see Q4).
- No published API or standard for exporting a renter's lease history from one management company to another; Buildium's own tenant export cannot be re-imported into another Buildium account.
- Whether guarantors/occupants get their own global identities vs only lease-scoped roles is not documented by any vendor.

---

## Q3. How do systems avoid leaking one organization's data to another when the same person logs in?

### Takeaway
Two production patterns exist: **(1) session-per-org** (token carries a signed `org_id`; switching orgs re-authenticates) and **(2) single identity session + active-org state** (identity-scoped refresh token, short-lived org-scoped access token minted on switch). Both require the tenant filter to be enforced at the **query/data layer**, not just middleware — the most common real leak is a missing `WHERE` clause.

### Cited Findings
- Pattern 1 (session-per-org): "the resulting session token is scoped to that org for its entire lifetime... the org claim is baked into the credential itself and checked on every request"; cost is a full authentication round-trip on every org switch — [WorkOS: Multi-tenant session management, 2026-05-19](https://workos.com/blog/multi-tenant-session-management)
- Pattern 2 (single session + active org): "long-lived credential is an identity-scoped refresh token, stored in an `HttpOnly` cookie"; picking an org exchanges it for "a short-lived access token whose claims include the chosen organization ID"; "get a new access token' and 'switch the active org' become the same operation" — [WorkOS](https://workos.com/blog/multi-tenant-session-management)
- Token rules: org claim must be **signed, never header-supplied**; reject `alg: none`; refresh-token rotation needs **reuse detection** (revoke all sessions on replay); regenerate session IDs at privilege boundaries — an org switch "is a privilege change in everything but name"; per-tenant signing keys for high-value tenants; server-side sessions where invalidation on demand is needed — [WorkOS](https://workos.com/blog/multi-tenant-session-management)
- "The most common real-world failure in multi-tenant apps is not a bad token. It is a missing `WHERE` clause... nine out of ten endpoints filter... the tenth does not" — remediation: PostgreSQL row-level security with `SET LOCAL app.org_id = '456'`, ORM wrappers that require a tenant context, and explicit cross-tenant regression tests — [WorkOS](https://workos.com/blog/multi-tenant-session-management)
- Timeouts and multi-device: per-tenant idle/absolute timeout policy (strictest wins on switch); per-tenant access-token TTL; per-device refresh tokens so one device's rotation does not log out another — [WorkOS](https://workos.com/blog/multi-tenant-session-management)
- Auth0 Organizations: "`org_id` claim in the access token tells your API which tenant context is active. To switch tenants, the user needs a new token with a different `org_id`" — [Auth0: Multi-Tenant SaaS Apps with Organizations](https://auth0.com/blog/multi-tenant-saas-apps-with-auth0-organizations-part-one)
- Architecture reference: isolation mechanics are "a `tenant_id` on every row, row-level security, tenant context per connection"; "one login identity, a separate user in each tenant... Nothing a person does in one tenant is visible in another" — [syntaqx: Platform Architecture](https://www.syntaqx.com/books/property-tech/platform-architecture)
- Vendor-level observable mechanisms: AppFolio uses a per-management-company portal URL/subdomain (`[company].appfolio.com/connect`) and per-company account activation — [AppFolio Help](https://www.appfolio.com/help/online-portal); Buildium uses per-manager matching plus white-labelled portals and per-manager feature settings — [Buildium Help](https://buildium.my.site.com/HC/s/article/Resident-Center-Resident-self-registration); [Buildium Resident Center](https://www.buildium.com/features/resident-center/)
- Laravel-specific: `tenancyforlaravel` v4 identifies tenants by domain/subdomain (`InitializeTenancyByDomainOrSubdomain`) and ships `PreventAccessFromUnwantedDomains` middleware to keep tenant routes off central domains — [Tenancy for Laravel v4 docs](https://v4.tenancyforlaravel.com/getting-started); [Laravel multi-tenancy with subdomains](https://saas-laravel.com/blog/laravel-multi-tenancy-subdomains.html)
- Laravel single-DB alternative: middleware + a global scope + a trait to scope every query to the active tenant — [Sandeep Pant, Medium](https://sandeeppant.medium.com/multi-tenancy-in-laravel-without-the-magic-a-middleware-a-global-scope-and-a-trait-ba5bc3f6123a); [Laravel Magazine](https://laravelmagazine.com/building-a-multi-tenant-laravel-app-with-single-database-scoping)

### Inferences
- A per-company subdomain (AppFolio pattern) is a *routing* boundary, not a security boundary by itself: it must be paired with server-side org scoping. WorkOS's warning about request-header-supplied tenant context applies directly to trusting a subdomain or query parameter.
- For a renter-facing product, org switch is effectively a privilege boundary: a signed org claim (or server-side session with `organization_id`) should be re-minted on switch, with a fresh session identifier.
- The cheapest robust Laravel approach is a global scope/Eloquent trait requiring `organization_id` on every tenant-owned model plus automated cross-org tests; RLS is stronger but heavier on MySQL (Laravel's common DB) than on PostgreSQL.
- "Tenant switcher" UX is safe only if the switch changes the *authorization context*, not merely a UI filter — the WorkOS and syntaqx sources agree on this.

### Gaps
- No vendor publishes whether its resident portal uses per-org sessions, a signed org claim, or separate databases. Only external routing (subdomain/URL) and account structure are observable.
- No published incident data on cross-organization resident-data leaks.

---

## Q4. What happens to a renter's access when a lease is terminated/expired, and how is historical data retained/accessed?

### Takeaway
Default behavior across vendors is **access ends at lease end/move-out**, with a manager-configurable grace window (commonly 7–90 days) so former tenants can pay final balances. Long-lived document access is inconsistent: some products keep signed documents and ledgers read-only for a set period (e.g. 12 months after deposit settlement), others make the former tenant ask the manager.

### Cited Findings
- DoorLoop: "By default, tenant portal access ends immediately when a lease ends or a tenant moves out." An optional "Extend access to the tenant portal even after a tenant has moved out" setting keeps access for a configurable number of days (default 30); it can be set at company, property or lease level; the former tenant can "view final charges, make payments, or download statements" — [DoorLoop Help](https://support.doorloop.com/en/articles/13226645-enable-access-to-the-tenant-portal-after-a-lease-ends-or-a-tenant-moves-out); [DoorLoop default portal settings](https://support.doorloop.com/en/articles/6081899-set-up-default-tenant-portal-settings)
- Rentsera: choices of 7/14/30/60/90 days (default 30); "the lease stays in the tenant portal through the move-out date plus the days you chose. The day after, it leaves the portal"; during the window the tenant sees balance and ledger and can pay; "AutoPay does not run on an ended lease, and a lease in eviction takes no online payment"; "Requests, shared files and insurance uploads close at move-out, even when the portal stays open" — [Rentsera Help](https://rentsera.com/docs/leases/set-move-out-portal-access)
- Property Vista distinguishes **Completed** vs **Closed**: a completed lease may still let tenants log in and pay an outstanding balance; access is removed immediately only when the lease is terminated and closed. "For Yardi-integrated properties, leases cannot be manually closed through Property Vista. Tenant portal access will expire after a period of time once the lease is completed" — [Property Vista Support](https://support.propertyvista.com/hc/en-us/articles/360019202413-Removing-Tenant-Portal-Access-After-a-Lease-Ends)
- LetTrack: "Once you've moved out, LetTrack keeps your access to documents, served notices and repairs for 12 months after your deposit is settled — then that access ends automatically." Clock starts from dispute outcome or deposit settlement; access stays open past 12 months while a deductions proposal awaits the tenant's answer. "Your tenancy record, rent history, your inventories, and your settlement details stay visible — these feed your Tenant Passport" — [LetTrack Help, 2026-10-19](https://www.lettrack.co.uk/help/security-data/former-tenant-access-cutoff)
- PropertyMe: "If the previous tenancy is still listed on your Client Access account, you can access any documents your property manager has listed against it via the Documents section. If you are unable to locate a specific document, or the tenancy is not listed at all, you must contact the relevant property manager and request they email the document(s) to you" — [PropertyMe Support, 2025-07-15](https://support.propertyme.com.au/hc/en-us/articles/43805088882969-Accessing-Documents-For-Previous-Tenancies-Web-Access-Tenant)
- LeaseRunner: "All Executed Documents... are automatically stored at the Tenant Details page. Even if you move the tenant out... the documents and other records will be moved to the Past Tenant section"; "The only time saved executed documents will be removed from our secured server, is if you delete the tenant record" — [LeaseRunner Support](https://leaserunner.zendesk.com/hc/en-us/articles/360036238311-Storing-Signed-Lease-Documents)
- AppFolio: when a renter no longer rents with a property manager, the manager must be asked to delete the login information — the tenant cannot self-delete — [Next Step PM AppFolio help](https://nextsteppm.com/appfolio-overview-and-help/)
- Buildium has a help article titled "Can tenants still log in to the portal even after they moved out?" but its content could not be retrieved (page render error) — [Buildium Help](https://help.buildium.com/hc/s/article/How-long-can-a-tenant-access-Resident-Center-to-make-a-payment-after-they-move-out)
- Architecture reference: derived access from `lease_members.valid_during` means "access ends on the relationship's end date without a cleanup job"; its audit list includes "who saw what in the portal, especially former roommates and guarantors, since access to a household's records after someone leaves is a common complaint" — [syntaqx: Platform Architecture](https://www.syntaqx.com/books/property-tech/platform-architecture); [syntaqx: Resident Experience](https://www.syntaqx.com/books/property-tech/resident-experience)

### Inferences
- A sensible policy is a **two-tier model**: (a) transactional access (pay balance, view ledger) for a manager-configured window after move-out; (b) a separate, longer-lived "record" view (signed lease, move-out settlement, rent history) retained for legal/credit-reporting purposes, with its own retention period and consent rules.
- If access is derived from a dated lease-membership row, termination automatically revokes live access while a separate immutable document/settlement record can survive — this avoids a "deleted account loses all history" problem.
- Deposit refund and final-ledger data are the most likely items to outlive the lease; vendors that expose a "Tenant Passport"/resume-like record are moving in this direction.

### Gaps
- No vendor publishes a single universal retention period; policies are per product and configurable, and many help pages are empty/uncorroborated.
- Unclear what happens to a renter's historic documents when they move to a *different* management company — the old operator's portal typically remains the only source, and no export-to-new-operator flow was found.
- No data on whether expired-lease access differs when the tenancy ended in eviction vs normal move-out (Rentsera notes eviction blocks online payment but not broader access).

---

## Q5. Consumer-facing "rental resume"/"rental history" products that aggregate leases across landlords — implications for portability and consent

### Takeaway
A substantial product category exists, but it is **tenant-driven and consent-based**: the renter self-reports history, supplies proof, and invites past landlords to verify. There is no evidence of an automatic cross-operator data feed; portability is achieved by *re-keying + verification*, and consent/sharing controls (time-limited links, private-by-default, selective disclosure) are the core feature.

### Cited Findings
- Rent Resume: applicant creates a resume with "current & previous landlord contact info", supplies proof of residency for each address, the service contacts landlords to verify rental history and payment history, landlords prove ownership, and the applicant gets "a 90 day access code to review the resume and share with potential landlords" ($39 fee) — [Rent Resume](https://rentresume.com/)
- RoomerResume: "Build a renting resume with real reviews from past landlords, roommates, and tenants"; profile can be set private; a viewer must request permission and is granted 24-hour, 1-week or lifetime access — [RoomerResume](https://www.roomerresume.com/)
- RentTrust: "Search Rental Resumes — Look up landlords, tenants, or properties before signing a lease" — [RentTrust](https://renttrust.co/Search)
- Bharat Rent: "Rental Passport" is a "portable digital identity for tenants with verified details, rental history, and landlord references"; "Private by Default. Tenants fully control who sees their score. Share selectively when applying for a new rental" — [Bharat Rent](https://bharatrent.io/)
- ReloPass (pre-launch): cross-border "record travels with you"; "Both sides write blind — Tenant and landlord each write their half — dates, rent, payments — before either can read the other"; "Nothing is curated. A record is shown whole or not at all" — [ReloPass](https://relopass.app/)
- Yadabase: "Upload your ID... tenancy documents once, then reuse them across trusted listings"; "Housing Trust Score" from history and landlord ratings; post-tenancy reviews — [Yadabase](https://yadabase.com/)
- REVO: "Build it once, share it everywhere — and walk in front of the line"; REVO Resume contains verified lease, on-time payment history, utilities, background check, and two-sided reviews that "ride along on his Resume to his next application" — [REVO](https://revo.rentals/)
- Clara: "One profile, unlimited applications"; "your Clara profile records your entire rental journey from start to finish"; partnership with Plaid for verification — [Clara](https://app.rentwithclara.com/)
- Zillow's screening fee is portable within its network (unlimited participating rentals for 30 days) — [Zillow: Tenant screening](https://www.zillow.com/rental-manager/tenant-screening/)
- Regulatory backdrop: CFPA §1033 "provides that... a covered entity (for example, a bank) must make available to consumers, upon request, transaction data and other information concerning a consumer financial product or service that the consumer obtained from the covered entity"; the Oct 2024 final rule requires data providers to make covered data available to consumers and authorized third parties, and requires third parties to certify obligations on "collection, use, and retention"; Aug 2025 ANPR reconsiders representation, fees, security and privacy — [CFPB: Personal Financial Data Rights](https://consumerfinance.gov/personal-financial-data-rights)

### Inferences
- These products are evidence of **consumer demand for a portable rental identity**, but they also demonstrate the cost of portability without interoperability: manual proof submission and landlord verification are required because no standard cross-operator export exists.
- Consent is the product: time-boxed sharing links, private-by-default profiles, selective disclosure and two-sided blind references are the mechanisms used to make cross-landlord sharing acceptable. Any Zoniq "rental resume" feature should reuse these patterns.
- §1033 establishes a data-rights principle for *covered financial products*; the CFPB page does not say landlords or property managers are covered entities. Applying it to tenancy data would be an inference, not a verified fact. Rent-reporting/tenant-screening providers may separately be subject to FCRA obligations (not verified here).

### Gaps
- No evidence found of a standardized API or industry body allowing one management company to export a renter's verified history to another, or to a consumer resume product.
- Adoption/scale figures for the listed consumer products were not available from the cited pages; several appear to be early-stage or conceptual.
- The exact legal scope of §1033 (and FCRA) as applied to rent ledgers, deposit records and tenant screening was not resolved from primary sources.

---

## Q6. Laravel comparison: (A) one global renter identity with many leases across orgs; (B) org-scoped renter accounts linked by email/phone; (C) hybrid global identity + per-org membership with explicit org switching

### Takeaway
Model **C** is the only one that delivers both the consumer UX renters expect and the isolation property multi-tenant security guidance requires; model A is workable only with rigorous data-layer scoping; model B is the safest but matches the least-liked vendor UX (AppFolio's unmergeable per-company accounts).

### Cited Findings (basis for the comparison)
- WorkOS: in a multi-tenant app the session must answer "which tenant is this user acting as right now?" on every request; the two patterns are session-per-org vs identity-scoped session + active org; org claim must be signed; the dominant failure is a missing tenant filter in the query layer — [WorkOS](https://workos.com/blog/multi-tenant-session-management)
- syntaqx: recommended model is `identities` (global) + `users` (per tenant, `UNIQUE (tenant_id, identity_id)`) + per-tenant roles/grants + derived access from `lease_members.valid_during`; "one login identity, a separate user in each tenant, and a tenant picker at sign-in" — [syntaqx: Platform Architecture](https://www.syntaqx.com/books/property-tech/platform-architecture)
- AppFolio demonstrates model B in production: separate accounts per company, cannot be merged across companies, manager controls deletion — [AppFolio Help](https://www.appfolio.com/help/online-portal); [Next Step PM](https://nextsteppm.com/appfolio-overview-and-help/)
- Yardi CRM IQ demonstrates the staff-side value of model A/C: "one record for every renter across your portfolio" including prior-tenancy balances — [Yardi CRM IQ](https://www.yardi.com/product/crm-iq/)
- Buildium demonstrates that tenant data does not move automatically when a property changes managers — [Buildium Help](https://help.buildium.com/hc/s/article/Splitting-a-Buildium-account-1557493001722)
- Laravel tooling exists for both subdomain-based tenant identification (`tenancyforlaravel` v4, `PreventAccessFromUnwantedDomains`) and single-DB middleware/global-scope/trait scoping — [Tenancy for Laravel v4](https://v4.tenancyforlaravel.com/getting-started); [saas-laravel](https://saas-laravel.com/blog/laravel-multi-tenancy-subdomains.html); [Sandeep Pant, Medium](https://sandeeppant.medium.com/multi-tenancy-in-laravel-without-the-magic-a-middleware-a-global-scope-and-a-trait-ba5bc3f6123a)

### Inferences (design options and trade-offs — synthesized, not vendor-verified)

**A. One global renter identity; leases point to organizations (stated current Zoniq model)**
- *Security (weakest):* a single credential reaches every organization. Any query that forgets `organization_id` leaks across orgs — exactly the "missing WHERE clause" failure described by WorkOS. A stolen session is a key to all tenants. Mitigations required: Eloquent global scopes on every tenant-owned model, a tenant-aware query wrapper that makes the context impossible to omit, per-org session/claim scoping, and automated cross-org isolation tests.
- *UX (best):* one login shows all leases; no org switcher; closest to the "one identity across the resident's life" ideal and to consumer resume expectations.
- *Migration (lowest from current state):* add `organization_id` to leases and every dependent table, introduce scopes and tests; no new identity tables. Risk: retrofitting scopes late is where leaks are introduced.

**B. Org-scoped renter accounts linked by email/phone**
- *Security (strongest):* separate identities per org mean there is no cross-org session to leak; matches AppFolio's observable model. Email/phone linkage should be a *matching hint*, not an automatic merge key, because email addresses are reused and shared.
- *UX (worst):* renter re-registers at each company; cannot combine accounts across companies (AppFolio's explicit rule); old lease history stays in the old org's silo and is lost from the renter's view when access ends.
- *Migration (medium–high):* must duplicate person rows per org, add a `renter_links` table keyed by verified email/phone, decide conflict resolution, and handle duplicate documents. Verification burden (email/phone proof) becomes a support cost.

**C. Hybrid: global identity + per-org membership + explicit org switching (recommended)**
- *Security (strong, if implemented properly):* follow WorkOS Pattern 2 — identity-scoped refresh token in `HttpOnly` cookie, short-lived access token with signed `org_id` re-minted on switch, per-device rotation with reuse detection, regenerate session ID at switch, per-org timeout/TTL, tenant filter enforced at data layer with RLS or a mandatory scope, plus cross-tenant regression tests. Use a tenant picker at sign-in (syntaqx).
- *UX (good):* one login, org switcher; old leases remain visible only within the org that owns them; can add a separate "my rental record" view that aggregates *only* data the renter is authorized to see (documents they downloaded, a portable resume) rather than raw cross-org ledgers.
- *Migration (highest):* introduce `identities`, `organizations`, `organization_memberships` (with role + `valid_during`), and `lease_members`; backfill one membership per (renter, org); re-key sessions; decide the default active org; keep the former org's records read-only when a lease ends (syntaqx's manager-change rule).
- *Laravel mapping:* `Organization` + `belongsToMany` membership pivot;Tenant-aware middleware/global scope (`organization_id`) on all tenant models; `InitializeTenancyByDomainOrSubdomain` if per-org subdomains are wanted; store `active_organization_id` server-side in the session, never trust a request header; gate every lease/document query through the membership + date window.

### Gaps
- The coordinator's description of Zoniq's current model (A) was taken as given; no application code or schema was inspected, as required by the task constraints.
- No cost/effort estimates for migrating between these models were found in public sources; trade-offs above are architectural judgment, not measured data.
- No vendor publishes a renter-facing org switcher; the "tenant picker at sign-in" is an architecture recommendation from a secondary source, not an observed vendor feature.
