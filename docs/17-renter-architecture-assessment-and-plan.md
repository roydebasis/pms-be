# 17 — Renter Subsystem — Architecture Assessment, Implementation Plan & Spec Alignment

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

> **Status (historical): specification only — no code written at the time.**
> This document is an **architectural assessment and implementation plan**. It does not
> contain PHP, migrations, controllers, policies, routes, seeders or tests. It resolves a
> conflict between the confirmed product brief and the existing renter specifications
> ([doc 15](15-renter-self-service-feature-spec.md), [doc 16](16-renter-portal-api-and-data-contract.md)),
> defines the target renter subsystem, and must be approved **before** development begins.
>
> **Delivery note (2026-11-25):** the architecture in §4–§6 remains normative. The
> 8-phase sequence in §10 is superseded by the feature-wise release plan in
> [doc 18](18-feature-release-plan.md); execution rules are in
> [doc 19](19-agentic-delivery-workflow.md) and the frontend-facing API contract in
> [doc 20](20-api-documentation-contract.md). Features F-07…F-11 implement §4–§6.

---

## 1. Purpose, status and related documents

### 1.1 Purpose

The confirmed product brief describes a renter subsystem that is broader than what
[docs 15 and 16](15-renter-self-service-feature-spec.md) currently specify: each
organization keeps its **own** renter record (an organization-specific profile) that
references a **single global renter identity**, renters are invited and explicitly
associate that identity with the org record, and one lease may carry many renters with
independent invitation/access state.

This document:

1. Records the **alignment verdict** between the brief and the current specs/code (§2).
2. Assesses what in the existing architecture can be reused and what must change,
   including prerequisite defects (§3).
3. Defines the **target architecture** and a clean table-rename strategy (§4).
4. Normatively specifies the registration/association workflows and their security
   rules (§5), authorization design (§6), lifecycle/retention (§7), subscription
   boundary (§8), NFRs/tests (§9), the 8-phase plan (§10), acceptance traceability
   (§11) and decisions DQ-29…DQ-42 (§12, now accepted).

### 1.2 Governing, confirmed decisions

| ID | Decision | Source |
|----|----------|--------|
| CONF-1 | The **global renter identity is the existing `tenants` table**, not `users`. Staff remain `users`. | Confirmed by the user for this brief. |
| CONF-2 | Renters authenticate on the **existing separate `tenant` guard/provider/broker**. Do not change that. | Confirmed by the user; [config/auth.php](../config/auth.php), [doc 6](06-authentication-and-authorization.md). |
| CONF-3 | Organization-specific renter profiles are **per-organization rows** referencing `tenants.tenant_id`; keep the brief's field intent but use `tenant_id` in place of its conceptual `user_id`. | Confirmed by the user. |
| CONF-4 | Renters are **free**; organizations are the SaaS customers. | Confirmed by the user. |
| CONF-5 | No auto-association without email verification **and** explicit renter consent; no global renter directory exposed to landlords/staff. | Confirmed by the user. |

### 1.3 Status labels

| Label | Meaning |
|-------|---------|
| **Aligned** | Brief requirement is already represented in specs/code. |
| **Partial** | Represented in principle but incomplete, or correct in spec but broken in code. |
| **Conflict** | Current spec/code contradicts the brief (requires correction). |
| **Missing** | No representation in specs or code. |
| **Resolved** | Was open/conflicting; now decided by a confirmed user decision. |
| **Proposed** | New design in this document; not yet implemented. |

