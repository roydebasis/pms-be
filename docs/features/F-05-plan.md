# F-05 — Implementation plan

> **Status: implementing** after `proceed with F-05`.

## Files to create / modify

1. **Requests** — Store/UpdatePropertyRequest, Store/UpdateUnitRequest,
   Store/UpdateLeaseRequest, TerminateLeaseRequest.
2. **Resources** — PropertyResource, UnitResource, LeaseResource under
   `app/Http/Resources/Api/V1/`.
3. **Controllers** — implement the three stubs.
4. **Policies** — strengthen Property/Unit/Lease policies with membership +
   permission checks; add missing `delete` on LeasePolicy.
5. **Tests** — `tests/Feature/CoreResourceApiTest.php`; update the F-03 policy
   test to assign an org role where permissions are now required.
6. **Docs** — `docs/api/F-05-core-resources.md`, docs 07 status, review, tracker.

## Sequence

1. Requests + resources.
2. Policies, then controllers.
3. Tests, full suite, Pint, OpenAPI regeneration.

## Risks / mitigations

| Risk | Mitigation |
|------|------------|
| Nested unit/lease created in wrong org | Copy `organization_id` from the bound parent |
| Policy change breaks earlier tests | Assign org_admin role in the F-03 policy test |
| Resource shape drifts from docs | Explicit `toArray()` in resources + contract assertions |
| Tenant attachment duplicates primary | Use `Lease::attachTenant()` inside a transaction |

## Verification

`php artisan test --compact`, `vendor/bin/pint --test`, `composer docs:api`.
