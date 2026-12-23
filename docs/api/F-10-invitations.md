## Staff renter invitations

- **Feature:** F-10
- **Guard:** `auth:sanctum` + `resolve.organization` + `check.plan`
- **Permission:** `users.invite`
- **Security:** the response text is always
  `If an account exists, instructions have been sent; otherwise an invitation to register has been sent.`
  It never reveals whether a global renter account exists. Raw tokens are
  returned once in the API response (no mailer in v1); only their SHA-256 hash
  is stored.

| Method | Path |
|--------|------|
| GET | `/api/v1/renter-invitations` |
| POST | `/api/v1/renter-invitations` |
| POST | `/api/v1/renter-invitations/{renterInvitation}/resend` |
| POST | `/api/v1/renter-invitations/{renterInvitation}/cancel` |

`GET /renter-invitations` returns the active organization's invitations in the
standard paginated envelope (`?page=`, 20 per page, newest first), with optional
`status` filter `pending|accepted|declined|expired|cancelled`. Rows include the
invitation fields plus `name` and `phone` from the linked renter profile. A
foreign organization's invitations are never returned.

Create body: `name`, `email`, `phone`, optional `lease_id`. The server creates
or reuses the org-specific renter profile and decides internally whether the
invitation is `new_renter` or `existing_renter`.

Success `201` data:
```json
{
  "invitation": {
    "id": 1,
    "organization_id": 1,
    "organization_renter_id": 1,
    "email": "renter@example.test",
    "name": "Riley Renter",
    "phone": "555-0100",
    "invitation_type": "new_renter",
    "status": "pending",
    "expires_at": "2026-12-04T00:00:00.000000Z",
    "accepted_at": null
  },
  "invitation_token": "<raw token, shown once>"
}
```

Resend rotates the token and extends expiry; the old hash stops working.
Cancel is allowed only while pending. Both append `invitation.resent` /
`invitation.cancelled` audit events. Foreign org ids return `404`.

A scheduler command `renter:expire-invitations` runs hourly and transitions
expired pending invitations to `expired` with an audit event. Renter-side
review/accept/decline is F-11.
