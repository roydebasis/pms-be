# F-01 — Implementation plan

> **Status: implementing** after `proceed with F-01`.

## Files to create / modify

1. **Migrations** — `create_platform_admins_table`, `create_support_grants_table`,
   `remove_is_platform_admin_from_users_table`.
2. **Enum** — `app/Enums/PlatformAdminRole.php` (`admin`/`lead`/`agent`).
3. **Shared ability registry** — `app/Shared/Authorization/PlatformAbilities.php`.
4. **Models + factories** — `app/Models/PlatformAdmin.php`, `app/Models/SupportGrant.php`,
   matching factories, `database/seeders/PlatformAdminSeeder.php`.
5. **Config** — `config/platform.php` (role→ability map, optional env bootstrap).
6. **Auth** — add `platform` guard/provider/broker in `config/auth.php`.
7. **Middleware** — `app/Http/Middleware/AuthenticatePlatform.php`, registered as
   `platform.ability` in `bootstrap/app.php`.
8. **Controller** — `app/Http/Controllers/Api/V1/Platform/MeController.php`.
9. **Route** — `GET /api/v1/platform/me` in `routes/api_v1_platform.php`.
10. **Bypass removal** — `AppServiceProvider` `Gate::before` removed, explicit
    ability definitions added; `User` legacy field/cast/method removed;
    `DatabaseSeeder`, `Role` docblock and permission migration comment updated.
11. **Tests** — `tests/Feature/PlatformAdminTest.php`.
12. **Docs** — `docs/api/F-01-platform-identity.md`, review record, status files.

## Sequence

1. Migrations, enum, config and models/factories/seeder.
2. Auth guard + abilities + middleware + controller/route.
3. Remove legacy bypass and seeder usage; run tests.
4. Review, API docs, status updates.

## Risks / mitigations

| Risk | Mitigation |
|------|------------|
| Sanctum guard misconfigured and cross-authenticates staff | Explicit `platform` provider + real-token tests in both directions |
| `Gate::before` removal breaks demo flows | Seeder creates a real `PlatformAdmin`; regression suite re-run |
| Dropping a column on SQLite in tests | Laravel 13 supports `dropColumn` on SQLite; verify full suite |
| Ability middleware not registered | Alias registered in `bootstrap/app.php`; test with an explicit route |

## Verification

`php artisan test --compact`, Pint on changed files, `php artisan route:list --path=api/v1/platform`.
