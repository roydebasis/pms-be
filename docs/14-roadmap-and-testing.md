# 14 — Roadmap and Testing Strategy

## 1. Where we are

- **Step 1 (this deliverable): specification.** Complete — documents 00–13.
- The Laravel scaffold already contains: migrations/models for the core domain,
  tenancy scope, Spatie RBAC, auth endpoints, increment actions/job, two
  notifications, error handling and scheduled increment job.
- Doc 13 records previously unimplemented components as resolved; only explicitly deferred items remain.

## 2. Recommended build order

### Phase 0 — Fix the foundations (blocking)
1. Resolve DQ-01 (multi-company login), DQ-04 (renter auth model), DQ-05 (payer).
2. Fix D-25, D-26, D-27, D-28 so the increment flow and seeding work end-to-end.
3. Correct D-30, D-31, D-32 (labels/docs), D-34 (slug), D-35 (envelope).
4. Add missing factories and a consistent demo seeder with real `Tenant` rows.
5. Add policies for Property, Unit, RentCharge, Payment, MaintenanceRequest.

### Phase 1 — Core resource APIs
6. Implement `PropertyController`, `UnitController` (shallow nested), with FormRequests
   and `authorize`.
7. Implement `LeaseController` including renter attachment (`is_primary`), terminate,
   and `withoutGlobalScopes` safety where needed.
8. Implement `UserController`/invitation endpoints and finish role assignment UI API.
9. Wrap all responses in `ApiResponse`; add filter/pagination conventions.

### Phase 2 — Payments
10. Implement manual payment creation + allocation action with `DB::transaction`
    and `lockForUpdate` (doc 9 §5).
11. Implement `POST /payments/intent` and the Stripe webhook (signature + idempotency).
12. Implement refunds/overpayments once DQ-10/11 are decided.
13. Add payment + charge status transitions and late-fee posting (after DQ-08).

### Phase 3 — Billing automation & documents
14. Schedule monthly charge generation (DQ-07), rent-due/expiry reminders.
15. Invoice PDF generation with dompdf; store path/link on the charge (extend schema).
16. Backdated-increment policy (DQ-09).

### Phase 4 — Maintenance & notifications
17. Implement maintenance CRUD, comments, attachments, assignment and per-user visibility.
18. Add SLA breach job, notification centre endpoints, read/unread state.
19. Wire `check.plan` middleware correctly (D-29) if subscription gating is required.

### Phase 5 — Hardening
20. DB constraints D-36…D-41; restrict deleting leases with financial history.
21. Update `zoniq_erd.html` and this spec suite to match final code.
22. Performance: indexes, query counting, pagination on all lists.
23. CI (Pest + Pint), Docker, deployment runbook.

## 3. Testing strategy

### 3.1 Tooling
- Pest 5 + Laravel plugin; use `RefreshDatabase` for DB tests.
- Factories for every entity (add missing ones), with states for each enum status.
- Redis/queue fakes (`Queue::fake`), Stripe HTTP fakes (no live API calls),
  `Notification::fake()`, `Event::fake()` where appropriate.
- Run via `php artisan test` (or `composer test`).

### 3.2 Test suites to create

| Suite | Focus | Key assertions |
|-------|-------|----------------|
| `Feature/AuthTest` | register/login/reset/logout | envelopes, tokens, trial + roles provisioned, 401/422 codes. |
| `Feature/TenancyIsolationTest` | org isolation | org A cannot query org B through any model/endpoint; platform admin can; job context correct. |
| `Unit/RentEffectiveOnTest` | rate history | correct rate for dates inside/outside revision windows; fallback. |
| `Feature/GenerateRentChargeTest` | proration | full month = rate; 16/30 days = 880.00 for 1650 rent; due-day clamp; rate at period start. |
| `Feature/RentIncrementFlowTest` | increments | auto applies once + advances date; manual creates exactly one pending proposal on re-run; approve stores proposed + approved, advances date, notifies tenants; reject keeps rent, reschedules. |
| `Feature/PaymentTest` | partial/manual | 400/1000 → partial balance 600; second payment → paid; only succeeded counts; cross-org allocation rejected. |
| `Feature/StripeWebhookTest` | online | valid signature records payment; replay → one row; invalid signature → 400; failed event → failed status. |
| `Feature/MaintenanceTest` | lifecycle | SLA per priority, breach detection, assigned-only visibility, comments/attachments cascade. |
| `Feature/RoleManagementTest` | RBAC | custom role CRUD, invalid permission 422, system role deletion blocked, assigned role deletion blocked, cross-org role assignment blocked. |
| `Feature/ApiEnvelopeTest` | contract | success/error shapes, error codes, JSON on 401/403/404/422. |

### 3.3 Critical regression tests (explicit)

- `Lease::rentEffectiveOn()` returns the historical rate after an increment.
- Re-generating an old charge after a rent change produces the same `amount_due`.
- `ApplyDueRentIncrementsJob` run twice before review creates **one** proposal.
- `ReviewRentIncrementProposalAction::approve()` with `override_type=percentage`
  computes from `current_rent`, not the cached `lease.monthly_rent`.
- A `User` in org A gets 404/403 (never data) for org B's resource IDs.
- Queued jobs do not inherit an org scope from a previous request.

## 4. Definition of done (per feature)

1. Behaviour matches the relevant specification section and requirement IDs.
2. FormRequest validation + policy/permission check + org scoping in place.
3. Response uses `ApiResponse` envelope with a documented error code.
4. Pest tests (happy path + at least two failure paths) passing.
5. Migrations reviewed for indexes/FKs; no raw SQL that bypasses tenancy.
6. This documentation suite updated if behaviour or schema changed.
7. `php artisan test` green; Pint formatting clean.

## 5. Traceability matrix (requirements → specs)

| Requirement group | Detailed spec |
|-------------------|---------------|
| FR-ORG, FR-USR, FR-RBAC | docs 1, 5, 6, 7 |
| FR-PROP, FR-UNIT | docs 3, 4, 5, 7 |
| FR-LEASE | docs 3, 4, 7, 8 |
| FR-RENT | docs 3, 4, 7, 8 |
| FR-PAY | docs 3, 4, 7, 9 |
| FR-MAINT | docs 3, 4, 7, 10 |
| FR-NOTIF | doc 11 |
| FR-API, NFR-INT | docs 7, 12 |
| NFR-SEC / tenancy | docs 5, 6 |
| NFR-AUD / reliability | docs 8, 9, 12 |
| All gaps / decisions | doc 13 |
