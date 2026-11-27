# 19 — Agentic Delivery Workflow (AI-assisted feature execution)

> **Status: normative process document.** Applies to every feature in
> [doc 18](18-feature-release-plan.md). No application code is written by this document.
>
> Purpose: make feature work repeatable and reviewable by AI agents. Every step
> produces a file artifact so a fresh agent can resume without re-deriving context.

---

## 1. Principles

1. **One feature at a time.** A confirmation applies to exactly one feature ID.
2. **Spec before code.** The feature spec is written and frozen before implementation starts.
3. **Artifacts over conversation.** If a decision is not in a file, it does not exist.
4. **Stop, don't guess.** Missing decisions, blocked dependencies, or schema conflicts halt work.
5. **Tests are the proof.** A feature is not "done" because code compiles; it is done when its test matrix passes.
6. **Review is a separate step.** The agent that wrote the code does not mark its own review as approved.
7. **The frontend agent is a consumer.** API docs must be sufficient to build UI without reading backend code.

---

## 2. Roles and artifacts

| Role | Input | Output artifact |
|------|-------|-----------------|
| **Product owner** (user) | Feature card in doc 18 | Explicit confirmation `proceed with F-xx` or changes |
| **Orchestrator agent** | Confirmed feature card + docs 13/17/18 | Feature brief quote, task breakdown, stop decisions |
| **Backend agent** | Feature spec | Code, migrations, factories, tests |
| **Test agent** | Feature spec + code | Test suite + coverage/negative-matrix report |
| **Reviewer agent** | Diff + review rubric (§6) | `docs/features/F-xx-review.md` with findings and verdict |
| **Docs/API agent** | Implemented routes/requests/resources | `docs/api/F-xx-*.md` updates + docs 07/16/20 updates |
| **Frontend agent** | `docs/api/*` + doc 20 only | UI implementation (separate workflow, never reads backend internals) |

Artifacts live in:

```
docs/
├── 18-feature-release-plan.md     # what and when
├── 19-agentic-delivery-workflow.md# this process
├── 20-api-documentation-contract.md# API conventions
├── features/
│   ├── F-00-module-skeleton.md
│   ├── F-00-plan.md
│   ├── F-00-review.md
│   └── ...                        # one spec + plan + review per feature
└── api/
    ├── _conventions.md            # stable conventions mirrored from doc 20
    └── F-00-*.md                  # endpoint docs added/updated by the feature
```

`docs/features/` and `docs/api/` are created at the start of F-00 — no feature code
is written until their templates exist.

---

## 3. The per-feature loop

Execute these steps **in order**. Do not skip step 1 or step 7.

| # | Step | Agent | Exit condition |
|---|------|-------|----------------|
| 1 | **Confirm** | Product owner | Exact `proceed with F-xx` received |
| 2 | **Spec freeze** | Orchestrator | `docs/features/F-xx-*.md` written from doc 18 card + relevant docs; scope and out-of-scope explicit |
| 3 | **Plan** | Orchestrator | `docs/features/F-xx-plan.md` lists files, migrations, endpoints, tests, doc updates, risks — **no code yet** |
| 4 | **Implement** | Backend | Modular-monolith conventions; thin controllers; actions per use case; no schema edits to deployed migrations |
| 5 | **Test** | Test agent | Feature test matrix (§5) written and passing; full suite green; Pint clean |
| 6 | **Review** | Reviewer | `docs/features/F-xx-review.md` verdict is **APPROVED** (or findings fixed and re-reviewed) |
| 7 | **Document API** | Docs/API agent | `docs/api/F-xx-*.md` and docs 07/16/20 updated; every route has an example request and response |
| 8 | **Release check** | Orchestrator | DoD (§7) satisfied; status in doc 18 §7 and [PROGRESS.md](PROGRESS.md) updated |
| 9 | **Handoff + wait** | Orchestrator | Frontend handoff payload emitted (§4.4); orchestrator stops and awaits next confirmation |

If step 6 finds a blocking issue, return to step 4. If step 5 fails, fix and rerun
only the narrowest test file, then rerun the full suite.

---

## 4. Templates

### 4.1 Feature spec — `docs/features/F-xx-name.md`

