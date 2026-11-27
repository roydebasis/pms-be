# F-10 — Code review record

Status: implemented under batch confirmation through F-10. Verdict: APPROVED.

No Blocker/Major findings. Tokens are hashed with SHA-256 and raw values appear
only in the staff response (no mailer in v1). Existence checks are private and
the response text is uniform. Audit events are appended for create/resend/cancel/expire.

## Verification
- `tests/Feature/RenterInvitationTest.php`: 5 tests, 22 assertions, passing.
- Full suite: 82 tests, 275 assertions, passing; Pint green.
- Scheduled command `renter:expire-invitations` hourly in `routes/console.php`.
- No global renter directory endpoint (`GET /api/v1/renters` → 404).

Invariant checks: isolation, guard separation, client-id authority, no
enumeration, idempotency, envelope, artifacts and green baseline all pass.
Acceptance/decline flows remain F-11.
