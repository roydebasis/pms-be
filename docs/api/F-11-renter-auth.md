## Renter authentication & invitations

- **Feature:** F-11
- **Guard:** public for register/verify, `auth:tenant` for invitations
- **Security:** email verification required before association; explicit
  consent required; invitation token is not an auth credential.

| Method | Path | Auth |
|--------|------|------|
| POST | `/api/v1/renter/auth/register` | public, throttled |
| GET | `/api/v1/renter/auth/verify/{tenant}` | signed URL, throttled |
| GET | `/api/v1/renter/invitations` | `auth:tenant` |
| GET | `/api/v1/renter/invitations/{invitation}` | `auth:tenant` |
| POST | `/api/v1/renter/invitations/{invitation}/accept` | `auth:tenant` |
| POST | `/api/v1/renter/invitations/{invitation}/decline` | `auth:tenant` |

Register body: `token`, `name`, `email`, `password`, `password_confirmation`.
Returns tenant id, bearer token and a signed `verification_url`. Accept body:
`token` and `consent: true`. Invalid/replayed tokens return `404
INVITATION_INVALID`; unverified email returns `422`; missing consent returns
`422 CONSENT_REQUIRED`.
