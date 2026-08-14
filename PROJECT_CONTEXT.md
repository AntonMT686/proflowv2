# PROJECT_CONTEXT.md — ProFlow v2.0

> Master project knowledge document. Source of truth for architecture, modules, and implementation.
> Last updated: 2026-08-14

---

## 1. Project Overview

| Attribute | Value |
|-----------|-------|
| **Name** | ProFlow v2.0 |
| **Type** | Role-Based SDLC Project Management System |
| **Purpose** | End-to-end software development lifecycle management with full traceability |
| **Architecture** | Monolithic Yii2 PHP application + Node.js companion server |
| **Database** | MySQL (`proflow_v2`) |
| **Frontend** | Server-rendered PHP views + Bootstrap 5.3 + jQuery + Chart.js |
| **Timezone** | `Asia/Kolkata` (IST, UTC+5:30) |
| **PHP Version** | >= 7.4 |

---

## 2. Technology Stack

### Backend

| Component | Technology | Version |
|-----------|-----------|---------|
| Framework | Yii 2 | ~2.0.48 (locked to 2.0.55) |
| Language | PHP | >= 7.4 |
| ORM | Yii2 ActiveRecord | Built-in |
| Auth | Yii2 RBAC (`yii\rbac\DbManager`) | Database-stored |
| Session | PHP file-based sessions | Timeout: 86400s (24h) |
| Mailer | Yii2 SwiftMailer | File transport (no SMTP) |
| Document Gen | PHPWord | ^1.0 |
| PDF Gen | mPDF | ^8.2 |
| Spreadsheet | PhpSpreadsheet | ^1.29 |
| XSS Protection | voku/anti-xss | ^4.1 |
| Filesystem | League/Flysystem | ^1.1 |

### Frontend

| Component | Technology | Version |
|-----------|-----------|---------|
| CSS Framework | Bootstrap 5.3 (CDN) | 5.3.2 |
| Icons | FontAwesome 6 (CDN) | 6.5 |
| Charts | Chart.js | 4.4 |
| Form Widgets | Kartik (Select2, FileInput, DateControl, TreeManager, Grid) | @dev |
| Rich Text | TinyMCE | ~1.1 |
| Grid | Kartik GridView | @dev |
| Font | Inter (Google Fonts) | CDN |

### Node.js Companion Server

| Component | Technology | Version |
|-----------|-----------|---------|
| Runtime | Node.js | Any (Express 5.x) |
| Framework | Express.js | ^5.1.0 |
| Database | mysql2 | ^3.20.0 |
| Document Parser | Mammoth | ^1.9.0 |
| File Upload | Multer | ^2.1.0 |
| Filesystem | fs-extra | ^11.3.0 |
| CORS | cors | ^2.8.6 |
| Port | 3010 | |

### Database

| Component | Technology |
|-----------|-----------|
| Engine | MySQL |
| Connection Port | 3309 (non-standard) |
| Charset | utf8mb4 |
| Schema | `proflow_v2` |
| Tables | 54+ (25 core + 5 design enhancement + 9 testing enhancement + migrations) |
| Migration | Manual SQL (`sql/schema.sql`) + Module `init()` DDL |

---

## 3. Repository Structure

```
proflow/
├── config/                    # Application configuration
│   ├── web.php                # Main web app config (modules, components, URL rules)
│   ├── db.php                 # Database connection (MySQL:3309/proflow_v2)
│   └── params.php             # Application parameters, 3rd-party URLs, roles
├── controllers/               # Root controllers
│   ├── SiteController.php     # Login, logout, project selection, profile
│   ├── TaskController.php     # Task CRUD, plan activities, import/export
│   ├── DashboardController.php# Role-based dashboard routing
│   └── NotificationController.php # AJAX notification read/unread
├── models/                    # All domain models (consolidated)
│   ├── User.php               # Identity model with role helpers
│   ├── Project.php            # Project model
│   ├── LoginForm.php          # Login form
│   ├── ChangePasswordForm.php # Password change form
│   ├── PasswordResetRequestForm.php
│   ├── ResetPasswordForm.php
│   ├── Models.php             # 14 core AR models (loaded via require)
│   └── ExtraModels.php        # 14 supporting AR models (loaded via require)
├── modules/                   # SDLC modules (8 modules)
│   ├── admin/                 # User/project CRUD, access requests, integrations
│   ├── requirement/           # BRD/SRS docs, requirement tagging, baselines
│   ├── design/                # Display designs, widgets, draw.io artifacts
│   ├── development/           # Dev tasks, Kanban, Git integration, file versions
│   ├── testing/               # Test cases, execution, defect tracking
│   ├── deployment/            # Environment configs, releases, rollbacks
│   ├── maintenance/           # Bug fixes, updates, performance tracking
│   └── report/                # Progress, RTM, baseline, audit reports
├── views/                     # View templates
│   ├── layouts/               # main.php (auth'd), auth.php (login)
│   ├── site/                  # Login, profile, settings, error pages
│   ├── dashboard/             # Role-based dashboards (admin, pm, tl, team-member, guest)
│   └── task/                  # Task CRUD, plan activities (584-line plan view)
├── helpers/                   # Utility classes
│   └── AuditHelper.php        # Static audit logging
├── mail/                      # Email templates
│   ├── layouts/               # HTML/text email wrappers
│   ├── password-reset-token-*.php
│   └── review-assignment-*.php
├── web/                       # Web root
│   ├── index.php              # Entry point (YII_DEBUG=true, YII_ENV=dev)
│   ├── .htaccess              # Apache rewrite rules
│   ├── css/proflow.css        # 580-line custom stylesheet
│   ├── js/proflow.js          # 321-line custom JavaScript
│   ├── assets/                # Compiled Yii2 asset bundles
│   └── uploads/               # Uploaded files
│       ├── manuals/           # User manual files
│       └── requirements/      # BRD/SRS document uploads
├── node-app/                  # Node.js companion server
│   ├── server.js              # 746-line Express server (OnlyOffice, tagging API)
│   ├── package.json           # Dependencies
│   ├── ssl/                   # SSL certificates
│   └── onlyOffice Plugins/    # OnlyOffice document tagging plugin
├── sql/                       # Database scripts
│   ├── schema.sql             # 819-line complete schema + seed data
│   └── design_enhancement_migration.sql # Design artifact tables
├── vendor/                    # Composer dependencies (Yii2 ecosystem)
├── runtime/                   # Cache, logs, mPDF fonts
├── composer.json              # PHP dependencies
├── composer.lock              # Locked dependency versions
└── PROFLOW_DOCUMENTATION.md   # Existing module documentation (709 lines)
```

