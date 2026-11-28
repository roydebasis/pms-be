# F-00 â€” Implementation plan

> **Status: RELEASED 2026-11-27.** Implemented after `approved F-00 plan`;
> review verdict `APPROVED` in [F-00-review.md](F-00-review.md).

## Files to create or modify

### 1. Module boundaries (structure only, no code moved)

| File | Action |
|------|--------|
| `app/Modules/README.md` | Create â€” map of modules, ownership, allowed cross-module dependencies |
| `app/Modules/Identity/README.md` | Create â€” owns staff users, platform admins, guards, tokens |
| `app/Modules/Organization/README.md` | Create â€” owns organizations, plans, memberships, active-org context |
| `app/Modules/Tenancy/README.md` | Create â€” owns properties/units/leases/renters/occupants/guarantors/invitations/access |
| `app/Modules/Billing/README.md` | Create â€” owns charges, invoices, payments, increments |
| `app/Modules/Support/README.md` | Create â€” owns tickets, SLA, support grants |
| `app/Modules/Platform/README.md` | Create â€” owns metadata projections and `platform.*` abilities |
| `app/Modules/Expense/README.md` | Create â€” owns expenses, categories and receipts (F-24) |
| `app/Modules/Reporting/README.md` | Create â€” owns reports, aggregations and CSV/Excel exports (F-25) |

Each README is ~10 lines: responsibility, owns/does not own, allowed imports,
which future feature IDs populate it. No domain classes are moved in F-00.

### 2. Shared kernel

| File | Action |
|------|--------|
| `app/Shared/ApiResponse.php` | Move from `app/Support/ApiResponse.php`; namespace `App\Shared`; **body unchanged** |
| `app/Shared/README.md` | Create â€” defines what belongs in Shared (response envelope, clock, money, tenancy scope, authorization primitives) and what does not |
| `app/Support/` | Remove after the move |

Import updates (9 files, namespace-only changes):
`bootstrap/app.php`,
`app/Http/Controllers/Api/V1/OrganizationRenterController.php`,
`app/Http/Controllers/Api/V1/Auth/{Login,Register,Logout,ForgotPassword,ResetPassword}Controller.php`,
`app/Exceptions/{PlanExpiredException,InsufficientCreditException}.php`.

### 3. Config skeletons (AD-10)

| File | Action |
|------|--------|
| `config/renter.php` | Create â€” `invitation_ttl_days`, `invitation_max_attempts`, `access_grace_days`, `documents.signed_url_ttl_minutes`, `audit.retention_days` |
| `config/billing.php` | Create â€” `invoice.day_of_month`, `invoice.time`, `invoice.max_attempts`, `invoice.retry_minutes`, `increment.proposal_lead_days` |
| `config/localization.php` | Create â€” `currency = BDT`, `currency_per_org`, `locale = en`, `date_format`, `vat.enabled/rate`, `sms.enabled` (AD-12) |

