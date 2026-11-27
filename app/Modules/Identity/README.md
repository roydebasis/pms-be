# Identity module

**Feature IDs:** F-01, F-06.

**Owns:** staff `users`, `platform_admins`, guards/providers, Sanctum tokens,
platform abilities, staff invitations, custom role templates.

**Does not own:** renter identity (`tenants` belongs to the global identity and
is reached through `Tenancy`), organization membership records, lease access.

**Allowed imports:** `App\Shared`, Laravel/Spatie packages, this module only.

**Notes:** two authenticatable models must never share a token; a staff token
must not work on the renter or platform API surfaces (AD-03).
