## Property, Unit & Lease resources

- **Feature:** F-05
- **Status:** implemented
- **Guard:** `auth:sanctum` + `resolve.organization` + `check.plan`
- **Scope:** all records are filtered by the active organization; foreign ids
  return `404 NOT_FOUND`.
- **Client-supplied `organization_id` / `property_id` is rejected with 422.**

---

### Properties

| Method | Path | Permission |
|--------|------|------------|
| GET | `/api/v1/properties` | `properties.view` |
| POST | `/api/v1/properties` | `properties.create` |
| GET | `/api/v1/properties/{property}` | `properties.view` |
| PUT/PATCH | `/api/v1/properties/{property}` | `properties.update` |
| DELETE | `/api/v1/properties/{property}` | `properties.delete` |

- List supports `?type=residential|commercial|mixed` and returns the 20 most
  recent properties as a JSON array under `data`.
- Property object keys: `id`, `name`, `type`, `address_line_1`, `address_line_2`,
  `city`, `state`, `postal_code`, `country`, `lat`, `lng`, `owner_id`,
  `occupancy_rate`, `units` (present on `show`).
- `occupancy_rate` is a float percentage (1 decimal).
- `DELETE` is a soft delete.

### Units (shallow nested)

| Method | Path | Permission |
|--------|------|------------|
| GET | `/api/v1/properties/{property}/units` | `properties.view` |
| POST | `/api/v1/properties/{property}/units` | `units.create` |
| GET | `/api/v1/units/{unit}` | `units.view` |
| PUT/PATCH | `/api/v1/units/{unit}` | `units.update` |
| DELETE | `/api/v1/units/{unit}` | `units.delete` |

- `unit_number` is unique per property.
- Unit object keys: `id`, `property_id`, `unit_number`, `bedrooms`,
  `bathrooms`, `square_feet`, `base_rent` (decimal string), `status`.
- `status`: `vacant` / `occupied` / `under_maintenance` / `listed`.
- List supports `?status=`.

### Leases

| Method | Path | Permission |
|--------|------|------------|
| GET | `/api/v1/leases` | `leases.view` |
| POST | `/api/v1/leases` | `leases.create` |
| GET | `/api/v1/leases/{lease}` | `leases.view` |
| PUT/PATCH | `/api/v1/leases/{lease}` | `leases.update` |
| DELETE | `/api/v1/leases/{lease}` | `leases.update` |
| POST | `/api/v1/leases/{lease}/terminate` | `leases.terminate` |
| GET | `/api/v1/leases/{lease}/rent-revisions` | `leases.view` |

- List supports `?status=` and `?unit_id=`.
- Create body includes lease fields plus optional `tenants[]`:
```json
{
  "unit_id": 3,
  "start_date": "2026-01-01",
  "end_date": "2026-12-31",
  "monthly_rent": "25000.00",
  "rent_due_day": 1,
  "tenants": [
    { "tenant_id": 12, "is_primary": true },
    { "tenant_id": 13, "is_primary": false }
  ]
}
```
- Only one tenant per lease may have `is_primary: true`; a second primary is
  rejected with `422 VALIDATION_ERROR`.
- Lease object keys: `id`, `unit_id`, `start_date`, `end_date`,
  `monthly_rent`, `security_deposit`, `rent_due_day`, `late_fee_grace_days`,
  `late_fee_type`, `late_fee_amount`, `status`, `signed_at`,
  `rent_increment_mode`, `rent_increment_percent`,
  `rent_increment_flat_amount`, `rent_increment_frequency_months`,
  `next_increment_due_date`, `unit`, `tenants` (loaded on show/store).
- `DELETE` fails with `422` when the lease has charges or payments (F-03).
- `POST /terminate` accepts an optional `end_date` and sets `status: terminated`.

#### Rent revisions

`GET /api/v1/leases/{lease}/rent-revisions` returns the lease's rent history in
the standard paginated envelope (`?page=`, 20 per page), newest first. A lease
in another organization returns `404 NOT_FOUND`.

Revision object keys: `id`, `lease_id`, `old_rent`, `new_rent`,
`monthly_rent`, `effective_from`, `effective_to`, `increment_mode`, `reason`,
`created_by_user_id`, `created_at`.

- `old_rent` is the immediately preceding chronological revision's rent, or
  `null` for the earliest revision.
- `effective_from` / `effective_to` are dates (`YYYY-MM-DD`); an open-ended
  revision has `effective_to: null`.
- `increment_mode` mirrors the lease's `rent_increment_mode`
  (`auto` / `manual_approval` / `none`).
- `new_rent` and `monthly_rent` are decimal strings.

### Frontend states
- **Loading:** skeleton rows for list endpoints
- **Empty:** "No properties/units/leases yet"
- **Error:** 404 hide row; 422 show field errors; 403 disable action
