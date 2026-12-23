# 16 — Renter Portal — API & Data Contract

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

> **Status (historical): specification only — no code written at the time.**
> This document is the machine-readable-facing companion to
> [15-renter-self-service-feature-spec.md](15-renter-self-service-feature-spec.md).
> It defines the renter-portal API surface, envelopes, error codes, request/response
> examples, **proposed** data-model deltas, a negative-test matrix and traceability.
> No routes, controllers, migrations, policies or API implementation were created.
> All schema changes described in §7 are **Proposed / not implemented**. The related
> decisions DQ-29 through DQ-42 are **accepted (decided)** — see doc 17 §12 and doc 15 §14.1.

---

## 1. General conventions

This contract intentionally mirrors [07-api-specification.md](07-api-specification.md)
so the SPA can parse one envelope everywhere. The **only** auth difference is the guard.

| Item | Staff API (doc 07) | Renter portal (this doc) |
|------|--------------------|--------------------------|
| Base URL | `/api/v1` | `/api/v1/renter` (plus public `/api/v1/renter/auth/*`) |
| Format | JSON only | JSON only |
| Auth middleware | `auth:sanctum` | **`auth:tenant`** — never `auth:sanctum` |
| Token | Sanctum bearer (`users`) | Sanctum bearer token where `tokenable` is a `Tenant` |
| Guard/provider/broker | `web`/`users`/`password_reset_tokens` | `tenant`/`tenants`/`tenant_password_reset_tokens` |
| Envelope | `ApiResponse` success/error | Same `ApiResponse` (identical shape) |
| Error catalog | `ApiErrorCode` | Same catalog + renter-specific codes (§6) |

### 1.1 Response envelopes (`App\Support\ApiResponse`)

**Success** — `success(mixed $data = [], string $message = 'Success', int $statusCode = 200)`:

```json
{
  "status": "success",
  "message": "Success",
  "data": { }
}
```

**Error** — `error(string $message, string $errorCode, int $statusCode = 400, ?array $errors = null)`:

```json
{
  "status": "error",
  "error_code": "VALIDATION_ERROR",
  "message": "The given data was invalid.",
  "errors": { "email": ["The email field is required."] }
}
```

> As in doc 07, `errors` defaults to `[]` since F-03 (D-35). Older deployments
> may still return `null`; consumers should tolerate all three forms.

### 1.2 Response metadata (organization echo — mandatory)

Every renter-portal response carries `meta` so isolation can be asserted by tests
(JSONKit "echo tenant id in meta" pattern; [multi_org_data_model.md](../research_notes/Renter%20portal%20multiple%20organizations/multi_org_data_model.md)
Q4):

```json
"meta": {
  "scope": "renter",
  "tenant_id": 42,
  "organizations": [1, 3],
  "request_id": "01J...uuid"
}
```

- `organizations` is the set of organization ids the renter currently reaches
  through **active** memberships (used for list responses; a single org id for
  single-lease responses).
- Every list item and every single-resource payload **also** echoes
  `organization_id` (and `organization.name`) directly on the item — tests must never
  rely on `meta` alone.
- `meta.organizations` must never include an organization the renter has no membership in.

### 1.3 Pagination & filtering conventions

| Parameter | Applies to | Rule |
|-----------|-----------|------|
| `page` | all list endpoints | 1-based, default `1`. |
| `per_page` | all list endpoints | **v1 ships a fixed page size of 20** (F-23); the parameter is accepted but ignored. |
| `status` | leases, payments, maintenance | allow-listed values only; invalid → `422 VALIDATION_ERROR`. |
| `organization_id` | list endpoints only | **Selective filter**, never authority. Unknown/foreign id → empty page, not data. Must not widen scope. |
| `sort` | leases, ledger | allow-list (`-start_date`, `due_date`); unsupported → `422`. |
| `fields[...]` | sparse fieldsets (May) | allow-listed per type; unsupported field → `422` (no internal column probing). |

**F-23 normative envelope** (supersedes the illustrative `"pagination"` blocks
in the endpoint examples below): `data` is the item array; pagination state is
in sibling `meta` and `links` keys.

```json
{
  "status": "success",
  "message": "Success",
  "data": [ ... ],
  "meta": { "current_page": 1, "per_page": 20, "total": 2, "last_page": 1 },
  "links": { "first": "…?page=1", "last": "…?page=1", "prev": null, "next": null }
}
```

### 1.4 Rate limiting

| Route group | Limit (proposed) | Rationale |
|-------------|------------------|-----------|
| `/renter/auth/login`, `forgot-password` | 5/min per IP **and** per account identifier | OWASP: bind counter to account + IP |
| `/renter/payments/intent`, `POST /renter/payments` | 10/min per tenant | Prevent duplicate charges / abuse |
| `/renter/documents/{id}/download` | 60/min per tenant | Signed-URL generation cost |
| All other authenticated routes | 120/min per tenant | Baseline |

Exceeding a limit → `429 TOO_MANY_REQUESTS` with the standard envelope.

---

## 2. Endpoint inventory

All authenticated routes require `auth:tenant`. Public auth routes are marked.

### 2.1 Authentication & identity

| Method | Path | Auth | Purpose |
|--------|------|------|---------|
| POST | `/renter/auth/register` | public | Self-registration (exact-email/account linking hint) |
| POST | `/renter/auth/invite/accept` | public | Accept an org/lease invite + set password |
| POST | `/renter/auth/login` | public | Login on `tenant` guard → tenant-scoped token |
| POST | `/renter/auth/forgot-password` | public | Send reset link via `tenant` broker |
| POST | `/renter/auth/reset-password` | public | Reset via `tenant` broker |
| POST | `/renter/auth/logout` | `auth:tenant` | Invalidate current renter token |
| GET | `/renter/auth/me` | `auth:tenant` | Current renter identity + reachable organizations |

### 2.2 Leases & discovery

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/renter/leases` | Cross-org unified "My Leases" (filters + pagination) — differentiator |
| GET | `/renter/leases/{lease}` | Lease detail (membership-gated) |

### 2.3 Ledger, balance & statements

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/renter/leases/{lease}/ledger` | Itemized running ledger (paginated) |
| GET | `/renter/leases/{lease}/balance` | Three balance figures + credit + deposit |
| GET | `/renter/leases/{lease}/statements/{statement}` | Download statement (signed URL or binary) |

### 2.4 Documents

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/renter/leases/{lease}/documents` | List documents shared for this lease |
| GET | `/renter/documents/{document}/download` | Authorize then return short-TTL signed URL |

### 2.5 Payments & receipts

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/renter/leases/{lease}/payments` | Payment history for a lease |
| POST | `/renter/payments/intent` | Create Stripe PaymentIntent for one lease |
| POST | `/renter/payments` | Record a manual payment where applicable |
| GET | `/renter/payments/{payment}/receipt` | Receipt (signed URL / PDF) |

