# CHANGELOG.md — Project History

> Meaningful project-level changes documented chronologically.
> Last updated: 2026-08-14

---

## [Unreleased] — Session 2026-08-14 (Notification Module)

### Centralized Notification Framework (per `Proflow_Notification_Module_Implementation.md`)

#### Added

- **Central `NotificationService`** (`components/NotificationService.php`) — single entry point `notify()` for all modules: event validation, recipient resolution (`usersWithProjectRole()`, `projectManagers()` — reuses `project_members`, no parallel RBAC), in-app insert with **dedupe** (`uq_dedupe` unique key), email queueing with delivery tracking, fire-and-forget worker nudge. Fail-safe: notification errors never break the triggering workflow
- **Event model on `notifications`** — new columns: `module`, `event`, `entity_type`, `entity_id`, `actor_id`, `project_id`, `priority` (low/normal/high/critical), `action_url`, `dedupe_key`, `read_at` (+ indexes); legacy `type` kept in sync
- **`notification_emails` queue + delivery log** — statuses `queued/sent/failed/skipped_disabled/skipped_no_config`, pre-rendered HTML body, masked errors
- **Node email worker** (`node-app/notifications/index.js`) — POST `/notifications/process` + 30s poller + `/notifications/health` + `/notifications/test-smtp`; sends queued emails via **nodemailer** (new optionalDependency, graceful when missing); guarded registration in `server.js`; exports `notify()` used by the deployment worker for terminal-state events
- **SMTP as integration** — new `smtp` tool type (Admin → Integrations: host/port/encryption/credentials/from, password never rendered) + master switch `master_config notification.email_enabled` (default off, Admin → Master Data); SMTP test button via node worker
- **Generic email template** — `mail/notification-html.php` (greeting, message, context table incl. status change, action button)
- **Notification page** — `/notification/index`: paginated, All/Unread/Read filters, per-item read/unread, mark-all, Open button navigating to the record
- **Bell dropdown upgrade** — module icons, priority dots, click marks read + navigates to `action_url`, "View all" link, 60s unread-count polling (`notification/unread-count`)
- **New module events** — development (pr_created → TL/PM; changes_requested/approved/merged → assignee), testing (case_submitted/case_approved/case_changes_requested, defect_created → TL/PM, defect_fixed → reporter), deployment (awaiting_approval → PMs; deployed/failed from the node worker → requester + PMs)
- **`NOTIFICATION_WORKFLOW.md`** — architecture, event model, module matrix, recipient rules, email workflow, dedupe, security, extension guide

#### Changed

- The four duplicated private notification helpers (`TaskController`, `SiteController`, design + requirement `DefaultController`) now delegate to `NotificationService` — same call signatures, no behavior break; requirement's direct SwiftMailer send replaced by the queue
- `NotificationController` extended: `index`, `unread`, `unread-count`, `read` returns the action URL; all queries user-scoped (verified: cross-user access is a no-op)
- `Notification` model: relations (actor/project/emails), priority map, module icons; new `NotificationEmail` model

#### Database

- `sql/notification_enhancement_migration.sql` (new, idempotent — applied + re-run verified); `sql/schema.sql` updated (notifications columns, notification_emails, smtp ENUM, master_config seed)

#### Validation

- PHP lint + `node --check` clean; migration applied twice (idempotent); authenticated curl e2e: login self-notification, task_assigned to assignee with action_url + dedupe (repeat assignment skipped), read/unread/mark-all/unread-count APIs, cross-user read blocked, email matrix (disabled → `skipped_disabled`; enabled+no SMTP → `skipped_no_config`; bogus SMTP → `queued` → worker `failed` with masked error while the workflow succeeded); regression 200s on task/development/testing/deployment/design/requirement/admin pages. Smoke data cleaned.

---

## [Unreleased] — Session 2026-08-14 (Admin Git Config)

### Admin Module — Per-Project Git Configuration Page

#### Added

