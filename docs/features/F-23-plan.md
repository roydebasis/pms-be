# F-23 — Implementation plan

1. Migration: drop `lease_tenants` compatibility view; keep `lease_tenants_legacy` data.
2. Migration: add missing indexes/constraints for measured query patterns.
3. `ApiResponse::paginated()` — flat `data` + top-level `meta`/`links`.
4. Convert every list endpoint to `paginate(20)` and the shared envelope.
5. `Model::preventLazyLoading()` outside production; query-count and cross-org matrix tests.
6. Update ERD, docs 01–17, API docs, release plan/PROGRESS, deployment runbook.
7. Full suite + Pint + OpenAPI regeneration + CI verification.
