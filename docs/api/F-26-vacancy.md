## Unit types, floor & vacancy tracking

- **Feature:** F-26
- **Guard:** `auth:sanctum` + active organization
- **Permissions:** `units.view` / `units.create` / `units.update` / `units.delete`

| Method | Path |
|--------|------|
| GET | `/api/v1/units/vacant` |

Unit object gains: `type` (`flat`/`shop`/`office`/`other`, default `flat`),
`floor` (nullable string), `vacant_since` (ISO-8601 or null),
`vacancy_duration_days` (integer, 0 when not vacant).

`vacant_since` is set when a unit becomes `vacant` and cleared when it becomes
`occupied`; clients must not send it (it is derived server-side). The vacant
listing is org-scoped, supports the F-23 pagination envelope, and includes
`property_name`. Each status change appends a `unit.status_changed` audit event.
