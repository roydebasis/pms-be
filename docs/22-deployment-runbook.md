# 22 — Deployment runbook (F-23)

## Requirements

- **PHP 8.5** (CI and production must match; `composer.lock` contains packages
  requiring PHP ≥ 8.4.1). Extensions: `mbstring`, `dom`, `curl`, `zip`,
  `pdo_mysql` (or `pdo_sqlite` for local/test).
- No Node.js or asset build step: the API is the only deployable surface and
  the root route serves a short static introduction.
- MySQL-compatible database for production. Shared database with row-level
  organization isolation; `TenantContext` leaves a future separation path open.
- Queue worker and a system cron entry.

## First install

```bash
composer install --no-interaction --prefer-dist --optimize-autoloader
cp .env.example .env
php artisan key:generate
# configure DB_*, CACHE_STORE=database, QUEUE_CONNECTION=redis, SESSION_DRIVER=database
php artisan migrate --force
php artisan db:seed --class=PermissionSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Demo seed data (`php artisan db:seed`) is optional and must never be used in production.

CORS: set `FRONTEND_URL` to the SPA's exact origin (for example
`https://app.example.com`, no wildcard and no trailing slash). The API only
allows that single origin in `config/cors.php`.

## Releases

1. Deploy code, then run `php artisan migrate --force`.
   - Migrations are additive: the `lease_tenants` compatibility view is dropped
     (F-23); `lease_tenants_legacy` is retained as history only.
   - The `users.status` migration and `backfill_user_status_to_active` must run
     so existing staff rows are `active` (null/empty legacy values are backfilled);
     staff login and `GET /api/v1/users` rely on this column.
   - Never edit an already-deployed migration; add a new one.
2. Clear/rebuild caches: `php artisan optimize:clear && php artisan config:cache`.
3. Restart queue workers so they pick up new code: `php artisan queue:restart`.
4. Verify: `php artisan about`, `php artisan route:list --except-vendor`,
   `php artisan schedule:list`.

## Background processes

- Queue worker: `php artisan queue:work --tries=3 --timeout=120`.
- Scheduler (one cron line):
  ```
  * * * * * cd /path/to/zoniq && php artisan schedule:run >> /dev/null 2>&1
  ```
- Scheduled commands: `renter:expire-invitations` (hourly),
  `support:expire-grants` (hourly), `reminders:rent-due` (daily 08:00),
  `reminders:lease-expiry` (daily 08:30), `audit:prune` (daily 03:00),
  `payments:reconcile-sslcommerz` and
  `payments:refresh-sslcommerz-refunds` (both hourly), plus rent/invoice jobs
  from earlier releases.
- `Model::preventLazyLoading()` is enabled outside production. In production it
  is off; N+1 regressions are caught by CI instead.

## SSLCommerz (F-31)

- Set `SSLCZ_TESTMODE`, `SSLCZ_STORE_ID`, `SSLCZ_STORE_PASSWORD`,
  `SSLCZ_SUCCESS_URL`, `SSLCZ_FAIL_URL`, `SSLCZ_CANCEL_URL`, `SSLCZ_IPN_URL`,
  `SSLCZ_TIMEOUT`, `SSLCZ_RISK_HOLD` in `.env` (see `.env.example`). Never
  commit real credentials. Use matching sandbox/live store ids.
- Register the IPN URL in the SSLCommerz merchant panel as well as in
  `SSLCZ_IPN_URL`. It must be publicly reachable over HTTPS with no session or
  CSRF requirement.
- Firewall: sandbox allow outbound `103.26.139.87`; live allow
  `103.26.139.81`, `103.26.139.148`, `103.132.153.81`, `103.132.153.148`.
  TLS 1.2+ is required; verify with
  `curl "https://sandbox.sslcommerz.com/public/tls/" -v`.
- Verify settlement with the hourly reconciliation/refund commands; an IPN is
  authoritative only after Order Validation API confirmation.

## CI

`.github/workflows/tests.yml` runs `pest` and `pint` on PHP 8.5 with SQLite.
Both jobs must be green before merging. The workflow file requires the
fine-grained PAT to have **Workflows: read and write** when pushed via a token.

## Rollback

Application rollback is a code deploy plus (only if necessary) the matching
migration `down()`. Schema rollbacks that drop columns are destructive; prefer a
forward-fix migration. The dropped compatibility view can be restored by the
`down()` of `2026_11_28_044832_drop_lease_tenants_compatibility_view.php`.

## Operational checks

- List endpoints return the F-23 pagination envelope (`data` array + `meta`/`links`).
- Cross-organization ids return `404` on every surface.
- Stripe is seam-only in v1; no live key is required for tests.
- Default currency is `BDT`; SMS is a config seam, not a live channel.
