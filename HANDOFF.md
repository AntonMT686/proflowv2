# HANDOFF.md — OpenCode Session Continuity

> Read this file at the start of every new development session.
> Last updated: 2026-08-14 (Notification Module)

---

## Current Development State

```text
Current Focus:    Notification module — centralized framework (per Proflow_Notification_Module_Implementation.md)
Current Module:   notifications (cross-cutting)
Current Feature:  NotificationService, in-app + email queue, node email worker, bell UI + page, module event wiring
Current Status:   Complete — migration applied, e2e-validated (dedupe, security, email failure matrix), regression clean
```

---

## What Was Completed This Session (2026-08-14, Notification Module)

Centralized notification framework per `Proflow_Notification_Module_Implementation.md`; details in `NOTIFICATION_WORKFLOW.md` and CHANGELOG "Notification Module" entry. Summary:

1. **Core** — `components/NotificationService.php` (`notify()`, recipient resolvers reusing `project_members`, dedupe via `uq_dedupe`, fail-safe); `notifications` extended (module/event/entity/actor/project/priority/action_url/dedupe_key/read_at); `notification_emails` queue+log; `NotificationEmail` model; `sql/notification_enhancement_migration.sql` applied (idempotent).
2. **Email** — `smtp` tool type (Admin → Integrations) + `master_config notification.email_enabled` switch (default off); `mail/notification-html.php`; node worker `node-app/notifications/` (nodemailer optionalDependency, process nudge + 30s poller + test-smtp); statuses queued/sent/failed/skipped_*.
3. **Integration** — legacy helpers (Task/Site/design/requirement) delegate to the service unchanged; new events in development (pr_created → TL/PM, changes_requested/approved/merged → assignee), testing (case review events, defect_created → TL/PM, defect_fixed → reporter), deployment (awaiting_approval → PMs; deployed/failed via node worker → requester + PMs).
4. **UI** — `/notification/index` page (filters, read/unread, mark-all, Open→record); bell dropdown navigates to `action_url`, module icons, priority dots, 60s unread poll; `NotificationController` +index/unread/unread-count; read returns action_url.

**Ops note:** after pulling new node-app worker modules, restart `node server.js` — a stale process keeps the port on Windows even when a new instance prints a successful startup log (verify with `/notifications/health` + `/git/health`).

---

## What Was Completed This Session (2026-08-14, verification pass)

- **Node companion server restarted** (was down; the 2026-08-13 git routes are now live: `/git/health` reports git 2.52.0 + workspace root).
- **`sql/development_enhancement_migration.sql` rewritten to match the applied DB state** and re-run idempotently — OK (dev_commits, dev_pull_requests, 12 dev_workflow seeds, branch_prefix, status ENUM all present).
- **Live e2e re-validation** of the git service against a local `file://` bare repo: verify → clone → branch (`feature/DEV-001-smoke`) → file write → status (untracked detected) → commit (dev_commits insert) → push (branch log synced, dedupe OK) → log. All passed; smoke data cleaned up.
- Lint: all development module PHP + node JS files pass.
- Note: `git diff` returns empty for untracked files (standard git) — workspace UI should rely on the status file list for new files.

---

## What Was Completed This Session (2026-08-14)

### Admin Module — Git Configuration Page (was a stub)

- `modules/admin/views/default/git-config.php` **rewritten** — full repository settings form (provider, server URL, token keep-if-blank, group/namespace, repo, default branch, branch prefix, webhook URL, active toggle) + Test Connection (AJAX) + Remove Configuration; provider icons/placeholders; usage info panel.
- `modules/admin/controllers/DefaultController.php` — `actionGitConfig` hardened (404, provider whitelist, required fields, blank token keeps stored value, saves `branch_prefix`/`webhook_url`/`is_active`); new `actionGitConfigTest` (reuses development `GitService`: health + `verifyRemote` on posted values) and `actionGitConfigRemove` (POST-only).
- `models/ExtraModels.php` — `GitConfig::getProviderOptions()` / `getProviderLabel()`.
- `modules/development/components/GitService.php` — `isAvailable()` reports "Git routes not registered — restart node-app/server.js" on Express 404; **new `resolveToken()`** — empty project token falls back to the active GitLab/GitHub token from Admin → Integrations (used by repo payload + PR create/merge).
- `modules/admin/views/default/project-config.php` — Git summary card shows branch prefix + Inactive badge.
- **Fixed:** GitHub integration test (`testGitHub`) failed with HTTP 403 — GitHub API rejects requests without a User-Agent; now sends `ProFlow-Admin/2.0` and surfaces the provider's real error message.