Values and meaning are recorded in
[F-00 Â§10](F-00-module-skeleton.md#10-configuration). No consumer reads them yet.
All specification examples already use `BDT` per AD-12.

### 4. Route files and four surfaces (AD-03)

| File | Action |
|------|--------|
| `routes/v1/api_v1_renter.php` | Create â€” empty file with a header comment; routes arrive in F-11â€¦F-20 |
| `routes/v1/api_v1_platform.php` | Create â€” empty; F-01/F-04 |
| `routes/v1/api_v1_webhooks.php` | Create â€” empty; F-14 |
| `bootstrap/app.php` | Add three `Route::middleware('api')->prefix(...)->group(...)` registrations alongside the existing `api/v1` group |

After registration, run `php artisan route:clear` (stale route cache has
already caused false 404s in this project). No route is added to any file.

### 5. API documentation tooling (AD-11 â†’ Scramble)

| File | Action |
|------|--------|
| `composer.json` / `composer.lock` | `composer require --dev dedoc/scramble:^0.13.55 --no-interaction` |
| `app/Providers/ApiDocumentationServiceProvider.php` | Create â€” configure four named Scramble APIs with non-overlapping route resolvers and expose paths |
| `bootstrap/providers.php` | Register the new provider |
| `config/scramble.php` | Publish via `php artisan vendor:publish --tag=scramble-config`, then set `api_path` to `api/v1` and keep docs routes local-only |
| `docs/api/_conventions.md` | Created during spec freeze â€” short agent-readable mirror of doc 20 conventions; keep in sync |
| `docs/api/openapi/staff.json` | Generate via `php artisan scramble:export --path=docs/api/openapi/staff.json` |
| `docs/api/openapi/renter.json` | Generate via `--api=renter` |
| `docs/api/openapi/platform.json` | Generate via `--api=platform` |
| `docs/api/openapi/webhooks.json` | Generate via `--api=webhooks` |
| `composer.json` scripts | Add `docs:api` running the four export commands in sequence |
| docs 18 Â§2 / doc 20 Â§7 | Mark **AD-11 resolved: Scramble** (free MIT core, Boost-integrated) |

Provider design:

```php
Scramble::configure()->routes(fn (Route $route) => /* api/v1/* excluding the 3 nested prefixes */);
Scramble::registerApi('renter', [...])->routes(fn (Route $route) => str_starts_with($route->uri, 'api/v1/renter'))->expose(ui: 'docs/renter', document: 'docs/renter.json');
Scramble::registerApi('platform', [...])->routes(/* api/v1/platform */)->expose(...);
Scramble::registerApi('webhooks', [...])->routes(/* api/v1/webhooks */)->expose(...);
```

Docs UI/JSON routes remain protected by Scramble's local-environment gate.

**Why Scramble over Scribe:** both are free (MIT) and support Laravel 13 and
multiple doc sets, but Scramble generates OpenAPI 3.1 from code with no
annotations, exposes `scramble:export` / `scramble:analyze` for agent
verification, and has an official Laravel Boost integration (`scramble-development`
skill) â€” Boost is already installed here. Scribe produces excellent human HTML
docs but its OpenAPI output is secondary and it has no equivalent agent
verification loop. Laravel Boost itself is **not** an API doc generator; it is
already installed and stays as the agent-context layer.

### 6. Verification artifacts

| File | Action |
|------|--------|
| `tests/Feature/ProjectStructureTest.php` | Create â€” structure/config/environment tests (see below) |
| `docs/features/F-00-review.md` | Create in step 6 of the feature loop by the reviewer agent |
| `docs/README.md` | Add `docs/features/`, `docs/api/` and the OpenAPI exports to the document map |

`ProjectStructureTest` assertions:
- `App\Shared\ApiResponse` exists; `App\Support\ApiResponse` does not.
- Eight module README files exist.
- `config('renter.invitation_ttl_days') === 7`, `config('billing.invoice.max_attempts') === 3`, `config('localization.currency') === 'BDT'`, etc.
- The three new route files exist.
- `GET /docs/api` and `GET /docs/api.json` are **not successful** in the testing environment.
- Existing 16 tests remain green (suite-level, not duplicated in this file).

## Sequence

1. Create module README files and Shared README; move `ApiResponse`; update 9 imports.
2. Add the two config files.
3. Add the three route files and register prefixes in `bootstrap/app.php`; clear route/config cache.
4. Add Scramble as a dev dependency; publish config; add and register the provider.
5. Run `php artisan boost:update --discover`; confirm the `scramble-development` skill is available.
6. Write `ProjectStructureTest`; run the full suite and Pint.
7. Export the four OpenAPI files; inspect each path inventory for cross-surface leakage.
8. Update docs 18/20/README; produce `F-00-review.md`; emit frontend handoff.

## Verification commands

```powershell
composer dump-autoload -o
php artisan route:clear
php artisan config:clear
php artisan route:list --except-vendor
php artisan test --compact
vendor/bin/pint --dirty --format agent
php artisan scramble:analyze --fail-on-unknown
composer docs:api
```

Do **not** use `--fail-on-empty` in F-00: the four specs legitimately contain
no paths until later features add endpoints. Enable it in F-04.

## Risks and mitigations

| Risk | Mitigation |
|------|------------|
| Namespace move misses an import | `grep -R "App\\Support\\ApiResponse"` must return zero; full suite catches runtime misses |
| Scramble's default matcher includes nested renter/platform/webhook paths in the staff spec | Explicit `routes()` closures with exclusion lists; inspect all four exported path inventories |
| `boost:update --discover` rewrites agent guideline files | Review the diff; keep only generated guidance changes |
| Adding a dependency changes `composer.lock` | User requested API tooling; AD-11 records the approval and exact package/version |
| OpenAPI files appear empty and look like a failure | Expected in F-00; documented in the test/verification notes; no `--fail-on-empty` yet |
| Route cache hides new files | `php artisan route:clear` immediately after registration |

## Decisions still open (must be zero to implement)

**None.** All decisions are accepted and finalized:

- AD-01â€¦AD-14 accepted ([doc 18 Â§2](../18-feature-release-plan.md#2-accepted-architecture-decisions-recorded-2026-11-25)); AD-11 = Scramble, AD-12 = BDT/localization, AD-13 = Release 6, AD-14 = `delivery_status`.
- Source-document decisions accepted and closed ([doc 21 Â§4](../21-source-document-coverage-audit.md#4-decision-register)).
- Smart/fuzzy payment matching and predictive vacancy insights removed from scope; no decision required.
- Living status is in [PROGRESS.md](../PROGRESS.md).

## Approval required

Reply **`approved F-00 plan`** to begin implementation, or list changes.
Implementation will stop immediately at any [doc 19 Â§9 stop rule](../../19-agentic-delivery-workflow.md#9-stop-rules-agent-must-halt-and-ask).