---

## 4. Architecture

### System Flow

```
User (Browser)
    │
    ▼
Apache/Nginx (Web Server)
    │
    ▼
PHP 7.4 (Yii 2.0.55)
    │
    ├──► MySQL (port 3309, proflow_v2)
    │
    ├──► Node.js Server (port 3010)
    │        │
    │        ├──► OnlyOffice Document Server (port 8888)
    │        └──► MySQL (same database)
    │
    └──► External Integrations
             ├── Jira (REST API)
             ├── GitLab (REST API)
             └── GitHub (REST API)
```

### Authentication Flow

```
Login (SiteController::actionLogin)
    │
    ▼
Validate credentials (User::validatePassword)
    │
    ▼
Create session + set identity cookie
    │
    ▼
Load user's projects (project_members table)
    │
    ▼
Single project? → Auto-select → Dashboard
Multiple? → Project selection screen → Dashboard
```

### Multi-Project Architecture

- Users have a **global role** (admin, pm, tl, developer, tester, ba, designer, guest)
- Users can be members of multiple projects with **project-specific roles** (`project_members.role_in_project`)
- `User::getCurrentProject()` reads from session
- `User::getProjectRoleCode()` determines effective role per project
- Admin users see all projects; others see only assigned projects

### Request Lifecycle

```
HTTP Request
    │
    ▼
web/index.php (entry point)
    │
    ▼
Yii2 Application (config/web.php)
    │
    ├── URL routing (pretty URLs)
    ├── Authentication check (via behaviors)
    ├── Access control (AccessControl filter)
    ├── Project scoping (session: current_project_id)
    ├── Controller action
    │
    ├── Models (ActiveRecord → MySQL)
    ├── Views (PHP templates → HTML)
    ├── Helpers (AuditHelper)
    │
    └── Response
```

---

## 5. Modules

### 5.1 Admin Module (`modules/admin/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/admin/default/*`, `/admin/user-manual/*` |
| **Access** | Admin, PM, TL |
| **Status** | Complete |
| **Controllers** | `DefaultController` (22 actions), `UserManualController` (7 actions) |

**Features:**
- User management (CRUD, activate/deactivate)
- Project management (CRUD, auto-generated project codes PRJ-NNN)
- Project member management (add/remove members with project roles)
- Git configuration per project (GitLab/GitHub/Bitbucket/Azure providers, connection test, branch prefix)
- Tool integrations (Jira, GitLab, GitHub, OnlyOffice, LDAP, Slack, Teams, MPP)
- Master data configuration (key-value config with groups)
- User manual management (upload PDF/Word/Excel docs)
- Activity log viewer (last 200 entries)
- Access request handling (guest → member promotion)

**Key Files:**
- `modules/admin/controllers/DefaultController.php`
- `modules/admin/controllers/UserManualController.php`
- `modules/admin/views/default/*.php` (12 views)
- `modules/admin/views/user-manual/*.php` (3 views)

---

### 5.2 Requirement Module (`modules/requirement/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/requirement/default/*` |
| **Access** | All authenticated users (role-specific actions) |
| **Status** | Complete |
| **Controller** | `DefaultController` (18 actions) |

