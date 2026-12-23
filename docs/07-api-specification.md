# 07 — API Specification (v1)

## 1. General

| Item | Value |
|------|-------|
| Base URL | `/api/v1` (registered in `bootstrap/app.php` with `api` middleware) |
| Format | JSON only (`shouldRenderJsonWhen` matches `api/*` or `expectsJson()`) |
| Auth | `auth:sanctum` on all protected routes; `Authorization: Bearer <token>` |
| CSRF | Not used: bearer tokens are stateless. Stateful domains remain only for first-party Blade sessions |
| Uploads | `multipart/form-data` with field `file`; files are stored on the private disk and returned as short-lived signed URLs, never as public paths (F-13/F-27/F-28/F-32/F-33) |
| Document visibility (F-33) | `shared` types may be listed/downloaded by renters; `staff_only` types stay on the staff surface and return `404` on renter download/serve |
| Avatars/logos (F-34) | one image slot per user, tenant, organization and platform admin; private disk + signed URLs; self-service on renter/platform surfaces |
| Versioning | v2 slot reserved in bootstrap (commented) |
| Router file | `routes/v1/api_v1.php` |

### 1.1 Response envelopes (`App\Support\ApiResponse`)

**Success**
```json
{
  "status": "success",
  "message": "Success",
  "data": { }
}
```
`success(mixed $data = [], string $message = 'Success', int $statusCode = 200)`.

**Error**
```json
{
  "status": "error",
  "error_code": "VALIDATION_ERROR",
  "message": "The given data was invalid.",
  "errors": { "email": ["The email field is required."] }
}
```
`error(string $message, string $errorCode, int $statusCode = 400, array $errors = [])`.

> Since F-03, `errors` defaults to `[]` (D-35). Consumers may still tolerate
> `null` from older deployments, but the current contract is an object/array.

### 1.2 Error codes (`App\Enums\ApiErrorCode`)

| Code | Typical HTTP |
|------|--------------|
| `VALIDATION_ERROR` | 422 |
| `UNAUTHENTICATED` | 401 |
| `UNAUTHORIZED` | 403 |
| `NOT_FOUND` | 404 |
| `ROUTE_NOT_FOUND` | 404 |
| `METHOD_NOT_ALLOWED` | 405 |
| `BAD_METHOD_CALL` | 500 |
| `TOO_MANY_REQUESTS` | 429 |
| `PLAN_EXPIRED` | 402 |
| `INSUFFICIENT_CREDIT` | 402 |
| `INVALID_CREDENTIALS` | 401 |
| `SERVER_ERROR` | 500 |
| `RESET_LINK_FAILED` | 422 |
| `INVALID_RESET_TOKEN` | 422 |
| `EMAIL_ALREADY_VERIFIED` | — |
| `INVALID_VERIFICATION_LINK` | — |

Production 5xx messages are generic with a reference UUID; local/staging include
the exception message and reference. Validation/`ModelNotFound`/auth exceptions
have bespoke renderers; everything else goes through a catch-all renderer.

### 1.3 Implementation status legend

- ✅ **Implemented** — controller has behaviour.
- 🟡 **Partial** — route + some logic, gaps remain.
- ⬜ **Stub** — controller class is empty; route will 500/empty until built.

---

## 2. Authentication endpoints (public unless noted)

### 2.1 `POST /auth/register` ✅
Body: `organization_name`, `owner_name`, `email`, `billing_email`, `password`,
`password_confirmation`, `phone` (see doc 6 for rules).
`201` → success envelope with `user.id`, `user.email`, `token`, `token_type`.

### 2.2 `POST /auth/login` ✅
Body: `{ "email": "...", "password": "..." }`.
`200` → `{ user: {id, email}, token, token_type: "Bearer" }`; `401 INVALID_CREDENTIALS` on failure
or when the user's `status` is not `active`.

### 2.3 `POST /auth/forgot-password` ✅
Body: `{ "email": "..." }`. `200` → "Password reset link sent to your email."
Failure → `422 RESET_LINK_FAILED`.

### 2.4 `POST /auth/reset-password` ✅
Body: `{ email, password, password_confirmation, token }`.
`200` → "Password reset successfully."; failure → `422 INVALID_RESET_TOKEN`.

### 2.5 `POST /auth/logout` ✅ (auth required)
Invalidates the current token.

Renter and platform logout follow the same token-only rule:
`POST /api/v1/renter/auth/logout` and `POST /api/v1/platform/auth/logout`
delete only the bearer token used for that request and return the success
envelope with `data: []` and message `Logged out.`; other tokens for the same
identity remain valid.

