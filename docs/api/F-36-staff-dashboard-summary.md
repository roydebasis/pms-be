## Staff dashboard summary (F-36)

- **Feature:** F-36
- **Guard:** staff `auth:sanctum` + `resolve.organization` + `check.plan`.
- **Authorization:** `reports.view` for KPIs; each optional section is gated by
  its own permission.

`GET /api/v1/dashboard/summary` — no query parameters in v1. The period is the
current calendar month on the server.

```json
{
  "status": "success",
  "message": "Success",
  "data": {
    "currency": "BDT",
    "period": { "from": "2026-11-01", "to": "2026-11-30" },
    "kpis": {
      "total_properties": 4,
      "total_units": 40,
      "occupied_units": 31,
      "occupancy_rate": 77.5,
      "active_leases": 31,
      "rent_collected_this_month": "725000.00",
      "outstanding_dues": "143000.00",
      "overdue_charges": 7
    },
    "rent_approval_queue": {
      "count": 3,
      "items": [
        { "id": 9, "lease_id": 12, "proposed_rent": "27500.00", "created_at": "2026-11-28T09:00:00+00:00" }
      ]
    },
    "recent_payments": [
      { "id": 44, "amount": "25000.00", "method": "bank_transfer", "paid_at": "2026-11-28T10:00:00+00:00" }
    ],
    "activity_feed": [
      { "event_type": "lease.created", "created_at": "2026-11-28T08:00:00+00:00" }
    ],
    "maintenance_watchlist": [
      { "id": 8, "title": "Kitchen leak", "status": "open", "sla_due_at": "2026-11-29T12:00:00+00:00" }
    ]
  }
}
```

### Section permissions

| Section | Permission when permitted | Value otherwise |
|---------|---------------------------|-----------------|
| `kpis` | `reports.view` (required by the whole endpoint) | `403` |
| `rent_approval_queue` | `rent_increment_proposals.review` | `null` |
| `recent_payments` | `payments.view` | `null` |
| `activity_feed` | `audit.view` | `null` |
| `maintenance_watchlist` | `maintenance_requests.view` | `null` |

`null` means not permitted; an empty array means permitted but no rows. Bounded
lists contain at most five items. Rent collected sums succeeded payments in the
current month; outstanding dues sum positive non-paid charge balances
(`amount_due + vat_amount + late_fee_applied − amount_paid`); overdue charges are
non-paid charges with `due_date` in the past. Occupancy is occupied units over
total units, rounded to one decimal (zero units → `0.0`).

Money is a decimal string in a single `currency` taken from
`organizations.settings.currency` with the `BDT` default. Dates are ISO
`YYYY-MM-DD`; timestamps are ISO-8601. The endpoint is read-only and never
changes lease or plan state.

Errors: `UNAUTHENTICATED` (401), `PLAN_EXPIRED` (402), `UNAUTHORIZED` (403),
`NOT_FOUND` (404 when no active organization can be resolved). No renter,
platform or webhook route is added.
