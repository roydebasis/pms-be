# F-00 â€” Module skeleton & shared kernel

## 1. Confirmation

- **Confirmed by:** product owner on 2026-11-25 â€” *"start with: F-00"*.
- **Source card:** [docs/18 Â§4 F-00](../18-feature-release-plan.md#f-00--module-skeleton--shared-kernel).
- **Plan approval:** pending. Implementation must not begin until the plan in
  [F-00-plan.md](F-00-plan.md) is approved with `approved F-00 plan`.
- **Specs finalized 2026-11-27:** the source-document audit
  ([doc 21](../21-source-document-coverage-audit.md)) is closed, all decisions
  accepted, currency defaults set to `BDT`, and Release 6 (F-24â€¦F-30) added to
  [doc 18](../18-feature-release-plan.md). No additional gate remains.

## 2. Goal and user value

Establish the modular-monolith structure (AD-01) and the four-surface API
documentation tooling (AD-03, AD-11) **without changing any runtime behaviour**.
After this feature, every later feature has an unambiguous place to put code and
a generated OpenAPI contract that AI agents (backend and frontend) can verify.

## 3. Normative references

- Requirements: NFR-ARCH, NFR-API (docs 02, 12).
- Decisions: **AD-01** (modular monolith), **AD-03** (four surfaces),
  **AD-08** (four artifacts per feature), **AD-10** (config over literals),
  **AD-11** (API doc tooling â€” resolved to Scramble in this feature).
- Spec sections: doc 12 (technical architecture), doc 18 Â§2/Â§4, doc 19 Â§2/Â§3,
  doc 20 Â§2/Â§5/Â§7.
- Package evidence (verified 2026-11-25): `dedoc/scramble` v0.13.55, MIT,
  PHP `^8.1`, `illuminate/contracts` `^10|^11|^12|^13`; `knuckleswtf/scribe`
  v5.11.0 MIT; `laravel/boost` v2.10 already installed as a dev dependency.

## 4. Scope

### In

1. `app/Modules/` module boundaries: `Identity`, `Organization`, `Tenancy`,
   `Billing`, `Support`, `Platform`, `Expense`, `Reporting` â€” each with a short
   `README.md` declaring ownership and dependency rules. No existing domain
   code is moved.
2. `app/Shared/` kernel: move `ApiResponse` from `App\Support` to `App\Shared`,
   update all imports, and add a `README.md` defining what may live in Shared.
3. Config skeletons: `config/renter.php`, `config/billing.php` and
   `config/localization.php` containing **only** the AD-10/AD-12 policy keys,
   with documented defaults (`BDT` currency, `en` locale, optional VAT, SMS seam).
4. Route files: `routes/v1/api_v1_renter.php`, `routes/v1/api_v1_platform.php`,
   `routes/v1/api_v1_webhooks.php`, registered in `bootstrap/app.php` with the
   four surfaces from AD-03. No routes are added yet.
5. API documentation tooling: add `dedoc/scramble` as a **dev** dependency;
   configure four named APIs (staff/renter/platform/webhooks) with route
   resolvers that do not overlap; export four OpenAPI 3.1 JSON files under
   `docs/api/openapi/`; refresh Laravel Boost's agent skill via
   `php artisan boost:update --discover`.
6. Docs updates: record AD-11 resolution in docs 18 and 20; create
   `docs/features/` and `docs/api/` directories with this spec and the
   conventions stub.

### Out

- Any new endpoint, migration, model, policy, job or notification.
- Moving the existing flat `app/Actions`, `app/Models`, `app/Policies` or
  controllers into modules (deferred to the feature that touches them).
- Platform guard, `platform_admins`, membership pivot (F-01/F-02).
- Resolving D-29â€¦D-41, the `ApiResponse::error()` `errors` default (F-03).
- Changing `ApiResponse` behaviour (only its namespace moves).

## 5. Dependencies

- **Requires released:** none (first feature).
- **Blocks:** F-01, F-02, F-03 and every later feature.

## 6. Data model changes

None. No migrations in this feature.

## 7. API surface

No new endpoints. The four documentation surfaces are established:

| Surface | Prefix | Guard (when routes arrive) | OpenAPI export |
|---------|--------|----------------------------|----------------|
| Staff | `/api/v1` | `auth:sanctum` | `docs/api/openapi/staff.json` |
| Renter | `/api/v1/renter` | `auth:tenant` | `docs/api/openapi/renter.json` |
| Platform | `/api/v1/platform` | `auth:platform` | `docs/api/openapi/platform.json` |
| Webhooks | `/api/v1/webhooks` | signature only | `docs/api/openapi/webhooks.json` |

Documentation UI/JSON routes stay restricted to the `local` environment
(Scramble default). They must not be reachable in `testing` or `production`.

## 8. Behaviour rules

1. R1 â€” The application's observable HTTP behaviour is unchanged: the full
   existing test suite passes before and after.
2. R2 â€” No class outside `App\Shared` may be added to `app/Shared`.
3. R3 â€” `grep -R "App\\Support\\ApiResponse"` returns **zero** matches after the move.
4. R4 â€” Each Scramble API's route resolver excludes the other three prefixes;
   an exported spec contains only its own surface's paths.
5. R5 â€” Config keys are the single source for TTLs/schedules introduced here;
   no feature hard-codes them.
6. R6 â€” Scramble and Boost remain dev-only; production installs do not
   require the doc tooling to boot the API.
7. R7 â€” Every new file follows the project PHP conventions in `AGENTS.md`
   (strict types where the file already uses them, explicit return types,
   curly braces, no empty zero-argument constructors).

## 9. Test matrix

| Bucket | Coverage |
|--------|----------|
| Happy path | Existing 16 tests / 34 assertions remain green |
| Structure convention | `tests/Feature/ProjectStructureTest.php`: module README files exist; `App\Shared\ApiResponse` is autoloadable; `App\Support\ApiResponse` is gone; config keys resolve |
| Contract | `php artisan scramble:export --api=<each>` produces four parseable JSON files with `openapi: 3.1.0`; no path from another surface appears in a given file |
| Environment isolation | `/docs/api` and `/docs/api.json` are not reachable in the `testing` environment |
| Tooling verification | `php artisan scramble:analyze --fail-on-unknown` runs without unknown schemas (empty doc is acceptable at this stage) |
| Regression | D-25â€¦D-28 regression tests remain green |
| Formatting | `vendor/bin/pint --dirty --format agent` clean |

## 10. Configuration

### `config/renter.php`

| Key | Default | Purpose |
|-----|---------|---------|
| `invitation_ttl_days` | `7` | Invitation expiry (DQ-31) |
| `invitation_max_attempts` | `5` | Token validation throttle |
| `access_grace_days` | `30` | Post-move-out read window (doc 15 Â§10) |
| `documents.signed_url_ttl_minutes` | `10` | Signed document URL TTL |
| `audit.retention_days` | `365` | Audit log retention |

### `config/billing.php`

| Key | Default | Purpose |
|-----|---------|---------|
| `invoice.day_of_month` | `1` | Org-level generation schedule (DQ-07) |
| `invoice.time` | `09:00` | Generation time in org timezone |
| `invoice.max_attempts` | `3` | Delivery attempts (DQ-44) |
| `invoice.retry_minutes` | `[15, 60]` | Retry backoff (DQ-44) |
| `increment.proposal_lead_days` | `7` | Early proposal notice (DQ-43) |

### `config/localization.php` (AD-12, added 2026-11-27)

| Key | Default | Purpose |
|-----|---------|---------|
| `currency` | `BDT` | Default ISO 4217 currency for money fields/examples |
| `currency_per_org` | `true` | Allow an org-level override; never mix currencies in one balance |
| `locale` | `en` | Default UI locale |
| `date_format` | `d M Y` | UI date display; API stays ISO-8601 |
| `vat.enabled` | `false` | Optional VAT/tax lines on invoices |
| `vat.rate` | `0` | Default VAT percentage |
| `sms.enabled` | `false` | Channel seam only; no gateway dependency |

## 11. Exit criteria

Copied verbatim from doc 18 F-00: *full suite green, Pint clean, autoload
regenerated, doc README map updated.* Plus the feature-specific criteria:
four OpenAPI exports exist, Scramble/Boost integration verified, no runtime
behaviour change.

## 12. Frontend handoff

No endpoints are introduced by F-00. Handoff for this feature is the
**contract infrastructure**: four OpenAPI files under `docs/api/openapi/`,
the conventions in [doc 20](../20-api-documentation-contract.md), and the rule
that each later feature adds its endpoint docs to the matching file.
