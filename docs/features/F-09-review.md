# F-09 — Code review record

Status: implemented under batch confirmation through F-10. Verdict: APPROVED.

Deliverables: `RenterLeaseAccess` (single-record predicate) and `LeaseVisibility`
(query scope) share the same derivation, plus `RenterLeasePolicy`. Detail/list
parity and all denial cases are tested. No behavioural defect found; test helper
needed to set the non-fillable `tenant_id` explicitly.

## Verification
- `tests/Feature/RenterAccessControlTest.php`: 9 tests, 20 assertions, passing.
- Full suite re-run after F-10.
- AD-04 satisfied: one authorization source for detail and list paths.