**Features:**
- Document-based workflow (upload BRD/SRS, tag individual requirements)
- OnlyOffice integration for in-document requirement tagging
- Requirement lifecycle: `draft → under_analysis → under_review → approved → baselined`
- Traceability links between requirements (depends_on, related_to, conflicts_with, implements, derived_from)
- Baseline management (PM creates baselines to freeze requirement versions)
- Requirement Traceability Matrix (RTM)
- Tag prefix management (configurable REQ-NNN prefixes per project)
- Document versioning

**Key Files:**
- `modules/requirement/controllers/DefaultController.php`
- `modules/requirement/views/default/*.php` (14 views)
- `node-app/server.js` (tagging API, file serving, versioning)

---

### 5.3 Design Module (`modules/design/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/design/default/*` |
| **Access** | All authenticated users |
| **Status** | Complete (with recent draw.io integration) |
| **Controller** | `DefaultController` (25 actions) |
| **CSRF Exemptions** | 12 AJAX actions |

**Features:**
- Display designs (screen/page mockups)
- Widget system (14 widget types: text, number, date, dropdown, checkbox, radio, button, table, chart, image, modal, tab, accordion, card)
- **Design Artifacts** (multiple per design):
  - 20 artifact types (architecture, workflow, sequence, class, ER, etc.)
  - draw.io embedded editor for diagram creation
  - External link and file upload sources
  - Version history with restore
  - Review/approval workflow
  - Requirement linking
- Design-to-document section mapping
- Design document templates
- Document generation (DOCX via PHPWord, PDF via mPDF)
- Widget reordering via AJAX

**Workflow:**
```
Design: draft → under_review → approved → version_confirmed
Artifact: draft → in_progress → submitted → under_review → changes_requested / approved → baselined
```

**Key Files:**
- `modules/design/controllers/DefaultController.php` (1092 lines)
- `modules/design/views/default/artifact-editor.php` (draw.io integration)
- `modules/design/views/default/artifact-view.php`
- `modules/design/views/default/view.php` (design detail with artifacts)

---

### 5.4 Development Module (`modules/development/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/development/default/*` |
| **Access** | All authenticated users (developers limited to own tasks for mutations) |
| **Status** | Enhanced — Git workflow + browser editor (2026-08-13) |
| **Controller** | `DefaultController` (28 actions) |

**Features:**
- Dev tasks with auto-generated IDs (DEV-NNN)
- Kanban board + table views (9 workflow statuses)
- Extended lifecycle: `open → in_progress → code_review → changes_requested → approved → merged → testing → completed` (+rejected), configurable via `master_config` / workflow-config page
- **Real Git integration** — Node.js git workspace service (`node-app/git/`): clone/pull/status/diff/branch/commit/push/log; per-project workspaces under `node-app/workspaces/`; commits synced to `dev_commits`
- **Browser workspace** — file tree + Monaco editor (CDN, textarea fallback) + diff viewer + commit/push/PR panel (`workspace.php`)
- **Pull requests** — `dev_pull_requests` tracking; GitLab/GitHub REST API create+merge, manual-URL fallback
- Repository config via existing `git_config` (Admin → Git Config) + `branch_prefix`; remote verification (§17)
- Guided workflow UI (stepper + next-action, plain-language hints)
- Reports: code review stats, git activity, requirement→design→task→branch→commit→PR→testing traceability
- File version tracking with diff viewer (manual records, kept for no-repo projects)
- Dev task linking to requirements, designs, parent tasks; testing handoff via `test_cases.dev_task_id`

**Key Files:**
- `modules/development/controllers/DefaultController.php`
- `modules/development/components/GitService.php` (node client + provider REST API)
- `modules/development/views/default/workspace.php` (Monaco browser editor)
- `modules/development/views/default/view.php` (guided workflow)
- `node-app/git/index.js` (git workspace service)

---

### 5.5 Testing Module (`modules/testing/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/testing/default/*` |
| **Access** | All authenticated users |
| **Status** | Enhanced — Phase 1 Complete (aligned with revised workflow doc, 2026-08-12) |
| **Controller** | `DefaultController` (30+ actions) |

**Features:**
- Test cases with JSON-based test steps (action + expected result)
- Auto-generated test case IDs (TC-NNN)
- Test case lifecycle: `draft → under_review → approved` (+`changes_requested` → rework → resubmit)
- Test execution with result tracking (pass/fail/blocked/skipped); append-only history
- **Failure analysis** — `failure_cause` on executions; defect created only for `application_defect`, otherwise linked/none
- Defect management with validated lifecycle (`open → in_progress → fixed → verified → closed`, +rejected/deferred)
- **Retest loop** — defect fixed → run-cases reset to `not_run`; retest pass auto-verifies fixed defects
- Auto-generated defect IDs (DEF-NNN); duplicate-defect prevention (links existing open defect)
- Software Test Report (STR) generation
- Test Plans with lifecycle transitions (draft → approved → active → completed, archived)
- Test Suites with hierarchical structure and manual case assignment
- Test Runs with execution orchestration, progress tracking, **closure with exit-criteria evaluation** (completed → closed, review notes)
- Test Evidence upload + **download** (validated file types, 20MB cap)
- **Automation architecture (Phase 2)** — tool registry via `tool_integrations` (playwright/selenium/cypress/postman/jmeter/zap), case↔tool mappings (`automation_mappings`), async execution jobs (`automation_jobs`), PHP adapter layer (`modules/testing/components/`), Node.js runner (`node-app/automation/`) executing Playwright and ingesting results/evidence directly into MySQL
- **Guided workflow UI** — landing page is a single-page overview (7-stage strip, next-action card); steppers and next-action cards on plan/run/case/defect pages; testing-only stylesheet `web/css/testing-workflow.css`
- Unified overview: old `test-dashboard` merged into landing (route redirects)