### 2.6 Maintenance, notifications & profile

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/renter/maintenance-requests` | Renter's own requests (own unit/lease only) |
| POST | `/renter/maintenance-requests` | Create request on own unit |
| GET | `/renter/maintenance-requests/{request}` | Show request + comments |
| POST | `/renter/maintenance-requests/{request}/comments` | Add comment |
| GET | `/renter/maintenance-requests/{maintenanceRequest}/comments` | Paginated comment history (`{id, body, author_id, author_name, created_at}`) |
| GET | `/renter/notifications` | Notices/announcements/messages (paginated) |
| GET | `/renter/profile` | Own profile + contact preferences |
| PUT | `/renter/profile` | Update own profile |
| GET | `/renter/preferences` | Notification settings |
| PUT | `/renter/preferences` | Update notification settings |

### 2.7 Staff-side organization renter profiles & invitations

All routes in this section use **`auth:sanctum` (staff)**. The organization is derived
from the server-side session/context, **never** from client input. There is deliberately
**no** global renter-directory/search endpoint; the internal existence check returns the
same uniform response whether or not a global `tenants` account exists.

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/organizations/{org}/renters` | List **org-scoped** profiles (`organization_renters`) only, paginated. |
| POST | `/organizations/{org}/renters` | Create an org-specific profile (`tenant_id` null until association); may create an invitation. Uniform existence-safe response. |
| GET | `/organizations/{org}/renters/{profile}` | Show one profile in this org only (`404` if foreign). |
| PUT | `/organizations/{org}/renters/{profile}` | Edit org-owned profile fields (name, email, phone, emergency contact, status). |
| POST | `/organizations/{org}/renters/{profile}/associate` | Explicit staff association action (only after verification + renter consent). |
| GET | `/renter-invitations` | List org invitations (paginated, newest first; optional `status` filter). |
| POST | `/renter-invitations` | Create/resend an invitation (hashed token, expiry, type, org/lease context). |
| POST | `/renter-invitations/{id}/resend` | Rotate token/expiry for a `pending` invitation; non-pending → `422`. |
| POST | `/renter-invitations/{id}/cancel` | Cancel a `pending` invitation only; non-pending → `422`. |

### 2.8 Renter-side invitations

`GET`/`POST` routes below require `auth:tenant` unless marked public. Invitation tokens
are passed in the **request body**, never in a query string; the token is not an auth
credential and authorizes only the accept/decline flow.

| Method | Path | Auth | Purpose |
|--------|------|------|---------|
| GET | `/renter/invitations` | `auth:tenant` | Pending invitations for the account (account management). |
| GET | `/renter/invitations/{id}` | `auth:tenant` | Review inviting org + property/lease context. |
| POST | `/renter/invitations/{id}/accept` | `auth:tenant` / public token flow | Explicit accept → profile link + membership in a transaction. |
| POST | `/renter/invitations/{id}/decline` | `auth:tenant` / public token flow | Explicit decline → no link/membership. |
| POST | `/renter/auth/verify-email` | public | Workflow A email verification before account creation/association. |

