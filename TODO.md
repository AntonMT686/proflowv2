# TODO.md — Development Progress Tracker

> Updated whenever work is completed or new tasks are identified.
> Last updated: 2026-08-14 (Notification Module)

---

## Completed (latest first)

### Notification Module — Centralized Framework — 2026-08-14

- [x] Central `NotificationService` — event validation, recipient resolution (project_members-based), dedupe (`uq_dedupe`), fail-safe email queueing
- [x] `notifications` event model columns + indexes; `notification_emails` queue/delivery log; idempotent migration applied
- [x] Email channel — `smtp` integration type, `notification.email_enabled` master switch, generic template, node worker (nodemailer, optional), delivery statuses incl. skipped_*
- [x] Legacy notification helpers delegate to the service (task/site/design/requirement) — backward compatible
- [x] New events — development (PR/review/merge), testing (case review, defect created/fixed), deployment (awaiting_approval, deployed/failed via node worker)
- [x] Notification page + upgraded bell (navigation to action URL, unread poll) + APIs (read/unread/mark-all/unread-count)
- [x] E2E validation — dedupe, security (cross-user no-op), email failure matrix, regression 200s; `NOTIFICATION_WORKFLOW.md` written

### Earlier — 2026-08-14

---

## Completed

### Core Application (Pre-existing)

- [x] Project architecture — Yii 2.0.55 / PHP 7.4 / MySQL / Bootstrap 5
- [x] Database schema — 45+ tables covering full SDLC
- [x] Authentication system — Login, logout, session, password reset
- [x] Role-based access control — 8 roles with project-level overrides
- [x] Multi-project support — Project selection, session-scoped current project
- [x] Task management — CRUD, sub-tasks, plan activities, checklist, comments
- [x] Dashboard system — Role-based dashboards (admin, pm, tl, team-member, guest)
- [x] Requirement module — Document upload, OnlyOffice tagging, baselines, RTM
- [x] Design module — Display designs, widgets, wireframe upload
- [x] Development module — Dev tasks, Kanban board, Git integration, file versions
- [x] Testing module — Test cases, execution, defect tracking, STR report
- [x] Deployment module — Environment configs, releases, rollbacks
- [x] Maintenance module — Bug fixes, updates, performance tracking
- [x] Admin module — User/project CRUD, access requests, integrations, master data
- [x] Report module — Progress, RTM, impact analysis, baseline, plan, audit log
- [x] Audit logging — Activity log for all user actions
- [x] Node.js companion server — OnlyOffice callback, file serving, requirement tagging API
- [x] Document generation — DOCX (PHPWord) and PDF (mPDF) for reports

### Design Artifact Enhancement (Previous Sessions)

- [x] Database migration SQL — `sql/design_enhancement_migration.sql` (5 tables created)
- [x] DesignArtifact model — Full AR model with relationships, rules, status workflow
- [x] DesignArtifactVersion model — Version history for artifacts
- [x] DesignSectionMapping model — Artifact type to document section mapping
- [x] DesignDocumentTemplate model — Configurable document templates
- [x] DesignRequirementLink model — Design artifact to requirement links
- [x] DisplayDesign model updated — Added `getArtifacts()`, `getArtifactsCount()`, `getApprovedArtifacts()`
- [x] Artifact controller actions — Create, view, edit, delete, save, submit, assign review, review action
- [x] Artifact version actions — Create version, restore version
- [x] Artifact requirement linking — Link/unlink requirements
- [x] Design document generation — DOCX + PDF from artifacts
- [x] artifact-create.php view — Form for creating new artifacts
- [x] artifact-edit.php view — Form for editing artifact metadata
- [x] artifact-view.php view — Artifact detail with diagram preview, version history, review
- [x] artifact-editor.php view — draw.io embedded editor with save/submit
- [x] view.php updated — Artifacts table section + quick actions
- [x] index.php updated — Artifacts count column
- [x] CSRF bypass — `beforeAction()` exempts 12 AJAX actions
- [x] draw.io integration — Embedded iframe with XML save
- [x] draw.io change event fix — Added `events: ['change']` to configure response

### Session 2026-08-05

- [x] DOCX generation fix — Fixed title level 0→1, matched working report module pattern
- [x] PDF generation fix — Removed HTML wrapper, simplified mPDF config, matched working report module pattern
- [x] draw.io integration configuration — Added to admin integrations page with field definitions
- [x] Design notification system — Added notifications for approval, rejection, submission, review

