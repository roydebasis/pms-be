## Localization & BD defaults

- **Feature:** F-30
- **Applies to:** all money/date fields on every surface.

Default currency is `BDT`; an organization may set
`organizations.settings.currency` to a 3-letter uppercase ISO-style code.
Payments and generated rent charges resolve their currency from that setting;
a tenant ledger includes only charges in the organization's currency, so a
balance never mixes currencies.

Rent charge objects add:

| Field | Meaning |
|-------|---------|
| `currency` | Resolved currency for the charge. |
| `vat_rate` | Decimal percentage, `0.00` when VAT is disabled. |
| `vat_amount` | Decimal amount, `0.00` when VAT is disabled. |
| `total_due` | `amount_due + vat_amount` (excludes late fees). |

VAT is configured in `localization.vat` and is off by default. Invoice HTML
shows a VAT line only when `vat_amount > 0`.

API dates remain `YYYY-MM-DD` and timestamps ISO-8601; the localized UI format
(`localization.date_format`, default `d M Y`) applies only to rendered
invoices. `localization.sms.enabled` is a config seam and is `false`; no SMS
gateway dependency exists.
