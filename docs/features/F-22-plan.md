# F-22 — Implementation plan

1. `NotificationController` (staff) and `Renter/NotificationController`.
2. Routes for index/unreadCount/read/readAll.
3. `RentDueReminder` / `LeaseExpiryWarning` notifications.
4. Commands `reminders:rent-due` and `reminders:lease-expiry` + schedule.
5. Tests: `tests/Feature/NotificationCentreTest.php`.
6. Docs: `docs/api/F-22-notifications.md`, tracker, review.
