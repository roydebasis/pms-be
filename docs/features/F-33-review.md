# F-33 — Code review record

- Reviewer: independent review subagent (read-only), two passes
- Commit/state reviewed: working-tree implementation of F-33 on 2026-11-29
- Rubric version: doc 19 §6
- First verdict: **CHANGES REQUIRED** (3 Major, no Blocker)
- Final verdict: **APPROVED** (all Major findings fixed; minor notes below)

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|
| M1 | Major | `tests/Feature/LeaseDocumentsTest.php` | §9 staff-only serve and tampered `tenant_id` rows untested | Sign a valid `renter.documents.serve` URL for `income_proof` → 404; tamper `tenant_id` → 403; assert shared serve audit | Fixed, passing |
| M2 | Major | same | §9 401/403, multi-file count, activation advisory and upload audit rows untested | Added unauthenticated 401, no-role 403, two `agreement` uploads with `count === 2`, activation with missing types, `document.uploaded` meta without path | Fixed, passing |
| M3 | Major | `docs/api/F-28-document-categories.md`, `docs/api/F-33-lease-document-checklist.md` | Stale category list and wrong renter download response shape | F-28 now references the config catalogue/visibility; F-33 separates staff `data.url` from renter `data.document_id + url` | Fixed |
| m1 | Minor | `app/Http/Controllers/Api/V1/Renter/DocumentController.php` | Access audit written at URL issuance, not at serve | Moved `document.accessed` into successful `serve`, after all rechecks | Fixed, tested |
| m2 | Minor | working tree | Plan/PROGRESS/status not yet flipped to released | Updated at DoD in this record's finalization | Fixed |
| m3 | Note | `LeaseDocumentsTest.php` | 401/403 coverage is representative (POST/checklist) rather than every GET route | Accepted — routes share middleware/policy | Accepted |

## Invariant checks
- [x] Isolation (doc 18 §5.1) — foreign lease/org documents → 404.
- [x] Guard separation (§5.2) — staff, renter and signature-only surfaces distinct.
- [x] Client IDs not authority (§5.3) — category from catalogue, scope from route/model.
- [x] No enumeration (§5.4) — 404 for foreign documents and staff-only types.
- [x] Verification + consent (§5.5) — config-driven validation and signed URLs.
- [x] Idempotency (§5.6) — multiple files per type allowed; no schema change.
- [x] Envelope + error codes (§5.7) — no new `ApiErrorCode` cases required.
- [x] Config over literals (§5.8) — types/required/mimes/max/TTL in `config/documents.php`.
- [x] Artifacts present (§5.9) — spec, plan, API docs, OpenAPI, this record.
- [x] Test + Pint green (§5.10) — 164 tests / 694 assertions; Pint green.

Additional verification: staff-only documents hidden from renter index/download/serve
even with a valid signature; renter serve rechecks signature, tenant, visibility
and lease access; staff serve rechecks membership and `leases.view`; explicit
`local` disk everywhere; checklist read-only; legacy category order preserved;
three new staff OpenAPI paths with pinned localhost server.

## Verdict
APPROVED. No Blocker or Major findings remain; minor note m3 is accepted.