- **Git Config page implemented** — `admin/default/git-config?projectId=N` was a stub ("Content coming soon") behind a working save action; now a full form: provider (GitLab/GitHub/Bitbucket/Azure), server URL, access token (keep-if-blank), group/namespace, repository name, default branch, branch prefix, webhook URL, active toggle — in the standard admin `pf-*` style with provider icons/placeholders and a usage info panel
- **Test Connection** — new AJAX action `git-config-test` reuses the development module's `GitService`: node git service health check + remote verification (`ls-remote`) against the *posted* (unsaved) form values; stored token used when the field is left blank
- **Remove Configuration** — new POST-only `git-config-remove` action with confirmation + audit log
- **Global token fallback** — `GitService::resolveToken()`: when a project's `git_config.access_token` is empty, the active GitLab/GitHub token from Admin → Integrations (`tool_integrations`) is used automatically for clone/push auth, PR create/merge, and Test Connection; a project-level token always wins when set. Git Config page shows the token source ("configured for this project" / "using global token").

#### Fixed

- **Save action hardened** — 404 on unknown project, provider whitelist validation, required `server_url` + `repository_name`, blank access token no longer wipes the stored token, and all columns now saved (`branch_prefix`, `webhook_url`, `is_active` — previously silently dropped)
- **Project-config summary card** — now shows branch prefix and an Inactive badge
- **`GitService::isAvailable()`** — clear message when the node server predates the git routes ("restart node-app/server.js") instead of "Unexpected response"
- **`GitConfig` model** — `getProviderOptions()` / `getProviderLabel()` helpers
- **GitHub integration test always failed with HTTP 403** — `testGitHub()` sent no `User-Agent`, which GitHub's API rejects with 403 ("Request forbidden by administrative rules"); now sends `ProFlow-Admin/2.0` and surfaces GitHub's actual response message on failure. Verified live: `github` and `gitlab` integration tests both pass.

#### Validation

- PHP lint clean; browser-free e2e via authenticated curl: page render, validation rejections (missing repo, invalid provider), save + DB row verified, blank-token preservation, test-connection graceful failure (node git routes not loaded in the running server), POST-only remove, audit log entries, admin pages regression (index/projects/integrations 200). DB left in pre-test state (no config row for project 1).

---

## [Unreleased] — Session 2026-08-13 (Architecture Documentation)

### Added

- **`PROFLOW_ARCHITECTURE_WORKFLOWS.md`** — complete visual documentation generated from source analysis: overall architecture diagram, end-to-end SDLC workflow, module-wise workflows (auth/admin, planning/tasks, requirement, design, development, testing, deployment, maintenance, reporting) with Mermaid state/sequence diagrams, per-module Input→Process→Integration→Outcome→Next-stage tables, role responsibility matrix, integration catalog (OnlyOffice, draw.io, Jira, git providers, Playwright, deploy targets, SMTP), cross-module traceability chain, failure/approval/completion behaviour, and a list of 10 implementation-vs-documentation gaps found during analysis (schema drift, unused statuses, missing role gates).

---

## [Unreleased] — Session 2026-08-13 (Development Redesign)

### Development Module — Git Workflow + Browser Editor (per `Proflow_Generic_Development_Workflow.md`)

#### Added

- **Extended dev task lifecycle** — `open → in_progress → code_review → changes_requested → approved → merged → testing → completed` (+`rejected`); `dev_tasks.status` ENUM extended; transitions seeded into `master_config` and configurable via the existing workflow-config page
- **Commit tracking** — `dev_commits` table + `DevCommit` model; commits recorded manually (`add-commit`) or automatically by the git service (dedupe by hash); commits card on task view
- **Pull request tracking** — `dev_pull_requests` table + `DevPullRequest` model; `add-pr` (manual URL) / `create-pr` (GitLab/GitHub REST API when token configured) / `merge-pr` (API merge or recorded manual merge, TL/PM/admin only) / `update-pr`
- **Node.js git workspace service** (`node-app/git/index.js`) — routes `verify` (ls-remote), `sync` (clone or fetch + ff-only pull), `status` (branch/ahead/behind/changed files), `tree`, `file/read` + `file/write` (path-traversal guarded), `diff`, `branch` (from remote default, no duplicates), `commit` (+ `dev_commits` write-back), `push` (+ log sync), `log`; access tokens masked in all output; guarded registration in `server.js`
- **PHP GitService** (`modules/development/components/GitService.php`) — node HTTP client + provider REST API (GitLab MR / GitHub PR create + merge)
- **Browser workspace** (`workspace.php`) — file tree, Monaco editor (jsdelivr CDN with textarea fallback when offline), line-level diff viewer, stage/commit/push/PR panel, connection status badge, plain-language explanations (§35)
- **Guided workflow UI** — 7-step stepper + next-action card + status hints on task view; module `_header`/`_stepper`/`_next-action` partials reusing `testing-workflow.css`
- **Testing handoff** — merged tasks show a linked-test-cases card (`test_cases.dev_task_id`; no testing-module changes)
- **Reports** — code-review stats (pending/changes-requested/approved/avg review duration), git activity per task, requirement → design → task → branch → commits → PR → testing traceability table
- **`git_config.branch_prefix`** — per-repository branch naming (default `feature/`); `DevTask::getSuggestedBranch()` produces `prefix + DEV-id + slug`

