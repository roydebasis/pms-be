# 15 — Renter Self-Service Portal — Feature Specification

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

> **Status (historical): specification only — no code written at the time.**
> This document specifies the renter-facing (software *Tenant* / *Renter*) self-service
> portal for multi-organization renters. It defines behaviour, authorization,
> balances, document handling, security and acceptance criteria. It is a
> **design deliverable**: no PHP, migrations, controllers, policies, routes or
> API implementation were created or changed to produce it. Items that require a
> schema or endpoint change are marked **Proposed**; all DQ decisions affecting
> them are accepted and recorded in [doc 13](13-gaps-and-open-questions.md).

---

## 1. Purpose

This specification closes the gap recorded in [13-gaps-and-open-questions.md](13-gaps-and-open-questions.md)
(D-16 "Renter auth endpoints + renter portal", FR-AUTH-08, FR-LEASE-09, US-7) and
turns the research in [the synthesized research report](../reports/Renter%20portal%20multiple%20organizations.md)
into a development-ready contract.

The load-bearing scenario is deliberately narrow but high-value: **one renter
identity can hold leases with several organizations at once**, including a closed
lease at Organization A and an active lease at Organization B. Zoniq already has
the two prerequisites — a separate `Tenant` model on the `tenant` guard and a
`lease_tenants` pivot — but lacks effective-dated membership, a narrowly
authorized cross-org read path, a three-number balance model, and signed-document
/audit plumbing ([report §"Zoniq can ship a cross-org record view"](../reports/Renter%20portal%20multiple%20organizations.md)).