### 2.6 `GET /auth/me` ✅ (auth required)
Returns the authenticated staff identity plus the data the SPA needs to boot:
`{id, name, email, phone, email_verified_at, status, active_organization_id,
organizations: [{id, name, slug}], roles: [{id, name}], permissions: [string]}`.
`status` is always one of `active` / `inactive` / `suspended`.

`active_organization_id` comes from the current Sanctum token and falls back to
the first active membership. `organizations`, `roles` and `permissions` are
restricted to active memberships and the active organization; a role from
another organization is never returned. Missing, expired, renter or platform
tokens receive `401 UNAUTHENTICATED`.

---

## 3. Properties — ✅ implemented in F-05

| Method | Path | Intended behaviour | Permission |
|--------|------|--------------------|------------|
| GET | `/properties` | List org's properties (paginated) | `properties.view` |
| POST | `/properties` | Create property | `properties.create` |
| GET | `/properties/{property}` | Show property + units, occupancy | `properties.view` |
| PUT/PATCH | `/properties/{property}` | Update | `properties.update` |
| DELETE | `/properties/{property}` | Soft-delete | `properties.delete` |

Fields: `name`, `type`, `address_line_1`, `address_line_2`, `city`, `state`,
`postal_code`, `country`, `lat`, `lng`, optional `owner_id`. `organization_id` is
auto-filled/verified by the global scope.

---

## 4. Units — ✅ implemented in F-05 (shallow nested)

| Method | Path | Intended behaviour |
|--------|------|--------------------|
| GET | `/properties/{property}/units` | List units of a property |
| POST | `/properties/{property}/units` | Create unit |
| GET | `/units/{unit}` | Show unit |
| PUT/PATCH | `/units/{unit}` | Update |
| DELETE | `/units/{unit}` | Delete |

Fields: `unit_number` (unique per property), `bedrooms`, `bathrooms`,
`square_feet`, `base_rent`, `status`.

---

## 5. Leases — ✅ implemented in F-05

| Method | Path | Intended behaviour | Permission |
|--------|------|--------------------|------------|
| GET | `/leases` | List (filter by `status`, `unit_id`) | `leases.view` / `view_own` |
| POST | `/leases` | Create + attach renters | `leases.create` |
| GET | `/leases/{lease}` | Show with tenants, charges, revisions | `leases.view` |
| PUT/PATCH | `/leases/{lease}` | Update | `leases.update` |
| DELETE | `/leases/{lease}` | Delete (soft) | `leases.update`/policy |
| POST | `/leases/{lease}/terminate` | Set status `terminated` | `leases.terminate` |
| GET | `/leases/{lease}/rent-revisions` | Paginated rent history (newest first) | `leases.view` |

Lease payload fields: `unit_id`, `start_date`, `end_date`, `monthly_rent`,
`security_deposit`, `rent_due_day`, `late_fee_grace_days`, `late_fee_type`,
`late_fee_amount`, `status`, `signed_at`, `document_path`, `rent_increment_mode`,
`rent_increment_percent`, `rent_increment_flat_amount`,
`rent_increment_frequency_months`, `next_increment_due_date`, and a `tenants[]`
array of tenant IDs (with a `is_primary` flag).

`GET /leases/{lease}/rent-revisions` returns the standard paginated envelope
(20 per page, `?page=`) with newest-first revision rows:
`{id, lease_id, old_rent, new_rent, monthly_rent, effective_from,
effective_to, increment_mode, reason, created_by_user_id, created_at}`.
`old_rent` is the previous chronological revision's rent (null on the first);
`effective_from`/`effective_to` are dates or null for an open-ended revision;
`increment_mode` mirrors the lease (`auto` / `manual_approval` / `none`).
Foreign leases return `404 NOT_FOUND`.

---

## 6. Payments — implemented (F-13/F-14/F-27/F-31)

Renter/platform re-login (F-37): `POST /renter/auth/login` and
`POST /platform/auth/login` are public throttled endpoints; see
`docs/api/F-37-renter-and-platform-auth.md`.

Staff dashboard summary: `GET /dashboard/summary` (F-36) returns org-scoped
KPIs and permission-gated sections; see `docs/api/F-36-staff-dashboard-summary.md`.

| Method | Path | Behaviour |
|--------|------|-----------|
| POST | `/payments/intent` | Create Stripe PaymentIntent; return client secret. |
| POST | `/payments` | Record manual payment; allocation via `AllocatePaymentAction` (F-13). |
| GET | `/payments` | List payments (filter by `lease_id`, `status`, `method`). |
| GET | `/rent-charges` | Staff rent-charge ledger list with search, status, resident, property, due-date and amount filters (F-12). |
| POST | `/rent-charges` | Create a manual rent charge (F-12). |
| POST | `/rent-charges/{rentCharge}/resend-invoice` | Queue invoice resend (F-12). |
| POST | `/payments/{payment}/refunds` | Create a refund (F-13/F-31). |
| GET/POST | `/payments/{payment}/proof` | Payment proof link/upload (F-27). |
| GET | `/payment-methods` | Config-driven method/gateway catalogue (F-27/F-31). |
| POST | `/webhooks/stripe` | Signature-verified, idempotent webhook (F-14). |
| POST | `/webhooks/sslcommerz/ipn` | IPN settlement, validated via Order Validation API (F-31). |
| GET/POST | `/webhooks/sslcommerz/{success,fail,cancel}` | Advisory redirects, never authoritative (F-31). |

