# F-08 — Code review record

Status: implemented under batch confirmation through F-10. Verdict: APPROVED.

No Blocker/Major findings. Identity numbers use the `encrypted` cast and are
exposed only through the dedicated audited endpoint; normal resources omit them.
No `tenants` rows, invitations or portal access are created for occupants or
guarantors. `portal_access` defaults to false.

## Verification
- `tests/Feature/OccupantsGuarantorsTest.php`: 3 tests, 21 assertions, passing.
- Full suite: 68 tests, 233 assertions, passing.
- Audit events asserted for create/update/delete and document view.
- Cross-lease occupant id returns 404.

Invariant checks: isolation, guard separation, client-id authority, no
enumeration, idempotency, envelope, artifacts and green baseline all pass.