### Testing Module Enhancement (Phase 1) — 2026-08-11

- [x] Database migration SQL — `sql/testing_enhancement_migration.sql` (9 new tables, 6 altered columns)
- [x] TestPlan model — Full AR model with relationships, rules, lifecycle workflow
- [x] TestSuite model — Hierarchical suite management with parent-child relationships
- [x] TestPlanSuite model — Many-to-many relationship between plans and suites
- [x] TestSuiteCase model — Many-to-many relationship between suites and test cases
- [x] TestRun model — Run orchestration with status tracking and progress calculation
- [x] TestRunCase model — Individual case execution within a run
- [x] TestEvidence model — File attachment management for test evidence
- [x] TestCase model enhanced — Added execution_type, automation_status fields and methods
- [x] TestExecution model enhanced — Added test_run_id, automation_job_id, duration_ms, evidence_count
- [x] Controller rewritten — All existing actions preserved + new actions for plans, suites, runs, evidence, dashboard
- [x] Plan views — plan-index, plan-create, plan-view, plan-edit
- [x] Suite views — suite-index, suite-create, suite-view, suite-edit
- [x] Run views — run-index, run-create, run-view, run-edit
- [x] Test Dashboard view — Comprehensive statistics and overview
- [x] Execution view enhanced — Evidence upload support, run context
- [x] Navigation tabs — Added to all testing views for consistent UX
- [x] UI/UX Redesign — Landing page redesigned based on revised workflow document
  - Modern card-based design with workflow progress indicator
  - Contextual next-action card guiding users through workflow stages
  - Clean navigation: sub-pages have title + back link + contextual action buttons
  - Single unified dashboard (landing.php) as entry point

### Testing Module — Workflow Alignment (Phase 1 completion) — 2026-08-12

- [x] Test Plan lifecycle transitions — draft → approved → active → completed (validated, AJAX + stepper UI)
- [x] Test Run closure — completed → closed with review notes + exit-criteria evaluation panel
- [x] `run-start` action — fixes dead Start Run buttons
- [x] Failure analysis — `failure_cause` on executions; defect only created for `application_defect`; `analyze-failure` action
- [x] Retest loop — defect fixed → run-cases reset to not_run; retest pass auto-verifies fixed defects
- [x] Changes Requested review state — changes_requested → rework → resubmit
- [x] Defect status transition validation (open → in_progress → fixed → verified → closed, +rejected/deferred)
- [x] Duplicate-defect prevention — failing execution links existing open defect for the case
- [x] Evidence download action + evidence display in case view/execution page
- [x] Test case delete action (blocked when execution history exists)
- [x] Guided workflow UI — `testing-workflow.css`, `_workflow-header`/`_workflow-stepper`/`_next-action` partials on all pages
- [x] Landing page = single-page workflow overview (absorbed test dashboard; `test-dashboard` redirects)
- [x] Migration SQL syntax fix (`SET @ column_exists`) + idempotent ALTERs for new columns/ENUMs + Module init DDL
- [x] Bug fixes — updateStats stale counters, run-edit/suite-edit fatals, broken links, filter route, execution page ternary/escaping/run-context, landing getProgress, IDOR scoping, evidence upload hardening

### Testing Module — Automation Architecture (Phase 2) — 2026-08-12

- [x] Automation tool registry — tool_integrations ENUM extended (playwright/selenium/cypress/postman/jmeter/zap + drawio fix), field definitions, admin Integrations page reused
- [x] Automation mappings — `automation_mappings` table/model, case ↔ tool mapping UI, automation_status auto-sync
- [x] Automation jobs — `automation_jobs` table/model, async queue with counters/log
- [x] PHP adapter layer — `AutomationAdapter` base + `PlaywrightAdapter` (modules/testing/components/)
- [x] Node.js automation runner — `node-app/automation/` routes + Playwright execution + result/evidence ingestion
- [x] Automation page — tools/mappings/jobs UI; run-view "Run Automated" + live polling; case-view automation card
- [x] Playwright as optional dependency — graceful degradation when not installed

### Deployment Module — Workflow Redesign + Tool Integration — 2026-08-12

