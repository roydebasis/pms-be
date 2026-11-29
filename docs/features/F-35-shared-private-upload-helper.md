# F-35 — Shared private upload helper (AD-18)

## 1. Confirmation
- Confirmed by: product owner on 2026-11-29 (`proceed with AD-18`).
- Source card: `docs/18-feature-release-plan.md` §4 F-35.
- Decision: AD-18 — shared private-upload helper as a separate hardening feature.

## 2. Goal and user value
Upload handling is duplicated across twelve controllers (F-13/F-27 payment
proofs, F-24 receipts, F-28 tenant/property documents, F-32 occupant documents,
F-33 lease documents, F-34 avatars/logos). This feature extracts one shared
primitive so every endpoint uses the same private-disk, replacement-cleanup,
signed-serve and metadata behavior. It is a **refactor**: no endpoint, payload,
storage path, validation limit, TTL or audit event may change.

## 3. Normative references
- Decisions: AD-10 (config-driven policies), AD-17/AD-19 upload contracts.
- Spec sections: docs 19 §3/§4, `docs/api/_conventions.md`, F-13/F-24/F-27…F-34.

## 4. Scope
### In
- `App\Shared\Uploads\PrivateUpload`: explicit `local` disk for `store`,
  `exists`, `delete`, `deletePrevious`, `download` and `metadata`; `rules()`
  builds validation arrays from caller-supplied config values.
- Refactor all user-upload controllers to use it:
  `ExpenseController`, staff `DocumentController`, `AvatarController`,
  `OccupantController`, `TenantDocumentController`, `PropertyDocumentController`,
  `PaymentProofController`, renter `DocumentController`,
  `ScopedDocumentController`, `PaymentProofController`, `AvatarController`,
  platform `AvatarController`.
- A focused test for the shared primitive plus the unchanged full suite as the
  contract-preservation gate.

### Out
- Endpoint, route, response or OpenAPI changes.
- Schema migrations or new dependencies.
- `GenerateInvoicePdfAction` (generated PDF, not a user upload).
- Changing audit event names or meta shapes.
- Changing any stored directory layout or generated filename behavior.

## 5. Dependencies
- Requires released: F-13, F-24, F-27, F-28, F-32, F-33, F-34.
- Blocks: none.

## 6. Data model changes
None.

## 7. API surface
No new or changed endpoints. Every existing upload/download/serve route keeps
its path, guard, validation, response and error codes.

## 8. Behaviour rules
1. Every storage operation MUST go through `PrivateUpload` and use the explicit
   `local` disk; no controller may call `Storage::` directly for uploads.
2. `store()` MUST preserve Laravel's generated filename and the caller's
   directory; `deletePrevious()` MUST only delete a different existing path and
   MUST be called after the DB transaction commits.
3. `download()` MUST stream from the private disk with the caller's filename.
4. `metadata()` MUST return only `path_set`, `mime`, `size`, `uploaded_at` and
   never a storage path.
5. `rules()` MUST accept caller-provided MIME/max values and an optional image
   flag; it MUST NOT read config directly.
6. Audit events and their `meta` MUST remain byte-for-byte equivalent to the
   released behavior of each feature.
7. The full suite MUST stay green without modifying existing assertions.

## 9. Test matrix
- Happy path: `PrivateUpload` stores a fake image, reports existence/metadata,
  streams it and deletes the previous file only when different.
- Validation: `rules()` composes file/image, MIME and max rules from arguments.
- Contract preservation: all existing upload feature suites pass unchanged
  (PaymentProof, ExpenseManagement, DocumentCategories, OccupantsGuarantors,
  LeaseDocuments, AvatarsAndLogos, RenterPortal).
- Static check: no `Storage::` upload/download calls remain in the twelve
  refactored controllers.

## 10. Configuration
No new config keys. Controllers keep passing their existing
`config/billing.php`, `config/renter.php`, `config/documents.php` and
`config/avatars.php` values.

## 11. Exit criteria
- Full suite green with unchanged test assertions; Pint/CI green.
- No new/changed OpenAPI paths or API docs; review record verdict `APPROVED`.
- doc 18 and PROGRESS record F-35/AD-18 completion.

## 12. Handoff
No frontend changes. AI agents should read `docs/api/_conventions.md` and the
per-feature API docs as before; the helper is an internal primitive.
