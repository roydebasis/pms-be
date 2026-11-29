# F-34 — Avatars and logos

## 1. Confirmation
- Confirmed by: product owner on 2026-11-29 ("proceed to next tasks") and
  the earlier AD-17 choice (1:1 private columns + signed URLs).
- Source card: `docs/18-feature-release-plan.md` §4 F-34.
- Decision: AD-17 (AD-18 shared upload helper follows as separate hardening).

## 2. Goal and user value
Let tenants update their own avatar, organizations upload a workspace logo,
staff manage user avatars, and platform admins/support staff upload their
avatar. Files stay on the private disk and are exposed only through short-lived
signed URLs — no public avatar URLs. No occupant avatar is added.

## 3. Normative references
- Decisions: AD-03 (guard separation), AD-05 (platform metadata), AD-10
  (config-driven policies), AD-17 (1:1 avatar columns).
- Spec sections: docs 06, 07, 18, 19 §3/§4, 20; `config/filesystems.php`.

## 4. Scope
### In
- One nullable file column per entity: `users.avatar_path`, `tenants.avatar_path`,
  `organizations.logo_path`, `platform_admins.avatar_path`.
- Image-only validation (`jpg`, `jpeg`, `png`, `webp`), max 2048 KB, from config.
- Staff: user avatar and organization logo upload + signed URL endpoints.
- Renter: own avatar upload + signed URL endpoint.
- Platform: own avatar upload + signed URL endpoint (covers support staff, who
  are `PlatformAdmin` identities with support grants).
- Signed serve routes with actor/id rechecks; replacement deletes the old file
  after commit; audit events with ids only and no path.

### Out
- Occupant avatars (explicitly not required).
- Public disk, `storage:link`, CDN transforms, image cropping, multiple avatars,
  e-signature/agreement documents (F-33), per-document verification workflow.
- Changes to `AD-18` shared upload helper (separate hardening feature).

## 5. Dependencies
- Requires released: F-01, F-02, F-03, F-05, F-06, F-09, F-11, F-32, F-33.
- Blocks: AD-18 hardening feature.

## 6. Data model changes
| Table | Change | Migration file | Reversible? |
|-------|--------|----------------|-------------|
| `users` | Add nullable `avatar_path` | `2026_11_29_*_add_avatar_path_to_users_table.php` | Yes |
| `tenants` | Add nullable `avatar_path` | `2026_11_29_*_add_avatar_path_to_tenants_table.php` | Yes |
| `organizations` | Add nullable `logo_path` | `2026_11_29_*_add_logo_path_to_organizations_table.php` | Yes |
| `platform_admins` | Add nullable `avatar_path` | `2026_11_29_*_add_avatar_path_to_platform_admins_table.php` | Yes |

## 7. API surface
| Method | Path | Guard | Authorization | Success | Errors |
|--------|------|-------|---------------|---------|--------|
| POST | `/api/v1/users/{targetUser}/avatar` | `auth:sanctum` | `users.update` policy | 201 metadata | 401, 403, 404, 422 |
| GET | `/api/v1/users/{targetUser}/avatar` | `auth:sanctum` | `users.view` policy | 200 signed URL | 401, 403, 404 |
| POST | `/api/v1/organizations/{organization}/logo` | `auth:sanctum` | `OrganizationPolicy@updateLogo` | 201 metadata | 401, 403, 404, 422 |
| GET | `/api/v1/organizations/{organization}/logo` | `auth:sanctum` | `OrganizationPolicy@view` | 200 signed URL | 401, 403, 404 |
| POST | `/api/v1/renter/avatar` | `auth:tenant` | self | 201 metadata | 401, 404, 422 |
| GET | `/api/v1/renter/avatar` | `auth:tenant` | self | 200 signed URL | 401, 404 |
| POST | `/api/v1/platform/me/avatar` | `auth:platform` | self | 201 metadata | 401, 422 |
| GET | `/api/v1/platform/me/avatar` | `auth:platform` | self | 200 signed URL | 401 |
| GET | `/api/v1/user-avatars/{user}/serve` | signature only | signed actor + active org + `users.view` | stream | 403, 404 |
| GET | `/api/v1/organization-logos/{organization}/serve` | signature only | signed actor + active org | stream | 403, 404 |
| GET | `/api/v1/renter/avatars/{tenant}/serve` | signature only | `tenant_id` matches route tenant | stream | 403, 404 |
| GET | `/api/v1/platform/avatars/{admin}/serve` | signature only | `admin_id` matches route admin | stream | 403, 404 |

