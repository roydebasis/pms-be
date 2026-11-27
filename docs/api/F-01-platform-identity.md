## `GET /api/v1/platform/me`

- **Feature:** F-01
- **Status:** implemented
- **Guard:** `auth:platform`
- **Ability/permission:** authenticated platform admin only; no additional ability required
- **Path parameters:** none
- **Query parameters:** none

### Request example
```http
GET /api/v1/platform/me HTTP/1.1
Authorization: Bearer <platform admin token>
Accept: application/json
```

### Success 200
```json
{
  "status": "success",
  "message": "Success",
  "data": {
    "id": 1,
    "name": "Platform Admin",
    "email": "admin@example.test",
    "role": "lead",
    "abilities": [
      "platform.organizations.view",
      "platform.organizations.manage",
      "platform.plans.view",
      "platform.plans.manage",
      "platform.support.grant",
      "platform.support.revoke",
      "platform.audit.view"
    ]
  }
}
```

### Errors
| HTTP | error_code | When | Frontend action |
|------|------------|------|-----------------|
| 401 | `UNAUTHENTICATED` | Missing/expired token, or a staff/renter token used here | Go to platform login |
| 403 | `UNAUTHORIZED` | A future endpoint's `platform.*` ability is missing | Hide the action |

### Notes
- Platform admins are a separate identity (`platform_admins`), never staff `users`.
- Roles are `admin` (all abilities), `lead` (metadata + support + audit) and
  `agent` (metadata read + grant; organization visibility requires an active grant).
- A staff token is rejected because the `platform` guard is bound to the
  `platform_admins` provider. Likewise, a platform token is rejected by the
  staff `sanctum` guard (now explicitly bound to `users`).
- Inactive admins have no abilities and cannot authenticate to platform routes.

### Frontend states
- **Loading:** skeleton for identity and ability list
- **Empty:** not applicable
- **Error:** on 401 clear stored platform token and redirect to login
