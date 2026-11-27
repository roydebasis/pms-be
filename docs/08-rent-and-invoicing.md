# 08 — Rent, Invoicing and Rent Increments

## 1. Guiding principle

> **Rent is never a single mutable number.** The lease's `monthly_rent` column is
> a *display cache*. Billing always reads a dated revision. This keeps invoices
> for past periods unchanged when a rent increase is applied later.

Relevant code: `Lease::rentEffectiveOn()`, `Lease::calculateNextRent()`,
`LeaseRentRevision::createFor()`, `GenerateRentChargeAction`,
`ApplyRentIncrementAction`, `RaiseRentIncrementProposalAction`,
`ReviewRentIncrementProposalAction`, `ApplyDueRentIncrementsJob`.

## 2. Data structures

| Table | Role |
|-------|------|
| `leases.monthly_rent` | Cached "current rate" for display/new-charge defaults. Updated by `ApplyRentIncrementAction`; never read by charge generation. |
| `lease_rent_revisions` | Append-only rate history: `monthly_rent`, `effective_from`, `effective_to`, `reason`, `created_by_user_id`. Null `effective_to` = current rate. |
| `rent_charges` | One billed period: `period_start`, `period_end`, `due_date`, `amount_due` (snapshot), `amount_paid`, `late_fee_applied`, `status`. |
| `rent_increment_proposals` | System suggestion + manager decision with full audit trail. |

## 3. Effective rent lookup

`Lease::rentEffectiveOn(Carbon $date): float`

```
revision = rentRevisions()
    .where('effective_from', '<=', date)
    .where(effective_to is null OR effective_to >= date)
    .first()
return revision ? revision.monthly_rent : lease.monthly_rent
```

- Revisions are always ordered by `effective_from` (relation).
- The fallback covers leases created before revisions were introduced/seeded
  (the seeder creates an initial revision at lease start).
- **Every** charge and historical invoice regeneration must go through this
  method (BR-09).

## 4. Recording a rent change

`LeaseRentRevision::createFor($lease, $newRent, $effectiveFrom, $reason)`:

1. Close every currently open revision (`effective_to = null`) with
   `effective_to = effectiveFrom − 1 day`.
2. Insert the new revision with `effective_from`, `monthly_rent`, `reason`,
   `organization_id` from the lease and `created_by_user_id = auth()->id()`.

`ApplyRentIncrementAction::execute()` wraps `createFor()` and additionally updates
`lease.monthly_rent` to the new rate (cache only). Existing `rent_charges` are
**never** touched.

**Invariants:** BR-10 (no overlapping open revisions), BR-20 (history immutable),
NFR-AUD-01 (reason + creator recorded).

## 5. Rent charge generation

`GenerateRentChargeAction::execute(Lease $lease, Carbon $periodStart, Carbon $periodEnd): RentCharge`

Algorithm:

```
rate       = lease.rentEffectiveOn(periodStart)
daysInMonth = periodStart->daysInMonth
daysBilled  = periodStart->diffInDays(periodEnd) + 1   // inclusive
isFullMonth = daysBilled >= daysInMonth
amountDue   = isFullMonth ? rate : round(rate / daysInMonth * daysBilled, 2)
dueDate     = periodStart with day = min(lease.rent_due_day, daysInMonth)
```

Creates a `rent_charges` row with `organization_id = lease.organization_id`,
status `pending`, amount fields as above.

### 5.1 Worked example

Lease rent 1650.00, rent_due_day 1, period 2026-09-15 → 2026-09-30 (September has
30 days):