**Defect Workflow:**
```
open → in_progress → fixed → verified → closed
  ↕          ↕          ↕         (reopen paths validated)
 rejected  deferred  retest pass → auto-verified
```

**Test Execution Flow:**
```
Test Plan → Test Suite → Test Run → Test Execution → Test Result
                                         ↓
                                    Test Evidence
```

**Key Files:**
- `modules/testing/controllers/DefaultController.php` (25+ actions)
- `modules/testing/views/default/index.php` (Test Cases list)
- `modules/testing/views/default/execution.php` (Execute with evidence upload)
- `modules/testing/views/default/plan-index.php` (Test Plans list)
- `modules/testing/views/default/suite-index.php` (Test Suites list)
- `modules/testing/views/default/run-index.php` (Test Runs list)
- `modules/testing/views/default/test-dashboard.php` (Dashboard)
- `sql/testing_enhancement_migration.sql` (9 new tables, 6 altered columns)

---

### 5.6 Deployment Module (`modules/deployment/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/deployment/default/*` |
| **Access** | All authenticated (mutations: manager+) |
| **Status** | Redesigned (2026-08-12) — workflow + real execution, e2e-validated |
| **Controller** | `DefaultController` (~18 actions) |

**Features:**
- Deployment requests with version/branch/commit/tag traceability (+ optional task link)
- **Workflow**: `planned → awaiting_approval → approved → deploying → deployed` (+`rejected`, `failed`, `rolled_back`, `cancelled`), validated transitions
- **Environment-driven approval** — `requires_approval` per environment config (default UAT/production), approve/reject with reasons
- **Pre-deployment validation** — version, active config, optional testing gate (closed test run, no failures, no critical defects)
- **Environment management UI** — server URL, deploy script, health check, tool type, approval/gate flags
- **Async execution** — `deployment_jobs` queue + Node.js worker (`node-app/deployment/`): script adapter (any CLI: SSH/docker/kubectl/ansible) + webhook adapter (Jenkins/GitHub Actions/GitLab CI)
- **Health-check verification** — HTTP health check after execution (5 attempts)
- **Logs** — captured per job, secrets masked, live viewer with polling
- **Rollback** — rollback deployment to last successful version; original marked `rolled_back`; full history
- **Retry** — failed deployments re-queue
- Deployment dashboard (env cards, pending approvals) + reports (history, failures with reasons, durations)

**Workflow:**
```
planned → awaiting_approval → approved → deploying → deployed → rolled_back
                      ↓              ↓          ↓
                  rejected      cancelled    failed → retry/rollback
```

**Key Files:**
- `modules/deployment/controllers/DefaultController.php`
- `modules/deployment/components/` (DeploymentAdapter, ScriptAdapter, WebhookAdapter)
- `node-app/deployment/` (index.js, scriptAdapter.js, webhookAdapter.js)
- `sql/deployment_enhancement_migration.sql`

---

### 5.7 Maintenance Module (`modules/maintenance/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/maintenance/default/*` |
| **Access** | All authenticated users |
| **Status** | Complete |
| **Controller** | `DefaultController` (8 actions) |

**Features:**
- Four maintenance types: bug_fix, update, performance, adaptation
- Seven-step lifecycle
- Severity levels (minor/major/critical/blocker)
- Resolution tracking (root cause + resolution)
- Task linking for traceability
- Full audit logging

**Workflow:**
```
reported → under_investigation → in_progress → testing → resolved → verified → closed
```

**Key Files:**
- `modules/maintenance/controllers/DefaultController.php`
- `modules/maintenance/views/default/resolve.php`

---

### 5.8 Report Module (`modules/report/`)

| Attribute | Value |
|-----------|-------|
| **Route** | `/report/default/*` |
| **Access** | All authenticated (some restricted to Manager+) |
| **Status** | Complete |
| **Controller** | `DefaultController` (9 actions) |

**Features:**
- Progress report (task stats by phase, team workload) with DOCX/PDF export
- Requirement Traceability Matrix (RTM)
- Impact analysis for requirements
- Baseline report
- Plan report (activities by phase)
- Audit log with filters (module/action/user/date range) and CSV export

**Key Files:**
- `modules/report/controllers/DefaultController.php`
- `modules/report/views/default/*.php` (6 views)

