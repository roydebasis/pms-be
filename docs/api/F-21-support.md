## Platform support grants

- **Feature:** F-21
- **Guard:** `auth:platform`
- **Abilities:** `platform.support.grant` (list/create/show),
  `platform.support.revoke` (revoke)

| Method | Path |
|--------|------|
| GET | `/api/v1/platform/support-grants` |
| POST | `/api/v1/platform/support-grants` |
| GET | `/api/v1/platform/support-grants/{grant}` |
| POST | `/api/v1/platform/support-grants/{grant}/revoke` |

Create body: `platform_admin_id`, `organization_id`, optional `lease_id`,
`expires_at` (future), `reason`. Grant object: `id`, `platform_admin_id`,
`organization_id`, `lease_id`, `expires_at`, `revoked_at`, `reason`, `is_active`.

Agents see only their own grants and only organizations with an active grant;
revocation or expiry denies immediately (404). `support:expire-grants` audits
expired grants hourly. All create/revoke/expire events are appended to
`renter_audit_logs`.