- `daysBilled = 16`
- `amountDue = round(1650 / 30 * 16, 2) = 880.00`
- `dueDate = 2026-09-01` (day 1 of the *period's* month).

Full month (2026-10-01 → 2026-10-31): `amountDue = 1650.00`, due 2026-10-01.

### 5.2 Open specification points

- No DB uniqueness on `(lease_id, period_start)`; re-running generation for the
  same period can duplicate a charge. **DQ-06 is ACCEPTED / RESOLVED** (Planned — not
  implemented): both a DB unique index on `(lease_id, period_start)` and an
  action-level guard for charges.
- No scheduled job yet that generates monthly charges for all active leases.
  **DQ-07 is now resolved** (org-level configurable schedule, §10; planned, not
  implemented) — `GenerateRentChargeAction` exists but is not called automatically yet.
- If a period spans a revision boundary, the action uses the rate at
  `period_start` for the whole period; splitting a period across rates is not
  specified (accepted simplification; note for tests).

## 6. Charge states and late fees

`rent_charges.status`: `pending` → `partial` → `paid`; `overdue` when unpaid and
past due; `waived` when forgiven.

```
balanceDue() = amount_due + late_fee_applied − amount_paid
isOverdue()  = status != 'paid' && due_date->isPast()
```

- Lease fields `late_fee_grace_days`, `late_fee_type` (`flat`/`percentage`),
  `late_fee_amount` and charge field `late_fee_applied` exist.
- **Missing:** the job/rule that computes and posts a late fee after the grace
  period, and the logic that transitions charge status as payments arrive
  (FR-RENT-13). Payment allocation is specified in doc 9.
- **DQ-08 (ACCEPTED / RESOLVED; Planned — not implemented):** late fee = flat
  `late_fee_amount` (or % of `amount_due` when `late_fee_type=percentage`), applied
  ONCE per charge after `late_fee_grace_days` past due; posted as its own append-only
  ledger line; no compounding; default 0 disables it.

## 7. Rent increment policy (per lease)

| Field | Meaning |
|-------|---------|
| `rent_increment_mode` | `auto` — apply on due date; `manual_approval` (default) — raise proposal; `none` — skip. |
| `rent_increment_percent` | e.g. `10.00` = 10%. Mutually exclusive with flat amount (BR-14). |
| `rent_increment_flat_amount` | e.g. `150.00` added to current rent. |
| `rent_increment_frequency_months` | Default 12; used to advance `next_increment_due_date` after review. |
| `rent_increment_proposal_lead_days` | **New — DQ-43, Planned / not implemented.** Default **7**; `0` = raise on the due date. Number of days *before* `next_increment_due_date` a `manual_approval` proposal is raised. An optional org-level default in `organizations.settings` applies when the lease value is unset. |
| `next_increment_due_date` | Indexed; job now selects `next_increment_due_date − lead_days <= today` (was `<= today`; DQ-43). |

`Lease::calculateNextRent()`:

```
current = rentEffectiveOn(now())
if percent   → round(current * (1 + percent / 100), 2)
elseif flat  → round(current + flat, 2)
else         → current
```

## 8. Daily increment workflow

`routes/console.php`: `Schedule::job(new ApplyDueRentIncrementsJob)->dailyAt('02:00')`.

```
job handle()
  // leadDays is resolved per lease (org default, then 7); shown once here for brevity
  leadDays = lease.rent_increment_proposal_lead_days
             ?? organizations.settings.rent_increment_proposal_lead_days
             ?? 7                                   // DQ-43: default 7 days, 0 = on due date
  Lease::withoutGlobalScopes()
       ->where(status='active')
       ->whereIn(mode, ['auto','manual_approval'])
       ->whereNotNull(next_increment_due_date)
       ->where(next_increment_due_date - leadDays <= today)   // was: <= today
       ->chunkById(100, process each lease)

processLease():
  mode == 'auto'
      // unchanged: auto applies on the due date itself, never early
      if next_increment_due_date > today: return
      newRent = lease.calculateNextRent()
      ApplyRentIncrementAction(lease, newRent, next_increment_due_date, 'Auto-applied annual increment')
      lease.next_increment_due_date += frequency_months
      return
  mode == 'manual_approval'
      if no pending proposal for lease:
          RaiseRentIncrementProposalAction(lease)   // creates proposal + notifies admins NOW (early)
      // else: do nothing (no duplicate spam; due date unchanged until review)
```

**Normative (DQ-43 — ACCEPTED, Planned / not implemented):** a `manual_approval`
proposal is raised up to `rent_increment_proposal_lead_days` days *before* the increment
is due, giving managers time to review. The still-pending-proposal guard is unchanged, so
no duplicate proposals are raised on subsequent daily runs during the lead window. `auto`
mode is deliberately excluded from the early trigger and still applies on the due date
itself.

### 8.1 Raising a proposal

`RaiseRentIncrementProposalAction::execute(Lease $lease)`:
- `current_rent = rentEffectiveOn(now())`
- `proposed_rent = calculateNextRent()`
- `basis = "{percent}% annual increment"` or `"Flat +{flat} increment"`
- `effective_from = lease.next_increment_due_date` — **the original due date, NOT the
  early notice date** (DQ-43). The advanced notice only moves when the proposal is raised;
  it never changes the rent's effective date.
- status `pending`, org copied from lease.
- Notifies all `User`s in the org with roles `org_admin` or `property_manager`
  via `RentIncrementProposalRaised` (mail + database) **at proposal-raise time, i.e. early**
  (DQ-43). The recipient set remains configurable per organization (FR-RENT-15).

### 8.2 Reviewing a proposal

`ReviewRentIncrementProposalAction` (injected into controller methods):

**approve(proposal, reviewer, overrideType?, overrideValue?, note?)**
1. Assert status is `pending` (else 422).
2. Resolve final rent:
   - no override → `proposed_rent`,
   - `fixed` → `round(overrideValue, 2)`,
   - `percentage` → `round(current_rent * (1 + overrideValue/100), 2)`.
3. `ApplyRentIncrementAction(lease, finalRent, effective_from, reason)`.
4. Update proposal: `approved`, `approved_rent`, reviewer, `reviewed_at`, `review_note`.
5. Advance lease `next_increment_due_date` by `frequency_months`.
6. Notify **all tenants** on the lease via `TenantRentIncrementApproved`.

**reject(proposal, reviewer, note?)**
1. Assert pending.
2. Update proposal: `rejected`, reviewer, time, note (rent unchanged, `approved_rent` stays null).
3. Reschedule `next_increment_due_date = now()->addMonth()->startOfMonth()`.

**Effect of DQ-43 on review:** none. On approval the next due date still advances by
`rent_increment_frequency_months`; on rejection it is still rescheduled as in step 3.
The tenant notification (`TenantRentIncrementApproved`) still states the proposal's
`effective_from` — the original due date — not the early proposal date.

### 8.3 Sequence diagram

```mermaid
sequenceDiagram
    participant Cron as Scheduler (02:00)
    participant Job as ApplyDueRentIncrementsJob
    participant Lease as Lease
    participant Action as Increment Actions
    participant DB as Database
    participant Mail as Notifications

    Cron->>Job: dispatch daily
    Job->>Lease: query active leases where (due date - lead days) <= today (chunk 100)
    alt mode = auto
        Job->>Job: guard: due date <= today (auto never applies early)
        Job->>Action: apply new rent on the due date
        Action->>DB: insert revision + update cache + advance due date
    else mode = manual_approval
        Job->>DB: pending proposal exists?
        alt none
            Job->>Action: raise proposal early (default 7 days before due date)
            Action->>DB: insert pending proposal (effective_from = original due date)
            Action->>Mail: notify org_admin / property_manager at raise time
        else exists
            Job->>Job: skip (avoid duplicates)
        end
    end
    Note over DB,Mail: Manager calls approve/reject endpoint
    Manager->>Action: approve (maybe with override)
    Action->>DB: revision + approved_rent + advance due date
    Action->>Mail: notify all tenants
```

## 9. Specification issues in current implementation

These are tracked in doc 13; most relevant here:

1. `ReviewRentIncrementProposalAction::notifyTenants()` type-hints `User` but
   iterates `$proposal->lease->tenants`, which are `Tenant` models → `TypeError`
   on approval. Needs Tenant notification route/type fix.
2. `RaiseRentIncrementProposalAction` uses `User::where(...)->role([...])`; with the
   custom scoped `Role` model this works in a job context only if guard/org
   resolution is correct — jobs have no auth user, so role lookup by name needs a
   Role instance or an explicit org-scoped query (the `where('organization_id', …)`
   on users helps, but `role()` still calls `findByName`). Test this path.
3. No uniqueness guard on charges per period (DQ-06 **ACCEPTED / RESOLVED**: both a DB
   unique index on `(lease_id, period_start)` and an action-level guard; Planned).
4. No automatic monthly charge generation (DQ-07 **resolved** — see §10; still planned),
   late-fee posting (DQ-08 **ACCEPTED / RESOLVED**, Planned) or invoice document rendering
   (FR-RENT-12 / DQ-27 **ACCEPTED / RESOLVED**, Planned; dompdf is installed but unused).
5. Mutual exclusivity of percent/flat increment is not enforced (BR-14).
6. Approving uses `effective_from = lease.next_increment_due_date` from the proposal;
   DQ-09 **ACCEPTED / RESOLVED** applies if reviewed after `effective_from`: clamp the
   new rate's effective date to the review date (later of proposal effective date and
   approval date); no retroactive re-billing; manager may create a separate adjustment
   charge.