---

### 5.9 Notification Framework (cross-cutting)

| Attribute | Value |
|-----------|-------|
| **Route** | `/notification/*` |
| **Access** | All authenticated users (scoped to own notifications) |
| **Status** | Redesigned (2026-08-14) — centralized service + email channel |
| **Controller** | `NotificationController` (index, read, unread, mark-all-read, unread-count) |

**Features:**
- Central `NotificationService::notify()` — event validation, recipient resolution (project_members-based resolvers), in-app insert (mandatory), dedupe (`uq_dedupe`), fail-safe email queueing
- Event model on `notifications`: module/event/entity/actor/project/priority/action_url/dedupe_key/read_at
- Email channel (configurable): `master_config notification.email_enabled` + `smtp` tool integration; `notification_emails` queue with delivery states (queued/sent/failed/skipped_*); node worker `node-app/notifications/` (nodemailer, optionalDependency)
- Generic email template `mail/notification-html.php`; HTML pre-rendered at queue time
- UI: bell dropdown (navigates to action_url, module icons, priority dots, 60s unread poll) + full page `/notification/index`
- Wired events: tasks, requirement, design, development (PR/review/merge), testing (case review, defects), deployment (approval, terminal states via node worker)

**Key Files:**
- `components/NotificationService.php`
- `controllers/NotificationController.php`, `views/notification/index.php`
- `node-app/notifications/index.js`
- `NOTIFICATION_WORKFLOW.md` (full spec-level documentation)

---

## 6. Roles and Permissions

### Global Roles (from `users.role_id`)

| ID | Code | Name | Purpose |
|----|------|------|---------|
| 1 | admin | Administrator | System-wide access, all permissions |
| 2 | pm | Project Manager | Full project control, create/edit/delete all |
| 3 | tl | Team Lead | Read + create sub-tasks, assign work, review |
| 4 | developer | Developer | Own tasks, development tasks, read others |
| 5 | tester | Tester | Own tasks, test execution, defect tracking |
| 6 | ba | Business Analyst | Requirements ownership, analysis |
| 7 | designer | Designer | Display design creation |
| 8 | guest | Guest | Read-only, must request access |

### Project-Level Roles (from `project_members.role_in_project`)

```
Global role (users.role_id) is fallback.
Project role (project_members.role_in_project) takes precedence when set.
Effective role = project_role ?? global_role
```

### Permission Matrix

| Module | Admin | PM | TL | Developer | Tester | BA | Designer | Guest |
|--------|-------|----|----|-----------|--------|----|----------|-------|
| **Tasks** | All | All | Own+Team | Own | Own | Own | Own | None |
| **Requirements** | All | All | Read | Read | Read | Create | Read | None |
| **Designs** | All | All | Read | Read | Read | Read | Create | None |
| **Development** | All | All | All | Own+Create | Read | Read | Read | None |
| **Testing** | All | All | Read | Read | All | Read | Read | None |
| **Deployment** | All | All | Read | None | None | None | None | None |
| **Maintenance** | All | All | Assign | Own | Own | Own | Own | None |
| **Admin** | All | Partial | Partial | None | None | None | None | None |
| **Reports** | All | All | Partial | None | None | None | None | None |
| **User Manual** | All | Read | None | None | None | None | None | None |

### Role-Based Dashboards

| Role | Dashboard |
|------|-----------|
| Admin | System-wide stats (users, projects, tasks, defects), active projects, activity log |
| PM | Task stats by status, overdue, requirements, defects, team workload, phase breakdown |
| TL | My tasks, team tasks by due date, pending reviews |
| Developer/Tester | My active tasks, in-progress, completed today, overdue |
| BA | Same as team member (own tasks) |
| Designer | Same as team member (own tasks) |
| Guest | Available projects + request access form |

---

## 7. Authentication

### Login Flow

1. User submits username/password to `SiteController::actionLogin`
2. `LoginForm::validatePassword()` checks bcrypt hash
3. On success: `Yii::$app->user->login($user)` sets session + identity cookie
4. Identity cookie: `_proflowIdentity` (httpOnly)
5. Session name: `proflow_session`, timeout: 86400s (24h)

### Password Management

- Password reset via email: `SiteController::actionRequestPasswordReset` → sends email with token
- Password change (authenticated): `SiteController::actionChangePassword`
- Tokens expire after 86400 seconds (24h)
- Passwords hashed via `Yii::$app->security->generatePasswordHash()`

### RBAC Authorization

- Configured in `config/web.php` under `authManager` component
- Uses database-stored RBAC (`yii\rbac\DbManager`)
- Tables: `auth_item`, `auth_item_child`, `auth_assignment`, `auth_rule`
- Access control applied via `behaviors()` in each controller

### Authorization Checks

- Root controllers: Require `@` (any authenticated user) via `AccessControl`
- Admin module: Restricted to Admin, PM, TL roles
- Role-specific actions: Checked via `User::isAdmin()`, `User::isPM()`, etc.

