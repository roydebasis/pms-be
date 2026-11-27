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

Fields: `name`, `phone`, `mobile`, `email`, `relationship`,
`identity_document_type` (`nid`/`passport`/`birth_certificate`),
`identity_document_number`, `date_of_birth`.

Normal occupant responses omit `identity_document_number`. The document
endpoint returns `{occupant_id, document_type, document_number}` and appends an
`occupant.document_viewed` audit event. All create/update/delete events are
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
