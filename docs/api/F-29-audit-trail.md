## Audit trail & activity timeline

- **Feature:** F-29
- **Guards:** `auth:sanctum` (staff, `audit.view`) / `auth:tenant` (renter)

| Method | Path |
|--------|------|
| GET | `/api/v1/audit-events` |
| GET | `/api/v1/renter/audit-events` |

Staff filters: `entity_type`, `entity_id`, `from`, `to`; results are hard-scoped
to the active organization. The renter timeline contains only events the renter
performed plus events about their own lease memberships.

Event object: `id`, `actor_type`, `actor_id`, `entity_type`, `entity_id`,
`action`, `before`, `after`, `occurred_at`. Model changes on expenses, units,
organization renter profiles and payments are recorded automatically with exact
before/after values. `AuditEvent` rows are **append-only**: update/delete through
the model throws.

`AuditRecorder` redacts keys such as `password`, `token`, `nid`, `api_key` and
token-shaped values before persisting. `audit:prune` (daily 03:00) deletes rows
older than `renter.audit.retention_days` (365) via a query-builder delete that
bypasses the append-only guard.