---

## 8. External Integrations

### OnlyOffice Document Server

| Attribute | Value |
|-----------|-------|
| **Purpose** | In-document requirement tagging and editing |
| **URL** | `http://localhost:8888` |
| **API URL** | `http://172.22.21.172:9091/web-apps/apps/api/documents/api.js` |
| **Node Server** | `http://172.22.21.172:3010` |
| **Protocol** | HTTP (iframe embedding) |
| **Files** | `node-app/server.js`, `modules/requirement/controllers/DefaultController.php` |
| **Status** | Configured, requires running OnlyOffice instance |

### Jira

| Attribute | Value |
|-----------|-------|
| **Purpose** | Issue tracking integration |
| **URL** | Configurable per project via `tool_integrations` table |
| **Method** | REST API with base URL + username + API token |
| **Files** | `modules/admin/controllers/DefaultController.php` (`testJira()`) |
| **Status** | Configured, connectivity test available |

### GitLab

| Attribute | Value |
|-----------|-------|
| **Purpose** | Source code management |
| **URL** | `https://gitlab.com` (configurable) |
| **Method** | REST API with personal access token (project `git_config` token, falling back to the global integration token) |
| **Files** | `modules/admin/controllers/DefaultController.php` (`testGitLab()`), `modules/development/` |
| **Status** | Configured, connectivity test available |

### GitHub

| Attribute | Value |
|-----------|-------|
| **Purpose** | Source code management |
| **URL** | API endpoint configurable |
| **Method** | REST API with personal access token (project `git_config` token, falling back to the global integration token) |
| **Files** | `modules/admin/controllers/DefaultController.php` (`testGitHub()`) |
| **Status** | Configured, connectivity test available |

### LDAP

| Attribute | Value |
|-----------|-------|
| **Purpose** | User authentication |
| **Config** | host, port, base DN, user DN, bind DN, bind password |
| **Files** | `modules/admin/controllers/DefaultController.php` (`testLdap()`) |
| **Status** | Configured, connectivity test available |

### Slack / MS Teams

| Attribute | Value |
|-----------|-------|
| **Purpose** | Notifications via webhooks |
| **Method** | Webhook URL + bot token |
| **Files** | `modules/admin/controllers/DefaultController.php` (integration save/test) |
| **Status** | Configurable, not actively used in workflows |

### Test Automation (Playwright)

| Attribute | Value |
|-----------|-------|
| **Purpose** | Automated test execution from test runs |
| **Architecture** | Tool-agnostic adapter layer (PHP) → async jobs → Node.js runner (`node-app/automation/`) → Playwright |
| **Config** | Admin → Integrations → Playwright (repoPath on runner host, baseUrl, browser) |
| **Files** | `modules/testing/components/`, `node-app/automation/`, `sql/automation_migration.sql` |
| **Status** | Implemented (Phase 2); requires `npm install` + `npx playwright install` in `node-app` (optionalDependency) |
| **Extensibility** | Selenium/Cypress/Postman/JMeter/ZAP in registry; adapter implementations planned |

### Deployment Tools (Script / CI Webhooks)

| Attribute | Value |
|-----------|-------|
| **Purpose** | Real deployment execution from deployment requests |
| **Architecture** | PHP adapter (`modules/deployment/components/`) → `deployment_jobs` queue → Node worker (`node-app/deployment/`) → tool |
| **Adapters** | Script (any CLI: SSH, docker, kubectl, ansible) · Webhook (Jenkins, GitHub Actions, GitLab CI) |
| **Config** | Per-environment (`deployment_configs`): deploy script, health check URL, tool type; credentials via Admin → Integrations |
| **Status** | Implemented and e2e-validated; k8s/Jenkins-native API adapters planned |

---

## 9. Database Architecture

### Core Tables (45+)

**Users & Auth:**
- `users` — User accounts (8 seeded demo users)
- `roles` — Role definitions (8 seeded roles with JSON permissions)
- `auth_item`, `auth_item_child`, `auth_assignment`, `auth_rule` — RBAC tables

**Projects:**
- `projects` — Project records (2 seeded demo projects)
- `project_members` — Project membership with project-specific roles
- `sdlc_phases` — 7 SDLC phase definitions (REQUIREMENT → MAINTENANCE)

**Planning:**
- `project_plans` — Plan headers
- `plan_activities` — Activities with phase assignment, parent hierarchy, MPP linking
- `tasks` — Core task records with module linking (polymorphic: module_ref_type + module_ref_id)

**Requirements:**
- `requirement_documents` — BRD/SRS document uploads
- `requirements` — Individual tagged requirements (REQ-NNN)
- `requirement_traceability` — Bidirectional requirement links
- `requirement_baselines` — Baseline snapshots
- `baseline_items` — Individual requirement snapshots within baselines
- `editor_sessions` — OnlyOffice editor session tracking
- `tag_prefixes` — Configurable tag prefixes per project
- `document_versions` — Document version snapshots