See doc 9 and `docs/api/F-31-sslcommerz.md` for the full contract.

### 6.1 `GET /rent-charges` — staff ledger list (F-12)

Requires `rent_charges.view` and an active organization membership. Returns the
usual paginated envelope (20 rows; `due_date` descending, then `id` descending).
Rows add `lease`, `unit`, `property`, `tenant`, and latest `payment` projections.

| Query | Values | Notes |
|-------|--------|-------|
| `q` | string | Matches resident name/email/phone, unit number, property name, or invoice ID (`1`, `CHG-0001`, `#CHG-0001`) |
| `status` | `all`, `paid`, `pending`, `overdue` | `pending` = pending/partial not yet past due; `overdue` = unpaid and past due |
| `resident` | string | Resident name/email/phone search |
| `property_id` | integer | Property in the active organization |
| `due_from`, `due_to` | date | Inclusive due-date range; `due_to >= due_from` |
| `amount_min`, `amount_max` | number | Inclusive `amount_due` range; `amount_max >= amount_min` |
| `preset` | `all_time`, `this_month`, `last_month`, `this_year` | Optional convenience range; explicit due dates win. Quick presets may instead send `due_from`/`due_to` directly |

---

## 7. Rent increment proposals — implemented (F-15)

### 7.1 `GET /rent-increment-proposals`
- `authorize('viewAny', RentIncrementProposal::class)` → `rent_increment_proposals.view`.
- Query param `status` (default `pending`).
- Returns paginated (20) proposals with `lease.unit.property`, newest first.
- Response uses the paginated `ApiResponse` envelope (`data` + `meta`/`links`, F-23).

### 7.2 `POST /rent-increment-proposals/{proposal}/approve` ✅
- `authorize('update', $proposal)` → `rent_increment_proposals.review`.
- Body (all optional):
  - `override_type`: `fixed` | `percentage` (omit to accept system proposal),
  - `override_value`: numeric ≥ 0, required if `override_type` set,
  - `note`: string ≤ 1000.
- Behaviour: apply revision, set `approved_rent`, advance next due date, notify renters.
- Response: `{ "status": "approved", "approved_rent": 18150.00 }`.
- Re-reviewing a non-pending proposal → `422` (field `status`).

### 7.3 `POST /rent-increment-proposals/{proposal}/reject` ✅
- Body: `{ "note"?: string ≤ 1000 }`.
- Response: `{ "status": "rejected" }`.

### 7.4 `POST /rent-increment-proposals` ✅ manual proposal
- `authorize('create', RentIncrementProposal::class)` → `rent_increment_proposals.review`.
- Body: `{ "lease_id": <int>, "proposed_rent": <number > 0>, "note"?: string ≤ 1000 }`.
  `organization_id` is prohibited (`422 VALIDATION_ERROR`).
- The lease must belong to the active organization, else `404 NOT_FOUND`. A
  lease that already has a `pending` proposal returns `422 VALIDATION_ERROR` on
  `lease_id`.
- Creates a pending proposal with `basis: "Manual proposal"`,
  `current_rent` from the lease's effective rent, `effective_from` from
  `next_increment_due_date` (or today), and returns `201` with
  `RentIncrementProposalResource`:
  `{id, organization_id, lease_id, current_rent, proposed_rent, approved_rent,
  effective_from, basis, note, status, reviewed_by_user_id, reviewed_at,
  review_note, created_at, updated_at}`.

---

## 8. Roles — implemented (F-06)

| Method | Path | Behaviour |
|--------|------|-----------|
| GET | `/roles` | Org's roles with `permissions:id,name` (`roles.view`). |
| GET | `/roles/available-permissions` | Alphabetical list of permission names. |
| POST | `/roles` | `{name, permissions[]}` → `201`, role with permissions. |
| PUT | `/roles/{role}` | `{permissions[]}` → updated role. |
| DELETE | `/roles/{role}` | `{status: "deleted"}`; blocked for system/assigned roles. |

### 8.1 Organizations — create/update workspace

| Method | Path | Permission |
|--------|------|------------|
| POST | `/organizations` | any authenticated staff user (creates + joins new org as `org_admin`) |
| PUT | `/organizations/{organization}` | active membership + `users.update` (org-admin proxy) |

