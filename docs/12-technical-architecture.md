# 12 — Technical Architecture

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

## 1. Stack

| Layer | Technology / package |
|-------|----------------------|
| Runtime | PHP 8.3+, Laravel 13 (`laravel/framework ^13.17`) |
| Auth | `laravel/sanctum ^4.3` (bearer API tokens on staff, renter and platform guards) |
| RBAC | `spatie/laravel-permission ^8.3` (customized `Role` model) |
| Payments | `stripe/stripe-php ^21.3` + SSLCommerz gateway (F-14 and F-31, both implemented) |
| PDF | `barryvdh/laravel-dompdf ^3.1` (invoice PDFs implemented) |
| API docs | `dedoc/scramble` (dev); four surfaces pinned in `docs/api/openapi/` |
| DB | MySQL 8+ / PostgreSQL 14+; migrations use portable Blueprint syntax. Shared DB with row-level isolation now; `TenantContext` keeps future PostgreSQL RLS / hybrid dedicated-DB isolation possible (AD-15, doc 05 §9) |
| Cache/queue/session | Queue: Redis. Cache and sessions: database driver (effective defaults via `.env.example`) |
| Web surface | Static introduction at `/`; no Node/asset build. The SPA is a separate repository (`pms-fe`) |
| Dev tooling | Pest 5, Pint, Pail, Collision, Faker, Composer scripts |
| Local server | Laravel Herd (Windows dev env) |

## 2. Application layers and conventions

```
app/
├── Modules/        AD-01 boundaries: Identity, Organization, Tenancy, Billing,
│                   Support, Platform, Expense, Reporting (F-00 skeleton created)
├── Shared/         Cross-cutting kernel: ApiResponse, future Clock/Money,
│                   Tenancy and Authorization primitives (F-00)
├── Actions/        Single-purpose business operations (owned by modules later)
├── config/         permission.php, role_templates.php, renter.php, billing.php,
│                   localization.php, scramble.php (F-00)
├── Enums/          Backed string enums + labels/colors (UI hints)
├── Events/         (empty — reserved)
├── Exceptions/     PlanExpiredException, InsufficientCreditException
├── Http/
│   ├── Controllers/Api/V1/...   Thin HTTP layer (auth controllers implemented)
│   ├── Middleware/CheckPlanStatus.php
│   └── Requests/Api/V1/Auth/... FormRequests (auth only so far)
├── Jobs/           ApplyDueRentIncrementsJob
├── Listeners/      (empty — reserved)
├── Models/         Eloquent models + Concerns/BelongsToOrganization
├── Notifications/  RentIncrementProposalRaised, TenantRentIncrementApproved
├── Policies/       Lease, RentIncrementProposal, Role, User
└── Providers/      AppServiceProvider, ApiDocumentationServiceProvider (Scramble)
```

**Conventions established by the scaffold (to follow during implementation):**
1. Business logic goes in `Actions`, not controllers. Controllers validate,
   authorize, call an action, return a response.
2. Org scoping is automatic via `BelongsToOrganization`; never forget jobs and
   `User`/`Role` explicit filters.
3. Authorization uses `$this->authorize()` / policies and `$user->can()`
   permissions — never hardcoded role names in policies.
4. All API responses use `ApiResponse::success/error`.
5. Money is `decimal(10,2)` with PHP floats at the boundary; round to 2 decimals.
6. Financial mutations use `DB::transaction` + row locks (spec; not all in code yet).
7. Role names are not globally unique — pass Role objects outside HTTP context.
8. Background jobs call `withoutGlobalScopes()` and copy `organization_id` from
   their parent entity.

## 3. Request pipeline

```
HTTP request
  → api middleware group + /api/v1 prefix (bootstrap/app.php)
  → auth:sanctum (protected routes)
  → [check.plan alias — registered but not attached]
  → Controller
      → FormRequest validation (or inline $request->validate)
      → $this->authorize(...) → Policy → $user->can(...) → Spatie
      → Action(s) → Eloquent models (+ global scope)
      → ApiResponse / JSON
  → withExceptions renderers → JSON envelope for api/* requests
```

`bootstrap/app.php` registers:
- custom exception renderers for Validation, Authentication, Authorization,
  ModelNotFound, BadMethodCall, QueryException and a catch-all for `api/*`;
