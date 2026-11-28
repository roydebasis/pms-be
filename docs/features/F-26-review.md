# F-26 — Code review record

Verdict: APPROVED.

Added unit type/floor/vacant_since columns with backfill, enum casts, lifecycle
handling (reset on occupancy), a duration helper, a dedicated vacant-unit
endpoint and status-change audit events. Nullable floor is supported; foreign
org vacancies are excluded by the global scope.

Verification: 2 tests / 16 assertions; Pint green. No Blocker/Major findings.
