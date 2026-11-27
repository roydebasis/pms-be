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
