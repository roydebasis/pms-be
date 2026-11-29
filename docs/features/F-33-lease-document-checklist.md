# F-33 — Lease document checklist

## 1. Confirmation
- Confirmed by: product owner on 2026-11-29 via the upload-structure decisions.
- Source card: `docs/18-feature-release-plan.md` §4 F-33.
- Related decisions: AD-17 (avatars/logos), AD-18 (shared upload helper),
  AD-19 (lease document checklist).

## 2. Goal and user value
A lease typically needs several documents — signed agreement and addenda,
proof of income/employment, rental history, insurance, move-in funds proof,
pet addendum — not one file. This feature turns the existing `documents`
table into a typed checklist: staff upload any number of typed files per
lease, renters see only the types marked shared, and the API reports which
required types are still missing. Activation remains advisory: the API
reports gaps but never blocks `status = active`.

## 3. Normative references
- Requirement IDs: SD-2.1, SD-11.1 (documents), SD-8 (lease lifecycle).
- Decisions: AD-03 (guard separation), AD-10 (config-driven policies), AD-19.
- Spec sections: docs 07, 18, 19 §3/§4, 20.

## 4. Scope
### In
- Config-driven document type catalogue with `label` and `visibility`
  (`shared` / `staff_only`), plus a required-type list for the advisory checklist.
- Multiple documents per lease, including multiple files of the same type;
  no unique constraint on `(lease_id, category)`.
- Staff upload/list/download/serve endpoints for lease documents, with signed
  URLs and F-32-grade rechecks.
- Renter list/download/serve filtered by `visibility`.
- `GET /leases/{lease}/document-checklist` reporting uploaded/missing types.
- Hardening: renter lease-document `serve` rechecks membership, visibility and
  uses the explicit private disk.

### Out
- Per-document verification/approval workflow (product decision: storage +
  access only).
- Hard gate on lease activation (product decision: advisory only).
- Avatars/logos (F-34), agreement generation/signing, e-signature, OCR,
  virus scanning, public URLs, external storage, new composer packages.
- Changes to tenant/property document endpoints beyond the shared catalogue.

## 5. Dependencies
- Requires released: F-05, F-08, F-09, F-11, F-19, F-28, F-29, F-32.
- Blocks: F-34 (avatars/logos), AD-18 hardening feature.

## 6. Data model changes
| Table | Change | Migration file | Reversible? |
|-------|--------|----------------|-------------|
| `documents` | None — existing nullable scope ids and `category` already allow 1:N per lease | — | — |

No schema change; types live in `config/documents.php`.

## 7. API surface
| Method | Path | Guard | Permission | Success | Errors |
|--------|------|-------|------------|---------|--------|
| GET | `/api/v1/document-categories` | `auth:sanctum` | authenticated | typed catalogue with visibility | 401 |
| GET | `/api/v1/leases/{lease}/document-checklist` | `auth:sanctum` | `leases.view` | required types + uploaded counts | 401, 403, 404 |
| GET | `/api/v1/leases/{lease}/documents` | `auth:sanctum` | `leases.view` | paginated list incl. visibility | 401, 403, 404 |
| POST | `/api/v1/leases/{lease}/documents` | `auth:sanctum` | `leases.update` | 201 typed document | 401, 403, 404, 422 |
| GET | `/api/v1/leases/{lease}/documents/{document}/download` | `auth:sanctum` | `leases.view` | 200 signed URL | 401, 403, 404 |
| GET | `/api/v1/lease-documents/{document}/serve` | signature only | active org + `leases.view` | streamed file | 403, 404 |
| GET | `/api/v1/renter/leases/{lease}/documents` | `auth:tenant` | lease visibility | shared-only list | 401, 404 |
| GET | `/api/v1/renter/documents/{document}/download` | `auth:tenant` | lease visibility + shared type | signed URL | 401, 404 |
| GET | `/api/v1/renter/documents/{document}/serve` | signature only | tenant membership + shared type | streamed file | 403, 404 |

## 8. Behaviour rules
1. Types MUST come from `config/documents.php`; `Document::CATEGORIES` is
   replaced by a config-backed method. Legacy types `lease`, `tenant`,
   `property`, `other` keep their order and meaning.
