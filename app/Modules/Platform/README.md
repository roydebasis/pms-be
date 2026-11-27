# Platform module

**Feature IDs:** F-01, F-04.

**Owns:** metadata-only read models of organizations/plans, `platform.*`
abilities, platform API controllers and resources.

**Does not own:** operational org data. Platform code must never receive a
`Lease`, `Payment`, `RentCharge` or `OrganizationRenter` model (AD-05).

**Allowed imports:** `App\Shared`, this module only, plus whitelisted metadata
projections.

**Notes:** platform staff see only basic metadata; support access is granted
through the Support module, never via a blanket bypass.
