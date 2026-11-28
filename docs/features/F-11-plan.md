# F-11 â€” Implementation plan

1. `config/auth.php`: `tenant` guard uses Sanctum driver with `tenants` provider.
2. Renter routes in `routes/v1/api_v1_renter.php` under `auth:tenant` (public
   register/verify routes exempt).
3. FormRequests + controller `Renter/AuthController`, `Renter/InvitationController`.
4. `AssociateRenterAction` transactional link; verification enforcement.
5. Audit events and resources.
6. Tests: `tests/Feature/RenterAssociationTest.php`.
7. Docs: `docs/api/F-11-renter-auth.md`, tracker.

Risks: guard change verified by real-token tests; concurrency guarded by row
locks and conditional status updates.
