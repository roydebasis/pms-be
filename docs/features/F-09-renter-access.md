# F-09 — Renter access control

Confirmation: batch `proceed till f-10`. Status: implementing.

Deliverables: `RenterLeaseAccess` single-record predicate and `LeaseVisibility`
query scope sharing one derivation from `tenant → profile → lease_renters →
lease`; 404 semantics for unauthorized ids; parity test between detail and list
checks; tests and docs. Read-only tenancies are visible for reads but rejected
for writes. No renter endpoints are added until F-11.
