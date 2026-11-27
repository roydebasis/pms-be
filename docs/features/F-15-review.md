# F-15 — Code review record

Verdict: APPROVED (batch confirmation through F-15).

Per-lease proposal lead days added (default 7). Job now raises manual proposals
at `due_date - lead_days` and auto increments only on the due date. Review
clamps backdated approvals to today (DQ-09) and advances the next due date from
the clamped date. Exactly one pending proposal maintained.

Verification: 3 tests / 6 assertions; full suite green.
