# F-37 — Renter and platform login endpoints

## 1. Confirmation
- Confirmed by: product owner on 2026-11-30 (`please go ahead`).
- Source card: `docs/18-feature-release-plan.md` §4 F-37.
- Trigger: frontend Phase B blockers (renter re-login, platform admin login).

## 2. Goal and user value
The existing staff login endpoint only authenticates `User`. The renter portal
currently obtains a bearer token only at invitation-based registration, and the
platform portal has no self-service login at all. This feature adds two narrow,
surfaces-specific login endpoints so the frontends can re-authenticate without
shared credentials or server-side token minting. Guard separation (AD-03) and
platform metadata-only access (AD-05) remain intact.

## 3. Normative references
- Decisions: AD-03 (four surfaces / no token crossing), AD-05 (platform
  metadata-only), AD-10 (config-driven TTL), AD-16 (Sanctum retained).
- Spec sections: docs 06, 07, 15/16, 18, 19 §3/§4, 20.

## 4. Scope
### In
- `POST /api/v1/renter/auth/login` — public, throttled, `Tenant` credentials,
  returns a Sanctum bearer token plus tenant metadata and verification status.
- `POST /api/v1/platform/auth/login` — public, throttled, `PlatformAdmin`
  credentials, returns a bearer token plus admin metadata and effective abilities.
- Uniform `INVALID_CREDENTIALS` response (no account enumeration).
- Token expiry from `config('sanctum.expiry_days')`, matching staff login.
- Feature tests, API docs and OpenAPI regeneration for renter/platform surfaces.

### Out
- Renter self-registration without an invite token (F-11 flow unchanged).
- Email verification resend or automatic email delivery (F-11 flow unchanged).
- Multi-origin CORS allow-list — v1 stays on one `FRONTEND_URL` origin with path
  routing (`/staff`, `/renter`, `/platform`).
- Staff login changes, refresh tokens, OAuth2/Passport, schema migrations,
  new dependencies.

## 5. Dependencies
- Requires released: F-01, F-02, F-03, F-06, F-09…F-11, F-16, F-36.
- Blocks: frontend Phase B renter portal and platform admin page.

## 6. Data model changes
None.

## 7. API surface
| Method | Path | Guard | Throttle | Success | Errors |
|--------|------|-------|----------|---------|--------|
| POST | `/api/v1/renter/auth/login` | public | `throttle:6,1` | 200 token + tenant | 401, 422 |
| POST | `/api/v1/platform/auth/login` | public | `throttle:6,1` | 200 token + admin + abilities | 401, 422 |

Both keep the standard `{status, message, data}` envelope.

## 8. Behaviour rules
1. Both endpoints MUST validate `email` (string) and `password` (string, min 6).
2. Credentials MUST be checked with `Hash::check`. Unknown email, wrong password
   and inactive platform admin MUST all return the same `401 INVALID_CREDENTIALS`
   response; no enumeration.
3. Successful login MUST revoke the identity's existing tokens, then issue a new
   Sanctum token with expiry `Carbon::now()->addDays(config('sanctum.expiry_days'))`,
   matching staff login behavior.
4. The renter response MUST NOT allow bypassing email verification:
   `email_verified_at` is returned for UI state, but `AssociateRenterAction`
   continues to reject invitation acceptance until it is set.
5. The platform response MUST include only identity metadata and effective
   `platform.*` abilities; no tenant-scoped data (AD-05).
6. Staff tokens MUST NOT authenticate on either new endpoint, and renter/platform
   tokens MUST NOT authenticate on the staff surface.
7. No route may accept a token in the body/query — tokens are only returned in
   the success payload and sent as `Authorization: Bearer`.

## 9. Test matrix
- Happy path: existing tenant/admin can log in; returned token reaches
  `/renter/dashboard` or `/platform/me` with 200.
- Failure paths: wrong password, unknown email → 401 `INVALID_CREDENTIALS`;
  empty/malformed body → 422.
- Platform inactive admin → 401 `INVALID_CREDENTIALS`.
- Guard separation: staff token cannot use `/platform/*`; platform token cannot
  use `/api/v1/*` staff routes; renter token cannot use staff/platform routes.
- Verification state: unverified renter can log in but still cannot accept an
  invitation.
- Token behavior: prior token is invalidated after a new login.
- No new migration/dependency; OpenAPI renter/platform specs regenerated.

## 10. Configuration
No new config keys. Uses `sanctum.expiry_days` and the existing `throttle:6,1`
limiter already applied to public renter auth routes.

## 11. Exit criteria
- Feature matrix green; full suite green; Pint/CI green; review `APPROVED`.
- Renter and platform OpenAPI regenerated; API doc and docs 06/07/20 updated.
- doc 18 and PROGRESS updated; frontend handoff text emitted.

## 12. Frontend handoff
- Staff base: `/api/v1`; renter: `/api/v1/renter`; platform: `/api/v1/platform`.
  Single origin + path routing recommended; set `FRONTEND_URL=https://app.example.com`.
- Renter onboarding remains: staff invitation token → `POST /renter/auth/register`
  → signed `verification_url` (60 min) → `GET /renter/invitations` →
  `POST /renter/invitations/{id}/accept` with `{token, consent}`.
- New `POST /renter/auth/login` body:
  `{"email":"renter@example.test","password":"..."}`.
  Success:
  ```json
  {
    "status": "success",
    "message": "Login successful",
    "data": {
      "tenant": { "id": 12, "email": "renter@example.test", "email_verified_at": "2026-11-30T09:00:00+00:00" },
      "token": "...",
      "token_type": "Bearer"
    }
  }
  ```
- New `POST /platform/auth/login` body:
  `{"email":"admin@example.test","password":"..."}`.
  Success:
  ```json
  {
    "status": "success",
    "message": "Login successful",
    "data": {
      "admin": { "id": 1, "name": "Admin", "email": "admin@example.test", "role": "lead" },
      "abilities": ["platform.organizations.view", "platform.plans.manage"],
      "token": "...",
      "token_type": "Bearer"
    }
  }
  ```
- Errors: `VALIDATION_ERROR` (422), `INVALID_CREDENTIALS` (401).
  Use the uniform message "The provided credentials are incorrect."
- Store the token per surface (`zoniq-token-staff`, `zoniq-token-renter`,
  `zoniq-token-platform`); never mix surfaces. Tokens expire in 7 days; on 401,
  send the user back to that surface's login page.
- Full examples: `docs/api/F-37-renter-and-platform-auth.md`.
