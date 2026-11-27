# F-01 — Platform identity & explicit abilities

## 1. Confirmation

- **Confirmed by:** product owner — `proceed with F-01` (2026-11-27).
- **Source card:** [docs/18 §4 F-01](../18-feature-release-plan.md#f-01--platform-identity--explicit-abilities).

## 2. Goal

Replace the `users.is_platform_admin` boolean and blanket `Gate::before` bypass
with a separate, audited platform identity (`platform_admins`), its own `platform`
guard, explicit `platform.*` abilities and ticket-bound support grants (DQ-02).

## 3. Normative references

DQ-02, AD-03, AD-05, AD-15; docs 05 §3/§9, 06, 13 §5, 18 §4 F-01.

## 4. Scope / out of scope

**In:** migrations for `platform_admins`, `support_grants`, removal of the legacy
column; `PlatformAdminRole` enum; `PlatformAdmin` and `SupportGrant` models,
factories and seeder; `PlatformAbilities` registry; `platform` guard/provider;
`AuthenticatePlatform` middleware; `GET /platform/me`; removal of `Gate::before`;
tests and API docs.

**Out:** platform organization/plan CRUD (F-04), support ticket workflows (F-21),
database-per-tenant provisioning (AD-15).

## 5. Behaviour rules

1. Platform admins are not staff users and have no `organization_id`.
2. A staff token must not authenticate on the `platform` guard; a platform token
   must not authenticate on staff or renter surfaces.
3. Abilities are explicit strings from `PlatformAbilities`; no blanket bypass.
4. Roles: `admin` (`*`), `lead` (metadata + support + audit), `agent` (read
   metadata + grant, but org visibility only through an active support grant).
5. A support grant is active only when not revoked and not expired.
6. Inactive admins have no abilities.
7. Client input never supplies `platform_admin_id`, grant scope or abilities.

## 6. Data model

- `platform_admins`: id, name, email (unique), password, role enum, is_active,
  remember_token, timestamps, soft deletes.
- `support_grants`: id, platform_admin_id, organization_id, nullable lease_id,
  expires_at, nullable revoked_at, nullable reason, timestamps.
- `users`: drop `is_platform_admin`.

## 7. Test matrix

Real-token auth on `/platform/me`; cross-surface token rejection (both
directions); ability middleware allow/deny by role; active/expired/revoked grant
visibility; Gate denies staff and inactive admins; legacy column absent.

## 8. Exit criteria

Doc 18 F-01 exit criteria plus review `APPROVED`, full suite green and Pint clean.