Create body: `name` (required), optional `billing_email`, `display_currency`
(3 uppercase letters, maps to `settings.currency`), optional `settings` object.
Creates the organization with a 15-day trial, provisions default roles, makes
the caller an active member with `org_admin`, audits `organization.created`,
and switches the current token's `active_organization_id` to the new workspace.
Returns `201` with `OrganizationResource`:
`{id, name, slug, billing_email, display_currency, settings,
subscription_status, trial_ends_at, created_at}`.

Update body accepts any of `name`, `billing_email`, `display_currency`,
`settings`. `settings` merges into the existing JSON; `display_currency: null`
clears the override and falls back to `BDT`. Foreign organizations return `404`.
`organization_id` in either body is rejected (`422`).

### 8.2 Personal access tokens — staff self-service

| Method | Path |
|--------|------|
| GET | `/personal-access-tokens` |
| POST | `/personal-access-tokens` |
| DELETE | `/personal-access-tokens/{personalAccessToken}` |

List is paginated (20 per page) and returns metadata only:
`{id, name, abilities, active_organization_id, last_used_at, expires_at,
created_at}` — never the raw token. Create accepts
`{ "name": "...", "abilities"?: ["..."] }` (default `["*"]`), inherits the
current active organization, and returns the same metadata plus `token`
exactly once (`201`). `organization_id` is rejected (`422`). Delete is scoped to
the caller's own tokens; another user's token returns `404`.

---

## 9. User role assignment and preferences — implemented (F-06)

`POST /users/{targetUser}/role` — body `{ "role_id": 3 }`.
- `authorize('update', $targetUser)` → same org + `users.update`.
- Role must belong to target user's org, else `422 role_id`.
- Response: user with `roles:id,name`.

User resources now include `status` (`active` / `inactive` / `suspended`,
default `active`). Change it via `PATCH /users/{targetUser}/status` with
`{ "status": "..." }` or via `PUT /users/{targetUser}`; moving away from
`active` revokes that user's existing tokens and non-active users cannot log
in (`401 INVALID_CREDENTIALS`).

Notification preferences:
- `GET /users/{targetUser}/notification-preferences` (`users.view`)
- `PUT /users/{targetUser}/notification-preferences` (`users.update`)
- `GET`/`PUT /api/v1/renter/preferences` (renter guard)

Responses return the complete merged tree
`{channels: {email, sms, push}, categories: {rent_due, maintenance_updates,
announcements}}`; `PUT` accepts a partial tree and merges it with defaults.
Staff target user must be an active member of the current organization, else
`404`.

---

## 10. Maintenance requests — implemented (F-20)

| Method | Path | Intended behaviour |
|--------|------|--------------------|
| GET | `/maintenance-requests` | List (filter status/priority; assigned-only for maintenance staff) |
| POST | `/maintenance-requests` | Create (title, description, category, priority, unit_id) |
| GET | `/maintenance-requests/{id}` | Show with comments/attachments |
| PUT/PATCH | `/maintenance-requests/{id}` | Update / change status / assign |
| DELETE | `/maintenance-requests/{id}` | Delete |
| GET | `/maintenance-requests/{maintenanceRequest}/comments` | Paginated comment history |
| POST | `/maintenance-requests/{maintenance_request}/comment` | Add comment |

Renter mirrors: `GET/POST /api/v1/renter/maintenance-requests` and
`GET /api/v1/renter/maintenance-requests/{maintenanceRequest}/comments` plus
`POST /api/v1/renter/maintenance-requests/{maintenance_request}/comment`.
Comment history uses the standard paginated envelope (`?page=`, 20 per page,
oldest first) with rows `{id, body, author_id, author_name, created_at}`.
Renter requests/comments are scoped to units on visible leases and return
`404 NOT_FOUND` otherwise. Comment creation and assignment are implemented
(F-20); attachment upload remains the only deferred item. See doc 10.

---

## 11. Dashboard — commented out

`GET /dashboard/summary` exists only as a comment in the router. Planned payload:
occupancy %, rent collected vs outstanding, open maintenance count, expiring leases.

---

## 12. Suggested API conventions for the implementation phase

1. All responses now use the `ApiResponse` envelope (F-23); keep new endpoints
   consistent with it.
2. Use FormRequests for every endpoint (currently only auth has them).
3. Apply `authorizeResource()` in controllers or call `$this->authorize()` explicitly.
4. Validate org consistency: nested resources must belong to the user's org.
5. Return `404` rather than `403` for cross-org IDs to avoid resource enumeration.
6. Document query filters, sort fields and pagination metadata once implemented.
7. Add OpenAPI/Swagger generation later from these specs.
