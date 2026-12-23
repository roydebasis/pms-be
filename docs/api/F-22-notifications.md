## Notification centre & reminders

- **Feature:** F-22
- **Staff guard:** `auth:sanctum`
- **Renter guard:** `auth:tenant`

| Method | Staff path | Renter path |
|--------|-----------|-------------|
| GET | `/api/v1/notifications` | `/api/v1/renter/notifications` |
| POST | `/api/v1/notifications/read-all` | `/api/v1/renter/notifications/read-all` |
| POST | `/api/v1/notifications/{id}/read` | `/api/v1/renter/notifications/{id}/read` |

Notification object: `id`, `type`, `data`, `read_at`, `created_at`. Only the
authenticated notifiable's rows are visible; a foreign id returns 404.

### Notification preferences

| Method | Staff path | Renter path |
|--------|-----------|-------------|
| GET | `/api/v1/users/{targetUser}/notification-preferences` | `/api/v1/renter/preferences` |
| PUT | `/api/v1/users/{targetUser}/notification-preferences` | `/api/v1/renter/preferences` |

Staff GET requires `users.view` and PUT requires `users.update`; the target user
must be an active member of the current organization (foreign/non-member users
return `404`). Renter endpoints operate on the authenticated tenant.

The response is always the complete merged tree, with defaults applied when the
stored JSON is missing or partial:

```json
{
  "channels": { "email": true, "sms": false, "push": false },
  "categories": { "rent_due": true, "maintenance_updates": true, "announcements": true }
}
```

`PUT` accepts any subset of `channels` / `categories` boolean keys (unknown
keys are rejected with `422 VALIDATION_ERROR`) and merges them into the existing
preferences. The response message is "Notification preferences updated.".

Reminders: `reminders:rent-due` (daily 08:00) and `reminders:lease-expiry`
(daily 08:30), using `renter.reminders.rent_due_days` (3) and
`renter.reminders.lease_expiry_days` (30). Each reminder is deduplicated per
day via `renter_audit_logs`, delivered by mail + database.