- [x] Deployment lifecycle — planned → awaiting_approval → approved → deploying → deployed (+rejected/failed/rolled_back/cancelled), validated transitions
- [x] Environment-driven approval — requires_approval per env config (default UAT/prod), approve/reject with reasons
- [x] Pre-deployment validation — version, config, optional testing gate (reuses closed test runs + critical defects)
- [x] Async execution — deployment_jobs queue + Node worker (script + webhook adapters), health-check verification
- [x] Deployment logs — captured output, secrets masked, live log viewer
- [x] Rollback — new rollback deployment to last successful version; original marked rolled_back; history preserved
- [x] Retry — failed deployments re-queue
- [x] Environment management UI — config-index/config-form (fixes SQL-only configs)
- [x] Deployment dashboard + reports — env cards, pending approvals, failure report, duration stats
- [x] Bug fixes — IDOR, role checks, POST-only mutations, checklist JSON, status dropdown bypass, schema drift
- [x] E2E validation — success/failure/rollback paths verified against live worker (2026-08-12)

### Development Module — Workflow Redesign + Git Integration + Browser Editor — 2026-08-13

- [x] Analysis per `Proflow_Generic_Development_Workflow.md` — existing module was task CRUD + manual branch/commit/PR text fields; prior session's migration SQL existed but was never wired into code
- [x] Extended lifecycle — `open → in_progress → code_review → changes_requested → approved → merged → testing → completed` (+rejected); `dev_tasks.status` ENUM extended; transitions seeded/configurable via existing workflow-config page
- [x] Module init DDL — `modules/development/Module.php` now self-applies the full enhancement migration (ENUM, `git_config.branch_prefix`, `dev_commits`, `dev_pull_requests`, workflow seeds) idempotently
- [x] DevCommit + DevPullRequest models; DevTask relations (`commits`, `pullRequests`, `openPullRequest`), extended badges/rules, `getSuggestedBranch()`; `WorkflowConfig` status/completion maps updated
- [x] Commit tracking — `add-commit` action (dedupe by hash), commits card on task view
- [x] Pull request tracking — `add-pr` / `update-pr` / `create-pr` / `merge-pr`; GitLab/GitHub REST API create+merge when token configured, manual-URL fallback otherwise; role checks (TL/PM/admin merge)
- [x] Node.js git workspace service — `node-app/git/index.js` (verify/clone/pull ff-only/status/tree/file read-write/diff/branch/commit/push/log), token masking, path-traversal guards, `dev_commits` write-back, guarded registration in `server.js`, GIT_BIN resolution for Windows service environments
- [x] PHP GitService client — `modules/development/components/GitService.php` (node HTTP client + provider REST API)
- [x] Browser workspace — `workspace.php`: file tree, Monaco editor (CDN with textarea fallback), diff viewer, stage/commit/push/PR panel, plain-language guidance (§35), connection status badge (§17)
- [x] Guided workflow UI — stepper + next-action card + status hints on task view; reuses `testing-workflow.css` via module `_header`/`_stepper`/`_next-action` partials
- [x] Review discipline — notes mandatory for `changes_requested`; same-status POSTs no longer fail transition validation (checklist save fix)
- [x] Testing handoff — merged tasks show linked-test-cases card (`test_cases.dev_task_id`, no testing-module changes)
- [x] Reports — code-review stats (pending/changes/approved/avg duration), git activity per task, requirement→design→task→branch→commit→PR→testing traceability
- [x] Security — POST-only delete, project scoping on all new actions, developer can only mutate own tasks' workspaces, tokens never rendered
- [x] E2E validation — migration applied to dev DB; git service smoke-tested against local file:// remote (clone/branch/write/diff/commit/push/log + dedupe verified, 2026-08-13)

---

## Completed (continued)

### Admin Module — Per-Project Git Configuration — 2026-08-14

- [x] Git Config page implemented (was a stub view) — full form: provider, server URL, access token (keep-if-blank), group/namespace, repository, default branch, branch prefix, webhook URL, active toggle
- [x] Save action hardened — 404 check, provider whitelist, required-field validation, all columns persisted (`branch_prefix`/`webhook_url`/`is_active` were silently dropped)
- [x] Test Connection (AJAX) — reuses development `GitService` health check + remote verification on unsaved form values
- [x] Remove Configuration (POST-only, audit-logged)
- [x] `GitConfig::getProviderOptions()` helper; project-config summary card shows branch prefix + inactive badge
- [x] E2E validation via authenticated curl — render/save/validate/test/remove + admin pages regression

---

## In Progress

