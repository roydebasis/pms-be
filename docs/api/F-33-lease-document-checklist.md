## Lease document checklist (F-33)

- **Feature:** F-33
- **Guards:** `auth:sanctum` (staff), `auth:tenant` (renter), signature-only serve.
- **Model:** one `documents` row per file; many files per lease and per type.

| Method | Staff path | Renter path |
|--------|-----------|-------------|
| GET | `/api/v1/document-categories` | — |
| GET | `/api/v1/leases/{lease}/document-checklist` | — |
| GET/POST | `/api/v1/leases/{lease}/documents` | — |
| GET | `/api/v1/leases/{lease}/documents/{document}/download` | — |
| GET | `/api/v1/lease-documents/{document}/serve` (signed) | — |
| GET | — | `/api/v1/renter/leases/{lease}/documents` |
| GET | — | `/api/v1/renter/documents/{document}/download` |
| GET | — | `/api/v1/renter/documents/{document}/serve` (signed) |

### Type catalogue

`GET /document-categories` returns config-driven items:

```json
{
  "status": "success",
  "message": "Success",
  "data": [
    { "value": "lease", "label": "Lease document", "visibility": "shared" },
    { "value": "agreement", "label": "Signed lease agreement", "visibility": "shared" },
    { "value": "income_proof", "label": "Proof of income", "visibility": "staff_only" }
  ]
}
```

`visibility = staff_only` documents never appear on the renter surface. Types
include legacy `lease`/`tenant`/`property`/`other` plus `agreement`,
`agreement_addendum`, `income_proof`, `employment_proof`, `rental_history`,
`insurance`, `move_in_funds` and `pet_addendum`.

### Upload

```http
POST /api/v1/leases/12/documents
Authorization: Bearer <staff-token>
Content-Type: multipart/form-data

category: agreement
file: <pdf|jpg|jpeg|png; max 10240 KB>
```

```json
{
  "status": "success",
  "message": "Document uploaded.",
  "data": {
    "id": 44,
    "name": "agreement.pdf",
    "category": "agreement",
    "visibility": "shared",
    "uploaded_at": "2026-11-29T06:00:00+00:00"
  }
}
```

Multiple uploads of the same category are allowed; there is no uniqueness
constraint on `(lease_id, category)`.

### Advisory checklist

```json
{
  "status": "success",
  "message": "Success",
  "data": [
    { "type": "agreement", "label": "Signed lease agreement", "uploaded": true, "count": 1 },
    { "type": "income_proof", "label": "Proof of income", "uploaded": true, "count": 2 },
    { "type": "insurance", "label": "Renter's insurance", "uploaded": false, "count": 0 }
  ]
}
```

The checklist is read-only: missing types never block `status = active`.

### Download and serve

Staff `GET /leases/{lease}/documents/{document}/download` returns
`{"status":"success","message":"Success","data":{"url":"<signed-url>"}}`;
renter `GET /renter/documents/{document}/download` additionally includes
`document_id` in `data`. The signed URL is valid for
`documents.signed_url_ttl_minutes` (10 minutes)
and embeds the actor (`user_id` or `tenant_id`). At serve time the API
revalidates the signature, the actor's active membership/lease access, the
document visibility and the private file before streaming with its stored
name. Revoked access returns `404`; a bad signature returns `403`.

Errors: `VALIDATION_ERROR` (422, invalid category/MIME/size),
`UNAUTHENTICATED` (401), `UNAUTHORIZED` (403), `NOT_FOUND` (404 for foreign
lease/document, staff-only type on renter surface, or revoked access).
Upload and access append `document.uploaded` / `document.accessed` audit
events with ids only, never a path.

Configuration: `config/documents.php` (`types`, `required_types`, `mimes`,
`max_kilobytes`, `signed_url_ttl_minutes`).
