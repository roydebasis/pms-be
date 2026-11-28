# F-04 â€” Implementation plan

> **Status: implementing** after `proceed with F-04`.

## Files to create / modify

1. **Migrations** â€” `create_plans_table`, `add_plan_id_to_organizations_table`.
2. **Model/factory/seeder** â€” `Plan`, `PlanFactory`, `PlanSeeder` (wired into
   `DatabaseSeeder`).
3. **Read models** â€” `app/Modules/Platform/ReadModels/OrganizationMetadata.php`
   and `PlanMetadata.php`, each with an explicit `toArray()`.
4. **Service** â€” `PlatformMetadataService` for grant-scoped organization lookup.
5. **Controllers + FormRequests** â€” `OrganizationsController`, `PlansController`,
   `StorePlanRequest`, `UpdatePlanRequest` under `Api/V1/Platform`.
6. **Routes** â€” index/show organizations and plans; plan CRUD in
   `routes/v1/api_v1_platform.php`, guarded by `platform.ability:*`.
7. **Tests** â€” `tests/Feature/PlatformMetadataTest.php`.
8. **Docs** â€” `docs/api/F-04-platform-metadata.md`, docs 04, review, status files.

## Sequence

1. Migrations + model/factory/seeder + docs 04.
2. Read models and service.
3. Controllers, requests, routes.
4. Tests, full suite, Pint, OpenAPI regeneration.

## Risks / mitigations

| Risk | Mitigation |
|------|------------|
| Response leaks operational data | Explicit DTOs with `toArray()`; contract test asserts exact keys |
| Agent sees other orgs | Service filters by `canViewOrganization()`; show returns 404 |
| Plan CRUD accessible to agent | Route-level `platform.ability` middleware + tests |
| New plan_id breaks existing org queries | Nullable FK; default null; docs updated |

## Verification

`php artisan test --compact`, `vendor/bin/pint --test`, `composer docs:api`.
