# F-04 — Organization & plan metadata surface

## 1. Confirmation

- **Confirmed by:** product owner — `proceed with F-04` (2026-11-27).
- **Source card:** [docs/18 §4 F-04](../18-feature-release-plan.md#f-04--organization--plan-metadata-surface).

## 2. Goal

Give platform admins a read-only view of organization and plan metadata through
`/api/v1/platform/*`, with no access to leases, payments, charges, renter
profiles or other tenant operational data (AD-05).

## 3. Scope

**In:** `plans` table/model/factory/seeder, optional `organizations.plan_id`,
`OrganizationMetadata` and `PlanMetadata` read models in the Platform module,
`GET /platform/organizations`, `GET /platform/organizations/{organization}`,
`GET /platform/plans`, `GET /platform/plans/{plan}`, plan create/update/delete,
ability middleware, admin/lead/agent grant scoping, tests and API docs.

**Out:** platform support workflows (F-21), plan checkout/billing automation,
renter portal changes.

## 4. Behaviour rules

1. Platform responses contain only whitelisted metadata keys.
2. Admin/lead see all organizations; agents see only organizations with an
   active, unrevoked support grant.
3. An agent requesting a non-granted organization gets 404.
4. Plan reads require `platform.plans.view`; writes require `platform.plans.manage`.
5. No platform controller receives or serializes a lease, payment, charge or
   renter profile model.
6. Money in plan metadata uses `BDT` with two decimals (AD-12).

## 5. Test matrix

Whitelisted response keys; role/grant visibility matrix; foreign org 404;
cross-surface token rejection; plan CRUD ability matrix; no operational data in
responses; OpenAPI path inventory.