**Note:** the running node server (port 3010) predates the git routes — restart `node-app/server.js` for Test Connection to succeed end-to-end.

---

## What Was Completed This Session (2026-08-13)

### Development Module — Full Redesign (per Proflow_Generic_Development_Workflow.md)

Phase 0 analysis found: dev module was task CRUD + kanban with **manual text fields** for branch/commit/PR — no real git anywhere. A prior session had written `sql/development_enhancement_migration.sql` but never wired it into code (no models, stale `WorkflowConfig` maps, Module::init didn't apply it, TODO.md never updated).

IDE decision (§13, user-approved): **Monaco Editor + Node.js git workspace service** — not code-server/Theia (too heavy/insecure to embed). Comparison rationale recorded in the session plan file.

Implemented (see CHANGELOG "Development Redesign" entry for the full list):

1. **Workflow** — `open → in_progress → code_review → changes_requested → approved → merged → testing → completed` (+rejected). ENUM extended, transitions seeded/configurable (existing workflow-config page). Notes mandatory for `changes_requested`.
2. **Git service** — `node-app/git/index.js`: verify/sync(clone|ff-pull)/status/tree/file read+write/diff/branch/commit/push/log. Workspaces under `node-app/workspaces/<project>/<repo>/` (gitignored). Tokens masked; path-traversal guarded; `GIT_BIN` resolution for stripped-PATH environments (can override via `PROFLOW_GIT_BIN`); commits written to `dev_commits` with hash dedupe.
3. **PHP** — `GitService` component (node client + GitLab/GitHub PR/MR create+merge REST API); 14 new controller actions (`workspace`, `repo-verify`, `git-*`, `create-pr`, `merge-pr`, `add-commit`, `add-pr`, `update-pr`); CSRF exemptions; project scoping; developer = own tasks only.
4. **UI** — `workspace.php` (file tree, Monaco via CDN with textarea fallback, diff viewer, commit/push/PR panel, connection badge); task view rebuilt with stepper + next-action + commits/PR cards + testing handoff; kanban/index/report updated (new statuses, review stats, git activity, traceability table).
5. **Migration applied to dev DB** (2026-08-13) and smoke-tested end-to-end against a local `file://` bare repo: clone → branch → edit → diff → commit → push → log, dedupe verified, smoke data cleaned up.

### Key files (development)

```
sql/development_enhancement_migration.sql       # applied + verified (predates session, now wired)
sql/schema.sql                                  # UPDATED — dev_tasks ENUM, branch_prefix, dev_commits, dev_pull_requests
modules/development/Module.php                  # REWRITTEN — idempotent enhancement DDL + workflow seeds
modules/development/controllers/DefaultController.php  # UPDATED — 14 new actions, guards, report data
modules/development/components/GitService.php   # NEW — node client + GitLab/GitHub PR API
modules/development/views/default/view.php      # REBUILT — stepper, next-action, commits/PR cards, testing handoff
modules/development/views/default/workspace.php # NEW — Monaco browser workspace
modules/development/views/default/_header.php   # NEW partial (registers testing-workflow.css)
modules/development/views/default/_stepper.php  # NEW partial (copy of deployment's)
modules/development/views/default/_next-action.php # NEW partial (copy of deployment's)
modules/development/views/default/index.php     # UPDATED — new statuses, POST delete
modules/development/views/default/_kanban.php   # UPDATED — 9 status columns
modules/development/views/default/report.php    # UPDATED — review stats, git activity, traceability
node-app/git/index.js                           # NEW — git workspace service routes
node-app/server.js                              # UPDATED — guarded git route registration
models/Models.php                               # UPDATED — DevTask statuses/badges/relations/getSuggestedBranch
models/ExtraModels.php                          # UPDATED — DevCommit, DevPullRequest, WorkflowConfig maps
.gitignore                                      # NEW — vendor/node_modules/workspaces/runtime
```

### Key contracts

- PHP→Node: `POST {nodeServerUrl}/git/<op>` with `{repo: {project_id, provider, server_url, access_token, group_namespace, repository_name, default_branch, branch_prefix}, ...}`. Node builds the authenticated remote URL itself; token never leaves the server side.
- Node→DB: commits inserted into `dev_commits` (dedupe by `commit_hash` per task) on commit/push/log.
- PR create/merge: PHP calls GitLab/GitHub REST directly (token from `git_config`); other providers → manual URL entry (`add-pr`).
- Testing handoff: `test_cases.dev_task_id` (pre-existing column); no testing-module changes.

### What Remains (development)

- [ ] **Browser validation** — click through workspace.php (Monaco load, sync, branch, edit, commit, push) and the rebuilt task view. (Service-level e2e passed 2026-08-14; UI not yet clicked through.)
- [ ] Configure a real `git_config` (Admin → Git Config) to test provider-API PR creation against GitLab/GitHub.
- [ ] Pending enhancements tracked in TODO.md (Monaco vendoring, conflict UI, build/CI hook, Bitbucket/Azure PR API).

### Manual test checklist (development)

1. Admin → Git Config: save a repo (for local testing use a filesystem path or `file://` bare repo)
2. Dev task: create → Start Development → stepper advances
3. Workspace: Sync (clone) → Create Branch (auto `feature/DEV-nnn-slug`) → edit file → diff → commit → push
4. Commits card on task view shows the commit (deduped)
5. Create PR (API if GitLab/GitHub, else Add PR Link) → Submit for Review
6. Reviewer: Request Changes (notes required) → Resume Development → Approve (TL) → Merge → Ready for Testing → Complete
7. Report page: review stats, git activity, traceability rows render
8. Regression: kanban, table filters, workflow-config page, file versions, checklist

---

## Previous Session (2026-08-12) — Deployment + Testing


### Deployment Module — Full Redesign (per Proflow_Generic_Deployment_Workflow_design_implementation.md)

Phase 0 analysis found: status-only deployments (no execution), no environment config UI (SQL-only — module unusable for new projects), IDOR + unvalidated transitions + GET mutations, broken checklist JSON, rollback-to-self semantics.

Implemented (see CHANGELOG "Deployment Redesign" entry for the full list):

1. **Workflow** — `planned → awaiting_approval → approved → deploying → deployed` (+`rejected`, `failed`, `rolled_back`, `cancelled`; legacy `in_progress` = alias). Validated transitions on the `Deployment` model. Environment-driven approval (`requires_approval`, default ON for UAT/prod, PM/manager approves).
2. **Validation gate** — `Deployment::getValidationReport()`: version, active config, optional testing gate (`require_testing_gate` → latest completed/closed test run must have no failures + no critical open defects; reuses testing quality data).
3. **Async execution** — `deployment_jobs` queue; PHP `DeploymentAdapter`/`ScriptAdapter`/`WebhookAdapter` (`modules/deployment/components/`); Node worker (`node-app/deployment/`) runs script (any CLI: ssh/docker/kubectl/ansible) or CI webhook (Jenkins/GitHub Actions/GitLab CI), captures logs (secrets masked), verifies via HTTP health check (5×5s), writes statuses back to MySQL directly.
4. **Rollback** — new deployment targeting last successful version; on success worker marks original `rolled_back` + `rollback_version`. Retry re-queues failed deployments.
5. **UI** — rebuilt all views (guided workflow, reuses testing-workflow.css via module `_header` partial): dashboard with env cards + pending approvals, workflow page (stepper, validation panel, live log viewer, contextual actions), environment management (config-index/config-form — NEW), enhanced report (failures + durations).
6. **Security** — project scoping on all actions, manager-only mutations, POST-only, secret masking in logs, audit trail everywhere.

### E2E validation (live, 2026-08-12)

- Migration applied to dev DB cleanly.
- Success: job → script executed (env vars injected) → secret masked in log → health check pass → `deployed` + timestamps.
- Failure: `exit 1` → `failed` + `failure_reason` "Deploy script exited with code 1".
- Rollback: rollback deployment succeeded → original failed deployment marked `rolled_back` with `rollback_version`.
- Demo rows left in dev DB: config #1 (development env, echo script), deployments #1-3 (9.9.9-smoke series) — delete from UI if unwanted.

### Key files (deployment)

```
sql/deployment_enhancement_migration.sql        # NEW (applied + verified)
sql/schema.sql                                  # UPDATED — deployments/configs columns, deployment_jobs, tool_type ENUM
modules/deployment/Module.php                   # REWRITTEN — idempotent enhancement DDL
modules/deployment/controllers/DefaultController.php  # REWRITTEN — workflow actions (approve/reject/deploy/cancel/retry/rollback/job-status/config-*)
modules/deployment/components/DeploymentAdapter.php   # NEW (abstract + factory)
modules/deployment/components/ScriptAdapter.php       # NEW
modules/deployment/components/WebhookAdapter.php      # NEW (jenkins/github_actions/gitlab_ci)
modules/deployment/views/default/*.php          # ALL REBUILT + _header/_stepper/_next-action partials + config-index/config-form
node-app/deployment/index.js                    # NEW — routes + executor (rollback bookkeeping)
node-app/deployment/scriptAdapter.js            # NEW — spawn, log capture, secret masking, 15min timeout
node-app/deployment/webhookAdapter.js           # NEW — CI trigger, masked URLs
node-app/server.js                              # UPDATED — guarded deployment registration
models/Models.php                               # UPDATED — Deployment workflow (constants, transitions, validation report)
models/ExtraModels.php                          # UPDATED — DeploymentConfig fields/helpers, DeploymentJob model, ToolIntegration deployment types
```

### Phase 2 — Automation Adapter Architecture + Playwright Integration

1. **Database** — `sql/automation_migration.sql` (new, idempotent) + mirrored in testing `Module::init()`:
   - `tool_integrations.tool_type` ENUM extended: `drawio` (was missing from schema.sql!), `playwright`, `selenium`, `cypress`, `postman`, `jmeter`, `zap`
   - `automation_mappings` (case ↔ tool: test_file, test_identifier, config JSON; unique tc+tool)
   - `automation_jobs` (async queue: queued/running/completed/failed/cancelled, counters, log, error)

2. **Models** (`models/ExtraModels.php`) — `AutomationMapping`, `AutomationJob`; `ToolIntegration` tool list + field definitions for automation tools; `TestCase::getAutomationMappings()` relation.

3. **PHP adapter layer** (`modules/testing/components/`) — `AutomationAdapter` abstract base (validateConfiguration/executeTestRun/getExecutionStatus/cancelExecution/isAvailable + node HTTP client) and `PlaywrightAdapter` (payload builder). Factory: `AutomationAdapter::for($toolType)`; only playwright implemented, others return null gracefully.

4. **Controller** (`modules/testing/controllers/DefaultController.php`) — new actions: `automation` (page), `mapping-save`/`mapping-delete` (AJAX, syncs case automation_status), `run-automate` (collects pending run-cases with active mappings, groups by tool, creates jobs, dispatches via adapter), `job-status` (polling), `job-cancel`. CSRF exemptions added.

5. **Views** — new `automation.php` (Tools with availability probe / Mappings CRUD modal / Jobs with cancel); `run-view.php` "Run Automated" button + jobs card + 5s polling until jobs finish; `view.php` automation card; `landing.php` Automation header link.

6. **Node.js runner** (`node-app/automation/`) — `index.js` (routes: `/automation/run` async 202, `/status/:id`, `/cancel/:id`, `/health`; job executor writes executions/run-cases/evidence/run-stats directly to MySQL, same pattern as tagging API); `playwrightAdapter.js` (probe, per-case `npx playwright test --grep … --reporter=json`, JSON report parser, artifact→evidence storage). Registered in `server.js` via guarded require. `playwright` added to `package.json` optionalDependencies.

### Key contracts

- PHP→Node: `POST {nodeServerUrl}/automation/run` with `{job_id}`; node reads job+payload from DB.
- Node→DB: inserts `test_executions` (result/duration_ms/test_run_id/automation_job_id, cycle='automation'), updates `test_run_cases`, recomputes `test_runs` counters, stores artifacts under `web/uploads/test-evidence/` + `test_evidence` rows.
- Playwright NOT installed in this environment — probe returns clear "not installed" message; jobs fail gracefully. Install on runner host: `cd node-app && npm install && npx playwright install`, plus a Playwright test repo configured in Admin → Integrations (repoPath on the runner host, baseUrl, browser).

### Testing Module — Workflow Alignment, Bug Fixes, UI Modernization

Full gap analysis of the testing module against `Proflow_Generic_Testing_Workflow_Revised.md`, then implementation:

1. **Workflow gaps closed (Phase 1 of the revised workflow doc)**
   - Test Plan lifecycle: `draft → approved → active → completed` (+archived) — new `plan-update-status` AJAX action, validated transitions, stepper + next-action UI on plan view. Previously NO transitions existed and `run-create` filtered by `active` plans that could never be activated.
   - Test Run lifecycle: added `closed` status (`completed → closed`) with review notes, `closed_at`, and exit-criteria evaluation (`TestRun::getExitEvaluation()`). New `run-start` action (fixes dead buttons). Transitions validated.
   - Test Case review: added `changes_requested` state (required comments) → rework → resubmit.
   - Failure Analysis (§15): executions capture `failure_cause` (7 causes); a defect is created ONLY for `application_defect`; existing open defect for the case is linked instead of creating duplicates. New `analyze-failure` action.
   - Retest (§16): defect → `fixed` resets linked failed run-cases to `not_run`; a passing re-execution auto-marks `fixed` defects as `verified`. Defect transitions validated (`open → in_progress → fixed → verified → closed`, +rejected/deferred/reopen).
   - Evidence: new `evidence-download` action (auth + project scoped); evidence rendered in case view timeline and execution page.
   - Test case delete action (blocked when execution history exists).

2. **Bug fixes** (all verified by code inspection)
   - Migration SQL: 6x invalid `SET @ column_exists` (space) syntax.
   - `TestRun::updateStats()` stale counters (never reset).
   - Fatals: `run-edit.php` (`$model->run_id()`, `getStatusOptions()`), `suite-edit.php` (`$model->suite_id()`).
   - Broken links: `default/run-start`, `default/landing`, case delete → `default/index`, Jira `href="#"`.
   - Test-case filter form posted to wrong route (`default/index` instead of `test-cases`).
   - Execution page: Staging-always-selected ternary, run context via never-passed GET `project_id`, JS double-escaping.
   - Landing: `getProgress()` array used as number.
   - Unvalidated `save(false)` status writes → transition validation everywhere.
   - IDOR: detail actions now check `project_id`.
   - Evidence upload: extension whitelist, 20MB cap, sanitized filenames.

3. **UI modernization (guided workflow)**
   - New `web/css/testing-workflow.css` (stepper, status pills, next-action cards, workflow strip, timeline, empty states) — shared `proflow.css` untouched.
   - New partials: `_workflow-header.php`, `_workflow-stepper.php`, `_next-action.php` — used by ALL testing pages.
   - `landing.php` rebuilt as the single-page workflow overview: 7-stage clickable strip with live counts, next-action card, stats, execution summary, automation breakdown, open defects, recent runs. Old `test-dashboard.php` deleted; `test-dashboard` route redirects to `default/index`.

### Database changes

- `sql/testing_enhancement_migration.sql` — syntax fixed; appended idempotent section 8B:
  - `test_plans.status` ENUM +`approved`
  - `test_runs.status` ENUM +`closed`, +`review_notes` TEXT, +`closed_at` TIMESTAMP
  - `test_executions` +`failure_cause` VARCHAR(50)
- `modules/testing/Module.php` — now has `init()` DDL that self-applies the new columns/ENUMs (idempotent, try/catch) per project convention. If the migration was already run before this session, the new columns appear automatically on next page load.

---

## Current Implementation

### What Remains

- [ ] **User must run migrations** — `sql/testing_enhancement_migration.sql` (if never run) + `sql/automation_migration.sql`. New columns/tables also self-heal via testing `Module::init()` DDL if base tables exist.
- [ ] **Runtime validation** — Phase 1 + Phase 2 are lint-clean and contract-checked, but NOT yet exercised against a live DB/browser. Status: **implemented but not fully validated**.
- [ ] **Playwright setup on runner host** — `cd node-app && npm install && npx playwright install`; configure Admin → Integrations → Playwright (repoPath on the runner host, baseUrl, browser); map cases; run.
- [ ] Regression testing of pre-existing testing features.
- [ ] Phase 3 (Advanced Analytics & Reporting), bulk suite assignment, run templates, execution comparison — pending.
- [ ] Selenium/Cypress adapter implementations — registry ready, adapters planned.

### Manual test checklist (after migration)

1. Plan: create → approve → activate → complete (stepper + next-action on plan view)
2. Suite: create → add cases; link suite to plan
3. Case: create → submit for review → request changes (comments) → resubmit → approve
4. Run: create (plan preselected from plan view) → add cases → start → execute case (pass) 
5. Fail path: execute (fail) → failure cause required → `application_defect` creates/links defect → other causes create no defect
6. Retest: defect in_progress → fixed (run-case resets to not_run) → re-execute pass → defect auto-verified → close defect
7. Run closure: complete run → exit-evaluation panel → close with review notes → read-only
8. Evidence: upload during execution → visible + downloadable in case view
9. Automation: Admin → Integrations → add Playwright config → Automation page shows "Runner Ready" (requires node-app running + Playwright installed) → map a case → run view → Run Automated → job progresses → execution + evidence recorded
10. Regression: existing case list filters, defects list, STR report still work

### Relevant Files

```
# Database
sql/testing_enhancement_migration.sql           # UPDATED — syntax fix + section 8B (new columns/ENUMs)
sql/automation_migration.sql                    # NEW — automation tools ENUM + mappings + jobs tables
modules/testing/Module.php                      # REWRITTEN — init() DDL self-heals new columns/tables

# Models
models/ExtraModels.php                          # UPDATED — TestPlan, TestRun, AutomationMapping, AutomationJob, ToolIntegration automation types
models/Models.php                               # UPDATED — TestCase (changes_requested badge, getAutomationMappings), TestExecution (failure_cause), Defect (transitions)

# Controller
modules/testing/controllers/DefaultController.php  # UPDATED — workflow actions + automation actions (automation, mapping-save/delete, run-automate, job-status, job-cancel)

# Adapter layer (NEW)
modules/testing/components/AutomationAdapter.php
modules/testing/components/PlaywrightAdapter.php

# Node.js automation runner (NEW)
node-app/automation/index.js                    # Routes + async job executor (direct DB writes)
node-app/automation/playwrightAdapter.js        # Playwright probe/execute/parse/artifacts
node-app/server.js                              # UPDATED — guarded automation route registration
node-app/package.json                           # UPDATED — playwright optionalDependency

# Views
modules/testing/views/default/_workflow-header.php   # NEW partial
modules/testing/views/default/_workflow-stepper.php  # NEW partial
modules/testing/views/default/_next-action.php       # NEW partial
modules/testing/views/default/landing.php            # REBUILT — single-page workflow overview
modules/testing/views/default/automation.php         # NEW — tools/mappings/jobs
modules/testing/views/default/run-view.php           # UPDATED — Run Automated + job polling
modules/testing/views/default/view.php               # UPDATED — automation card
modules/testing/views/default/*.php                  # ALL UPDATED — headers, steppers, next actions, bug fixes
modules/testing/views/default/test-dashboard.php     # DELETED — merged into landing

# Assets
web/css/testing-workflow.css                    # NEW — testing-only styles (proflow.css untouched)
```

---

## Known Issues / Blockers

1. **DB migrations pending** — `testing_enhancement_migration.sql` + `automation_migration.sql`; new schema also self-heals via Module init, but base tables still need the SQL files.
2. **Phase 1 pages not yet browser-tested** — see test checklist above.
3. ~~Playwright not installed~~ — RESOLVED 2026-08-12: installed in `node-app`, validated end-to-end (job → execution → evidence/run stats). Sample repo at `node-app/sample-playwright/`; Playwright integration (id 4) configured to point at it.
4. Pre-existing (unchanged): no .env, file-transport email, debug mode on, empty DB password, static cookie key, MySQL port 3309.

---

## Important Decisions

1. **Failure analysis before defects (§15)** — auto-defect-on-fail removed; defect only when cause = application_defect. This intentionally changes prior behavior to match the revised workflow.
2. **Retest auto-verify** — passing re-execution verifies `fixed` defects automatically (documented in the UI banner).
3. **Single overview page** — test dashboard merged into landing; route kept as redirect for backward compatibility.
4. **Testing-only CSS file** — no changes to shared `proflow.css` or other modules/layouts.
5. **Module init DDL** — new columns/tables self-apply; migration SQL still the canonical source.
6. **Execution history sacred** — executions append-only; cases with history cannot be deleted.
7. **Tool registry = tool_integrations** — automation tools reuse the existing Admin → Integrations page instead of a parallel config system; no Playwright-specific fields on TestCase (mappings table only, per §8).
8. **Node runner writes results directly to MySQL** — same pattern as the existing tagging API; PHP never blocks on automation (jobs are async, §12).
9. **Playwright optional** — `optionalDependencies`; graceful "not installed" errors instead of crashes.

---

## How To Continue

1. Read `PROJECT_CONTEXT.md`, then this file, then `TODO.md`.
2. Run `sql/testing_enhancement_migration.sql` and `sql/automation_migration.sql` in MySQL (port 3309, `proflow_v2`) if the tables don't exist yet.
3. For automation: `cd node-app && npm install && npx playwright install`, restart `node server.js`, configure Admin → Integrations → Playwright.
4. Execute the manual test checklist above in a browser.
5. Fix anything the runtime validation surfaces.
6. Do NOT modify other SDLC modules unless required.
