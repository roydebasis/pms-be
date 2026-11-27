# Renter Portal Security, Authorization, Privacy & Compliance Across Multiple Organizations

Scope note: These are research notes for a report writer. Findings marked **Cited Findings** are sourced (primary OWASP/Laravel/vendor/regulator pages preferred); **Inferences** are my reasoning applied to Zoniq's current design; **Gaps** flag what could not be verified. I inspected only `config/auth.php` and model docblocks locally (cited as local paths), not the full codebase. I did not write application code.

Local design context (verified from files): Zoniq has a dedicated `tenant` session guard backed by a separate `tenants` Eloquent provider/`Tenant` model and a separate `tenant_password_reset_tokens` broker, while staff use `web`/`users` ([config/auth.php](D:/Projects/HERD/zoniq/config/auth.php)). The `Tenant` model docblock states a tenant can hold leases with multiple organizations and that authorization is intended to be "checks against `$lease->tenants`, not a roles system," authenticated on the separate `tenant` guard ([Tenant.php](D:/Projects/HERD/zoniq/app/models/Tenant.php)); `Lease` has `belongsToMany(Tenant, 'lease_tenants')->withPivot('is_primary')` ([Lease.php](D:/Projects/HERD/zoniq/app/models/Lease.php)). `Role` carries `organization_id` and `guard_name` ([Role.php](D:/Projects/HERD/zoniq/app/models/Role.php)).

---

## Q1. How do systems authenticate renters (separate guard/user type, email verification, magic links, MFA, passwordless), and what are the pitfalls of a shared users table?

### Takeaway
Use a dedicated renter identity surface (separate guard + provider + authenticatable model, as Zoniq does) with verified email and strong credentials — ideally MFA or passwordless/passkeys — and keep it strictly separate from staff/internal authentication. Separation solves credential/session confusion but does not by itself authorize any data access.

