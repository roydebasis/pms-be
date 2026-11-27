# Application modules

This directory holds the modular-monolith boundaries accepted in AD-01. Each
module owns its domain code and exposes a narrow public surface; cross-module
access goes through explicit contracts or domain events, never through another
module's Eloquent models.

| Module | Populated by | Owns |
|--------|--------------|------|
| [Identity](Identity/README.md) | F-01, F-06 | staff users, platform admins, guards, tokens |
| [Organization](Organization/README.md) | F-02, F-04 | organizations, plans, memberships, active-org context |
| [Tenancy](Tenancy/README.md) | F-05, F-07…F-11, F-17…F-20, F-26, F-28 | properties, units, leases, renters, occupants, guarantors, invitations, access |
| [Billing](Billing/README.md) | F-12…F-16, F-27, F-30 | charges, invoices, payments, increments |
| [Support](Support/README.md) | F-20, F-21 | tickets, SLA, support grants |
| [Platform](Platform/README.md) | F-01, F-04 | metadata projections, `platform.*` abilities |
| [Expense](Expense/README.md) | F-24 | expenses, categories, receipts |
| [Reporting](Reporting/README.md) | F-25 | reports, aggregations, CSV/Excel exports |

Rules:

- A module may import `App\Shared` and its own classes. It must not import
  another module's internals; use a contract or an event instead.
- All tenant-scoped models must use the shared organization scope trait.
- No domain classes are moved into these folders until the feature that owns
  them is implemented, so existing code remains untouched for now.
