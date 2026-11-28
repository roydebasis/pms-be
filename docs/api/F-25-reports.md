## Reports & exports

- **Feature:** F-25
- **Guard:** `auth:sanctum` + active organization
- **Permissions:** `reports.view` (JSON reports), `reports.export` (exports)

| Method | Path |
|--------|------|
| GET | `/api/v1/reports/monthly-income` |
| GET | `/api/v1/reports/property-income` |
| GET | `/api/v1/reports/income-vs-expense` |
| GET | `/api/v1/reports/export?type=&format=` |

All endpoints accept `from`, `to` (`YYYY-MM-DD`) and optional `property_id`.
A foreign property id returns an empty report, never another org's data.
Income counts only `succeeded` payments; expenses come from F-24 rows.

Report object: `type`, `columns`, `rows`, `totals`. Column sets:
- `monthly-income`: `period`, `income`
- `property-income`: `property_id`, `property_name`, `income`
- `income-vs-expense`: `period`, `income`, `expense`, `net`

Money values are decimal strings with two digits. Export `type` is one of the
three report names; `format` is `csv` (`text/csv; charset=UTF-8`, RFC-4180
escaping) or `xlsx` (valid OOXML workbook,
`application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`). Exports
use the same filters and organization scope as the JSON report.
