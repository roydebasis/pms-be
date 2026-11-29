## Occupant identity document (F-32)

- **Feature:** F-32
- **Guard:** `auth:sanctum` (staff). No renter or platform surface.
- **Scope:** one optional file per occupant (NID, passport or birth certificate).

| Method | Path | Purpose |
|--------|------|---------|
| POST | `/api/v1/leases/{lease}/occupants/{occupant}/identity-document` | Upload/replace (multipart `file`) |
| GET | `/api/v1/leases/{lease}/occupants/{occupant}/identity-document` | Get short-lived signed download URL |
| GET | `/api/v1/occupant-identity-documents/{occupant}/serve` | Serve the file (signed, no auth header) |

### Upload

```http
POST /api/v1/leases/12/occupants/34/identity-document
Authorization: Bearer <staff-token>
Content-Type: multipart/form-data

file: <pdf|jpg|jpeg|png; max 10240 KB>
```

```json
{
  "status": "success",
  "message": "Identity document uploaded.",
  "data": {
    "id": 34,
    "lease_id": 12,
    "name": "Spouse",
    "identity_document_type": "nid",
    "identity_document": {
      "original_name": "nid.pdf",
      "mime": "application/pdf",
      "size": 20480,
      "uploaded_at": "2026-11-29T05:12:09+00:00"
    },
    "date_of_birth": "1992-04-01"
  }
}
```

`identity_document` is `null` until a file is uploaded. The storage path and
the identity document number are never returned by any occupant endpoint.

### Download URL

```json
{
  "status": "success",
  "message": "Success",
  "data": {
    "url": "http://localhost:8000/api/v1/occupant-identity-documents/34/serve?user_id=7&expires=...&signature=..."
  }
}
```

The URL is valid for `renter.documents.signed_url_ttl_minutes` (10 minutes).
At serve time the signature, the caller's active membership in the occupant's
organization and the `leases.view` permission are rechecked. A revoked
membership or a foreign organization returns `404`; a tampered signature
returns `403`. The response streams the file with its original name.

### Errors and audit

- Missing file, disallowed MIME or size above 10 MB → `422` with `errors.file`.
- Unauthenticated → `401`; missing `leases.update` / `leases.view` → `403`.
- Occupant from another lease or organization → `404` (no existence leak).
- Upload and access append `occupant.identity_document_uploaded` /
  `occupant.identity_document_viewed` audit events with ids only, never a path.

Configuration: `renter.occupant_documents.mimes`,
`renter.occupant_documents.max_kilobytes` and
`renter.documents.signed_url_ttl_minutes`.
