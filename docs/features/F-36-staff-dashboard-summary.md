# F-36 — Staff dashboard summary endpoint

## 1. Confirmation
- Confirmed by: product owner on 2026-11-29 after the frontend's P0.3 gate.
- Source card: `docs/18-feature-release-plan.md` §4 F-36.
- Decision: client-side aggregation rejected; one purpose-built staff endpoint.

## 2. Goal and user value
The Vue SPA needs portfolio KPIs, a rent-approval queue, recent payments, an
activity feed and a maintenance watchlist. Fetching every page of five paginated
resources would be slow, would duplicate authorization and decimal/currency
rules in the browser, and would couple the UI to domain definitions. A single
read-only endpoint returns a stable, org-scoped summary assembled with SQL
aggregates.

## 3. Normative references
- Decisions: AD-01 (modular monolith), AD-04 (policy + scope), AD-10
  (config-driven policies), AD-12 (BDT/ISO dates), AD-15 (TenantContext),
  AD-05 (platform metadata-only).
- Spec sections: docs 07, 18, 19 §3/§4, 20; F-17 (renter dashboard), F-25
  (reports), F-29 (audit), F-23 (envelope).

## 4. Scope
### In
- `GET /api/v1/dashboard/summary` on the staff surface only.
- A `StaffDashboardService` read model in the Reporting module that reuses the
  explicit org-scoping pattern of `ReportService`.
- KPIs: property/unit counts, occupancy rate, active leases, rent collected this
  month, outstanding dues, overdue charge count.
- Optional sections: rent-approval queue, recent payments, activity feed,
  maintenance watchlist, each gated by its existing permission.
- Currency from `organizations.settings.currency` with `config('localization.currency')`
  fallback; money as 2-decimal strings; dates ISO `YYYY-MM-DD` / ISO-8601.
- Tests and API docs; staff OpenAPI regenerated.

### Out
- Client-side aggregation, renter dashboard changes, platform-admin dashboard
  (AD-05), new permissions, new dependencies, schema migrations, writes.
- No query parameters in v1: the period is the current calendar month. Report
  endpoints remain the place for arbitrary date/property filters.

## 5. Dependencies
- Requires released: F-02, F-03, F-05, F-12, F-13, F-15, F-17, F-20, F-23,
  F-25, F-29.
- Blocks: frontend P0.3 gate.

## 6. Data model changes
None.

## 7. API surface
| Method | Path | Guard | Permission | Success | Errors |
|--------|------|-------|------------|---------|--------|
| GET | `/api/v1/dashboard/summary` | `auth:sanctum`, `resolve.organization`, `check.plan` | `reports.view` for KPIs; per-section abilities | 200 summary object | 401, 402, 403, 404 |

No renter/platform/webhook route is added.

## 8. Behaviour rules
1. The active organization MUST come from `OrganizationContext`; client input
   cannot widen the scope. All queries MUST be org-scoped.
2. KPIs MUST require `reports.view`. A caller without it receives `403`.
3. Optional sections MUST be `null` when the caller lacks the corresponding
   permission: `rent_increment_proposals.review`, `payments.view`, `audit.view`,
   `maintenance_requests.view`. They MUST NOT leak data or error.
4. `rent_collected_this_month` SUMs `payments` with status `succeeded` and
   `created_at` in the current calendar month. Outstanding dues SUM the positive
   balances of non-paid charges (`amount_due + vat_amount + late_fee_applied − amount_paid`).
5. Occupancy rate = `occupied_units / total_units * 100`, rounded to one decimal;
   zero units yields `0.0`. Active leases use `status = active`.
6. Overdue charges count non-paid charges whose `due_date` is past.
7. Optional lists MUST be limited to five most recent/relevant rows, ordered
   deterministically, and expose only the documented fields.
8. Money MUST be decimal strings with two digits and a single `currency` value;
   no balance may mix currencies (AD-12).
9. The endpoint MUST be read-only and MUST NOT change lease status or plans.

## 9. Test matrix
- Happy path: org with properties/units/leases/charges/payments/proposals/notices
  returns exact KPI values and section shapes.
- Empty org returns zeroes, `0.0` occupancy and empty/null sections.
- Isolation: data in another organization never appears; foreign org cannot be
  requested via query/body.
- Permissions: no `reports.view` → 403; each optional section hidden without its
  ability; staff token cannot call `/renter/*`.
- Currency: org `settings.currency = USD` is returned instead of BDT default.
- Failure paths: unauthenticated → 401; no active org → 404/empty summary per
  existing middleware behavior.
- No writes: lease status and plan remain unchanged after the call.

## 10. Configuration
No new config keys. Uses `config('localization.currency')` and existing
permissions. Section list size is a class constant (5), not config.

## 11. Exit criteria
- Feature matrix green; full suite green; Pint/CI green; review `APPROVED`.
- Staff OpenAPI regenerated with the new path; API doc and docs 07/20 updated.
- doc 18 and PROGRESS updated; frontend P0.3 handoff emitted.

## 12. Frontend handoff
- Base path/guard: staff `/api/v1`, `Authorization: Bearer <staff-token>`;
  same org resolution as other staff endpoints (`resolve.organization`).
- Endpoint: `GET /api/v1/dashboard/summary`, no query parameters in v1.
- Response example:
  ```json
  {
    "status": "success", "message": "Success",
    "data": {
      "currency": "BDT",
      "period": { "from": "2026-11-01", "to": "2026-11-30" },
      "kpis": {
        "total_properties": 4, "total_units": 40, "occupied_units": 31,
        "occupancy_rate": 77.5, "active_leases": 31,
        "rent_collected_this_month": "725000.00",
        "outstanding_dues": "143000.00", "overdue_charges": 7
      },
      "rent_approval_queue": null,
      "recent_payments": [{ "id": 12, "amount": "25000.00", "method": "bank_transfer", "paid_at": "2026-11-28T09:00:00+00:00" }],
      "activity_feed": [{ "event_type": "lease.created", "created_at": "2026-11-28T08:00:00+00:00" }],
      "maintenance_watchlist": [{ "id": 8, "title": "Leak", "status": "open", "sla_due_at": "2026-11-29T12:00:00+00:00" }]
    }
  }
  ```
- `null` section means "not permitted"; `[]` means permitted but empty. Render
  an empty state accordingly. Never compute KPIs in the browser.
- Error codes: `UNAUTHENTICATED` (401), `PLAN_EXPIRED` (402), `UNAUTHORIZED`
  (403), `NOT_FOUND` (404 for missing active org).
- Pagination: none — the summary is a single resource; bounded lists contain at
  most five items.
- Loading/empty/error states: show a skeleton while loading; zeros and empty
  arrays for a new org; direct error message from `error_code` on failure.
- Full examples: `docs/api/F-36-staff-dashboard-summary.md`.
