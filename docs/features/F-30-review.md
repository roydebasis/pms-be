# F-30 — Code review record

Verdict: APPROVED.

Applied AD-12 across config, charge generation, payment defaults, invoice
rendering and API resources: default BDT, validated per-org override, optional
VAT with zero default, ISO API dates with localized UI format, and currency-safe
tenant balances. SMS remains a disabled config seam with no new dependency.

Verification: 4 tests / 15 assertions; Pint green. No Blocker/Major findings.