> The target model and normative workflows are specified in
> [doc 17 §4–§5](17-renter-architecture-assessment-and-plan.md#4-target-architecture).

### 2.9 Occupants (non-user household members) (Proposed)

Information-only people recorded in `lease_occupants` on the renter's own lease. They are
**not** platform users: no `tenants` identity (one is never auto-created for them), no
portal login, no invitation and no access to any data. System-user participants — primary
tenants, co-tenants and guarantors — are instead `lease_renters` memberships (§7.2).
All routes require `auth:tenant` and the lease must resolve through membership (§4); the
submitting `submitted_by_tenant_id` is derived server-side.

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/renter/leases/{lease}/occupants` | List occupants on this lease (PII rules in §3.10). |
| POST | `/renter/leases/{lease}/occupants` | Add an occupant (name, phone, mobile, optional document fields). |
| PUT | `/renter/leases/{lease}/occupants/{occupant}` | Edit an existing occupant record. |
| DELETE | `/renter/leases/{lease}/occupants/{occupant}` | Remove an occupant record (append-only audit). |
| GET | `/renter/leases/{lease}/occupants/{occupant}/document` | **Dedicated authorized document endpoint** — the only place identity-document fields may appear. |

`organization_id`, `lease_id` and the submitting `submitted_by_tenant_id` are always derived
server-side from the resolved membership; clients cannot supply them (NT-15, NT-27).

---

## 3. Request / response examples

### 3.1 Auth

**POST `/renter/auth/invite/accept`**

```json
// Request
{ "token": "invite-token-from-email", "name": "Riley Renter",
  "password": "S3cure!Pass", "password_confirmation": "S3cure!Pass" }
```

```json
// 200
{
  "status": "success", "message": "Invitation accepted.",
  "data": {
    "tenant": { "id": 42, "name": "Riley Renter", "email": "riley@example.com", "email_verified_at": "2026-11-21T10:00:00Z" },
    "token": "42|random...", "token_type": "Bearer",
    "memberships": [ { "lease_id": 7, "organization_id": 1, "role": "primary" } ]
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

**POST `/renter/auth/login`**

```json
// Request
{ "email": "riley@example.com", "password": "S3cure!Pass" }
```

```json
// 200
{
  "status": "success", "message": "Success",
  "data": { "tenant": { "id": 42, "email": "riley@example.com" },
            "token": "42|random...", "token_type": "Bearer" },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1, 3], "request_id": "01J..." }
}
```

- Wrong credentials → `401 INVALID_CREDENTIALS`. Unverified email → `403 EMAIL_NOT_VERIFIED` (§6).
- Login regenerates the session; issuing a new token may revoke the prior renter token (recommended, DQ-14).

**POST `/renter/auth/forgot-password`** → `{ "email": "..." }`; `200` generic
"Password reset link sent to your email." regardless of account existence.
Failure → `422 RESET_LINK_FAILED`.

**POST `/renter/auth/reset-password`** →
`{ "email", "password", "password_confirmation", "token" }`; `200` "Password reset
successfully."; invalid/expired token → `422 INVALID_RESET_TOKEN` (tenant broker).

**POST `/renter/auth/logout`** (`auth:tenant`) → `200` success envelope with
`data: []` and message `"Logged out."`; invalidates only the current renter
token. **Must not** invoke global `logoutOtherDevices()`. The platform surface
has the equivalent `POST /api/v1/platform/auth/logout`.

**GET `/renter/auth/me`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "tenant": {
      "id": 42, "name": "Riley Renter", "email": "riley@example.com",
      "phone": "555-0100", "email_verified_at": "2026-11-21T10:00:00Z",
      "avatar": { "path_set": false, "mime": null, "size": null, "uploaded_at": null },
      "abilities": ["view_ledger", "pay", "download_statement"]
    },
    "organizations": [
      { "id": 1, "name": "Acme Property Mgmt" },
      { "id": 3, "name": "Northstar Rentals" }
    ]
  }
}
```

> `organizations` is derived from organizations where the renter has at least
> one visible lease (ordered by id). `tenant.abilities` is
> `["view_ledger", "pay", "download_statement"]` when at least one organization
> is reachable, otherwise `[]`. When `avatar.path_set` is true, a short-lived
> signed avatar `url` is added to `tenant.avatar`.

### 3.2 Lease discovery

**GET `/renter/leases?status=active&organization_id=1&page=1&per_page=20`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "items": [
      {
        "id": 7, "status": "active", "start_date": "2026-01-01", "end_date": "2026-12-31",
        "organization_id": 1, "organization": { "id": 1, "name": "Acme Property Mgmt" },
        "property": { "id": 12, "name": "Harbor View", "address": "512 Harbor View St" },
        "unit": { "id": 33, "number": "4B" },
        "lease_label": "Acme Property Mgmt · Harbor View, 512 Harbor View St · Unit 4B · Lease #7",
        "role": "primary", "access": "full",
        "balance": { "balance_due": "600.00", "full_balance": "1800.00", "credit_balance": "0.00" }
      },
      {
        "id": 19, "status": "active", "start_date": "2026-06-01", "end_date": "2027-05-31",
        "organization_id": 3, "organization": { "id": 3, "name": "Northstar Rentals" },
        "property": { "id": 40, "name": "Cedar Court", "address": "88 Cedar Rd" },
        "unit": { "id": 55, "number": "2A" },
        "lease_label": "Northstar Rentals · Cedar Court, 88 Cedar Rd · Unit 2A · Lease #19",
        "role": "co_tenant", "access": "full",
        "balance": { "balance_due": "0.00", "full_balance": "1200.00", "credit_balance": "0.00" }
      }
    ],
    "pagination": { "current_page": 1, "per_page": 20, "total": 2, "last_page": 1 }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1, 3], "request_id": "01J..." }
}
```

Rules demonstrated: both orgs present (S3/S4); full qualifier chain; each lease carries
its **own** balance; no cross-org summed balance; active-first ordering; `access` reflects
membership state.

**GET `/renter/leases/{lease}`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "id": 7, "status": "active", "organization_id": 1,
    "organization": { "id": 1, "name": "Acme Property Mgmt" },
    "property": { "id": 12, "name": "Harbor View", "address": "512 Harbor View St" },
    "unit": { "id": 33, "number": "4B" },
    "lease_label": "Acme Property Mgmt · Harbor View · Unit 4B · Lease #7",
    "terms": { "start_date": "2026-01-01", "end_date": "2026-12-31",
               "move_in_date": "2026-01-03", "move_out_date": null,
               "monthly_rent": "1200.00", "rent_due_day": 1,
               "late_fee_policy": "flat 50.00 after 3 days" },
    "deposit": { "held": "1200.00", "refunded": "0.00" },
    "co_tenants": [
      { "id": 42, "name": "Riley Renter", "role": "primary", "is_self": true },
      { "id": 43, "name": "Sam Roommate", "role": "co_tenant", "is_self": false,
        "email": null, "phone": null }
    ],
    "access": "full"
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

- Co-tenant PII (`email`, `phone`) is `null` for other renters (masking).
- Unreachable / closed / voided lease → `404 NOT_FOUND`.

### 3.3 Ledger & balance

**GET `/renter/leases/{lease}/ledger?page=1&per_page=20`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "items": [
      { "id": 900, "date": "2026-11-01", "type": "charge", "category": "rent",
        "description": "Monthly rent", "amount": "1000.00", "running_balance": "1000.00",
        "reference": "INV-2026-11", "note": null },
      { "id": 901, "date": "2026-11-05", "type": "payment", "method": "ach",
        "description": "Partial payment", "amount": "-400.00", "running_balance": "600.00",
        "reference": "PMT-778", "status": "succeeded", "note": null },
      { "id": 902, "date": "2026-11-06", "type": "late_fee",
        "description": "Late fee", "amount": "50.00", "running_balance": "650.00",
        "reference": "LF-12", "note": null }
    ],
    "pagination": { "current_page": 1, "per_page": 20, "total": 3, "last_page": 1 }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

The `note` field is the tenant-visible note (private/internal notes never exposed).

**GET `/renter/leases/{lease}/balance`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "lease_id": 7, "organization_id": 1, "organization": { "id": 1, "name": "Acme Property Mgmt" },
    "posted_ledger_balance": "650.00",
    "balance_due": "650.00",
    "full_balance": "1850.00",
    "credit_balance": "0.00",
    "deposit_held": "1200.00",
    "as_of": "2026-11-21",
    "currency": "BDT"
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

Formulas are defined in [doc 15 §8](15-renter-self-service-feature-spec.md#8-balance-computation-rules-exact-formulas).

### 3.4 Statements

**GET `/renter/leases/{lease}/statements/{statement}`**

```json
// 200 — signed-URL semantics (same pattern as documents, §3.5)
{
  "status": "success", "message": "Success",
  "data": {
    "statement_id": 55, "lease_id": 7, "organization_id": 1,
    "period": "2026-10", "issued_at": "2026-11-01T00:00:00Z",
    "download_url": "https://api.zoniq.test/api/v1/renter/documents/880/download?expires=...&signature=...",
    "expires_at": "2026-11-21T10:05:00Z"
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

- Statement must belong to the resolved lease; otherwise `404 STATEMENT_NOT_AVAILABLE`.

### 3.5 Documents

**GET `/renter/leases/{lease}/documents`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "items": [
      { "id": 880, "name": "Signed Lease Agreement", "category": "lease",
        "uploaded_at": "2026-01-02T09:00:00Z", "size_bytes": 245760,
        "organization_id": 1, "lease_id": 7 },
      { "id": 881, "name": "Addendum — Pet Policy", "category": "addendum",
        "uploaded_at": "2026-01-02T09:01:00Z", "size_bytes": 88234,
        "organization_id": 1, "lease_id": 7 }
    ],
    "pagination": { "current_page": 1, "per_page": 20, "total": 2, "last_page": 1 }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

**GET `/renter/documents/{document}/download`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "document_id": 880, "lease_id": 7, "organization_id": 1,
    "download_url": "https://api.zoniq.test/api/v1/renter/documents/880/download?expires=1795...&signature=abc...",
    "expires_at": "2026-11-21T10:05:00Z"
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

Signed-URL semantics (normative):

1. Authorize membership for the document's lease + org **before** signing (`§7` of doc 15).
2. Generate a short-TTL signed URL scoped to the single object + `GET` operation
   (`temporarySignedRoute()` / `Storage::temporaryUrl`). DQ-25 **ACCEPTED / RESOLVED**
   (Planned): TTL is **15 minutes**.
3. The URL guarantees integrity + expiry, **not** single use; the serve-time membership
   recheck is **mandatory** per DQ-25. A link issued for closed A must not serve after
   A's access ends.
4. Emit an append-only access event `{document_id, tenant_id, lease_id, organization_id,
   timestamp, ip, user_agent, outcome}`.
5. Unauthorized / foreign / missing document → `404 DOCUMENT_NOT_AVAILABLE`.
   Expired/tampered URL → `403 SIGNED_URL_INVALID`.

### 3.6 Payments & receipts

**GET `/renter/leases/{lease}/payments`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "items": [
      { "id": 778, "date": "2026-11-05", "amount": "400.00", "method": "ach",
        "status": "succeeded", "rent_charge_id": 900, "payer": { "tenant_id": 42 },
        "stripe_payment_intent_id": "pi_3P...", "note": "Partial payment" },
      { "id": 790, "date": "2026-09-30", "amount": "80.00", "method": "card",
        "status": "failed", "rent_charge_id": 900, "failure_reason": "insufficient_funds" }
    ],
    "pagination": { "current_page": 1, "per_page": 20, "total": 2, "last_page": 1 }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

**POST `/renter/payments/intent`**

```json
// Request
{ "lease_id": 7, "amount": "650.00", "payment_method_type": "card" }
```

```json
// 200
{
  "status": "success", "message": "Success",
  "data": {
    "payment_intent_client_secret": "pi_3P..._secret_...",
    "payment_intent_id": "pi_3P...", "amount": "650.00", "currency": "BDT",
    "lease_id": 7, "organization_id": 1,
    "expires_at": "2026-11-21T10:30:00Z"
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

- `lease_id` must resolve through membership; amount > 0 and ≤ allowed target (Balance Due
  or Full Balance per DQ-15 **ACCEPTED / RESOLVED**: three per-lease figures — Balance Due,
  Full Balance and running ledger balance; no cross-org summed balance) → else
  `422 PAYMENT_AMOUNT_INVALID`.
- Closed lease / expired window → `409 LEASE_INACTIVE` / `409 ACCESS_WINDOW_EXPIRED`.
- Renter payer identity must be recorded (`paid_by_tenant_id` — DQ-05 **ACCEPTED / RESOLVED**,
  Planned: nullable polymorphic payer alongside `paid_by_user_id` / D-03).
- Stripe webhook keeps idempotency by `stripe_payment_intent_id` (BR-17) — webhook route
  is staff/infrastructure, out of this renter contract.

**POST `/renter/payments`** (manual, where the organization permits)

```json
// Request
{ "lease_id": 7, "rent_charge_id": 900, "amount": "100.00", "method": "cash" }
```
→ `201` with the created payment; allocation applied per doc 15 §8.6. Manual renter
submission is subject to organization settings and DQ-05.

**GET `/renter/payments/{payment}/receipt`** → `200` signed URL / PDF receipt with
date, amount, purpose, lease, payer, method, "paid in full or balance due + due date"
(receipt content best practice, billing_balance_visibility Q6). Foreign payment → `404`.

### 3.7 Maintenance

**GET `/renter/maintenance-requests`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "items": [
      { "id": 210, "unit": "Harbor View · Unit 4B", "organization_id": 1,
        "title": "Leaking faucet", "category": "plumbing", "priority": "high",
        "status": "in_progress", "created_at": "2026-11-18T08:00:00Z" }
    ],
    "pagination": { "current_page": 1, "per_page": 20, "total": 1, "last_page": 1 }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

**POST `/renter/maintenance-requests`**

```json
// Request
{ "lease_id": 7, "title": "Broken heater", "description": "No heat since last night",
  "category": "hvac", "priority": "high", "attachments": ["<upload tokens>"] }
```

→ `201` request with derived SLA due time (doc 10). `lease_id` must resolve through
membership; the unit is derived from the lease, never client-supplied. Closed lease →
`409 LEASE_INACTIVE`. Comment author is the `Tenant` (DQ-13 / doc 13 DQ-13).

**POST `/renter/maintenance-requests/{request}/comments`** → `{ "body": "..." }` → `201`
comment with `author: { tenant_id: 42 }`; request must belong to the renter's lease.

**GET `/renter/maintenance-requests/{maintenanceRequest}/comments`** returns the
standard paginated envelope (`?page=`, 20 per page, oldest first). Each item is
`{ "id": 1, "body": "...", "author_id": 42, "author_name": "Riley Renter",
"created_at": "2026-11-20T12:00:00+00:00" }`. Staff use the equivalent
`GET /api/v1/maintenance-requests/{maintenanceRequest}/comments`. Requests whose
unit is not on one of the renter's visible leases return `404 NOT_FOUND`.

### 3.8 Notifications, profile & preferences

**GET `/renter/notifications`**

```json
{
  "status": "success", "message": "Success",
  "data": {
    "items": [
      { "id": "uuid", "type": "announcement", "organization_id": 1,
        "title": "Water shutoff Friday", "read_at": null, "created_at": "2026-11-20T..." }
    ],
    "pagination": { "current_page": 1, "per_page": 20, "total": 1, "last_page": 1 }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

Co-tenant-addressed notices are masked per doc 15 §7.3.

**GET/PUT `/renter/profile`**

```json
// GET 200 data
{ "tenant_id": 42, "name": "Riley Renter", "email": "riley@example.com",
  "phone": "+1-555-0100", "email_verified_at": "2026-11-21T10:00:00Z" }
```

```json
// PUT request
{ "name": "Riley Renter", "phone": "+1-555-0199", "current_password": "S3cure!Pass" }
```

- Email change requires re-verification; sensitive changes require step-up (FR-RP-05).
- Profile is the **global** renter record; per-org preferences live under preferences,
  not duplicated person rows (GDPR accuracy).

**GET/PUT `/renter/preferences`**

```json
// GET 200 data / PUT 200 data — complete merged tree
{
  "channels": { "email": true, "sms": false, "push": false },
  "categories": { "rent_due": true, "maintenance_updates": true, "announcements": true }
}
```

`PUT` accepts a partial tree (any subset of the boolean `channels`/`categories`
keys; unknown keys → `422 VALIDATION_ERROR`) and merges it into the stored
preferences. Defaults are `email: true`, `sms: false`, `push: false`,
`rent_due: true`, `maintenance_updates: true`, `announcements: true`. Preferences
are stored on the authenticated tenant record; there is no per-organization
selector in v1. The response message on update is
`"Notification preferences updated."`.

### 3.9 Organization profiles & invitations

**POST `/organizations/{org}/renters`** (staff)

```json
// Request
{ "name": "Riley Renter", "email": "riley@example.com",
  "phone": "+1-555-0100", "emergency_contact": "+1-555-0199",
  "create_invitation": true, "lease_id": 7 }
```

```json
// 200/201 — uniform response (never reveals whether a global account exists)
{
  "status": "success",
  "message": "If an account exists, instructions have been sent; otherwise an invitation to register has been sent.",
  "data": {
    "organization_renter": { "id": 88, "organization_id": 1, "tenant_id": null,
      "name": "Riley Renter", "email": "riley@example.com", "status": "invited" },
    "invitation": { "id": 501, "status": "pending", "invitation_type": "new_renter",
      "expires_at": "2026-11-28T10:00:00Z", "organization_id": 1, "lease_id": 7 }
  },
  "meta": { "scope": "staff", "organization_id": 1, "request_id": "01J..." }
}
```

**GET `/renter-invitations`** (staff) returns the active organization's
invitations in the standard paginated envelope (`?page=`, 20 per page, newest
first) with an optional `status` filter
(`pending|accepted|declined|expired|cancelled`). Rows contain `id`,
`organization_id`, `organization_renter_id`, `email`, `name` and `phone` from
the linked profile, `invitation_type`, `status`, `expires_at`, `accepted_at`
and `created_at`. Foreign organization invitations are never returned.

**POST `/renter-invitations`** (staff) → `201` with
`{ invitation: {...}, invitation_token: "<raw token>" }`. The raw token is
returned only in this response (no mailer in v1) and only its SHA-256 hash is
stored; the message is uniform whether or not a global renter account exists.

**POST `/renter-invitations/{id}/resend`** (staff) → `200` with
`{ invitation: {...}, invitation_token: "<new raw token>" }` and a fresh expiry;
only `pending` invitations can be resent (`422` otherwise). Foreign org
invitations return `404`.

**POST `/renter-invitations/{id}/cancel`** (staff) → `200` with `data: []` and
message `"Invitation cancelled."`; only `pending` invitations can be cancelled
(`422` otherwise) and foreign org invitations return `404`. Cancellation writes
an `invitation.cancelled` audit event.

**GET `/renter/invitations`** (`auth:tenant`)

```json
{
  "status": "success", "message": "Success",
  "data": {
    "items": [
      { "id": 501, "organization_id": 1, "organization": { "id": 1, "name": "Acme Property Mgmt" },
        "property": { "name": "Harbor View", "address": "512 Harbor View St" },
        "lease_id": 7, "lease_label": "Acme Property Mgmt · Unit 4B · Lease #7",
        "status": "pending", "expires_at": "2026-11-28T10:00:00Z" }
    ],
    "pagination": { "current_page": 1, "per_page": 20, "total": 1, "last_page": 1 }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1, 3], "request_id": "01J..." }
}
```

**POST `/renter/invitations/{id}/accept`** — token in the body, never in the URL.

```json
// Request (existing account / Workflow B)
{ "token": "raw-token-from-email" }
```

```json
// 200 — Workflow B: existing account, new tenancy appears (no new account created)
{
  "status": "success", "message": "Invitation accepted.",
  "data": {
    "tenant": { "id": 42, "email": "riley@example.com", "email_verified_at": "2026-11-21T10:00:00Z" },
    "organization_renter": { "id": 88, "organization_id": 1, "tenant_id": 42, "status": "linked" },
    "tenancy": { "lease_id": 7, "organization_id": 1, "renter_role": "primary",
                 "invitation_status": "accepted", "tenancy_access_status": "active" }
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1, 3], "request_id": "01J..." }
}
```

- Workflow A (`new_renter`) instead requires `email` verification + password creation via
  `/renter/auth/verify-email` then `/renter/auth/register`; association happens in the
  same transaction as account creation.
- **Decline** → `200` with `{ "status": "declined" }`; no link/membership is created.
- Replay/expired/cancelled/mismatched token → uniform `422 INVITATION_INVALID`
  (single error code for all token failures to prevent an oracle).
- Unverified email → `403 EMAIL_NOT_VERIFIED`; profile `tenant_id` stays `null`.

### 3.10 Occupants (Proposed)

**POST `/renter/leases/7/occupants`**

```json
// Request
{ "name": "Alex Occupant", "phone": "+1-555-0101", "mobile": "+1-555-0102",
  "identity_document_type": "passport", "identity_document_number": "X1234567",
  "date_of_birth": "1990-04-12" }
```

```json
// 201 — identity document values are never returned here
{
  "status": "success", "message": "Success",
  "data": {
    "id": 55, "organization_id": 1, "lease_id": 7,
    "name": "Alex Occupant", "phone": "+1-555-0101", "mobile": "+1-555-0102",
    "date_of_birth": "1990-04-12", "has_identity_document": true,
    "created_at": "2026-11-24T09:00:00Z", "updated_at": "2026-11-24T09:00:00Z"
  },
  "meta": { "scope": "renter", "tenant_id": 42, "organizations": [1], "request_id": "01J..." }
}
```

- `identity_document_type`, `identity_document_number` and `date_of_birth` are all
  **optional**; a submission with only `name` (plus optional phone/mobile) is valid.
- `identity_document_number` (and the type) appear **only** via
  `GET /renter/leases/{lease}/occupants/{occupant}/document`, which authorizes the
  submitting renter or the lease's org staff, logs access, and returns
  `404 OCCUPANT_DOCUMENT_NOT_AVAILABLE` otherwise. List/detail responses expose at most
  `has_identity_document` (a presence flag), never document values (NT-32).
- **GET `/renter/leases/{lease}/occupants`** returns the same fields as a paginated
  `items` array. Other co-tenants never see these records at all (masked/omitted);
  only the submitting renter and the lease's org staff may read them.
- **PUT / DELETE** accept the same contact/document fields and return the updated record /
  `{ "status": "deleted" }`. Every create/update/delete appends an audit event with
  actor, org, lease, action and timestamp and **no** identity-document values.
- No `tenants` row, account, login, invitation, token or data access is created for the
  occupant, who is never automatically treated as a tenant. Portal access — for an occupant
  or a guarantor — requires an explicit, separate invitation → verification → global
  `tenants` account → org profile → `lease_renters` membership, never automatic.

---

## 4. Explicit cross-org rules (normative)

1. **Resolve every lease ID through org-profile memberships.** For any `{lease}`
   parameter, the lookup is `tenant_id (auth) → organization_renters → lease_renters →
   lease`. A global `Lease::find()` with a post-hoc check is forbidden. Organization scope
   follows transitively from the lease; `lease_tenants` is superseded (doc 17 §4.4).
2. **Organization identity echoed everywhere.** `organization_id` + `organization.name`
   on every item and single resource, plus `meta.organizations`. Tests assert no foreign
   org appears (report §Zoniq recommendations; multi_org_data_model Q4).
3. **No nested `?include=` that crosses organizations.** If includes are ever supported,
   allow-list them per resource type and reject unsupported paths with `422`. An
   `organization` relationship must resolve only to orgs the renter belongs to. Never
   offer a generic `?include=documents,payments` that could traverse another lease/org.
4. **404 for unauthorized IDs.** Cross-org, cross-renter, cross-unit, closed/voided and
   foreign document/payment/statement ids all return `404 NOT_FOUND` (or the specific
   `*_NOT_AVAILABLE` code with HTTP 404) — never `200`, never `403` that confirms existence.
5. **Filters are selectors, never authority.** `organization_id`, `status`, `fields`,
   `sort` narrow an already memberships-scoped query; they cannot widen it. An unknown
   org id yields an empty page.
6. **No cross-org write path.** Every POST/PUT targets exactly one lease/org. There is
   no global "pay all my leases" endpoint (DQ-18).
7. **No cached single active-org assumption.** Request scope is recomputed; cache keys
   include `(tenant_id, organization_id, lease_id, permission_version)`; closure
   invalidates only the renter+org pair.

---

## 5. Error codes — renter-specific additions (conceptual)

These extend the existing `ApiErrorCode` catalog in [doc 07 §1.2](07-api-specification.md#12-error-codes-appenumsapierrorcode).
They are **proposed**, not implemented. Existing codes (`VALIDATION_ERROR`,
`UNAUTHENTICATED`, `UNAUTHORIZED`, `NOT_FOUND`, `TOO_MANY_REQUESTS`, etc.) remain unchanged;
cross-org/unauthorized object access uses `NOT_FOUND` at HTTP 404.

| Code (proposed) | HTTP | Meaning |
|-----------------|------|---------|
| `EMAIL_NOT_VERIFIED` | 403 | Renter email not verified; lease data withheld. |
| `LEASE_INACTIVE` | 409 | Lease closed/terminal; transactional action denied. |
| `ACCESS_WINDOW_EXPIRED` | 409 | Post-move-out grace window over; only record view remains. |
| `MEMBERSHIP_REVOKED` | 404 | Membership ended/revoked (mapped to not-found). |
| `DOCUMENT_NOT_AVAILABLE` | 404 | Document missing/foreign/unavailable. |
| `STATEMENT_NOT_AVAILABLE` | 404 | Statement missing/foreign. |
| `SIGNED_URL_INVALID` | 403 | Signed URL expired, tampered, or membership gone at serve time. |
| `PAYMENT_AMOUNT_INVALID` | 422 | Amount ≤ 0 or exceeds allowed target. |
| `PAYMENT_METHOD_NOT_ALLOWED` | 422 | Method disabled by org settings. |
| `NOT_A_CO_TENANT` | 404 | Action requires lease membership the renter lacks. |
| `DUPLICATE_PAYMENT` | 409 | Idempotency key / intent already processed. |
| `INVITATION_INVALID` | 422 | Invitation token invalid, already used, expired, cancelled, or mismatched to the authenticated account — **one uniform code** for all token failures (no oracle). |
| `INVITATION_EXPIRED` | 422 | Invitation past `expires_at` (internal reason; public response still `INVITATION_INVALID`). |
| `INVITATION_ALREADY_USED` | 409 | Invitation already accepted (internal reason; public response still `INVITATION_INVALID`). |
| `INVITATION_CANCELLED` | 409 | Invitation cancelled by staff (internal reason; public response still `INVITATION_INVALID`). |
| `DUPLICATE_ORG_RENTER` | 409 | An org-scoped profile already exists for this email/tenant at this organization. |
| `PROFILE_ALREADY_LINKED` | 409 | Org profile is already linked to a different global tenant; reassignment forbidden. |
| `TENANCY_NOT_ACTIVE` | 409 | Membership not accepted/active for this lease (`invitation_status`/`tenancy_access_status`). |
| `EMAIL_VERIFICATION_REQUIRED` | 403 | Email verification must complete before association (companion to `EMAIL_NOT_VERIFIED`). |
| `OCCUPANT_NOT_FOUND` | 404 | Occupant (`lease_occupants`) missing or not attached to the resolved lease (foreign/cross-org id maps here or to `NOT_FOUND`). |
| `OCCUPANT_DOCUMENT_NOT_AVAILABLE` | 404 | Occupant identity document unavailable or caller not authorized for the dedicated document endpoint. |

---

## 6. Negative test matrix

Expected responses for the cases in doc 15 §11.1. All unauthorized object IDs map to
404; guard/isolation and state cases map as shown.

| ID | Case | Actor / setup | Request | Expected HTTP | Expected `error_code` |
|----|------|---------------|---------|---------------|------------------------|
| NT-01 | Horizontal IDOR (same org) | Renter A vs Renter B's lease | `GET /renter/leases/{B}` | 404 | `NOT_FOUND` |
| NT-02 | Cross-org lease | R with only org A vs org B lease | `GET /renter/leases/{B-org}` | 404 | `NOT_FOUND` |
| NT-03 | Cross-org ledger/payment/doc | R vs foreign lease child | any `{lease}/ledger\|payments\|documents` | 404 | `NOT_FOUND` |
| NT-04 | Same-org cross-unit lease | R member of L1 vs L2 same org | `GET /renter/leases/{L2}` | 404 | `NOT_FOUND` |
| NT-05 | Foreign document | R vs other lease's document | `GET /renter/documents/{D}` | 404 | `DOCUMENT_NOT_AVAILABLE` |
| NT-06 | Closed lease write (A closed) | Membership ended | `POST /renter/payments/intent` on A | 409 | `LEASE_INACTIVE` |
| NT-07 | Closed A / active B same session | Both leases | write A then read B | A: 409; B: **200** | `LEASE_INACTIVE` / — |
| NT-08 | Grace window expired | Lease ended > grace | `POST /renter/payments` | 409 | `ACCESS_WINDOW_EXPIRED` |
| NT-09 | Expired/tampered signed URL | R | `GET download?expires=...&signature=bad` | 403 | `SIGNED_URL_INVALID` |
| NT-10 | Signed URL after closure | Link issued pre-closure | follow URL post-closure | 403/404 | `SIGNED_URL_INVALID` / `DOCUMENT_NOT_AVAILABLE` |
| NT-11 | Guard isolation — staff token on renter route | Sanctum `User` token | `GET /renter/leases` | 401 | `UNAUTHENTICATED` |
| NT-12 | Guard isolation — renter token on staff route | Tenant token | `GET /api/v1/properties` | 401 | `UNAUTHENTICATED` |
| NT-13 | Guest on renter route | no token | `GET /renter/leases` | 401 | `UNAUTHENTICATED` |
| NT-14 | Unverified email | unverified tenant | `GET /renter/leases` | 403 | `EMAIL_NOT_VERIFIED` |
| NT-15 | Mass assignment | R sets `organization_id`/`tenant_id` | POST maintenance/payment | 422 or ignored | `VALIDATION_ERROR` |
| NT-16 | Foreign organization filter | R with orgs [1] | `GET /renter/leases?organization_id=3` | 200 empty page | — |
| NT-17 | Invalid include/field | R | `?include=other_org_payments` | 422 | `VALIDATION_ERROR` |
| NT-18 | Rate limit | >5 login attempts/min | login | 429 | `TOO_MANY_REQUESTS` |
| NT-19 | Invitation token replay | Already-accepted token reused | `POST /renter/invitations/{id}/accept` | 422 | `INVITATION_INVALID` |
| NT-20 | Expired invitation token | `expires_at` in past | accept with token | 422 | `INVITATION_INVALID` |
| NT-21 | Cancelled invitation token | Staff cancelled a pending invite | accept with token | 422 | `INVITATION_INVALID` |
| NT-22 | Email enumeration | Existing vs non-existing email at staff create and public invite | create invite / register | identical uniform response | — |
| NT-23 | Cross-org profile access | Staff/renter vs another org's `organization_renters` row | `GET /organizations/{org}/renters/{profile}` | 404 | `NOT_FOUND` |
| NT-24 | Associate with unverified email | `email_verified_at` null | accept / register | 403 | `EMAIL_NOT_VERIFIED` |
| NT-25 | Associate to another tenant | Token/profile belongs to tenant X, caller is tenant Y | accept with account Y | 404/409 | `INVITATION_INVALID` |
| NT-26 | Duplicate org profile | Same email already has a profile at this org | `POST /organizations/{org}/renters` | 409 | `DUPLICATE_ORG_RENTER` |
| NT-27 | Client-supplied IDs | R sets `organization_id`/`tenant_id`/`organization_renter_id`/`lease_id` | profile create / accept | 422 or ignored | `VALIDATION_ERROR` |
| NT-28 | Cross-org invitation acceptance | Org A token used with Org B context | accept | 404 | `INVITATION_INVALID` |
| NT-29 | One renter declines, another accepts | Two invitees on one lease | accept + decline | independent statuses | — |
| NT-30 | Transaction rollback | Forced failure mid-acceptance | accept | 500/422, no partial state | — |
| NT-31 | Cross-lease / cross-org occupant access | R is a member of L1; occupant C belongs to L2 (other lease, same or different org) | `GET`/`PUT`/`DELETE /renter/leases/{L2}/occupants/{C}` | 404 | `NOT_FOUND` / `OCCUPANT_NOT_FOUND` |
| NT-32 | Occupant identity-document exposure | Submitter R and a different co-tenant; C has document fields set | list/detail responses + `GET /renter/leases/{L1}/occupants/{C}/document` by other co-tenant; assert no `identity_document_number` or `identity_document_type` keys in list/detail JSON | list/detail: 200 with document keys absent; unauthorized document: 404 | `OCCUPANT_DOCUMENT_NOT_AVAILABLE` |

---

## 7. Conceptual data-model deltas (CONFIRMED target — PROPOSED, not implemented)

The current schema ([04-database-schema.md](04-database-schema.md)) can authenticate a
renter and link them directly to leases, but cannot express an **organization-specific
renter profile**, invitations, or membership status/effective dates. This section now
reflects the **confirmed target model** in
[doc 17 §4](17-renter-architecture-assessment-and-plan.md#4-target-architecture):
`tenants` (global identity) → `organization_renters` (org profile) → `lease_renters`
(org-scoped membership) → `leases`, plus `renter_invitations` and `renter_audit_logs`.
The brief's conceptual `users` global table is **Resolved** in favour of the existing
`tenants` table (doc 17 CONF-1/2). All items below are **Proposed** — no migration or
code is provided by this specification deliverable.

> **Participant / rental-history rule (confirmed):** one global `tenants` row per person;
> org-specific `organization_renters` profiles hold org-owned fields; `lease_renters`
> memberships hold per-lease role (`primary` / `co_tenant` / `guarantor` / `other`) and
> status. A tenant's **rental history is derived from all their memberships across all
> organizations** — it is never stored inside a single lease, and person data is not
> duplicated per lease. System-user participants use `lease_renters`; occupants use
> `lease_occupants` (§7.9) and non-user guarantors may use a separate `lease_guarantors`
> relationship (DQ-45 accepted). Portal access for occupants/guarantors is never automatic.

### 7.1 `organization_renters` (new — org-specific renter profile)

| Column | Type (concept) | Purpose |
|--------|----------------|---------|
| `id` | bigint PK | Surrogate key. |
| `organization_id` | bigint FK → organizations | **Mandatory**, org-scoped via `BelongsToOrganization`; never client-supplied. |
| `tenant_id` | bigint FK → tenants, **nullable** | `NULL` until association; set only after verification + explicit consent. |
| `name`, `email`, `phone` | string | Org-owned contact copy; email nullable; normalize for matching. |
| `emergency_contact` | string/JSON, nullable | Org-controlled field. |
| `status` | enum `invited` / `linked` / `inactive` / `declined` | Org-local lifecycle; cannot affect other orgs. |
| `timestamps`, optional `softDeletes` | | Preserve history. |

Constraints: unique `(organization_id, tenant_id)` when `tenant_id` is non-null; unique
`(organization_id, normalized_email)` when email is non-null — duplicate prevention,
decided per DQ-29 (accepted); indexes on `organization_id`, `tenant_id`, `email`. **No global directory** —
staff see only their own org's rows.

### 7.2 `lease_renters` (new — replaces/supersedes `lease_tenants`)

| Column | Type (concept) | Purpose |
|--------|----------------|---------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → organizations | Must equal `lease.organization_id` and the profile's org. |
| `lease_id` | bigint FK → leases | |
| `organization_renter_id` | bigint FK → organization_renters | The org profile — **not** the global `tenants` row directly. |
| `renter_role` | enum `primary` / `co_tenant` / `guarantor` / `other` | Replaces `is_primary`; one primary per lease. **System-user participants only** — every row resolves to a global `tenants` identity via its org profile. Legacy `secondary` / `co_renter` values are renamed to `co_tenant` at cutover. A guarantor may instead live in a separate `lease_guarantors` relationship (DQ-45 accepted). |
| `invitation_status` | enum `not_invited` / `pending` / `accepted` / `declined` / `expired` / `cancelled` | **Independent per renter** on a shared lease. |
| `tenancy_access_status` | enum `pending` / `active` / `window` / `read_only` / `ended` / `revoked` | Drives live vs read-only access. |
| `effective_from`, `effective_to` | date (nullable `to` = open) | `valid_during` range; derive current/past from dates. |
| `started_at`, `ended_at`, `revoked_at` | timestamp, nullable | Move-in/out + explicit auditable revocation. |
| `timestamps` | | |

Constraints: unique `(organization_id, lease_id, organization_renter_id)`; one primary
per `(lease_id, period)`; indexes on `(organization_id, lease_id)` and
`(organization_renter_id, tenancy_access_status)`; overlap-exclusion where supported
(DQ-14). `lease_tenants` is superseded; see the rename/backfill strategy in
[doc 17 §4.4](17-renter-architecture-assessment-and-plan.md#44-decision--rename-lease_tenants--lease_renters)
(decided per DQ-37/DQ-42, accepted).

### 7.3 `renter_invitations` (new — secure invitation)

| Column | Type (concept) | Purpose |
|--------|----------------|---------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → organizations | Org scope. |
| `organization_renter_id` | bigint FK → organization_renters | Target profile. |
| `email` | string | Invitee address (normalized); hint/delivery only, never authority. |
| `invitation_token_hash` | string, unique | **Hash only** of a high-entropy token; raw token appears once in email. |
| `invitation_type` | enum `new_renter` / `existing_renter` | Workflow A vs B. |
| `status` | enum `pending` / `accepted` / `declined` / `expired` / `cancelled` | Single-use state machine. |
| `expires_at`, `accepted_at` | timestamp (nullable `accepted_at`) | TTL + atomic acceptance. |
| `invited_by_user_id` | bigint FK → users | Server-verified staff actor. |
| `context` | JSON, nullable | Org name + property/lease label only; no sensitive PII. |
| `timestamps` | | |

Constraint: at most one `pending` invitation per `(organization_id,
organization_renter_id, email)`; rate-limit token validation (DQ-31).

### 7.4 `renter_audit_logs` (new — append-only)

`id`, `event_type` (`invitation.created/sent/accepted/declined/expired/cancelled`,
`profile.created/linked/unlinked`, `tenancy.granted/revoked`, `access.denied`),
`actor_type` (`tenant`/`user`/`system`), `actor_id`, `organization_id` (nullable for
global identity events), `tenant_id`, `organization_renter_id`, `lease_id`,
`renter_invitation_id`, `meta` JSON (**no tokens/passwords/secrets**), `ip`,
`user_agent`, `created_at`. Append-only (DB permissions/WORM), tamper-evident, restricted
reads (per-org vs platform auditors), anonymized subject key (DQ-21 **ACCEPTED / RESOLVED**
normative: DB-level INSERT-only grants; org staff read only their org; platform auditors read
all; retention by event class — security/auth 12 months, financial 7 years / DQ-40).
`document_access_logs` (§7.7) stays the specialized document log.

### 7.5 `tenants` — small additions (existing global table)

- `email_verified_at` already exists — enforce verification before association/data
  exposure (FR-RP-04); never associate on an unverified email.
- Proposed: `mfa_enabled` / `mfa_secret` (DQ-24 **ACCEPTED / RESOLVED**, Planned: TOTP MFA
  optional by default, step-up required for document download, payment and account
  changes); `preferences` JSON (notification
  settings); `status` (active/suspended — platform-controlled) — but **never** a global
  `organization_id`. Email is a matching hint only, never an automatic link key.

### 7.6 Access grant / retention concept (proposed)

`renter_access_grants` (conceptual): one row per (tenant, lease) post-move-out with
`grant_type` (`transactional_window` / `record_view`), `starts_at`, `ends_at`,
`capabilities` (e.g. `["view_ledger","pay","download_statement"]` vs `["view_record"]`),
`status`, `created_by`, `reason`. Derived from membership end + lease end + policy
(DQ-16 **ACCEPTED / RESOLVED**, Planned: 30-day transactional grace after move-out, then
read-only record view, configurable per org, applies to normal move-out and eviction).
Replaces magic numbers with an auditable grant.

### 7.7 Document access log (proposed)

`document_access_logs` (conceptual, append-only): `id`, `document_id`, `tenant_id`,
`lease_id`, `organization_id`, `action` (`VIEW`/`DOWNLOAD`), `timestamp`, `ip`,
`user_agent`, `outcome` (`allowed`/`denied`), `signature_reference`. Enforce append-only
via DB permissions/WORM; key subject by anonymized identifier; restrict reads (DQ-21).

### 7.8 Columns on existing tables (proposed)

- `payments`: add `paid_by_tenant_id` alongside `paid_by_user_id` (nullable polymorphic
  payer) per accepted DQ-05/D-03 (Planned; renter-initiated payments are currently
  forced to a staff `paid_by_user_id`); add `failure_reason`, `idempotency_key`.
  Gateway fees, if passed through, are a
  separate disclosed line — never netted against rent (DQ-35).
- `rent_charges` / ledger: ensure `late_fee_applied` is posted as its own append-only
  line (or a separate `ledger_entries` entity) with tenant-visible vs internal notes;
  unique `(lease_id, period_start)` (D-38/DQ-06).
- `leases`: consider `voided_at` / `terminated_at` / `move_in_date` / `move_out_date`
  distinct from `start_date`/`end_date` (lease status ≠ resident status; start/end ≠
  move-in/out).
- `organizations.settings`: add per-org portal toggles (allow partial payments, online
  payments, document visibility, grace-window days) — configuration, not renter billing.
- `documents`: ensure org/lease-namespaced private storage key, category, and a flag
  for "individual co-tenant only" (masking).

### 7.9 `lease_occupants` (new — occupants / family members, Proposed)

Renamed from the earlier conceptual `lease_co_renters`. Distinct from `lease_renters`
(§7.2): these rows are **information only**. The person is not a platform user by default,
has **no** global `tenants` row, and never becomes a tenant automatically.

| Column | Type (concept) | Purpose |
|--------|----------------|---------|
| `id` | bigint PK | |
| `organization_id` | bigint FK → organizations | **Mandatory**, org-scoped; must equal `lease.organization_id`. |
| `lease_id` | bigint FK → leases | The lease the occupant is recorded against. |
| `submitted_by_tenant_id` | bigint FK → tenants | The **submitting renter** — not the occupant's account (the occupant has none). |
| `name` | string | Required. |
| `phone`, `mobile` | string, nullable | Contact fields. |
| `email` | string, nullable | Optional contact field; matching hint only, never a link key. |
| `relationship` | string / enum, nullable | e.g. `spouse` / `child` / `parent` / `other`; describes the household relationship, **not** a tenancy role. |
| `identity_document_type` | enum `nid` / `passport` / `birth_certificate`, nullable | Optional; encrypted/sensitive attribute. |
| `identity_document_number` | string, nullable | Optional; encrypted/sensitive; **never** in general API responses (§3.10). |
| `date_of_birth` | date, nullable | Optional; sensitive. |
| `created_at`, `updated_at` | timestamps | |

Constraints/rules: index on `(organization_id, lease_id)`; no `user_id`, no invitation,
no token and no login by default; readable only by the lease's org staff and the submitting
renter, never by other co-tenants (§3.10, NT-31/32); append-only audit events
`occupant.created/updated/deleted` via `renter_audit_logs` (§7.4) with **no** document
values in `meta`. An occupant is not financially or legally responsible and must not be
auto-created as a tenant. Portal access — for an occupant or a guarantor — requires an
explicit, separate invitation → verification → global `tenants` account → org profile →
`lease_renters` membership, never automatic.

> All of §7 is **Proposed**. No migration exists; nothing here is implemented by this
> specification deliverable. See [doc 17](17-renter-architecture-assessment-and-plan.md)
> for the Mermaid ER diagram, workflows and phased plan.

---

## 8. Traceability: feature ID → endpoint → research finding / requirement

| Feature ID | Endpoint(s) | Research finding / requirement |
|------------|-------------|--------------------------------|
| FR-RP-01 | `POST /renter/auth/register`, `/invite/accept` | renter_portal_features Q4 (invite → exact-email linking); report §"One global renter identity" |
| FR-RP-02/03 | `/auth/login`, `/auth/logout`, `/auth/forgot-password`, `/auth/reset-password` | renter_portal_security Q1 (separate guard/broker, OWASP auth) |
| FR-RP-04 | `/auth/me`, login | renter_portal_security Q1 (verified email); FR-AUTH-08 |
| FR-RP-05 | step-up on download/payment | renter_portal_security Q1 (OWASP MFA) — DQ-24 |
| FR-RP-06/07 | `GET /renter/leases` | report §"no vendor offers cross-org view" (differentiator); multi_org_data_model Q4 `/me` pattern; FR-LEASE-09 |
| FR-RP-08 | lease item qualifiers | multi_org_data_model Q5 (unit numbers unique per building) |
| FR-RP-09 | co_tenants in lease detail | cross_org_renter_identity Q3 (shared ledger, masking) — DQ-17 |
| FR-RP-10 | `GET /renter/leases/{id}` | multi_org_data_model Q1/Q2 (temporal lease, display states) |
| FR-RP-11/12 | `/leases/{id}/documents`, `/documents/{id}/download` | renter_portal_security Q4 (private storage, signed URLs, logs) |
| FR-RP-13/16 | `/leases/{id}/statements/{id}`, receipts | billing_balance_visibility Q2/Q6; FR-RENT-12 (D-15) |
| FR-RP-14 | `GET /leases/{id}/balance` | report §"split the balance in two"; billing_balance_visibility Q1 (Balance Due vs Full Balance) — DQ-15 |
| FR-RP-15 | `GET /leases/{id}/ledger` | billing_balance_visibility Q5 (immutable ledger + derived balance) |
| FR-RP-17/18 | ledger lines, late fees | billing_balance_visibility Q1/Q2; FR-RENT-05/13 — DQ-08 |
| FR-RP-19 | `balance.deposit_held` | billing_balance_visibility Q4 (deposit disposition) |
| FR-RP-20 | `balance.credit_balance` | billing_balance_visibility Q4 (overpayment→credit) — DQ-11 |
| FR-RP-21 | ledger partial lines | billing_balance_visibility Q3 (fees→oldest); FR-PAY-07 — DQ-15 |
| FR-RP-22 | payment plans | billing_balance_visibility Q3; Zillow installment plans — DQ-19 |
| FR-RP-23/24 | `/payments/intent`, `POST /payments`, receipts | billing_balance_visibility Q6/Q7 (Stripe, receipts); FR-PAY-04/06 — DQ-05 |
| FR-RP-25 | `/maintenance-requests`, comments | renter_portal_features Q1; FR-MAINT — DQ-13 |
| FR-RP-26 | `/notifications` | renter_portal_features Q1 (announcements/messages) |
| FR-RP-27 | `/profile`, `/preferences` | renter_portal_features Q1 (contact/preferences); multi_org_data_model Q6 (no duplicate persons) |
| FR-RP-28 | access grant/retention (§7.3) | report §"Post-move-out access" (DoorLoop/Buildium 30 days) — DQ-16 |
| FR-RP-29 | dispute via message | billing_balance_visibility Q5 / report (no vendor dispute workflow) — DQ-19 |
| Authorization §7 / NT-01…18 | all endpoints | renter_portal_security Q2/Q6/Q7 (ReBAC, revocation, negative tests) |
| DQ-14/18 | `GET /renter/leases` + session design | report §identity model C; cross_org_renter_identity Q6 (both Resolved by confirmed brief) |
| FR-RP-30 | `/organizations/{org}/renters` (GET/POST/PUT/GET one) | doc 17 §4.1 (org-specific profile, org-scoped, no global directory) — DQ-29/30 |
| FR-RP-31 | `POST /renter-invitations`, `/{id}/cancel`, staff profile create | doc 17 §5.4 (hashed token, expiry, single-use, no enumeration) — DQ-31/41 |
| FR-RP-32 | `/renter/auth/register`, `/renter/auth/verify-email`, invite accept (new) | doc 17 §5.1 Workflow A — DQ-33 |
| FR-RP-33 | `/renter/invitations/{id}/accept`, `/decline` | doc 17 §5.2 Workflow B — DQ-30 |
| FR-RP-34 | `GET /renter/invitations` | account management: pending invitations |
| FR-RP-35 | `lease_renters` membership fields in lease/detail responses | doc 17 §4.2 (independent per-renter status) — DQ-39 |
| FR-RP-36 | `renter_audit_logs` events (§7.4) | doc 17 §4.4 (append-only account-linking/tenancy audit) — DQ-40 |
| FR-RP-37 | transactional accept/profile-link (§3.9) | doc 17 §5.4 (verification + consent, no client IDs) |
| FR-RP-38 | `/renter/leases/{id}/occupants` (GET/POST/PUT/DELETE) | doc 15 §5.7 / US-RP-9 (information-only occupants, no account) |
| FR-RP-39 | dedicated `.../occupants/{occupant}/document` endpoint; §7.9 PII rules | doc 15 §5.7 / US-RP-9 (encrypted PII, restricted readers, append-only audit) |
| NT-19…30 | invitation endpoints, staff profile endpoints | doc 17 §9.2 (token abuse, enumeration, cross-org profile, transaction rollback) |
| NT-31/32 | occupant endpoints (§2.9) | cross-lease/cross-org access denial + identity-document non-exposure; no auto-created tenant (doc 15 §5.7) |
