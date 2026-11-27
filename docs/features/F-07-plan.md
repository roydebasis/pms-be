# F-07 — Implementation plan

Status: implementing under batch confirmation through F-10.

1. Enums + `LeaseRenter` model/factory.
2. Migrations: create `lease_renters`; rename legacy pivot, backfill, create view.
3. Update `Lease::attachTenant()` and add `renters()` relation.
4. `OrganizationRenter::leaseRenters()` relation.
5. Feature test `tests/Feature/LeaseRentersCutoverTest.php`.
6. Docs 04/13/17 + review + tracker.

Risks: view compatibility on SQLite (verified with `CREATE VIEW`), down migration
restores legacy table; no dual writes.
