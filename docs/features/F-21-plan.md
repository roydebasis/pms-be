# F-21 — Implementation plan

1. `StoreSupportGrantRequest`, `SupportGrantResource`.
2. `Platform/SupportGrantController` with index/store/show/revoke.
3. Routes behind `platform.ability:platform.support.grant/revoke`.
4. `support:expire-grants` command + hourly schedule; audit events.
5. Tests: `tests/Feature/SupportGrantTest.php`.
6. Docs: `docs/api/F-21-support.md`, docs 06/18, tracker, review.
