# F-15 — Rent increment proposals & notifications

Confirmation: batch `proceed till f-15` (2026-11-27). Status: implementing.

Scope: per-lease `rent_increment_proposal_lead_days` (default 7, 0 = due date),
job trigger at `due_date - lead_days`, effective_from unchanged, org admin/lead
notification at raise, tenant notification at approval, backdated clamp to
review date, exactly one pending proposal, tests and docs.
