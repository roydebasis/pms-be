# F-11 — Registration, verification, association, accept/decline

Confirmation: batch `proceed till f-15` (2026-11-27). Status: implementing.

Deliverables: `auth:tenant` renter API surface, Workflow A (token → verify email
→ create global account → associate), Workflow B (authenticate → explicit
accept/decline), atomic association transaction, audit events, tenant token
issuance, OpenAPI and tests.

Rules: never associate on unverified email; never reveal account existence;
token is not an auth credential; one profile per org per tenant; declining
leaves no membership.
