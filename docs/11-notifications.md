# 11 — Notifications

> **Status note (2026-11-29):** This is the original design snapshot. In-line *Planned — not implemented* labels are historical; the current implementation status is [PROGRESS.md](PROGRESS.md), and all DQ decisions are accepted/resolved.

## 1. Infrastructure

- `notifications` table: `id` (uuid PK), `type`, `notifiable_type`, `notifiable_id`,
  `data` (text), `read_at`, timestamps.
- Both notification classes implement `ShouldQueue` and use `Queueable`.
- `via()` returns `['mail', 'database']` — email plus in-app database notification.
- Mail configuration in `config/mail.php`, `.env.example` uses Mailhog by default;
  Redis queue connection configured.
- `Notifiable` trait on `User` and `Tenant`.

## 2. Implemented notifications

### 2.1 `RentIncrementProposalRaised`
- **Trigger:** `RaiseRentIncrementProposalAction` when a `manual_approval` lease reaches
  its **early-notice point** — `next_increment_due_date − lead_days <= today`, default
  **7 days before** the due date (DQ-43, ACCEPTED / Planned) — and no pending proposal
  exists. The proposal's `effective_from` remains the original due date, not the early
  notice date.
- **Recipients:** all `User`s in the lease's organization with role `org_admin` or
  `property_manager`.
- **Payload:** subject "Rent increment awaiting your approval"; lines for unit
  number, current rent, proposed rent, effective date; action link
  `/rent-increment-proposals/{id}`.
- **Database data:** `{proposal_id, lease_id, current_rent, proposed_rent}`.
- **Queued:** yes.
- **Configurable recipients (Proposed, FR-RENT-15):** the recipient set must be
  configurable **per organization** — at minimum which roles and/or individuals receive
  proposal notifications — instead of being hard-coded to `org_admin`/`property_manager`.
  See doc 8 §10.1.
- **Blocking defects:** this notification is raised by `ApplyDueRentIncrementsJob` /
  `RaiseRentIncrementProposalAction`, whose role lookup fails without an auth user
  (**D-28**); approval is separately broken by `notifyTenants()` type-hinting `User`
  (**D-25**). Both must be fixed before the flow works end to end. Per **DQ-43**
  (ACCEPTED, planned) the proposal is raised early — default **7 days before** the due
  date, configurable per lease with an org-level default — so these notifications are
  delivered at that early raise time. This is the single proposal notification, **not**
  an additional duplicate reminder.

### 2.2 `TenantRentIncrementApproved`
- **Trigger:** `ReviewRentIncrementProposalAction::approve()`.
- **Intended recipients:** all renters on the lease (including co-tenants).
- **Payload:** subject "Your rent is changing"; previous rent, new rent, effective
  date, support note. The effective date is the proposal's `effective_from` — the
  **original increment due date**, not the early proposal/notice date (DQ-43).
- **Database data:** `{proposal_id, lease_id, previous_rent, new_rent, effective_from}`.
- **Queued:** yes.
- **Current defect:** `notifyTenants()` type-hints `App\Models\User` while
  `$proposal->lease->tenants` returns `App\Models\Tenant` instances → `TypeError`
  on approval. Must be corrected (**D-25**, doc 13). The proposal-raising path is blocked
  by **D-28** — fix both before relying on increment notifications.

## 3. Planned notifications

| ID | Event | Recipients | Trigger |
|----|-------|------------|---------|
| N-01 | Rent due reminder | Tenants on lease | Scheduled job, N days before `due_date` (README: `SendRentDueReminder`). |
| N-02 | Rent overdue notice | Tenants + managers | Charge `overdue` / grace period lapsed. |
| N-03 | Lease expiry warning | Managers + tenants | `Lease::isExpiringWithin(N)` (README: `SendLeaseExpiryWarning`). |
| N-04 | Payment received | Tenants/staff | Payment `succeeded` (optional). |
| N-05 | Payment failed | Tenant/staff | Stripe `payment_intent.payment_failed`. |
| N-06 | Maintenance SLA breach | Assigned staff + managers | SLA job (doc 10). |
| N-07 | Maintenance status change | Reporter | Request resolved/closed. |
| N-08 | Proposal rejected | Tenants (optional) | Manager rejects proposal. |
| N-09 | **Rent invoice generated / delivered** | Renters on the lease (tenant notifiables) | Organization's configured generation schedule (FR-RENT-14, DQ-07 resolved); doc 8 §10. |

**N-09 — invoice delivery detail (planned, not implemented):**

- **Trigger:** the configured schedule generates a charge for a `(lease, period)`
  idempotently using `GenerateRentChargeAction` (doc 8 §10, FR-RENT-14). Invoice PDF is
  FR-RENT-12 / DQ-27 **ACCEPTED / RESOLVED** (Planned): store immutable generated PDFs
  (dompdf) at first generation; never regenerate silently; corrections create new versions.
- **Recipients:** the renters on the lease; **channels:** mail (with PDF attached) +
  in-app database notification (§1).
- **Suggested payload keys:** `{charge_id, lease_id, organization_id, period_start,
  period_end, amount_due, due_date, invoice_document_id}` so the SPA can deep-link.
- **Queued:** yes. Delivery is keyed to the charge so a retried job cannot send duplicates.
- **Failure/retry (DQ-44 — ACCEPTED / RESOLVED, normative):** max **3 attempts total**
  (initial delivery + 2 retries) with retry intervals of **15 minutes, then 1 hour**; a
  **hard bounce stops retries immediately**. After final failure, mark the delivery as
  `invoice_delivery_failed`, alert org admins **in-app and by email**, and expose a manual
  **"resend invoice"** action. A failed email **never suppresses the in-app notification**;
  every outcome is **audit-logged**. Retry **delivery only** — never regenerate the charge or
  re-notify a channel that already succeeded. **Generation failures** get the same bounded
  retry/backoff; after final failure, alert admins and skip that `(lease, period)` without
  creating a partial/zero charge.

## 4. Specification rules

- All notifications must be queued (`ShouldQueue`) to keep request times low.
- Notification payloads must include IDs (not just formatted text) so the SPA
  can deep-link.
- Never include sensitive payment identifiers (full Stripe IDs are okay in
  database payloads but avoid PANs — Stripe never returns them).
- Database channel enables an in-app notification centre; a planned endpoint
  `GET /notifications` + `POST /notifications/{id}/read` should be added.
- Mail templates should be plain, responsive Markdown mail (Laravel default).

## 5. Tests required

- Raising a proposal queues notifications to exactly the org's admins/managers.
- With DQ-43 implemented, a `manual_approval` proposal (and its admin/manager notification)
  is raised `rent_increment_proposal_lead_days` days **before** the due date (default 7;
  `0` = on the due date; org-level default when the lease value is unset), and no duplicate
  proposal/notification is sent on later daily runs while one is pending.
- Even when raised early, the proposal's `effective_from` and the effective date in the
  tenant approval notification are the original due date; `auto` mode still applies only
  on the due date.
- Approving a proposal notifies every tenant on the lease (once fixed).
- Notification database rows contain the specified payload keys.
- Queued notifications do not fail when the job runs without an auth user (no
  `auth()` dependency inside notification constructors).
- A re-run of the configured invoice schedule sends no duplicate mail/in-app delivery
  for the same `(lease, period)` (N-09 / FR-RENT-14).
- Proposal-notification recipients resolve from per-organization configuration, and the
  increment flow is verified only after D-25/D-28 are fixed.
