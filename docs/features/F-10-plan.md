# F-10 — Implementation plan

1. Migration + `RenterInvitationType` enum + model/factory.
2. `InviteRenterAction` with hashed token, internal existence check, profile
   find/create, audit event, transaction.
3. Controller/requests/resource/routes for create/resend/cancel.
4. `ExpireRenterInvitations` command + schedule.
5. Tests: `tests/Feature/RenterInvitationTest.php`.
6. Docs: `docs/api/F-10-invitations.md`, docs 04/13/17, review, tracker.

Security: no enumeration in responses; raw token never stored/logged; only hash
in DB; accepts only `pending`, unexpired invitations (enforced in F-11).
