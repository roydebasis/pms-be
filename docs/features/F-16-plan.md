# F-16 — Implementation plan

1. Migration: invoice delivery columns on `rent_charges`.
2. `GenerateInvoicePdfAction` (dompdf), `DeliverInvoiceJob` with 3 tries/backoff.
3. `RentInvoiceAvailable` notification (mail + database, PDF attached).
4. Command `invoices:deliver` + schedule from `config/billing.php`.
5. Manual resend staff endpoint + policy.
6. Tests with Mail/Notification/Queue fakes; docs.

Risks: PDF written to private storage; retries bounded; hard bounce stops.
