# F-23 — Code review record

Verdict: APPROVED.

Removed the `lease_tenants` compatibility view (AD-07) after moving the
`Tenant ↔ Lease` pivot relations to `lease_renters` and adding/backfilling
`lease_renters.tenant_id`. Added indexes for audit dedupe lookups and a
guarantor-email uniqueness rule. Unified all list endpoints on one paginated
envelope (`data` array + top-level `meta`/`links`), fixed the renter-dashboard
N+1 with aggregated counts, and enabled lazy-loading prevention outside
production.

Verification: 3 hardening tests / 15 assertions; full suite 113 tests /
393 assertions; Pint green; OpenAPI regenerated. Cross-organization ids stay
404 on read, update, delete and action routes. No Blocker/Major findings.
