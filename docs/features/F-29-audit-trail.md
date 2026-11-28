# F-29 — General audit trail & activity timeline

Confirmation: `complete all remaining features` (2026-11-28). Status: implementing.

Scope: shared append-only `audit_events` table (actor, org, entity, action,
before/after), redaction of secrets/NID, staff and renter timeline endpoints,
retention-based pruning, and model-change recording for expenses, units,
organization renter profiles and payments.
