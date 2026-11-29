## Avatars and logos (F-34)

- **Feature:** F-34 (AD-17)
- **Guards:** staff `auth:sanctum`, renter `auth:tenant`, platform `auth:platform`;
  serve routes are signature-only.

| Method | Staff path | Renter path | Platform path |
|--------|-----------|-------------|---------------|
| POST | `/api/v1/users/{user}/avatar` | `/api/v1/renter/avatar` | `/api/v1/platform/me/avatar` |
| GET | `/api/v1/users/{user}/avatar` | `/api/v1/renter/avatar` | `/api/v1/platform/me/avatar` |
| POST | `/api/v1/organizations/{org}/logo` | — | — |
| GET | `/api/v1/organizations/{org}/logo` | — | — |
| GET | `/api/v1/user-avatars/{user}/serve` (signed) | `/api/v1/renter/avatars/{tenant}/serve` (signed) | `/api/v1/platform/avatars/{admin}/serve` (signed) |
| GET | `/api/v1/organization-logos/{org}/serve` (signed) | — | — |

### Upload

```http
POST /api/v1/renter/avatar
Authorization: Bearer <renter-token>
Content-Type: multipart/form-data

file: <jpg|jpeg|png|webp; max 2048 KB>
```

```json
{
  "status": "success",
  "message": "Avatar uploaded.",
  "data": {
    "path_set": true,
    "mime": "image/png",
    "size": 1234,
    "uploaded_at": "2026-11-29T08:04:25+00:00"
  }
}
```

Only one file slot exists per entity; a second upload replaces the first and
deletes the previous file after the database commit. `path_set` is `false` with
null metadata when no file has been uploaded. No storage path is ever returned.

### Download URL

```json
{
  "status": "success",
  "message": "Success",
  "data": {
    "path_set": true,
    "mime": "image/png",
    "size": 1234,
    "uploaded_at": "2026-11-29T08:04:25+00:00",
    "url": "http://localhost:8000/api/v1/renter/avatars/12/serve?tenant_id=12&expires=...&signature=..."
  }
}
```

Signed URLs last `avatars.signed_url_ttl_minutes` (10 minutes). Staff serve
routes recheck the signed actor's active organization membership and
`users.view` (user avatar) or membership (organization logo). Renter and
platform serve routes require the signed `tenant_id` / `admin_id` to match the
route model. Tampered signatures return `403`; foreign entities, revoked
access or a missing file return `404`.

Errors: `VALIDATION_ERROR` (422 for a missing file, disallowed type or size
over 2048 KB), `UNAUTHENTICATED` (401), `UNAUTHORIZED` (403 for insufficient
permission), `NOT_FOUND` (404 for foreign entities).

Upload and access append `user.avatar.*`, `organization.logo.*`,
`tenant.avatar.*` and `platform_admin.avatar.*` audit events with ids only,
never a storage path.

Configuration: `config/avatars.php` (`mimes`, `max_kilobytes`,
`signed_url_ttl_minutes`). No public disk or `storage:link` is used.