**Design:**
- `display_designs` — Screen/page design records (DD-NNN)
- `design_widgets` — UI widgets within designs
- `design_artifacts` — Multiple diagram artifacts per design (20 types)
- `design_artifact_versions` — Version history for artifacts
- `design_section_mappings` — Artifact type → document section mapping
- `design_document_templates` — Configurable templates for design documents
- `design_requirement_links` — Design artifact ↔ requirement links

**Development:**
- `dev_tasks` — Development task records (DEV-NNN)
- `dev_state_history` — Dev task status change audit
- `dev_file_versions` — File version tracking (created via Module::init())

**Testing:**
- `test_cases` — Test case definitions (TC-NNN)
- `test_executions` — Test execution results
- `defects` — Bug/defect tracking (DEF-NNN)
- `test_plans`, `test_suites`, `test_plan_suites`, `test_suite_cases` — Planning & organization
- `test_runs`, `test_run_cases` — Execution orchestration
- `test_evidence` — Execution evidence files
- `automation_mappings` — Test case ↔ automation tool mapping
- `automation_jobs` — Async automation execution queue

**Deployment:**
- `deployment_configs` — Environment server configurations (approval/gate flags, health check, tool)
- `deployments` — Deployment records (full workflow state, approval, failure/retry/rollback links)
- `deployment_jobs` — Async deployment execution queue (payload, log, error)

**Maintenance:**
- `maintenance_records` — Maintenance/bug fix tracking (created via Module::init())

**System:**
- `master_config` — Key-value configuration (priorities, statuses, app config)
- `git_config` — Per-project Git provider configuration
- `git_user_mapping` — Maps users to Git usernames
- `tool_integrations` — Third-party tool configurations
- `notifications` — User notifications (event model: module/event/entity/actor/priority/action_url/dedupe_key/read_at)
- `notification_emails` — Email queue + delivery log for notifications
- `access_requests` — Guest access request approvals
- `activity_logs` — Immutable audit log
- `user_manuals` — User manual files (created via Module::init())
- `user_manual_sections` — Manual section structure

### Key Relationships

```
Project ──┬── ProjectMember ──── User
          ├── Task ──────────────┬── DevTask ──── Requirement
          │                      ├── TestCase ──── Defect
          │                      ├── Deployment ── DeploymentConfig
          │                      └── MaintenanceRecord
          ├── RequirementDocument ──── Requirement
          │                            ├── RequirementTraceability (self-ref)
          │                            └── BaselineItem ──── RequirementBaseline
          ├── DisplayDesign ──── DesignWidget
          │     └── DesignArtifact ──── DesignArtifactVersion
          │           └── DesignRequirementLink ──── Requirement
          ├── ProjectPlan ──── PlanActivity
          ├── GitConfig ──── GitUserMapping
          └── ToolIntegration
```

### Migration Mechanism

- **No formal migration framework** (no Yii migrations)
- Schema managed via `sql/schema.sql` (819 lines, full schema + seed)
- Design enhancements via `sql/design_enhancement_migration.sql`
- Module-level DDL in `Module::init()` (idempotent `CREATE TABLE IF NOT EXISTS` + `ALTER TABLE`)

---

## 10. Workflow Architecture

### Task Workflow (configurable per project)
```
open → in_progress → review → completed
            ↕              ↕
        on_hold        on_hold
            ↕
        cancelled
```

### Requirement Workflow
```
draft → under_analysis → under_review → approved → baselined
                                     → rejected (can re-submit)
```

### Display Design Workflow
```
draft → under_review → approved → version_confirmed
                               → rejected
```

### Design Artifact Workflow
```
draft → in_progress → submitted → under_review → approved → baselined
                                             → changes_requested (loop back)
```

### Dev Task Workflow (configurable)
```
Default: open → in_progress → code_review → testing → completed
Custom:  Configurable via WorkflowConfig model
```

### Test Case Workflow
```
draft → under_review → approved
           ↕
    changes_requested (rework → resubmit)
```

### Test Plan Workflow
```
draft → approved → active → completed
              ↘ archived (from any state)
```

### Test Run Workflow
```
draft → planned → in_progress → completed → closed
                          ↘ cancelled → draft
```

### Failure Analysis & Retest
```
Execution FAIL → failure_cause analysis
                   ├─ application_defect → create/link Defect
                   └─ other causes → no defect
Defect fixed → run-case reset to not_run → Retest
                   ├─ PASS → defect auto-verified → closed
                   └─ FAIL → defect stays/reopens → fix → retest
```

### Defect Workflow
```
open → in_progress → fixed → verified → closed
                              → rejected
                              → deferred
```

### Deployment Workflow
```
planned → in_progress → deployed → rolled_back
                       → failed
```

### Maintenance Workflow
```
reported → under_investigation → in_progress → testing → resolved → verified → closed
```

---

## 11. Configuration

