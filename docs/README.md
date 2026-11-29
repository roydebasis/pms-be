# Zoniq — Specification Documentation

> **Status: F-00…F-35 implemented and released — no planned features remain.**
> This suite began as a specification derived from `zoniq_erd.html` and the
> Laravel scaffold. It is now kept in parity with the implementation; residual
> ERD/code discrepancies remain recorded in
> [13-gaps-and-open-questions.md](13-gaps-and-open-questions.md).
>
> **Specifications finalized 2026-11-27; release readiness completed 2026-11-28.**
> [Doc 18](18-feature-release-plan.md) is the master delivery plan: features are
> built one at a time, each behind an explicit user confirmation gate, following
> [doc 19](19-agentic-delivery-workflow.md). Frontend work consumes
> [doc 20](20-api-documentation-contract.md) plus `docs/api/*`.
> Current status is tracked in [PROGRESS.md](PROGRESS.md).

## 1. Purpose

Zoniq is a multi-tenant, multi-company **property management SaaS**. The system
must let a tenant (in the product sense: a property-management *company* / landlord
account) manage:

- multiple **companies / organizations** under one login,
- multiple **properties** under each company,
- multiple **units** under each property,
- the **users** who work for the company (staff, managers, landlords),
- **leases** and their **tenants** (renters),
- **rent**, **invoices / rent charges**, **rent revisions and increments**,
- **online and manual payments**, including **partial payments**,
- **maintenance requests** and their lifecycle.

This suite is the *specification* for the system: what it is, what it must do,
what data it stores, what rules it enforces, what the API looks like, and what
is still missing.

## 2. Document map

| # | Document | What it covers |
|---|----------|----------------|
| 00 | [README.md](README.md) | This index, reading guide, conventions |
| 01 | [01-vision-and-scope.md](01-vision-and-scope.md) | Product vision, personas, goals / non-goals, tenancy model, glossary |
| 02 | [02-requirements.md](02-requirements.md) | Functional + non-functional requirements, user stories, acceptance criteria |
| 03 | [03-domain-model.md](03-domain-model.md) | Entities, relationships, aggregate boundaries, domain rules, ERD |
| 04 | [04-database-schema.md](04-database-schema.md) | Every table, column, type, index, FK and cascade behaviour |
| 05 | [05-multi-tenancy.md](05-multi-tenancy.md) | Organization row-level isolation, scoping mechanism, jobs |
| 06 | [06-authentication-and-authorization.md](06-authentication-and-authorization.md) | Guards, providers, Sanctum, roles, permissions, policies |
| 07 | [07-api-specification.md](07-api-specification.md) | Base URL, envelope, error codes, every endpoint, examples |
| 08 | [08-rent-and-invoicing.md](08-rent-and-invoicing.md) | Rent history, charge generation / proration, increments workflow |
| 09 | [09-payments.md](09-payments.md) | Online (Stripe) and manual payments, partial payments, states |
| 10 | [10-maintenance.md](10-maintenance.md) | Maintenance requests, SLA, assignment, comments, attachments |
| 11 | [11-notifications.md](11-notifications.md) | Notification events, channels, templates, planned reminders |
| 12 | [12-technical-architecture.md](12-technical-architecture.md) | Stack, layers, conventions, jobs/schedule, error handling, config |
| 13 | [13-gaps-and-open-questions.md](13-gaps-and-open-questions.md) | ERD ↔ code discrepancies, stubs, known defects, decisions needed |
| 14 | [14-roadmap-and-testing.md](14-roadmap-and-testing.md) | Phased build order, testing strategy, definition of done |
| 15 | [15-renter-self-service-feature-spec.md](15-renter-self-service-feature-spec.md) | Renter self-service portal: features, user stories, authorization model, balance formulas, retention (global `tenants` identity + org profiles) |
| 16 | [16-renter-portal-api-and-data-contract.md](16-renter-portal-api-and-data-contract.md) | Renter/staff API surface, envelopes, error codes, JSON examples, confirmed data-model deltas, negative-test matrix, traceability |
| 17 | [17-renter-architecture-assessment-and-plan.md](17-renter-architecture-assessment-and-plan.md) | Renter subsystem alignment verdict, target architecture, registration/association workflows, lifecycle, NFRs/tests, 8-phase plan, acceptance traceability, decisions DQ-29…DQ-42 (accepted) |
| 18 | [18-feature-release-plan.md](18-feature-release-plan.md) | **Master delivery plan**: AD-01…AD-19, eight releases R0…R7, 36 feature cards F-00…F-35 with scope, exit criteria and confirmation gates |
| 19 | [19-agentic-delivery-workflow.md](19-agentic-delivery-workflow.md) | AI-assisted feature loop: roles, artifact templates, test taxonomy, code-review rubric, definition of done, stop rules |
| 20 | [20-api-documentation-contract.md](20-api-documentation-contract.md) | Frontend-facing API contract: four surfaces, envelope/errors, endpoint template, conventions, Scramble as the OpenAPI generator (AD-11 resolved) |
| — | [`features/`](features/) | One spec + plan + review per feature; [F-00 spec](features/F-00-module-skeleton.md) and [F-00 plan](features/F-00-plan.md) are first |
| — | [`api/`](api/) | Agent-readable conventions plus generated OpenAPI 3.1 specs under `api/openapi/` |
| 21 | [21-source-document-coverage-audit.md](21-source-document-coverage-audit.md) | Finalized audit of the product owner's summary doc; 30 covered / 12 partial / 19 planned / 1 deferred / 2 excluded; all decisions accepted |
| 22 | [22-deployment-runbook.md](22-deployment-runbook.md) | Environment requirements, first install, releases, queue/scheduler, CI and rollback |
| — | [PROGRESS.md](PROGRESS.md) | **Living progress tracker** — current phase, F-00…F-35 status, decision log, completed work, next actions |

