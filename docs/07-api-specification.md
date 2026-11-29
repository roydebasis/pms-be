# 07 â€” API Specification (v1)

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
| `EMAIL_ALREADY_VERIFIED` | â€” |
| `INVALID_VERIFICATION_LINK` | â€” |

Production 5xx messages are generic with a reference UUID; local/staging include
the exception message and reference. Validation/`ModelNotFound`/auth exceptions
have bespoke renderers; everything else goes through a catch-all renderer.

### 1.3 Implementation status legend

- âœ… **Implemented** â€” controller has behaviour.
- ðŸŸ¡ **Partial** â€” route + some logic, gaps remain.
- â¬œ **Stub** â€” controller class is empty; route will 500/empty until built.

---

## 2. Authentication endpoints (public unless noted)

### 2.1 `POST /auth/register` âœ…
Body: `organization_name`, `owner_name`, `email`, `billing_email`, `password`,
`password_confirmation`, `phone` (see doc 6 for rules).
`201` â†’ success envelope with `user.id`, `user.email`, `token`, `token_type`.

### 2.2 `POST /auth/login` âœ…
Body: `{ "email": "...", "password": "..." }`.
`200` â†’ `{ user: {id, email}, token, token_type: "Bearer" }`; `401 INVALID_CREDENTIALS` on failure.

### 2.3 `POST /auth/forgot-password` âœ…
Body: `{ "email": "..." }`. `200` â†’ "Password reset link sent to your email."
Failure â†’ `422 RESET_LINK_FAILED`.

### 2.4 `POST /auth/reset-password` âœ…
Body: `{ email, password, password_confirmation, token }`.
`200` â†’ "Password reset successfully."; failure â†’ `422 INVALID_RESET_TOKEN`.

### 2.5 `POST /auth/logout` âœ… (auth required)
Invalidates the current token.

---

## 3. Properties â€” âœ… implemented in F-05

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

## 4. Units â€” âœ… implemented in F-05 (shallow nested)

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

## 5. Leases â€” âœ… implemented in F-05

| Method | Path | Intended behaviour | Permission |
|--------|------|--------------------|------------|
| GET | `/leases` | List (filter by `status`, `unit_id`) | `leases.view` / `view_own` |
| POST | `/leases` | Create + attach renters | `leases.create` |
| GET | `/leases/{lease}` | Show with tenants, charges, revisions | `leases.view` |
| PUT/PATCH | `/leases/{lease}` | Update | `leases.update` |
| DELETE | `/leases/{lease}` | Delete (soft) | `leases.update`/policy |
| POST | `/leases/{lease}/terminate` | Set status `terminated` | `leases.terminate` |

Lease payload fields: `unit_id`, `start_date`, `end_date`, `monthly_rent`,
`security_deposit`, `rent_due_day`, `late_fee_grace_days`, `late_fee_type`,
`late_fee_amount`, `status`, `signed_at`, `document_path`, `rent_increment_mode`,
`rent_increment_percent`, `rent_increment_flat_amount`,
`rent_increment_frequency_months`, `next_increment_due_date`, and a `tenants[]`
array of tenant IDs (with a `is_primary` flag).

---

## 6. Payments â€” â¬œ stub controller, ðŸŸ¡ routes

| Method | Path | Intended behaviour |
|--------|------|--------------------|
| POST | `/payments/intent` | Create Stripe PaymentIntent; return client secret. Body: `rent_charge_id` or `lease_id`, `amount`. |
| GET | `/payments` | List payments (filter by `lease_id`, `status`, `method`). |

Missing endpoints to specify/add: `POST /payments` (manual payment), `POST /payments/{payment}/refund`,
`POST /webhooks/stripe` (signature-verified, idempotent). See doc 9.

---

## 7. Rent increment proposals â€” âœ… implemented

### 7.1 `GET /rent-increment-proposals`
- `authorize('viewAny', RentIncrementProposal::class)` â†’ `rent_increment_proposals.view`.
- Query param `status` (default `pending`).
- Returns paginated (20) proposals with `lease.unit.property`, newest first.
- Response currently raw paginator JSON (not wrapped in `ApiResponse`).

### 7.2 `POST /rent-increment-proposals/{proposal}/approve` âœ…
- `authorize('update', $proposal)` â†’ `rent_increment_proposals.review`.
- Body (all optional):
  - `override_type`: `fixed` | `percentage` (omit to accept system proposal),
  - `override_value`: numeric â‰¥ 0, required if `override_type` set,
  - `note`: string â‰¤ 1000.
- Behaviour: apply revision, set `approved_rent`, advance next due date, notify renters.
- Response: `{ "status": "approved", "approved_rent": 18150.00 }`.
- Re-reviewing a non-pending proposal â†’ `422` (field `status`).

### 7.3 `POST /rent-increment-proposals/{proposal}/reject` âœ…
- Body: `{ "note"?: string â‰¤ 1000 }`.
- Response: `{ "status": "rejected" }`.

---

## 8. Roles â€” âœ… implemented

| Method | Path | Behaviour |
|--------|------|-----------|
| GET | `/roles` | Org's roles with `permissions:id,name` (`roles.view`). |
| GET | `/roles/available-permissions` | Alphabetical list of permission names. |
| POST | `/roles` | `{name, permissions[]}` â†’ `201`, role with permissions. |
| PUT | `/roles/{role}` | `{permissions[]}` â†’ updated role. |
| DELETE | `/roles/{role}` | `{status: "deleted"}`; blocked for system/assigned roles. |

---

## 9. User role assignment â€” âœ… implemented

`POST /users/{targetUser}/role` â€” body `{ "role_id": 3 }`.
- `authorize('update', $targetUser)` â†’ same org + `users.update`.
- Role must belong to target user's org, else `422 role_id`.
- Response: user with `roles:id,name`.

---

## 10. Maintenance requests â€” â¬œ stub controller

| Method | Path | Intended behaviour |
|--------|------|--------------------|
| GET | `/maintenance-requests` | List (filter status/priority; assigned-only for maintenance staff) |
| POST | `/maintenance-requests` | Create (title, description, category, priority, unit_id) |
| GET | `/maintenance-requests/{id}` | Show with comments/attachments |
| PUT/PATCH | `/maintenance-requests/{id}` | Update / change status / assign |
| DELETE | `/maintenance-requests/{id}` | Delete |

Additional endpoints to add: comment creation, attachment upload, assignment.
See doc 10.

---

## 11. Dashboard â€” commented out

`GET /dashboard/summary` exists only as a comment in the router. Planned payload:
occupancy %, rent collected vs outstanding, open maintenance count, expiring leases.

---

## 12. Suggested API conventions for the implementation phase

1. Wrap **all** responses in `ApiResponse` for consistency (proposal/role endpoints
   currently return raw JSON).
2. Use FormRequests for every endpoint (currently only auth has them).
3. Apply `authorizeResource()` in controllers or call `$this->authorize()` explicitly.
4. Validate org consistency: nested resources must belong to the user's org.
5. Return `404` rather than `403` for cross-org IDs to avoid resource enumeration.
6. Document query filters, sort fields and pagination metadata once implemented.
7. Add OpenAPI/Swagger generation later from these specs.
