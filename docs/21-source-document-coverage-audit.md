# 21 — Source Document Coverage Audit (finalized)

> **Status: FINALIZED 2026-11-27.** All decisions are accepted; no item in this
> document blocks specification work. Implementation still requires the normal
> per-feature confirmation gate in [doc 18 §6](18-feature-release-plan.md#6-confirmation-gate-protocol).
>
> The two "Advanced" source items — smart/fuzzy payment matching and predictive
> vacancy insights — were **removed from scope** by the product owner. They are
> marked Excluded below and require no decision.

---

## 1. Source and method

- **Source:** `summarized_  Property Mangement System.docx` (785 KB, modified
  2026-11-26). Text extracted from `word/document.xml`; no images, tables,
  headers or footers with content.
- **Source shape:** 16 numbered sections. Section 6 contains no text in the
  source; there is nothing to map for it (record closed).
- **Compared against:** docs 01–20, `docs/features/F-00-*`, `docs/api/*`,
  the current schema and the F-00…F-30 release plan in
  [doc 18](18-feature-release-plan.md).
- **Legend:** **Covered** = in specs/code; **Partial** = related capability
  exists but exact item absent; **Missing** = no code/spec yet but now assigned
  to an approved feature; **Deferred** = source says later; **Excluded** =
  removed from scope by product owner.

**Final tally: 30 Covered · 12 Partial · 19 Missing (all planned) · 1 Deferred · 2 Excluded · 0 Conflict.**

---

## 2. Coverage matrix

### 1. Core Setup Module

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-1.1 | Create property (building/house) | Covered | F-05; docs 03/04 §3.1 | — |
| SD-1.1 | Add units (flat / shop / office) | Partial | F-05 creates units; `units.type` absent | F-26 |
| SD-1.1 | Unit size | Covered | `units.square_feet` | — |
| SD-1.1 | Unit rent amount | Covered | `units.base_rent` | — |
| SD-1.1 | Unit floor | Missing | No `floor` column | F-26 |
| SD-1.1 | Unit status vacant / occupied | Covered | `units.status` (FR-UNIT-03) | — |
| SD-1.2 | One user → multiple properties | Covered | F-05 + F-02 | — |
| SD-1.2 | Separate data per owner/company | Covered | AD-09/DQ-01, `BelongsToOrganization` | — |

### 2. Tenant Management

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-2.1 | Add/edit tenant | Covered | Phase 1 org renter CRUD; F-11 identity workflow | — |
| SD-2.1 | Phone, email | Covered | Phase 1 profile fields | — |
| SD-2.1 | NID optional | Missing | No NID on tenant profile | F-28 |
| SD-2.1 | Emergency contact | Covered | Phase 1 `emergency_contact` | — |
| SD-2.1 | Attach documents (NID, agreement) | Missing | Only lease documents exist (F-19) | F-28 |

### 3. Lease Management

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-3.1 | Tenant ↔ Unit | Covered | F-05 | — |
| SD-3.1 | Start / end date | Covered | `leases.start_date`, `end_date` | — |
| SD-3.1 | Rent amount | Covered | `leases.monthly_rent` + revisions | — |
| SD-3.1 | Billing cycle (monthly) | Partial | Monthly scheduler F-12/F-16; no explicit field | F-12 (document monthly-only constraint) |
| SD-3.1 | Security deposit | Covered | `leases.security_deposit`, refunded; doc 15 | — |
| SD-3.1 | Status active / expired / terminated | Covered | `leases.status` (+ draft/renewal_pending) | — |

### 4. Rent & Invoice System

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-4.1 | Auto-generate monthly invoices | Covered | F-12, F-16, DQ-07/DQ-44 | — |
| SD-4.1 | Manual invoice creation (optional) | Missing | No staff charge-creation endpoint | F-12 |
| SD-4.1 | Invoice statuses Draft / Sent / Paid / Overdue | Partial | Money statuses + separate `delivery_status` (AD-14) | F-16 |
| SD-4.1 | Partial payments | Covered | F-13; doc 09 | — |
| SD-4.1 | Late fees (optional advanced) | Covered | DQ-08, F-12 | — |

### 5. Payment Management

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-5.1 | Manual payment entry | Covered | F-13 | — |
| SD-5.1 | Cash | Covered | `payments.method = cash` | — |
| SD-5.1 | Bank transfer | Partial | `ach` exists; no manual `bank_transfer` + reference | F-27 |
| SD-5.1 | Mobile (bKash / Nagad) | Missing | Not in method taxonomy | F-27 |
| SD-5.1 | Payment history per tenant | Covered | F-18; doc 16 | — |
| SD-5.1 | Attach payment proof | Covered | F-13/F-27: `payment_proofs` with private-disk `path`, `original_name`, `mime`, `size`; signed download URL | — |

### 6.

No source content.

### 7. Notifications & Reminders

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-7.1 | Rent due reminder | Covered | doc 11 N-01; F-22 | — |
| SD-7.1 | Overdue alert | Covered | doc 11 N-02; F-22 | — |
| SD-7.1 | Lease expiry reminder | Covered | doc 11 N-03; F-22 | — |
| SD-7.1 | Email channel | Covered | doc 11, DQ-44 | — |
| SD-7.1 | SMS later via gateway | Deferred | Source says "later"; config seam accepted | F-30 seam only; provider later |

### 8. Dashboard & Reports

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-8.1 | Dashboard: rent collected this month | Partial | doc 07 metric mentioned; not in F-17 scope | F-17 (amended) |
| SD-8.1 | Dashboard: outstanding dues | Covered | F-18 / doc 15 balances | — |
| SD-8.1 | Dashboard: occupancy rate | Partial | `Property::occupancyRate()` implemented, not surfaced | F-17 (amended) |
| SD-8.2 | Report: monthly income | Missing | No report endpoint | F-25 |
| SD-8.2 | Report: property-wise income | Missing | No aggregation | F-25 |
| SD-8.2 | Tenant payment history | Covered | F-18 | — |
| SD-8.2 | Expense vs income | Missing | Needs expenses | F-24 + F-25 |

### 9. Expense Management

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-9.1 | Track property expenses | Missing | No expense entity | F-24 |
| SD-9.1 | Attach receipts | Missing | No expense media | F-24 |
| SD-9.1 | Categorize expenses | Missing | No category enum | F-24 |

### 10. Vacancy Management

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-10.1 | View vacant units | Partial | Unit status filter in F-05 | F-26 |
| SD-10.1 | Vacancy duration tracking | Missing | No `vacant_since` | F-26 |

### 11. Document Management

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-11.1 | Lease agreements | Covered | F-19 | — |
| SD-11.1 | Tenant documents | Missing | No tenant category | F-28 |
| SD-11.1 | Property papers | Missing | No property category | F-28 |

### 12. Multi-User Roles

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-12.1 | Owner / Manager / Accountant | Partial | Templates org_admin/property_manager/landlord; custom roles in F-06 | F-06 (amended) |
| SD-12.1 | View only / edit financials / full access | Partial | Approximate templates, no named bundles | F-06 (amended) |

### 13. Localization (Bangladesh, default English)

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-13.1 | Currency BDT; default English | Covered (decision accepted) | `usd` defaults replaced with `BDT` across docs 01/04/09/15/16/17/20; per-org override in AD-12 | F-30 implements |
| SD-13.1 | Date format | Partial | ISO in API; localized UI format not implemented | F-30 |
| SD-13.1 | VAT/tax (optional) | Missing | Config-driven VAT lines accepted, not built | F-30 |

### 14. Export & Sharing

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-14.1 | Download invoices (PDF) | Covered | F-16 + F-19 | — |
| SD-14.1 | Export reports (CSV/Excel) | Missing | No export endpoint | F-25 |

### 15. System Features

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-15.1 | Audit logs (who changed what) | Partial | Renter/document/invoice audit only | F-29 |
| SD-15.1 | Activity timeline | Missing | No timeline endpoint | F-29 |
| SD-15.1 | Soft deletes | Partial | Properties/units/leases/tenant soft-deleted; financial tables intentionally append-only | None — exception documented in doc 04 §8 |

### 16. Advanced

| ID | Source item | Status | Where covered / gap | Target |
|----|-------------|--------|---------------------|--------|
| SD-16.1 | Auto rent escalation (yearly) | Covered | `rent_increment_frequency_months` default 12 + F-15 | — |
| SD-16.1 | Smart payment matching (AI/fuzzy) | **Excluded** | Removed from scope by product owner 2026-11-27 | None |
| SD-16.1 | Profit per unit/property | Missing | Needs expenses + reports | F-24 + F-25 |
| SD-16.1 | Predictive vacancy insights | **Excluded** | Removed from scope by product owner 2026-11-27 | None |

---

## 3. Approved additions to the release plan (AD-13)

| Feature | Closes | Depends on |
|---------|--------|------------|
| F-24 Expense management | SD-9.1 (3) | F-05, F-03 |
| F-25 Reports & exports | SD-8.2 (3), SD-14.1 | F-24, F-13, F-16 |
| F-26 Unit types, floor, vacancy | SD-1.1 (2), SD-10.1 (2) | F-05 |
| F-27 Payment methods & proof | SD-5.1 (2) | F-13 |
| F-28 Document categories & tenant NID | SD-2.1 (2), SD-11.1 (2) | F-19, Phase 1 |
| F-29 General audit & timeline | SD-15.1 (2) | F-03, F-02 |
| F-30 Localization & BD defaults | SD-13.1 (3), SD-7.1 SMS seam | F-03 |
| Amend F-06 | SD-12.1 (2) | — |
| Amend F-12 | SD-4.1 manual invoice, SD-3.1 billing-cycle constraint | — |
| Amend F-16 | SD-4.1 Draft/Sent mapping (AD-14) | — |
| Amend F-17 | SD-8.1 (2) | — |

---

## 4. Decision register

All decisions below are **ACCEPTED**. No decision is open.

| ID | Decision | Status | Applied in |
|----|----------|--------|------------|
| D-LOC-01 | Default currency `usd` → **BDT** with per-org ISO 4217 override; multi-currency in one charge out of scope | Accepted 2026-11-27 | AD-12; docs 01/04/09/15/16/17/20; F-30 |
| D-LOC-02 | Optional VAT/tax **on invoices** as config-driven lines; no tax filing or general ledger | Accepted 2026-11-27 | AD-12; F-30 |
| D-LOC-03 | SMS as config seam/channel interface now; no gateway dependency | Accepted 2026-11-27 | AD-12; F-30 |
| D-INV-01 | Keep charge money statuses; add separate `delivery_status` (`not_sent`/`sent`/`failed`) | Accepted 2026-11-27 | AD-14; F-16 |
| D-SCOPE-01 | Approve Release 6 (F-24…F-30) and the F-06/F-12/F-16/F-17 amendments | Accepted 2026-11-27 | AD-13; doc 18 §3/§4 |
| D-SRC-06 | Source section 6 contains no content; no action possible or required | Closed 2026-11-27 | §1 above |
| ADV items | Smart/fuzzy payment matching and predictive vacancy insights removed from scope | Removed 2026-11-27 | §2 SD-16.1 (Excluded) |

---

## 5. Bottom line

The core system is fully covered by docs 01–20. The source summary's additional
scope is now specified and assigned: expenses, reports/exports, vacancy
tracking, tenant/property documents, payment proofs and mobile payment methods,
BD localization, and general audit/timeline. Two advanced items were removed by
the product owner. Currency examples across the specification suite are `BDT`.

Progress is tracked in [PROGRESS.md](PROGRESS.md).
