# F-16 — Invoice PDF & scheduled delivery

Confirmation: batch `proceed with F-16 through F-20` (2026-11-27). Status: implementing.

Scope: invoice PDF generation per charge, org schedule (config `billing.invoice`),
email + in-app delivery, 3-attempt retry (15m, 1h), hard-bounce stop, failure
flag + admin alert, manual resend, audit events, tests and API docs.
