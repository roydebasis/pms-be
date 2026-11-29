# 10 — Maintenance Requests

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

## 1. Purpose

Track tenant/staff-reported issues against units, with prioritisation, assignment,
communication and SLA monitoring. Schema and models exist; controller is a stub.

## 2. Entity shape

`maintenance_requests` (org-scoped): `unit_id`, `reported_by_user_id`,
`assigned_to_user_id`, `title`, `description`, `category`, `priority`, `status`,
`sla_due_at`, `resolved_at`, timestamps.

Supporting tables:
- `maintenance_request_comments`: `id`, `maintenance_request_id`, `user_id`, `body`.
- `maintenance_request_attachments`: `id`, `maintenance_request_id`, `path`, `original_name`.

Model behaviours (`App\Models\MaintenanceRequest`):
- `unit()`, `reportedBy()` (User), `assignedTo()` (User), `comments()`, `attachments()`.
- `SLA_HOURS` constants: `emergency => 4`, `high => 24`, `medium => 72`, `low => 168`.
- `isSlaBreached()`: true when `status != 'resolved'` and `sla_due_at` is past.

## 3. Enumerations

| Field | Values |
|-------|--------|
| `category` | `plumbing`, `electrical`, `hvac`, `appliance`, `structural`, `pest`, `other` (default) |
| `priority` | `low`, `medium` (default), `high`, `emergency` |
| `status` | `open` (default), `in_progress`, `on_hold`, `resolved`, `closed` |

## 4. Lifecycle

```mermaid
stateDiagram-v2
    [*] --> open: request created
    open --> in_progress: staff starts work
    in_progress --> on_hold: waiting on parts/access
    on_hold --> in_progress: resumed
    in_progress --> resolved: work done (sets resolved_at)
    resolved --> closed: verified/closed
    resolved --> in_progress: reopened
    open --> closed: cancelled
```

Rules:
- Setting `status = resolved` must set `resolved_at = now()`; moving out of
  `resolved` clears it (application rule to implement).
- Assigning `assigned_to_user_id` requires the user to be in the same org.
- `sla_due_at` is set at creation as `created_at + SLA_HOURS[priority]`.
  **DQ-12 ACCEPTED / RESOLVED:** SLA clock = wall-clock hours (`+N` hours by priority)
  in UTC; business-hours calendar deferred (Planned — not implemented).
- SLA breach detection via `isSlaBreached()`; a planned scheduled job should
  notify assignees/managers for breached requests.

## 5. Access rules

| Persona | Visibility | Permission |
|---------|------------|------------|
| org_admin / property_manager | All requests in org | `maintenance_requests.view`, `.create`, `.update`, `.assign` |
| landlord | All requests in org (read-only) | `maintenance_requests.view` |
| maintenance_staff | Only assigned requests | `maintenance_requests.view_assigned`, `.update_assigned` |
| renter | Own requests / requests for their unit | `maintenance_requests.view_own`, `.create` |

**Note:** no `MaintenanceRequestPolicy` exists yet; the controller must enforce
these (global scope gives org isolation, but not per-user/assigned filtering).
Renter creation on the `tenant` guard needs mapping from Tenant → unit via leases.

## 6. API specification (to implement)

| Method | Path | Behaviour |
|--------|------|-----------|
| GET | `/maintenance-requests` | List; filters `status`, `priority`, `category`, `assigned_to`, `unit_id`; staff sees assigned-only. |
| POST | `/maintenance-requests` | Create with `unit_id`, `title`, `description`, `category`, `priority`; set reporter, SLA. |
| GET | `/maintenance-requests/{id}` | Show with comments + attachments. |
| PUT/PATCH | `/maintenance-requests/{id}` | Update status/assignment/priority; set/clear `resolved_at`. |
| DELETE | `/maintenance-requests/{id}` | Delete (hard delete; cascades to comments/attachments). |
| POST | `/maintenance-requests/{id}/comments` | Add comment (`body`) as current user. |
| POST | `/maintenance-requests/{id}/attachments` | Upload file (multipart); store via `path`, `original_name` on the private disk. Not wired yet — planned. |
| POST | `/maintenance-requests/{id}/assign` | Set `assigned_to_user_id` (or use PATCH). |

## 7. Comments and attachments

- The current `user_id` FK only accepts staff users. **DQ-13 ACCEPTED / RESOLVED:**
  maintenance comments/attachments use a polymorphic author (`User` or `Tenant`) so
  renters can participate (Planned — not implemented).
- Attachments store a storage `path` and `original_name` on the private disk;
  validation should limit file types/sizes. No media-library package is used.
- Both cascade on request deletion.

## 8. SLA job (planned)

`CheckMaintenanceSlaJob` (daily/hourly): find unresolved requests with
`sla_due_at < now()`, mark/flag breach and notify assigned user + org managers
(notification class to be added). Reuse `isSlaBreached()`.

## 9. Tests required

- Creating an emergency request sets 4-hour SLA; `isSlaBreached()` flips after due time.
- Resolving sets `resolved_at`; breached-status logic stops after resolution.
- Maintenance staff cannot list unassigned requests.
- Comments/attachments cascade when a request is deleted.
- Cross-org unit assignment is rejected.