```markdown
# F-xx — <Feature name>

## 1. Confirmation
- Confirmed by: <user> on <date>
- Source card: docs/18 §4 F-xx (quote goal verbatim)

## 2. Goal and user value
<one paragraph>

## 3. Normative references
- Requirement IDs: FR-…, NFR-…
- Decisions: DQ-…, AD-…
- Spec sections: doc §…

## 4. Scope
### In
- …
### Out
- …

## 5. Dependencies
- Requires released: F-…
- Blocks: F-…

## 6. Data model changes
| Table | Change | Migration file | Reversible? |
|-------|--------|----------------|-------------|

## 7. API surface
| Method | Path | Guard | Permission/ability | Success | Errors |
|--------|------|-------|--------------------|---------|--------|

## 8. Behaviour rules
- Numbered, testable rules (RFC-2119 terms)

## 9. Test matrix
- Happy path: …
- Failure paths: …
- Isolation/negative: …
- Idempotency/concurrency: …
- Job/event: …

## 10. Configuration
| Key | Default | Purpose |
|-----|---------|---------|

## 11. Exit criteria
- Copied from doc 18 feature card
```

### 4.2 Implementation plan — `docs/features/F-xx-plan.md`

```markdown
# F-xx — Implementation plan

## Files to create / modify
- app/Modules/... (reason)
- tests/Feature/... (reason)

## Sequence
1. Migration / config
2. Model + factory + scope
3. Action(s) + events
4. Requests + controller + route registration
5. Tests
6. Docs

## Risks and mitigations
- <risk> → <mitigation>

## Decisions still open (must be zero to implement)
- None / <list and stop>
```

### 4.3 Review record — `docs/features/F-xx-review.md`

```markdown
# F-xx — Code review record

- Reviewer: <agent/role>
- Commit/state reviewed: <description>
- Rubric version: doc 19 §6

## Findings
| # | Severity | File:line | Issue | Fix | Status |
|---|----------|-----------|-------|-----|--------|

## Invariant checks
- [ ] Isolation (doc 18 §5.1)
- [ ] Guard separation (§5.2)
- [ ] Client IDs not authority (§5.3)
- [ ] No enumeration (§5.4)
- [ ] Verification + consent (§5.5)
- [ ] Idempotency (§5.6)
- [ ] Envelope + error codes (§5.7)
- [ ] Config over literals (§5.8)
- [ ] Artifacts present (§5.9)
- [ ] Test + Pint green (§5.10)

## Verdict
APPROVED / CHANGES REQUIRED / BLOCKED
```

### 4.4 Frontend handoff payload

Emitted at step 9, written into the feature spec under "## 12. Frontend handoff":

```markdown
## 12. Frontend handoff
- Base path and guard: …
- Endpoint list with auth header name: …
- Request/response examples (canonical JSON, not pseudo-code): …
- Enum values and exact string casing: …
- Error codes with HTTP status and user-facing meaning: …
- Pagination: query params, response keys, default/limit: …
- Loading/empty/error states implied by the contract: …
- Changed contracts since previous release: …
```

The frontend agent reads **only** this plus `docs/api/*` and [doc 20](20-api-documentation-contract.md).
It must never need to open a controller or model to build UI.

---

## 5. Test taxonomy

Every feature's test matrix must be classifiable into these buckets. A feature with
no row in a bucket must justify why in the feature spec.

| Bucket | What it proves | Typical assertion |
|--------|----------------|-------------------|
| **Happy path** | The stated behaviour works | exact response shape and status |
| **Validation** | Bad input is rejected | 422 + `VALIDATION_ERROR` + field key |
| **Authorization** | Actor may only act within scope | 404/403 per doc 18 §5 |
| **Isolation / cross-org** | Org A cannot see Org B | foreign id → 404 on every endpoint |
| **Enumeration resistance** | Existence is never revealed | identical body/status/timing shape |
| **Idempotency / replay** | Repeating an operation is safe | one row/one notification after two calls |
| **Concurrency** | Two simultaneous accept/allocate calls cannot double-apply | row lock / conditional update |
| **State machine** | Only legal transitions occur | replay and illegal edge → uniform invalid |
| **Job / event** | Deferred work is correct and context-safe | `Queue::fake`, `Event::fake`, org context restored |
| **Envelope/contract** | Frontend can parse responses | `status`, `error_code`, `data`/`errors` keys |
| **Regression** | Previously fixed defects stay fixed | D-25…D-28 tests remain green |