- JSON rendering for `api/*` or JSON-expecting requests;
- middleware alias `check.plan`;
- CSRF prevention (except list empty);
- health endpoint `/up`;
- web routes and console schedule; v2 prefix commented for future use.

## 4. Scheduled work (`routes/console.php`)

| Schedule | Task | Status |
|----------|------|--------|
| `dailyAt('02:00')` | `ApplyDueRentIncrementsJob` | Implemented |
| `daily()` | `sanctum:prune-expired --hours=24` | Implemented |
| planned | monthly rent-charge generation | Planned |
| planned | rent-due / lease-expiry reminders | Planned |
| planned | maintenance SLA breach scan | Planned |
| planned | late-fee posting | Planned |

Run locally with `php artisan schedule:work` (Horizon not installed on Windows
because of `ext-pcntl`; use `php artisan queue:work`).

## 5. Configuration reference

| Config file | Purpose |
|-------------|---------|
| `auth.php` | guards `web`/`tenant`, providers, password brokers. |
| `sanctum.php` | stateful domains, guard, expiration + custom `expiry_days`, middleware. |
| `permission.php` | custom Role model, table/column names, `teams = false`, cache 24h. |
| `role_templates.php` | default role → permission-name mapping per organization. |
| `database.php`, `cache.php`, `queue.php`, `session.php` | DB/Redis drivers from env. |
| `services.php`, `mail.php`, `filesystems.php` | Stripe, mail, storage. |
| `.env.example` | APP_*, DB_*, REDIS_*, MAIL_*, STRIPE_*, SANCTUM_* , FRONTEND_URL, optional Twilio/Anthropic. |

## 6. Error handling

- All API errors use `ApiResponse::error` with a code from `ApiErrorCode`.
- Production hides raw exception text; local/staging include it with a reference.
- Domain exceptions (`PlanExpiredException`, `InsufficientCreditException`) render
  themselves as 402 JSON; other validation failures use `ValidationException`
  with field-level `errors`.
- **To improve:** wrap remaining controller responses (roles, proposals) in the
  envelope; add a global handler for `Illuminate\Auth\Access\AuthorizationException`
  already present; ensure 404 for cross-org IDs rather than leaking existence.

## 7. Frontend strategy

- This repository is API-only: there is no Node toolchain, `package.json`, Vite
  or Inertia frontend. `resources/views/` contains only the static welcome view
  and the invoice PDF template. The root route serves a short introduction.
- The Vue SPA is a separate repository (`pms-fe`). It authenticates with a
  Sanctum bearer token from `POST /api/v1/auth/login`, sent as
  `Authorization: Bearer <token>`. It does not use CSRF cookies,
  `withCredentials` or `supports_credentials = true`; `config/cors.php` allows
  only the exact `FRONTEND_URL` origin.
- All staff roles/permissions use `guard_name = 'web'`; this remains valid because
  Spatie matches the guard's *provider*, and both `web` and `sanctum` resolve to
  the same `users` provider (see README note).
- Renter and platform surfaces have their own guards, tokens and endpoints
  under `/api/v1/renter` and `/api/v1/platform` (F-01, F-09…F-11). Tokens must
  never be mixed between surfaces.

## 8. Testing setup

- Pest 5 + `pest-plugin-laravel`; `tests/TestCase.php` base with
  `LazilyRefreshDatabase`. Factories exist for organizations, memberships,
  platform identities, users, properties, units, leases, charges and payments.
- `composer test` runs `php artisan config:clear && php artisan test`.
- CI: `.github/workflows/tests.yml` runs Pest and `vendor/bin/pint --test` on
  push/PR. `pint.json` excludes generated cache/vendor/storage/OpenAPI output.
- F-03 established a green repo-wide Pint baseline and 46 passing tests.
- Testing priorities are enumerated in doc 14.

## 9. Deployment / operations notes

- Queue worker required for notifications and the increment job.
- Scheduler required (`schedule:work` or system cron calling `schedule:run`).
- Redis required by default for cache/session/queue; switch drivers in env if needed.
- Stripe webhook endpoint must be publicly reachable and configured with
  `STRIPE_WEBHOOK_SECRET` for signature verification.
- Database backups should include the append-only `lease_rent_revisions` and
  `rent_charges`/`payments` tables (audit critical).