**Differentiator (first-class feature, not polish):** research found that **no
surveyed vendor offers a true cross-organization "my leases everywhere" aggregate
view** — AppFolio refuses to merge accounts across management companies, Yardi's
"one login" is scoped to one operator, and Origin Tech requires a separate
sign-in per organization ([report §"Every vendor portal stops at the organization
boundary"](../reports/Renter%20portal%20multiple%20organizations.md);
[cross_org_renter_identity.md](../research_notes/Renter%20portal%20multiple%20organizations/cross_org_renter_identity.md)
Q1; [multi_org_data_model.md](../research_notes/Renter%20portal%20multiple%20organizations/multi_org_data_model.md)
Q2 inference). FR-RP-07 (unified "My Leases") is therefore the flagship feature
and must be built on the membership-derived authorization model in §8, never as
an unscoped query with a friendly UI.

## 2. Status, reading guide and related documents

### 2.1 Status labels used here

| Label | Meaning |
|-------|---------|
| **Proposed** | New capability / schema / endpoint specified here, not yet implemented; all decisions accepted, scheduled in [doc 18](18-feature-release-plan.md). |
| **Planned** | Already described elsewhere in the suite but not built. |
| **Implemented** | Exists in the current scaffold (e.g. `tenants` table, `tenant` guard config). |
| **DQ-nn (accepted)** | Decision is resolved; the label is historical traceability only. |

Must / Should / May are used in the RFC-2119 sense, matching
[README.md §4](README.md).

### 2.2 Reading guide

- Read [01-vision-and-scope.md](01-vision-and-scope.md) §2 and §3.6 first for the
  **terminology** and the renter persona.
- Read [03-domain-model.md](03-domain-model.md) §2 and [04-database-schema.md](04-database-schema.md)
  §2.3/§4.2 for the existing `Tenant` and `lease_tenants` structures.
- Read [06-authentication-and-authorization.md](06-authentication-and-authorization.md)
  for the guard model and [07-api-specification.md](07-api-specification.md) for the
  envelope/error conventions that [document 16](16-renter-portal-api-and-data-contract.md)
  extends.
- The machine-readable contract for this feature is
  [16-renter-portal-api-and-data-contract.md](16-renter-portal-api-and-data-contract.md);
  this document is the behavioural "why" and "what".
- Research sources:
  - [reports/Renter portal multiple organizations.md](../reports/Renter%20portal%20multiple%20organizations.md)
  - [research_notes/.../cross_org_renter_identity.md](../research_notes/Renter%20portal%20multiple%20organizations/cross_org_renter_identity.md)
  - [research_notes/.../multi_org_data_model.md](../research_notes/Renter%20portal%20multiple%20organizations/multi_org_data_model.md)
  - [research_notes/.../billing_balance_visibility.md](../research_notes/Renter%20portal%20multiple%20organizations/billing_balance_visibility.md)
  - [research_notes/.../renter_portal_features.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_features.md)
  - [research_notes/.../renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md)

### 2.3 Terminology (critical — do not drift)

| Term used here | Meaning | Code representation |
|----------------|---------|---------------------|
| **Organization** | The management company / SaaS tenant; the unit of data isolation. | `organizations`, `leases.organization_id`. |
| **Tenant / Renter (global identity)** | The *person* renting a unit. One account across several organizations; the only renter login/identity. | `tenants`, `App\Models\Tenant`, `tenant` guard. **Confirmed:** global identity is `tenants`, not `users` ([doc 17 §1.2 CONF-1/2](17-renter-architecture-assessment-and-plan.md#12-governing-confirmed-decisions)). |
| **Organization renter profile** | An organization's **own** record of a renter, referencing the same global identity; `tenant_id` is nullable until association. Org controls its own fields. | `organization_renters` (**Proposed** — [doc 17 §4.1](17-renter-architecture-assessment-and-plan.md#41-entity-chain-normative)); new, absent from current code. |
| **Membership** | The org profile ↔ lease relationship; the authorization source of truth. One profile may serve many leases at one org. | `lease_renters` (**Proposed** — org-scoped, effective-dated, with role/status); **supersedes `lease_tenants`**, which is to be renamed/migrated ([doc 17 §4.4](17-renter-architecture-assessment-and-plan.md#44-decision--rename-lease_tenants--lease_renters)). |
| **Primary tenant / renter** | Exactly one per lease; financially and legally responsible; default notice recipient. | `lease_renters.renter_role = primary` (one per lease); evolves from `is_primary`. |
| **Co-tenant** | A full participant with their own global identity and their own portal access. The role is **per membership**: the same person may be primary on one lease and co-tenant on another. | Additional `lease_renters` rows with `renter_role = co_tenant`. |
| **Occupant / family member** | A household member who is **not** a platform user by default and is **not** financially or legally responsible. Must **not** be automatically treated as a tenant. | `lease_occupants` (**Proposed** — separate record, org-scoped, `lease_id` + submitting `tenant_id`; no global account, invitation or portal access by default; FR-RP-38/39, doc 16 §7.9). |
| **Guarantor** | Usually a **separate relationship**, not a tenant membership; not a `tenants` record by default. | `lease_guarantors` (**Proposed**, DQ-45 accepted) or `lease_renters.renter_role = guarantor` when the guarantor is a platform user. |
| **Renter invitation** | Secure, single-use, expiring invitation used to register a new renter or associate an existing global account with an org profile. | `renter_invitations` (**Proposed** — hashed token, type, status, expiry). |

> The word "tenant" is overloaded across the codebase. In this document **Organization
> = management company** and **Tenant/Renter = the person**. Never use a renter's
> identity as the isolation boundary; use `organization_id` on the data row and org-profile
> membership on `lease_renters`. The global identity remains a single `tenants` row; each
> organization holds its own `organization_renters` profile referencing it. This supersedes
> the earlier "no shared renter profile row inside an organization" wording in §4.1 —
> profiles are allowed and required, but are strictly org-scoped and never global. See
> [doc 17](17-renter-architecture-assessment-and-plan.md) for the confirmed target model.
>
> **Participant taxonomy (confirmed):** role belongs to the **membership**, not the
> person. One global `tenants` row per person; org-specific profiles hold org-owned fields;
> `lease_renters` memberships hold per-lease role (`primary` / `co_tenant` / `guarantor` /
> `other`) and status. **Rental history is derived from all of a tenant's memberships
> across all organizations** — it is never stored inside a single lease, and person data
> is never duplicated per lease. Occupants / family members and non-user guarantors are
> separate records by default; portal access for any of them requires an explicit,
> separate invitation → verification → global account → org profile → `lease_renters`
> membership, and is never automatic.

## 3. Scope and personas

### 3.1 In scope

- One global renter identity (`tenants`) authenticating on the `tenant` guard.
- **Organization-specific renter profiles (`organization_renters`)** — each organization
  maintains its own renter record, with `tenant_id` nullable until association, and has
  independent control of its profile fields; no global renter directory for staff.
- **Invitations and account association** — secure, single-use, expiring invitations for
  (A) new renters and (B) existing global accounts, with email verification and explicit
  consent before any profile is linked or tenancy activated; pending invitations visible
  in account management.
- Discovery of leases across all organizations the renter is attached to, resolved as
  tenant → org profile → membership → lease.
- Lease terms/documents, balances and itemized ledger, payments, maintenance,
  notices/messages, global profile and notification preferences.
- Multiple system-user renters on one lease (primary / co-tenant / guarantor via
  `lease_renters`) with independent invitation/access status; occupants recorded separately
  in `lease_occupants`; and one renter on many leases at many organizations, with rental
  history derived from all memberships rather than stored in any single lease.
- Post-move-out access window and longer-lived read-only record view.
- Isolation guarantees so Organization A never sees the renter's Organization B activity.

### 3.2 Personas

| Persona | Description | Portal needs |
|---------|-------------|--------------|
| **P-RP-1 — Single-org renter** | One active lease at one organization. | Baseline portal (documents, balance, pay, maintenance). |
| **P-RP-2 — Multi-org renter** (primary) | Active leases at Organizations A and B, or a closed A + active B. | Unified "My Leases" with qualifiers; per-lease isolation; cross-org aggregate. |
| **P-RP-3 — Former renter** | Lease ended/move-out; inside or past the grace window. | Read-only history; settle final balance within window; retained record view. |
| **P-RP-4 — Co-tenant** | Secondary renter on a shared lease. | Shared ledger, personal payment, masked co-tenant PII. |
| **P-RP-5 — New invitee** | Invited but not yet activated; or self-registering. | Invite acceptance, email verification, exact-email/account linking. |

### 3.3 Goals

| ID | Goal |
|----|------|
| G-RP-1 | One renter identity, one login, no per-organization re-registration. |
| G-RP-2 | A renter sees **exactly** the leases they reach through memberships — across organizations — and nothing else. |
| G-RP-3 | Closing a lease at Organization A revokes A access without affecting an active lease at Organization B. |
| G-RP-4 | Expose the balance as three distinct, correct figures over an append-only itemized ledger. |
| G-RP-5 | Protected documents via private storage + authorize-before-sign + short-lived signed URLs + access logging. |
| G-RP-6 | Time-boxed post-move-out transactional access plus a separate read-only record view. |
| G-RP-7 | Prove isolation with an actor–resource–action negative test suite in CI. |

### 3.4 Non-goals

- No staff/organization administration features (out of scope for the renter portal).
- No cross-organization **write** path: a renter never writes data "globally"; every
  write is scoped to one lease and its organization.
- No general-ledger double entry, tax filing or bank reconciliation.
- No portable "rental resume" / tenant-driven sharing product (possible future layer
  on the differentiator; see DQ-18).
- No e-signature integration (the existing `document_path`/`signed_at` pair is view-only).
- No application code, migrations or endpoints in this deliverable.
- No automated dispute workflow in v1 (no surveyed vendor has one — see DQ-19);
  disputes route to the organization via a message.

## 4. Multi-organization scenario (normative)

### 4.1 Scenario statement

Renter **R** holds lease **L-A** with **Organization A** (management company A) and
lease **L-B** with **Organization B**. A may be closed/terminated; B may be active;
R may later add **L-C** with **Organization C**. Requirements:

1. **Authentication is one identity.** R logs in once on the `tenant` guard as a
   single `Tenant` row (the confirmed global identity — [doc 17 CONF-1](17-renter-architecture-assessment-and-plan.md#12-governing-confirmed-decisions)).
   There is no per-organization renter *account/login* and no automatic merge on
   email/phone (email is a *matching hint only* — DQ-14/DQ-23, both now resolved by the
   confirmed brief; [cross_org_renter_identity.md](../research_notes/Renter%20portal%20multiple%20organizations/cross_org_renter_identity.md)
   Q2 inference). **Each lease has an organization-specific renter profile**
   (`organization_renters`) belonging to that lease's organization and referencing R's
   single `tenants` row; the profile is linked only after verification + consent.
2. **Discovery is membership-derived.** `GET /renter/leases` starts from
   `auth('tenant')->id()` → org-specific profiles (`organization_renters.tenant_id`)
   → memberships (`lease_renters.organization_renter_id`) → leases. It must never be a
   generic org-scoped lease query with a client-supplied `organization_id`.
3. **A closed lease is retained in history; access is revoked appropriately.**
   Closing L-A ends its `lease_renters` membership (effective end date / access state) so
   live actions (pay, maintain, sign) are denied and the lease moves to read-only/history.
   Its documents and final ledger are retained per §10. The `Tenant` identity and its
   sessions are **not** deleted or globally revoked.
4. **B remains fully accessible.** Revocation at A is scoped to A's membership; every
   authorization check re-evaluates membership per lease, so B (and C) continue to work
   in the same session.
5. **Isolation is absolute.** Organization A's staff and A-scoped data paths never
   see R's B activity: each organization holds **only its own** `organization_renters`
   profile and `lease_renters` rows (there is no *global* renter directory or shared
   cross-org profile); A's ledger contains only L-A rows; documents are stored under
   org/lease-namespaced keys; audit events are org-scoped.
6. **No cached single "active organization".** The renter portal is *not* a staff-style
   active-org switcher. Membership scope is recomputed per request; any cache key
   must include renter id + org id + lease id + permission/version.

### 4.2 Scenario matrix (expected visibility & access)

Legend: **Full** = view + pay + create requests + download documents (subject to org
settings); **Read-only** = view ledger/history + download retained documents, no
writes; **None** = not discoverable, 404 on direct ID; **Window** = transactional
access only during the post-move-out grace period (§10).

| # | State | `GET /renter/leases` shows | L-A (Organization A) | L-B (Organization B) | Billing / docs | Org-A staff sees |
|---|-------|----------------------------|----------------------|----------------------|----------------|------------------|
| S1 | Lease at A **closed only** (no B) | L-A in **History** (read-only if within retention; retained record beyond) | History / read-only; transactional actions denied; final ledger + documents retained | n/a | Final ledger view + retained docs; no new payments; final statement downloadable | Their own L-A history only (nothing about other orgs) |
| S2 | Lease at B **active only** (no A) | L-B in **Current / Upcoming** (Full) | n/a | Full | Live ledger, pay, documents, maintenance | Nothing (no A lease) |
| S3 | **Both active** (A + B) | **Both** in Current, active-first then newest start date; each card qualified by org → property/address → unit → lease | Full | Full | Per-lease balances; **no cross-org aggregate balance number** (only a list) | Only L-A activity |
| S4 | **A closed + B active** | L-A in History (read-only/window), L-B in Current (Full) | History/read-only (Window for final payment); closed access cannot disable B | Full — unaffected | Separate per-lease balances; A retained docs | Only L-A history; cannot see L-B exists |
| S5 | **Future C** added later | L-C appears in Current/Upcoming on invite acceptance; A remains History | unchanged | unchanged | New membership row; no re-registration; A/B history unchanged | C's org sees only L-C |

> **Note:** the cross-org "aggregate" is an aggregate **list of leases**, not a
> summed cross-org balance. A single renter-wide balance would imply a shared
> billing relationship that does not exist and would risk conflating independent
> organizations' money (DQ-15; report §"Portals converge on ledgers but split the
> balance in two"). Each lease card shows its own three balance figures.

## 5. Feature inventory (FR-RP)

Stable IDs; priorities P0 (must for first release), P1 (should), P2 (may).

### 5.1 Identity & access (P0)

| ID | Feature | Priority | Status |
|----|---------|----------|--------|
| FR-RP-01 | Renter **invite acceptance** (email/SMS invite tied to a lease/org) and **self-registration** with exact-email/account-number linking; no automatic email/phone merge across organizations. | P0 | Proposed |
| FR-RP-02 | **Login/logout** on the `tenant` guard with a tenant-scoped API token; session regenerated on login; logout invalidates only the renter's current token. | P0 | Proposed |
| FR-RP-03 | **Password reset** via the `tenant_password_reset_tokens` broker; generic responses to prevent enumeration; throttling bound to account + IP. | P0 | Proposed |
| FR-RP-04 | **Email verification** before lease data is exposed; unverified email cannot claim a membership; verified-at timestamp on `tenants`. | P0 | Proposed (config partly exists) |
| FR-RP-05 | MFA / step-up for sensitive actions (download, payment, email/password change). No vendor SSO found in research; OWASP recommends MFA. | P1 | Proposed — DQ-24 |

### 5.2 Discovery & lease surface (P0/P1)

| ID | Feature | Priority | Status |
|----|---------|----------|--------|
| FR-RP-06 | Organization/lease discovery via a **unified "My Leases" list** (recommended) rather than a tenant picker. Justification below. | P0 | Proposed — DQ-18/DQ-22 |
| FR-RP-07 | **"My Leases"** cross-org aggregate: active-first ordering, status filter, Current/Upcoming vs History grouping, historical/closed leases included read-only, voided leases hidden. | P0 | Proposed — **differentiator** |
| FR-RP-08 | **Qualifier chain** on every lease item: organization name → property name/full address → building (if any) → unit number → lease id. Never key UI rows or deep links on unit number. | P0 | Proposed |
| FR-RP-09 | **System-user participants** shown on a lease (primary / co-tenant / guarantor via `lease_renters`; non-user occupants and guarantors are separate records by default); personal fields of other participants masked. | P1 | Proposed — DQ-17 / DQ-45 accepted |
| FR-RP-10 | **Lease detail**: terms, dates (lease start/end distinct from move-in/move-out), rent, deposit, org/contact info, derived display states ("expiring soon"). | P0 | Proposed |

**Recommendation — unified list vs tenant picker (FR-RP-06):** Use a **unified
"My Leases" list as the primary discovery surface**, not a staff-style organization
picker. Rationale: (a) no surveyed vendor offers a cross-org view, so a single list
is the differentiator ([report](../reports/Renter%20portal%20multiple%20organizations.md));
(b) it avoids caching a single "active organization" that would be dangerous for
multi-org renters ([renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md)
Q2 inference); (c) an active-org session model is a *staff* pattern whose renter
variant is unproven ([cross_org_renter_identity.md](../research_notes/Renter%20portal%20multiple%20organizations/cross_org_renter_identity.md)
Q6 gap). A lightweight **org filter** on the list may be offered as a convenience
view filter, but it is a *selector*, never an authority for data access. Whether a
"default active org" exists at all is **DQ-22**.

### 5.3 Documents (P1)

| ID | Feature | Priority | Status |
|----|---------|----------|--------|
| FR-RP-11 | View/download **lease agreement and addenda**; organization-shared documents grouped by type and date. | P1 | Proposed |
| FR-RP-12 | **Document access rules**: private storage, authorize-before-sign, short-TTL signed URLs, access logging, serve-time membership recheck (§10). | P1 | Proposed |
| FR-RP-13 | Rent-specific documents: **statements, invoices and receipts** downloadable as PDF (FR-RENT-12, D-15). | P2 | Planned |

### 5.4 Billing & payments (P0/P1)

| ID | Feature | Priority | Status |
|----|---------|----------|--------|
| FR-RP-14 | Three distinct balances: **Balance Due**, **Full Balance**, **posted running ledger balance** (§9). | P0 | Proposed — DQ-15 |
| FR-RP-15 | **Itemized running ledger**: dated charges, payments, credits/late fees, running balance, append-only. | P0 | Proposed |
| FR-RP-16 | **Statements / ledger PDF** with due date and remaining-balance fields; per-lease. | P1 | Planned/Proposed |
| FR-RP-17 | **Charges** display: rent, late fees, utilities, parking, pet fees as ordinary line types; manager-set feature visibility. | P1 | Proposed |
| FR-RP-18 | **Late fees** shown as separate lines with policy/grace text; computed per §9.4. | P1 | Proposed — DQ-08 |
| FR-RP-19 | **Deposits** held separately, with itemized disposition/refund at move-out; not part of spendable balance. | P1 | Proposed |
| FR-RP-20 | **Credits / prepayments / overpayments** displayed as a distinct credit balance, never as a negative "due". | P1 | Proposed — DQ-11 |
| FR-RP-21 | **Partial payments**: original charge stays intact; amount remaining + "partially paid" status; allocation order fees → oldest charges. | P0 | Proposed — DQ-15 |
| FR-RP-22 | **Payment plans / installments** shown as multiple payments against one obligation; obligation stays open until zero. | P2 | Proposed — DQ-19 |
| FR-RP-23 | **Pay by card/ACH via Stripe** (PaymentIntent) scoped to one lease; **manual payment history** (cash/check/other) visible. | P0 | Proposed — DQ-05 |
| FR-RP-24 | **Receipts** (on-demand + automatic email), **failed payments**, **refunds/overpayments** display. | P1 | Proposed — DQ-10/DQ-11 |

### 5.5 Maintenance, communications, preferences (P1/P2)

| ID | Feature | Priority | Status |
|----|---------|----------|--------|
| FR-RP-25 | **Maintenance requests**: create/view/comment on requests for the renter's own unit/lease only. | P1 | Proposed — DQ-13 |
| FR-RP-26 | **Notices, announcements and messages** from the organization, scoped to the lease/org; co-tenant-addressed notices masked. | P1 | Proposed |
| FR-RP-27 | **Profile / contact preferences** (renter's own fields) and **notification settings** (channels, categories). | P1 | Proposed |
| FR-RP-28 | **Post-move-out access window** (recommend 30-day transactional grace) + read-only record view beyond; explicit, auditable revocation. | P1 | Proposed — DQ-16 |
| FR-RP-29 | **Dispute / correction** of a charge surfaced as a message to the organization (no first-class dispute object in v1). | P2 | Proposed — DQ-19 |

### 5.6 Organization-specific profiles, invitations & association (P0)

Added to align this spec with the confirmed brief and the target model in
[doc 17](17-renter-architecture-assessment-and-plan.md). These are **Proposed**.

| ID | Feature | Priority | Status |
|----|---------|----------|--------|
| FR-RP-30 | **Organization-specific renter profiles** (`organization_renters`): staff create/edit/view/archive a profile in their own org only; `tenant_id` nullable until association; org-controlled contact/emergency fields; duplicate-profile prevention; **no global renter directory**. | P0 | Proposed — DQ-29/DQ-30 |
| FR-RP-31 | **Invitation management**: create/resend/cancel invitations with a hashed, single-use, expiring token; uniform "if an account exists, we'll send instructions" response to prevent email enumeration; invitation identifies the inviting org and property/lease context. | P0 | Proposed — DQ-31 |
| FR-RP-32 | **Workflow A — new renter**: staff creates profile → secure internal existence check → invite → renter verifies email → creates global `tenants` account → profile associated → portal access activated for that tenancy; no immediate global registration at profile creation. | P0 | Proposed — DQ-33 |
| FR-RP-33 | **Workflow B — existing renter**: staff selects "use existing renter" → secure invite → renter authenticates on the `tenant` guard → reviews org/lease context → explicitly accepts or declines → on acceptance the profile is associated and the new tenancy appears in the existing account (no new account). | P0 | Proposed — DQ-30 |
| FR-RP-34 | **Pending invitations in account management**: the authenticated renter lists/reviews pending invitations and accepts or declines them through one account. | P0 | Proposed |
| FR-RP-35 | **Independent per-renter invitation/access status** on `lease_renters` (`invitation_status`, `tenancy_access_status`, effective dates, `renter_role`) so multiple renters on one lease each have their own status. | P0 | Proposed — DQ-39 |
| FR-RP-36 | **Account-linking & tenancy audit events** (`renter_audit_logs`, append-only): invitation created/sent/accepted/declined/expired/cancelled, profile created/linked/unlinked, tenancy granted/revoked, access denied — with server-verified actor, org, lease and reason, and no secrets. | P0 | Proposed — DQ-40 |
| FR-RP-37 | **Association integrity & consent guard**: transactional profile link + invitation state + membership + audit; never associate on an unverified email; never trust client-supplied `organization_id`/`tenant_id`/`organization_renter_id`/`lease_id`. | P0 | Proposed |

### 5.7 Occupants (non-user household members) & participant roles (Proposed)

These are **information-only people**, not renter accounts. They are deliberately distinct
from system-user primary/co-tenants/guarantors on `lease_renters` (§5.2, §7.3); a guarantor
who is not a platform user may also live in a separate `lease_guarantors` relationship
(DQ-45 accepted). An occupant is **not** a tenant by default and must not be auto-assigned a global
`tenants` row or portal access.

| ID | Feature | Priority | Status |
|----|---------|----------|--------|
| FR-RP-38 | **Add / edit / view occupants / family members (`lease_occupants`)** on the renter's own lease: name, phone, mobile, optional identity document type (NID / passport / birth certificate) with document number, and optional date of birth. No global `tenants` row, portal login, invitation or access to any data is created. | P1 | **Proposed** (docs 15/16) |
| FR-RP-39 | **Strict PII handling for occupants**: encrypted/sensitive attributes; visible only to the lease's org staff and the submitting renter; never shown to other co-tenants; append-only audit on create/update/delete; identity documents never in API responses except via a dedicated authorized document endpoint. Conversion to a system user (or granting portal access to an occupant/guarantor) requires an explicit, separate invitation → verification → global account → org profile → `lease_renters` membership — never automatic. | P0 | **Proposed** (docs 15/16) |

## 6. User stories (US-RP) with acceptance criteria

Each story uses Given / When / Then. IDs are stable.

### US-RP-1 — Cross-org discovery with both leases active (differentiator)
> As a renter with active leases at two organizations, I want one list of all my
> leases so I do not have to log in twice.

- **Given** R has an active membership on L-A (Organization A) and L-B (Organization B),
  **when** R calls `GET /renter/leases`,
  **then** the response contains exactly L-A and L-B, each with `organization_id`,
  org name, property/address, unit and lease id, ordered active-first then newest start date.
- **Given** the same response, **when** R supplies `?status=active`, **then** both remain;
  the response `meta` echoes the authenticated renter id and the set of organization ids.
- **Then** no lease from any organization R is not a member of appears, and no
  cross-org summed balance is returned.

### US-RP-2 — Closed lease at A vs active lease at B
> As a renter whose Organization A lease has closed but whose Organization B lease
> is active, I want A to become read-only without losing B.

- **Given** L-A membership is ended/closed and L-B membership is active,
  **when** R calls `GET /renter/leases`,
  **then** L-A appears under History (read-only) and L-B under Current (full actions).
- **Given** L-A is closed, **when** R attempts `POST /renter/leases/{L-A}/payments`,
  **then** the API returns `409 LEASE_INACTIVE` (no payment created).
- **Given** the same closed L-A, **when** R accesses L-B's ledger or payments in the
  **same session**, **then** access succeeds with full permissions; no global logout,
  500, or permission cache clear occurs.
- **Given** the closure, **then** an audit event `{actor, organization_id: A, lease_id: L-A,
  reason}` is appended; L-A documents/ledger remain in retained read-only state per §10.

### US-RP-3 — Attempting to access another renter's lease (IDOR, horizontal)
> As a renter, I must not be able to reach another renter's lease by guessing an id.

- **Given** R2 has lease L-2 in Organization A and R has no membership on L-2,
  **when** R calls `GET /renter/leases/{L-2}` (or its ledger, documents, payments),
  **then** the API returns `404 NOT_FOUND` — never `200` and never `403` that confirms existence.
- **Then** no organization id, unit number, or owner PII from L-2 is present in the response.
- **Then** the denied attempt is logged as a cross-renter access-control failure.

### US-RP-4 — Accessing a lease in one's own organization but not attached to
> As a renter in Organization A, a sibling unit's lease in the same organization must be invisible.

- **Given** R is a member of L-A only, and L-X is another lease in the **same**
  Organization A, **when** R calls `GET /renter/leases/{L-X}`,
  **then** the API returns `404 NOT_FOUND`.
- **Given** a scoped lookup, **then** the query starts from
  `tenant_id → organization_renters → lease_renters → lease`, not a global `Lease::find()`
  with a post-hoc check; org scope follows transitively from the lease.
- **Then** maintenance requests and documents for L-X are similarly unreachable.

### US-RP-5 — Document download
> As a renter, I want to download my signed lease agreement securely.

- **Given** R has an active membership on L-A and a document D on that lease,
  **when** R calls `GET /renter/documents/{D}/download`,
  **then** the API first authorizes R's membership for D's lease and org, then returns a
  short-TTL signed URL scoped to that single object and operation.
- **Given** the authorization fails or D belongs to another lease/org,
  **then** the API returns `404 DOCUMENT_NOT_AVAILABLE`.
- **Given** a signed URL that is expired, tampered with, or whose membership was revoked
  before serving, **then** the download is denied (`403`/`404`) at serve time.
- **Then** an append-only access event records document id, renter id, lease id, org id,
  timestamp, IP/user-agent and outcome.

### US-RP-6 — Partial payment display
> As a renter who part-paid a charge, I want to see exactly what remains.

- **Given** a charge of `amount_due = 1000.00`, `late_fee_applied = 0`, and payments
  totaling `amount_paid = 400.00`,
  **when** R views the ledger, **then** the original charge line remains `1000.00`,
  allocation lines show `400.00`, status is `partially paid`, and `amount_remaining = 600.00`.
- **Then** `Balance Due` reflects the remaining `600.00` (if currently due) and
  `Full Balance` uses the same per-charge balance for all unsettled charges.
- **Given** a payment that would exceed the charge, **then** excess becomes a visible
  credit balance, not a negative due figure (DQ-11).

### US-RP-7 — Co-tenant shared ledger, personal payment
> As a co-tenant (non-primary renter), I want to see the household ledger and pay from my own account,
> without seeing my co-tenant's personal data.

- **Given** R and R2 are members of lease L with roles `co_tenant` and `primary`,
  **when** R views L's ledger, **then** R sees the same shared charges/payments/balance as R2.
- **Given** the same lease, **when** R pays, **then** the payment is attributed to R's own
  payer identity (personal payment), not R2's.
- **Then** R2's email, phone, payment methods and individually addressed notices are masked.
- **Then** a test asserts both "shared ledger visible" and "personal payment data hidden"
  as separate expectations (DQ-17).

### US-RP-8 — Session survives scoped revocation
> As a renter with A closed and B active, my logout at A must not log me out of B.

- **Given** R is authenticated with a tenant token and both leases exist,
  **when** an organization-A action closes L-A (revokes A membership),
  **then** R's token remains valid and B requests still succeed.
- **Then** no `Auth::logoutOtherDevices()` or global session/permission-cache flush is invoked.

### US-RP-9 — Record an occupant (non-user household member)

> As a renter, I want to record an occupant / family member on my lease who does not use
> the platform, so the organization has their contact information without giving them an
> account or treating them as a tenant.

- **Given** R has an active membership on lease L, **when** R submits an occupant with
  `name`, `phone`, `mobile` and **no** identity-document fields,
  **then** the API returns `201` with a `lease_occupants` record scoped to L's
  `organization_id`, `lease_id` and R's `tenant_id` as submitter (FR-RP-38).
- **Given** a submission with optional `identity_document_type`
  (`nid` / `passport` / `birth_certificate`), `identity_document_number` and
  `date_of_birth`, **then** those fields are accepted and stored as encrypted/sensitive
  attributes; omitting all of them is valid (FR-RP-38, FR-RP-39).
- **Then** **no** `tenants` row, portal login, invitation or API token is created for the
  occupant, and the occupant receives no access to any data — even if their email or phone
  matches an existing account. The occupant is **not** automatically treated as a tenant.
- **Given** portal access is later desired for that occupant (or a guarantor), **then** it
  requires an explicit, separate invitation → verification → global `tenants` account →
  org profile → `lease_renters` membership; it is never a by-product of this record
  (FR-RP-39).
- **Given** another co-tenant of L (or a renter of another lease), **when** they view the
  lease, **then** the occupant's personal fields are masked/omitted and never returned;
  only the lease's org staff and the submitting renter may read them (FR-RP-39).
- **Then** an **append-only audit event** records create/update/delete with actor,
  `organization_id`, `lease_id`, action and timestamp, and contains **no** identity-document
  values (FR-RP-39, doc 16 §6 NT-31/NT-32).
- **Given** an identity document is needed, **then** it is available **only** through the
  dedicated authorized document endpoint, never in list/detail responses (doc 16 §2.9/§3.10).

## 7. Authorization model (ReBAC over membership)

### 7.1 Principles (normative)

- **Membership-based (ReBAC), not role-based.** Every access decision answers:
  "does the authenticated `Tenant` have an org-specific profile at this lease's
  organization, and an accepted, currently valid `lease_renters` membership for this
  lease?" This preserves the `Tenant` docblock intent while adding the org-profile bridge
  required by the confirmed brief ([doc 17 §6.2](17-renter-architecture-assessment-and-plan.md#62-renter-side--authorization-predicate));
  it avoids the Spatie-role trap (DQ-04;
  [renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md) Q2).
  Fixing the broken `LeasePolicy::view()` check is a prerequisite (doc 13 D-26).
- **A guard answers "who", never "what".** The `tenant` guard authenticates the person;
  it is not itself an authorization decision. `organization_id` on the row, the
  `organization_renters` profile and `lease_renters` membership are the isolation
  primitives. The global identity (`tenants`) never reaches a lease directly.
- **Scoped lookups, not global find + check.** Resolve every lease ID through
  `tenant_id → organization_renters → lease_renters → lease` (composite of renter + org
  profile + membership + lease). Opaque IDs are defense-in-depth against enumeration,
  not a substitute for authorization.
- **404, not 403, for cross-org / unauthorized IDs** (both not-found and forbidden map
  to the same `404 NOT_FOUND`) to avoid confirming existence or enabling enumeration
  ([report §"Lease membership, not a role"](../reports/Renter%20portal%20multiple%20organizations.md);
  [multi_org_data_model.md](../research_notes/Renter%20portal%20multiple%20organizations/multi_org_data_model.md) Q4).
- **No cached single "active organization".** The renter portal must not store a
  `current_organization_id` that is trusted as authority. Any cache key must include
  renter id, organization id, lease id and a permission/version token, and must be
  invalidated for the specific renter+org pair on closure.
- **Deny by default; check on every request**, including reads, downloads and writes.

### 7.2 Access decision (conceptual predicate)

```
can_access(renter R, lease L, action A):
    profile = organization_renters where profile.tenant_id = R.id
              AND profile.organization_id = L.organization_id
    if profile is null                -> DENY (404)   # no authorized relationship at this org
    m = lease_renters where m.organization_renter_id = profile.id
              AND m.lease_id = L.id
    if m is null                      -> DENY (404)
    if m.invitation_status != accepted -> DENY (404)  # never linked without verification/consent
    if m.tenancy_access_status not in (active, window, read_only-as-per-A)
                                      -> DENY (404 or 409 LEASE_INACTIVE)
    if now not within m.effective_from..m.effective_to -> DENY (404)
    if L.organization_id != m.organization_id -> DENY (404)  # integrity guard
    if profile.tenant_id != R.id      -> DENY (404)   # cross-renter guard
    if L is voided                     -> DENY (404)   # hidden entirely
    if L.status is terminal:
        if A is read-only-allowed and within retention/grace -> ALLOW(read)
        else -> DENY / 409 LEASE_INACTIVE for transactional actions
    if A is a write and R is a co_tenant with no write grant -> policy decision (DQ-17)
    -> ALLOW
```

### 7.3 Co-tenancy semantics

- **Shared ledger, personal payment** is the recommended default (Buildium co-renter
  model, [cross_org_renter_identity.md](../research_notes/Renter%20portal%20multiple%20organizations/cross_org_renter_identity.md)
  Q3; [report §"Co-tenancy follows a shared ledger…"](../reports/Renter%20portal%20multiple%20organizations.md)).
  All co-tenants see the full lease ledger; each pays from their own payer identity.
- Proportional-share visibility is **not** mandated by any source; if desired it needs
  an allocation model and an ABAC policy (DQ-17) — it is a product/legal choice, not a
  security rule.
- **Mask** other co-tenants' PII (email, phone, SSN, payment methods) and notices
  addressed to one individual. CCPA defines personal information as data linked to
  "you or your household" — caution when a lease record embeds another co-tenant's
  data.
- `is_primary` is scoped **per lease**, never a global attribute of the renter;
  enforce one primary per lease (existing BR-08, not DB-enforced — D-36).

### 7.4 Revocation at the relationship level (closed A, active B)

- Closing L-A must end/revoke the **A membership** (status + effective end date —
  **Proposed** schema delta, §7 of [doc 16](16-renter-portal-api-and-data-contract.md)),
  not the `Tenant` identity.
- **Must not** delete/disable the renter, revoke all sessions, or globally clear cached
  permissions — any of these breaks B ([report §"The single most important behavioral
  requirement"](../reports/Renter%20portal%20multiple%20organizations.md);
  [renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md) Q6).
- Cached authorization is invalidated for the specific renter+org pair only.
- Because signed URLs outlive their issuance, use short TTLs and/or re-check membership
  at **serve** time if instant revocation is required (§10).
- Revocation is an **explicit, auditable action**, not an accidental side effect of a
  status change — locking a renter out can be characterized as self-help eviction
  ([report §"Post-move-out access"](../reports/Renter%20portal%20multiple%20organizations.md)).

### 7.5 Staff-side authorization (org-scoped profile management)

- The current organization is derived from the **server-side staff session**, never from
  client input. Staff may create/edit/invite/associate/view renter profiles, memberships
  and invitations **only in their own organization**, enforced by `BelongsToOrganization`
  plus an explicit policy check.
- **There is no global renter directory.** No staff endpoint lists or searches the global
  `tenants` table. The internal "does an account exist" check used during profile creation
  is a private server operation whose result is never exposed (uniform "if an account
  exists, we'll send instructions" response) — see FR-RP-31 and doc 17 §5.5.
- A staff member must not read another org's `organization_renters`, `lease_renters`,
  leases, payments or documents; a foreign id returns `404` with no leaked identifiers.
- The platform-admin boolean bypass (`users.is_platform_admin` with `Gate::before`) must
  not grant blanket renter-data access; keep it explicit and audited (doc 13 DQ-02;
  [doc 17 §3.3](17-renter-architecture-assessment-and-plan.md#33-prerequisite-defects--fix-before-phase-1)).

## 8. Balance computation rules (exact formulas)

Grounded in the project's existing fields: `rent_charges.amount_due`, `amount_paid`,
`late_fee_applied`, `status`, `due_date`; `payments.amount`, `status`,
`rent_charge_id`; `leases.security_deposit`, `security_deposit_refunded`,
`late_fee_type`, `late_fee_amount`, `late_fee_grace_days`, `rent_due_day`.
All money rounded to 2 decimal places; currency defaults to `BDT` (README conventions).
Taxonomy follows the AppFolio "Balance Due vs Full Balance" split and Stripe's
immutable-ledger pattern ([billing_balance_visibility.md](../research_notes/Renter%20portal%20multiple%20organizations/billing_balance_visibility.md)
Q1/Q2; [report §"Portals converge on ledgers"](../reports/Renter%20portal%20multiple%20organizations.md)).

### 8.1 Per-charge balance

For a charge `c` (excluding `status = waived`):

```
charge_balance(c) = c.amount_due + c.late_fee_applied - c.amount_paid      # BR-15
```

- `charge_balance > 0` → amount still owed on that charge.
- `charge_balance = 0` → settled.
- `charge_balance < 0` → overpayment credit on that charge (shown as credit, not negative due).

### 8.2 The three headline figures (per lease)

| Figure | Formula | Meaning |
|--------|---------|---------|
| **Posted running ledger balance** | For each posted transaction in date order, `running = running + charge + late_fee - payment`; final `running` = `Σ charge_balance(c)` over all non-waived charges. | The "real-time amount owed or overpaid" on posted items (Buildium). |
| **Balance Due** (due now) | `Σ charge_balance(c)` for charges with `c.due_date <= today` **and** `charge_balance(c) > 0`. | Past + current bills. The narrow "pay this now" number (AppFolio *Balance Due*). |
| **Full Balance** | `Σ charge_balance(c)` for **all** non-waived charges with `charge_balance(c) > 0` (any due date, incl. future/unposted) **+** `unposted_recurring_total`. | Past + current + upcoming/unposted recurring bills (AppFolio *Full Balance*). |

Where:

```
unposted_recurring_total = Σ over future billing periods p between today
                           and lease.end_date that have NO rent_charge row:
                               rentEffectiveOn(p.start)                 # doc 03 §8
```

rounded per period; `rentEffectiveOn` is the existing effective-rent function
([03-domain-model.md](03-domain-model.md) §8 glossary). **DQ-15 is ACCEPTED /
RESOLVED:** unposted recurring amounts are included only in Full Balance, never in
Balance Due (Balance Due = posted past + current).

Overpayments are netted into the posted ledger balance but displayed separately:

```
credit_balance = Σ |charge_balance(c)| for charge_balance(c) < 0
               + Σ payments.amount where status = succeeded AND rent_charge_id IS NULL   # unallocated
```

### 8.3 Running ledger line

Each ledger row carries a computed running balance:

```
running_balance_i = running_balance_(i-1) + charges_i + late_fees_i - payments_i
```

Deposits are **excluded** from `running_balance` (held separately, §8.5). Entries are
append-only; corrections are new credit/adjustment lines referencing the original,
never edits (Stripe credit-note pattern). Store private/internal notes distinct from
tenant-visible notes.

### 8.4 Late fees

Late fee policy fields exist on `leases` (`late_fee_type`, `late_fee_amount`,
`late_fee_grace_days`). Formula when a charge is unpaid past `due_date + grace_days`:

```
late_fee(c) = late_fee_type == 'flat'
                ? c.late_fee_amount
                : round(c.amount_due * c.late_fee_amount / 100, 2)
```

- Posted as its own dated line and also reflected in `c.late_fee_applied`.
- Policy/grace text shown on the payments page (Buildium behaviour).
- Jurisdiction-specific caps (e.g. DE 5% / 5-day rule) and notice are out of scope for
  formula encoding and require counsel review; exact posting rule is settled by
  **DQ-08 / DQ-15 (ACCEPTED / RESOLVED)**: applied ONCE per charge after grace days, posted
  as its own append-only ledger line, no compounding; default 0 disables it.

### 8.5 Deposits

- `leases.security_deposit` is a **held amount**, excluded from Balance Due and Full
  Balance. Held deposit appears on a statement only once both the deposit charge and
  its payment/credit are posted (DoorLoop edge case).
- At move-out, disposition is itemized:

```
deposit_disposition = security_deposit - Σ deductions - security_deposit_refunded
```

Deductions carry explanation and evidence; refund amount and date shown; jurisdiction
deadlines (e.g. CA 21 days, UK scheme adjudication) are a compliance concern, not a
portal formula ([billing_balance_visibility.md](../research_notes/Renter%20portal%20multiple%20organizations/billing_balance_visibility.md) Q4/Q6).

### 8.6 Partial-payment allocation order

Payments reduce obligations without rewriting charges. Deterministic order:

1. Apply to **late fees** first (oldest fee first).
2. Then to **unpaid charges by oldest `due_date`** (oldest first).
3. Any excess → **credit balance** (unallocated payment row), not a negative due.

```
allocate(payment P):
    remaining = P.amount
    for fee in unpaid_late_fees(oldest first):
        take = min(remaining, fee_outstanding); post allocation; remaining -= take
    for charge in unpaid_charges(order by due_date asc):
        take = min(remaining, charge_balance(charge)); post allocation; remaining -= take
    if remaining > 0: post as credit_balance (unallocated payment)
```

Charge status transitions: `pending` → `partial` (0 < paid < due) → `paid` (balance ≤ 0),
or `overdue` when past due and unpaid (BR-16). Each transition is atomic and online
webhooks are idempotent by `stripe_payment_intent_id` (BR-17). Installment/payment-plan
payments are multiple rows against one obligation; status becomes `paid` only at zero
(DQ-19).

## 9. Document access & retention rules

Following OWASP file/blob isolation and Laravel signed-route guidance
([renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md)
Q4; [report §"Private files, short-lived links"](../reports/Renter%20portal%20multiple%20organizations.md)):

1. **Store privately.** All lease agreements, addenda, invoices, statements and
   receipts live on a non-public disk with keys namespaced by `organization_id` and
   `lease_id` (e.g. `org/{organization_id}/lease/{lease_id}/...`). Object naming or
   prefixes alone are **not** an authorization boundary. Reject path traversal
   (`..`, absolute paths, separator tricks).
2. **Authorize before signing.** Run the lease-membership policy (§7) for the exact
   renter + lease + org + document + operation **before** generating any signed URL.
3. **Short-lived scoped URLs.** Use Laravel `temporarySignedRoute()` / S3
   `temporaryUrl` with a short TTL, restricted to the single object and operation.
   **DQ-25 ACCEPTED / RESOLVED:** TTL is **15 minutes**. The signature guarantees
   integrity + expiry, not single use.
4. **Re-check at serve time — mandatory per DQ-25.** An already-issued link must not
   outlive the access. Signed URLs issued for A must not serve after A's membership ends.
5. **Access logging.** Every VIEW/DOWNLOAD emits an append-only event with document id,
   renter id, lease id, org id, timestamp, IP/user-agent, and outcome. Denied
   cross-org attempts are monitored/alerted.
6. **After lease closure.** Live documents (statements, invoices, receipts) and the
   final ledger remain in the retained read-only record view for the retention period
   (§10). Documents addressed to an individual co-tenant are masked for other co-tenants.
7. **Watermarking is not a control.** No authoritative watermarking requirement was
   found; do not treat it as one.

## 10. Post-move-out access window & retention

Research converges on **30 days** as the default transactional grace window
(DoorLoop default 30 days, Buildium fixed 30 days; Rentsera 7/14/30/60/90 default 30)
and a **separate, longer-lived read-only record** view (LetTrack keeps documents,
notices and repairs for 12 months after deposit settlement; general guidance 3–7 years)
([report §"Post-move-out access is overwhelmingly time-boxed"](../reports/Renter%20portal%20multiple%20organizations.md);
[renter_portal_features.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_features.md)
Q5).

Recommended two-tier model (FR-RP-28):

| Tier | Access | Duration | What is available |
|------|--------|----------|-------------------|
| **Tier 1 — Transactional grace** | Read ledger + pay final balance + download statement | Default **30 days** from lease end/move-out, manager-configurable by company/property/lease (DQ-16) | Final charges, final ledger, online payment, final statement |
| **Tier 2 — Read-only record** | View/download retained documents & settlement; no writes | Longer retention period, own policy (e.g. 12 months–7 years by record type; DQ-16/DQ-26) | Signed lease + addenda, final ledger snapshot, deposit disposition, rent history |

Rules:

- Derive live access from a **dated membership** (`valid_during` / ended state):
  termination revokes live access automatically, while the immutable settlement record
  survives ([report](../reports/Renter%20portal%20multiple%20organizations.md);
  [multi_org_data_model.md](../research_notes/Renter%20portal%20multiple%20organizations/multi_org_data_model.md) Q4 inference).
- AutoPay does not run on an ended lease; maintenance/requests/insurance uploads close
  at move-out even if Tier 1 stays open (Rentsera behaviour).
- Revocation is explicit and auditable (self-help-eviction risk).
- **DQ-16 ACCEPTED / RESOLVED:** the same 30-day transactional grace then read-only
  record view applies to normal move-out and eviction; windows are configurable per org
  (Rentsera notes eviction blocks online payment but not broader access).

## 11. Security & compliance requirements

### 11.1 OWASP-style negative tests (all must be in CI)

Adapted from the OWASP IDOR, multi-tenancy, authorization and regression-testing cheat
sheets as summarized in [renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md) Q7:

1. **Horizontal IDOR (same org):** Renter A cannot read/update/export Renter B's lease,
   invoice, document or payment → `404`, never `200`.
2. **Cross-tenant boundary:** renter with only org A cannot access any org B record,
   even with guessed/sequential IDs → `404`, zero leaked identifiers.
3. **Cross-unit:** renter cannot see another unit/lease in the same property → `404`.
4. **Co-tenant masking:** assert both "shared ledger visible" and "personal payment data
   hidden" as separate expectations.
5. **Closed A / active B:** closed-A denial + active-B success in the same session; no
   500, no global logout.
6. **Signed URL:** expired/tampered URL rejected; URL issued before closure denied at
   serve time or expires quickly.
7. **Guard isolation:** staff (`web`/sanctum) credentials cannot authenticate `auth:tenant`
   routes and vice versa; guest denied by default.
8. **Step-up:** download/payment/email/password change require recent password
   confirmation (FR-RP-05); failed logins and lockouts logged.
9. **Mass assignment:** renter cannot set `organization_id`, `lease_id`, `tenant_id` or
   payer ids on create/update; server derives them from membership.
10. **Aggregate contract:** `GET /renter/leases` list, counts and `meta` contain no
    foreign-org records; cursor pagination cannot leak across orgs.
11. **Authorization regression suite:** actor–resource–action matrix in a machine-readable
    fixture, gating PRs in CI.

### 11.2 Audit events (append-only)

Emit tenant/org-scoped events with a server-verified actor, excluding secrets:

```
{ actor_tenant_id, organization_id, lease_id, action(VIEW/DOWNLOAD/PAY/CREATE/CLOSE),
  object_id, timestamp, ip, user_agent, outcome, reason }
```

- Append-only via DB permissions or WORM; tamper-evident; per-class retention
  ([report §"Private files, short-lived links"](../reports/Renter%20portal%20multiple%20organizations.md);
  [renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md) Q5).
- Restrict reads so a renter or single-org admin cannot read platform-wide logs;
  distinguish tenant audit readers from platform auditors.
- Key events to an anonymized individual identifier, not names/emails (DQ-21).

### 11.3 CCPA / GDPR / DSAR implications

A read-only portal satisfies the "give the renter their data" half of access rights but
**not** the right to correct ([report §"Compliance treats the portal as helpful but
insufficient"](../reports/Renter%20portal%20multiple%20organizations.md);
[renter_portal_security.md](../research_notes/Renter%20portal%20multiple%20organizations/renter_portal_security.md) Q5):

- CCPA: rights to know, delete, correct, opt out of sale/sharing, limit sensitive PI,
  non-discrimination; generally 45-day response (extendable +45); no account required
  to exercise. GDPR/UK GDPR: access/erasure with one-month deadline (extendable by two).
- A DSAR for a cross-org renter **must aggregate every organization** where the renter
  holds or held leases; per-org fragmentation risks an incomplete response.
- Formal DSAR intake, identity verification, deadline tracking and a correction workflow
  are required (FR-RP-29 / DQ-19). Portal preferences are not a DSAR substitute.
- Duplicating the person per organization undermines GDPR accuracy (Art. 5(1)(d)) and
  turns erasure into entity resolution; the single-global-identity + org-scoped-rows model
  gives one data map and per-org export/deletion by `organization_id`
  ([multi_org_data_model.md](../research_notes/Renter%20portal%20multiple%20organizations/multi_org_data_model.md) Q6).
- Article 19 propagation to other controllers and Article 17(3) carve-outs (tax, legal
  claims) matter when one identity spans independent management companies; lawful basis
  and controller/processor roles are **DQ-20**.
- Anonymize in place while retaining surrogate keys and legally required records;
  anonymize PII inside audit trails too.

## 12. Non-functional requirements

| ID | Requirement | Notes |
|----|-------------|-------|
| NFR-RP-PERF-01 | `GET /renter/leases` and ledger endpoints must paginate (default 20, max 100) and bound query cost; no N+1 across memberships. | Cross-org list may be large. |
| NFR-RP-PERF-02 | Every tenant-owned query must be indexed on `organization_id` and the membership/lease keys it filters. | Mirror NFR-PERF-02. |
| NFR-RP-INT-01 | All renter endpoints use the `ApiResponse` envelope and stable error codes ([doc 16](16-renter-portal-api-and-data-contract.md)). | Consistent SPA parsing. |
| NFR-RP-SEC-01 | All renter endpoints require `auth:tenant`; staff tokens cannot satisfy them. | Guard isolation. |
| NFR-RP-SEC-02 | Rate-limit auth, payment-intent and document-download routes; bind failed-attempt counters to account + IP. | OWASP auth. |
| NFR-RP-UI-01 | Mobile-responsive layout; qualifier chain must remain readable (group/collapse repeated org headers). | Research gap: compact mobile rendering. |
| NFR-RP-A11Y-01 | Keyboard-navigable, screen-reader-labelled ledger tables and document viewer; WCAG 2.1 AA target. | Accessibility. |
| NFR-RP-LOC-01 | Currency formatted `BDT` by default; dates ISO-8601 in API, localized in UI; no cross-org currency mixing in one balance. | README money convention. |
| NFR-RP-REL-01 | Historical charges/ledger immutable w.r.t. later rent changes (BR-20); corrections are new entries. | Rent integrity. |
| NFR-RP-TEST-01 | Blocking CI authz suite per §11.1; cross-org aggregate contract tests; signed-URL expiry/tamper tests. | |

## 13. Test acceptance checklist & definition of done

### 13.1 Acceptance checklist

- [ ] All FR-RP P0 items demonstrated end-to-end for a single-org renter.
- [ ] Scenario matrix S1–S5 verified against real org A/B/C fixtures.
- [ ] `GET /renter/leases` returns only membership-reachable leases; active-first ordering; qualifiers present.
- [ ] Closed A denies writes but B works in the same session; scoped revocation only.
- [ ] IDOR, cross-org, same-org cross-renter, cross-unit, co-tenant masking cases return 404 with no leakage.
- [ ] Three balance figures computed per §8; partial payment + credit + deposit cases pass.
- [ ] Documents: private storage, authorize-before-sign, signed URL expiry/tamper/serve-time recheck, access logs.
- [ ] Grace window + read-only record view behave per §10; revocation auditable.
- [ ] DSAR data map covers all orgs for a renter (design documented; implementation decision tracked).
- [ ] Envelope/error codes match [doc 16](16-renter-portal-api-and-data-contract.md).

### 13.2 Definition of done for the feature (future implementation phase)

1. All blocking DQs resolved (esp. DQ-14, DQ-15, DQ-16, DQ-17, DQ-18, DQ-05). DQ-29…DQ-42 and DQ-43 are now resolved/accepted (DQ-43 planned, not implemented); DQ-44 is accepted / resolved (normative retry policy; planned, not implemented); DQ-45 is accepted / normative.
2. Proposed schema deltas in [doc 16 §7](16-renter-portal-api-and-data-contract.md) decided and applied.
3. Authorization regression suite green in CI; no cross-org leak in any endpoint or aggregate.
4. API contract, OpenAPI and this spec kept in sync; docs updated with any change.
5. Security review of document signing, payment payer identity and audit log completed.
6. No renter identity or session is globally revoked by a per-lease closure.

## 14. Open decisions (DQ-14 onward, extending doc 13)

> **Status: all DQs in this section are now ACCEPTED / RESOLVED** (see the table below);
> "open" in the heading is retained as the historical section name/link anchor.

Doc 13 ends at DQ-13; these continue the sequence. DQ-14–DQ-21 are carried from the
research report's decision table; DQ-22+ are additions specific to this spec. DQ-01…DQ-13
in doc 13 are **ACCEPTED / RESOLVED** too (doc 13 §5); DQ-14, DQ-18 and DQ-23 were resolved
by the confirmed brief and are unchanged here; DQ-29…DQ-45 are accepted (§14.1 and doc 13 §5).
No DQ in the 01–45 sequence remains open.

| ID | Decision | Resolution (ACCEPTED / RESOLVED — normative) | Status / owner |
|----|----------|----------------------------------------------|----------------|
| DQ-14 | **Resolved by confirmed brief (model C; global identity = `tenants`).** Formally adopt identity model **C** (global identity + per-org membership + explicit context) and define default active org / tenant-picker behaviour, incl. revocation mid-session. | Adopt C (recommended) vs A/B; by auth/session design | Resolved — see [doc 17 §1.2 CONF-1/2](17-renter-architecture-assessment-and-plan.md#12-governing-confirmed-decisions); default active-org remains a renter UX non-goal |
| DQ-15 **(ACCEPTED / RESOLVED)** | Exact balance taxonomy (posted / due-now / full-open); whether unposted recurring charges are "due"; partial-payment allocation order exposed to renters. | **Resolution:** Three per-lease figures — Balance Due (posted past + current), Full Balance (includes future/unposted), and running ledger balance; no cross-org summed balance. | Product / ledger UI (accepted 2026-11-24; Planned — not implemented) |
| DQ-16 **(ACCEPTED / RESOLVED)** | Post-move-out transactional grace window (recommend 30 days) and separate record-retention period; whether eviction differs from normal move-out. | **Resolution:** 30-day transactional grace after move-out, then read-only record view; configurable per org; applies to normal move-out and eviction. Recommendation preserved verbatim: "30-day default + tiers per §10". | Product / membership & retention (accepted 2026-11-24; Planned — not implemented) |
| DQ-17 **(ACCEPTED / RESOLVED)** | Co-tenant sharing: full shared ledger vs per-share visibility; which personal fields are masked. | **Resolution:** Co-tenants see the shared lease ledger; each records their own payment; mask other participants' PII. Recommendation preserved verbatim: "Shared-ledger/personal-payment (recommended)". | Product / security (accepted 2026-11-24; Planned — not implemented) |
| DQ-18 | **Resolved by confirmed brief (unified aggregate).** Cross-org "my leases" as a single aggregated API (recommended) vs federated fetch; what "rental record"/portable-resume sits on top. | Aggregated vs federated; by differentiator API | Resolved as the aggregated differentiator; portable-resume layer remains out of scope (§3.4) |
| DQ-19 **(ACCEPTED / RESOLVED)** | Dispute/correction workflow (no vendor has a first-class one) and whether corrections require renter notification; installment-plan status. | **Resolution:** Message-only dispute/correction in v1 (no first-class dispute object); corrections are new append-only ledger entries with renter notification. Recommendation preserved verbatim: "Message-only in v1". | Product / ledger (accepted 2026-11-24; Planned — not implemented) |
| DQ-20 **(ACCEPTED / RESOLVED)** | Lawful basis and controller/processor roles when one identity spans independent management companies; Article 19 propagation. | **Resolution:** Organization is controller of its renter data, Zoniq is processor; DSAR aggregation across orgs is available only to the renter/platform, per-org exports remain org-scoped; no cross-org disclosure without consent. | Legal / compliance (accepted 2026-11-24; Planned — not implemented) |
| DQ-21 **(ACCEPTED / RESOLVED)** | Audit-log retention, append-only enforcement (DB permissions vs WORM), and who may read audit events across orgs. | **Resolution:** Append-only audit tables enforced by DB-level INSERT-only grants; org staff read only their org; platform auditors read all; retention by event class (security/auth 12 months, financial 7 years). | Compliance / storage (accepted 2026-11-24; Planned — not implemented) |
| DQ-22 **(ACCEPTED / RESOLVED)** | Primary discovery surface: unified "My Leases" list (recommended) vs tenant picker; whether any "active org" state exists for renters. | **Resolution:** Unified cross-org "My Leases" list; renters have no active-org state. Recommendation preserved verbatim: "Unified list". | Product / `renter/leases` UX (accepted 2026-11-24; Planned — not implemented) |
| DQ-23 | **Resolved by confirmed brief (invite-first, `tenants` global table).** Invite vs self-registration; email verification authority; accept account-number+email linking key for legacy import. | Invite-first (recommended) + exact-email hint | Resolved as Workflow A/B in FR-RP-32/33 and doc 17 §5; no auto-association without verification + consent |
| DQ-24 **(ACCEPTED / RESOLVED)** | Renter MFA / passwordless / passkeys; step-up for sensitive actions. | **Resolution:** TOTP MFA optional by default, with step-up required for document download, payment and account changes. Recommendation preserved verbatim: "OWASP recommends MFA". | Security (accepted 2026-11-24; Planned — not implemented) |
| DQ-25 **(ACCEPTED / RESOLVED)** | Signed-URL TTL and whether serve-time membership recheck is mandatory. | **Resolution:** Signed URL TTL 15 minutes, with mandatory serve-time membership recheck. Recommendation preserved verbatim: "Short TTL + recheck (recommended)". | Security / documents (accepted 2026-11-24; Planned — not implemented) |
| DQ-26 **(ACCEPTED / RESOLVED)** | Long-term retention period per record type beyond the grace window (12 months–7 years guidance). | **Resolution:** Retention by record type — financial records 7 years, lease documents 7 years after lease end, operational notifications 12 months; all configurable per org. | Legal / compliance (accepted 2026-11-24; Planned — not implemented) |
| DQ-27 **(ACCEPTED / RESOLVED)** | Statement/invoice/receipt PDFs: generate on demand vs store; adopt dompdf (FR-RENT-12/D-15). | **Resolution:** Store immutable generated PDFs (dompdf) at first generation; never regenerate silently; corrections create new versions. Recommendation preserved verbatim: "Store immutable PDFs (recommended)". | Documents / billing (accepted 2026-11-24; Planned — not implemented) |
| DQ-28 **(ACCEPTED / RESOLVED)** | Refund destination and overpayment display when a renter paid via Stripe (payer identity overlaps DQ-05). | **Resolution:** Refund to the original payment method; overpayment shown as credit balance. Recommendation preserved verbatim: "Refund to original method vs credit balance". | Payments (accepted 2026-11-24; Planned — not implemented) |

### 14.1 New decisions raised by the confirmed brief (DQ-29 onward)

These continue the numbering after DQ-28. Full rationale and phases are in
[doc 17 §12](17-renter-architecture-assessment-and-plan.md#12-open-decisions-continue-after-dq-28-from-doc-15).
DQ-29…DQ-42 were accepted by the product owner on 2026-11-24 exactly as recommended and are now normative requirements, not open questions.

| ID | Decision (accepted) | Recommendation (now normative) | Blocks |
|----|---------------|----------------|--------|
| DQ-29 **(ACCEPTED)** | Duplicate org-profile rule: `(org, email)`, `(org, phone)` or `(org, tenant_id)`? | Partial unique indexes on normalized email and non-null `tenant_id`; phone as soft warning. | FR-RP-30 (P1) |
| DQ-30 **(ACCEPTED)** | Can an org profile be reassigned to a different global tenant? | No — `linked` is terminal; unlink only via audited platform action. | FR-RP-33 (P3) |
| DQ-31 **(ACCEPTED)** | Invitation TTL and resend policy. | 7-day default; resend invalidates old token, caps attempts, audits resends. | FR-RP-31 (P2) |
| DQ-32 **(ACCEPTED)** | Does cancelling an invitation revoke an accepted tenancy? | No — cancel applies to `pending` only; revocation is separate and audited. | FR-RP-31/33 |
| DQ-33 **(ACCEPTED)** | Verification mechanism: reuse `tenant` broker vs dedicated signed verify route. | Reuse broker pattern; add signed verification route; token never grants API auth. | FR-RP-32 (P2) |
| DQ-34 **(ACCEPTED)** | Effect of global email change on pending invitations and existing links. | Re-verify; invalidate/re-send pending invites; existing tenancies unchanged. | FR-RP-32/33 |
| DQ-35 **(ACCEPTED)** | Gateway-fee ownership and presentation. | Org-level config; absorbed by default; surcharge as separate disclosed line, never netted against rent. | P7 |
| DQ-36 **(ACCEPTED)** | Authority for global tenant deactivation vs org-local profile inactive. | Platform-only for global suspension (audited); org-local affects only that org. | P5/P8 |
| DQ-37 **(ACCEPTED)** | `lease_tenants` → `lease_renters` cutover and compatibility-view lifetime. | Backfill in one release; read-only view one release; drop following minor. | P4 |
| DQ-38 **(ACCEPTED)** | Required vs optional org profile fields (`emergency_contact`, custom fields). | Require name/email/phone; emergency_contact optional; extras deferred. | P1 |
| DQ-39 **(ACCEPTED)** | Lease activation when one of several invitees declines. | Independent per-renter status; accepted renters get access; no lease-wide block. | FR-RP-35 (P4) |
| DQ-40 **(ACCEPTED)** | Audit retention and cross-org audit readers (ties to DQ-21/DQ-26). | Per-org readers see own org; platform auditors see all; retention by event class. | FR-RP-36 (P8) |
| DQ-41 **(ACCEPTED)** | May staff ever learn whether an email has a global account? | Never via API — internal check only, uniform response, no global directory. | FR-RP-31 (P2) |
| DQ-42 **(ACCEPTED)** | Backfill existing `lease_tenants` rows into profiles + `lease_renters`. | One profile per `(org, tenant)` with `tenant_id` set; membership active/window from lease status; verify counts. | P1/P4 |

**DQ-43 is ACCEPTED / RESOLVED** (see [doc 13 §5](13-gaps-and-open-questions.md#5-open-decisions-dq)):
a `manual_approval` proposal is raised `rent_increment_proposal_lead_days` days **before**
the increment due date (default **7**, `0` = on the due date; optional org default in
`organizations.settings`); `effective_from` remains the original due date and notifications
fire at raise time. It is **Planned — not implemented** (doc 8 §7–§8, doc 11 §2.1).
**DQ-44** (invoice generation/delivery retry counts and intervals) is **ACCEPTED / RESOLVED**
(normative; recommendation accepted 2026-11-24): max **3 attempts total** (initial delivery +
2 retries), retry intervals **15 minutes, then 1 hour**, a hard bounce stops retries
immediately; after final failure mark `invoice_delivery_failed`, alert org admins in-app and by
email, and expose a manual "resend invoice" action; a failed email never suppresses the in-app
notification, every outcome is audit-logged; retries apply to delivery only (never regenerate
the charge or re-notify a channel that already succeeded); generation failures get the same
bounded retry/backoff, then alert admins and skip that `(lease, period)` without a
partial/zero charge.
**DQ-45** (separate `lease_guarantors` relationship, portal access OFF by default and
opt-in only via invitation) is **ACCEPTED / NORMATIVE** (recommendation accepted). None of these
change the accepted DQ-29…DQ-42 decisions.

## 15. Decisions recommended by research (with rationale & sources)

| Decision | Recommendation | Rationale | Source reference |
|----------|----------------|-----------|------------------|
| Cross-org view | Build a unified, separately authorized, auditable "my leases" aggregate list; no vendor offers one | Genuine differentiator; recreate active-first/read-only/history semantics | [report §"Zoniq can ship…"](../reports/Renter%20portal%20multiple%20organizations.md); multi_org_data_model Q2 inference |
| Identity model | One global renter identity + per-org membership + explicit org context (Model C) | Best UX + isolation; single DSAR run; GDPR accuracy | cross_org_renter_identity Q6; report §"For a Laravel rewrite, three identity models…" |
| Authorization | ReBAC via org-profile `lease_renters` membership (supersedes `lease_tenants`), not Spatie roles; 404 for foreign IDs | Object-level, per-lease; org scope transitive; OWASP | renter_portal_security Q2/Q7; report §"Lease membership, not a role"; doc 17 §6 |
| Revocation | End membership for closed A only; never disable identity/sessions globally | Prevents breaking active B; auditable; self-help-eviction caution | report §"single most important behavioral requirement"; renter_portal_security Q6 |
| Balances | Three figures: posted running, Balance Due, Full Balance; append-only ledger; credit notes | AppFolio two-button split; Stripe immutability | billing_balance_visibility Q1/Q2/Q5; report §"Portals converge…" |
| Partial payments | Original charge intact; fees → oldest charges; overpayment → credit | Buildium allocation; Stripe `partially paid` | billing_balance_visibility Q3/Q4 |
| Co-tenants | Shared ledger, personal payment; mask co-tenant PII | Buildium model; CCPA household data | cross_org_renter_identity Q3; report §"Co-tenancy…" |
| Documents | Private storage → authorize-before-sign → short-TTL signed URL → access log; serve-time recheck | OWASP blob isolation; Laravel signed routes | renter_portal_security Q4; report §"Private files…" |
| Post-move-out | 30-day transactional grace + separate read-only record view | DoorLoop/Buildium 30 days; LetTrack 12 months | report §"Post-move-out access…"; renter_portal_features Q5 |
| Qualifiers | Always show org → property/address → building → unit → lease id | Unit numbers unique only within a building; addresses repeat | multi_org_data_model Q5 |
| Compliance | DSAR aggregates all orgs; portal ≠ correction workflow; append-only audit | CCPA/GDPR; GDPR duplicates violation | report §"Compliance…"; multi_org_data_model Q6 |
