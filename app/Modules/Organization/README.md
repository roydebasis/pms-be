# Organization module

**Feature IDs:** F-02, F-04.

**Owns:** organizations, subscription/plans metadata, `organization_user`
memberships, server-resolved active organization, `OrganizationContext`.

**Does not own:** property/lease data, renter profiles, platform admin accounts.

**Allowed imports:** `App\Shared`, this module only.

**Notes:** the active organization is resolved server-side from the
membership/session, never from a client-supplied `organization_id` (AD-09).
