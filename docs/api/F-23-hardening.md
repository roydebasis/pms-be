## Hardening & release readiness (contract changes)

- **Feature:** F-23
- **Applies to:** every list endpoint on all three API surfaces.

### List envelope

Unchanged fields: `status`, `message`. The `data` field of a list response is
now **always the item array**; pagination state moved to sibling keys:

```json
{
  "status": "success",
  "message": "Success",
  "data": [ /* items for this page */ ],
  "meta": { "current_page": 2, "last_page": 3, "per_page": 20, "total": 45 },
  "links": { "first": "…?page=1", "last": "…?page=3", "prev": "…?page=1", "next": "…?page=3" }
}
```

Clients must read rows from `data` (not `data.data`) and page counts from
`meta`. `per_page` is fixed at 20 for v1; only `?page=` is accepted. A page
beyond the last page returns `data: []`, not an error.

This applies to all index/list endpoints, including properties, leases, units,
renter profiles, users, roles, payments, documents, occupants, guarantors,
maintenance requests, notifications, invitations, plans, support grants and
platform organizations. Fixed catalogues (e.g. available permissions) and
single-object/summary endpoints are unchanged.

### Authorization

Cross-organization ids remain `404` on read, update, delete and action routes;
a paginated list never includes another organization's rows.

### Generated contracts

Regenerate with `composer docs:api`. Scramble infers the `JsonResponse`
signature; the authoritative pagination envelope is this document and
[`_conventions.md`](_conventions.md).
