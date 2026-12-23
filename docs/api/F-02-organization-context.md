## `POST /api/v1/organizations/{organization}/activate`

- **Feature:** F-02
- **Status:** implemented
- **Guard:** `auth:sanctum` + `resolve.organization`
- **Ability/permission:** active membership in the target organization
- **Path parameters:** `organization` — integer; must be one of the caller's active memberships
- **Query parameters:** none

### Request example
```http
POST /api/v1/organizations/2/activate HTTP/1.1
Authorization: Bearer <staff token>
Accept: application/json
```

### Success 200
```json
{
  "status": "success",
  "message": "Active organization switched.",
  "data": {
    "active_organization_id": 2,
    "organization": {
      "id": 2,
      "name": "Second Org",
      "slug": "second-org"
    }
  }
}
```

### Errors
| HTTP | error_code | When | Frontend action |
|------|------------|------|-----------------|
| 401 | `UNAUTHENTICATED` | Missing/expired token | Go to staff login |
| 404 | `NOT_FOUND` | Not an active member of the organization | Hide the organization; do not show "access denied" |

### Notes
- The active organization is stored on the **current token**, not on the user row.
  Another token for the same user keeps its own organization (AD-15).
- The resolved organization is published into hidden Context, so queued jobs
  dispatched during the request inherit the same boundary.
- `users.organization_id` is legacy data only; it never drives scoping.

### Frontend states
- **Loading:** disable organization switcher while the request is in flight
- **Empty:** not applicable
- **Error:** on 404 remove the stale organization from the switcher

---

## `POST /api/v1/auth/login` — payload change

The success envelope now includes organization context:

```json
{
  "status": "success",
  "message": "Login successful",
  "data": {
    "user": { "id": 1, "email": "owner@example.test" },
    "organizations": [
      { "id": 1, "name": "First Org", "slug": "first-org" },
      { "id": 2, "name": "Second Org", "slug": "second-org" }
    ],
    "active_organization_id": 1,
    "token": "1|...",
    "token_type": "Bearer"
  }
}
```

`POST /api/v1/auth/register` returns the same organization fields. Frontend
agents should cache `organizations` and `active_organization_id`, and refetch on
activation or role change.


---

## `POST /api/v1/organizations` — create workspace

- **Guard:** `auth:sanctum` + `resolve.organization` + `check.plan`
- **Authorization:** any authenticated staff user may create a workspace.
- **Body:** `name` (required), optional `billing_email`, `display_currency`
  (3-letter uppercase ISO code; mapped to `settings.currency`), optional
  `settings` object. `organization_id` in the body is rejected (`422`).
- **Behaviour:** creates the organization with a 15-day trial, provisions its
  default roles, adds the caller as an active member, assigns the `org_admin`
  role, records `organization.created`, and switches the current token's
  `active_organization_id` to the new workspace.
- **Success `201`:** `OrganizationResource` data (`id`, `name`, `slug`,
  `billing_email`, `display_currency`, `settings`, `subscription_status`,
  `trial_ends_at`, `created_at`).

## `PUT /api/v1/organizations/{organization}` — update workspace

- **Authorization:** active membership plus `users.update` (org-admin proxy;
  there is no `organizations.*` permission). Foreign organizations return `404`.
- **Body:** optional `name`, `billing_email`, `display_currency`, `settings`.
  `display_currency: null` clears the override so the currency falls back to
  `BDT`; `settings` merges into the existing JSON object.
- **Success `200`:** updated `OrganizationResource` (same keys as create);
  records `organization.updated`.

`display_currency` is always resolved (default `BDT`) from
`settings.currency`; body `organization_id` is rejected with `422
VALIDATION_ERROR` on both endpoints.
