# F-10 — Renter invitations (staff side)

Confirmation: batch `proceed till f-10`. Status: implementing.

Deliverables: `renter_invitations` table, hashed single-use tokens, state
machine (pending → accepted/declined/expired/cancelled), staff create/resend/
cancel endpoints with uniform existence-safe responses, org-scoped profiles,
audit events, expiry command/schedule, rate-limit-ready token lookup, tests and
API docs. Renter-side accept/decline and registration are F-11.
