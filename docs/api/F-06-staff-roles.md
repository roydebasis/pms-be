## Staff users & roles

- **Feature:** F-06
- **Status:** implemented
- **Guard:** `auth:sanctum` + `resolve.organization` + `check.plan`
- **Scope:** all users/roles are resolved through the active organization;
  foreign ids return `404 NOT_FOUND`.

### Users

| Method | Path | Permission |
|--------|------|------------|
| GET | `/api/v1/users` | `users.view` |
| POST | `/api/v1/users` | `users.invite` |
| GET | `/api/v1/users/{targetUser}` | `users.view` |
| PUT/PATCH | `/api/v1/users/{targetUser}` | `users.update` |
| PATCH | `/api/v1/users/{targetUser}/status` | `users.update` |
| GET | `/api/v1/users/{targetUser}/notification-preferences` | `users.view` |
| PUT | `/api/v1/users/{targetUser}/notification-preferences` | `users.update` |
| DELETE | `/api/v1/users/{targetUser}` | `users.delete` |
| POST | `/api/v1/users/{targetUser}/role` | `users.update` |

Create body: `name`, `email`, `password`, `password_confirmation`, optional
`phone`, optional `role_id`. The account is created with an active membership in
the current organization; no email invitation is sent in v1 — share the
credentials out of band.

`DELETE` removes only the membership in the active organization; it does not
delete the global user (a person may work for several organizations).

User object keys: `id`, `name`, `email`, `phone`, `email_verified_at`,
`status`, `organizations`, `roles`. Password is never serialized.

`status` is one of `active`, `inactive`, `suspended` (default `active`). It can
be changed through `PATCH /users/{targetUser}/status` with `{ "status": "..." }`
or through `PUT /users/{targetUser}`; any value other than `active` revokes the
user's existing tokens, and login rejects non-active users with
`401 INVALID_CREDENTIALS`.

Notification preferences are returned as a complete merged tree
(`channels: {email, sms, push}`, `categories: {rent_due, maintenance_updates,
announcements}`); `PUT` accepts partial updates and merges them with defaults.
Changing preferences requires the same active-organization membership and
permissions as viewing/updating the user.

### Roles

| Method | Path | Permission |
|--------|------|------------|
| GET | `/api/v1/roles` | `roles.view` |
| GET | `/api/v1/roles/available-permissions` | `roles.view` |
| POST | `/api/v1/roles` | `roles.manage` |
| PUT | `/api/v1/roles/{role}` | `roles.manage` |
| DELETE | `/api/v1/roles/{role}` | `roles.manage` |

Role object keys: `id`, `name`, `is_system`, `permissions` (array of names).

- Unknown permission names are rejected with `422 VALIDATION_ERROR`.
- System roles can have permissions edited but cannot be deleted.
- A role still assigned to a user cannot be deleted.

### Default templates (F-06)

| Role | Bundle | Notes |
|------|--------|-------|
| `owner`, `org_admin` | `full_access` | includes `users.delete` |
| `manager`, `property_manager` | `edit_financials` | no user/role management |
| `accountant`, `landlord` | `view_only` | financial read access only |
| `tenant`, `maintenance_staff` | scoped sets | not staff roles in the Spatie sense |

Bundles are defined in `config/permission_bundles.php`; org-customizable roles
remain the source of truth at runtime.

### Frontend states
- **Loading:** skeleton rows for lists
- **Empty:** "No staff/roles yet"
- **Error:** 404 hide row; 422 show field errors; 403 disable action
