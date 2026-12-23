# API conventions (agent quick reference)

Canonical narrative: [doc 20](../20-api-documentation-contract.md).
Generated machine-readable contracts: [`openapi/`](openapi/) (created by F-00).
All four generated documents include bearer security for authenticated surfaces
and the real error envelope (`status`, `error_code`, `message`, `errors`); list
responses declare `data` as an array of items.

## Surfaces

| Surface | Prefix | Guard |
|---------|--------|-------|
| Staff | `/api/v1` | `auth:sanctum` |
| Renter | `/api/v1/renter` | `auth:tenant` |
| Platform | `/api/v1/platform` | `auth:platform` |
| Webhooks | `/api/v1/webhooks` | signature only |

A token must never work on another surface.

## Envelope

```json
{ "status": "success", "message": "Success", "data": {} }
{ "status": "error", "error_code": "VALIDATION_ERROR", "message": "...", "errors": {} }
```

`errors` may be `null`, `{}` or `[]` depending on the endpoint. Branch on
`error_code`, never on message text.

## Rules

- snake_case JSON keys; integers for ids; ids are selectors, never authority.
- Money = decimal string with 2 digits; currency default `BDT` (F-30). An
  organization may override it via `settings.currency` (3 uppercase letters).
  Rent charges carry `currency`, `vat_rate`, `vat_amount` and `total_due`;
  VAT is zero by default and a balance never mixes currencies.
- Dates `YYYY-MM-DD`; timestamps ISO-8601 with offset. UI formatting uses
  `localization.date_format` (`d M Y`) but never changes API values.
  `localization.sms.enabled` is a disabled seam; no SMS gateway is called.
- Enums use exact lowercase strings from the endpoint doc. The method catalogue
  includes `gateway` (`stripe` / `sslcommerz` / `null`); the frontend selects a
  gateway by posting the matching `method`. SSLCommerz accepts BDT only in v1.
- Gateway redirects are advisory; only IPN + Order Validation API settle a
  payment. `payment_sessions` expose `status` and `session_key` for polling.
- Pagination (F-23): every list endpoint accepts `?page=` (1-based) and returns
  `data` as the **item array** plus top-level `meta` (`current_page`,
  `last_page`, `per_page` = 20, `total`) and `links` (`first`, `last`, `prev`,
  `next`). A foreign or out-of-range page returns an empty `data` array.
- Uploads use multipart `file`; stored files are private and metadata endpoints
  return a temporary signed URL, never a storage path (F-32 occupant identity
  document and F-33 typed lease documents are the current examples).
- Lease document types are config-driven with `shared` / `staff_only`
  visibility; renter endpoints never reveal `staff_only` documents (F-33).
- Avatars/logos are one private image slot per entity, described by
  `path_set`/`mime`/`size`/`uploaded_at` and fetched through signed URLs (F-34).
- Staff dashboard summary (F-36): `null` section = not permitted, `[]` = permitted
  but empty; KPIs are never aggregated from paginated lists in the client.
- Renter/platform login (F-37): uniform `INVALID_CREDENTIALS` (401), 6/min
  throttle, per-surface bearer tokens that never cross guards.
- Staff identity: `GET /api/v1/auth/me` returns the staff user, active
  organization, active memberships and roles/permissions scoped to that active
  organization; use it to rehydrate the SPA after a token is restored. Staff
  user resources expose `status` (`active` / `inactive` / `suspended`);
  non-active users cannot log in and have their tokens revoked on change.
- Invitation tokens go in request bodies, never URLs or logs.
- Unauthorized ids → `404`, never a 403 that reveals existence.
- No UI that reveals whether an email is registered.

## Regenerating contracts

```powershell
composer docs:api
php artisan scramble:analyze --fail-on-unknown
```

Use the endpoint template in [doc 20 §4](../20-api-documentation-contract.md#4-canonical-endpoint-documentation-template)
for every new or changed endpoint.
