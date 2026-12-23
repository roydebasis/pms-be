## Occupants & guarantors (staff surface)

- **Feature:** F-08
- **Guard:** `auth:sanctum` + `resolve.organization` + `check.plan`
- **Rules:** occupants are information-only — no `tenants` row, account,
  invitation or portal access. Guarantors are a separate relationship with
  `portal_access = false` by default. Both are scoped to the lease's org.

### Occupants

| Method | Path |
|--------|------|
| GET | `/api/v1/leases/{lease}/occupants` |
| POST | `/api/v1/leases/{lease}/occupants` |
| GET | `/api/v1/leases/{lease}/occupants/{occupant}` |
| PUT/PATCH | `/api/v1/leases/{lease}/occupants/{occupant}` |
| DELETE | `/api/v1/leases/{lease}/occupants/{occupant}` |
| GET | `/api/v1/leases/{lease}/occupants/{occupant}/document` |
| POST | `/api/v1/leases/{lease}/occupants/{occupant}/document` |
| GET | `/api/v1/occupant-documents/{occupant}/serve` |

Fields: `name`, `phone`, `mobile`, `email`, `relationship`,
`identity_document_type` (`nid`/`passport`/`birth_certificate`),
`identity_document_number`, `date_of_birth`.

Normal occupant responses omit `identity_document_number`. Occupants have two
independent private file slots: the identity-document slot
(`identity_document_*`, F-32) and a general occupant document slot
(`document_*`). `GET /leases/{lease}/occupants/{occupant}/document` returns
`{occupant_id, document_type, document_number, document, document_url?}` where
`document` is the general file metadata
(`original_name`, `mime`, `size`, `uploaded_at`) and appends an
`occupant.document_viewed` audit event.

`POST /leases/{lease}/occupants/{occupant}/document` uploads/replaces the
general slot as multipart `file` (`pdf|jpg|jpeg|png`, max 10240 KB) and returns
the occupant resource with `document` metadata and a 10-minute signed
`document_url`. `GET /occupant-documents/{occupant}/serve` serves the file via
that signature with no auth header, rechecking active organization membership
and `leases.view`; expired/tampered signatures return `403`, revoked/foreign
access returns `404`. Upload and serve append `occupant.document_uploaded` /
`occupant.document_viewed` audit events. All create/update/delete events are
audited. Organisation/lease ids supplied in the body are rejected (422).

### Guarantors

| Method | Path |
|--------|------|
| GET | `/api/v1/leases/{lease}/guarantors` |
| POST | `/api/v1/leases/{lease}/guarantors` |
| GET | `/api/v1/leases/{lease}/guarantors/{guarantor}` |
| PUT/PATCH | `/api/v1/leases/{lease}/guarantors/{guarantor}` |
| DELETE | `/api/v1/leases/{lease}/guarantors/{guarantor}` |

Guarantor object: `id`, `lease_id`, `name`, `email`, `phone`, `portal_access`.
Granting portal access requires the separate invitation flow (F-11), never an
automatic account.
