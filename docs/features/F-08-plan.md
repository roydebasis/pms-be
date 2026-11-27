# F-08 — Implementation plan

1. Migrations: `lease_occupants`, `lease_guarantors`, `renter_audit_logs`.
2. Models/factories: Occupant, Guarantor, RenterAuditLog; enums for document type.
3. Policies: Occupant, Guarantor (active org + permission).
4. Requests/resources: nested occupant/guarantor CRUD + document upload.
5. Controllers: `OccupantController`, `GuarantorController` under `Api/V1`.
6. Tests: `tests/Feature/OccupantsGuarantorsTest.php`.
7. Docs: `docs/api/F-08-participants.md`, docs 04/17, review, tracker.

Risks: sensitive PII handled by `encrypted` cast and resource whitelists;
audit uses model events; no portal access created.
