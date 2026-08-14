# ProFlow — Architecture, End-to-End Workflow and Module-Wise Workflow Documentation

> **Version:** 1.0 (2026-08-13)
> **Basis:** verified against the actual source code, database schema and configuration.
> Source-of-truth priority used: source code → database/migrations → configuration → existing docs.
> Where implementation and older documentation differ, **implementation is shown** and the gap is listed in §13.

All diagrams use **Mermaid** (rendered automatically on GitHub/GitLab and in most Markdown viewers; in VS Code use a Mermaid preview extension).

---

## Table of Contents

1. [Module Inventory (as implemented)](#1-module-inventory-as-implemented)
2. [Diagram 1 — Overall System Architecture](#2-diagram-1--overall-system-architecture)
3. [Diagram 2 — End-to-End SDLC Workflow](#3-diagram-2--end-to-end-sdlc-workflow)
4. [Foundation: Authentication, Project Selection, Roles](#4-foundation-authentication-project-selection-roles)
5. [Module Workflow — Planning & Tasks](#5-module-workflow--planning--tasks)
6. [Module Workflow — Requirement Management](#6-module-workflow--requirement-management)
7. [Module Workflow — Design](#7-module-workflow--design)
8. [Module Workflow — Development](#8-module-workflow--development)
9. [Module Workflow — Testing](#9-module-workflow--testing)
10. [Module Workflow — Deployment](#10-module-workflow--deployment)
11. [Module Workflow — Maintenance](#11-module-workflow--maintenance)
12. [Module Workflow — Reporting, Dashboard & Notifications](#12-module-workflow--reporting-dashboard--notifications)
13. [Cross-Module Traceability](#13-cross-module-traceability)
14. [Integration Catalog](#14-integration-catalog)
15. [Failure, Approval and Completion Behaviour](#15-failure-approval-and-completion-behaviour)
16. [Known Gaps Between Documentation and Implementation](#16-known-gaps-between-documentation-and-implementation)

---

## 1. Module Inventory (as implemented)

Modules actually present in the codebase (discovered from `modules/`, `controllers/`, `node-app/`):

| Module | Route prefix | Purpose | Workflow states | External integrations |
|---|---|---|---|---|
| **Auth / User / Project (Admin)** | `site/*`, `admin/*` | Login, project selection, user/project/member CRUD, access requests, integrations, master data, git config, activity log, user manuals | `access_requests`: pending → approved/rejected; `projects`: planning → active ⇄ on_hold → completed/cancelled | Jira/GitLab/GitHub/LDAP/OnlyOffice connection tests, SMTP |
| **Dashboard** | `dashboard/*` | Role-based landing pages (admin, pm, tl, team-member, guest) | — (read-only) | none |
| **Planning & Tasks** | `task/*` | Project plans (MS Project-style), plan activities, tasks, sub-tasks, checklist, comments | `tasks`: open/in_progress/review/completed/on_hold/cancelled (unvalidated); `project_plans`: draft/active/archived; `plan_activities`: not_started/…/cancelled | Jira (bidirectional sync), MS Project XML import/export |
| **Requirement** | `requirement/default/*` | Requirement docs, OnlyOffice editing + tagging, analysis, review/approval, baselines, RTM | `requirements`: draft → under_analysis → under_review → approved/rejected (baselined via snapshot) | OnlyOffice Docs, Node tagging API, SMTP (review assignment) |
| **Design** | `design/default/*` | Page designs (DD-###), design artifacts (DA-####, draw.io), review/approval, design document generation | `display_designs`: draft → under_review → approved/rejected; `design_artifacts`: draft → submitted → under_review → approved/changes_requested | draw.io, OnlyOffice, Python doc generator, PhpWord/mPDF |
| **Development** | `development/default/*` | Dev tasks (DEV-###), kanban, git workspace (browser editor), commits, pull requests, review/approval/merge | `dev_tasks`: open → in_progress → code_review → changes_requested → approved → merged → testing → completed (+rejected); configurable | Git providers (GitLab/GitHub/Bitbucket/Azure) via Node git service + provider REST API |
| **Testing** | `testing/default/*` | Test plans/suites/runs, cases, executions, evidence, defects, STR report, automation | plans: draft→approved→active→completed; runs: draft→planned→in_progress→completed→closed; cases: draft→under_review→approved/changes_requested; defects: open→in_progress→fixed→verified→closed | Playwright (via Node automation runner; registry ready for Selenium/Cypress/Postman/JMeter/ZAP) |
| **Deployment** | `deployment/default/*` | Environment configs, releases, approvals, async execution, logs, retry/rollback | `deployments`: planned → awaiting_approval → approved → deploying → deployed (+rejected/failed/rolled_back/cancelled) | Deploy scripts (SSH/Docker/kubectl/Ansible), CI webhooks (Jenkins/GitHub Actions/GitLab CI), health-check URLs |
| **Maintenance** | `maintenance/default/*` | Post-release bug fixes, updates, performance, adaptation | `maintenance_records`: reported → under_investigation → in_progress → testing → resolved → verified → closed | none |
| **Report** | `report/default/*` | Progress, RTM, impact analysis, baseline, plan, audit-log reports + DOCX/PDF/CSV export | — (read-only) | PhpWord (DOCX), mPDF (PDF) |
| **Notifications** | `notification/*` | In-app notification bell (read/unread) | is_read 0→1 | none |
| **Node.js companion server** | port 3010 | OnlyOffice bridge + file serving, requirement tagging API, git workspace service, automation runner, deployment worker | job queues: queued → running → completed/failed/cancelled | OnlyOffice, git CLI, Playwright, deploy targets |

**Role set (global, `roles` table):** `admin`, `pm` (Project Manager), `tl` (Team Lead), `developer`, `tester`, `ba`, `designer`, `guest`.
**Effective role** = `project_members.role_in_project` per project (admin always overrides). A user can be TL in one project and developer in another.

---

## 2. Diagram 1 — Overall System Architecture

```mermaid
flowchart TB
    subgraph USERS["👥 Users (Browser)"]
        U1["Admin / PM / TL<br/>Developer / Tester<br/>BA / Designer / Guest"]
    end

    subgraph PHP["ProFlow Web Application — Yii 2.0 (PHP), Apache, port 8050"]
        direction TB
        subgraph PRESENT["Presentation Layer"]
            VIEWS["Yii Views + Bootstrap 5<br/>Dashboards, Kanban, Steppers,<br/>Monaco editor, draw.io iframe,<br/>OnlyOffice iframe"]
        end
        subgraph MODULES["Core SDLC Modules (modules/)"]
            M_REQ["Requirement"]
            M_DES["Design"]
            M_DEV["Development"]
            M_TST["Testing"]
            M_DPL["Deployment"]
            M_MNT["Maintenance"]
            M_RPT["Report"]
            M_ADM["Admin"]
        end
        subgraph CORE["Core Controllers & Services"]
            C_SITE["SiteController<br/>(auth, project selection)"]
            C_TASK["TaskController<br/>(tasks, plans, Jira)"]
            C_DASH["DashboardController"]
            C_NOTIF["NotificationController"]
            SVC["Services: AuditHelper · Mailer ·<br/>WorkflowConfig · GitService ·<br/>AutomationAdapter · DeploymentAdapter"]
        end
    end

    subgraph NODE["Node.js Companion Server (Express, port 3010) — node-app/server.js"]
        direction TB
        N_OO["OnlyOffice bridge:<br/>file serving, save callback,<br/>force-save, plugin hosting"]
        N_TAG["Requirement tagging API<br/>(tag / untag / renumber — writes MySQL directly)"]
        N_GIT["Git workspace service /git/*<br/>(clone·pull·branch·commit·push·diff·log)"]
        N_AUTO["Automation runner /automation/*<br/>(Playwright jobs)"]
        N_DPL["Deployment worker /deployment/*<br/>(script + CI webhook jobs)"]
    end

    subgraph DATA["Data & Storage Layer"]
        DB[("MySQL proflow_v2<br/>port 3309 — 50+ tables")]
        FS["File storage:<br/>web/uploads/ (requirements, designs,<br/>test-evidence, plans, manuals)"]
        WS["Git workspaces:<br/>node-app/workspaces/&lt;project&gt;/&lt;repo&gt;/"]
        RT["runtime/ (logs, mail outbox,<br/>cache, doc-gen temp)"]
    end

    subgraph EXT["External Integrations"]
        X_OO["OnlyOffice<br/>Document Server"]
        X_DRAW["draw.io /<br/>diagrams.net"]
        X_JIRA["Jira<br/>REST API v3"]
        X_GIT["Git providers:<br/>GitLab · GitHub ·<br/>Bitbucket · Azure DevOps"]
        X_PW["Playwright<br/>(test automation)"]
        X_CI["CI / Deploy targets:<br/>Jenkins · GitHub Actions · GitLab CI<br/>SSH · Docker · Kubernetes · Ansible"]
        X_SMTP["SMTP server<br/>(currently: file transport)"]
    end

    USERS --> PHP
    VIEWS --- MODULES
    MODULES --- CORE
    PHP --> DB
    PHP --> FS
    PHP --> RT
    PHP -->|"REST (curl): /git/* /automation/* /deployment/*"| NODE
    VIEWS -->|"browser direct (CORS): files, callbacks, tagging"| NODE
    NODE --> DB
    NODE --> WS
    NODE --> FS
    N_OO <-->|"editor config / save callback"| X_OO
    M_DES <-->|"postMessage XML/SVG"| X_DRAW
    C_TASK <-->|"pull/push/sync issues"| X_JIRA
    N_GIT <-->|"git CLI (clone/push/pull)"| X_GIT
    M_DEV <-->|"PR/MR create + merge REST API"| X_GIT
    N_AUTO --> X_PW
    N_DPL --> X_CI
    PHP --> X_SMTP
```

**How to read this diagram:**

- Everything a user does starts in the **browser** and hits the **Yii (PHP) application** — the single entry point for all screens and workflows.
- The **Node.js companion server** is a helper, not a second application: it does the jobs PHP cannot do well — talking to OnlyOffice, running git, running Playwright, running deployment scripts. It writes results straight into the **same MySQL database**.
- **All state lives in MySQL** (`proflow_v2`). Files live under `web/uploads/`; checked-out git code lives under `node-app/workspaces/` and is disposable (re-cloned on demand).
- External tools are **configured centrally** in Admin → Integrations (`tool_integrations` table) and Admin → Git Config (`git_config` table); modules read that configuration at runtime.

---

## 3. Diagram 2 — End-to-End SDLC Workflow

This is the real flow a piece of work travels through ProFlow, with the role responsible and the approval gates (⛔ = a human decision point):

```mermaid
flowchart TD
    A["1. Admin creates project,<br/>adds members with roles<br/><i>Role: Admin/PM</i>"] --> B["2. User logs in →<br/>selects project<br/><i>Role: everyone</i>"]
    B --> C["3. Planning: project plan + activities,<br/>tasks created per phase<br/><i>Role: PM (plan), PM/TL (tasks)</i><br/>Optional: import MS Project XML / pull Jira issues"]
    C --> D["4. REQUIREMENT<br/>Upload doc → tag requirements →<br/>analysis → ⛔ review/approve → ⛔ baseline<br/><i>Roles: BA/any member tags, PM/Admin baselines</i>"]
    D -->|"approved requirements"| E["5. DESIGN<br/>Create page design + draw.io artifacts →<br/>⛔ design review → ⛔ artifact review → approved<br/><i>Roles: Designer/any member creates, TL/PM approves</i>"]
    E -->|"approved design"| F["6. DEVELOPMENT<br/>Dev task → branch → code in workspace →<br/>commit → push → pull request →<br/>⛔ code review → ⛔ TL approval → merge<br/><i>Roles: Developer codes, TL/PM reviews/merges</i>"]
    F -->|"merged code"| G["7. TESTING<br/>Test plan → suites → run → execute cases →<br/>failures analyzed → defects → fix → retest →<br/>⛔ run closure with exit criteria<br/><i>Roles: Tester executes, Developer fixes</i>"]
    G -->|"closed run, no critical defects"| H["8. DEPLOYMENT<br/>Plan release → ⛔ approval (UAT/prod) →<br/>validation gate (testing check) → async deploy →<br/>health check → deployed / failed → retry or rollback<br/><i>Roles: PM/TL approves, DevOps executes</i>"]
    H -->|"released"| I["9. MAINTENANCE<br/>Bug/update records → investigate → fix →<br/>resolve → verify → close<br/><i>Roles: any member reports, assignee fixes</i>"]
    I -.->|"new work found"| C
    G -.->|"defects assigned back"| F
    D & E & F & G & H & I -.->|"all read by"| J["REPORTS & DASHBOARDS<br/>progress · RTM · impact analysis · baselines ·<br/>plans · audit log · DOCX/PDF/CSV export"]
```

**Key facts about the end-to-end flow:**

- The phase order is defined by the `sdlc_phases` table: REQUIREMENT → DESIGN → DEVELOPMENT → TESTING → REPORTS → DEPLOYMENT → MAINTENANCE.
- A **project must be selected** before any module opens (`site/select-project` stores it in the session); every record is project-scoped.
- **Tasks/Planning span all phases** — a task can point to any module record via `module_ref_type`/`module_ref_id`.
- **Nothing is deleted silently**: every meaningful action in every module writes an `activity_logs` row (audit trail) via `AuditHelper`.
- **Defects loop back**: a failed test with cause `application_defect` creates a defect; fixing it sends work back to development; a passing retest auto-verifies the fix.
- **Deployment is gated by testing**: when the environment config requires it, deployment is blocked unless the matching test run passed with no open critical defects.

---

## 4. Foundation: Authentication, Project Selection, Roles

```mermaid
flowchart TD
    L["Login (username/email + password)"] --> CHK{Credentials valid?}
    CHK -->|No| L
    CHK -->|Yes| P{How many projects<br/>is the user a member of?}
    P -->|"0 (guest)"| G["Guest dashboard<br/>(read-only project list)"]
    P -->|"1"| S["Project auto-selected"]
    P -->|"2+"| SP["Select Project page"]
    SP --> S
    G --> RA["Request access to a project"]
    RA --> AR{"Admin/PM/TL reviews<br/>access request"}
    AR -->|Rejected| G
    AR -->|Approved| M["Added to project_members<br/>with requested role"] --> S
    S --> D["Role-based dashboard<br/>admin / pm / tl / team-member / guest"]
    D --> MOD["SDLC modules<br/>(all queries scoped to the selected project)"]
```

**Roles and what they can do (as enforced in code):**

| Role | Typical responsibilities |
|---|---|
| **Admin** | Everything, everywhere; manages users, integrations, master data, dev-workflow transitions |
| **PM** | Projects, plans, baselines, deployment approval, member management, all reports |
| **TL** | Task/sub-task creation, code review + TL approval + merge, design review, deployment approval, RTM |
| **Developer** | Own dev tasks: branch/code/commit/push/PR; sees only own tasks on dev index |
| **Tester** | Test cases/runs/executions, defects, evidence, automation runs |
| **BA** | Requirement gathering/analysis, traceability links |
| **Designer** | Designs and draw.io artifacts (not gated — any member can create) |
| **Guest** | Read-only project list; must request access to participate |

**Access request lifecycle:** `pending → approved | rejected`. Approval creates the `project_members` row and promotes a guest's global role.

---

## 5. Module Workflow — Planning & Tasks

**Purpose:** plan the project (MS Project-style plans with activities), then track work as tasks across all phases. Tasks are the glue between phases.

### 5.1 Input → Process → Integration → Outcome → Next stage

| | |
|---|---|
| **Input** | Plan/activity/task forms (title, assignee, dates, hours, priority, phase, parent task, linked module record); MS Project XML/MPP file; Jira issues |
| **Process** | PM creates plan + activities → tasks created/assigned (auto `TASK-###`) → assignee works → checklist drives progress % → status updates → review |
| **Integration** | Jira: pull issues in (mapped by email), push tasks out, two-way status/priority sync. MS Project: XML import/export; MPP stored as file reference only |
| **Outcome** | Task records with progress, comments, checklist; plan exports (CSV/XML); notifications to assignees; audit rows |
| **Next stage** | Dev tasks, deployments and maintenance records can be spawned from tasks (`dev_tasks.task_id`, `deployments.task_id`, `maintenance_records.task_id`) |

### 5.2 Task states

```mermaid
stateDiagram-v2
    [*] --> open
    open --> in_progress
    in_progress --> review : assignee finishes<br/>(notifies assigner)
    review --> completed
    open --> on_hold
    in_progress --> on_hold
    on_hold --> open
    open --> cancelled
    in_progress --> cancelled
    completed --> [*]
    note right of review : No server-side transition validation<br/>(unlike defects/deployments) —<br/>any status can be set via update-status
```

### 5.3 Jira integration flow

```mermaid
sequenceDiagram
    participant U as PM/TL (browser)
    participant PF as ProFlow TaskController
    participant J as Jira REST API v3
    U->>PF: Pull from Jira
    PF->>J: POST /rest/api/3/search/jql (project=KEY)
    J-->>PF: issues (summary, status, assignee email)
    PF->>PF: create tasks, dedupe by jira_issue_key,<br/>match assignee by users.email
    U->>PF: Push task to Jira
    PF->>J: POST /rest/api/3/issue
    J-->>PF: issue key → stored on task
    U->>PF: Sync all
    PF->>J: PUT issue (status/priority mapping)
    Note over PF,J: Status map: to do→open, in progress→in_progress,<br/>in review→review, done/closed→completed<br/>Priority map: critical↔Highest … low↔Low<br/>Any failure → JSON error, sync continues with next issue
```

---

## 6. Module Workflow — Requirement Management

**Purpose:** turn stakeholder documents into individually tracked, reviewed, approved and baselined requirements (`REQ-###` or custom prefix).

### 6.1 Input → Process → Integration → Outcome → Next stage

| | |
|---|---|
| **Input** | Requirement documents (docx/doc/xlsx/pptx/pdf), requirement fields (title, description, type, priority, acceptance criteria, stakeholder…), reviewer assignment, approve/reject comments |
| **Process** | Upload doc → tag requirements (web form or OnlyOffice plugin) → analysis → assign reviewer → approve/reject → PM/Admin creates baseline snapshot → optional document lock (read-only) |
| **Integration** | OnlyOffice Document Server (in-browser editing + tagging plugin); Node tagging API (IDs, renumbering); email to reviewers |
| **Outcome** | Requirement records with status + version, baseline snapshots (`baseline_items`), traceability links, notifications + audit rows |
| **Next stage** | Approved requirements feed Design (`display_designs.req_id`), Development (`dev_tasks.req_id`), Testing (`test_cases.req_id`), Defects (`defects.req_id`) and the RTM |

### 6.2 Requirement lifecycle

```mermaid
stateDiagram-v2
    [*] --> draft : tagged (web form or OnlyOffice plugin)
    draft --> under_analysis : analysis saved
    under_analysis --> under_review : reviewer assigned<br/>(in-app notification + email)
    under_review --> approved : ⛔ approve
    under_review --> rejected : ⛔ reject (comments)
    rejected --> under_analysis : rework
    approved --> baselined : PM/Admin baseline<br/>(snapshot into baseline_items)
    draft --> deferred
    note right of baselined : Baseline = frozen snapshot.<br/>Document can be locked → OnlyOffice<br/>opens read-only; untag/delete blocked.
```

### 6.3 OnlyOffice integration flow (edit + save)

```mermaid
sequenceDiagram
    participant U as User (browser)
    participant PF as ProFlow (Yii)
    participant ND as Node server :3010
    participant OO as OnlyOffice Docs
    U->>PF: Open requirement document
    PF->>U: Page with OnlyOffice editor iframe<br/>(doc URL = node /files/..., callbackUrl = node /callback)
    U->>OO: Edit document (iframe)
    OO->>ND: callback {status:2|6, url}
    ND->>OO: download edited file from url
    ND->>ND: overwrite web/uploads/requirements/<file>,<br/>bump updated_at in MySQL
    Note over U,OO: Plugin "Tag Requirement" (in-editor):<br/>browser → node /tag-requirement → MySQL (REQ IDs,<br/>parent/child, renumber) — bypasses Yii entirely
    Note over ND,OO: Save failure → {error:1}, logged;<br/>file not overwritten. 5s debounced force-save from browser.
```

---

## 7. Module Workflow — Design

**Purpose:** page/screen designs (`DD-###`) with widgets, plus versioned draw.io diagram artifacts (`DA-####`), review/approval at both levels, and generated design documents.

### 7.1 Input → Process → Integration → Outcome → Next stage

| | |
|---|---|
| **Input** | Page name/type, wireframe file, prototype URL, linked requirement; artifact name/type/domain, draw.io XML, external links/uploads; review comments |
| **Process** | Create design → add widgets/artifacts → draw diagrams in embedded draw.io → submit artifact → assign TL/PM reviewer → approve / request changes → generate design document (DOCX/PDF) |
| **Integration** | draw.io (diagram editing via postMessage), OnlyOffice + Python script (template-based design document generation/editing), PhpWord/mPDF (direct export) |
| **Outcome** | Approved designs + artifacts with version history, generated design documents, notifications (submit/approve/changes), audit rows |
| **Next stage** | Approved designs feed Development (`dev_tasks.design_id`); artifacts link back to requirements (`design_requirement_links`) |

### 7.2 Design + artifact lifecycles

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> under_review : reviewer assigned (bulk)
    under_review --> approved : ⛔ approve (TL/PM)
    under_review --> rejected : ⛔ reject
    note right of approved : Design locked for editing<br/>once approved

    state Artifact {
        [*] --> a_draft : created
        a_draft --> a_submitted : submit (from draft/<br/>changes_requested)
        a_submitted --> a_under_review : assign reviewer
        a_under_review --> a_approved : ⛔ approve
        a_under_review --> a_changes : ⛔ request changes
        a_changes --> a_submitted : rework + resubmit
    }
```

### 7.3 draw.io integration flow

```mermaid
sequenceDiagram
    participant U as Designer (browser)
    participant PF as ProFlow design module
    participant D as draw.io iframe
    U->>PF: Open artifact editor
    PF->>U: Page + draw.io iframe (embedUrl from tool_integrations)
    PF->>D: postMessage {action:'load', xml}
    U->>D: Draw diagram
    D-->>PF: change/export events (XML, SVG)
    PF->>PF: POST artifact-save → diagram_xml stored in DB
    Note over PF,D: Save failure → error shown in page,<br/>artifact unchanged (no retry)
```

**Design document generation:** PHP writes a JSON job file → `exec(python scripts/generate_design_doc.py)` merges the DOCX template + artifacts → saved under `uploads/designs/documents/` → optionally opened live in OnlyOffice (served and saved-back through the Node server). Python failure → flash error, no document.

---

## 8. Module Workflow — Development

**Purpose:** controlled implementation work (`DEV-###`): real Git workflow — branch, code in the browser workspace, commit, push, pull request, review, TL approval, merge — with full history and traceability.

### 8.1 Input → Process → Integration → Outcome → Next stage

| | |
|---|---|
| **Input** | Dev task (title, type, priority, linked requirement/design/task, assignee); commit message + changed files; PR title/target branch; review comments |
| **Process** | Create task → Start Development → workspace: sync repo → create branch → edit code (Monaco) → review diff → commit → push → create PR → code review → TL approve → merge → hand off to testing |
| **Integration** | Node git service (clone/pull/status/diff/branch/commit/push/log over the git CLI); GitLab/GitHub REST API for PR create + merge; manual URL fallback for other providers |
| **Outcome** | Commits (`dev_commits`), PRs (`dev_pull_requests`), state history, branch/commit/PR on the task, git-activity + review + traceability reports |
| **Next stage** | Status `merged` → `testing` hands off to the Testing module (`test_cases.dev_task_id`) |

### 8.2 Dev task lifecycle (configurable via Admin → Workflow)

```mermaid
stateDiagram-v2
    [*] --> open
    open --> in_progress : Start Development<br/>[admin/pm/tl/developer]
    in_progress --> code_review : Submit for Review<br/>[admin/pm/tl/developer]
    code_review --> changes_requested : ⛔ Request Changes<br/>[admin/pm/tl] notes required
    changes_requested --> in_progress : Resume Development
    code_review --> approved : ⛔ Approve (TL)<br/>[admin/pm/tl]
    approved --> merged : Merge<br/>[admin/pm/tl/developer]
    merged --> testing : Ready for Testing<br/>[admin/pm/tl/tester]
    testing --> completed : Complete<br/>[admin/pm/tl/tester]
    open --> rejected : ⛔ Reject [admin/pm/tl]
    in_progress --> rejected : ⛔ Reject [admin/pm/tl]
    completed --> [*]
```

Transitions are data-driven (`master_config` group `dev_workflow`: from/to/roles/label/completion %) and editable by admins per installation. Every change writes a `dev_state_history` row.

### 8.3 Git workspace integration flow

```mermaid
sequenceDiagram
    participant D as Developer (browser)
    participant PF as ProFlow development module
    participant ND as Node git service
    participant G as Git provider (GitLab/GitHub/…)
    D->>PF: Open Workspace (task DEV-102)
    PF->>ND: POST /git/verify (repo config from git_config)
    ND->>G: git ls-remote
    G-->>ND: refs
    ND-->>PF: connected ✓ / failed ✕ (token masked)
    D->>PF: Sync → ND clones or ff-pulls into workspaces/<project>/<repo>
    D->>PF: Create Branch (suggested: prefix + DEV-id + slug)
    PF->>ND: POST /git/branch → checkout -b from origin/default
    D->>PF: Edit files (Monaco) → Save → Review diff
    PF->>ND: file/write, diff
    D->>PF: Commit (message + selected files)
    PF->>ND: POST /git/commit → git add+commit<br/>→ row in dev_commits (deduped by hash)
    D->>PF: Push
    PF->>ND: POST /git/push → push -u origin branch<br/>(rejection → conflict guidance, nothing discarded)
    D->>PF: Create Pull Request
    PF->>G: provider REST API (MR/PR create)
    G-->>PF: PR URL + number → dev_pull_requests row
    Note over D,G: Later: reviewer approves → TL merges<br/>(provider API merge or recorded manual merge)<br/>→ task → merged → Ready for Testing
```

**If there is no repository configured**, the module still works in manual mode: branch/commit/PR can be recorded by hand (file versions + diff viewer retained).

---

## 9. Module Workflow — Testing

**Purpose:** test plans → suites → runs → case execution with evidence, failure analysis, defect lifecycle with retest loop, automation (Playwright first), STR report.

### 9.1 Input → Process → Integration → Outcome → Next stage

| | |
|---|---|
| **Input** | Test case (steps, type, linked requirement/dev task), plans/suites/runs, execution result + failure cause, evidence files (≤20MB), automation mappings |
| **Process** | Write case → review/approve case → plan (approve → activate) → build suites → create run → execute cases (manual or automated) → analyze failures → defects → fix → retest → close run with exit-criteria evaluation |
| **Integration** | Playwright via Node automation runner (async jobs; results written straight to MySQL). Registry ready for Selenium/Cypress/Postman/JMeter/ZAP |
| **Outcome** | Executions (append-only), evidence, defects (`DEF-###`), run statistics, exit evaluation, STR report, audit rows |
| **Next stage** | Deployment testing gate reads the latest completed/closed run; defects feed back to Development |

### 9.2 Lifecycles

```mermaid
stateDiagram-v2
    state "Test Plan" as P {
        [*] --> p_draft
        p_draft --> p_approved : ⛔ approve
        p_approved --> p_active : activate
        p_active --> p_completed : complete
    }
    state "Test Run" as R {
        [*] --> r_draft
        r_draft --> r_planned
        r_planned --> r_in_progress : start
        r_in_progress --> r_completed : all cases done
        r_completed --> r_closed : ⛔ close<br/>(exit-criteria panel + review notes)
    }
    state "Defect" as D {
        [*] --> d_open
        d_open --> d_in_progress
        d_in_progress --> d_fixed : developer fixes
        d_fixed --> d_verified : retest passes (auto)
        d_verified --> d_closed
        d_open --> d_rejected
        d_open --> d_deferred
    }
```

**Failure analysis rule:** a failing execution only creates a defect when the failure cause is `application_defect`; other causes (environment, test data, automation script, configuration, infrastructure, expected behavior changed) are recorded without a defect. A repeat failure **links the existing open defect** instead of creating a duplicate.

**Retest loop:** defect marked `fixed` → its failed run-cases reset to `not_run`; a passing re-execution auto-marks the defect `verified`.

### 9.3 Automation integration flow

```mermaid
sequenceDiagram
    participant T as Tester (browser)
    participant PF as ProFlow testing module
    participant ND as Node automation runner
    participant PW as Playwright
    T->>PF: "Run Automated" on a test run
    PF->>PF: collect pending run-cases with active mappings,<br/>create automation_jobs rows (queued)
    PF->>ND: POST /automation/run {job_id}
    ND-->>PF: 202 (async — page polls job status)
    ND->>PW: npx playwright test --grep … --reporter=json
    PW-->>ND: JSON results + screenshots/videos/traces
    ND->>ND: write test_executions, update run-cases,<br/>recompute run stats, store evidence — direct to MySQL
    T->>PF: poll → sees results; failures follow the<br/>normal failure-analysis → defect flow
    Note over ND,PW: Playwright not installed → job fails<br/>gracefully with a clear error
```

---

## 10. Module Workflow — Deployment

**Purpose:** environment configs per project, release planning with approval, async execution through the Node worker, logs, retry and rollback.

### 10.1 Input → Process → Integration → Outcome → Next stage

| | |
|---|---|
| **Input** | Deployment (version, environment config, branch/commit/tag, release notes, checklist); approval/rejection reason; environment config (script or CI tool, health-check URL, approval + testing-gate flags) |
| **Process** | Plan release → (UAT/prod) approval → pre-deploy validation (version, config, testing gate) → queue job → Node worker runs script or triggers CI → health check → deployed / failed → retry or rollback |
| **Integration** | Any CLI deploy script (SSH/Docker/kubectl/Ansible) or CI webhook (Jenkins/GitHub Actions/GitLab CI); HTTP health check |
| **Outcome** | Deployment record with timestamps + failure reason, masked job logs, rollback records, per-environment stats |
| **Next stage** | Maintenance (post-release work) |

### 10.2 Deployment lifecycle

```mermaid
stateDiagram-v2
    [*] --> planned
    planned --> awaiting_approval : env requires approval<br/>(default UAT/prod)
    planned --> approved : no approval needed
    awaiting_approval --> approved : ⛔ approve (PM/manager)
    awaiting_approval --> rejected : ⛔ reject (reason required)
    approved --> deploying : Deploy (validation gate must pass)
    deploying --> deployed : worker: script OK + health check OK
    deploying --> failed : worker: script error / health check failed
    failed --> deploying : Retry
    deployed --> rolled_back : rollback deployment succeeded
    planned --> cancelled
    approved --> cancelled
    cancelled --> planned
    note right of deploying : Validation gate: version present, config active,<br/>optional testing gate — latest completed/closed<br/>test run (matched by build_version) must have<br/>0 failures and 0 open critical defects
```

### 10.3 Async execution flow

```mermaid
sequenceDiagram
    participant M as PM/TL (browser)
    participant PF as ProFlow deployment module
    participant ND as Node deployment worker
    participant T as Target (server / CI)
    M->>PF: Deploy (after approval + validation gate)
    PF->>PF: create deployment_jobs row (queued)
    PF->>ND: POST /deployment/run {job_id}
    ND-->>PF: 202 (async; page polls job-status, live log tail)
    ND->>T: run deploy script OR trigger CI webhook<br/>(secrets injected, never logged)
    T-->>ND: output (captured, secrets masked)
    ND->>T: health check (5 attempts × 5s)
    ND->>ND: write job + deployment status to MySQL<br/>(deployed / failed + reason + timestamps)
    Note over M,ND: Rollback = new deployment targeting last<br/>successful version; original marked rolled_back.<br/>Cancel running job → SIGTERM → failed.
```

---

## 11. Module Workflow — Maintenance

**Purpose:** post-release bug fixes, updates, performance and adaptation work.

| | |
|---|---|
| **Input** | Maintenance record (type bug_fix/update/performance/adaptation, severity, priority, assignee, affected module, optional linked task, root cause + resolution) |
| **Process** | Report → investigate → fix → testing → resolve (root cause + resolution captured) → verify → close |
| **Integration** | none |
| **Outcome** | Resolved records with resolution metadata; reports (by type/severity/status, monthly trend, avg resolution days); audit rows |
| **Next stage** | New work found during maintenance loops back into Tasks/Development manually |

```mermaid
stateDiagram-v2
    [*] --> reported
    reported --> under_investigation : Start Investigation
    under_investigation --> in_progress : Start Fixing
    in_progress --> testing : Ready for Testing
    testing --> resolved : Resolve (root cause + resolution)
    resolved --> verified : Verify
    verified --> closed : Close (record locked)
    closed --> [*]
```

(The linear chain is guided by the UI; `update-status` itself accepts any status. Closed records cannot be edited.)

---

## 12. Module Workflow — Reporting, Dashboard & Notifications

- **Dashboard** (`dashboard/index`): pure read; renders a role-specific landing page — admin (global stats), pm (project stats, workload, module progress), tl (team + pending reviews), team-member (my tasks), guest (read-only projects).
- **Report module** (`report/default/*`): the terminal consumer stage — reads requirements, designs, dev tasks, test cases, defects (joined on `req_id`), plans, tasks and `activity_logs`. Produces HTML reports plus **DOCX** (PhpWord), **PDF** (mPDF) and **CSV** exports. RTM and impact analysis restricted to admin/pm/tl.
- **Module-specific reports** live inside their modules: testing STR report, development report (review stats, git activity, traceability), deployment report (failures, durations), maintenance report, requirement baseline report.
- **Notifications**: in-app bell in the layout (unread count + recent 5, per page load). Written by requirement (review assignment), design (submit/approve/changes) and tasks (assigned/review); also email for requirement review assignment (SMTP — currently file transport, saved under `runtime/mail/`).
- **Audit log**: every module writes `activity_logs` via `AuditHelper` (user, project, module, action, entity, IP, user-agent); read back in Admin → Activity Log and Report → Audit Log.

---

## 13. Cross-Module Traceability

The implemented traceability chain (foreign keys as they actually exist):

```mermaid
flowchart LR
    subgraph REQ["Requirement"]
        R["requirements<br/>(REQ-###)"]
        BL["requirement_baselines<br/>+ baseline_items (snapshots)"]
        TR["requirement_traceability<br/>(req ↔ req)"]
    end
    subgraph DES["Design"]
        DD["display_designs<br/>(DD-###) · req_id"]
        DA["design_artifacts (DA-####)<br/>· req_id + design_requirement_links"]
    end
    subgraph DEV["Development"]
        DT["dev_tasks (DEV-###)<br/>· req_id · design_id · task_id"]
        DC["dev_commits<br/>· dev_task_id"]
        PR["dev_pull_requests<br/>· dev_task_id"]
    end
    subgraph TST["Testing"]
        TC["test_cases (TC-###)<br/>· req_id · dev_task_id"]
        TE["test_executions<br/>· tc_id · test_run_id"]
        DF["defects (DEF-###)<br/>· tc_id · req_id"]
        TR2["test_runs · build_version"]
    end
    subgraph DPL["Deployment"]
        DP["deployments<br/>· task_id · version"]
    end
    subgraph MNT["Maintenance"]
        MR["maintenance_records<br/>· task_id · related_entity_*"]
    end
    TSK["tasks (TASK-###)<br/>· phase_id · module_ref_type/id · jira_issue_key"]

    R --> DD --> DT
    R --> DT
    DT --> DC
    DT --> PR
    R --> TC
    DT --> TC
    TC --> TE --> DF
    DF -.->|"fix loops back"| DT
    TR2 -.->|"testing gate (build_version = version)"| DP
    TSK --> DT
    TSK --> DP
    TSK --> MR
    R --> BL
    R --> TR
```

**Where a user can see the chain:**

- Requirement → view page shows linked designs, dev tasks, test cases, baselines.
- **RTM** (requirement module + report module): requirement → design → dev task → test case → defect matrix (admin/pm/tl).
- **Development report → traceability table**: requirement → design → dev task → branch → commits → PR → test cases.
- **Deployment validation gate**: deployment version ↔ test run `build_version`.
- Every hop is also reconstructable from `activity_logs`.

---

## 14. Integration Catalog

| Integration | Configured in | Used by | ProFlow sends | Comes back | On failure |
|---|---|---|---|---|---|
| **OnlyOffice Docs** | Admin → Integrations (`onlyoffice`) | Requirement, Design | editor config, file URL, callback URL, forcesave | edited document via callback → Node overwrites file | save error logged, file untouched; config fetch → 502 page error |
| **Node companion server** | `params.nodeServerUrl` (:3010) | Requirement, Design, Development, Testing, Deployment | REST calls (tagging, git, automation, deployment), file serving | JSON results; writes results into MySQL itself | JSON `{success:false}`; module page shows a clear "companion server not running" message |
| **draw.io** | Admin → Integrations (`drawio`, embedUrl) | Design | `load` postMessage with XML | XML/SVG via change/export events | in-page error; artifact unchanged |
| **Jira** | Admin → Integrations (`jira`) | Tasks | issue create/update; JQL search | issues → tasks; issue key | JSON error; sync-all continues per-issue |
| **Git providers** (GitLab/GitHub/Bitbucket/Azure) | Admin → Git Config (`git_config`) | Development | git CLI ops via Node; PR/MR create+merge via REST | refs, commits, PR URL/number | connection badge ✕; push conflict → guidance, local work preserved; PR API failure → manual URL fallback |
| **Playwright** | Admin → Integrations (`playwright`) | Testing | job dispatch `{job_id}` | executions/evidence written to MySQL | job marked failed with error; graceful "not installed" message |
| **Deploy targets** (script / Jenkins / GitHub Actions / GitLab CI) | Deployment env config + Admin → Integrations | Deployment | job payload (script/env/secrets) or CI webhook trigger | captured logs (masked), health-check result | deployment `failed` + reason; retry/rollback available |
| **SMTP** | Yii mailer config | Requirement, Auth | review-assignment + password-reset emails | — | error logged/flash; in-app notification still created |
| **PhpWord / mPDF** | Composer | Design, Report | report/document data | DOCX/PDF downloads | flash error + redirect |
| **Python doc generator** | `scripts/generate_design_doc.py` | Design | JSON job file (template + artifacts) | DOCX in uploads/designs/documents | flash error, no document |
| **MS Project** | — (file upload/export) | Tasks/Planning | XML export (CSV too) | XML import creates activities; MPP stored as reference only | import error → flash message |

---

## 15. Failure, Approval and Completion Behaviour

**Approval gates (who decides what):**

| Gate | Where | Who |
|---|---|---|
| Access request approved/rejected | Admin | admin/pm/tl |
| Requirement approved/rejected | Requirement | assigned reviewer |
| Baseline created / document locked | Requirement | pm/admin |
| Design approved/rejected | Design | tl/pm/admin |
| Artifact approved / changes requested | Design | tl/pm/admin |
| Code review: approve / request changes | Development | tl/pm/admin |
| Pull request merged | Development | tl/pm/admin |
| Test case / plan approved | Testing | any logged-in user (no role gate in code) |
| Test run closed (exit criteria) | Testing | any logged-in user |
| Deployment approved/rejected | Deployment | pm/admin (manager roles) |

**Failure behaviour (what the user sees):**

- **Integration unreachable** → explicit error badge/message (e.g. "Repository Connection Failed ✕", "companion server not running"); the rest of the app keeps working.
- **Async job fails** (automation/deployment) → job `failed` with a human-readable error; logs retained (secrets masked); retry available.
- **Git conflict** → pull/push is refused with guidance ("get the latest code, resolve, commit, push again"); local work is never silently discarded.
- **Validation gate fails** (deployment) → Deploy blocked, report shows exactly which check failed.
- **Rejected reviews** (requirement/design/dev) → record returns to a rework state with mandatory comments preserved in history.

**Completion behaviour:**

- Dev task `completed` / test run `closed` / deployment `deployed` / maintenance `closed` are terminal states with full history preserved (state history tables, executions append-only).
- Deleting is restricted where history matters: test cases with executions cannot be deleted; defect/execution history is never rewritten; rollback creates a new deployment instead of editing the old one.

---

## 16. Known Gaps Between Documentation and Implementation

Found during source analysis (implementation is authoritative; these are flagged, not invented):

1. `requirements.parent_req_id` and `is_deleted` are used by the Node tagging API but are **absent from `sql/schema.sql`** (schema drift — they exist only in the live DB).
2. `display_designs.status = 'version_confirmed'` exists in the ENUM but **no controller action sets it** (only the manual edit form).
3. `design_artifacts` statuses `in_progress` and `baselined` are defined but never set by controller code.
4. `requirements.is_baselined = 1` is checked by the Node untag/delete guard, but no PHP action ever sets it on the requirement row (baselining snapshots into `baseline_items` without flipping the flag).
5. `test_cases.status = 'changes_requested'` is used by code; the base schema ENUM does not include it (applied via testing Module init DDL / migration).
6. Task status changes have **no server-side transition validation** (unlike defects/deployments/dev tasks).
7. The Testing module enforces **no role checks beyond login** — approval/closure actions are open to any authenticated user (UI guides tester/TL roles).
8. Emails use **file transport** (`runtime/mail/`) — SMTP not configured.
9. Node-app writes (tagging API, git commits sync, automation/deployment results) do **not** create `activity_logs` audit rows; PHP-side actions do.
10. `maintenance_records` table is created at runtime by module init, not present in `sql/schema.sql`.

---

> Diagrams in this document describe the implementation as of 2026-08-13. When a module's workflow changes, update the matching diagram and this date.
