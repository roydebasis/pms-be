# F-35 — Implementation plan

Status: **completed 2026-11-29** (spec frozen 2026-11-29; review `APPROVED`).

## Files to create / modify
- `app/Shared/Uploads/PrivateUpload.php` — shared primitive (store, exists,
  delete, deletePrevious, download, metadata, rules).
- `tests/Feature/PrivateUploadTest.php` — direct primitive test with `Storage::fake('local')`.
- Twelve controllers listed in F-35 §4 — replace direct `Storage::`/`store()`
  and duplicated metadata helper code with the primitive; keep behavior identical.
- `docs/18-feature-release-plan.md` (F-35 card/status), `docs/PROGRESS.md`.
- `docs/features/F-35-review.md` after independent review.
- No OpenAPI/API doc changes expected; verify no diff in `docs/api/openapi/*.json`.

## Sequence
1. Add `PrivateUpload` and its test; run it in isolation.
2. Refactor in small groups, running the matching feature suite after each:
   - F-28 tenant/property documents + renter scoped documents;
   - F-32 occupant document;
   - F-33 staff/renter lease documents;
   - F-34 three avatar controllers;
   - F-13/F-27 payment proofs and F-24 receipts.
3. Run full suite + Pint; confirm OpenAPI has no diff.
4. Static grep for remaining direct `Storage::` calls in refactored controllers.
5. Independent review; fix findings; finalize status docs.

## Risks and mitigations
- Behavior drift → never change directory strings, validation values, audit
  meta or response shapes; rely on unchanged test assertions.
- Mixed disk → helper hardcodes `local`; grep verifies no direct calls remain.
- Replacement cleanup timing → controllers still delete old files after the DB
  transaction; helper only offers the operation.
- Hidden contract changes → regenerate OpenAPI and confirm zero diff.

## Decisions still open (must be zero to implement)
- None. AD-18 scope was confirmed by the product owner on 2026-11-29.
