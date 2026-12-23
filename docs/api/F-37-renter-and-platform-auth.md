## Renter and platform login (F-37)

- **Guards:** public for login; bearer tokens for all authenticated routes.
- **Rate limit:** `throttle:6,1` on both public endpoints.

### Renter login

`POST /api/v1/renter/auth/login`

```json
{ "email": "renter@example.test", "password": "..." }
```

```json
{
  "status": "success",
  "message": "Login successful",
  "data": {
    "tenant": {
      "id": 12,
      "email": "renter@example.test",
      "email_verified_at": "2026-11-30T09:00:00+00:00"
    },
    "token": "...",
    "token_type": "Bearer"
  }
}
```

Email matching is case-insensitive. A successful login revokes the tenant's
previous tokens. `email_verified_at` may be `null`: login is allowed, but
accepting an invitation still fails until the signed verification link from
`POST /renter/auth/register` has been opened.

### Renter `/auth/me` and logout

`GET /api/v1/renter/auth/me` returns:

```json
{
  "status": "success",
  "message": "Success",
  "data": {
    "tenant": {
      "id": 12,
      "name": "Riley Renter",
      "email": "renter@example.test",
      "phone": "555-0100",
      "email_verified_at": "2026-11-30T09:00:00+00:00",
      "avatar": { "path_set": false, "mime": null, "size": null, "uploaded_at": null },
      "abilities": ["view_ledger", "pay", "download_statement"]
    },
    "organizations": [
      { "id": 1, "name": "Acme Property Mgmt" }
    ]
  }
}
```

`organizations` contains organizations where the renter has at least one visible
lease; `tenant.abilities` is `[]` when no organization is reachable. A signed
avatar `url` is added when `avatar.path_set` is true.

`POST /api/v1/renter/auth/logout` and `POST /api/v1/platform/auth/logout`
invalidate only the bearer token used for the request and return the success
envelope with `data: []` and message `Logged out.`; other tokens for the same
identity remain valid.

### Platform admin login

`POST /api/v1/platform/auth/login`

```json
{ "email": "admin@example.test", "password": "..." }
```

```json
{
  "status": "success",
  "message": "Login successful",
  "data": {
    "admin": {
      "id": 1,
      "name": "Admin",
      "email": "admin@example.test",
      "role": "lead"
    },
    "abilities": ["platform.organizations.view", "platform.plans.manage"],
    "token": "...",
    "token_type": "Bearer"
  }
}
```

Inactive admins receive the same error as wrong credentials. Platform tokens
expose only identity metadata and `platform.*` abilities (AD-05).

### Errors and guards

- Missing/malformed body → `422 VALIDATION_ERROR`.
- Unknown email, wrong password, inactive admin → `401 INVALID_CREDENTIALS`
  with message "The provided credentials are incorrect." (no enumeration).
- Tokens expire after `sanctum.expiry_days` (7 days); on `401`, return to the
  relevant surface's login page.
- Staff tokens cannot authenticate on `/renter/*` or `/platform/*`, and renter /
  platform tokens cannot authenticate on staff routes (AD-03).
- Store tokens per surface on the client (`zoniq-token-staff`,
  `zoniq-token-renter`, `zoniq-token-platform`); never mix them.

### Personal access tokens (staff)

| Method | Path |
|--------|------|
| GET | `/api/v1/personal-access-tokens` |
| POST | `/api/v1/personal-access-tokens` |
| DELETE | `/api/v1/personal-access-tokens/{personalAccessToken}` |

List is paginated (20 per page) and returns token metadata only; raw tokens are
never stored in plaintext and never returned by list. Create accepts
`{ "name": "...", "abilities"?: ["..."] }` (default `["*"]`) and returns the raw
`token` exactly once in addition to metadata; `organization_id` is rejected
(`422`), and the new token inherits the current active organization. Delete is
scoped to the caller's own tokens; deleting another user's token returns `404`.

Full onboarding flow for renters remains: staff invitation token →
`POST /renter/auth/register` → signed verification URL →
`GET /renter/invitations` → `POST /renter/invitations/{id}/accept` with
`{token, consent: true}`.