### Database (`config/db.php`)
- Host: `localhost`
- Port: `3309` (non-standard)
- Database: `proflow_v2`
- User: `root`
- Password: (empty)
- Charset: `utf8mb4`
- Timezone: UTC (set on each connection)

### Application (`config/web.php`)
- App ID: `proflow`
- Timezone: `Asia/Kolkata`
- Language: `en-US`
- Debug: `true`
- Environment: `dev`
- Pretty URLs: enabled
- Session timeout: 86400s (24h)
- Upload max: 20MB
- Mailer: SwiftMailer (file transport, no SMTP)

### Environment Variables
- **No `.env` file** in PHP application
- Node.js server uses: `PORT`, `HOST`, `PUBLIC_HOST`, `PROTOCOL`

### Allowed File Uploads
PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG, GIF, ZIP, RAR, TXT, CSV

---

## 12. Document Generation

### Supported Formats
- **DOCX** — PHPWord (`phpoffice/phpword`)
- **PDF** — mPDF (`mpdf/mpdf`)

### Generation Points
1. **Design Document** — `design/default/generate-design-document` (DOCX + PDF)
2. **Progress Report** — `report/default/download-progress-docx/pdf`
3. **STR Report** — `testing/default/str-report` (HTML, can export)
4. **Audit Log CSV** — `report/default/download-audit-log-csv`
5. **Plan Export** — `task/export-plan` (CSV, MS Project XML)

---

## 13. Development Conventions

### ID Generation Patterns
| Entity | Pattern | Example |
|--------|---------|---------|
| Project | PRJ-NNN | PRJ-001 |
| Requirement | REQ-NNN | REQ-001 |
| Design | DD-NNN | DD-001 |
| Dev Task | DEV-NNN | DEV-001 |
| Test Case | TC-NNN | TC-001 |
| Defect | DEF-NNN | DEF-001 |

### Model Organization
- All models consolidated in two files: `models/Models.php` (core) + `models/ExtraModels.php` (supporting)
- Models loaded via `require` in `config/web.php`
- `User.php` and `Project.php` are separate files

### Audit Logging
- Nearly every create/update/delete action calls `AuditHelper::log()`
- Stored in `activity_logs` table with: user_id, project_id, module, action, entity_type, entity_id, description, IP, user agent

### AJAX Pattern
- JSON API actions return `$this->asJson(['success' => true/false])`
- CSRF disabled for AJAX-only actions via `beforeAction()`
- Frontend uses `fetch()` with FormData for file uploads

### View Pattern
- All modules use `@app/views/layouts/main` as shared layout
- Bootstrap 5.3 CSS (CDN) + custom `proflow.css` (580 lines)
- Kartik widgets for enhanced form inputs
- Chart.js for dashboard charts

---

## 14. Known Limitations

1. **No formal migration framework** — Schema changes require manual SQL execution
2. **No test suite** — No PHPUnit, Codeception, or custom tests
3. **No `.env` support** — All config hardcoded in PHP files
4. **Mailer uses file transport** — Emails saved to disk, not sent via SMTP
5. **Debug mode enabled** — `YII_DEBUG=true` and `YII_ENV=dev` hardcoded
6. **Empty database password** — Root user has no password
7. **Static cookie validation key** — `ProFlow-SecureKey-2025-Change-This`
8. **Non-standard MySQL port** — 3309 instead of default 3306
9. **draw.io embed API limitations** — `export` event unreliable; `change` event requires explicit enablement via configure config
10. **Bootstrap bundles disabled** — CSS/JS loaded from CDN, not Asset Packagist

---

## 15. Important Implementation Decisions

1. **Consolidated Models**: All 28+ models are defined in just 2-3 PHP files loaded via `require`, not separate files per model. This is unconventional but works.

2. **Module `init()` DDL**: Tables created/altered in `Module::init()` with `try/catch` for idempotent upgrades. Not a formal migration system.

3. **Multi-Project via Session**: Current project stored in session. All module actions filter by `project_id`. Admin users see all projects.

4. **Polymorphic Module Linking**: Tasks link to any SDLC module via `module_ref_type` + `module_ref_id` (string-based type, not foreign key).

5. **OnlyOffice via Node.js Bridge**: PHP app cannot directly communicate with OnlyOffice. Node.js server (`node-app/server.js`) acts as callback handler, file server, and tagging API.

6. **No API Layer**: All endpoints are web controller actions returning HTML or JSON. No REST API framework.

7. **File Transport for Email**: SwiftMailer configured to save emails to `runtime/mail/` instead of sending via SMTP. Useful for development.

8. **CDN Bootstrap/FontAwesome**: Bootstrap 5.3 and FontAwesome 6 loaded from CDN, not bundled. Asset bundles disabled in `config/web.php`.

9. **draw.io Integration**: Embedded via iframe with `embed.diagrams.net`. XML-based diagram storage. Requires `change` event enablement via configure config with `events: ['change']`.

10. **Project Role Override**: `project_members.role_in_project` overrides `users.role_id` for project-scoped operations. This allows the same user to be PM in one project and Developer in another.
