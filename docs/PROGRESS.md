# Zoniq — Living Progress Tracker

> **Last updated:** 2026-12-01
> **Owner:** orchestrator agent; updated at every feature step 8/9 of
> [doc 19](19-agentic-delivery-workflow.md#3-the-per-feature-loop).
> This is the single status file agents should read before starting work.

---

## 1. Current phase

**F-38 released — date-boundary lease visibility and deterministic rent test (CI restored green).**

- Spec suite: docs 01–22 complete; source-document audit closed.
- Decisions: DQ-01…45, AD-01…AD-19, and all audit decisions accepted.
- F-00…F-21 implemented and reviewed `APPROVED` on 2026-11-27;
  F-22…F-31 on 2026-11-28; F-32…F-36 on 2026-11-29; F-37 on 2026-11-30;
  F-38 on 2026-12-01.
- No feature is currently planned. New backend work requires a new product decision.

---

## 2. Feature status

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F-00 | Module skeleton & shared kernel | **Released 2026-11-27** | 8 module READMEs, `App\Shared\ApiResponse`, 3 config files, 4 route files, Scramble/OpenAPI, 5 new tests |
| F-01 | Platform identity & explicit abilities | **Released 2026-11-27** | `platform_admins`, `support_grants`, platform guard, explicit abilities, `/platform/me`, Gate bypass removed, 9 new tests |
| F-02 | Staff multi-company / active org | **Released 2026-11-27** | `organization_user`, `TenantContext`, per-token active org, activate endpoint, job context; 6 new tests |
| F-03 | Foundation hardening & CI baseline | **Released 2026-11-27** | Defects D-29…D-35, integrity guards D-36…D-41, 5 factories, 5 policies, CI; 10 new tests |
| F-04 | Organization & plan metadata | **Released 2026-11-27** | Metadata-only projections, plans CRUD, grant-scoped agents; 5 new tests |
| F-05 | Property / Unit / Lease management | **Released 2026-11-27** | CRUD, requests, resources, policies, tenant attachment; 6 new tests |
| F-06 | Staff users & custom roles | **Released 2026-11-27** | Staff CRUD, owner/manager/accountant templates, 3 bundles; 6 new tests |
| F-07 | `lease_renters` cutover & backfill | **Released 2026-11-27** | Backfill + read-only view, no dual writes |
| F-08 | Occupants & guarantors | **Released 2026-11-27** | Nested CRUD, encrypted IDs, audit events |
| F-09 | Renter access control (policy + scope) | **Released 2026-11-27** | Parity-tested predicate + query scope |
| F-10 | Renter invitations | **Released 2026-11-27** | Hashed tokens, resend/cancel/expiry, uniform response |
| F-11 | Registration / verification / association | **Released 2026-11-27** | `auth:tenant`, signed verification, atomic accept/decline |
| F-12 | Rent charges & proration | **Released 2026-11-27** | Duplicate guard, scheduler, manual charge |
| F-13 | Manual / partial payments | **Released 2026-11-27** | Allocation, refunds, dual payer |
| F-14 | Stripe intent & webhook | **Released 2026-11-27** | Gateway contract + signature verification |
| F-15 | Rent increment proposals | **Released 2026-11-27** | Lead days + backdated clamp |
| F-16 | Invoice PDF & scheduled delivery | **Released 2026-11-27** | PDF, retry policy, admin alerts, resend |
| F-17 | Dashboard & My Rentals | **Released 2026-11-27** | Scoped metrics + lease list |
| F-18 | Rent & payment history | **Released 2026-11-27** | Ledger + payments |
| F-19 | Lease documents | **Released 2026-11-27** | Signed URLs + access log |
| F-20 | Maintenance (staff + renter) | **Released 2026-11-27** | CRUD/comments + SLA |
| F-21 | Support staff & grants | **Released 2026-11-27** | Grant CRUD/revoke, scoped visibility, expiry audit |
| F-22 | Notification centre & reminders | **Released 2026-11-28** | Staff/renter centres + scheduled reminders |
| F-23 | Hardening & release readiness | **Released 2026-11-28** | View dropped, pagination envelope, indexes, query-count + cross-org tests, docs/ERD/runbook |
| F-24 | Expense management | **Released 2026-11-28** | CRUD, categories, private receipts, scoped audit |
| F-25 | Reports & exports | **Released 2026-11-28** | Three aggregates + CSV/XLSX with permission gates |
| F-26 | Unit types, floor, vacancy | **Released 2026-11-28** | Type/floor columns, duration, vacant endpoint, audit |
| F-27 | Payment methods & proof | **Released 2026-11-28** | Config catalogue, reference, signed proof with recheck |
| F-28 | Document categories & tenant NID | **Released 2026-11-28** | Categories, hidden NID, scoped docs, rechecked URLs |
| F-29 | General audit & timeline | **Released 2026-11-28** | Append-only events, redaction, staff/renter timelines, pruning |
| F-30 | Localization & BD defaults | **Released 2026-11-28** | BDT default, per-org override, VAT, ISO dates, currency-safe balances |
| F-31 | SSLCommerz gateway | **Released 2026-11-28** | Hosted sessions, IPN + validation, reconciliation, refunds |
| F-32 | Occupant identity document | **Released 2026-11-29** | One optional PDF/image per occupant, private disk, signed URLs, audited access; 10 new tests |
| F-33 | Lease document checklist | **Released 2026-11-29** | Config-driven typed catalogue with visibility, many files per lease, staff/renter signed access, advisory checklist; 10 new tests |
| F-34 | Avatars and logos | **Released 2026-11-29** | Private 1:1 image slots + signed URLs for users, tenants, organizations and platform admins; 18 new tests |
| F-35 | Shared private upload helper | **Released 2026-11-29** | `PrivateUpload` primitive across twelve controllers; zero OpenAPI diff; 4 new tests |
| F-36 | Staff dashboard summary | **Released 2026-11-29** | `GET /dashboard/summary` with org-scoped KPIs and permission-gated sections; 8 new tests |
| F-37 | Renter and platform login | **Released 2026-11-30** | `POST /renter/auth/login` and `/platform/auth/login`; uniform 401, throttled, token rotation; 14 new tests |
| F-38 | Date-boundary visibility and test determinism | **Released 2026-12-01** | `LeaseVisibility` calendar-date + org-scope parity; frozen-clock proration tests; 2 new tests |

**Excluded from scope:** smart/fuzzy payment matching, predictive vacancy
insights (product owner, 2026-11-27).

---

## 3. Decisions log

| Group | Status | Where |
|-------|--------|-------|
| DQ-01…DQ-45 | All accepted/resolved | doc 13, doc 15 §14, doc 17 §12 |
| AD-01…AD-19 | All accepted | doc 18 §2 |
| AD-17 Avatars/logos | 1:1 nullable private-disk path columns + signed URLs; no public disk | F-34 |
| AD-18 Upload helper | Shared private-upload helper as separate hardening feature after F-34 | post-F-34 |
| AD-19 Lease documents | Central `documents` table, typed catalogue + visibility, storage/access only, advisory activation | F-33 |
| AD-16 Auth tooling | Sanctum retained; no Passport/refresh tokens in v1 | docs 06 §1 |
| AD-15 Tenancy roadmap | Shared DB now; `TenantContext` in F-02; future PostgreSQL RLS / hybrid dedicated DBs; no blanket DB-per-tenant | docs 05 §9, 12 §1 |
| AD-11 API tooling | Scramble (free MIT) + Boost | doc 20 §7 |
| AD-12 Localization | BDT default, per-org override, VAT/SMS seam | doc 18 §2, doc 21 §4 |
| Source audit decisions | All accepted; advanced items removed | doc 21 §4 |

---

## 4. Completed work (historical)

| Date | Work | Verification |
|------|------|--------------|
| 2026-11-24 | Specs docs 01–17 written; DQ-01…45 accepted | Docs |
| 2026-11-24 | Laravel Boost added to `composer.json`/`composer.lock` | Composer |
| 2026-11-24 | D-25, D-26, D-27, D-28 fixed with regression tests | 5 tests green |
| 2026-11-24 | Phase 1 `organization_renters` migration/model/enum/factory/policy/controller/routes/tests | 9 tests green |
| 2026-11-24 | Full suite run | 16 tests, 34 assertions, all passing |
| 2026-11-25 | Architecture comparison; modular monolith accepted | Docs 18–20 |
| 2026-11-25 | AD-11 Scramble selected; F-00 spec + plan authored | Docs 20, `features/F-00-*` |
| 2026-11-26 | Source document audited | doc 21 |
| 2026-11-27 | Specs finalized: BDT defaults, Release 6, audit decisions accepted; two advanced items removed from scope | docs 01/04/09/15/16/17/18/20/21 |
| 2026-11-27 | F-00 implemented: shared kernel, 8 modules, 3 config files, 4 route files, Scramble/OpenAPI, 5 new tests | 21 tests / 54 assertions green; Pint clean; review `APPROVED` |

---

## 5. Outstanding actions

1. No feature is currently planned; new backend work requires a product decision.
2. F-03 owns the 10 historical Scramble `UnknownType` diagnostics recorded in
   [F-00-review.md](features/F-00-review.md) (non-blocking).
3. Regenerate OpenAPI exports (`composer docs:api`) whenever routes/contracts change;
   generation requires a migrated database.

---

## 6. Verification state

| Check | State |
|-------|-------|
| `php artisan test --compact` | 210 passed / 900 assertions (2026-12-01) |
| `vendor/bin/pint --test` | Green repo-wide (pint.json excludes generated dirs) |
| `php artisan route:clear` / `config:clear` | Done 2026-11-27 |
| `composer docs:api` / Scramble exports | Four files generated under `docs/api/openapi/` |
| `php artisan scramble:analyze --api=renter/platform/webhooks --fail-on-unknown` | No errors (empty docs expected) |
| Default staff surface analyze | 10 pre-existing `UnknownType` diagnostics; owned by F-03 |

---

## 7. Change log

| Date | Change |
|------|--------|
| 2026-11-27 | Tracker created at finalization of specs; F-00 still awaiting approval |
| 2026-11-27 | F-00 released; tracker updated with test/Pint/OpenAPI results and two Minor findings |
| 2026-11-27 | AD-15 accepted: shared now / tenant separation later via `TenantContext`; F-01/F-02 cards updated before implementation |
| 2026-11-27 | F-01 released: platform identity, guard, abilities, `/platform/me`; Gate bypass removed; 30 tests / 72 assertions green |
| 2026-11-27 | F-02 released: memberships, `TenantContext`, per-token active org, activate endpoint; 36 tests / 87 assertions green |
| 2026-11-27 | F-03 released: hardening, factories/policies, CI, repo-wide Pint baseline; 46 tests / 110 assertions green |
| 2026-11-27 | F-04 released: platform metadata + plans CRUD; 51 tests / 132 assertions green |
| 2026-11-27 | F-05 released: property/unit/lease CRUD, policies and resources; 57 tests / 169 assertions green |
| 2026-11-27 | F-06 released: staff CRUD and role bundles; 63 tests / 202 assertions green |
| 2026-11-27 | F-07 released: `lease_renters` cutover + view; 65 tests / 212 assertions green |
| 2026-11-27 | F-08 released: occupants/guarantors + audit; 68 tests / 233 assertions green |
| 2026-11-27 | F-09 released: renter access predicate + scope; 77 tests / 253 assertions green |
| 2026-11-27 | F-10 released: staff invitations + expiry command; 82 tests / 275 assertions green |
| 2026-11-27 | F-11 released: renter auth/verification/association; 85 tests / 293 assertions green |
| 2026-11-27 | F-12 released: charge generation/manual charges; 89 tests / 301 assertions green |
| 2026-11-27 | F-13 released: payment allocation/refunds; 92 tests / 312 assertions green |
| 2026-11-27 | F-14 released: Stripe intent + webhook; 94 tests / 319 assertions green |
| 2026-11-27 | F-15 released: increment lead days + clamp; 97 tests / 325 assertions green |
| 2026-11-27 | F-16 released: invoice PDF/delivery/retry; 100 tests / 336 assertions green |
| 2026-11-27 | F-17…F-20 released: renter portal, documents, maintenance; 104 tests / 355 assertions green |
| 2026-11-27 | F-21 released: support grants + expiry audit; 107 tests / 366 assertions green |
| 2026-11-28 | F-22 released: notification centre + reminders; 110 tests / 377 assertions green |
| 2026-11-28 | F-23 released: hardening & release readiness; 113 tests / 393 assertions green |
| 2026-11-28 | F-24…F-27 released: expenses, reports/exports, vacancy, payment proof; 125 tests / 479 assertions green |
| 2026-11-28 | F-28…F-30 released: document categories/NID, audit trail, localization; 136 tests / 538 assertions green |
| 2026-11-28 | F-31 released: SSLCommerz gateway + refunds; 144 tests / 585 assertions green |
| 2026-11-28 | Fixed MySQL migration syntax: removed `after()` from two `CREATE TABLE` migrations (SQLite had masked it) |
| 2026-11-28 | OpenAPI follow-up: bearer security, typed list arrays and real error envelope on all four specs |
| 2026-11-29 | F-32 released: occupant identity document upload; 154 tests / 630 assertions green |
| 2026-11-29 | Node toolchain and unused PHP packages removed; docs/`.gitignore` aligned; OpenAPI server URLs pinned |
| 2026-11-29 | F-33 released: typed lease-document checklist; 164 tests / 694 assertions green |
| 2026-11-29 | F-34 released: private avatars/logos with signed URLs; 182 tests / 770 assertions green |
| 2026-11-29 | F-35 released: shared private upload helper; 186 tests / 785 assertions green; OpenAPI unchanged |
| 2026-11-29 | F-36 released: staff dashboard summary endpoint; 194 tests / 834 assertions green |
| 2026-11-30 | F-37 released: renter and platform login endpoints; 208 tests / 890 assertions green |
| 2026-12-01 | F-38 released: date-boundary visibility and deterministic rent tests; 210 tests / 900 assertions green |
