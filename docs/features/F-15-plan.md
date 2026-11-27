# F-15 — Implementation plan

1. Migration for `leases.rent_increment_proposal_lead_days` (default 7).
2. Update job trigger for manual_approval; auto unchanged.
3. Backdated clamp in `ReviewRentIncrementProposalAction`.
4. Tests: `tests/Feature/RentIncrementFlowTest.php`.
5. Docs: docs 08/13/17 update, review, tracker.