## 8. Behaviour rules
1. Every upload MUST validate `file` as `image`, config-driven `mimes` and
   `max` KB; invalid files return `422`.
2. Files MUST be stored on the explicit `local` disk under
   `{avatars|logos}/{entity}/{id}` with a generated filename.
3. Exactly one file per entity slot: a new upload replaces the metadata and
   deletes the previous file after the DB commit.
4. Metadata endpoints MUST NOT return the storage path; they return
   `{path_set, mime, size, uploaded_at}` derived from the stored file, plus a
   temporary signed URL only on GET. A single path column per entity is enough;
   no separate original-name/mime columns are added.
5. Signed URLs MUST embed the actor id and expire per config; serve endpoints
   MUST recheck the signature, actor identity/access and file existence before
   streaming the stored image.
6. Staff user avatar access requires active membership in the target user's
   organization and `users.view`; organization logo access requires active
   membership. Foreign ids return `404`.
7. Organization logo upload is allowed to active members with `users.update`
   (there is no `organizations.*` permission); this is recorded as part of AD-17.
8. Renter and platform avatar endpoints are self-service only: the route's
   model is the authenticated identity, never a client-supplied id.
9. Upload/access MUST append audit events with ids only and no path.

## 9. Test matrix
- Happy path: upload image per entity; GET signed URL; serve streams the stored
  image; metadata has no path.
- Replacement: second upload deletes the old file; exactly one path remains.
- Validation: missing file, disallowed PDF/TXT, oversize → 422.
- Failure paths: unauthenticated → 401; insufficient permission → 403; org
  member without `users.update` cannot upload logo.
- Isolation: foreign user/org ids → 404; renter cannot use another tenant's
  serve route; platform admin cannot use another admin's serve route.
- Tampered/expired signature → 403; revoked membership/tenant/admin → 404.
- Audit: upload/access events contain ids and no path.

## 10. Configuration
| Key | Default | Purpose |
|-----|---------|---------|
| `avatars.mimes` | `jpg,jpeg,png,webp` | Allowed image types |
| `avatars.max_kilobytes` | `2048` | Size cap |
| `avatars.signed_url_ttl_minutes` | `10` | Signed URL lifetime |

## 11. Exit criteria
- Feature matrix green; full suite green; Pint/CI green.
- OpenAPI for all relevant surfaces regenerated; API doc and docs 07/20 updated.
- Review record verdict `APPROVED`; doc 18 and PROGRESS updated.

## 12. Frontend handoff
- Staff base `/api/v1` with bearer token; renter `/api/v1/renter`; platform
  `/api/v1/platform`; serve URLs are signed and need no header.
- Upload uses multipart `file`; success `201` returns
  `{"status":"success","message":"Avatar uploaded.","data":{"path_set":true,"mime":"image/png","size":1234,"uploaded_at":"..."}}`.
- GET returns `{"data":{"url":"<signed-url>", ...metadata}}`; never a public URL.
- Image types `jpg`, `jpeg`, `png`, `webp`; max 2048 KB; signed URLs 10 minutes.
- Error codes: `VALIDATION_ERROR` (422), `UNAUTHENTICATED` (401),
  `UNAUTHORIZED` (403), `NOT_FOUND` (404).
- Show an initials fallback when `path_set` is false; request a fresh URL on
  403/404 from a signed image link.
- Full examples: `docs/api/F-34-avatars-and-logos.md`.