#### Fixed

- **Migration wired up** — `sql/development_enhancement_migration.sql` (written in a prior session) was never applied by code; `modules/development/Module.php` init() now self-applies it idempotently (ENUM, branch_prefix, dev_commits, dev_pull_requests, workflow seeds)
- **Checklist save broken for non-admins** — same-status POST now bypasses transition validation and no longer writes a fake history row
- **Review discipline** — notes are mandatory when transitioning to `changes_requested`
- **POST-only delete** — task deletion no longer possible via GET
- **Security** — project scoping on all new actions; developers can only modify workspaces of tasks assigned to them; file read/write confined to the workspace root; tokens never rendered into views

#### Database

- `sql/development_enhancement_migration.sql` (applied to dev DB 2026-08-13); `sql/schema.sql` updated (dev_tasks ENUM, git_config.branch_prefix, dev_commits, dev_pull_requests)

#### Validation

- PHP lint on all changed files; `node --check` on new JS; migration applied cleanly; git service smoke-tested against a local `file://` remote: clone → branch → write → diff → commit → push → log with deduped `dev_commits` write-back. Browser UI not yet clicked through.

---

## [Unreleased] — Session 2026-08-12 (Deployment Redesign)

### Deployment Module — Workflow Redesign + Tool Integration

#### Added

