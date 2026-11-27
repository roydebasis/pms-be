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

Reminders: `reminders:rent-due` (daily 08:00) and `reminders:lease-expiry`
(daily 08:30), using `renter.reminders.rent_due_days` (3) and
`renter.reminders.lease_expiry_days` (30). Each reminder is deduplicated per
day via `renter_audit_logs`, delivered by mail + database.
