# 20 — API Documentation Contract (frontend-facing)

> **Status: normative.** This is the single contract frontend agents must read
> before generating UI. Backend agents must keep it in sync with every feature in
> [doc 18](18-feature-release-plan.md).
>
> The frontend workflow reads **only** this document, `docs/api/*` and the
> [doc 19 §4.4 handoff payload](19-agentic-delivery-workflow.md#44-frontend-handoff-payload).
> It must never need to read a controller, model or migration.

---

## 1. Canonical sources

| Source | Authority |
|--------|-----------|
| [doc 07](07-api-specification.md) | Staff API historical spec; endpoint examples |
| [doc 16](16-renter-portal-api-and-data-contract.md) | Renter/staff API contract, error codes, negative-test matrix |
| **`docs/api/_conventions.md`** | Stable conventions mirrored from this document (short version for agents) |
| **`docs/api/F-xx-*.md`** | Implemented endpoint docs, one file per feature, updated in step 7 of [doc 19 §3](19-agentic-delivery-workflow.md#3-the-per-feature-loop) |
| `bootstrap/app.php` + `routes/*.php` | Runtime truth for prefixes/middleware; if docs disagree, fix docs after confirming with router output |

Rule: **route list is runtime truth; docs are contract truth.** When they differ,
the feature is not done. Run `php artisan route:clear` before comparing — a stale
route cache has produced false 404s in this project.

---

## 2. The four surfaces

| Surface | Base path | Guard | Token | Consumers |
|---------|-----------|-------|-------|-----------|
| Staff / organization | `/api/v1` | `auth:sanctum` | `Authorization: Bearer <user token>` | Staff web app |
| Renter portal | `/api/v1/renter` | `auth:tenant` | `Authorization: Bearer <tenant token>` | Renter web/mobile |
| Platform | `/api/v1/platform` | `auth:platform` | `Authorization: Bearer <platform token>` | Platform admin console |
| Webhooks | `/api/v1/webhooks` | none | Signature header (`X-Stripe-Signature`) | Stripe / external systems |

**Non-negotiable:** a token from one surface must be rejected by the other three.
Every feature's test matrix includes this check ([doc 18 §5.2](18-feature-release-plan.md#5-cross-feature-invariants-must-hold-after-every-release)).

---

## 3. Envelope and errors

Defined by `App\Support\ApiResponse` and `App\Enums\ApiErrorCode` (docs 07 §1.1–1.2).

**Success**

```json
{
  "status": "success",
  "message": "Success",
  "data": { }
}
```

**Error**

```json
{
  "status": "error",
  "error_code": "VALIDATION_ERROR",
  "message": "The given data was invalid.",
  "errors": { "email": ["The email field is required."] }
}
```

Since F-03, `ApiResponse::error()` defaults `errors` to `[]` (D-35). Frontend
agents should render `{}`/`[]` as "no field errors" and still tolerate `null`
from older deployments. Standardised in F-03.

Error codes currently available:

```
VALIDATION_ERROR (422)          UNAUTHENTICATED (401)
UNAUTHORIZED (403)              NOT_FOUND (404)
ROUTE_NOT_FOUND (404)           METHOD_NOT_ALLOWED (405)
BAD_METHOD_CALL (500)           TOO_MANY_REQUESTS (429)
PLAN_EXPIRED (402)              INSUFFICIENT_CREDIT (402)
INVALID_CREDENTIALS (401)       SERVER_ERROR (500)
RESET_LINK_FAILED (422)         INVALID_RESET_TOKEN (422)
EMAIL_ALREADY_VERIFIED          INVALID_VERIFICATION_LINK
```

Renter-specific additions planned in F-10/F-11 (must be added to the enum before use):
`INVITATION_INVALID`, `LEASE_INACTIVE`, `ACCESS_WINDOW_EXPIRED`, `EMAIL_NOT_VERIFIED`,
`CONSENT_REQUIRED`, `ALREADY_LINKED`, `INVITATION_CONFLICT`.

Production 5xx messages are generic with a reference UUID; local/staging include
the exception message and reference. Frontend should display the message and log the reference.

---

## 4. Canonical endpoint documentation template

Use this exact structure in every `docs/api/F-xx-*.md` file. Consistency matters
more than prose — agents parse headings.

```markdown
## `GET /api/v1/renter/leases/{lease}`

- **Feature:** F-17
- **Status:** implemented | planned
- **Guard:** `auth:tenant`
- **Ability/permission:** lease membership via `LeaseVisibility` (doc 17 §6.2)
- **Path parameters:** `lease` — integer, must resolve through the authenticated tenant's profile
- **Query parameters:** none

### Request example
```http
GET /api/v1/renter/leases/42 HTTP/1.1
Authorization: Bearer <tenant token>
Accept: application/json
```

### Success 200
```json
{
  "status": "success",
  "message": "Success",
  "data": {
    "id": 42,
    "property": { "name": "Oak House" },
    "unit": { "label": "A-2" },
    "start_date": "2026-01-01",
    "end_date": "2026-12-31",
    "status": "active",
    "my_role": "primary"
  }
}
```

### Errors
| HTTP | error_code | When | Frontend action |
|------|------------|------|-----------------|
| 401 | `UNAUTHENTICATED` | Missing/expired token | Go to renter login |
| 404 | `NOT_FOUND` | Not a member, closed lease, or foreign id | Hide entry; do not show "access denied" |
| 409 | `LEASE_INACTIVE` | Terminal lease, read-only action | Disable action buttons |

### Notes
- Money is a string with 2 decimals, e.g. `"1650.00"`; currency in `data.currency`.
- Dates are ISO-8601 `YYYY-MM-DD`; timestamps are ISO-8601 with offset.
- Unknown tenant/org ids are selectors only — they narrow an already-scoped query.

### Frontend states
- **Loading:** skeleton for `{property, unit, dates}`
- **Empty:** not applicable (404 means hidden, not empty)
- **Error:** show generic message; log reference id from 5xx
```

---

## 5. Naming and data conventions

| Item | Rule |
|------|------|
| Routes | plural nouns, kebab-case (`/maintenance-requests`, `/rent-increment-proposals`); nested resources shallow where appropriate |
| JSON keys | snake_case, matching DB column names |
| IDs | integers; never client-supplied as authority |
| Money | decimal string with 2 fraction digits; currency default `BDT`, per-org override allowed (ISO 4217, AD-12); never float; never mix currencies in one balance |
| Dates | `YYYY-MM-DD` in API; UI formats via locale config (AD-12) |
| Timestamps | ISO-8601 with timezone offset (store UTC, render in org timezone where specified) |
| Locale | Default `en`; `data.currency` and `data.locale` accompany money/date-bearing responses |
| VAT/tax | Optional config-driven line on charges/invoices (`vat_rate`, `vat_amount`), default disabled; not tax filing |
| Invoice send state | `delivery_status` = `not_sent` / `sent` / `failed`, separate from charge money status (AD-14) |
| Payment methods | `card`, `ach`, `cash`, `check`, `bank_transfer`, `bkash`, `nagad`, `other` (F-27) |
| Exports | CSV and Excel use the same filters and permissions as the JSON report; documented content types |
| Money (AD-12 / F-30) | decimal strings with 2 digits; default currency `BDT`; per-org override `organizations.settings.currency`; rent charges include `currency`, `vat_rate`, `vat_amount`, `total_due`; VAT zero unless enabled; balances never mix currencies |
| Dates (AD-12 / F-30) | API `YYYY-MM-DD` / ISO-8601 timestamps; UI uses `localization.date_format` (`d M Y`); `localization.sms.enabled` stays a disabled seam |
| Enums | exact lowercase strings as in the enum cases — document every allowed value in the endpoint file |
| Pagination | F-23: `?page=` (1-based); `per_page` fixed at 20 in v1. `data` is the item array; `meta` has `current_page`, `last_page`, `per_page`, `total`; `links` has `first`, `last`, `prev`, `next` |
| Filtering | query params only; unknown org/lease ids return an empty page, never data from another scope |
| Gateway selection (F-31) | method catalogue returns `{value, label, gateway}`; frontend posts `method` to select `stripe` or `sslcommerz`; gateway redirects are advisory and IPN + validation are authoritative |
| File uploads (F-32) | multipart `file`, private disk, generated filename, config-driven MIME/size limits; metadata endpoints return a temporary signed URL (never a storage path) and the serve route rechecks authorization |
| Lease documents (F-33) | config-driven type catalogue with `shared`/`staff_only` visibility; many typed files per lease; renter surface only lists shared types; checklist is advisory and never changes lease status |
| Avatars/logos (F-34) | one private image slot per entity; metadata derived from storage (`path_set`, `mime`, `size`, `uploaded_at`) and exposed through signed URLs; no storage path or public URL |
| Staff dashboard (F-36) | one `GET /dashboard/summary` returns org-scoped KPIs and permission-gated sections; null means not permitted, empty array means permitted but empty; never aggregate paginated lists in the client |
| Surface login (F-37) | `POST /renter/auth/login` and `POST /platform/auth/login`; uniform `INVALID_CREDENTIALS`, 6/min throttling, per-surface token storage; no token may cross guards |
| Idempotency | mutating endpoints that may be retried accept `Idempotency-Key`; document supported endpoints explicitly |
| Write responses | `201` for creates, `200` for updates/deletes, full resource in `data` |
| Token in URL | **never** — invitation tokens go in the request body, never query strings or logs |

---

## 6. Frontend consumption rules

1. Parse `status` first; on `error`, branch on `error_code`, not on message text.
2. Treat every `404` on a scoped resource as "not available to this user" — do not
   reveal existence in UI.
3. Never send `organization_id`, `tenant_id`, `organization_renter_id` or `invited_by`
   as authority; send them only as path/query selectors where documented.
4. Cache keys include the active org id and lease id for staff; include tenant id,
   org id, lease id and `permission_version` for renter (doc 17 §6.3).
5. Refetch after membership revocation, invitation acceptance, org switch and role
   change — these invalidate cached contracts.
6. Use the exact enum strings from the endpoint doc; do not derive them from labels.
7. For invitations, show the uniform "if an account exists, instructions were sent"
   message; never implement a UI that displays whether an email is registered.
8. Do not call webhooks endpoints from the browser.

---

## 7. Machine-readable contract (AD-11 resolved)

**Decision:** use **`dedoc/scramble`** (MIT, free core, dev dependency) as the
single generator of the machine-readable contract. Laravel Boost stays installed
as the agent-context layer; Scramble plugs its `scramble-development` skill into
Boost (`php artisan boost:update --discover`).

Verified 2026-11-25: Scramble v0.13.55, MIT, PHP `^8.1`,
`illuminate/contracts` `^10|^11|^12|^13` (this project is Laravel 13). Scribe
v5.11.0 is also free (MIT) and Laravel-13-compatible, but Scramble provides
OpenAPI 3.1 inference without annotations plus `scramble:export` /
`scramble:analyze` and native multi-API registration — a better fit for an
agent-driven workflow with four API surfaces.

| Tool | Role here |
|------|-----------|
| `dedoc/scramble` | Generates four OpenAPI 3.1 specs from routes, requests, resources and middleware |
| Laravel Boost (already installed) | Versioned docs/semantic search + agent skills, including Scramble's |
| `docs/api/*.md` | Human/agent-readable narrative with exact JSON examples (template §4) |

Generated specs are committed at:

```
docs/api/openapi/staff.json
docs/api/openapi/renter.json
docs/api/openapi/platform.json
docs/api/openapi/webhooks.json
```

Regenerate with `composer docs:api`. The generated spec is the canonical
machine-readable contract; Markdown endpoint docs remain the narrative and must
agree with it. Per-feature verification:

```powershell
php artisan scramble:export --api=renter --routes=renter.leases.show --stdout --fail-on-unknown
php artisan scramble:analyze --fail-on-unknown
```

Use `--fail-on-empty` only once a surface has real routes. A new Composer
dependency is added exclusively by [F-00](../features/F-00-plan.md) after plan
approval; later features must not add packages without a new decision.

---

## 8. Per-feature API documentation checklist

The Docs/API agent completes all of these before step 8 of the feature loop:

- [ ] `docs/api/F-xx-*.md` created/updated using the §4 template for **every** changed endpoint
- [ ] Guard, ability and required header stated for each endpoint
- [ ] At least one real request example and one success JSON example (no pseudo-code)
- [ ] Every error code the endpoint can return is listed with HTTP status and frontend action
- [ ] All enum values documented with exact casing
- [ ] Money/date/pagination conventions applied consistently
- [ ] `docs/07`, `docs/16` and this document updated where the surface or contract changed
- [ ] `App\Enums\ApiErrorCode` extended before a new code appears in docs or code
- [ ] `php artisan route:list --except-vendor` output matches the documented paths
- [ ] Frontend handoff payload (doc 19 §4.4) attached to the feature spec
- [ ] The affected OpenAPI spec(s) regenerated with `composer docs:api` and committed in the same feature

---

## 9. Change log

| Date | Change | Feature |
|------|--------|---------|
| 2026-11-25 | Initial contract; four surfaces defined; AD-11 opened | — |
| 2026-11-25 | AD-11 resolved to Scramble (free MIT); four OpenAPI exports defined | F-00 |
| 2026-11-27 | AD-12 BD localization applied: default `BDT`, locale/VAT/SMS seam; AD-14 `delivery_status`; payment methods, export and invoice conventions added | F-24…F-30 |
| 2026-11-27 | Scramble wired to four surfaces; OpenAPI exports generated under `docs/api/openapi/`; agent conventions stub created | F-00 |