- **Deployment workflow** — new lifecycle: `planned → awaiting_approval → approved → deploying → deployed`, with `rejected`, `failed`, `rolled_back`, `cancelled` (validated transitions on the model; legacy `in_progress` = alias of deploying)
- **Deployment approval** — environment-driven (`requires_approval` on `deployment_configs`, default ON for UAT/production); approve/reject with reasons; PM/manager role enforced
- **Pre-deployment validation** — `Deployment::getValidationReport()`: version, active env config, optional **testing gate** (`require_testing_gate`: latest completed/closed test run must have no failures and no critical open defects — reuses the testing module's quality data)
- **Async deployment execution** — `deployment_jobs` queue + Node.js worker (`node-app/deployment/`): script adapter (runs any deploy command: SSH/docker/kubectl/ansible) and webhook adapter (Jenkins/GitHub Actions/GitLab CI triggers); execution never blocks a web request
- **Health-check verification** — post-deploy HTTP health check (`health_check_url`, 5 attempts × 5s), deployment success requires script exit 0 + health pass
- **Deployment logs** — per-job captured stdout/stderr, **secrets masked** before persisting; live log viewer with polling on the deployment page
- **Rollback** — creates a new rollback deployment targeting the last successful version; on success the original is marked `rolled_back` with `rollback_version`; full history preserved
- **Retry** — failed deployments re-queue a new job on the same record
- **Environment management UI** — `config-index`/`config-form` (new): environments, deploy scripts, health checks, tool type, approval/gate flags (fixes the config dead end — previously SQL-only)
- **Deployment dashboard** — rebuilt index: stats, per-environment cards (current version, latest status), pending approvals, recent deployments
- **Reports** — failure report (with reasons), duration stats per environment, version history
- **Tool registry** — `tool_integrations` extended: `deploy_script`, `jenkins`, `github_actions`, `gitlab_ci`, `docker`, `kubernetes`, `ansible` (+ field definitions)

#### Fixed

- **IDOR** — status/delete actions now project-scoped; manager role enforced on all mutations; POST-only mutations
- **Unvalidated status writes** — arbitrary `update-status` action removed; transitions validated server-side
- **Checklist bugs** — JSON encoding fixed (raw array broke saves); update no longer wipes the checklist
- **Raw status dropdown** in update form removed (bypassed workflow + timestamps)
- **Rollback semantics** — previously flipped status to rolled_back "to" the same version; now a real rollback deployment with history
- **Schema drift** — `task_id` moved from runtime ALTER hack into `schema.sql`; deployment `Module::init()` now applies all enhancement DDL idempotently

#### Database

- `sql/deployment_enhancement_migration.sql` (new, idempotent — applied and verified); `schema.sql` updated (deployments columns, config columns, `deployment_jobs`, tool_type ENUM)

---

## [Unreleased] — Session 2026-08-12 (Phase 2)

### Testing Module — Automation Adapter Architecture + Playwright Integration

#### Added

- **Automation tool registry** — `tool_integrations.tool_type` ENUM extended (`drawio` fix + `playwright`, `selenium`, `cypress`, `postman`, `jmeter`, `zap`); field definitions for each automation tool; configured via existing Admin → Integrations page
- **Automation mappings** (`automation_mappings` table + `AutomationMapping` model) — test case ↔ tool mapping (test file, identifier, JSON config overrides) per workflow §8; case `automation_status` auto-syncs with active mappings
- **Automation jobs** (`automation_jobs` table + `AutomationJob` model) — async execution queue (queued → running → completed/failed/cancelled) with counters, log, error tracking
- **PHP adapter layer** (`modules/testing/components/`) — abstract `AutomationAdapter` (validateConfiguration / executeTestRun / getExecutionStatus / cancelExecution / isAvailable) + `PlaywrightAdapter`; tool-agnostic factory
- **Node.js automation runner** (`node-app/automation/`) — routes `POST /automation/run` (async 202 dispatch), `GET /automation/status/:id`, `POST /automation/cancel/:id`, `GET /automation/health`; Playwright adapter runs `npx playwright test --reporter=json` per mapped case, parses results, writes `test_executions` (append-only, with `automation_job_id`, `duration_ms`), updates run cases/stats, and stores screenshots/videos/traces as test evidence
- **Automation page** (`testing/default/automation`) — Tools (availability probe), Mappings (CRUD modal), Jobs (progress, cancel) sections
- **Run automation UI** — "Run Automated" button on run view (mapped pending cases), live job polling, per-run job list; automation card on test case view; Automation link on landing header
- **Graceful degradation** — Playwright is an `optionalDependencies` entry; missing tool → clear error, rest of the app (incl. OnlyOffice bridge) unaffected

#### Database

- `sql/automation_migration.sql` (new, idempotent); same changes self-apply via testing `Module::init()` DDL

---

## [Unreleased] — Session 2026-08-12

### Testing Module — Workflow Alignment with `Proflow_Generic_Testing_Workflow_Revised.md` + Bug Fixes + UI Modernization

#### Added

- **Test Plan lifecycle transitions** — `draft → approved → active → completed` (+archived) via new `plan-update-status` AJAX action with validated transitions; stepper + next-action UI on plan view
- **Test Run lifecycle completion** — new `closed` status (`completed → closed`) with review notes, closure timestamp, and exit-criteria evaluation panel (`TestRun::getExitEvaluation()`: counts, pass rate, open/critical defects, readiness checks)
- **`run-start` action** — starts a run (draft/planned → in_progress); fixes previously dead Start buttons
- **Failure Analysis (§15)** — `failure_cause` on test executions (7 causes); a defect is created **only** when the cause is `application_defect`; new `analyze-failure` AJAX action for post-hoc analysis
- **Retest loop (§16)** — defect `fixed` resets linked failed run-cases to `not_run` (ready for retest); a passing re-execution auto-marks `fixed` defects as `verified`; defect transitions now validated (`open → in_progress → fixed → verified → closed`, +rejected/deferred/reopen)
- **Changes Requested review state** — test case review now supports `changes_requested` (with required comments) → rework → resubmit
- **Evidence download** — `evidence-download` action (auth + project scoped); evidence rendered in case view timeline and execution page
- **Test case delete action** — blocked when execution history exists (preserves history per §13)
- **Guided workflow UI** — new `web/css/testing-workflow.css` (stepper, status pills, next-action cards, workflow strip, timeline, empty states) + shared partials `_workflow-header`, `_workflow-stepper`, `_next-action`
- **Landing page rebuilt as single-page overview** — 7-stage clickable workflow strip with live counts, contextual next-action card, stats, execution summary, automation breakdown, open defects, recent runs (absorbs the old standalone test dashboard; `test-dashboard` route now redirects)

#### Fixed

- **Migration SQL syntax** — 6 occurrences of invalid `SET @ column_exists` (space) in `sql/testing_enhancement_migration.sql`; file extended with idempotent ALTERs for `failure_cause`, `review_notes`, `closed_at`, and ENUM extensions (`test_plans.status` +`approved`, `test_runs.status` +`closed`); same changes self-apply via `modules/testing/Module.php` init DDL
- **`TestRun::updateStats()`** — counters never reset → stale counts on retest/status change; `in_progress` run-cases now counted as pending
- **Fatal errors** — `run-edit.php` (`$model->run_id()` method call, missing `getStatusOptions()`), `suite-edit.php` (`$model->suite_id()`)
- **Broken links/actions** — `default/run-start`, `default/landing`, test-case delete posting to `default/index`, dead Jira `href="#"`
- **Filters bouncing** — test-case filter form posted to `default/index` instead of `default/test-cases`
- **Execution page** — Staging-always-selected ternary, run context depending on never-passed GET `project_id`, JS double-escaping of case titles
- **Landing page** — `getProgress()` array used as a number (broken progress bars)
- **Duplicate defects** — every failing execution spawned a new defect; now links the existing open defect for the case
- **Unvalidated status writes** — arbitrary statuses via `save(false)` replaced by transition validation on plans, runs, run-cases, defects
- **Project scoping (IDOR)** — detail actions (case/plan/suite/run/defect view/edit/delete) now verify `project_id`
- **Evidence upload hardening** — extension whitelist, 20MB cap, sanitized filenames, execution ownership check

#### Removed

- `test-dashboard.php` view (merged into landing overview; route redirects)

---

## [Unreleased] — Session 2026-08-11

### Added

- **Testing Module Enhancement (Phase 1) — Generic Test Management Foundation**
  - New database tables: `test_plans`, `test_plan_suites`, `test_suites`, `test_suite_cases`, `test_runs`, `test_run_cases`, `test_evidence`
  - Migration SQL: `sql/testing_enhancement_migration.sql` (9 new tables, 6 altered columns)
  - Test Plans with lifecycle management (draft → approved → active → completed)
  - Test Suites with hierarchical structure and manual case assignment
  - Test Runs with execution orchestration and progress tracking
  - Test Evidence upload system with file attachments (screenshots, logs, documents)
  - Comprehensive Test Dashboard with automation status breakdown
  - Navigation tabs across all testing views for consistent UX

- **Test Plan Models**
  - `TestPlan` — Full AR model with relationships, rules, lifecycle workflow
  - `TestPlanSuite` — Many-to-many relationship between plans and suites

- **Test Suite Models**
  - `TestSuite` — Hierarchical suite management with parent-child relationships
  - `TestSuiteCase` — Many-to-many relationship between suites and test cases

- **Test Run Models**
  - `TestRun` — Run orchestration with status tracking and progress calculation
  - `TestRunCase` — Individual case execution within a run
  - `TestEvidence` — File attachment management for test evidence

- **Test Plan Views**
  - `plan-index.php` — List all test plans with statistics
  - `plan-create.php` — Create new test plan form
  - `plan-view.php` — View plan details with linked suites and cases
  - `plan-edit.php` — Edit plan metadata

- **Test Suite Views**
  - `suite-index.php` — List all test suites with statistics
  - `suite-create.php` — Create new test suite form
  - `suite-view.php` — View suite details with linked test cases
  - `suite-edit.php` — Edit suite metadata

- **Test Run Views**
  - `run-index.php` — List all test runs with progress and pass rate
  - `run-create.php` — Create new test run form
  - `run-view.php` — View run details with case list and status management
  - `run-edit.php` — Edit run metadata and environment settings

- **Test Dashboard View**
  - `test-dashboard.php` — Comprehensive statistics and overview
  - Automation status breakdown (manual/automated/hybrid)
  - Recent test runs with progress visualization
  - Pending manual executions list
  - Quick action buttons

### Changed

- **TestCase Model** — Enhanced with:
  - `execution_type` field (manual/automated/hybrid)
  - `automation_status` field (not_automated/automation_in_progress/automated/failed)
  - New methods: `getExecutionTypeLabel()`, `getAutomationStatusLabel()`, `getSuites()`, `getRunCases()`, `getEvidence()`

- **TestExecution Model** — Enhanced with:
  - `test_run_id` field (links execution to a test run)
  - `automation_job_id` field (for automated execution tracking)
  - `duration_ms` field (execution duration in milliseconds)
  - `evidence_count` field (number of attached evidence files)
  - New relationships: `getTestRun()`, `getEvidence()`, `getDurationFormatted()`

- **DefaultController** — Fully rewritten with:
  - All existing actions preserved (index, create, view, review, execution, etc.)
  - New actions for plans, suites, runs, evidence, dashboard
  - CSRF bypass for new AJAX actions

- **Testing Module UI/UX Redesign** — Based on revised workflow document (`Proflow_Generic_Testing_Workflow_Revised.md`)
  - Landing page (`landing.php`) redesigned with modern card-based design
  - Added workflow progress indicator showing 7 stages: Planning → Suites → Test Cases → Review → Approval → Execution → Results
  - Added contextual next-action card guiding users through workflow stages
  - Clean navigation: sub-pages have title + "Back to Dashboard" link + contextual action buttons
  - No duplicate navigation or redundant pages

- **execution.php View** — Enhanced with:
  - Evidence upload support with file preview
  - Run context support (can be invoked from a test run)
  - File upload to server with progress feedback

- **index.php View** — Updated with navigation tabs for Plans, Suites, Runs, Dashboard

- **plan-index.php, suite-index.php, run-index.php** — Updated with navigation tabs

---

## [Unreleased] — Session 2026-08-05

### Fixed

- **DOCX Generation** — Fixed corrupt document output
  - Changed title level from 0 to 1 (matching working report module pattern)
  - Added fallback default sections when no template exists
  - Fixed artifact grouping to include unmapped artifacts

- **PDF Generation** — Fixed corrupt PDF output
  - Removed `<html><head><style>` wrapper (working example uses raw HTML)
  - Simplified mPDF config to just `['tempDir']` (matching working example)
  - Moved audit log after Output() to not block file delivery

### Added

- **draw.io Integration Configuration**
  - Added `drawio` tool type to admin integrations page
  - Field definitions: embed URL, export URL, save URL
  - Configurable draw.io embed URL from integration settings

- **Design Notification System**
  - `sendNotification()` and `notifyDesignTeam()` helper methods
  - Design approval sends notification to design creator
  - Design rejection sends notification to design creator with comments
  - Artifact submission notifies PM/TL/Admin for review
  - Artifact approval/rejection notifies artifact creator

### Changed

- **DefaultController** — Updated `actionArtifactEditor()` to fetch draw.io config from integration settings
- **artifact-editor.php** — Uses configured draw.io URL from integration settings

---

## [Unreleased] — Design Artifact Enhancement

### Added

- **Design Artifact System**
  - New database tables: `design_artifacts`, `design_artifact_versions`, `design_section_mappings`, `design_document_templates`, `design_requirement_links`
  - Migration SQL: `sql/design_enhancement_migration.sql`
  - 20 artifact types supported (architecture, workflow, sequence, class, ER, etc.)
  - Multiple artifacts per design display

- **Design Artifact Models**
  - `DesignArtifact` — Full lifecycle management with status workflow
  - `DesignArtifactVersion` — Version history with restore capability
  - `DesignSectionMapping` — Artifact type to document section mapping
  - `DesignDocumentTemplate` — Configurable document templates (JSON sections)
  - `DesignRequirementLink` — Traceability between designs and requirements

- **Design Artifact Controller Actions** (18+ new actions)
  - `artifactCreate` — Create new artifact with type selection
  - `artifactView` — View artifact with diagram preview, versions, linked requirements
  - `artifactEdit` — Edit artifact metadata
  - `artifactDelete` — Delete artifact
  - `artifactEditor` — Embedded draw.io diagram editor
  - `artifactSave` — Save diagram XML via AJAX
  - `artifactSubmit` — Submit for review
  - `artifactAssignReview` — Assign reviewer (PM/TL/Admin)
  - `artifactReviewAction` — Approve/Reject with comments
  - `artifactVersionCreate` — Create new version snapshot
  - `artifactVersionRestore` — Restore to previous version
  - `artifactLinkRequirement` — Link requirement to artifact
  - `artifactUnlinkRequirement` — Unlink requirement
  - `generateDesignDocument` — Generate DOCX/PDF from artifacts

- **Design Artifact Views**
  - `artifact-create.php` — Create artifact form
  - `artifact-edit.php` — Edit artifact metadata form
  - `artifact-view.php` — Artifact detail with diagram preview, version history, review section
  - `artifact-editor.php` — draw.io embedded editor with save/submit

- **Design Document Generation**
  - DOCX generation via PHPWord (`generateDesignDocx()`)
  - PDF generation via mPDF (`generateDesignPdf()`)
  - Grouped by artifact type with section headings
  - Accessible from design view page

### Changed

- **DisplayDesign Model** — Added relationships: `getArtifacts()`, `getArtifactsCount()`, `getApprovedArtifacts()`
- **Design View (`view.php`)** — Added artifacts table section with quick actions (Create Artifact, Generate DOCX/PDF)
- **Design Index (`index.php`)** — Added artifacts count column
- **DefaultController** — Added `beforeAction()` to bypass CSRF for 12 AJAX actions

### Fixed

- **CSRF validation blocking AJAX** — Exempted `artifact-save`, `artifact-submit`, `artifact-assign-review`, `artifact-review-action`, `artifact-version-create`, `artifact-version-restore`, `artifact-link-requirement`, `artifact-unlink-requirement`, `widget-save`, `widget-delete`, `widget-reorder`, `approve`
- **draw.io change event** — Added `events: ['change', 'save', 'export']` to configure response so diagram changes are captured in real-time

### Security

- CSRF validation remains enabled for all form submissions
- Only AJAX-only API actions are exempt from CSRF

---

## [v2.0] — Initial Release

### Core Application

- **Yii 2.0.55 / PHP 7.4 / MySQL** architecture
- **45+ database tables** covering full SDLC
- **8 user roles** with project-level overrides
- **Multi-project support** with session-scoped current project

### Modules

- **Admin** — User/project CRUD, access requests, integrations, master data, user manuals, activity logs
- **Requirement** — Document upload, OnlyOffice tagging, baselines, traceability, RTM
- **Design** — Display designs, widgets (14 types), wireframe upload, review workflow
- **Development** — Dev tasks, Kanban board, Git integration, file version tracking, configurable workflows
- **Testing** — Test cases, execution, defect tracking, auto-defect on failure, STR report
- **Deployment** — Environment configs, releases, rollbacks, deployment checklists
- **Maintenance** — Bug fixes, updates, performance, adaptation tracking with 7-step workflow
- **Report** — Progress, RTM, impact analysis, baseline, plan, audit log (DOCX/PDF/CSV export)

### Integrations

- **OnlyOffice** — In-document requirement tagging via Node.js companion server
- **GitLab/GitHub** — Source code management integration
- **Jira** — Issue tracking integration
- **LDAP** — User authentication
- **Slack/MS Teams** — Webhook notifications
- **draw.io** — Diagram editor integration (configurable)

### Infrastructure

- **Node.js companion server** (port 3010) — OnlyOffice callback, file serving, tagging API
- **SwiftMailer file transport** — Email saved to disk for development
- **Apache rewrite** — Pretty URLs via `.htaccess`

### Database

- **8 seeded roles** (admin, pm, tl, developer, tester, ba, designer, guest)
- **8 demo users** with password `Pass@1234`
- **2 demo projects** (E-Commerce Platform, HR Management System)
- **7 SDLC phases** (REQUIREMENT through MAINTENANCE)
- **Master config** — Priorities, statuses, requirement types, defect severities