## 10. Configured invoice generation and delivery (planned — DQ-07 resolved)

> **Status: Planned feature, not implemented.** DQ-07 is resolved with the recommendation
> below; it is not a statement that a scheduler exists today (`GenerateRentChargeAction`
> still must be called manually — see §5.2 and §9).

Organizations configure, in their own settings (`organizations.settings`, DQ-07), when
rent invoices/charges are generated and delivered:

| Setting | Default | Meaning |
|---------|---------|---------|
| Generation day | 1st of the month | Day on which the period's charges are generated. |
| Generation time | 09:00 | Local time at which the generation job runs. |
| Timezone | Organization's timezone | The day/time above are interpreted in this timezone. |
| Delivery channels | **email + in-app (database)** | Both channels are used; the email carries the PDF invoice. |
| Invoice template | Organization's selected template | Renders the PDF for each charge (FR-RENT-12 / DQ-27; D-15). |
| Failure / retry policy | Max **3 attempts total** (initial delivery + 2 retries); retry intervals **15 minutes, then 1 hour**; a hard bounce stops retries immediately. After final failure: mark delivery `invoice_delivery_failed`, alert org admins in-app and by email, and expose a manual "resend invoice" action. Failed email never suppresses the in-app notification; every outcome is audit-logged. Retries apply to delivery only — never regenerate the charge or re-notify a channel that already succeeded. Generation failures use the same bounded retry/backoff. | **DQ-44 ACCEPTED / RESOLVED** (normative; recommendation accepted 2026-11-24). |

