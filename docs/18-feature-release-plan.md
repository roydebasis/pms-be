# 18 — Feature-wise Release Plan & Confirmation Gates

> **Status: planning document. No application code is written by this document.**
> This is the master delivery plan for the modular-monolith architecture accepted on
> 2026-11-25. It supersedes the generic build order in
> [doc 14 §2](14-roadmap-and-testing.md#2-recommended-build-order) and replaces the
> 8-phase sequence in [doc 17 §10](17-renter-architecture-assessment-and-plan.md)
> with independently releasable features.
>
> **Hard rule: a feature must not be started until the product owner explicitly
> confirms that feature.** Confirmation of a release does not confirm its features.

---

## 1. Purpose and reading order

1. [doc 13](13-gaps-and-open-questions.md) — all decisions DQ-01…DQ-45 (accepted) and defects.
2. [doc 17](17-renter-architecture-assessment-and-plan.md) — renter target model and workflows.
3. **This document** — *what* gets built, in what order, with what exit criteria.
4. [doc 19](19-agentic-delivery-workflow.md) — *how* each feature is executed by AI agents.
5. [doc 20](20-api-documentation-contract.md) — *how* the API is documented for frontend agents.

RFC-2119 Must / Should / May apply ([README §4](README.md#4-conventions-used-in-this-suite)).

---

## 2. Accepted architecture decisions (recorded 2026-11-25)

These are **accepted and normative**. They are recorded here so an agent does not
re-litigate them mid-feature.

| ID | Decision | Status | Source |
|----|----------|--------|--------|
| AD-01 | **Modular monolith** with modules `Identity`, `Organization`, `Tenancy`, `Billing`, `Support`, `Platform`, `Expense`, `Reporting`; vertical slices inside each module; a small `Shared/` kernel for cross-cutting primitives only. No microservices, no new top-level folders at repo root. | Accepted; `Expense`/`Reporting` added 2026-11-27 per D-SCOPE-01 | Product owner 2026-11-25/27 |
| AD-02 | **Feature-wise releases** with an explicit confirmation gate before every feature. No multi-feature batch implementation. | Accepted | Product owner 2026-11-25 |
| AD-03 | **Four API surfaces**: staff `/api/v1/*` (`auth:sanctum`), renter `/api/v1/renter/*` (`auth:tenant`), platform `/api/v1/platform/*` (`auth:platform`), webhooks `/api/v1/webhooks/*` (signature-verified, no guard). Tokens must never cross surfaces. | Accepted | Product owner 2026-11-25; DQ-02/CONF-2 |
| AD-04 | Renter authorization is a **policy + reusable query-scope pair** sharing one source of truth derived from `lease_renters`. Both single-record and list endpoints use it; a test asserts parity. No god-object service checking only one record at a time. | Accepted | Product owner 2026-11-25; DQ-04 |
| AD-05 | Platform-admin access is **metadata-only via an explicit projection**. Platform code never receives a `Lease`, `Payment`, `RentCharge` or `OrganizationRenter` model. Separate `platform_admins` identity, `platform` guard and `platform.*` abilities; remove `is_platform_admin` and `Gate::before`. | Accepted | Product owner 2026-11-25; DQ-02 |
| AD-06 | Side effects (notifications, PDFs, SLA timers, invitation expiry) go through **domain events + queued jobs with idempotency keys**; a transactional outbox is used only on money-state transitions. | Accepted | Product owner 2026-11-25; DQ-44 |
| AD-07 | `lease_tenants` → `lease_renters` uses a **backfill** (preserve existing rows), a one-release read-only compatibility view, then removal. No reseeding of demo data as the cutover mechanism. | Accepted | Product owner 2026-11-25; DQ-42 |
| AD-08 | Every feature produces four artifacts: **feature spec, tests, code-review record, API doc update**. A feature is not releasable without all four. | Accepted | Product owner 2026-11-25 |
| AD-09 | Staff multi-company uses an `organization_user` membership pivot and a **server-resolved active organization**; `users.organization_id` is not the authority in the target design. | Accepted | DQ-01; brought forward as R0 |
| AD-10 | Config-driven policies: invitation TTL, access window, signed-URL TTL, invoice schedule, retry backoff and increment lead days live in `config/*.php`, never as literals in actions. | Accepted | DQ-31, DQ-43, DQ-44, doc 15 §10 |
| AD-11 | **`dedoc/scramble`** (free MIT core, dev dependency) generates four OpenAPI 3.1 specs under `docs/api/openapi/`; Laravel Boost stays as the agent-context layer. Markdown endpoint docs remain the narrative. Installed in F-00 after plan approval. | Accepted — user request 2026-11-25; [doc 20 §7](20-api-documentation-contract.md#7-machine-readable-contract-ad-11-resolved) | Product owner; [F-00 plan](features/F-00-plan.md) |
| AD-12 | **BD localization:** default currency `BDT` (ISO 4217, 2 decimals), per-org currency setting; default locale `en`, API dates/money in ISO form with localized UI display; optional config-driven VAT/tax lines; SMS channel seam only (no gateway dependency). Multi-currency in one charge and tax filing remain out of scope. | Accepted 2026-11-27 (D-LOC-01/02/03); [doc 21 §4](21-source-document-coverage-audit.md#4-decision-register) | Product owner |
| AD-13 | **Release 6 approved:** F-24…F-30 plus amendments to F-06, F-12, F-16 and F-17 close the gaps from the source summary document. Sequenced after R5. | Accepted 2026-11-27 (D-SCOPE-01) | Product owner |
| AD-14 | Charge money statuses stay `pending`/`partial`/`paid`/`overdue`/`waived`; invoice send state is a separate `delivery_status` (`not_sent`/`sent`/`failed`). No `draft`/`sent` money status is introduced. | Accepted 2026-11-27 (D-INV-01) | Product owner |
| AD-15 | **Multi-tenancy evolution:** shared database with row-level isolation for now; introduce a `TenantContext` abstraction resolving `{organization_id, connection}` (connection nullable today) so storage can change later. Cross-org reads go through projections/read models. When stronger isolation is required, prefer **PostgreSQL RLS** (or schema-per-tenant) over universal database-per-tenant; dedicated tenant databases only as a hybrid exception for large/residency-constrained orgs. No blanket DB-per-tenant. | Accepted 2026-11-27 (product owner) | Product owner; docs 05 §9, 12 §1 |
| AD-16 | **Sanctum retained** for all first-party API surfaces. No Passport/OAuth2 and no refresh-token requirement in v1: API tokens expire after 7 days and clients re-authenticate. Revisit only for third-party delegated access, an API marketplace, or OAuth2/OIDC compliance. | Accepted 2026-11-27 (product owner) | Product owner; docs 06 §1 |
| AD-17 | **Avatars and logos** are 1:1 nullable path columns on their owning entity (`users`, `tenants`, `organizations`, `platform_admins`), stored on the private disk and exposed through short-lived signed URLs. No public disk and no generic attachment row for avatars. | Accepted 2026-11-29 (product owner) | Product owner; F-34 |
| AD-18 | A **shared private-upload helper** (validate → store → replace cleanup → audit) will be extracted as a separate hardening feature, not bundled into feature work; it must preserve each released feature's observable contract. | Accepted 2026-11-29 (product owner) | Product owner; post-F-34 hardening |
| AD-19 | **Lease documents** use the central `documents` table with a config-driven typed catalogue and `shared` / `staff_only` visibility, supporting many files per lease. Storage and access only — no per-document verification workflow; activation is advisory and never blocked by missing types. | Accepted 2026-11-29 (product owner) | Product owner; F-33 |

---

## 3. Release map

| Release | Theme | Features | Release exit |
|---------|-------|----------|--------------|
| **R0** | Foundations & architecture reset | F-00…F-03 | Three guards active, server-resolved active org, module boundaries in place, baseline suite green |
| **R1** | Core management APIs | F-04…F-06 | Org/property/unit/lease/staff/role APIs follow one envelope and one authz pattern |
| **R2** | Tenancy & renter identity | F-07…F-11 | One global identity, per-org profiles, effective-dated memberships, secure invitations |
| **R3** | Billing & rent | F-12…F-16 | Charges, payments, Stripe, increments and invoice delivery are idempotent and auditable |
| **R4** | Renter self-service portal | F-17…F-20 | A renter can see and act on all authorized tenancies in one account |
| **R5** | Support, notifications, hardening | F-21…F-23 | Support access time-boxed, docs/ERD synced, CI and performance baselines set |
| **R6** | Expenses, reporting & localization (added 2026-11-27) | F-24…F-30 | Expenses and receipts tracked, reports/CSV exports available, BD defaults and document categories in place |
| **R7** | Uploads, shared primitives & auth (added 2026-11-29) | F-31…F-38 | SSLCommerz, occupant documents, typed lease documents, avatars/logos, shared private-upload helper, staff dashboard summary, renter/platform login and date-boundary isolation fix |

Dependencies flow forward only. A feature **must not** be started if a feature it
depends on is not released; the agent must stop and report the blocked dependency.

---

## 4. Feature cards

Each card is the confirmation unit. The prompt used to start a feature must quote
its ID, goal, scope and exit criteria verbatim from this document.

### R0 — Foundations

#### F-00 — Module skeleton & shared kernel
- **Goal:** establish AD-01 structure without changing behaviour.
- **Depends on:** none.
- **Refs:** AD-01, doc 12.
- **In scope:** `app/Modules/{Identity,Organization,Tenancy,Billing,Support,Platform}`, `app/Shared/{ApiResponse,Clock,Money,Tenancy,Authorization}`, four route files, `config/{renter,billing}.php` skeletons. Move existing code only when a module is touched by another feature.
- **Out of scope:** new behaviour, schema changes, renter logic.
- **Tests:** existing suite green after move; no new behavioural tests required, but a structure/convention test must assert every tenant-scoped model uses the shared scope trait.
- **API docs:** no endpoint changes; update doc 20 surface table if paths change.
- **Exit:** full suite green, Pint clean, autoload regenerated, doc README map updated.
- **Gate:** **DO NOT START until user confirms F-00.**

#### F-01 — Platform identity & explicit abilities
- **Goal:** replace the `is_platform_admin` bypass with a separate, audited platform identity (AD-05, DQ-02).
- **Depends on:** F-00.
- **Refs:** AD-05, DQ-02, doc 5, doc 6, doc 13 §5.
- **In scope:** `platform_admins` migration/model/factory, `platform` guard/provider, `PlatformAdmin` abilities (`platform.organizations.view`, `platform.plans.manage`, `platform.support.grant`, …), `SupportGrant` model, `AuthenticatePlatform` middleware, `/api/v1/platform/*` route file, removal of `Gate::before` and `users.is_platform_admin`, audit-log plumbing for platform actions. **AD-15:** platform admin accounts and organizations/plan metadata are the logical control plane; platform code never selects a `TenantContext` and never touches tenant-scoped tables directly.
- **Out of scope:** platform endpoints' business behaviour (F-04), support ticket workflows (F-21), control-plane/tenant database splitting.
- **Tests:** no staff token can call a platform endpoint; no platform token can call staff or renter endpoints; a platform admin cannot read a lease/payment through any resource; revoked grant denies immediately; every platform ability check is audited.
- **API docs:** doc 20 surface table + platform envelope section.
- **Exit:** described tests green; no `Gate::before` or `is_platform_admin` references remain; full suite green.
- **Gate:** **DO NOT START until user confirms F-01.**

#### F-02 — Staff multi-company membership & active organization
- **Goal:** one staff login can act in several organizations with a server-resolved active org (AD-09, DQ-01).
- **Depends on:** F-00 (F-01 recommended but not blocking).
- **Refs:** DQ-01, doc 5, doc 6.
- **In scope:** `organization_user` pivot with role/permission scope, `OrganizationContext` resolver, `ResolveOrganization` middleware, login response carrying available organizations + active org id, explicit `POST /organizations/{org}/activate` (org from route, validated against membership), global scope keyed on resolved context, job context propagation, removal of authority from `users.organization_id`. **AD-15:** the resolver returns a `TenantContext` value with `organizationId` and nullable `connection`; all scopes, policies and jobs read it. The connection is always null today — switching it is a later, localized change.
- **Out of scope:** new staff CRUD screens (F-06), platform support impersonation (F-21), actual database-per-tenant provisioning or connection switching.
- **Tests:** cross-org ID → 404 on every staff endpoint; switching org changes visible rows; a queued job does not inherit the previous request's org; a token without membership gets 404/403 consistently; role lookups use the active org; `TenantContext` exposes the active org and a null connection.
- **API docs:** login payload change + activate endpoint in docs 07/20.
- **Exit:** cross-org matrix green; full suite green; docs 05/06/07 updated.
- **Gate:** **DO NOT START until user confirms F-02.**

#### F-03 — Foundation hardening & CI baseline
- **Goal:** fix remaining scaffold defects and make the test/CI baseline trustworthy.
- **Depends on:** F-00.
- **Refs:** D-29…D-35, D-36…D-41, doc 14 §3.
- **In scope:** correct `PaymentStatus::label()` (D-30); `Organization::creating` slug policy (D-34); `ApiResponse::error()` `errors` default (D-35); replace `CheckPlanStatus` with org-based gating (DQ-03); fix docblocks/README paths (D-31/D-32); factories for Property/Unit/Lease/RentCharge/Payment; missing policies; DB constraints D-36…D-41; CI (Pest + Pint).
  - D-25, D-26, D-27, D-28 are **already fixed** with passing regression tests — record this, do not redo.
- **Out of scope:** feature behaviour owned by F-04…F-23.
- **Tests:** the suites listed in doc 14 §3.2 plus constraint tests; full suite green in CI.
- **API docs:** envelope/error code corrections only.
- **Exit:** CI runs `php artisan test` and `vendor/bin/pint --dirty --format agent`; all green.
- **Gate:** **DO NOT START until user confirms F-03.**

### R1 — Core management APIs

#### F-04 — Organization & plan metadata surface
- **Goal:** platform admins see only whitelisted organization metadata (AD-05, DQ-03).
- **Depends on:** F-01, F-03.
- **In scope:** metadata projection class (e.g. `Platform/ReadModels/OrganizationMetadata`), `/platform/organizations` list/show, `/platform/plans` CRUD, subscription status/trial fields, explicit `platform.*` abilities, no lease/payment/renter fields in any response.
- **Tests:** response schema contains only whitelisted keys; unknown/foreign org id → 404; platform support grant required for write abilities; no model serialization leaks.
- **API docs:** complete endpoint entries with example JSON.
- **Exit:** schema-contract test passes; full suite green.
- **Gate:** **DO NOT START until user confirms F-04.**

#### F-05 — Property, Unit & Lease management
- **Goal:** implement the core resource APIs and policies (D-09, D-21).
- **Depends on:** F-02, F-03.
- **In scope:** `PropertyController`, `UnitController` (shallow nested), `LeaseController` (including terminate and renter attachment via the *current* pivot until F-07), FormRequests, policies, filters/pagination, `ApiResponse` everywhere.
- **Out of scope:** `lease_renters` semantics (F-07), billing (F-12).
- **Tests:** doc 14 suites + two failure paths per endpoint + cross-org 404; no `withoutGlobalScopes()` without an explicit org guard.
- **API docs:** docs 07 §3/§4/§5 rewritten as implemented.
- **Exit:** all endpoints implemented (no stubs); full suite green.
- **Gate:** **DO NOT START until user confirms F-05.**

#### F-06 — Staff users & custom roles
- **Goal:** org-scoped staff lifecycle and custom roles with assigned-permission sets (FR-RBAC).
- **Depends on:** F-02, F-03.
- **In scope:** user invitation/list/create/update/delete endpoints, custom role CRUD, permission validation, system-role deletion guards, assigned-role deletion guards, role assignment scoped to active org. **Amended 2026-11-27:** default templates mapped to the source document's `owner` / `manager` / `accountant` personas and three permission bundles (`view_only`, `edit_financials`, `full_access`) using the existing `landlord` / `property_manager` / `org_admin` permission sets.
- **Tests:** doc 14 `Feature/RoleManagementTest` plus cross-org role assignment rejection; template/bundle permission assertions.
- **API docs:** docs 07 §8 updates.
- **Exit:** role matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-06.**

### R2 — Tenancy & renter identity

#### F-07 — `lease_renters` cutover & backfill
- **Goal:** replace `lease_tenants` with effective-dated, org-scoped memberships (AD-07, DQ-42).
- **Depends on:** F-05.
- **Refs:** doc 17 §4.2/§4.4, DQ-14, D-36.
- **In scope:** `lease_renters` migration, backfill from existing `lease_tenants` rows (derive profile from `(lease.organization_id, tenant_id)`, role from `is_primary`, status from lease status), count/FK verification, read-only `lease_tenants` compatibility view, read/write cutover in code, view and old pivot removal in a later release.
- **Out of scope:** invitations (F-10), access control logic (F-09).
- **Tests:** backfill preserves row counts and foreign keys; one primary per lease (D-36); no dual writes; cutover reads use only `lease_renters`.
- **API docs:** no external contract change; internal data model docs updated (doc 17 §4, doc 4).
- **Exit:** backfill verified against production-shaped fixture; full suite green.
- **Gate:** **DO NOT START until user confirms F-07.**

#### F-08 — Occupants & guarantors
- **Goal:** information-only participants with no account, no invitation and no portal access by default (DQ-45).
- **Depends on:** F-07.
- **In scope:** `lease_occupants` and `lease_guarantors` migrations/models/policies, staff CRUD, optional identity documents via dedicated authorized endpoint, append-only audit, field-level read restrictions (other co-tenants cannot read an occupant's PII).
- **Tests:** NT-31/NT-32 from doc 16; no `tenants` row, token or membership created; document numbers never appear in list responses.
- **API docs:** docs 16 §2.9/§3.10 entries marked implemented.
- **Exit:** privacy and audit tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-08.**

#### F-09 — Renter access control (policy + query scope)
- **Goal:** one authorization predicate for every renter endpoint (AD-04, DQ-04).
- **Depends on:** F-07.
- **Refs:** doc 17 §6.2, doc 15 §7.
- **In scope:** `Tenancy/Access/LeaseVisibility` query scope and matching policy, predicate chain from doc 17 §6.2 (profile → membership → invitation state → access status → effective dates → org integrity), 404-for-unauthorized convention, cache keys including permission version.
- **Out of scope:** invitation flows themselves (F-10/F-11).
- **Tests:** detail/list parity test; closed lease, expired window, revoked membership, cross-tenant, cross-org, voided lease, all → 404; no `find()` followed by a post-hoc check.
- **API docs:** doc 20 authorization section.
- **Exit:** parity and negative matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-09.**

#### F-10 — Renter invitations (staff side + token lifecycle)
- **Goal:** secure, single-use, expiring invitations with no email enumeration (doc 17 §5).
- **Depends on:** F-07, F-08 (for tenancy context), F-09 (for safe context reads).
- **In scope:** `renter_invitations` migration/model, hashed high-entropy tokens, type `new_renter`/`existing_renter`, uniform existence-safe staff response, create/resend/cancel endpoints, expiry scheduler, rate limiting, `renter_audit_logs` append-only model and events.
- **Out of scope:** account creation/association (F-11), renter-side accept/decline UI API (F-11).
- **Tests:** no enumeration in any response or status code; token replay → uniform `INVITATION_INVALID`; expired/cancelled → uniform invalid; resend invalidates old token; cancel only when pending; audit contains no secrets.
- **API docs:** staff invitation endpoints + error codes.
- **Exit:** security matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-10.**

#### F-11 — Registration, verification, association, accept/decline
- **Goal:** complete Workflow A and Workflow B with verification + explicit consent (CONF-5).
- **Depends on:** F-09, F-10.
- **Refs:** doc 17 §5.1/§5.2/§5.3/§5.5, DQ-30, DQ-31, DQ-33, DQ-34.
- **In scope:** `/renter/*` auth surfaces on `auth:tenant`, email verification enforcement, global account creation for new renters, association transaction (profile link + invitation accepted + membership activated + audit), accept/decline, multi-org invitation list, email-change invalidation of pending invites.
- **Out of scope:** portal dashboards (F-17…F-20).
- **Tests:** unverified email never links; no auto-association; token for Org A cannot link Org B; concurrent accepts produce exactly one link; decline leaves no membership; new tenancy appears in existing account; replay → uniform invalid.
- **API docs:** docs 16 §2/§3 renter auth + invitation entries.
- **Exit:** workflow and negative tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-11.**

### R3 — Billing & rent

#### F-12 — Rent charge generation & proration
- **Goal:** idempotent monthly charges with correct proration and historical rates.
- **Depends on:** F-05, F-03.
- **Refs:** D-33, D-38, DQ-06, doc 8.
- **In scope:** `GenerateRentChargeAction` hardening, unique `(lease_id, period_start)` index, generation scheduler skeleton, due-day clamp, rate-at-period-start, late-fee posting job (DQ-08). **Amended 2026-11-27:** staff endpoint for a manual one-off charge with explicit period/due date, same uniqueness and org-scope rules.
- **Tests:** doc 14 `GenerateRentChargeTest`, proration 16/30 → 880.00 for 1650, duplicate guard, historical rate after increment; manual-charge validation and cross-org rejection.
- **API docs:** charge endpoints/statuses.
- **Exit:** charge tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-12.**

#### F-13 — Manual & partial payments, refunds, overpayments
- **Goal:** correct allocation and payer representation (DQ-05, DQ-10, DQ-11).
- **Depends on:** F-12.
- **In scope:** payment allocation action with `DB::transaction` + `lockForUpdate`, polymorphic payer (`paid_by_tenant_id`), partial/paid status transitions, refund as negative allocation row, overpayment as lease credit applied oldest-first, corrected status labels.
- **Tests:** doc 14 `PaymentTest`, cross-org allocation rejected, only succeeded counts, refund never mutates original, overpayment order.
- **API docs:** payment endpoints + state diagram.
- **Exit:** payment tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-13.**

#### F-14 — Stripe intent & webhook
- **Goal:** online payments with verified signatures and replay safety.
- **Depends on:** F-13.
- **In scope:** `POST /payments/intent`, `/webhooks/stripe` route file, signature verification, event idempotency, failed-payment status, no live API calls in tests.
- **Tests:** doc 14 `StripeWebhookTest` — valid signature records once, replay is a no-op, invalid signature → 400, failed event → failed status.
- **API docs:** webhook contract (events, signature header, response codes).
- **Exit:** webhook tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-14.**

#### F-15 — Rent increment proposals & notifications
- **Goal:** early proposal notices and correct approval arithmetic (DQ-43, D-25/D-28).
- **Depends on:** F-12, F-02 (org-scoped role lookup).
- **In scope:** per-lease `rent_increment_proposal_lead_days` (default 7, `0` = due date), optional org default, job trigger `due_date − lead_days <= today`, `effective_from` unchanged, org admin/manager notifications at raise time, tenant notification at effective date, backdated-review clamp (DQ-09), exactly-one-pending-proposal guard.
- **Tests:** doc 14 `RentEffectiveOnTest` and `RentIncrementFlowTest`; run-twice job creates one proposal; override percentage computes from `current_rent`; D-25/D-28 regressions stay green.
- **API docs:** proposal endpoints + notification events.
- **Exit:** increment tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-15.**

#### F-16 — Invoice PDF & scheduled delivery
- **Goal:** configure generation/delivery time and handle failures normatively (DQ-07, DQ-27, DQ-44).
- **Depends on:** F-12, F-15.
- **Refs:** AD-06, AD-10, doc 8 §10, doc 11 N-09.
- **In scope:** org-level schedule (default 1st, 09:00 org timezone), PDF generation and immutable storage, email with PDF + in-app notification, idempotency per `(lease, period)`, 3-attempt retry (15m, 1h), hard bounce stops, final failure flag + admin alerts + manual resend, audit of every outcome. **Amended 2026-11-27:** separate `delivery_status` (`not_sent`/`sent`/`failed`) on each charge; money status is unchanged (AD-14).
- **Tests:** scheduled run twice produces one charge/delivery; retry backoff and attempt cap; hard bounce stops; email failure does not suppress in-app; final failure alerts admins; manual resend works once; delivery_status transitions are correct.
- **API docs:** invoice endpoints + delivery status values.
- **Exit:** delivery matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-16.**

### R4 — Renter self-service portal

#### F-17 — Dashboard & My Rentals
- **Goal:** one account shows all authorized tenancies (FR-RP-06…09, FR-RP-30…37).
- **Depends on:** F-09, F-11, F-07.
- **In scope:** `/renter/dashboard`, `/renter/leases`, `/renter/leases/{lease}` (respecting F-09), invitation list, occupancy/guarantor reads where authorized. **Amended 2026-11-27:** dashboard explicitly returns `rent_collected_this_month`, `outstanding_dues` and `occupancy_rate`.
- **Tests:** closed/future/revoked tenancies hidden; cross-org and cross-tenant IDs → 404; pending invitations visible only to recipient; the three dashboard metrics match ledger/unit calculations.
- **API docs:** complete response schemas for each view.
- **Exit:** isolation matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-17.**

#### F-18 — Rent & payment history views
- **Goal:** renter sees balance, charges and payment history for authorized leases.
- **Depends on:** F-13, F-17.
- **In scope:** `/renter/leases/{lease}/ledger`, `/payments`, outstanding balance formula from doc 15, overpayment credit display, co-tenant PII masking.
- **Tests:** balance formula cases; other co-tenant's personal payment hidden; shared ledger visible.
- **API docs:** ledger schema, money formatting, date formats.
- **Exit:** balance tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-18.**

#### F-19 — Lease documents
- **Goal:** renter can list/download authorized documents with audited access.
- **Depends on:** F-17, F-08 (occupant document restrictions).
- **In scope:** document list, signed URLs with short TTL + recheck, `document_access_logs`, expiry/revocation behaviour, dedicated occupant document endpoint.
- **Tests:** signed URL TTL and post-revocation recheck (DQ-35 in doc 16), no access after membership revocation, access logged with actor/org/lease.
- **API docs:** signed URL contract, TTL config key.
- **Exit:** document security tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-19.**

#### F-20 — Maintenance requests (staff + renter)
- **Goal:** full lifecycle with polymorphic authorship and SLA.
- **Depends on:** F-17, F-02.
- **Refs:** DQ-12, DQ-13, D-20, D-22.
- **In scope:** CRUD, comments/attachments authored by `User` or `Tenant`, assignment, per-user visibility, SLA breach job in wall-clock hours UTC, renter submission scoped to authorized leases.
- **Tests:** doc 14 `MaintenanceTest` plus renter cannot see another lease's requests; author type polymorphic; SLA breach at +N hours.
- **API docs:** maintenance endpoints + state transitions.
- **Exit:** maintenance matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-20.**

### R5 — Support, notifications, hardening

#### F-21 — Support staff & time-boxed grants
- **Goal:** support staff work under platform admins with ticket-bound, revocable access.
- **Depends on:** F-01, F-04.
- **In scope:** `SupportGrant` lifecycle (create from ticket, scope to org/lease, expires_at, revoke), audited grant usage, no standing cross-org access, grant expiry job.
- **Tests:** grant cannot exceed ticket scope; revoke/expiry deny immediately; every use audited; platform token cannot bypass grant.
- **API docs:** grant endpoints + audit events.
- **Exit:** grant matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-21.**

#### F-22 — Notification centre & reminders
- **Goal:** in-app notifications with read state and configured reminders.
- **Depends on:** F-16, F-20.
- **In scope:** notification list/read/unread endpoints for staff and renter surfaces, rent-due and lease-expiry reminders, channels and templates from doc 11.
- **Tests:** per-actor isolation, no cross-org notification ids, read state does not leak.
- **API docs:** notification envelope + event catalogue.
- **Exit:** isolation tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-22.**

#### F-23 — Hardening & release readiness
- **Goal:** constraints, performance and documentation parity.
- **Depends on:** all prior features.
- **In scope:** remaining DB constraints, index/query-count audit, pagination everywhere, drop `lease_tenants` compatibility view (AD-07), update `zoniq_erd.html`, docs 01–17, and API docs; deployment runbook.
- **Tests:** cross-org matrix re-run across every endpoint; N+1/query-count checks; full suite green in CI.
- **API docs:** final parity check between route list and docs.
- **Exit:** no stale DQ/open wording in doc 13 summary; docs and code agree.
- **Gate:** **DO NOT START until user confirms F-23.**

### R6 — Expenses, reporting & localization (added 2026-11-27)

> Product-owner note: the two "Advanced" items from the source document —
> AI/fuzzy smart payment matching and predictive vacancy insights — were
> **removed from scope** on 2026-11-27. They have no feature and require no
> decision. Profit per unit/property remains via F-24+F-25.

#### F-24 — Expense management
- **Goal:** track property expenses with categories and receipts (SD-9.1).
- **Depends on:** F-05, F-03.
- **In scope:** `Expense` module; `expenses` table (org, property, category `maintenance`/`utilities`/`repairs`/`other`, amount, spent_at, vendor, note); private receipt uploads; staff CRUD and policy; org-scoped queries; audit events.
- **Tests:** cross-org 404; receipt access scoped and logged; category/amount validation; no expense in another org's totals.
- **API docs:** expense endpoints + receipt URL contract.
- **Exit:** expense matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-24.**

#### F-25 — Reports & exports
- **Goal:** monthly income, property-wise income, expense vs income, CSV/Excel exports (SD-8.2, SD-14.1).
- **Depends on:** F-24, F-13, F-16.
- **In scope:** `Reporting` module; read-only aggregate endpoints with date/property filters; CSV and Excel exports using the same authorization and filters as the JSON report; no cross-org aggregation; tenant payment history already provided by F-18.
- **Tests:** report totals reconcile with charges/payments/expenses; CSV escaping and content type; foreign filters return empty; export requires the same permission as the report.
- **API docs:** report schemas, filter params, export formats.
- **Exit:** reconciliation tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-25.**

#### F-26 — Unit types, floor & vacancy tracking
- **Goal:** flat/shop/office unit types, floor field and vacancy duration (SD-1.1, SD-10.1).
- **Depends on:** F-05.
- **In scope:** `units.type` enum (`flat`/`shop`/`office`/`other`), `units.floor` nullable, `vacant_since` timestamp, status-change audit, vacancy-duration calculation, vacant-unit listing endpoint.
- **Tests:** duration computed from `vacant_since`; correct reset on occupancy; cross-org vacancy list empty; null floor allowed.
- **API docs:** unit fields + vacancy endpoint.
- **Exit:** vacancy tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-26.**

#### F-27 — Payment methods & proof
- **Goal:** bank transfer, bKash/Nagad and payment-proof attachments (SD-5.1).
- **Depends on:** F-13.
- **In scope:** config-driven method list extended with `bank_transfer`, `bkash`, `nagad` plus optional reference; private payment-proof media upload/download with audited, scoped access; method catalogue endpoint.
- **Tests:** invalid method → 422; proof only visible to the lease's org staff and payer; signed URL recheck after revocation; no secret in logs.
- **API docs:** method enum, proof endpoints.
- **Exit:** method/proof tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-27.**

#### F-28 — Document categories & tenant NID
- **Goal:** tenant and property document categories plus optional tenant NID (SD-2.1, SD-11.1).
- **Depends on:** F-19, Phase 1 profiles.
- **In scope:** document categories `lease`/`tenant`/`property`; optional NID field on `organization_renters`; tenant and property document endpoints reusing F-19's private storage, signed URLs, TTL and access log.
- **Tests:** category isolation; NID never visible to other co-tenants or orgs; revoked membership cannot download; access logged.
- **API docs:** category list, tenant/property document endpoints.
- **Exit:** privacy matrix green; full suite green.
- **Gate:** **DO NOT START until user confirms F-28.**

#### F-29 — General audit trail & activity timeline
- **Goal:** "who changed what" and an activity timeline (SD-15.1).
- **Depends on:** F-03, F-02.
- **In scope:** shared append-only audit event table for model changes (actor, org, entity, action, before/after, no secrets); timeline endpoints for staff and renter surfaces; retention config from `config/renter.php`; consumed by F-24/F-26/F-27.
- **Tests:** exact before/after values recorded; no passwords/tokens/NID numbers in payloads; org isolation; append-only enforcement.
- **API docs:** timeline endpoints + event catalogue.
- **Exit:** audit/timeline tests green; full suite green.
- **Gate:** **DO NOT START until user confirms F-29.**

#### F-30 — Localization & BD defaults
- **Goal:** apply AD-12 across config, data and docs (SD-13.1, SMS seam).
- **Depends on:** F-03.
- **In scope:** `config/localization.php` (`currency = BDT`, per-org currency override, `locale = en`, `date_format`, optional VAT rate, `sms.enabled` seam); optional VAT lines on charges/invoices; money/date contract in docs 20 and `docs/api/_conventions.md`; no SMS gateway dependency.
- **Tests:** default BDT; per-org override; VAT math and zero-default; ISO API dates with localized UI format; no cross-currency mixing in a balance; `sms.enabled = false` boots cleanly.
- **API docs:** currency/locale/VAT fields and examples updated.
- **Exit:** localization tests green; docs/examples all use BDT; full suite green.
- **Gate:** **DO NOT START until user confirms F-30.**

### R7 — Uploads & shared primitives (added 2026-11-29)

> Product-owner decision 2026-11-29: after F-31, new upload work proceeds
> feature-by-feature. F-32 covers only occupant identity documents; lease
> agreements and avatars/logos were implemented in F-33 and F-34.

#### F-31 — SSLCommerz gateway
- **Goal:** hosted-redirect gateway alongside Stripe, settled by IPN + Order Validation API with reconciliation and refunds.
- **Depends on:** F-13, F-14.
- **In scope:** env-driven credentials/callbacks, `payment_sessions`, risk hold, hourly reconciliation, refund API; `bkash`/`nagad` aliases; Stripe retained for `card`.
- **Tests:** session creation, idempotent callbacks, validation, reconciliation, refunds; no secret in audit logs.
- **API docs:** `docs/api/F-31-sslcommerz.md`; staff/renter/webhook OpenAPI updated.
- **Exit:** suite green; review `APPROVED`.
- **Gate:** confirmed 2026-11-28 (`proceed with F-31`).

#### F-32 — Occupant identity document
- **Goal:** one optional NID/passport/birth-certificate scan per lease occupant (SD-2.1, SD-11.1).
- **Depends on:** F-03, F-05, F-08, F-19, F-28, F-29.
- **In scope:** nullable columns on `lease_occupants`; config-driven PDF/image validation; private local storage; staff upload/metadata endpoints plus a signed serve route; audited, org-scoped access; no path in API or audit payload.
- **Tests:** happy upload; JPG/PNG and replacement cleanup; signed URL and revocation; invalid MIME/size; 401/403; cross-lease 404; tampered signature.
- **API docs:** `docs/api/F-32-occupant-identity-document.md`; docs 07/20 updated; staff OpenAPI regenerated.
- **Exit:** feature matrix green; full suite green; Pint/CI green; review `APPROVED`.
- **Gate:** confirmed 2026-11-29 (F-32 first, private disk + signed URLs, separate POST endpoint).

#### F-33 — Lease document checklist
- **Goal:** support the multiple documents a lease needs — signed agreement, addenda, income/employment proof, rental history, insurance, move-in funds, pet addendum (SD-2.1, SD-11.1, AD-19).
- **Depends on:** F-05, F-08, F-09, F-11, F-19, F-28, F-29, F-32.
- **In scope:** config-driven type catalogue with `shared`/`staff_only` visibility; many typed files per lease using the existing `documents` table; staff upload/list/download/serve and advisory checklist endpoints; renter visibility filtering; hardened renter serve; no schema change.
- **Tests:** typed uploads and multiple files per type; checklist accuracy; visibility hiding; signed URL rechecks, cross-org/lease 404, validation errors, no status mutation.
- **API docs:** `docs/api/F-33-lease-document-checklist.md`; docs 07/20 updated; staff OpenAPI regenerated.
- **Exit:** feature matrix green; full suite green; Pint/CI green; review `APPROVED`.
- **Gate:** confirmed 2026-11-29 (central table, storage+access only, advisory activation).

#### F-34 — Avatars and logos
- **Goal:** tenant self-service avatar, organization logo, staff user avatars and platform admin/support avatars, all private with signed URLs (AD-17).
- **Depends on:** F-01, F-02, F-03, F-05, F-06, F-09, F-11, F-32, F-33.
- **In scope:** four nullable path columns; config-driven image validation; staff/renter/platform upload + signed URL endpoints; signed serve routes with actor/identity rechecks; replacement cleanup; audit without paths; no occupant avatar.
- **Tests:** happy upload/serve per entity; replacement; validation; 401/403; cross-entity 404; tampered/expired signature; no path in metadata/audit.
- **API docs:** `docs/api/F-34-avatars-and-logos.md`; docs 07/20 updated; all relevant OpenAPI surfaces regenerated.
- **Exit:** feature matrix green; full suite green; Pint/CI green; review `APPROVED`.
- **Gate:** confirmed 2026-11-29 (AD-17 columns + signed URLs; "proceed to next tasks").

#### F-35 — Shared private upload helper
- **Goal:** remove duplicated upload/storage/serve/metadata logic across the twelve released upload controllers without changing any contract (AD-18).
- **Depends on:** F-13, F-24, F-27, F-28, F-32, F-33, F-34.
- **In scope:** `App\Shared\Uploads\PrivateUpload` primitive; refactor all user-upload controllers; focused primitive test; full suite as contract gate; zero OpenAPI diff.
- **Tests:** primitive store/exists/delete/metadata/rules; unchanged existing suites for every touched feature; no direct `Storage::` calls left in refactored controllers.
- **API docs:** none — no endpoint/payload changes; verify generated specs unchanged.
- **Exit:** full suite green; Pint/CI green; review `APPROVED`.
- **Gate:** confirmed 2026-11-29 (`proceed with AD-18`).

#### F-36 — Staff dashboard summary
- **Goal:** unblock the frontend P0.3 gate with one purpose-built staff endpoint instead of client-side aggregation of paginated resources.
- **Depends on:** F-02, F-03, F-05, F-12, F-13, F-15, F-17, F-20, F-23, F-25, F-29.
- **In scope:** `GET /api/v1/dashboard/summary`; org-scoped read model in the Reporting module; KPIs plus permission-gated approval queue, payments, activity feed and maintenance watchlist; decimal-string money and org currency.
- **Tests:** exact KPI math, cross-org isolation, permission gating, currency override, empty org, read-only behavior.
- **API docs:** `docs/api/F-36-staff-dashboard-summary.md`; docs 07/20 updated; staff OpenAPI regenerated.
- **Exit:** full suite green; Pint/CI green; review `APPROVED`; frontend handoff emitted.
- **Gate:** confirmed 2026-11-29 (`yes` to F-36 after P0.3 decision).

#### F-37 — Renter and platform login endpoints
- **Goal:** unblock frontend Phase B with surface-specific re-login for tenants and self-service login for platform admins, without sharing staff credentials (AD-03).
- **Depends on:** F-01, F-02, F-03, F-06, F-09…F-11, F-16, F-36.
- **In scope:** `POST /renter/auth/login` and `POST /platform/auth/login`; throttled public routes; uniform `INVALID_CREDENTIALS`; token rotation; tenant/admin metadata and abilities.
- **Tests:** happy path, wrong/inactive credentials, guard separation, verification state, token rotation, no schema changes.
- **API docs:** `docs/api/F-37-renter-and-platform-auth.md`; docs 06/07/20 updated; renter/platform OpenAPI regenerated.
- **Exit:** full suite green; Pint/CI green; review `APPROVED`; frontend handoff emitted.
- **Gate:** confirmed 2026-11-30 (`please go ahead`).

#### F-38 — Date-boundary lease visibility and deterministic rent test
- **Goal:** restore renter lease visibility on the first of a month and make the
  suite independent of the wall clock after the 2026-12-01 CI failures.
- **Depends on:** F-16 (AD-04 query scope), F-27, F-31…F-34, F-37.
- **In scope:** `LeaseVisibility` calendar-date window comparison and org-scope
  parity with detail checks; frozen-clock boundary and 30/31-day proration tests.
- **Tests:** start/end-today visibility, future/past exclusion, cross-org isolation
  on list and detail, 880.00 vs 851.61 proration; five original CI failures.
- **API docs:** none — no route or payload changes; no OpenAPI regeneration.
- **Exit:** full suite green; Pint/CI green; review `APPROVED`.
- **Gate:** confirmed 2026-12-01 (`i choose option 1`).

---

## 5. Cross-feature invariants (must hold after every release)

1. **Isolation:** no endpoint returns data from an organization the caller is not a member of; foreign IDs → 404, never 200/403-with-existence.
2. **Guard separation:** a staff token cannot call `/renter/*` or `/platform/*`; a renter token cannot call staff/platform routes; webhooks authenticate only by signature.
3. **Client IDs are selectors, never authority.** `organization_id`, `tenant_id`, `organization_renter_id`, `lease_id`, `invited_by` are derived server-side.
4. **No enumeration:** uniform responses for existence checks and invalid invitation tokens.
5. **Verification + consent:** a profile link requires `tenants.email_verified_at` and explicit renter action.
6. **Idempotency:** money and invitation state transitions are conditional, atomic and safe to retry.
7. **Envelope:** every JSON response uses `ApiResponse`; every error uses an `ApiErrorCode` case.
8. **Config over literals:** TTLs, schedules, backoff and windows read from config.
9. **Artifacts:** spec, tests, review record and API doc update exist for the feature.
10. **Green baseline:** `php artisan test` and `vendor/bin/pint --dirty --format agent` before and after the feature.
11. **Localization:** default currency `BDT`, locale `en`, ISO API values; per-org currency override must not mix currencies in one balance; no new hard-coded money/date formats (AD-12).
12. **Tenant boundary:** all scoping reads `TenantContext` (AD-15); no business logic may assume a single physical database. Cross-org reads use projections, not direct operational-table joins.

---

## 6. Confirmation gate protocol

1. The orchestrator agent proposes **one** feature card from this document.
2. The product owner confirms with the exact phrase **"proceed with F-xx"**, or asks for changes.
3. Only then does the feature loop in [doc 19](19-agentic-delivery-workflow.md#3-the-per-feature-loop) begin.
4. If a decision is missing during implementation, the agent **stops** — it must not guess.
5. On completion, the orchestrator reports the review record, test results, API doc diff and remaining risks, then waits for the next confirmation.

> A confirmation for one feature never authorizes the next one, even if they are in
> the same release.

---

## 7. Current status (2026-12-01)

| Item | State |
|------|-------|
| Specs docs 01–21 | **Finalized**; DQ-01…45 accepted/resolved; source-document audit closed |
| Architecture decisions AD-01…AD-19 | Accepted (recorded in §2); AD-11 Scramble; AD-12 BD localization; AD-13 R6; AD-14 delivery_status; AD-15 tenancy roadmap; AD-16 Sanctum retained; AD-17 avatars/logos; AD-18 shared upload helper; AD-19 lease document checklist |
| D-25, D-26, D-27, D-28 | Fixed, regression tests green (5 tests) |
| Phase 1 `organization_renters` profile CRUD | Built; 9 feature tests green |
| Full suite at last run | 210 tests, 900 assertions, all passing (2026-12-01) |
| Pint | `vendor/bin/pint --test` green repo-wide (pint.json excludes generated dirs) |
| F-00 | **Released 2026-11-27** — review `APPROVED`, four OpenAPI exports generated |
| F-01 | **Released 2026-11-27** — platform identity/guard/abilities; review `APPROVED` |
| F-02 | **Released 2026-11-27** — memberships, `TenantContext`, active org; review `APPROVED` |
| F-03 | **Released 2026-11-27** — hardening, factories/policies, CI; review `APPROVED` |
| F-04 | **Released 2026-11-27** — platform metadata + plans; review `APPROVED` |
| F-05 | **Released 2026-11-27** — property/unit/lease CRUD; review `APPROVED` |
| F-06 | **Released 2026-11-27** — staff CRUD + role bundles; review `APPROVED` |
| F-07 | **Released 2026-11-27** — `lease_renters` cutover + backfill; review `APPROVED` |
| F-08 | **Released 2026-11-27** — occupants/guarantors + audit; review `APPROVED` |
| F-09 | **Released 2026-11-27** — renter access policy + query scope; review `APPROVED` |
| F-10 | **Released 2026-11-27** — staff invitations + token lifecycle; review `APPROVED` |
| F-11 | **Released 2026-11-27** — renter auth/verification/association; review `APPROVED` |
| F-12 | **Released 2026-11-27** — charge generation + manual charges; review `APPROVED` |
| F-13 | **Released 2026-11-27** — payment allocation/partial/refunds; review `APPROVED` |
| F-14 | **Released 2026-11-27** — Stripe intent + signed webhook; review `APPROVED` |
| F-15 | **Released 2026-11-27** — increment proposals/lead days; review `APPROVED` |
| F-16 | **Released 2026-11-27** — invoice PDF + scheduled delivery; review `APPROVED` |
| F-17 | **Released 2026-11-27** — renter dashboard/my rentals; review `APPROVED` |
| F-18 | **Released 2026-11-27** — renter ledger/payment history; review `APPROVED` |
| F-19 | **Released 2026-11-27** — lease documents + signed URLs; review `APPROVED` |
| F-20 | **Released 2026-11-27** — maintenance staff + renter; review `APPROVED` |
| F-21 | **Released 2026-11-27** — support grants + expiry; review `APPROVED` |
| F-22 | **Released 2026-11-28** — notification centre + reminders; review `APPROVED` |
| F-23 | **Released 2026-11-28** — hardening & release readiness; review `APPROVED` |
| F-24 | **Released 2026-11-28** — expense management + receipts; review `APPROVED` |
| F-25 | **Released 2026-11-28** — reports & CSV/XLSX exports; review `APPROVED` |
| F-26 | **Released 2026-11-28** — unit types, floor & vacancy; review `APPROVED` |
| F-27 | **Released 2026-11-28** — payment methods & proof; review `APPROVED` |
| F-28 | **Released 2026-11-28** — document categories & tenant NID; review `APPROVED` |
| F-29 | **Released 2026-11-28** — audit trail & timelines; review `APPROVED` |
| F-30 | **Released 2026-11-28** — localization & BD defaults; review `APPROVED` |
| F-31 | **Released 2026-11-28** — SSLCommerz hosted gateway, IPN/validation, refunds; review `APPROVED` |
| **F-00…F-31** | **All released; no planned features remained at that time.** |
| F-32 | **Released 2026-11-29** — occupant identity document upload; review `APPROVED` |
| F-33 | **Released 2026-11-29** — lease document checklist; review `APPROVED` |
| F-34 | **Released 2026-11-29** — avatars and logos; review `APPROVED` |
| F-35 | **Released 2026-11-29** — shared private upload helper; review `APPROVED` |
| F-36 | **Released 2026-11-29** — staff dashboard summary endpoint; review `APPROVED` |
| F-37 | **Released 2026-11-30** — renter and platform login endpoints; review `APPROVED` |
| F-38 | **Released 2026-12-01** — date-boundary lease visibility and deterministic rent test; review `APPROVED` |
| Living progress record | [PROGRESS.md](PROGRESS.md) |
