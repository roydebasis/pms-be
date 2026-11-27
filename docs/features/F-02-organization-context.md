# F-02 — Staff multi-company & active organization

## 1. Confirmation

- **Confirmed by:** product owner — `proceed with F-02` (2026-11-27).
- **Source card:** [docs/18 §4 F-02](../18-feature-release-plan.md#f-02--staff-multi-company--active-org).

## 2. Goal

Let one staff user belong to several organizations and carry a **server-resolved
active organization** per token/session (DQ-01). All scoping reads `TenantContext`
(AD-15); no business logic treats `users.organization_id` as authority.

## 3. Scope / out of scope

**In:** `organization_user` pivot + model, `TenantContext` value object,
`OrganizationContext` resolver (token → session → first membership),
`ResolveOrganization` middleware and Context propagation to jobs, active org on
Sanctum tokens, login/register payload with available organizations,
`POST /organizations/{organization}/activate`, global scope/auto-fill rewired to
the context, backfill from legacy `users.organization_id`, tests and API docs.

**Out:** staff CRUD/role assignment (F-06), actual database switching (AD-15),
renter identity changes.

## 4. Behaviour rules

1. Membership is the authority for "which organizations may this user access".
2. Active org resolves from hidden Context (jobs), then the Sanctum token's
   `active_organization_id`, then session, then the user's first active membership.
3. A client cannot supply the active organization except through the activate
   endpoint, which validates membership.
4. Switching org affects only the current token/session; another token for the
   same user keeps its own active org.
5. Foreign org ids resolve to 404 for scoped endpoints.
6. `users.organization_id` is retained only as legacy fixture data and is
   backfilled into the pivot; it is never read by the scope or resolver.
7. `TenantContext.connection` is always null today (AD-15).

## 5. Test matrix

Login/register payload; per-token org switching; non-member activation 404;
scoped lists follow active org; auto-fill uses context; job context propagation;
legacy column no longer drives scoping; full suite + OpenAPI regeneration.