2. Upload MUST validate `category` against the catalogue and `file` as
   `file`, config-driven `mimes` and `max` KB; invalid types return `422`.
3. A lease MAY have many documents per type; uniqueness is explicitly not
   enforced.
4. `visibility = staff_only` documents MUST NOT appear in renter lists and
   MUST return `404` on renter download/serve, even with a valid signature.
5. Metadata endpoints return temporary signed URLs (TTL from config) that
   embed actor id (`user_id` / `tenant_id`); serve endpoints revalidate the
   signature, actor access and visibility before streaming from the `local`
   disk. Revoked access returns `404`; bad signature returns `403`.
6. The checklist MUST report each required type with `uploaded` and `count`;
   it is advisory and MUST NOT change lease status.
7. Upload and access MUST append audit events with ids only and no storage
   path.
8. Foreign lease/document ids return `404`, never `403` that reveals existence.

## 9. Test matrix
- Happy path: upload `agreement`, `income_proof`, second `agreement_addendum`;
  list shows all; checklist marks required types correctly.
- Failure paths: invalid category / MIME / oversize → 422; unauthenticated →
  401; insufficient permission → 403.
- Isolation/negative: cross-lease and cross-org documents → 404; signed URL
  after revoked membership/tenancy → 404; tampered signature → 403.
- Visibility: renter list excludes `staff_only`; renter download/serve of a
  `staff_only` document → 404.
- Advisory: checklist never mutates `leases.status` and activation is allowed
  with missing types.
- Audit: upload/access events contain ids and no path.

## 10. Configuration
| Key | Default | Purpose |
|-----|---------|---------|
| `documents.types` | lease/tenant/property/agreement/agreement_addendum/income_proof/employment_proof/rental_history/insurance/move_in_funds/pet_addendum/other | catalogue with `label` + `visibility` |
| `documents.required_types` | agreement, income_proof, employment_proof, insurance, move_in_funds | advisory checklist |
| `documents.mimes` | `pdf,jpg,jpeg,png` | allowed content types |
| `documents.max_kilobytes` | `10240` | size cap |
| `documents.signed_url_ttl_minutes` | `10` | signed URL lifetime |

## 11. Exit criteria
- Feature matrix green; full suite green; Pint/CI green.
- Staff OpenAPI regenerated with new paths; API doc and docs 07/20 updated.
- Review record verdict `APPROVED`; doc 18 and PROGRESS updated.

## 12. Frontend handoff
- Base path and guard: staff `/api/v1` with `Authorization: Bearer <token>`;
  renter `/api/v1/renter` with its own `auth:tenant` token.
- Endpoint list: `GET /document-categories`,
  `GET /leases/{lease}/document-checklist`,
  `GET|POST /leases/{lease}/documents`,
  `GET /leases/{lease}/documents/{document}/download`,
  `GET /lease-documents/{document}/serve` (signed, no header),
  `GET /renter/leases/{lease}/documents`,
  `GET /renter/documents/{document}/download`,
  `GET /renter/documents/{document}/serve` (signed, no header).
- Upload: multipart `file` + `category` from the catalogue; success `201`.
- Response example (checklist):
  `{"status":"success","message":"Success","data":[{"type":"agreement","label":"Signed lease agreement","uploaded":true,"count":1}, ...]}`
- Visibility: `staff_only` types are hidden from renter UI; `shared` types may
  be shown. Always label types from the catalogue, never hardcode strings.
- Error codes: `VALIDATION_ERROR` (422), `UNAUTHENTICATED` (401),
  `UNAUTHORIZED` (403), `NOT_FOUND` (404), signature failure `403`.
- Pagination: list endpoints only (`?page=`, 20 per page); checklist and
  signed URLs are single-resource responses.
- Loading/empty/error states: show a checklist with tick/missing states;
  “No shared documents yet” for an empty renter list; request a fresh URL on
  403/404 from a signed link.
- Changed contracts: new staff checklist/download/serve paths, visibility on
  list items, config-driven category catalogue; no schema migration.
- Full examples: `docs/api/F-33-lease-document-checklist.md`.