Rules (normative for the planned feature):

1. **Generation** uses the existing `GenerateRentChargeAction` rules in §5 for every
   eligible active lease: rate from `rentEffectiveOn(periodStart)`, proration, and
   `due_date = periodStart` with `min(lease.rent_due_day, daysInMonth)`.
2. **Idempotent per `(lease, period)`** — a re-run of the schedule, or a retried job,
   must not create a second charge (guard/unique index per DQ-06 / D-33 / D-38).
3. **Delivery** generates the invoice PDF (FR-RENT-12, DQ-27) and sends it by email with
   the PDF attached, plus an in-app/database notification (doc 11 N-09). Delivery is
   keyed to the generated charge so retries cannot duplicate either channel.
4. **On generation failure** (e.g. bad rate/revision data, lease no longer active), log
   the failure and retry with the **same bounded retry/backoff** as delivery — **max 3
   attempts total** (initial + 2 retries) at **15 minutes, then 1 hour** — then, after final
   failure, alert admins and **skip that `(lease, period)`** without creating a partial or
   zero-value charge (DQ-44 — ACCEPTED / RESOLVED, normative).
5. **On delivery failure** (e.g. mail outage), retry **delivery only** — **max 3 attempts
   total** (initial delivery + 2 retries) at intervals of **15 minutes, then 1 hour**. A
   **hard bounce stops retries immediately**. After final failure, mark the delivery as
   `invoice_delivery_failed`, alert org admins **in-app and by email**, and expose a manual
   **"resend invoice"** action. A failed email **never suppresses the in-app notification**;
   every outcome is **audit-logged**. Never regenerate the charge or re-notify a channel that
   already succeeded (DQ-44 — ACCEPTED / RESOLVED, normative).
6. Historical invoices are never modified by a retry or by later rent changes (BR-20,
   NFR-REL-01).

### 10.1 Increment proposal notification configuration and blockers

A `manual_approval` due increment raises `RentIncrementProposal` and notifies org
admins/managers via `RentIncrementProposalRaised` (§8.1; doc 11 §2.1). The recipient set
must be **configurable per organization** — at minimum which roles or individuals receive
proposal notifications — rather than hard-coded to `org_admin`/`property_manager`
(FR-RENT-15; Proposed). Two existing defects block this flow and must be fixed first:
**D-25** (`notifyTenants()` type-hints `User` while iterating `Tenant`, breaking approval)
and **D-28** (job-time role lookup fails with no auth user, breaking proposal raising).
**DQ-43 is ACCEPTED / RESOLVED (Planned — not implemented):** the proposal itself is now
raised `rent_increment_proposal_lead_days` days **before** `next_increment_due_date`
(default **7**, `0` = raise on the due date; optional org-level default in
`organizations.settings`) instead of only on/after the due date. This is one early
proposal notification, **not** an additional reminder that duplicates it; `effective_from`
remains the original due date (§8.1) and the tenant approval notification still uses that
effective date (§8.2).
