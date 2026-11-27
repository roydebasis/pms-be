# Expense module

**Feature ID:** F-24.

**Owns:** property expenses, categories (`maintenance`/`utilities`/`repairs`/
`other`), amounts, vendor, dates and private receipt attachments.

**Does not own:** rent charges and payments (Billing), reports (Reporting).

**Allowed imports:** `App\Shared`, this module only. Expense totals are exposed
to Reporting through a read contract.

**Notes:** every expense is org-scoped and property-attributed; receipts use
private storage with audited access.
