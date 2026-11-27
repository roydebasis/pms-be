# Reporting module

**Feature ID:** F-25.

**Owns:** read-only aggregates (monthly income, property-wise income,
expense vs income), CSV/Excel exports, report filters and authorization.

**Does not own:** any write model; Billing, Expense and Tenancy data is read
through contracts/projections.

**Allowed imports:** `App\Shared`, this module only.

**Notes:** reports never aggregate across organizations; exports use the same
filters and permissions as the JSON report.
