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

Full onboarding flow for renters remains: staff invitation token →
`POST /renter/auth/register` → signed verification URL →
`GET /renter/invitations` → `POST /renter/invitations/{id}/accept` with
`{token, consent: true}`.
