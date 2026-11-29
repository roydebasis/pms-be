# F-32 — Occupant identity document upload

## 1. Confirmation
- Confirmed by: product owner on 2026-11-29 via the upload-sequencing decision
  ("F-32 occupant doc first") and the four follow-up choices.
- Source card: `docs/18-feature-release-plan.md` §4 F-32 (new card added with
  this feature; F-00…F-31 are complete, so new work requires a new decision).

## 2. Goal and user value
Lease occupants already have identity metadata (`identity_document_type`,
`identity_document_number`, `date_of_birth`) but no way to attach a scan or
photo. This feature adds **one optional file slot** per occupant for an NID,
passport or birth certificate. Staff upload a PDF or image; authorized staff
receive a short-lived signed URL to view it. The file is never publicly
reachable and its storage path is never exposed in the API.

## 3. Normative references
- Requirement IDs: SD-2.1 (occupant details), SD-11.1 (documents).
- Decisions: AD-03 (guard separation), AD-15 (tenant context).
- Spec sections: `docs/03-domain-model.md`, `docs/07-api-specification.md`,
  `docs/19-agentic-delivery-workflow.md` §3/§4, `docs/20-api-documentation-contract.md`.

## 4. Scope
### In
- One optional identity document per `lease_occupants` row (single file slot).
- PDF and image uploads (`pdf`, `jpg`, `jpeg`, `png`) up to 10 MB.
- Staff-only multipart upload endpoint, metadata/download endpoint and a
  public-but-signature-verified serve endpoint.
- Private local disk storage, org-scoped directory, random stored filename.
- Ten-minute signed URLs rechecked against active membership and permission.
- Audit events for upload and access; no storage path in audit payloads.
- `OccupantResource` exposes document metadata (presence, original name, MIME,
  size, upload time) but **never** the path.

### Out
- Avatars for occupants, tenants, users or platform staff (future feature).
- Organization logos, lease agreement documents and "deal completed" workflow
  (future features).
- Multiple documents per occupant, deletion/replacement endpoints, OCR,
  virus scanning, public URLs, external object storage, new composer packages.
- Renter-surface upload or download (no renter occupant routes exist today).

## 5. Dependencies
- Requires released: F-03 (foundation/policies), F-05 (leases), F-08
  (occupants), F-19 (private document storage pattern), F-28/F-29 (audit).
- Blocks: none.

## 6. Data model changes
| Table | Change | Migration file | Reversible? |
|-------|--------|----------------|-------------|
| `lease_occupants` | Add nullable `identity_document_path`, `identity_document_original_name`, `identity_document_mime`, `identity_document_size`, `identity_document_uploaded_at` | `2026_11_29_*_add_identity_document_to_lease_occupants.php` | Yes (drops added columns) |

## 7. API surface
| Method | Path | Guard | Permission/ability | Success | Errors |
|--------|------|-------|--------------------|---------|--------|
| POST | `/api/v1/leases/{lease}/occupants/{occupant}/identity-document` | `auth:sanctum` | `leases.update` on the lease | 201 `data.identity_document` | 401, 403, 404, 422 |
| GET | `/api/v1/leases/{lease}/occupants/{occupant}/identity-document` | `auth:sanctum` | `leases.view` on the lease | 200 `data.url` (signed) | 401, 403, 404 |
| GET | `/api/v1/occupant-identity-documents/{occupant}/serve` | signature only | active org membership + `leases.view` | 200 streamed file | 403 (bad signature), 404 |

No route is added to the renter or platform surfaces.

## 8. Behaviour rules
1. The occupant **MUST** belong to the route's lease and organization; otherwise
   every endpoint returns `404` (never `403` that reveals existence).
2. The upload **MUST** require a `file` field passing `file`,
   `mimes:<config>`, `max:<config>` KB; a missing or invalid file returns `422`.
3. The file **MUST** be stored on the private `local` disk under
   `occupant-documents/{organization_id}` with a generated filename.
4. Only one document slot exists: a second upload overwrites the previous
   metadata, and the stale file is removed from storage.
5. The API **MUST NOT** return or log `identity_document_path`.
6. A download URL **MUST** be a 10-minute temporary signed route carrying
   `occupant` and `user_id`; the serve endpoint re-validates the signature,
   the user's active membership in the document's organization and the
   `leases.view` permission before streaming.
7. Upload and access **MUST** append `RenterAuditLog` events
   `occupant.identity_document_uploaded` / `occupant.identity_document_viewed`
   with occupant/lease IDs and no path.
8. Revoked membership or a foreign organization **MUST** result in `404` when
   the signed URL is used.

## 9. Test matrix
- Happy path: upload PDF → 201, file exists on fake disk, metadata persisted,
  `OccupantResource` exposes metadata without path.
- Happy path: upload JPG/PNG → 201; second upload replaces first and old file
  is deleted.
- Download: signed URL returned, streams with the original filename; audit
  entry recorded.
- Failure paths: missing file / wrong MIME / over-size → 422; unauthenticated
  → 401; insufficient permission → 403.
- Isolation/negative: occupant from another lease or organization → 404;
  tampered/expired signature → 403; revoked membership → 404.
- Idempotency/concurrency: repeated upload keeps exactly one stored file for
  the occupant.
- Job/event: audit events are written and contain no storage path.

## 10. Configuration
| Key | Default | Purpose |
|-----|---------|---------|
| `renter.occupant_documents.mimes` | `pdf,jpg,jpeg,png` | Allowed content types |
| `renter.occupant_documents.max_kilobytes` | `10240` | Upload size cap |
| `renter.documents.signed_url_ttl_minutes` | `10` | Signed URL lifetime |

## 11. Exit criteria
- Feature matrix green; full suite green; Pint green; CI green.
- OpenAPI staff document regenerated; API doc and docs 07/20 updated.
- Review record verdict `APPROVED`; doc 18 and PROGRESS updated.

## 12. Frontend handoff
- Base path and guard: staff `/api/v1`, `Authorization: Bearer <staff-token>`.
- Endpoints: `POST /leases/{lease}/occupants/{occupant}/identity-document`
  (multipart `file`), `GET /leases/{lease}/occupants/{occupant}/identity-document`
  (returns `{data: {url}}`), `GET /occupant-identity-documents/{occupant}/serve`
  (open with signed query string; no auth header).
- Upload request: `file` = PDF/JPG/JPEG/PNG, max 10240 KB. Success `201` with
  the full occupant resource including `identity_document`
  (`{original_name, mime, size, uploaded_at}` or `null`).
- Signed URL: open with a plain browser/navigation request; TTL 10 minutes;
  download uses the original filename. No storage path is ever returned.
- Error codes: `VALIDATION_ERROR` (422, `errors.file`), `UNAUTHENTICATED` (401),
  `UNAUTHORIZED` (403), `NOT_FOUND` (404 for foreign occupant/lease, revoked
  access or missing file), `FORBIDDEN`-equivalent signature failure (403).
- Enum values: identity document type is existing free text (`nid`, `passport`,
  `birth_certificate` as display labels); the file itself has no type field.
- Pagination: none — all three endpoints are single-resource operations.
- Loading/empty/error states: show “No document uploaded” when
  `data.identity_document` is `null`; offer Upload/Replace and Download actions;
  on a 403/404 from the signed URL tell the user to request a fresh link.
- Changed contracts since previous release: two new staff paths in
  `docs/api/openapi/staff.json`; new optional `identity_document` metadata on
  `OccupantResource`; no renter/platform/webhook contract changes.
- Full request/response examples: `docs/api/F-32-occupant-identity-document.md`.