## 3. Sources of truth

1. **`zoniq_erd.html`** — the conceptual entity-relationship model requested by
   the product owner. Rendered with Mermaid; the entity/relationship block is
   reproduced and expanded in [03-domain-model.md](03-domain-model.md).
2. **The Laravel application itself** — migrations, Eloquent models, actions,
   jobs, policies, controllers, routes, config and seeders. The authoritative
   *implemented* schema is in [04-database-schema.md](04-database-schema.md).
3. **`README.md`** — project notes and intended behaviour (Stripe/SSLCommerz
   webhooks, the separate Vue SPA in `pms-fe`, scheduled jobs). Intentions not
   yet implemented are labelled as such.

When sources conflict, this suite does **not** silently pick one: it documents
the implementation, documents the conceptual model, and lists the conflict in
document 13 for a product decision.

## 4. Conventions used in this suite

- **Must / Should / May** are used in the RFC-2119 sense (must = mandatory,
  should = recommended, may = optional).
- **Implemented** — code exists and is wired up.
- **Stub** — a class/file exists but has no behaviour (e.g. a generated
  controller with no actions).
- **Planned** — described in README / requirements but not yet built.
- **ERD-only** — present in `zoniq_erd.html` but not (yet) in the code.
- **Code-only** — present in the code but not drawn in `zoniq_erd.html`.
- Requirement IDs are stable (`FR-…`, `NFR-…`, `BR-…`) so they can be referenced
  from tests and tickets later.
- All money values are decimal with two fraction digits; currency defaults to
  `BDT` on payments.

## 5. Quick facts

| Item | Value |
|------|-------|
| Application name | Zoniq (backend repository `pms-be`) |
| Backend | Laravel 13 (verified 13.30.1), PHP 8.5 |
| API | JSON API v1: staff `/api/v1`, renter `/api/v1/renter`, platform `/api/v1/platform`, webhooks `/api/v1/webhooks` |
| Primary DB | MySQL 8+ (PostgreSQL 14+ also stated as supported) |
| Cache / queue / session | Queue: Redis; cache and sessions: database driver |
| Auth model | `User` (staff), `Tenant` (renter) and `PlatformAdmin` on separate guards; bearer tokens |
| Multi-tenancy | Single database, row-level `organization_id` isolation |
| Authorization | Spatie roles (org-scoped) + per-model policies + explicit `platform.*` abilities (no Gate bypass) |
| Payments | Stripe PaymentIntents and SSLCommerz (IPN + validation, reconciliation, refunds) + manual methods |
| Frontend | Separate Vue SPA (`pms-fe`) using bearer tokens; no Node/asset build in this repo |
| Tests | Pest — 186 tests / 785 assertions green (2026-11-29) |
