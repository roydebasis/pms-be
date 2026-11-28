# F-23 — Hardening & release readiness

Confirmation: `proceed with F-23`. Status: implementing.

Scope: drop the `lease_tenants` read-only compatibility view (AD-07), add
release-readiness DB constraints/indexes, make every list endpoint paginated
with one consistent envelope, add query-count/N+1 guards and a cross-org
matrix test, and bring docs/ERD/API docs and the deployment runbook into
parity with the code.

Non-goals: no feature behaviour changes, no new dependencies, no tenant
separation change. Shared-DB row-level isolation remains the shipped model.