Test conventions: Pest + Laravel plugin, factories with states for each enum,
`LazilyRefreshDatabase`, `Notification::fake()`, `Queue::fake()`, HTTP fakes for
Stripe (no live calls), no `sleep()` for timing — use `Carbon::setTestNow()`.

---

## 6. Code review rubric

The reviewer checks, in order:

1. **Spec fidelity** — behaviour matches the frozen feature spec and requirement IDs.
2. **Architecture** — code sits in the right module; controllers thin; no cross-module Eloquent joins; `Shared/` contains only cross-cutting primitives.
3. **Tenancy** — every query is scoped; no `withoutGlobalScopes()` without an explicit org guard; no client-supplied `organization_id` as authority.
4. **Authorization** — policy + query scope used (AD-04); single-record and list checks derive from one predicate; unauthorized → 404.
5. **Identity** — `tenants` for renters, `users` for staff, `platform_admins` for platform; no token crosses guards.
6. **Security** — hashed tokens, no enumeration, constant-time compare, rate limits, no secrets in logs/audit `meta`.
7. **Transactions** — multi-row state changes atomic with conditional updates; idempotency keys; after-commit dispatch of jobs/notifications.
8. **Data integrity** — migrations additive, FKs/indexes/unique constraints present, no destructive edits to deployed migrations.
9. **Config** — no magic numbers; TTLs/schedules/backoff in config.
10. **Tests** — every row of §5 covered; negative tests assert the *uniform* response.
11. **API docs** — every new/changed endpoint documented with exact JSON; error codes in `ApiErrorCode`.
12. **Docs parity** — docs 04/06/07/13/16/17 updated where behaviour/schema changed.

Severity: **Blocker** (isolation, authz, security, data loss), **Major** (contract or test gap),
**Minor** (style/naming). Any Blocker or Major → CHANGES REQUIRED.

---

## 7. Definition of done (per feature)

- [ ] Product confirmation recorded in the feature spec.
- [ ] Feature spec, plan, review record and API doc updates exist.
- [ ] Implementation matches the spec; no out-of-scope changes.
- [ ] Every applicable test bucket in §5 has passing tests.
- [ ] Cross-org matrix re-run for every endpoint touched by the feature.
- [ ] Review verdict is APPROVED with no open Blocker/Major findings.
- [ ] `php artisan test` green; `vendor/bin/pint --dirty --format agent` clean.
- [ ] `php artisan route:list` matches the documented endpoint list (clear route cache if stale).
- [ ] Docs 13/17/18 and [PROGRESS.md](PROGRESS.md) status updated; frontend handoff payload emitted.
- [ ] Orchestrator stopped and awaits the next explicit confirmation.

---

## 8. Prompting conventions for agents

- Start every feature prompt by quoting: `docs/18 §4 <F-xx>`, `docs/19`, and the
  confirmed phrase. This forces the agent to load the right context.
- Reference doc sections by **number and title**, not by memory: e.g.
  `doc 17 §5.2 Workflow B — existing renter`.
- Require the agent to write `docs/features/F-xx-plan.md` **before** any file edit;
  reject a response that jumps straight to code.
- Require `php artisan route:clear` after route changes — a stale route cache has
  already caused false 404s in this project.
- Require single quotes in `php artisan tinker --execute` and prefer tests over
  tinker, per `AGENTS.md`.
- Ask the reviewer agent to use §6 verbatim as its checklist.

---

## 9. Stop rules (agent must halt and ask)

1. The feature card is not confirmed, or a different feature is confirmed.
2. A required predecessor feature is not released.
3. A decision (DQ/AD) affecting the feature is marked open or absent.
4. The feature would change a schema owned by an unreleased feature.
5. A migration would edit an already-deployed migration instead of adding a new one.
6. A new Composer dependency is needed (including the API doc tooling in doc 20 §7) — **never add without approval**.
7. A change would make a token cross API surfaces or weaken isolation.
8. Tests cannot be written without live external services.
9. Docs and code disagree and no decision resolves which is authoritative.

---

## 10. Resuming after interruption

If a session is stopped mid-feature:

1. Read `docs/features/F-xx-*.md` to recover scope and plan.
2. Check `git status`/file timestamps to determine the last completed step.
3. Do **not** re-run a completed step that produced a passing artifact; resume from the earliest unfinished step.
4. Re-run the narrowest test file first, then the full suite, before continuing.
