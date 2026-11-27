## Platform metadata endpoints

- **Feature:** F-04
- **Status:** implemented
- **Guard:** `auth:platform` on all routes
- **Abilities:** `platform.organizations.view`, `platform.plans.view`, `platform.plans.manage`
- **Rule:** responses contain whitelisted metadata only — no leases, payments,
  charges or renter profiles (AD-05).

---

## `GET /api/v1/platform/organizations`

- **Ability:** `platform.organizations.view`
- **Query parameters:** none
- **Visibility:** admins/leads see all organizations; agents see only those with
  an active, unrevoked support grant.

### Success 200
```json
{
  "status": "success",
  "message": "Success",
  "data": [
    {
      "id": 1,
      "name": "Acme Property Group",
      "slug": "acme-property-group",
      "billing_email": "billing@acme.test",
      "subscription_status": "active",
      "trial_ends_at": null,
      "plan_id": 2,
      "plan_name": "Growth"
    }
  ]
}
```

### Errors
| HTTP | error_code | When |
|------|------------|------|
| 401 | `UNAUTHENTICATED` | Missing/invalid platform token |
| 403 | `UNAUTHORIZED` | Missing `platform.organizations.view` |

---

## `GET /api/v1/platform/organizations/{organization}`

- **Ability:** `platform.organizations.view`
- **Errors:** `404 NOT_FOUND` when the organization does not exist or the agent
  has no active grant for it.

Returns the same metadata object as the list item.

---

## `GET /api/v1/platform/plans` and `GET /api/v1/platform/plans/{plan}`

- **Ability:** `platform.plans.view`
- **Success shape:**
```json
{
  "id": 2, "name": "Growth", "slug": "growth", "amount": "4999.00",
  "currency": "BDT", "billing_interval": "monthly", "trial_days": 15,
  "is_active": true
}
```
- Agents do not have `plans.view` and receive `403 UNAUTHORIZED`.

---

## Plan writes

| Method | Path | Ability |
|--------|------|---------|
| POST | `/api/v1/platform/plans` | `platform.plans.manage` |
| PUT/PATCH | `/api/v1/platform/plans/{plan}` | `platform.plans.manage` |
| DELETE | `/api/v1/platform/plans/{plan}` | `platform.plans.manage` |

Body fields: `name`, `slug`, `amount`, `currency` (3 chars),
`billing_interval` (`monthly`/`yearly`), `trial_days` (0–365), `is_active`.
Validation failures return `422 VALIDATION_ERROR` with field-keyed `errors`.

### Frontend states
- **Loading:** skeleton table rows for organization/plan lists
- **Empty:** "No organizations available" for agents without grants
- **Error:** on 403 hide the action; on 404 remove the stale row
