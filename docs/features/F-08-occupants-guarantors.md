# F-08 — Occupants & guarantors

Confirmation: batch `proceed till f-10`. Status: implementing.

Scope: `lease_occupants` (information-only, no account), `lease_guarantors`
(separate relationship, portal access off), `renter_audit_logs` (append-only),
models/factories/policies/controllers/requests/resources, staff nested API,
encrypted identity documents via a dedicated endpoint, tests and docs.

Rules: occupants are not tenants; no `tenants` row, invitation or portal access;
PII restricted to org staff and the submitting renter; audit on every mutation;
identity document numbers never appear in normal list/show responses.
