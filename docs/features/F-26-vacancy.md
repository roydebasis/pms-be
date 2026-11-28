# F-26 — Unit types, floor & vacancy tracking

Confirmation: `proceed with F-24 through F-27` (2026-11-28). Status: implementing.

Scope: `units.type` enum (`flat`/`shop`/`office`/`other`), nullable `floor`,
`vacant_since` with lifecycle handling, vacancy-duration calculation, a
vacant-unit listing endpoint, status-change audit events and API docs.