### Cited Findings
- Laravel defines "guards" (how users are authenticated per request) and "providers" (how users are retrieved); a guard can use a completely separate authenticatable model/table, and Laravel explicitly supports `Auth::guard('admin')->login($user)` and `->middleware('auth:admin')` for separate application areas — the mechanism Zoniq's `tenant` guard uses — [Laravel 13 authentication](https://laravel.com/docs/13.x/authentication); [Zoniq config/auth.php](D:/Projects/HERD/zoniq/config/auth.php).
- OWASP: "Do NOT use the same authentication solution (e.g. IDP/AD) used internally for unsecured access (e.g., public access/DMZ)" and "Do NOT allow login with sensitive accounts ... to any front-end user interface" — directly supports a separate renter vs staff identity — [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
- OWASP: "Users should be permitted to use their email address as a username, provided the email is verified during sign-up" — [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
- OWASP: MFA is "by far the best defense against the majority of password-related attacks," with Microsoft analysis cited that it would stop 99.9% of account compromises; implement wherever possible — [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html); see also [OWASP Multifactor Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multifactor_Authentication_Cheat_Sheet.html).
- OWASP passwordless guidance: OAuth 2.0/2.1 for delegated API access, OIDC for authentication/SSO (validate `iss`, `aud`, signature, `exp`); FIDO2/WebAuthn/passkeys are phishing-resistant, with keys often hardware-backed — but "relying parties should not assume that keys are hardware-backed and non-exportable unless this is verified" — [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
- OWASP: use generic error messages for login, password recovery and account creation to prevent user enumeration, and avoid timing discrepancies (e.g. "quick exit" leaks account existence); throttle logins and bind the failed-attempt counter to the account rather than only the IP; CAPTCHA is defense-in-depth; use breached-password blocklists; minimum 8 chars with MFA / 15 without, maximum at least 64 — [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
- OWASP: require re-authentication for sensitive features (password/email change, sensitive transactions) and after risk events (password reset, new device); invalidate sessions and rotate tokens after re-authentication — [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
- Laravel: regenerate the session on successful login to prevent session fixation; on logout invalidate the session and regenerate the CSRF token; `Auth::logoutOtherDevices($password)` invalidates a user's sessions "on all guards they were previously authenticated by"; password confirmation middleware gates sensitive routes with a configurable timeout (default 3 hours) — [Laravel 13 authentication](https://laravel.com/docs/13.x/authentication); [Zoniq config/auth.php](D:/Projects/HERD/zoniq/config/auth.php).
- Laravel `temporarySignedRoute()` produces a time-limited signed URL whose expiration is validated — the underpinning for magic-link / one-time-style flows, though Laravel's guarantee is signature + expiry, not single-use — [Laravel URL generation](https://laravel.com/docs/13.x/urls). A search result referenced a Laravel signed-URL expiration advisory (`signatureHasNotExpired` treating an expired URL as non-expiring), so keep the framework patched — [Laravel framework security advisories](https://api.github.com/repos/laravel/framework/security-advisories) (low-confidence snippet; verify against the advisory before citing in final report).

### Inferences
- Zoniq's separate `tenant` guard/provider/broker is consistent with OWASP's "do not share public and internal auth" guidance: a renter's session cookie/remember-token/API token cannot satisfy `auth` (web) middleware, and staff credentials cannot satisfy `auth:tenant`, except where code explicitly cross-authenticates.
- Pitfall of a *shared* `users` table: a single guard misconfiguration, a shared `remember_token`, or a broad API token can let a renter session resolve into a staff authorization context. Separate guards/providers/models remove that class of mistake but create a second: forgetting `auth:tenant` on a portal route, or calling `logoutOtherDevices`/session invalidation globally and disrupting the other surface.
- Email verification is especially important in leasing because lease membership is frequently matched by email; an unverified or changed email could let one person claim another renter's lease (inference — no source directly ties this to property management).
- If magic links are used for renter login, they must be short-lived, single-use, and bound to the renter identity; Laravel's signed URL supplies expiry/signature but single-use requires server-side state (inference).
- One human who is both staff and renter gets two accounts that must be kept in sync on email/password changes (inference).

### Gaps
- No authoritative source directly compares "separate guard vs unified identity" for a renter portal; this is an architectural judgment, not documented doctrine.
- No vendor documentation found on renter-portal MFA/passwordless adoption rates or magic-link implementation details.
- I did not verify whether Zoniq's `tenant` guard actually enforces email verification, MFA, throttling, or password confirmation on portal routes (only `config/auth.php` was read).
- The Laravel signed-URL advisory item came from a search snippet, not a fetched advisory page; treat as unverified.

---

## Q2. How is authorization enforced so a renter sees only data for leases they are attached to — not co-tenants' unrelated records, other units, or other organizations?

### Takeaway
Authorization must be a relationship/attribute check against the authenticated renter's *current* lease memberships, enforced at every request through scoped queries plus Laravel policies/gates, with database RLS as defense-in-depth. Never trust client-supplied organization or lease IDs as proof of access.

### Cited Findings
- OWASP: "Treat client-supplied tenant identifiers as selectors only. Verify that the authenticated principal is authorized to act in the selected tenant"; "Bind tenant context to a server-verified identity and current tenant membership or service authorization"; verify tenant context against authenticated identity, and do not let downstream components replace verified context with unverified input — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).
- OWASP: for each tenant-scoped resource, verify the principal can act in the resource's tenant; include tenant scope in the lookup/policy (a composite `tenant_id + resource_id` key is one option, not a universal requirement); enforce authorization at a boundary traversed by every tenant-owned access path; opaque/random identifiers are defense-in-depth against enumeration, not authorization — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).
- OWASP IDOR: the three ingredients are object, reference, and a missing object-level check; prefer scoped lookups (`@current_user.projects.find(params[:id])`) over global lookups (`Project.find`); post-fetch ownership checks; if resource existence is sensitive, map both not-found and forbidden to the same 404; verify permission on *every* access including read/create/update/delete/export — [OWASP IDOR Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html).
- OWASP: deny by default; validate permissions on every request via global/middleware configuration; prefer ABAC/ReBAC over RBAC for fine-grained object-level and multi-tenant/cross-organization decisions (RBAC is "poorly suited" to distinct organizations needing the same protected resources); enforce server-side, never client-side; exit safely on denial; log access-control failures — [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).
- OWASP: enforce authorization checks on static resources too; secure cloud storage with vendor configuration; "when possible, protect static resources using the same access control logic ... used to secure other application resources" — [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).
- OWASP RLS/DB isolation: choose boundary by requirement; for PostgreSQL shared tables, never serve tenant requests through a superuser or `BYPASSRLS` role; scope tenant context with `SET LOCAL`/`set_config(..., true)` per transaction, re-establish every transaction, fail closed if context missing; ORM-level filtering is defense-in-depth only (does not cover raw SQL, bulk writes, or all relationship loads); test the authorization matrix, discover policy coverage via `pg_class.relrowsecurity`/`pg_policies`, assert the deployed request role, and exercise connection reuse — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html); database-layer RLS also described by [Microsoft Azure SQL multitenant patterns](https://learn.microsoft.com/en-us/azure/azure-sql/database/saas-tenancy-app-design-patterns?view=azuresql).
- Laravel: policies group authorization around a model; method receives the authenticated user and model, e.g. `return $user->id === $post->user_id;`; `Gate::authorize()` throws `AuthorizationException` → 403; `Response::denyAsNotFound()` / `denyWithStatus(404)` hide existence; `can:update,post` middleware; policy `before()` for admins; gates/policies return `false` for guests by default; extra context can be passed to policy methods — [Laravel 13 authorization](https://laravel.com/docs/13.x/authorization).
- Spatie: `laravel-permission` "teams" mode scopes roles/permissions to a team via `team_id` (`setPermissionsTeamId($teamId)`), and the same role name can exist on different teams — [Spatie teams & permissions](https://spatie.be/docs/laravel-permission/v8/basic-usage/teams-permissions). Zoniq's `Role` has `organization_id` + `guard_name` ([Role.php](D:/Projects/HERD/zoniq/app/models/Role.php)), but the `Tenant` docblock says renter authorization is not a roles system ([Tenant.php](D:/Projects/HERD/zoniq/app/models/Tenant.php)).

### Inferences
- For Zoniq, the natural enforcement is a `LeasePolicy@view` of the form "does the authenticated `tenant` have a row in `lease_tenants` for this lease?" plus scoped queries for every invoice/document/payment lookup (e.g. start from the renter's leases, not from a raw model ID). Organization scope follows transitively through the lease, so "other units in the property" and "other organizations" are excluded by the same membership predicate.
- A single renter with leases in organizations A and B should see the union of exactly those leases — not a single "active organization" selected from a header. Any design that caches one `team_id`/org context is dangerous for this user population.
- RLS would be a strong defense-in-depth layer but the OWASP guidance is PostgreSQL-specific; whether Zoniq's database supports it was not verified.
- Guards answer "who is calling," not "what may they see." Using guard name (`tenant` vs `web`) as an authorization decision would be a category error; the lease-membership relationship must be the source of truth.

### Gaps
- No source directly addresses "co-tenant must not see other units in the same property"; this is covered only by general IDOR/least-privilege principles.
- RLS feasibility depends on Zoniq's actual DBMS, which I did not inspect.
- No vendor doc describing concrete Laravel policy implementations for lease portals.
- I did not confirm whether Zoniq's controller/query layer is actually scoped or uses global `find()` lookups.

---

## Q3. Standard treatment of co-tenants — whole lease's billing, or only their share?

### Takeaway
Vendors commonly give every co-tenant on a lease visibility into the *shared* ledger/statements while keeping payment actions personal; no source found mandates that a renter see only their proportional share, so this is a product/legal decision rather than a security rule.

### Cited Findings
- Buildium: "If there are multiple tenants on a lease or association owners on an ownership account, each will see the same shared ledger details while retaining the ability to make their own, personal payment" — [Buildium resident portal support](https://support.buildium.com/hc/en-us/articles/200690438).
- Buildium resident portal lets tenants "pay rent, submit maintenance requests, view lease documents, and communicate directly with property managers" — [Buildium tenant portal definition](https://buildium.com/dictionary/tenant-portal).
- Rentec Direct markets a feature "Co-renters Now Have Access to the Tenant Portal" letting co-renters "pay rent, submit maintenance requests, review statements, and receive notices" — [Rentec Direct blog](https://www.rentecdirect.com/blog/co-renter-tenant-portal/) (full page fetch returned 403; this is from the search snippet only).
- CCPA "personal information" is defined to include information that "relates to, or could reasonably be linked with you or your household," relevant when a lease record contains co-tenants' data — [California AG CCPA](https://oag.ca.gov/privacy/ccpa).

### Inferences
- "Shared ledger, personal payment" is a workable default: all co-tenants can see the full lease balance/transactions, but each pays from their own account. If Zoniq instead wants per-share visibility, that requires an explicit allocation data model and ABAC-style policy; OWASP notes ABAC/ReBAC can express such fine-grained rules ([OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)).
- Regardless of billing visibility, co-tenants' *personal* fields (email, phone, SSN, payment methods) and notices addressed to a specific co-tenant should be masked/excluded — an inference from data-minimization principles, not a cited vendor rule.

### Gaps
- No source states whether a co-tenant can see another co-tenant's personal profile/PII or documents addressed only to them.
- No legal authority found on whether a co-tenant is entitled to the full lease billing record.
- Rentec full article could not be fetched (403); citation relies on a search snippet.

---

## Q4. How are downloadable lease agreements, addenda and invoices protected?

### Takeaway
Keep documents in private/non-public storage, authorize the exact user/org/lease/object *before* issuing a download, and serve only short-lived scoped signed URLs with access logging. Public bucket URLs should be avoided; no authoritative watermarking requirement was found.

### Cited Findings
- OWASP file/blob isolation: classify objects as global/tenant-scoped/user-scoped; partition with a tenant-aware object key, bucket, account, or enforceable storage policy — "Object naming or prefixes alone are not authorization boundaries"; validate tenant identifiers and object paths (reject absolute paths, `..` traversal, separator tricks); "Authorize the exact tenant, object, and operation before you upload or download an object, delete it, or generate a signed URL"; verify ownership; "Restrict signed URLs to the required object and operation, with an appropriate expiration and revocation model"; "The tenant identifier does not need to appear in the URL when authorization happened before signing"; use exact prefix boundaries (`tenants/acme/` not `tenants/acme`) on deletion; account for versions/replicas/backups; use tenant-specific encryption keys when required — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).
- OWASP: apply access control policies to static resources and lock down cloud storage via provider configuration (AWS/GCP/Azure guidance linked); reuse the same access-control logic where possible — [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).
- Laravel `temporarySignedRoute()` generates a signed URL that expires after a specified time and validates the expiration timestamp on validation — [Laravel URL generation](https://laravel.com/docs/13.x/urls); [Laravel signed routes tutorial](https://laravel-news.com/signed-routes).
- A public search snippet described a Laravel framework security advisory where expiry validation could treat an expired temporary signed URL as non-expiring, reinforcing that framework patch level matters — [Laravel framework security advisories](https://api.github.com/repos/laravel/framework/security-advisories) (unverified snippet).

### Inferences
- For Zoniq: store lease/addenda/invoice files on a private disk with keys namespaced by organization and lease; a download route must run the lease-membership policy first, then issue a `temporarySignedRoute` (or `Storage::temporaryUrl` for S3) with a short TTL; never expose a raw public bucket URL.
- Because one renter spans multiple organizations, the signed URL must be authorized against the specific lease/org at generation time. If immediate revocation on lease closure is required, also validate membership at *serve* time, not only at signing, or keep TTLs very short — otherwise an already-issued link outlives the access.
- Log each document access with document ID, renter ID, lease ID, org ID, timestamp, IP, and outcome (see Q5).

### Gaps
- No authoritative source found on watermarking of tenant documents, its effectiveness, or any requirement to watermark.
- No specific audit-retention period for document-access events (only general logging guidance, see Q5).
- I did not verify Zoniq's storage disk configuration or whether any documents are currently publicly reachable.
- The Laravel signed-URL advisory remains unverified from a primary advisory page.

---

## Q5. Audit/logging expected for document access and payments, and GDPR/CCPA/Fair Housing/tenant-privacy requirements for access to and correction of own data?

### Takeaway
Emit append-only, tenant/org-scoped audit events with an authenticated actor for every sensitive document access and payment, and exclude secrets. GDPR and CCPA give tenants rights to obtain and correct their own personal data; a self-service portal helps but does not replace a formal DSAR process. No source tied Fair Housing law to data-access rights.

### Cited Findings
- OWASP multi-tenant logging: include server-verified tenant context and authenticated actor in tenant-scoped security/audit events; a centralized audit store is acceptable if read access enforces tenant scope; distinguish tenant audit readers from platform auditors (tenant admin rights must not grant platform-wide audit access); enforce append-only via DB permissions or WORM; use tamper-evident mechanisms; monitor/alert on denied cross-tenant attempts and control failures; explicitly exclude secrets and minimize sensitive data; apply per-class retention policy — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).
- OWASP: logging is a key detective control; use consistent parseable formats, right-sized volume, synchronized clocks, and centralized/SIEM collection — [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html). OWASP Authentication: log all authentication failures, password failures, and account lockouts — [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
- CCPA (official California AG, updated Aug 2026): rights to **know** (categories/specific pieces, sources, purposes, third parties; up to twice/year free), **delete**, **opt out of sale/sharing**, **correct inaccurate personal information**, **limit use of sensitive personal information**, and **non-discrimination**; sensitive PI includes SSN, financial account/credentials, precise geolocation; public real estate/property records are excluded from "personal information"; requests must be verifiable, cannot require account creation, and generally require a 45-day response (extendable +45); employment/B2B exemptions expired 31 Dec 2022 — [California AG CCPA](https://oag.ca.gov/privacy/ccpa).
- California tenants/housing: California residents have CCPA protections, explicitly including the ability to opt out of commercial sale/sharing of their data — [Privacy Rights Clearinghouse, Housing](https://privacyrights.org/housing). Numerous landlord/property firms publish CCPA notices describing access and deletion request channels — e.g. [Abbey Pointe / Asset Living CCPA notice](https://abbeypointeapartments.com/ccpa) (illustrative, lower authority).
- GDPR (secondary sources): landlords/brokers must observe purpose limitation, data minimization, and data-subject rights of access and erasure — [MTR Legal](https://mtrlegal.com/en/broker-obligations-regarding-data-protection-and-use-of-tenant-data-and-photos). Under UK GDPR/Data Protection Act 2018 a tenant can make a subject access request to a landlord or letting agent for the personal data held — [Support for Tenants](https://supportfortenants.co.uk/help-centre/data-subject-access-request-landlord). GDPR Art. 12(3) imposes a one-month response deadline (extendable by two months); a real-estate agency's appeal failed after ignoring an access request for ~5 years — [The DPO](https://thedpo.eu/en/decisions/9b493678-00f6-4063-af38-9056921395d8).

### Inferences
- A reasonable audit event schema: `{actor_tenant_id, organization_id, lease_id, action(VIEW/DOWNLOAD/PAY), object_id, timestamp, ip/user_agent, outcome}`. Make the store append-only and restrict audit reads so a renter or a single-org property admin cannot read platform-wide logs.
- A self-service portal can satisfy the "give the tenant their own lease/billing data" aspect of GDPR/CCPA access rights, but formal DSAR intake, identity verification, deadlines, and a correction workflow are still needed; "read-only portal" does not satisfy the right to *correct* inaccurate data.
- Because a renter's data is spread across multiple organizations in Zoniq, an access/correction request must aggregate all organizations where the renter holds (or held) leases; per-org portal fragmentation risks an incomplete response.
- Payments are financial/sensitive actions; OWASP's re-authentication/step-up guidance for sensitive transactions and authentication failure logging applies ([OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)).

### Gaps
- No primary GDPR/EDPB/ICO text was fetched; GDPR findings rely on secondary legal/advice sites.
- No source found linking **Fair Housing** law to tenant data access or correction; Fair Housing appears concerned with discrimination rather than data rights — treated as out of scope, but not verified by a citation.
- No authoritative retention period for document-access/payment audit logs in this context.
- No vendor security page detailing exactly what tenant-portal payment events are logged.

---

## Q6. Revoking access to organization A when the renter still has an active lease with organization B

### Takeaway
Revoke at the *relationship* level (the lease/org membership) derived from current state, not by disabling the renter identity or globally killing sessions; ensure queries, caches, and signed URLs reflect current membership so the valid lease in B keeps working.

### Cited Findings
- OWASP offboarding: put the tenant into a state that rejects new operations, then "revoke all active sessions, API keys, and other tenant-scoped credentials"; apply retention/deletion; "Maintain an audit trail of provisioning and deprovisioning, including failed and partial operations" — this is tenant-level, and the lesson for per-org revocation is to revoke only the scoped credentials/membership — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).
- OWASP: bind tenant context to "current tenant membership"; when delayed/consumer execution occurs, "re-check time-sensitive membership or permission when ... the original decision [could be] stale"; on backup restore, "reapply current access and retention rules; a backup can contain old memberships or data that should no longer be accessible" — supports deriving access from current state rather than a persisted grant — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).
- OWASP: periodically review permissions for "privilege creep"; note "it is easier to grant users additional permissions rather than to take away some they previously enjoyed" — [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).
- Spatie teams mode scopes roles to `team_id`, allowing role changes in one team without directly changing another; Zoniq's `Role` includes `organization_id`/`guard_name` but renter auth is stated not to use a roles system — [Spatie teams & permissions](https://spatie.be/docs/laravel-permission/v8/basic-usage/teams-permissions); [Role.php](D:/Projects/HERD/zoniq/app/models/Role.php); [Tenant.php](D:/Projects/HERD/zoniq/app/models/Tenant.php).
- Laravel `Auth::logoutOtherDevices()` invalidates a user's sessions "on all guards they were previously authenticated by" — a blunt instrument that would break the still-valid session if misused for per-org revocation — [Laravel 13 authentication](https://laravel.com/docs/13.x/authentication).

### Inferences
- For Zoniq: closing a lease in org A should flip that lease/membership to an ended state and have every authorization query filter on "active membership for this lease and org." Do **not** delete/disable the `Tenant` identity, do not revoke all sessions, and do not clear all cached permissions globally — that would break org B.
- Any cached per-renter authorization/permission data must be invalidated for the specific renter+org pair; signed document URLs issued for org A remain valid until expiry, so use short TTLs and/or membership validation at serve time if instant revocation is required.
- Audit the closure/revocation event with actor, org, lease, and reason (OWASP deprovisioning audit guidance).

### Gaps
- No framework/vendor doc specifically addresses partial per-organization access revocation for a single identity; the guidance here is inferred from membership-based access and offboarding principles.
- I did not verify whether `lease_tenants` has a status/end-date column — grep only showed `is_primary` and timestamps ([Lease.php](D:/Projects/HERD/zoniq/app/models/Lease.php)). If not, there is no way to represent "ended but retained" access, which is a design gap to flag.

---

## Q7. Laravel 13: separate `tenant` guard/provider/model (current Zoniq design) vs unified identity, and the specific checks/negative tests needed

### Takeaway
Keeping a separate renter guard/provider/model is defensible and aligns with OWASP's public-vs-internal separation guidance, but it only solves authentication. Authorization must be independent, relationship-based, and proven with an actor–resource–action test matrix and explicit negative tests wired into CI.

### Cited Findings
- Zoniq currently uses `web`→`users` and `tenant`→`tenants`/`Tenant` with a separate password broker ([config/auth.php](D:/Projects/HERD/zoniq/config/auth.php)); the `Tenant` docblock confirms multi-organization leases and lease-membership-based authorization rather than roles ([Tenant.php](D:/Projects/HERD/zoniq/app/models/Tenant.php)).
- Laravel supports custom/multiple guards and providers, separate authenticatable models/tables, `Auth::guard('tenant')`, `auth:tenant` middleware, and session regeneration/login/logout controls — [Laravel 13 authentication](https://laravel.com/docs/13.x/authentication).
- Laravel policies/gates, `Gate::authorize`, `can:` middleware, `Response::denyAsNotFound()`, policy `before()`, and guest-returns-false default provide the enforcement primitives — [Laravel 13 authorization](https://laravel.com/docs/13.x/authorization).
- OWASP authorization regression testing: define an **Actor–Resource–Action** matrix in a machine-readable fixture; implement "Multi-User Replay" horizontal IDOR tests (User A's resource accessed by User B → 403/404, never 200), "Role Demotion Check" vertical tests, and a "Cross-Tenant Boundary Test" (two tenants, assert zero leaked records from the other); use OpenAPI `securitySchemes`/scopes; gate PRs on the authz suite in CI; support cheap session switching; flag anomalous 401/403 volumes in lower environments — [OWASP Authorization Regression Testing Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Regression_Testing_Cheat_Sheet.html).
- OWASP IDOR verification: create Users A and B with owned objects, attempt cross-access, verify denial "regardless of whether the object identifier is predictable or unguessable," for all operations including read/update/delete/export — [OWASP IDOR Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html).
- OWASP multi-tenant isolation verification: test the auth matrix through the deployed role/connection/pooling path, discover policy coverage from the schema, assert the request role cannot bypass RLS, and exercise connection reuse — [OWASP Multi-Tenant Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html).

### Inferences
**Evaluation of separate guard vs unified identity (inference, not sourced):**
- *Pros of separate:* credential/session/token isolation between renters and staff; separate password-reset broker; clear audit of which surface was used; easier to apply portal-specific throttling/MFA; matches OWASP's "don't share public and internal auth."
- *Cons/risks of separate:* two identities for one human requiring sync; `logoutOtherDevices` and session invalidation cross guards; more middleware surface to misconfigure (a missing `auth:tenant` exposes routes to guests); Spatie `guard_name` must match the guard or role checks silently fail — though Zoniq's renter path deliberately avoids roles.
- *Unified identity alternative:* simpler, one table/guard, but mixes staff and renter privilege in one session/password broker, contrary to OWASP's separation advice; would need careful claim/attribute-based authorization to compensate. Recommendation (inference): retain the separate guard for authentication but make lease membership the single authorization source of truth, independent of guard name.

**Specific negative tests to require (derived from cited OWASP patterns + Laravel primitives):**
1. Renter A with a lease in org A cannot read/update/delete/export Renter B's lease, invoice, or document in the **same** org (horizontal IDOR) — expect 403/404, never 200 ([IDOR CS](https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html)).
2. Renter with leases only in org A cannot access any record whose organization differs, even with guessed/sequential IDs (cross-tenant boundary; zero leaked identifiers) ([Authorization Regression Testing CS](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Regression_Testing_Cheat_Sheet.html)).
3. Renter cannot see a different unit/lease in the same property (scoped lookup, not global `find`).
4. Co-tenant case: assert the product decision explicitly — both "shared ledger visible" and "personal payment data hidden" should be tested as separate expectations ([Buildium](https://support.buildium.com/hc/en-us/articles/200690438)).
5. Closed lease in org A → deny; active lease in org B → still succeeds; no 500/global logout ([OWASP Multi-Tenant CS](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html)).
6. Signed document URL: expired/tampered URL rejected; URL issued before closure either denied at serve time or expires quickly ([Laravel URLs](https://laravel.com/docs/13.x/urls)).
7. Guard isolation: web/staff credentials cannot authenticate `auth:tenant` routes and vice versa; `Auth::guard('tenant')` must not resolve a `User`; guest requests denied by default ([Laravel auth](https://laravel.com/docs/13.x/authentication); [Laravel authorization](https://laravel.com/docs/13.x/authorization)).
8. Sensitive actions (download, payment, email/password change) require recent password confirmation / step-up; failed logins and lockouts are logged ([OWASP Authentication CS](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)).
9. Mass-assignment/ID tampering: renter cannot set `organization_id`, `lease_id`, or user/tenant IDs on create/update (standard Laravel/OWASP mass-assignment concern — not independently fetched, treat as practice).
10. Wire the above into a blocking CI authz suite with session switching between renter/staff and an actor–resource–action matrix covering every portal endpoint ([Authorization Regression Testing CS](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Regression_Testing_Cheat_Sheet.html)).

### Gaps
- No source directly compares separate vs unified Laravel identity for this scenario; evaluation is reasoned inference.
- I did not inspect Zoniq's routes/controllers/policies/tests, so I cannot confirm which of these checks already exist.
- Spatie `guard_name` behavior for renter roles was not verified against Zoniq's actual role assignments (the model docblock says renters are not role-based).
- Test patterns 9 is based on general practice, not a fetched primary source in this session.
