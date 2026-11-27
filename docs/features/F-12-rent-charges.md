# F-12 — Rent charges & proration

Confirmation: batch `proceed till f-15`. Status: implementing.

Scope: harden `GenerateRentChargeAction` with duplicate guard, scheduled
generation command using `config/billing.php`, manual one-off charge endpoint
with FormRequest/resource, late-fee posting command, tests and API docs.

Rules: historical rate via `rentEffectiveOn()`; unique `(lease_id, period_start)`;
proration by days; due-day clamped to month length; no double generation.
