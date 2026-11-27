# Tenancy module

**Feature IDs:** F-05, F-07…F-11, F-17…F-20, F-26, F-28.

**Owns:** properties, units, leases, org renter profiles, effective-dated
memberships, occupants, guarantors, invitations, document categories, renter
access policy and query scope.

**Does not own:** invoices/payments (Billing), expenses (Expense), platform
metadata (Platform), global renter account credentials (Identity/Tenant model).

**Allowed imports:** `App\Shared`, this module only. Billing data is read via a
contract, never by querying Billing models directly.

**Notes:** authorization derives from `tenant → profile → membership → lease`;
unauthorized ids resolve to 404 (AD-04, doc 17 §6.2).
