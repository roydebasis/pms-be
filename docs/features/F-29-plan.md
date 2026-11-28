# F-29 — Implementation plan

1. Migration + `AuditEvent` model (append-only enforcement).
2. `AuditRecorder` with recursive secret/NID redaction and model hooks.
3. Staff + renter timeline endpoints with org isolation.
4. `audit:prune` command using `renter.audit.retention_days`, scheduled daily.
5. `tests/Feature/AuditTrailTest.php`; API docs; review.
