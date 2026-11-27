# F-05 — Property, Unit & Lease management

## 1. Confirmation

- **Confirmed by:** product owner — `proceed with F-05` (2026-11-27).
- **Source card:** [docs/18 §4 F-05](../18-feature-release-plan.md#f-05--property--unit--lease-management).

## 2. Goal

Replace the empty Property/Unit/Lease controllers with scoped CRUD endpoints,
FormRequests, policies and documented resources. Renter attachment still uses
the legacy `lease_tenants` pivot via `Lease::attachTenant()` until F-07.

## 3. Scope

**In:** Property CRUD, shallow nested Unit CRUD, Lease CRUD + terminate,
FormRequests, API Resources with whitelisted fields, policy hardening
(membership + Spatie permission), tests and API docs.

**Out:** `lease_renters` semantics (F-07), billing (F-12…F-16), platform surface
(F-04).

## 4. Behaviour rules

1. All records are scoped by the resolved `TenantContext`; foreign ids → 404.
2. `organization_id` is derived from context (property), or from the parent
   unit/property (unit/lease); clients never supply it as authority.
3. Policies require both active membership and the relevant Spatie permission.
4. Lease creation is transactional and attaches `tenants[]` through
   `Lease::attachTenant()` so the one-primary rule holds (D-36).
5. Responses use `ApiResponse` plus explicit API Resources.
6. Delete of a lease with charges/payments is blocked by the F-03 guard.

## 5. Test matrix

Happy-path CRUD for all three resources; validation failures; cross-org 404;
permission denial; nested unit ownership; lease terminate; duplicate primary
rejection; envelope/resource shape; OpenAPI path inventory.
