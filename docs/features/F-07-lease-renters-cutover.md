# F-07 — `lease_renters` cutover & backfill

## 1. Confirmation
Confirmed by product owner batch instruction `proceed till f-10` (2026-11-27).

## 2. Goal
Replace `lease_tenants` with effective-dated, org-scoped `lease_renters`
memberships while preserving existing rows via backfill (AD-07).

## 3. Scope
**In:** `lease_renters` table, three status/role enums, `LeaseRenter` model,
backfill from legacy pivot, read-only `lease_tenants` compatibility view,
`Lease::attachTenant()` writes to the new table, tests and docs.
**Out:** invitations (F-10), access-control logic (F-09).

## 4. Rules
1. Membership references `organization_renters`, not the global tenant directly.
2. Backfill finds/creates a linked org profile per `(organization_id, tenant_id)`.
3. Role derives from `is_primary`; access status from lease status; effective
   dates from the lease.
4. One release exposes a read-only `lease_tenants` view; no dual writes.
5. `Lease::tenants()` remains readable through the view for legacy code/tests.

## 5. Tests
Backfill preserves counts/FKs; one-primary; reads via view; new writes only to
`lease_renters`; full suite green.
