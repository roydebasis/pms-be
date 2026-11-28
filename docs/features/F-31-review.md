# F-31 — Code review record

Verdict: APPROVED.

Added a session-based gateway contract alongside the existing Stripe intent
contract, with an SSLCommerz implementation using Laravel's HTTP client (no new
dependency). Hosted-redirect sessions are created locally before the remote
call. IPN is validated through SSLCommerz's Order Validation API before any
allocation; redirects are advisory, risky payments are held, and duplicate
IPNs are idempotent. Pending sessions are reconciled hourly, and refunds are
initiated, queried and applied exactly once by scheduled commands.

Gateway selection is explicit on the frontend via `payment.method` and the new
`gateway` field in the method catalogue. `bkash`/`nagad` remain alias labels
routed through SSLCommerz; Stripe stays available for `card`. Sensitive keys
(`store_passwd`, `verify_sign`, `sessionkey`, `val_id`) are redacted from audit
events.

OpenAPI follow-up: Scramble now emits bearer security for all authenticated
surfaces (webhooks remain public), `data` as a typed array for every list
endpoint, and the real `{status, error_code, message, errors}` error envelope
on all four generated documents.

Verification: 8 tests / 47 assertions; full suite 144 tests / 585 assertions;
Pint green. MySQL `migrate --pretend` confirmed valid `CREATE TABLE` syntax
after removing `after()` from two create-table migrations (SQLite had ignored
it). No Blocker/Major findings.