- [ ] **Database migration execution** — Testing: `sql/testing_enhancement_migration.sql` + `sql/automation_migration.sql`; Deployment: `sql/deployment_enhancement_migration.sql` (applied to dev DB 2026-08-12; new schema also self-applies via Module init DDL)
- [ ] **Browser validation of deployment UI** — workflow pages lint-clean + worker e2e-tested, but UI not yet clicked through in a browser

---

## Pending

### Testing Module Enhancements

- [ ] Regression testing of existing functionality (after migration run)
- [x] Phase 2: Automation Adapter Architecture (Playwright first, tool-agnostic)
- [ ] Phase 3: Advanced Analytics & Reporting
- [x] Automated test execution integration
- [ ] Selenium/Cypress adapter implementations (registry ready, adapters planned)
- [x] Test evidence viewing and download UI
- [ ] Bulk test case assignment to suites
- [ ] Test run templates for common scenarios
- [ ] Execution history comparison between runs

### Deployment Module Enhancements

- [ ] Jenkins-native REST adapter (current: webhook trigger)
- [ ] Kubernetes-native adapter (rollout status via API; current: script-based kubectl)
- [ ] Scheduled deployments (scheduled_at column exists, no scheduler)
- [ ] Deployment strategies beyond in-place (rolling, blue-green, canary)
- [ ] CI/CD pipeline status polling for webhook-triggered deployments

### Design Module Enhancements

- [ ] Verify diagram preview displays saved XML in artifact-view
- [ ] SVG export from draw.io (capture `diagram_svg` field)
- [ ] Design-to-document section mapping UI (seed data exists, no view built)
- [ ] Version restore functionality testing
- [ ] Requirement linking from artifact-view page
- [ ] Design document template management UI

### Development Module Enhancements

- [ ] Browser validation of workspace UI (git service smoke-tested via API; Monaco page not yet clicked through)
- [ ] Monaco editor vendored locally (currently CDN — offline limitation)
- [ ] In-browser conflict resolution UI (currently: detection + guidance only, §30)
- [ ] Build/CI integration after merge (§31 — design allows future hook)
- [ ] Bitbucket/Azure DevOps PR API support (GitLab/GitHub implemented)
- [ ] Full IDE option (code-server/Theia) if terminal/debugger required later

### Infrastructure

- [ ] No `.env` file — Configuration should be externalized for production
- [ ] No test suite — PHPUnit or Codeception tests needed
- [ ] Formal database migration framework — Currently manual SQL + Module::init() DDL
- [ ] SMTP email configuration — Currently uses file transport

---

## Planned

### Future Enhancements

- [ ] Document comparison tool (diff between versions)
- [ ] Export designs to multiple formats (PNG, SVG, PDF)
- [ ] Design collaboration (multi-user editing)
- [ ] Advanced search across all modules
- [ ] Dashboard widget customization
- [ ] Custom report builder
- [ ] API authentication (JWT tokens)
- [ ] Docker deployment setup
- [ ] CI/CD pipeline integration
- [ ] Playwright test automation integration
- [ ] Selenium/Cypress adapter support
- [ ] Test execution scheduling
- [ ] Parallel test execution
- [ ] Test result trend analysis
- [ ] Defect-to-test-case traceability

---

## Known Issues

1. **Testing module migration not run** — 9 new tables and 6 altered columns need to be created in the database.

2. **draw.io embed API** — The `export` action event does not fire reliably. Using `change` event as fallback. Configure must include `events: ['change']`.

3. **No database migrations** — Schema changes require manual SQL execution. Module `init()` DDL is idempotent but not versioned.

4. **File transport email** — Emails saved to `runtime/mail/` instead of being sent via SMTP.

5. **Debug mode hardcoded** — `YII_DEBUG=true` and `YII_ENV=dev` in `web/index.php`.

6. **Empty database password** — Root MySQL user has no password configured.

7. **Static cookie validation key** — `ProFlow-SecureKey-2025-Change-This` should be unique per environment.

8. **Non-standard MySQL port** — Port 3309 instead of default 3306.

9. **CDN dependencies** — Bootstrap 5.3 and FontAwesome 6 loaded from CDN (offline dependency).

10. **design_artifacts.diagram_svg** — Always NULL. Only XML is captured from draw.io.

11. **Bootstrap asset bundles disabled** — Empty bundles in assetManager prevent proper Yii2 asset management.
