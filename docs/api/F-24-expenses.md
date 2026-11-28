## Expense management

- **Feature:** F-24
- **Guard:** `auth:sanctum` + active organization
- **Permissions:** `expenses.view` / `expenses.create` / `expenses.update` / `expenses.delete`

| Method | Path |
|--------|------|
| GET | `/api/v1/expenses` |
| POST | `/api/v1/expenses` |
| GET | `/api/v1/expenses/{expense}` |
| PUT/PATCH | `/api/v1/expenses/{expense}` |
| DELETE | `/api/v1/expenses/{expense}` |
| POST | `/api/v1/expenses/{expense}/receipt` (multipart `file`) |
| GET | `/api/v1/expenses/{expense}/receipt` |
| GET | `/api/v1/expenses/{expense}/receipt/serve` (signed) |

Create body: `property_id`, `category` (`maintenance`/`utilities`/`repairs`/
`other`), `amount` (> 0), `spent_at`, optional `vendor`, `note`. `organization_id`
is prohibited and derived from the active organization. Foreign property ids
return `404`.

List filters: `property_id`, `category`, `from`, `to`; F-23 pagination envelope.
Receipt upload accepts pdf/jpg/jpeg/png up to 10 MB, is stored on the private
`local` disk, and returns `{receipt_path}`. The signed URL is issued only to a
member with `expenses.view`; serving rechecks active membership and permission,
so revoking membership invalidates an unexpired URL (`404`). Upload, link,
create, update and delete append `expense.*` audit events.
