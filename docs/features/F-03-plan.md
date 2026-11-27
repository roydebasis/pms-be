# F-03 — Implementation plan

> **Status: implementing** after `proceed with F-03`.

## Files to create / modify

1. **Enums** — `PaymentStatus` labels.
2. **Shared** — `ApiResponse` error default; `ChecksOrganizationMembership` helper.
3. **Models** — `Organization` slug; `Lease` increment-XOR + deletion guard;
   `Payment` positive-amount guard; currency default in base migration.
4. **Migration edit** — add unique `(lease_id, period_start)` to the original
   rent-charges migration (allowed by product owner).
5. **Middleware** — `CheckPlanStatus` rewritten for organizations and wired into
   the staff protected route group.
6. **Factories** — Property, Unit, Lease, RentCharge, Payment.
7. **Policies** — Property, Unit, RentCharge, Payment, MaintenanceRequest.
8. **README/docs** — replace stale `routes/api.php`, `super_admin`, and legacy
   scope wording; update docs 04, 07, 13.
9. **CI** — `.github/workflows/tests.yml` (Pest + Pint).
10. **Tests** — `tests/Feature/FoundationHardeningTest.php`.

## Sequence

1. Small fixes (enums, envelope, slug, middleware, docblocks/README).
2. Migration edit + model guards + factories + policies.
3. Tests, full suite, Pint, OpenAPI regeneration (envelope/schema changes).
4. Review record + status updates.

## Risks / mitigations

| Risk | Mitigation |
|------|------------|
| Editing a base migration breaks deployed databases | Explicitly approved; re-migrate accepted at this stage; documented in docs 04 |
| Wiring plan middleware blocks existing tests | OrganizationFactory defaults to `active`; expired org test covers the gate |
| Model guards interfere with seeders | Seeders provide both increment values correctly; guards only reject invalid combinations |
| SQLite unique index behaviour | Laravel applies the index on SQLite; a feature test asserts the duplicate rejection |

## Verification

`php artisan test --compact`, Pint on changed files, `composer docs:api`.
