# Shared kernel

Cross-cutting primitives used by every module. Nothing domain-specific belongs
here.

| Item | Purpose |
|------|---------|
| `ApiResponse` | The single JSON success/error envelope for all API surfaces |
| `Tenancy/` (F-02) | Organization context and the mandatory tenant-scope trait/query scope |
| `Authorization/` (F-09) | Shared authorization primitives, never business rules |
| Clock / Money (F-30) | Deterministic time and decimal money helpers |

Rules:

- A module may import `App\Shared`; `App\Shared` must not import a module.
- Adding a class here requires two modules to need it. Otherwise keep it in the
  owning module.
- Policy decisions and domain rules stay in modules, not in Shared.