Must / Should / May are RFC-2119 terms, per [README §4](README.md#4-conventions-used-in-this-suite).

### 1.4 Related documents

- Behavioural feature spec: [15-renter-self-service-feature-spec.md](15-renter-self-service-feature-spec.md).
- API & data contract: [16-renter-portal-api-and-data-contract.md](16-renter-portal-api-and-data-contract.md).
- Research report: [reports/Renter portal multiple organizations.md](../reports/Renter%20portal%20multiple%20organizations.md).
- Research notes: [cross_org_renter_identity.md](../research_notes/Renter%20portal%20multiple%20organizations/cross_org_renter_identity.md),
  [multi_org_data_model.md](../research_notes/Renter%20portal%20multiple%20organizations/multi_org_data_model.md),
  [billing_balance_visibility.md](../research_notes/Renter%20portal%20multiple%20organizations/billing_balance_visibility.md),
  [renter_portal_features.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_features.md),
  [renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md).
- Foundation docs: [03-domain-model.md](03-domain-model.md), [04-database-schema.md](04-database-schema.md),
  [05-multi-tenancy.md](05-multi-tenancy.md), [06-authentication-and-authorization.md](06-authentication-and-authorization.md),
  [13-gaps-and-open-questions.md](13-gaps-and-open-questions.md), [14-roadmap-and-testing.md](14-roadmap-and-testing.md).

---

## 2. Alignment verdict

Honest mapping of every brief section (1–10 plus the final instruction) to the current
specs/code. "Current" means docs 15/16 and the inspected Laravel scaffold.

| Brief § | Requirement (condensed) | Verdict | Evidence / where | Gap & required action |
|---------|-------------------------|---------|------------------|------------------------|
| 1 | One global renter identity across multiple orgs | **Aligned** | `tenants` table/model, `tenant` guard; [doc 15 §2.3, §3.1, §4.1](15-renter-self-service-feature-spec.md#23-terminology-critical--do-not-drift) | None; keep identity global. |
| 1 | Global table is `tenants`, **not** `users` | **Resolved** | [CONF-1/CONF-2 §1.2](#12-governing-confirmed-decisions); code already uses `tenants` + `tenant` guard; [doc 13 D-01/D-02](13-gaps-and-open-questions.md) | Brief's conceptual `users` table substituted with `tenants` throughout; no new identity table. |
| 1 | Renter accounts free; orgs are customers | **Aligned** | No renter billing in [doc 15](15-renter-self-service-feature-spec.md) / [doc 16](16-renter-portal-api-and-data-contract.md); org billing in [doc 13 DQ-03](13-gaps-and-open-questions.md) | Make explicit in §8; add gateway-fee policy decision. |
| 1 | Email verification before portal access | **Aligned** | `tenants.email_verified_at` exists; [doc 15 FR-RP-04 §5.1](15-renter-self-service-feature-spec.md); [doc 16 §5](16-renter-portal-api-and-data-contract.md#5-error-codes--renter-specific-additions-conceptual) | Must be enforced at association time (new normative rule in §5). |
| 1 | Reuse existing auth/authz; no unnecessary change | **Aligned** | Separate guard/provider/broker in [config/auth.php](../config/auth.php); [doc 6](06-authentication-and-authorization.md) | Avoid introducing a second renter identity/login. |
| 2 | `organization_renters` org-specific profile (org-scoped, `tenant_id` nullable, independent fields, isolation, duplicate prevention) | **Missing** | No such entity; [doc 15 §2.3](15-renter-self-service-feature-spec.md#23-terminology-critical--do-not-drift) explicitly says "there is no shared renter profile row inside an organization"; [doc 16 §7](16-renter-portal-api-and-data-contract.md#7-conceptual-data-model-deltas-confirmed-target--proposed-not-implemented) had no profile table before this alignment update | Add entity + org scope + uniqueness + staff CRUD (§4, §6, P1). |
| 3 | Workflow A — new renter, no immediate global registration, secure existence check, invite → verify → create account → associate | **Partial** | Invite acceptance + self-registration exist conceptually ([doc 15 FR-RP-01 §5.1](15-renter-self-service-feature-spec.md), [doc 16 §2.1/§3.1](16-renter-portal-api-and-data-contract.md#21-authentication--identity)); generic auth responses exist | No org profile creation, no secure existence check, no hashed/single-use/expiring token spec, no association transaction, no explicit consent rule. Specify in §5 (P2). |
| 3 | Workflow B — existing renter, invite identifies org/lease, authenticate, accept/decline, associate, new tenancy appears | **Partial** | `/renter/auth/invite/accept` exists ([doc 16 §2.1](16-renter-portal-api-and-data-contract.md#21-authentication--identity)) but is a single "set password" action with no existing-account path | No accept/decline pair, no identity association, no org/lease context in invitation, no replay/cancel semantics. Specify in §5 (P3). |
| 3 | No auto-association on unverified email; no email-enumeration; no unauthorized linking; expiry/secure token/single-use; cancel/expire; transactions | **Partial** | Generic forgot-password response prevents enumeration for auth ([doc 16 §3.1](16-renter-portal-api-and-data-contract.md#31-auth)); no staff-side lookup rule; no token hashing/expiry/state machine | Add normative security rules and state machines (§5), error codes + negative tests (doc 16 §5/§6). |
| 4 | Many renters per lease; one renter many leases; roles primary/co-tenant/guarantor; independent invitation/access status | **Partial** | Pivot already many-to-many with `is_primary` ([doc 15 §7.3](15-renter-self-service-feature-spec.md#73-co-tenancy-semantics), [doc 13 D-01/D-36](13-gaps-and-open-questions.md)); co-tenancy covered | No org-profile-scoped membership, no `renter_role`/`invitation_status`/`tenancy_access_status`/effective dates on the membership row. Rename/extend pivot (§4, P4). Occupants are separate `lease_occupants` records, and non-user guarantors may use `lease_guarantors` (DQ-45 accepted). |
| 5 | Dashboard, My Rentals, Rent & Payments, Lease & Documents, Maintenance, Notifications, Account Management | **Aligned** | [doc 15 §5 (FR-RP-06…29)](15-renter-self-service-feature-spec.md#5-feature-inventory-fr-rp), §3.1; [doc 16 §2](16-renter-portal-api-and-data-contract.md#2-endpoint-inventory) | "Pending invitations" in account management and per-renter invitation status are missing → new FR-RP-30…37. |
| 6 | Proposed tables: `users` global (→ `tenants`), `organization_renters`, `lease_renters`, `renter_invitations`, audit; FKs/indexes/isolation/transactions/history | **Missing** / **Resolved** | `leases` exists; `lease_tenants` exists; conceptual deltas only in [doc 16 §7](16-renter-portal-api-and-data-contract.md#7-conceptual-data-model-deltas-proposed--not-implemented); no invitation/audit tables | `users`→`tenants` RESOLVED; add profile, membership rename, invitations, audit log (§4). |
| 7 | Staff scoped to own org; no global directory; renter can view own data only; never trust client IDs | **Partial** | Renter-side scoped lookup/404 rules are strong ([doc 15 §7](15-renter-self-service-feature-spec.md#7-authorization-model-rebac-over-membership), [doc 16 §4](16-renter-portal-api-and-data-contract.md#4-explicit-cross-org-rules-normative)); staff non-goals in [doc 15 §3.4](15-renter-self-service-feature-spec.md#34-non-goals). Staff-side renter management not specified. Code defect [doc 13 D-26](13-gaps-and-open-questions.md) breaks `LeasePolicy::view`; platform-admin `Gate::before` bypass tracked as [doc 13 DQ-02](13-gaps-and-open-questions.md) | Add explicit staff-side rules (§6); fix D-26 and Harden platform-admin bypass as prerequisites (§3). |
| 8 | Lifecycle: invited/unregistered, invited elsewhere, accepted, declined, expired, cancelled, multi-lease, cross-org, lease end, move-out, deactivated; scoped revocation; retention | **Partial** | Lease-end/scoped revocation + 2-tier retention covered ([doc 15 §4.1, §7.4, §10](15-renter-self-service-feature-spec.md#10-post-move-out-access-window--retention)); invitation lifecycle absent | Add full lifecycle table (§7) and invitation state machine (§5). |
| 9 | Renters free; no charging renters; gateway fees via separate configurable policy | **Partial** | No renter charging specified (aligned); gateway-fee policy absent; fee ownership not separated from rent ([doc 9](09-payments.md), [doc 13 DQ-03](13-gaps-and-open-questions.md)) | Define boundary in §8; add DQ-35. |
| 10 | Existing architecture/NFRs; strict isolation; secure auth; validation; token abuse; IDOR; audit; transactions; notifications; tests; updated API docs | **Partial** | Strong NFR/negative-test foundation ([doc 15 §11/§12](15-renter-self-service-feature-spec.md#11-security--compliance-requirements), [doc 16 §6](16-renter-portal-api-and-data-contract.md#6-negative-test-matrix)) | Extend negative tests for invitations/enumeration/cross-org profiles (NT-19…27); add account-linking audit assertions (§9). |
| 11 | 8-phase implementation sequence, each phase completed/tested before the next | **Missing** | [doc 14](14-roadmap-and-testing.md) has a generic build order, not these 8 renter phases | Define §10 with deliverables, exit criteria, dependencies; "no code until approved". |
| 12 | Acceptance criteria: create/invite, register/accept without new account, multi-org, multi-renter lease, isolation, lease-end preservation, renters free, all scenarios tested | **Partial** | [doc 15 §13](15-renter-self-service-feature-spec.md#13-test-acceptance-checklist--definition-of-done) checklist exists but lacks invitation/association/fee criteria | Add traceability (§11). |
| 13 (final) | Core multi-tenancy feature; integrity/privacy/security/extensibility; no duplicate global users; no global renter directory; no auto-association without verification/consent; assessment before development | **Aligned** (governing) | No duplicate persons rationale in [doc 15 §11.3](15-renter-self-service-feature-spec.md#113-ccpa--gdpr--dsar-implications); no global directory in §3.4; this document supplies the assessment | Make "no auto-association without verification + consent" explicitly normative in §5; approval gate in §10. |

### 2.1 Net assessment

- **Aligned / Resolved:** single global identity (`tenants`), `tenant` guard reuse, free
  renters, email verification intent, portal feature set, scoped cross-org reads,
  scoped revocation, no-duplicate-identity and no-global-directory principles.
- **Partial:** invitations, registration/association, per-renter invitation status,
  staff-side renter management, invitation lifecycle, gateway-fee boundary, test and
  acceptance coverage.
- **Missing:** `organization_renters`, `lease_renters` (as org-scoped membership),
  `renter_invitations`, `renter_audit_logs`, the 8-phase plan, and the brief's acceptance
  criteria traceability.
- **Conflict resolved:** the brief's "global `users` table" is superseded by CONF-1
  (use `tenants`); docs 15/16 are revised accordingly.

### 2.2 Coverage summary — newly requested product-owner requirements

| # | Requested requirement | Coverage | Status / next step |
|---|-----------------------|----------|--------------------|
| 1 | Organizations create **custom roles** and assign permissions | **Aligned** — already specified in [doc 02 FR-RBAC-02/05](02-requirements.md), [doc 06 §3.3](06-authentication-and-authorization.md) and [doc 07 §8](07-api-specification.md). | No new requirement; no action. |
| 2 | Send invoices at a **configured time** | Now specified: [FR-RENT-14](02-requirements.md), [doc 8 §10](08-rent-and-invoicing.md), doc 11 N-09. **DQ-07 resolved** with the recommendation (org-level schedule; default 1st of month 09:00 in org timezone; email + in-app with PDF; idempotent per `(lease, period)`). | **Planned, not implemented.** Retry policy is **DQ-44 ACCEPTED / RESOLVED** (normative: max 3 attempts — initial + 2 retries — with 15-minute then 1-hour backoff). |
| 3 | **Online and partial payments** | **Specified**, not duplicated: [doc 09](09-payments.md), FR-PAY-01…11, FR-RP-21/23 (also doc 15 §5.4/§8.6, doc 16 §3.6). | **Not yet implemented / planned** (payment controller stubs, allocation logic and webhook missing); no new requirement added. |
| 4 | **Notify an administrator of a rent-increment proposal**, configured per renter/lease for a duration | Mostly specified: [doc 8 §7–§8](08-rent-and-invoicing.md) (`rent_increment_frequency_months`, `rent_increment_proposal_lead_days`, `next_increment_due_date`, `ApplyDueRentIncrementsJob` → `RentIncrementProposal` → `RentIncrementProposalRaised`) and [doc 11 §2.1](11-notifications.md). Recipient set configurable **per organization** (FR-RENT-15); blockers **D-25/D-28** must be fixed. | **DQ-43 ACCEPTED / RESOLVED** (Planned — not implemented): proposal raised `rent_increment_proposal_lead_days` days before the due date (default 7, `0` = on due date; optional org default), `effective_from` = original due date, notifications at raise time. On-due flow still broken in code. |
| 5 | **Occupant / participant information** | Newly specified (Proposed): confirmed taxonomy — primary tenant / co-tenant via `lease_renters`, occupant / family member via `lease_occupants`, guarantor as a separate relationship (DQ-45 accepted); FR-RP-38/39 ([doc 02](02-requirements.md), [doc 15 §5.7/US-RP-9](15-renter-self-service-feature-spec.md)), `/renter/leases/{lease}/occupants` endpoints + `lease_occupants` + NT-31/32 ([doc 16 §2.9/§3.10/§7.9](16-renter-portal-api-and-data-contract.md)), and the target entity chain below. | **Proposed** — no `tenants` row/account/login/invitation by default; strict PII, restricted readers, append-only audit, dedicated document endpoint; portal access only via explicit invitation (DQ-45 accepted for guarantors). |

---

## 3. Existing architecture assessment

### 3.1 Reuse as-is

| Asset | Why it fits |
|-------|-------------|
| `tenants` table + `App\Models\Tenant` | Global identity, one login, `email` unique/nullable, `email_verified_at`, `password`, `remember_token`, `softDeletes`. No `organization_id` — correct for a global identity. |
| `tenant` guard / `tenants` provider / `tenant_password_reset_tokens` broker | Already separate from `web`/`sanctum`; satisfies CONF-2 and the research's "separate guard answers who, never what". |
| `Tenant` traits (`HasApiTokens`, `HasFactory`, `Notifiable`, `SoftDeletes`) | Tokens for portal, notification delivery, reversible deletion. |
| `Tenant::leases()` and `Lease::tenants()` via `lease_tenants` | Proves many-to-many intent; basis for the membership concept. |
| `leases.organization_id` + `BelongsToOrganization` concern | Org isolation primitive (global scope + auto-fill on create) used by Property, Unit, Lease, RentCharge, Payment, LeaseRentRevision, RentIncrementProposal, MaintenanceRequest. `organization_renters`, `lease_renters` and `renter_invitations` **must** use it too. |
| `ApiResponse` envelope + `ApiErrorCode` catalog | Uniform SPA parsing; extend with renter codes rather than inventing a new envelope. |
| Spatie roles, org-scoped; Sanctum for staff | Keep for staff only; do not put renters on Spatie roles ([doc 13 DQ-04](13-gaps-and-open-questions.md)). |
| Soft deletes, XML-free JSON API conventions, `BDT` money, ISO-8601 dates | Preserve project conventions. |

### 3.2 Must change

1. **Add `organization_renters`** — the missing org-specific profile (§4.1).
2. **Replace `lease_tenants` with `lease_renters`** — membership now points at an org
   profile rather than directly at the global identity, and carries role/status/effective
   dates (§4.2, §4.6).
3. **Add `renter_invitations`** — hashed token, type, status, expiry, single-use (§4.3).
4. **Add `renter_audit_logs`** — append-only account-linking/tenancy events (§4.4).
5. **Add staff-side endpoints** — scoped profile CRUD + invite/cancel/resend; no global
   directory (§6.1).
6. **Add renter-side invitation endpoints** — list/accept/decline, pending invitations in
   account management (§5.4, doc 16 §2).
7. **Revise docs 15/16** — terminology, feature IDs, authorization predicate, data model,
   error codes, negative tests, traceability (done as part of this deliverable).
8. **Enforce verification + consent at association** — never rely on an unverified email
   or a client-supplied ID (§5.5).

### 3.3 Prerequisite defects — fix before Phase 1

These are recorded in [doc 13 §3](13-gaps-and-open-questions.md) and must be treated as
blocking prerequisites for the renter work (the code will be rewritten in phases 4–7, so
fixing them once with the target model in mind avoids rework).

| ID | Problem | Required fix / relation to this plan |
|----|---------|--------------------------------------|
| **D-25** | `ReviewRentIncrementProposalAction::notifyTenants()` type-hints `App\Models\User` but iterates `Tenant` models → `TypeError` on approval. | Accept `Tenant`/notifiable union and correct docblock. The target model keeps `Tenant` as notifiable (§3.1). **Blocks P7** notifications. |
| **D-26** | `LeasePolicy::view()` checks `users.id` against a pivot keyed by `tenants.id`, so renter `view_own` can never match. | Replace with the new predicate (§6.2): `tenant → organization_renters → lease_renters → lease`. **Blocks P5** authz. |
| **D-27** | `DatabaseSeeder` creates a `User` named "Tom Tenant" and writes its id into `lease_tenants.tenant_id` (FK to `tenants`) → FK violation on strict MySQL. | Seed real `Tenant` rows; backfill profiles/memberships per DQ-42. **Blocks P1** test fixtures. |
| **D-28** | Job role lookup (`RaiseRentIncrementProposalAction` / `ApplyDueRentIncrementsJob`) calls `User::role([...])` with no auth user; custom `Role::findByName()` adds `whereNull('organization_id')` → `RoleDoesNotExist`. | Job-safe, org-explicit role lookup. Hardens staff-side scoping used by P1/P2 staff actions. |

Additionally, treat the **platform-admin `Gate::before` bypass** (`users.is_platform_admin`)
as a prerequisite hardening item: it must not silently grant cross-org renter data access.
Recommendation: keep platform-admin powers explicit and audited, and scope them out of
renter/profile reads unless a platform-support flow is documented ([doc 13 DQ-02](13-gaps-and-open-questions.md); [doc 5](05-multi-tenancy.md)).

---

## 4. Target architecture

### 4.1 Entity chain (normative)

```
tenants (global identity, free, verified)
   ├─< organization_renters (org-specific profile, tenant_id NULL until linked)
   │     └─< lease_renters (org-scoped membership; role primary/co_tenant/guarantor)
   │           └─> leases (existing, org-scoped)
   └─< lease_occupants (PROPOSED, information-only; submitted_by_tenant_id = submitting renter)
         └─> leases (the lease the occupant is recorded against)
lease_guarantors (PROPOSED, DQ-45 accepted; separate relationship for non-user guarantors)
   ├─> leases
   └─> organizations (org-scoped)
renter_invitations ──> organization_renters (and org + context)
renter_audit_logs   ──> optional refs to tenant/org/profile/lease/invitation/occupant/guarantor
```

**Cardinalities:** one `Tenant` has 0..many `organization_renters` (one per org);
one `organization_renters` belongs to exactly one org and 0..1 `Tenant`, and has
0..many `lease_renters`; one `lease_renters` belongs to exactly one profile, one lease and
one org; one `Lease` has 0..many `lease_renters` (many renters per lease). One `Lease` has
0..many `lease_occupants` (Proposed), each submitted by exactly one `Tenant`; these are
**not** users, memberships or profiles and never grant access. A non-user guarantor may
additionally be recorded in a separate `lease_guarantors` relationship (DQ-45 accepted).

**Rental-history independence (confirmed):** a tenant's history is **derived from all
their `lease_renters` memberships across all organizations**, never stored inside a single
lease. There is exactly one global `tenants` row per person; `organization_renters` holds
org-owned fields and `lease_renters` holds per-lease role/status. Person data is not
duplicated per lease or per organization.

**`lease_occupants` (Proposed — occupants / family members, renamed from
`lease_co_renters`):** org-scoped with `organization_id`, `lease_id`,
`submitted_by_tenant_id`, `name`, `phone`, `mobile`, optional `email` and `relationship`,
optional identity document (NID / passport / birth certificate) + document number, optional
date of birth, `created_at`/`updated_at`. Encrypted/sensitive attributes, readable only by
the lease's org staff and the submitting renter, never by other co-tenants; append-only
audit on create/update/delete; identity documents only via a dedicated authorized document
endpoint. An occupant is **not** a tenant by default and is not financially or legally
responsible. Portal access for an occupant or guarantor requires an explicit, separate
invitation → verification → global `tenants` account → org profile → `lease_renters`
membership; never automatic. Full column list and API in
[doc 16 §7.9](16-renter-portal-api-and-data-contract.md).

#### `tenants` (global identity — reuse, minimal additions)

Columns (existing): `id`, `name`, `email` (unique, nullable), `phone`,
`email_verified_at`, `password`, `remember_token`, `timestamps`, `softDeletes`.
**Never** add `organization_id`. May add `status` (active/suspended — platform-controlled),
`mfa_secret`/`mfa_enabled` ([doc 15 FR-RP-05](15-renter-self-service-feature-spec.md), DQ-24)
and `preferences` JSON. Email is the matching **hint only**; it is never an automatic
link key (CONF-5).

#### `organization_renters` (new, org-specific profile — Proposed)

| Column | Type (concept) | Rule |
|--------|----------------|------|
| `id` | bigint PK | Surrogate key. |
| `organization_id` | FK → organizations | **Mandatory**; `BelongsToOrganization` global scope; never client-supplied. |
| `tenant_id` | FK → tenants, **nullable** | `NULL` until association; set only after verification + explicit consent. |
| `name`, `email`, `phone` | strings | Org-owned copy of contact data; email nullable; normalize for comparison. |
| `emergency_contact` | string/JSON, nullable | Org-controlled field. |
| `status` | enum `invited` / `linked` / `inactive` / `declined` | Org-local lifecycle; does not affect other orgs. |
| `timestamps`, optional `softDeletes` | | Preserve history; no hard delete once leases exist. |

Constraints: unique `(organization_id, tenant_id)` when `tenant_id` not null
(a tenant must not have two profiles at the same org); unique `(organization_id,
normalized_email)` when email not null (duplicate-profile prevention — DQ-29); indexes
on `organization_id`, `tenant_id`, `email`. A staff member may only see rows where
`organization_id` is their current org; **there is no global profile directory**.

#### `lease_renters` (new membership table — replaces `lease_tenants`)

| Column | Type (concept) | Rule |
|--------|----------------|------|
| `id` | bigint PK | |
| `organization_id` | FK → organizations | Must equal `lease.organization_id` and profile `organization_id` (integrity guard). |
| `lease_id` | FK → leases | |
| `organization_renter_id` | FK → organization_renters | The org's profile — not the global `tenants` row directly. |
| `renter_role` | enum `primary` / `co_tenant` / `guarantor` / `other` | Replaces `is_primary`; exactly one primary per lease (D-36). System-user participants only; legacy `secondary`/`co_renter` → `co_tenant` at cutover. A guarantor who is not a platform user may instead live in `lease_guarantors` (DQ-45 accepted). |
| `invitation_status` | enum `not_invited` / `pending` / `accepted` / `declined` / `expired` / `cancelled` | **Independent per renter** on the same lease. |
| `tenancy_access_status` | enum `pending` / `active` / `window` / `read_only` / `ended` / `revoked` | Drives live vs read-only access. |
| `effective_from`, `effective_to` | date (nullable `to` = open) | `valid_during` range; derive current/past from dates. |
| `started_at`, `ended_at`, `revoked_at` | timestamp, nullable | Move-in/out and explicit revocation audit. |
| `timestamps` | | |

Constraints: unique `(organization_id, lease_id, organization_renter_id)`; one primary
per `(lease_id, effective period)`; indexes on `(organization_id, lease_id)`,
`(organization_renter_id, tenancy_access_status)`, `(tenant_id via profile)`; overlap
exclusion where the DBMS supports it (DQ-14). Keep a derived `is_primary` accessor only
for transitional read code if needed.

#### `renter_invitations` (new, secure invitation — Proposed)

| Column | Type (concept) | Rule |
|--------|----------------|------|
| `id` | bigint PK | |
| `organization_id` | FK → organizations | Org scope; `BelongsToOrganization`. |
| `organization_renter_id` | FK → organization_renters | The invite targets an org profile. |
| `email` | string | Invitee address (normalized); used for matching/delivery, never authority. |
| `invitation_token_hash` | string, **unique** | Store **only** a hash of a high-entropy random token; raw token appears once in the email link. |
| `invitation_type` | enum `new_renter` / `existing_renter` | Workflow A vs B. |
| `status` | enum `pending` / `accepted` / `declined` / `expired` / `cancelled` | Single-use state machine (§5.3). |
| `expires_at` | timestamp | Default 7 days (DQ-31). |
| `accepted_at` | timestamp, nullable | Set atomically with acceptance. |
| `invited_by_user_id` | FK → users (staff) | Server-verified actor; never client-supplied. |
| `context` | JSON, nullable | Org name, property/lease label for the invite email; no sensitive PII. |
| `timestamps` | | |

Constraint: at most one `pending` invitation per `(organization_id, organization_renter_id,
email)` (partial unique index); rate-limit token validation attempts.

#### `renter_audit_logs` (new, append-only — Proposed)

Columns: `id`, `event_type` (e.g. `invitation.created/sent/accepted/declined/expired/cancelled`,
`profile.created/linked/unlinked`, `tenancy.granted/revoked`, `access.denied`),
`actor_type` (`tenant`/`user`/`system`), `actor_id`, `organization_id` (nullable for global
identity events), `tenant_id`, `organization_renter_id`, `lease_id`, `renter_invitation_id`,
`meta` JSON (**no tokens, passwords or secrets**), `ip`, `user_agent`, `created_at`.
Append-only (DB permissions/WORM), tamper-evident, restricted reads (per-org vs platform
auditors); keyed by anonymized subject id (DQ-21/DQ-40). `document_access_logs`
([doc 16 §7.4](16-renter-portal-api-and-data-contract.md)) remains the specialized
document-access log; `renter_audit_logs` is the general account-linking/tenancy log.

### 4.2 Relationship between profiles and memberships

- The **`organization_renters` profile is the org's record of the person** (contact
  fields, emergency contact, org-local status). It exists even before a global account,
  with `tenant_id = NULL`.
- A **single profile serves multiple leases at one org**: each lease is connected by a
  separate `lease_renters` row, all referencing that same profile. Contact data is
  maintained once per org, not copied per lease.
- A **single `tenants` identity has one profile per org**: `tenants.id` is referenced by
  `organization_renters.tenant_id` at Org A, Org B, etc. Each org's profile and memberships
  are isolated by `organization_id`; Org A cannot read or mutate Org B's profile/rows.
- The profile is the **authorization bridge**: the global identity never reaches a lease
  directly; it reaches a profile (via `tenant_id`), and the profile reaches leases (via
  `lease_renters`). This lets a not-yet-associated invitee have a profile with no access,
  and lets staff deactivate one org's profile without touching another org's.

### 4.3 Justification for the chain

This is identity model **C** from the research report
([report §"For a Laravel rewrite, three identity models…"](../reports/Renter%20portal%20multiple%20organizations.md)):
global identity + per-org membership + explicit context, which is the only model that
delivers both one-login UX and isolation. Adding the org-specific profile on top satisfies
the brief's requirement that each org owns its renter record while preserving the
"no duplicate global persons" GDPR rationale ([doc 15 §11.3](15-renter-self-service-feature-spec.md#113-ccpa--gdpr--dsar-implications)).

### 4.4 Decision — rename `lease_tenants` → `lease_renters`

**Recommendation: clean rename with a migration strategy.** Do **not** keep the old
pivot as the live table with new semantics.

Rationale:

- The pivot's foreign key meaning changes fundamentally: from `tenant_id` (global
  identity) to `organization_renter_id` (org profile), plus org scope and status/role/
  effective-date columns. Reusing the old name would invite code that still assumes
  "pivot row = identity link", the exact assumption the brief forbids.
- The code will be rewritten in phases 4–7, so there is no application-level backward
  compatibility requirement; a legacy-read compatibility shim is only needed for the
  transition window.

Migration strategy (no code in this document; sequence only):

1. **P1:** create `organization_renters`, `lease_renters`, `renter_invitations`,
   `renter_audit_logs` alongside the existing pivot; no writes to new membership table yet.
2. **Backfill (DQ-42):** for every existing `lease_tenants` row, create/find the org
   profile for `(lease.organization_id, tenant_id)` with `tenant_id` set (already
   associated), then insert the corresponding `lease_renters` row with role derived from
   `is_primary` and active/window status derived from the lease status. Verify counts and
   FK integrity before cutover.
3. **P4 cutover:** switch all reads/writes to `lease_renters`; keep a read-only view named
   `lease_tenants` (where the DBMS supports it) for one release to tolerate stray legacy
   reads; no dual writes.
4. **Post-P4:** drop the compatibility view and old pivot once tests and CI are green
   (DQ-37).

### 4.5 Mermaid ER diagram — target renter subsystem

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ ORGANIZATION_RENTERS : "owns (org-scoped)"
    TENANTS ||--o{ ORGANIZATION_RENTERS : "referenced by tenant_id (nullable until linked)"
    ORGANIZATION_RENTERS ||--o{ LEASE_RENTERS : "membership via profile"
    LEASES ||--o{ LEASE_RENTERS : "has renters"
    LEASES }o--|| ORGANIZATIONS : "belongs to"
    ORGANIZATION_RENTERS ||--o{ RENTER_INVITATIONS : "invited via"
    USERS ||--o{ RENTER_INVITATIONS : "invited_by"
    TENANTS ||--o{ RENTER_AUDIT_LOGS : "actor/subject"
    ORGANIZATIONS ||--o{ RENTER_AUDIT_LOGS : "org scope"
    LEASES ||--o{ LEASE_OCCUPANTS : "information-only occupants (proposed)"
    TENANTS ||--o{ LEASE_OCCUPANTS : "submitting renter (proposed)"
    ORGANIZATIONS ||--o{ LEASE_OCCUPANTS : "org scope (proposed)"
    LEASES ||--o{ LEASE_GUARANTORS : "separate relationship (proposed, DQ-45 accepted)"
    ORGANIZATIONS ||--o{ LEASE_GUARANTORS : "org scope (proposed, DQ-45 accepted)"

    TENANTS {
        bigint id PK
        string email UK "nullable, global"
        timestamp email_verified_at "required before association"
        string password
        boolean is_platform_admin "staff only — NOT here"
    }
    ORGANIZATION_RENTERS {
        bigint id PK
        bigint organization_id FK
        bigint tenant_id FK "nullable until linked"
        string name
        string email
        string phone
        string emergency_contact
        enum status "invited|linked|inactive|declined"
    }
    LEASES {
        bigint id PK
        bigint organization_id FK
        bigint unit_id FK
        date start_date
        date end_date
        enum status
    }
    LEASE_RENTERS {
        bigint id PK
        bigint organization_id FK
        bigint lease_id FK
        bigint organization_renter_id FK
        enum renter_role "primary|co_tenant|guarantor|other"
        enum invitation_status "not_invited|pending|accepted|declined|expired|cancelled"
        enum tenancy_access_status "pending|active|window|read_only|ended|revoked"
        date effective_from
        date effective_to "nullable = open"
    }
    RENTER_INVITATIONS {
        bigint id PK
        bigint organization_id FK
        bigint organization_renter_id FK
        string email
        string invitation_token_hash UK "hash only"
        enum invitation_type "new_renter|existing_renter"
        enum status "pending|accepted|declined|expired|cancelled"
        timestamp expires_at
        timestamp accepted_at
        bigint invited_by_user_id FK
    }
    RENTER_AUDIT_LOGS {
        bigint id PK
        string event_type
        string actor_type
        bigint actor_id
        bigint organization_id FK "nullable"
        bigint tenant_id FK "nullable"
        bigint organization_renter_id FK "nullable"
        bigint lease_id FK "nullable"
        json meta "no secrets"
        timestamp created_at
    }
    LEASE_OCCUPANTS {
        bigint id PK
        bigint organization_id FK "org scoped"
        bigint lease_id FK
        bigint submitted_by_tenant_id FK "submitting renter, not an occupant account"
        string name
        string phone
        string mobile
        string email "nullable, matching hint only"
        string relationship "nullable, e.g. spouse|child|parent|other"
        enum identity_document_type "nullable nid|passport|birth_certificate"
        string identity_document_number "encrypted, dedicated endpoint only"
        date date_of_birth "nullable"
        timestamp created_at
        timestamp updated_at
    }
    LEASE_GUARANTORS {
        bigint id PK
        bigint organization_id FK "org scoped (proposed, DQ-45 accepted)"
        bigint lease_id FK
        string name
        string email "nullable"
        string phone "nullable"
        boolean portal_access "OFF by default; opt-in via invitation (DQ-45 accepted)"
        timestamp created_at
        timestamp updated_at
    }
```

> `LEASE_OCCUPANTS` (renamed from the earlier conceptual `LEASE_CO_RENTERS`) and
> `LEASE_GUARANTORS` are **conceptual / Proposed**, like the other new entities above:
> no migration or code exists. `LEASE_OCCUPANTS` is deliberately separate from
> `LEASE_RENTERS` — an information-only occupant has no `tenants` row, account, membership,
> invitation or access. Primary tenants and co-tenants reach a lease through
> `LEASE_RENTERS`; non-user guarantors use the separate `LEASE_GUARANTORS` relationship
> (DQ-45 accepted), with portal access OFF by default and opt-in only via invitation.

---

## 5. Registration & association workflows

### 5.1 Workflow A — new renter (staff initiates, no immediate global account)

1. **Staff creates the org profile.** Authenticated staff (`web`/`sanctum`, current org
   from server session) submits name, email, phone, emergency contact. The server creates
   `organization_renters` with `organization_id` derived from the session, `tenant_id =
   NULL`, `status = invited`. The client never supplies `organization_id` or `tenant_id`.
2. **Secure existence check (server-side only).** The server looks up an existing global
   `tenants` row by exact normalized email. The outcome is **never returned to the caller**:
   the API response is the uniform sentence *"If an account exists, instructions have been
   sent; otherwise an invitation to register has been sent."* No existence boolean, status
   code or timing side channel is exposed (CONF-5, §5.5).
   - If a global account is found, the invitation is internally typed
     `existing_renter` and the recipient is prompted to sign in (Workflow B behaviour).
   - If none is found, it is typed `new_renter`.
3. **Invitation creation (transaction).** In one DB transaction: insert
   `renter_invitations` (`invitation_token_hash`, type, `expires_at`, `invited_by_user_id`,
   org/lease context JSON), append a `renter_audit_logs.invitation.created` event, then
   dispatch the email outside the commit (after-commit dispatch). Only the hash is stored;
   the raw high-entropy token is placed in the link once.
4. **Invitation email.** Contains the raw token link, the inviting **organization name**
   and the **property/lease label**, plus a clear "you may already have an account"
   hint. No rent amounts, unit-level PII or other org data.
5. **Renter opens the link.** The public endpoint resolves the token by hash:
   - `status != pending` or `expires_at <= now` → uniform `INVITATION_INVALID` response
     (no distinction between used/expired/cancelled to avoid an oracle); audit a denied
     attempt.
   - valid `new_renter` → proceed to email verification.
6. **Email verification (mandatory).** The renter verifies the email address via the
   existing `tenant` verification mechanism (signed verification route or the
   `tenant_password_reset_tokens` broker pattern — DQ-33). `tenants.email_verified_at`
   must be non-null **before** any profile link. An unverified email must never set
   `organization_renters.tenant_id`.
7. **Create the global account + associate (transaction).** After verification, the
   renter sets a password → create the `tenants` row → in one transaction: set
   `organization_renters.tenant_id`, set invitation `status = accepted`, `accepted_at`,
   create/activate the `lease_renters` row(s) (`invitation_status = accepted`,
   `tenancy_access_status = active`, `effective_from = now/today`), and append
   `profile.linked` + `tenancy.granted` audit events. Issue a `tenant`-guard token.
8. **Portal access activated for that tenancy only.** The account sees the new lease;
   no other org is implied.

### 5.2 Workflow B — existing renter (associate an existing global account)

1. **Staff selects "use existing renter"** and enters the email. The response is the same
   uniform "instructions sent" message; staff does not learn whether an account exists.
2. **Find-or-create the org profile.** Server finds or creates
   `organization_renters` for `(organization_id, normalized_email)`; duplicate prevention
   (DQ-29). If an already-linked profile exists for a **different** tenant, reject with a
   scoped error and audit — never silently reassign.
3. **Invitation creation (transaction).** As in Workflow A step 3, typed
   `existing_renter`, with org + property/lease context.
4. **Renter opens the link.** Must authenticate on the `tenant` guard; if unauthenticated,
   log in first, then return to the invite. The invite is not itself an auth credential.
5. **Review + explicit consent.** The renter sees the inviting org, property/lease label
   and the exact relationship being requested, then **accepts or declines**. No
   association happens before this action (CONF-5).
6. **Accept (transaction).** Guard conditions (inside the transaction, with a row lock):
   invitation `pending` and not expired; `tenants.email_verified_at` non-null;
   `organization_renters.tenant_id` is `NULL` or equals the authenticated tenant id.
   Then set the profile link, mark invitation `accepted`, create/activate `lease_renters`
   with `invitation_status = accepted` and `tenancy_access_status = active`, append audit
   events, and return the new tenancy in the account's lease list. **No new account is
   created**; the tenancy simply appears in the existing account.
7. **Decline (transaction).** Mark invitation `declined`; leave `tenant_id = NULL`; no
   membership created; append `invitation.declined` audit event. The org profile may remain
   in `declined`/`invited` state subject to retention.
8. **Cancellation / expiry.** Staff may cancel a `pending` invitation (never an accepted
   one); a scheduler marks `pending` invitations past `expires_at` as `expired`. Both are
   audited. Resend invalidates the old token and issues a new one, with attempt caps
   (DQ-31).

### 5.3 State machines (normative)

**Invitation `status`:**

```
pending ──> accepted   (renter explicit accept; terminal, single-use)
pending ──> declined   (renter explicit decline; terminal)
pending ──> expired    (scheduler at expires_at; terminal)
pending ──> cancelled  (staff cancel; terminal)
```

Only `pending` accepts any transition. Every transition is an atomic, conditional update
(`WHERE status = 'pending'` under a row lock); a second attempt gets a conflict/uniform
invalid response. `accepted_at` is set only on the pending→accepted edge.

**Profile link state:**

```
unlinked (tenant_id NULL) ──> linked (tenant_id set)
linked ──> [no reassignment; explicit audited unlink only — DQ-30]
```

**Membership `tenancy_access_status`:**

```
pending ──> active ──> window ──> read_only ──> ended
                 └──> revoked (explicit, auditable)
pending ──> declined / cancelled (invitation not accepted)
```

### 5.4 Security rules (must)

1. **No enumeration.** Staff-side profile/invite creation and all public invite endpoints
   return the uniform "if an account exists, we'll send instructions" response. Never
   expose an account-exists boolean, nor distinguish invalid/used/expired/cancelled tokens
   in the public response (one `INVITATION_INVALID` code).
2. **Hashed tokens only.** Generate a high-entropy random token; store
   `hash(token)` (`invitation_token_hash`, unique index); compare by constant-time hash
   lookup; the raw token exists only in the email link and is never logged.
3. **Single-use + expiry + cancellation.** Enforce `status = pending` and `expires_at >
   now` inside a transaction with a row lock; replay → uniform invalid. Default TTL 7 days
   (DQ-31); scheduler marks expiry; staff cancellation limited to `pending`.
4. **Explicit consent + verification.** Never auto-associate; never associate on an
   unverified email; require a `tenant`-guard authenticated renter for Workflow B.
5. **Transaction boundaries.** Profile link + invitation state + membership state + audit
   events commit atomically; any failure rolls back all. Use idempotency keys for retried
   acceptance requests.
6. **Invite token ≠ auth.** A token authorizes only the accept/decline flow; it cannot read
   leases, payments or documents. Tokens are bound to the invitation's org/profile; a
   token for Org A cannot associate a profile at Org B.
7. **Rate limiting + audit.** Throttle token validation by IP and token hash; log denied
   attempts, replay attempts and every state transition in `renter_audit_logs` with no
   secrets in `meta`.
8. **Never trust client IDs.** `organization_id`, `tenant_id`, `organization_renter_id`,
   `lease_id` and `invited_by` are derived server-side; client values are rejected or
   treated as selectors only (§6).
9. **Email change.** A global email change requires re-verification; pending invitations
   sent to the old address must be invalidated and re-sent to the new one (DQ-34).

### 5.5 API touchpoints

| Touchpoint | Auth | Purpose |
|------------|------|---------|
| `POST /organizations/{org}/renters` | staff (`auth:sanctum`) | Create org profile; uniform existence-safe response; optional invite. |
| `POST /renter-invitations` | staff | Create/resend invitation (org derived from session). |
| `POST /renter-invitations/{id}/cancel` | staff | Cancel a `pending` invitation only. |
| `GET /renter/invitations` | `auth:tenant` | Pending invitations for the authenticated account (account management). |
| `GET /renter/invitations/{id}` | `auth:tenant` | Review org/property/lease context (ids must resolve through the account). |
| `POST /renter/invitations/{id}/accept` | `auth:tenant` (B) / token flow (A) | Explicit accept; token in request body, never in query string. |
| `POST /renter/invitations/{id}/decline` | `auth:tenant` (B) / token flow (A) | Explicit decline. |
| `POST /renter/auth/register` | public | Workflow A post-verification account creation + association. |

These extend [doc 16 §2](16-renter-portal-api-and-data-contract.md#2-endpoint-inventory);
JSON examples and error codes are added there.

---

## 6. Multi-tenancy & authorization design

### 6.1 Staff side

- Staff authenticate on the existing staff guard; the current org comes from the
  **server-side session/context**, never from a request body or query parameter.
- Profile CRUD, invitation create/cancel/resend and membership assignment use
  `BelongsToOrganization` scope plus an explicit policy check for the action. A staff
  member can create/edit/invite/associate/view renter profiles **only in their own org**.
- **No global renter directory.** There is no endpoint that lists or searches `tenants`
  for staff. The internal existence check from §5.1 step 2 is a private server operation
  whose result is never exposed; it must not become a "search global renters" API.
- Staff cannot read another org's profiles, leases, payments, documents or maintenance
  requests. Any client-supplied `organization_id`/`renter_id`/`lease_id` is rejected as
  authority; foreign IDs map to `404`.
- Platform-admin bypass must not grant blanket renter-data access; scope it to genuine
  platform-support flows and audit it ([doc 13 DQ-02](13-gaps-and-open-questions.md), §3.3).

### 6.2 Renter side — authorization predicate

Resolve every request through the chain; never a global `find()` with a post-hoc check:

```
can_access(tenant R, lease L, action A):
    profile = organization_renters where tenant_id = R.id AND organization_id = L.organization_id
    if profile is null                         -> DENY (404)
    m = lease_renters where organization_renter_id = profile.id AND lease_id = L.id
    if m is null                               -> DENY (404)
    if m.invitation_status != accepted          -> DENY (404)   # never linked without consent
    if m.tenancy_access_status not in (active, window, read_only-as-per-A)
                                               -> DENY (404 or 409 LEASE_INACTIVE)
    if now not within m.effective_from..to      -> DENY (404)
    if L.organization_id != m.organization_id   -> DENY (404)   # integrity guard
    if profile.tenant_id != R.id                -> DENY (404)   # cross-renter guard
    if L is voided                             -> DENY (404)
    if L.terminal and A is transactional        -> 409 LEASE_INACTIVE / ACCESS_WINDOW_EXPIRED
    if A is a write by a co_tenant without grant-> policy decision (DQ-17)
    -> ALLOW
```

This replaces the broken `LeasePolicy::view()` predicate (D-26) and extends
[doc 15 §7.2](15-renter-self-service-feature-spec.md#72-access-decision-conceptual-predicate).

### 6.3 Isolation guarantees

- **404 for unauthorized IDs** (both not-found and forbidden) — never `200`, never a
  `403` that confirms existence ([doc 16 §4](16-renter-portal-api-and-data-contract.md#4-explicit-cross-org-rules-normative)).
- **Client IDs are selectors, never authority.** `organization_id`, `tenant_id`,
  `organization_renter_id`, `lease_id` supplied by a client can only narrow an already
  scoped query; they cannot widen it (unknown org → empty page).
- **Co-tenancy:** shared ledger, personal payment; mask other co-tenants' PII and
  individually addressed notices ([doc 15 §7.3](15-renter-self-service-feature-spec.md#73-co-tenancy-semantics)).
- **No cached single active organization** for renters; cache keys include
  `(tenant_id, organization_id, lease_id, permission_version)`.
- **One org's action cannot affect another:** every write is scoped by the org derived
  from the authenticated staff session or from the resolved membership. Revoking a
  membership touches one `lease_renters` row (and its profile status at that org) only —
  it never deletes/disables the `tenants` identity, never revokes all sessions, never
  globally flushes permission caches, and never mutates another org's profile or rows.
- **Audit** each profile link, invitation transition and tenancy grant/revoke with actor,
  org, lease and reason (§4.4).

---

## 7. Lifecycle & retention

Expected behaviour for every situation in the brief. "Preserve" means do not delete the
global identity, org profile history or financial records.

| Situation | Expected behaviour | Scope |
|-----------|--------------------|-------|
| Invited, not registered (new) | Profile `tenant_id = NULL`, `status = invited`; invitation `pending`; no portal access; expires per TTL. | One org/profile only |
| Invited to another org (existing account) | New profile at that org; pending invite; other orgs' tenancies unchanged until accept. | New org only |
| Accepted | Profile `linked`, invitation `accepted`, membership `active`; tenancy appears in the one account. | Invited org/lease only |
| Declined | Invitation `declined`; no link/membership; profile retained per policy; audit. | Invited org only |
| Expired | Invitation `expired`; profile unlinked; resend creates a new token or staff cancels. | Invited org only |
| Cancelled | Invitation `cancelled` (pending only); no access; audit. | Invited org only |
| Multiple active leases at one org | One profile, many `lease_renters` rows; all visible; no re-registration. | One org |
| Leases across orgs | One `tenants` identity, one profile per org, memberships per lease; unified "My Rentals" list with per-lease balances and no summed cross-org balance. | All authorized orgs |
| Lease expires naturally | Membership → `window`/`read_only` per policy; identity and financials preserved; no global logout. | That lease only |
| Move-out | `tenancy_access_status` = `window` (default 30 days) then `read_only` record view; AutoPay off; maintenance uploads close; final ledger immutable. | That lease only |
| Early termination | Same as move-out, with explicit audited reason; other leases/orgs unaffected. | That lease only |
| Org profile marked inactive by staff | Revoke that org's memberships/access; **other orgs' profiles and memberships unchanged**. | One org only |
| Global tenant deactivated (platform/security) | Platform-only, audited; suspend all memberships but **retain** identity and records; distinct from an org-local action. | All orgs, explicit |
| Invitation replay / expired / cancelled token | Uniform `INVITATION_INVALID`; no association; audit denied attempt. | — |
| Email changed / unverified | New association blocked until re-verified; pending invites invalidated; existing tenancies remain. | Account-wide for new links |
| DSAR / erasure | Aggregate all orgs; anonymize in place; retain surrogate keys and legally required records; propagate per DQ-20. | All orgs, compliance |

**Retention policy (configurable):** default 30-day transactional grace then a
12-month–7-year read-only record view by record type ([doc 15 §10](15-renter-self-service-feature-spec.md#10-post-move-out-access-window--retention),
DQ-16/DQ-26); `renter_audit_logs` retention is a separate decision (DQ-21/DQ-40). A lease
must not be hard-deleted once charges exist ([doc 13 D-41](13-gaps-and-open-questions.md)).
One org's retention action must never delete another org's data.

---

## 8. Subscription boundary

| Concern | Rule |
|---------|------|
| Renter accounts | **Free.** No plan, seat charge, trial or subscription gate for renters. Invitation, registration, association and portal access are not billing-gated (CONF-4). |
| Organizations | The billable SaaS customers; plans/trials/credits remain org-level (`organizations.subscription_status`, `trial_ends_at`; [doc 13 DQ-03](13-gaps-and-open-questions.md), D-29). Renter count must never be a per-seat charge. |
| Portal feature toggles | Per-org manager settings may control document visibility, online payments, partial payments and grace-window days ([doc 16 §7.5](16-renter-portal-api-and-data-contract.md#75-columns-on-existing-tables-proposed)); these are configuration, not renter billing. |
| Gateway fees | Separate, configurable policy (org absorbs vs passes through vs renter surcharge). Fee lines are **distinct from rent obligations**, never reduce `amount_due`, and any surcharge is disclosed as its own ledger line. If a surcharge is enabled it is shown explicitly to the renter (DQ-35). |
| Rent payments | Rent, late fees, deposits and credits stay in the existing domain ([doc 8](08-rent-and-invoicing.md), [doc 9](09-payments.md), [doc 15 §8](15-renter-self-service-feature-spec.md#8-balance-computation-rules-exact-formulas)); gateway-fee handling must not be conflated with them. |

---

## 9. NFRs & test strategy

### 9.1 NFRs

- Reuse existing conventions: `ApiResponse`/`ApiErrorCode`, `BelongsToOrganization`,
  guard separation, `BDT` money, ISO-8601 dates, Pest tests ([doc 15 §12](15-renter-self-service-feature-spec.md#12-non-functional-requirements)).
- **Indexing:** `organization_renters(organization_id, tenant_id, email)`,
  `lease_renters(organization_id, lease_id, organization_renter_id, access_status)`,
  `renter_invitations(invitation_token_hash, organization_id, status, expires_at)`, org
  scope on all new models; bound query cost, no N+1.
- **Security:** rate-limit auth/invite validation/download; step-up for sensitive actions
  ([doc 15 FR-RP-05](15-renter-self-service-feature-spec.md)); uniform errors; 404 for
  unauthorized IDs; hashed tokens; append-only audit with no secrets. Occupant
  (`lease_occupants`) PII is encrypted/sensitive and restricted to the submitting renter
  and that lease's org staff (FR-RP-39), never to other co-tenants; no `tenants` row,
  invitation or portal access is created for an occupant.
- **Integrity:** transactions for every association/acceptance/cancellation; DB
  constraints for uniqueness and org consistency; preserve historical financials.
- **Notifications:** invitation, acceptance, tenancy changes, rent/maintenance events via
  existing notification infrastructure ([doc 11](11-notifications.md)).
- **Docs:** docs 15/16 and this assessment must be kept in sync with implementation.

### 9.2 Negative/integration test scope

Extend the existing matrix ([doc 16 §6 NT-01…18](16-renter-portal-api-and-data-contract.md#6-negative-test-matrix),
[doc 15 §11.1](15-renter-self-service-feature-spec.md#111-owasp-style-negative-tests-all-must-be-in-ci)):

| ID (new) | Case | Expected |
|----------|------|----------|
| NT-19 | Invitation token replay after acceptance | Uniform `INVITATION_INVALID`; no second association; audit event. |
| NT-20 | Expired invitation token | Uniform invalid; no association. |
| NT-21 | Cancelled invitation token | Uniform invalid; no association. |
| NT-22 | Email enumeration via staff profile/invite create and public invite | Identical uniform response for existing/non-existing email; no distinguishing header/status/timing. |
| NT-23 | Cross-org profile access by staff or renter | `404`; zero org-B fields leaked. |
| NT-24 | Associate with unverified email | Association blocked; `tenant_id` remains NULL; no membership. |
| NT-25 | Accept invite for another tenant (token/account mismatch) | `404`/`409`; no link; audit denied attempt. |
| NT-26 | Duplicate org profile (same email at one org) | Prevented by unique constraint; scoped `DUPLICATE_ORG_RENTER`; no duplicate rows. |
| NT-27 | Client-supplied `organization_id`/`tenant_id`/`organization_renter_id` on create/accept | Rejected/ignored; server-derived values only. |
| NT-28 | Cross-org invitation acceptance (token from Org A used with Org B context) | `404`; token bound to its org/profile. |
| NT-29 | Multi-renter lease: one renter declines, other accepts | Independent statuses; accepted renter gets access; declined gets none. |
| NT-30 | Transaction rollback on acceptance failure | No half-linked profile, no orphan membership, no audit event committed. |
| NT-31 | Cross-lease / cross-org access to an occupant (`lease_occupants`) record (doc 16 §6) | `404 OCCUPANT_NOT_FOUND`; no name, phone, mobile or org fields leaked; no `tenants` row, account or invitation created. |
| NT-32 | Occupant identity-document exposure (doc 16 §6) | Document type/number absent from list/detail responses; only the dedicated authorized endpoint returns them; unauthorized access → `404 OCCUPANT_DOCUMENT_NOT_AVAILABLE`; append-only audit event present with no document values. |

**Unit scope:** token hashing/constant-time compare; state-machine transition legality;
uniqueness rules; authorization predicate branches; balance formulas ([doc 15 §8](15-renter-self-service-feature-spec.md#8-balance-computation-rules-exact-formulas));
gateway-fee separation.

**Integration/feature scope:** Workflow A end-to-end (create → verify → register →
activate); Workflow B end-to-end (invite → sign in → accept → tenancy appears, and decline);
one tenant across multiple orgs; multiple renters on one lease; scoped revocation with
closed A / active B in one session; audit assertions (event present, append-only, no
secrets, correct org scope); lease-end preservation of identity/financials; renters-free
policy check (no billing records created for a tenant).

**CI gating:** the actor–resource–action authorization regression matrix
([doc 15 §11.1](15-renter-self-service-feature-spec.md#111-owasp-style-negative-tests-all-must-be-in-ci))
plus NT-19…32 must block PRs. Occupant tests (NT-31/32) additionally assert that no
`tenants` row, login or invitation is created for an occupant and that only the submitting
renter / that lease's org staff can read their PII.

**Tracked test decisions:** DQ-43 is **ACCEPTED / RESOLVED** (Planned — not implemented):
tests must assert that a `manual_approval` proposal is raised
`rent_increment_proposal_lead_days` days **before** the due date (default 7, `0` = on the
due date; org default), that `effective_from` is still the original due date, that
admins/managers are notified at raise time, that no duplicate proposal is raised while one
is pending, and that `auto` mode still applies only on the due date. DQ-44 (invoice
generation/delivery retry counts and intervals) is **ACCEPTED / RESOLVED** (normative): tests
must assert max 3 attempts (initial + 2 retries), 15-minute then 1-hour backoff, hard bounce
stops retries, `invoice_delivery_failed` after final failure with admin alerts in-app and by
email plus a manual resend action, in-app notification independent of mail failure, audit
logging, delivery-only retries, and bounded generation-failure backoff that skips the
`(lease, period)` without a partial/zero charge. DQ-45 (guarantor entity / default portal access) is **ACCEPTED / NORMATIVE**:
tests must assert the separate `lease_guarantors` relationship and portal access OFF by
default (opt-in only via invitation). DQ-07 itself is **resolved**
(doc 13 §5) — the planned schedule test asserts one charge and one delivery per
`(lease, period)` (FR-RENT-14), but no scheduler exists yet.

---

## 10. Phased implementation plan

> **No code until this plan is approved.** Each phase must be complete and tested before
> the next begins. Prerequisite defects (§3.3) are resolved before Phase 1.

| Phase | Deliverables | Exit criteria | Depends on |
|-------|--------------|---------------|------------|
| **P1 — Global identity + org-specific profiles** | `organization_renters` table/model with `BelongsToOrganization`, nullable `tenant_id`, uniqueness, status; staff-scoped CRUD (no global directory); profile link state; D-27 fixtures fixed; backfill design (DQ-42) documented. | Org A cannot see/list Org B profiles; duplicate rules enforced; `tenant_id` cannot be set without verification+consent; no global search endpoint. | CONF-1…5; D-25…D-28 fixes; DQ-02, DQ-29, DQ-30, DQ-42. |
| **P2 — Invitations & registration** | `renter_invitations` (hash/expiry/type/status); Workflow A; email verification enforcement; uniform responses; cancel/resend; public token endpoints; audit hooks. | New renter can register, verify and activate a tenancy; NT-19…22, NT-26 pass; no email enumeration. | P1; DQ-31, DQ-33, DQ-34. |
| **P3 — Existing-account association & acceptance** | Workflow B accept/decline; transaction + row lock; profile link; org/lease context in invite; pending invitations in account management; audit events. | Existing renter accepts → new tenancy appears without new account; decline leaves no link; replay blocked (NT-19, NT-24, NT-25, NT-28). | P1, P2; DQ-30, DQ-34. |
| **P4 — Multiple renters per lease** | Rename `lease_tenants` → `lease_renters` (§4.4); role/invitation/access status + effective dates; one-primary rule; backfill + compatibility view; per-renter invitation status. | Many renters/lease; one profile→many leases; one tenant→many orgs; no one-lease-one-renter assumption; backfill verified; NT-29 passes. | P1–P3; DQ-14, DQ-37, DQ-39, DQ-42. |
| **P5 — Renter auth/authz** | Guard wiring on new endpoints; predicate §6.2; 404 semantics; cache keys; co-tenant masking; D-26 fixed; platform-admin bypass hardened. | Full authz regression suite green; guard isolation; no client ID trusted; closed-A/active-B in one session. | P4; DQ-04, DQ-17. |
| **P6 — Dashboard** | Dashboard, My Rentals, notifications center; unified cross-org list; three balance figures; qualifier chain; read-only history. | Scenario matrix S1–S5 ([doc 15 §4.2](15-renter-self-service-feature-spec.md#42-scenario-matrix-expected-visibility--access)) passes; no cross-org summed balance. | P5; DQ-15, DQ-18 (Resolved), DQ-22. |
| **P7 — Rent/payments/documents/maintenance** | Ledger, statements, signed URLs + access logs, Stripe intent, manual payments, maintenance with attachments/comments; payer identity (DQ-05); D-25 fixed; gateway-fee policy. | Payment/receipt/document tests pass; fees separate from rent; audit assertions; NT-01…18 still green. | P6; DQ-05, DQ-08, DQ-11, DQ-13, DQ-25, DQ-35. |
| **P8 — Notifications, audit & tests** | `renter_audit_logs`; scheduled invitation expiry/reminders; retention jobs; full negative suite NT-01…30; docs 15/16 synced; definition of done. | CI green with all authorization/invitation tests; append-only audit verified; docs consistent; renters-free policy verified. | P1–P7; DQ-16, DQ-21, DQ-26, DQ-40. |

**Approval gate:** this document and all DQ decisions are approved/accepted;
delivery now follows the feature-wise gates in
[doc 18](18-feature-release-plan.md) instead of this historical phase table.
A feature is not complete until its exit criteria and the accumulated negative
suite are green.

---

## 11. Acceptance-criteria traceability

| # | Acceptance criterion (from brief) | Phase | Satisfying test / evidence |
|---|-----------------------------------|-------|----------------------------|
| AC-1 | Staff can create an org renter profile and invite a new renter | P1, P2 | Feature test: staff profile create + invite; uniform response; NT-22, NT-26. |
| AC-2 | Renter can register and activate without a new account when one exists | P2, P3 | Workflow B end-to-end: existing account accepts → tenancy appears; no duplicate `tenants` row. |
| AC-3 | One renter has leases with multiple organizations | P1, P4 | Cross-org fixture S3/S4; unified list; org isolation assertions. |
| AC-4 | One lease has multiple renters with independent status | P4 | NT-29; per-renter `invitation_status`/`tenancy_access_status`; one-primary test. |
| AC-5 | Organizations are isolated (no cross-org renter data) | P1, P5 | NT-02, NT-03, NT-23; staff scope test; no global directory endpoint. |
| AC-6 | Lease termination preserves the global account and financials | P4, P7 | Lifecycle test: closed A / active B same session; identity + ledger retained; scoped revocation only. |
| AC-7 | Renters are not charged; no renter subscription | P8, §8 | Policy test: no billing/subscription rows for tenants; gateway-fee separation test. |
| AC-8 | No auto-association without verification + consent | P1, P2, P3 | NT-24; unverified association blocked; decline test; audit shows explicit consent. |
| AC-9 | Invitation tokens are secure, single-use, expirable, cancellable | P2, P3 | NT-19, NT-20, NT-21, NT-28; hash-only storage assertion; replay audit. |
| AC-10 | All scenarios are tested | P5–P8 | S1–S5 matrix + NT-01…30 + Workflow A/B integration + audit assertions; CI gating. |

---

<a id="12-open-decisions-continue-after-dq-28-from-doc-15"></a>

## 12. Decisions DQ-29…DQ-42 — ACCEPTED (continue after DQ-28 from doc 15)

> Decision status: DQ-29 through DQ-42 were accepted by the product owner on 2026-11-24 exactly as recommended below. They are now normative requirements, not open questions. With the product owner's "proceed with your recommendations" decision for all remaining open questions, **all DQs 01–45 are now ACCEPTED / RESOLVED**; the earlier decisions are recorded in §12.1 below and in doc 13 §5 / doc 15 §14 (Planned where the feature is not implemented).

Doc 15 §14 ends at **DQ-28**. The following are new; doc 15 §14 is updated to reference
them. Recommendations are given for each.

| ID | Decision (accepted) | Recommendation (now normative) | Blocks |
|----|---------------|----------------|--------|
| DQ-29 **(ACCEPTED)** | Duplicate org-profile rule: unique by `(org, email)`, `(org, phone)`, or `(org, tenant_id)`? | Partial unique indexes on normalized email and non-null `tenant_id`; phone as a soft duplicate warning only. | P1 |
| DQ-30 **(ACCEPTED)** | Can an org profile be reassigned to a different global tenant? | No. `linked` is terminal; unlink only via an explicit, audited platform action. | P1/P3 |
| DQ-31 **(ACCEPTED)** | Invitation TTL and resend policy. | 7-day default; resend invalidates old token, caps attempts (e.g. 3), audits each resend. | P2 |
| DQ-32 **(ACCEPTED)** | Does cancelling an invitation revoke an already-accepted tenancy? | No — cancel applies to `pending` only; revocation is a separate, audited tenancy action. | P3 |
| DQ-33 **(ACCEPTED)** | Verification mechanism: reuse `tenant` broker vs dedicated signed verify route. | Reuse the existing broker pattern for password/reset, add a dedicated signed verification route; token never grants API auth. | P2 |
| DQ-34 **(ACCEPTED)** | Effect of global email change on pending invitations and existing links. | Re-verify; invalidate/re-send pending invites; existing linked tenancies unchanged. | P2/P3 |
| DQ-35 **(ACCEPTED)** | Gateway-fee ownership and presentation. | Org-level config; absorbed by default; if passed through, separate disclosed ledger line, never netted against rent. | P7 |
| DQ-36 **(ACCEPTED)** | Authority for global tenant deactivation vs org-local profile inactive. | Platform-only for global suspension (audited); org-local action affects only that org. | P5/P8 |
| DQ-37 **(ACCEPTED)** | `lease_tenants` → `lease_renters` cutover window and compatibility-view lifetime. | Backfill in one release; read-only view for one release; drop in the following minor. | P4 |
| DQ-38 **(ACCEPTED)** | Required vs optional org profile fields (`emergency_contact`, custom fields). | Require name/email/phone; emergency_contact optional; extra fields deferred to org config. | P1 |
| DQ-39 **(ACCEPTED)** | Lease activation when one of several invitees declines. | Independent per-renter status; accepted renters get access; no lease-wide block. | P4 |
| DQ-40 **(ACCEPTED)** | Audit retention and cross-org audit readers (ties to DQ-21/DQ-26). | Per-org readers see own org; platform auditors see all; retention by event class. | P8 |
| DQ-41 **(ACCEPTED)** | May staff ever learn whether an email has a global account? | Never via API; internal check only, uniform response; no global directory. | P2 |
| DQ-42 **(ACCEPTED)** | Backfill of existing `lease_tenants` rows into profiles + `lease_renters`. | Create/find one profile per `(org, tenant)` with `tenant_id` set; membership active/window from lease status; verify counts. | P1/P4 |

**Resolved by the confirmed brief (no longer open):** DQ-14 (identity model C — global
`tenants` + org-scoped membership), DQ-18 (unified cross-org "My Leases" view is the
aggregated differentiator), DQ-23 (invite-first with verification; `tenants` is the global
table). See [doc 15 §14](15-renter-self-service-feature-spec.md#14-open-decisions-dq-14-onward-extending-doc-13).

**Decisions after DQ-42** (all recorded in
[doc 13 §5](13-gaps-and-open-questions.md#5-open-decisions-dq)):

- **DQ-43 — ACCEPTED / RESOLVED** (Planned — not implemented): a `manual_approval`
  proposal is raised a configurable number of days **before** the due date — per-lease
  `rent_increment_proposal_lead_days`, default **7** (`0` = on the due date), with an
  optional org default in `organizations.settings`; `effective_from` remains the original
  due date and notifications fire at raise time (doc 8 §7–§8, doc 11 §2.1).
- **DQ-44 — ACCEPTED / RESOLVED (normative; recommendation accepted 2026-11-24):** exact
  invoice generation/delivery retry policy — max **3 attempts total** (initial + 2 retries),
  **15-minute then 1-hour** backoff, a **hard bounce stops retries immediately**; after final
  failure mark `invoice_delivery_failed`, alert admins in-app and by email, and expose a manual
  "resend invoice" action; failed email never suppresses the in-app notification, every
  outcome is audit-logged; retries apply to delivery only (never regenerate the charge or
  re-notify a channel that already succeeded); generation failures get the same bounded
  retry/backoff, then alert admins and skip that `(lease, period)` without a partial/zero charge.
- **DQ-45 — ACCEPTED / NORMATIVE (recommendation accepted):** guarantors get their own
  entity and default portal access. **Resolution (now normative):** a separate
  `lease_guarantors` relationship, portal access **OFF** by
  default and opt-in only via invitation → verification → global `tenants` account → org
  profile → `lease_renters` membership.

DQ-43 does not alter the accepted DQ-29…DQ-42 requirements above. DQ-07 (configured
invoice schedule) is separately **resolved** as a planned, not-yet-implemented feature
(§2.2, doc 8 §10).

### 12.1 Earlier decisions — ACCEPTED / RESOLVED (DQ-01…DQ-13, DQ-15…DQ-28)

> Product owner decision (2026-11-24): "proceed with your recommendations" for all remaining
> open decisions. All DQs 01–45 are now accepted / resolved. DQ-07, DQ-14, DQ-18, DQ-23 and
> DQ-29…DQ-45 were already closed and are unchanged here; DQ-04 was resolved by the confirmed
> brief. Status is **Planned — not implemented** where the feature is not yet built. Full
> normative text: [doc 13 §5](13-gaps-and-open-questions.md#5-open-decisions-dq) and
> [doc 15 §14](15-renter-self-service-feature-spec.md#14-open-decisions-dq-14-onward-extending-doc-13).

| ID | Resolution (ACCEPTED / RESOLVED — normative) | Status |
|----|-----------------------------------------------|--------|
| DQ-01 | Membership pivot (`organization_user`) + active-org session for one user managing multiple companies; never mutate a single `organization_id`. Planned. | Planned — not implemented |
| DQ-02 | Separate platform identity/guard + `platform_admins` table; remove the `is_platform_admin` boolean + `Gate::before` bypass from the target design. Platform staff get explicit `platform.*` abilities and metadata-only projections. Planned. | Planned — not implemented |
| DQ-03 | Subscription gating reads `organizations.subscription_status` + `trial_ends_at`; add a `credits` column to organizations only if usage billing is later adopted; fix/replace `CheckPlanStatus`. Planned. | Planned — not implemented |
| DQ-04 | Resolved by confirmed brief — renters use lease-membership (ReBAC) checks; no Spatie roles on the `tenant` guard. | Resolved by confirmed brief |
| DQ-05 | Nullable polymorphic payer on payments (`paid_by_tenant_id` alongside `paid_by_user_id`), so renters can pay directly. Planned. | Planned — not implemented |
| DQ-06 | Both a DB unique index on `(lease_id, period_start)` and an action-level guard for charges. | Planned — not implemented |
| DQ-08 | Late fee = flat `late_fee_amount` (or % of `amount_due` when `late_fee_type=percentage`), applied ONCE per charge after `late_fee_grace_days` past due; posted as its own append-only ledger line; no compounding; default 0 disables it. Planned. | Planned — not implemented |
| DQ-09 | If a proposal is reviewed after `effective_from`, clamp the new rate's effective date to the review date (later of proposal effective date and approval date); no retroactive re-billing; manager may create a separate adjustment charge. | Planned — not implemented |
| DQ-10 | Refunds are new rows with `status=refunded` and a negative allocation against `amount_paid`; original payment amount is never mutated. | Planned — not implemented |
| DQ-11 | Overpayments become a lease-level credit balance, applied to oldest open charges first, then the next due charge; displayed separately. | Planned — not implemented |
| DQ-12 | SLA clock = wall-clock hours (`+N` hours by priority) in UTC; business-hours calendar deferred. | Planned — not implemented |
| DQ-13 | Maintenance comments/attachments use a polymorphic author (`User` or `Tenant`) so renters can participate. | Planned — not implemented |
| DQ-15 | Three per-lease figures — Balance Due (posted past + current), Full Balance (includes future/unposted), and running ledger balance; no cross-org summed balance. | Planned — not implemented |
| DQ-16 | 30-day transactional grace after move-out, then read-only record view; configurable per org; applies to normal move-out and eviction. | Planned — not implemented |
| DQ-17 | Co-tenants see the shared lease ledger; each records their own payment; mask other participants' PII. | Planned — not implemented |
| DQ-19 | Message-only dispute/correction in v1 (no first-class dispute object); corrections are new append-only ledger entries with renter notification. | Planned — not implemented |
| DQ-20 | Organization is controller of its renter data, Zoniq is processor; DSAR aggregation across orgs is available only to the renter/platform, per-org exports remain org-scoped; no cross-org disclosure without consent. | Planned — not implemented |
| DQ-21 | Append-only audit tables enforced by DB-level INSERT-only grants; org staff read only their org; platform auditors read all; retention by event class (security/auth 12 months, financial 7 years). | Planned — not implemented |
| DQ-22 | Unified cross-org "My Leases" list; renters have no active-org state. | Planned — not implemented |
| DQ-24 | TOTP MFA optional by default, with step-up required for document download, payment and account changes. | Planned — not implemented |
| DQ-25 | Signed URL TTL 15 minutes, with mandatory serve-time membership recheck. | Planned — not implemented |
| DQ-26 | Retention by record type — financial records 7 years, lease documents 7 years after lease end, operational notifications 12 months; all configurable per org. | Planned — not implemented |
| DQ-27 | Store immutable generated PDFs (dompdf) at first generation; never regenerate silently; corrections create new versions. | Planned — not implemented |
| DQ-28 | Refund to the original payment method; overpayment shown as credit balance. | Planned — not implemented |

---

> **Bottom line:** the existing scaffold already supplies the right identity, guard and
> isolation primitives; the gap is the **organization-specific profile + invitation +
> membership layer**, which the current specs do not model. Approve this plan (all DQs
> 01–45 are now accepted / resolved) before any code is written. Preserve the global `tenants`
> identity, never expose a global renter directory, and never associate an account without
> verification and explicit consent.
