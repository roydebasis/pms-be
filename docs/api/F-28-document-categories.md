## Document categories & tenant NID

- **Feature:** F-28
- **Guards:** `auth:sanctum` (staff) / `auth:tenant` (renter)

| Method | Staff path | Renter path |
|--------|-----------|-------------|
| GET | `/api/v1/document-categories` | — |
| GET/POST | `/api/v1/organizations/{org}/renters/{renter}/documents` | — |
| GET | `/api/v1/organizations/{org}/renters/{renter}/documents/{doc}/download` | — |
| GET/POST | `/api/v1/properties/{property}/documents` | — |
| GET | `/api/v1/properties/{property}/documents/{doc}/download` | — |
| GET | — | `/api/v1/renter/documents/tenant` |
| GET | — | `/api/v1/renter/properties/{property}/documents` |
| GET | — | `/api/v1/renter/scoped-documents/{doc}/download` |
| GET | `/api/v1/{tenant-documents|property-documents}/{doc}/serve` (signed) | `/api/v1/renter/scoped-documents/{doc}/serve` (signed) |

Categories: `lease`, `tenant`, `property`, `other`. Lists are filtered strictly
by category **and** scope (renter profile or property), so a lease document
never appears in a tenant/property list.

`organization_renters.nid` is optional and **hidden from all JSON serialization**.
It can be set with `PUT /organizations/{org}/renters/{renter}` (`nid` field).

Signed URLs use `renter.documents.signed_url_ttl_minutes`, embed the actor id
and recheck authorization at serve time; a revoked membership returns `404`.
Each upload/link/download appends `document.uploaded` / `document.accessed`
audit events with ids only.
