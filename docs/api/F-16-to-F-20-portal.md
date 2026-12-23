## Invoices, renter portal and maintenance

### Invoices (F-16)
- `invoices:deliver` runs monthly at `billing.invoice.day_of_month/time` and
  queues `DeliverInvoiceJob` for charges due today.
- The job generates the PDF into private storage, notifies every tenant on the
  lease by mail (PDF attached) + database, and sets
  `invoice_delivery_status = sent`.
- Retries: 3 attempts with 15-minute and 1-hour backoff. Final failure sets
  `invoice_delivery_failed_at`, alerts org admins and writes an audit event.
- `POST /api/v1/rent-charges/{rentCharge}/resend-invoice` re-queues delivery.

### Renter dashboard & rentals (F-17)
- `GET /api/v1/renter/dashboard`: `rent_collected_this_month`,
  `outstanding_dues`, `occupancy_rate`, `leases`.
- `GET /api/v1/renter/leases`: authorized leases only, masked co-tenant data.

### Billing history (F-18)
- `GET /api/v1/renter/payments`, `GET /api/v1/renter/leases/{lease}/ledger`.
- Balances are decimal strings with two digits.

### Documents (F-19)
- Renter: `GET /leases/{lease}/documents`,
  `GET /documents/{document}/download` (returns a signed URL),
  `GET /documents/{document}/serve` (public signed, serves file).
- Staff: `GET/POST /leases/{lease}/documents` (multipart `file`).
- URL TTL from `renter.documents.signed_url_ttl_minutes` (10); access logged.

### Maintenance (F-20)
- Staff: `/api/v1/maintenance-requests` CRUD + `POST /{id}/comment` and
  `GET /{maintenanceRequest}/comments`.
- Renter: `GET/POST /api/v1/renter/maintenance-requests`,
  `POST /{id}/comment` and `GET /{maintenanceRequest}/comments`, scoped to
  authorized leases.
- Comment history returns the standard paginated envelope (`?page=`, 20 per
  page, oldest first). Each item is
  `{id, body, author_id, author_name, created_at}`; `author_id`/`author_name`
  come from the staff user or tenant who wrote the comment.
- Staff see comments only for requests in the active organization. Renter
  comment history returns `404 NOT_FOUND` when the request's unit is not on one
  of the renter's visible leases.
- SLA due time from priority via `MaintenanceRequest::SLA_HOURS`.
