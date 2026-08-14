# ProFlow v2.0 — Complete Module Documentation

> **Project:** ProFlow PMS (PHP 7.4 / Yii 2.0.55 / MySQL)
> **Base Path:** `D:\Projects\products\PMS_Upgrade\proflow`

---

## Table of Contents

1. [System Architecture](#1-system-architecture)
2. [Task Management](#2-task-management)
3. [Requirement Module](#3-requirement-module)
4. [Design Module](#4-design-module)
5. [Development Module](#5-development-module)
6. [Testing Module](#6-testing-module)
7. [Deployment Module](#7-deployment-module)
8. [Maintenance Module](#8-maintenance-module)
9. [Admin Module](#9-admin-module)
10. [Report Module](#10-report-module)
11. [Traceability Chain](#11-traceability-chain)
12. [Role-Based Access](#12-role-based-access)
13. [Glossary](#13-glossary)

---

## 1. System Architecture

```
                    ┌─────────────────────────────────────┐
                    │          ProFlow Application          │
                    │         Yii 2.0.55 / PHP 7.4          │
                    └─────────────────────────────────────┘
                                      │
          ┌───────────┬───────────┬───┴───┬───────────┬───────────┐
          │           │           │       │           │           │
     ┌────▼────┐ ┌───▼───┐ ┌───▼───┐ ┌──▼──┐ ┌───▼───┐ ┌───▼───┐
     │Require- │ │Design │ │Devel- │ │Test-│ │Deploy- │ │Maint- │
     │ment     │ │       │ │opment │ │ing  │ │ment    │ │enance │
     └────┬────┘ └───┬───┘ └───┬───┘ └──┬──┘ └───┬───┘ └───┬───┘
          │           │         │        │         │          │
          └───────────┴─────────┴────────┴─────────┴──────────┘
                                   │
                          ┌────────▼────────┐
                          │   SQL Database   │
                          │   (proflow_v2)   │
                          └─────────────────┘
```

### User Roles & Hierarchy

```
                    ┌───────────┐
                    │   ADMIN   │  — System-wide access, all permissions
                    └─────┬─────┘
                          │
                    ┌─────▼─────┐
                    │  PM (Proj │  — Project Manager: full module control
                    │  Manager) │    create/edit/delete all items
                    └─────┬─────┘
                          │
                    ┌─────▼─────┐
                    │ TL (Team  │  — Team Lead: read + create sub-tasks,
                    │  Lead)    │    assign work, review
                    └─────┬─────┘
                          │
          ┌───────────┬───┴───┬───────────┐
          │           │       │           │
    ┌─────▼─────┐ ┌──▼───┐ ┌─▼────┐ ┌────▼────┐
    │ Developer │ │Test- │ │ BA   │ │Designer │
    │           │ │er    │ │(Bus.│ │         │
    └───────────┘ └──────┘ │Anal.)│ └─────────┘
                           └──────┘
    ┌───────────┐
    │   GUEST   │  — Read-only, must request access
    └───────────┘
```

---

## 2. Task Management

### Module: `TaskController` (root controller, no sub-module)

#### Key Features

- **Role-based visibility** — Managers see all tasks; developers/testers see only their own
- **Task hierarchy** — Tasks can have parent-child (sub-task) relationships
- **Status workflow** — `open → in_progress → review → completed`
- **Module linking** — Tasks can link to requirements, designs, dev tasks, test cases
- **Plan linking** — Tasks link to Plan Activities for full traceability
- **Checklist** — JSON-based checklist with auto-calculated progress %
- **Comments** — Task-specific comment threads

#### Workflow

```
                   ┌─────────┐
                   │  OPEN   │
                   └────┬────┘
                        │  Work started
                   ┌────▼────────┐
                   │ IN_PROGRESS │
                   └────┬────────┘
                        │  Ready for review
                   ┌────▼────┐
                   │ REVIEW  │
                   └────┬────┘
                        │  Approved
                   ┌─────▼──────┐
                   │ COMPLETED  │
                   └────────────┘
```

#### Traceability

```
  Project Plan  ──►  Plan Activity  ──►  Task  ──►  Dev Task
                                                    │
                                                    ├──►  Test Case
                                                    │
                                                    ├──►  Deployment
                                                    │
                                                    └──►  Maintenance
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Task List | `/task/index` | HTML | Filtered task list with status/priority/phase |
| Progress Report | `/report/default/progress` | HTML/DOCX/PDF | Task stats by phase, team stats |
| Plan Report | `/report/default/plan-report` | HTML | Plan activities grouped by phase |
| Plan Export CSV | `/task/export-plan?id=X` | CSV | Download plan as spreadsheet |
| Plan Export XML | `/task/export-plan-xml?id=X` | XML | MS Project-compatible XML |

---

## 3. Requirement Module

### Route: `/requirement/default/*`

#### Key Features

- **Document-based workflow** — Upload BRD/SRS documents, tag individual requirements
- **Full lifecycle** — `draft → under_analysis → under_review → approved → baselined → rejected`
- **Analysis phase** — Add traceability links between requirements, set priority
- **Review workflow** — Assign reviewers, approve/reject with comments
- **Baseline management** — PM can create baselines to freeze requirement versions
- **Traceability Matrix (RTM)** — Full bidirectional traceability report

#### Workflow

```
   ┌───────────┐
   │  DRAFT    │
   └─────┬─────┘
         │  Analysis complete
   ┌─────▼─────────┐
   │ UNDER_ANALYSIS │  ← Add traceability links
   └─────┬─────────┘
         │  Submitted for review
   ┌─────▼─────────┐
   │ UNDER_REVIEW   │  ← Reviewer approves/rejects
   └─────┬─────────┘
         │
    ┌────┴────┐
    │         │
    ▼         ▼
 ┌──────┐ ┌─────────┐
 │APPR- │ │ REJECTED│  ← Can be re-submitted
 │OVED  │ └─────────┘
 └──┬───┘
    │  Baselined (PM action)
 ┌──────────┐
 │BASELINED │  ← Frozen, no edits allowed
 └──────────┘
```

#### Traceability

```
  Document ──► Requirement ──► Requirement (trace link)
                    │
                    ├──► Display Design
                    │
                    ├──► Dev Task
                    │
                    └──► Test Case
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Requirements List | `/requirement/default/index` | HTML | Filtered by type/status/document |
| Analysis View | `/requirement/default/analysis` | HTML | Requirements pending analysis |
| Review View | `/requirement/default/review` | HTML | Review queue with assign action |
| RTM | `/requirement/default/rtm` | HTML | Full Requirement Traceability Matrix |
| Baseline Report | `/report/default/baseline-report` | HTML | Summary of all baselines |

---

## 4. Design Module

### Route: `/design/default/*`

#### Key Features

- **Screen-level designs** — Each design represents a screen/page mockup
- **Wireframe uploads** — Attach mockup images per design
- **Widget system** — Define interactive widgets within a design:
  - Text, Number, Date, Dropdown, Checkbox, Radio, Button
  - Table, Chart, Image, Modal, Tab, Accordion, Card
- **Review/approve workflow** — Similar to requirements
- **Re-ordering** — Drag-free widget order via AJAX

#### Workflow

```
   ┌─────────┐
   │  DRAFT  │
   └────┬────┘
        │  Submit for review
   ┌────▼─────┐
   │UNDER_REV-│
   │ IEW      │
   └────┬─────┘
        │
    ┌───┴───┐
    │       │
    ▼       ▼
 ┌──────┐ ┌────────┐
 │APPR- │ │RETUR-  │  ← Edits needed
 │OVED  │ │NED     │
 └──────┘ └────────┘
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Design List | `/design/default/index` | HTML | Filtered by status/type |
| Review Queue | `/design/default/review` | HTML | Designs pending review |

---

## 5. Development Module

### Route: `/development/default/*`

#### Key Features

- **Development tasks** — Each dev task has auto-generated ID (`DEV-NNN`)
- **Kanban board** — Toggle between table list and drag-free Kanban view
- **Git integration** — Branch, commit hash, PR URL per dev task
- **File version tracking** — Track file changes with diffs between versions
- **Status workflow** — Configurable via WorkflowConfig:
  - `backlog → to_do → in_progress → in_review → completed`
- **State history** — Full audit of every status transition with timestamps
- **Task linking** — Each dev task links to a parent task for traceability

#### Workflow

```
  ┌─────────┐
  │ BACKLOG │
  └────┬────┘
       │  Sprint planning
  ┌────▼────┐
  │ TO_DO   │
  └────┬────┘
       │  Work started
  ┌────▼────────┐
  │ IN_PROGRESS │  ← Branch created, commits made
  └────┬────────┘
       │  Ready for review
  ┌────▼────────┐
  │ IN_REVIEW   │  ← Code review, PR submitted
  └────┬────────┘
       │  Approved
  ┌────▼─────────┐
  │ COMPLETED    │
  └──────────────┘
```

#### Git Integration Flow

```
  Dev Task Created
        │
        ▼
  Branch Created (feature/DEV-123-fix)
        │
        ▼
  ┌─────────────────────┐
  │ Commits → Push → PR │  ← Tracked via actionBranch()
  └─────────┬───────────┘
            │
            ▼
  File Versions Logged (actionSaveFileVersion)
        │
        ▼
  Code Reviewed → Status → COMPLETED
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Dev Task List | `/development/default/index` | HTML/JS | Table + Kanban view with filters |
| Development Report | `/development/default/report` | HTML | Status/type breakdown, member stats |
| Workflow Config | `/development/default/workflow-config` | HTML | Admin: configure status transitions |

---

## 6. Testing Module

### Route: `/testing/default/*`

#### Key Features

- **Test case management** — Create with JSON-based test steps (action/expected)
- **Status lifecycle** — `draft → under_review → approved`
- **Test execution** — Execute test cases with result (pass/fail/blocked)
- **Auto-defect creation** — Failed executions auto-create a defect
- **Defect management** — Full defect lifecycle with severity/priority/status

#### Test Case Workflow

```
  ┌─────────┐
  │  DRAFT  │
  └────┬────┘
       │  Submit for review
  ┌────▼─────────┐
  │ UNDER_REVIEW │
  └────┬─────────┘
       │
    ┌──┴───┐
    │      │
    ▼      ▼
 ┌──────┐ ┌────────┐
 │APPR- │ │ RET-   │  ← Edits needed
 │OVED  │ │ URNED  │
 └──────┘ └────────┘
```

#### Test Execution Flow

```
  Select Test Case
        │
        ▼
  Execute (actionExecuteCase)
        │
    ┌───┴───┐
    │       │
    ▼       ▼
   PASS    FAIL ──► Auto-create Defect (inject step/expected/actual)
    │       │
    └───┬───┘
        │
        ▼
  Execution Recorded in test_executions
```

#### Defect Lifecycle

```
  ┌───────────┐
  │   OPEN    │
  └─────┬─────┘
        │  Being worked on
  ┌─────▼──────────┐
  │ IN_PROGRESS     │
  └─────┬──────────┘
        │  Fix deployed
  ┌─────▼──────────┐
  │ RESOLVED        │
  └─────┬──────────┘
        │  Verified by tester
  ┌─────▼──────┐
  │ VERIFIED    │
  ├─────────────┤
  │ REOPENED    │  ← If fix fails verification
  └─────────────┘
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Test Cases | `/testing/default/index` | HTML | Filtered test case list |
| Defects | `/testing/default/defects` | HTML | Defect list with severity/status stats |
| STR Report | `/testing/default/str-report` | HTML | Software Test Report: execution + defect stats |

---

## 7. Deployment Module

### Route: `/deployment/default/*`

#### Key Features

- **Environment management** — Development → Staging → UAT → Production
- **Release planning** — Version, branch, commit hash, tag, release notes
- **Status workflow** — `planned → in_progress → deployed / failed`
- **Rollback support** — One-click rollback with version tracking
- **Deployment checklist** — JSON checklist with pass/fail items
- **Config integration** — Each deployment picks a server config (URL, deploy script)
- **Task linking** — Deployments link to parent Task for traceability

#### Workflow

```
  ┌──────────┐
  │  PLANNED │  ← Version, config, branch, commit specified
  └────┬─────┘
       │  Start deployment
  ┌────▼──────────┐
  │ IN_PROGRESS    │  ← Deployment in progress
  └────┬──────────┘
       │
    ┌──┴───┐
    │      │
    ▼      ▼
 ┌────────┐ ┌────────┐
 │DEPLOYED│ │ FAILED │
 └───┬────┘ └────────┘
     │  Issue detected (Rollback)
 ┌────▼──────────┐
 │ ROLLED_BACK   │  ← Previous version restored
 └───────────────┘
```

#### Environment Pipeline

```
  Development ──► Staging ──► UAT ──► Production
       │              │         │         │
       ▼              ▼         ▼         ▼
  Dev testing    QA team    User      Live users
                 testing   acceptance
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Deployments | `/deployment/default/index` | HTML | Filtered list with env/status filters |
| Deployment Report | `/deployment/default/report` | HTML | Environment breakdown, success rates, version history |

---

## 8. Maintenance Module

### Route: `/maintenance/default/*`

#### Key Features

- **Four maintenance types:**
  - `bug_fix` — Production bug fixes
  - `update` — Software updates/patches
  - `performance` — Performance improvements
  - `adaptation` — Adapting to changing requirements/environment
- **Full lifecycle** — `reported → under_investigation → in_progress → testing → resolved → verified → closed`
- **Severity levels** — Minor, Major, Critical, Blocker
- **Resolution tracking** — Root cause analysis + resolution details
- **Task linking** — Maintenance records link to parent Task
- **Audit logging** — Every status change logged

#### Workflow

```
  ┌──────────┐
  │ REPORTED │  ← Issue reported with type/severity/priority
  └────┬─────┘
       │  Investigation started
  ┌────▼──────────────────┐
  │ UNDER_INVESTIGATION    │  ← Root cause analysis
  └────┬──────────────────┘
       │  Fix started
  ┌────▼──────────┐
  │ IN_PROGRESS    │  ← Fix being developed
  └────┬──────────┘
       │  Ready for testing
  ┌────▼──────┐
  │ TESTING   │  ← QA verification
  └────┬──────┘
       │  Fix applied
  ┌────▼──────────┐
  │  RESOLVED     │  ← Root cause + resolution documented
  └────┬──────────┘
       │  Verified OK
  ┌────▼──────────┐
  │  VERIFIED     │
  └────┬──────────┘
       │  Closed
  ┌────▼──────┐
  │  CLOSED   │
  └───────────┘
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Maintenance List | `/maintenance/default/index` | HTML | Filtered by status/type/severity/priority |
| Maintenance Report | `/maintenance/default/report` | HTML | Type breakdown, severity distribution, monthly trend |

---

## 9. Admin Module

### Routes: `/admin/default/*` and `/admin/user-manual/*`

#### Key Features

- **User management** — CRUD users, activate/deactivate, role assignment
- **Project management** — CRUD projects, member management, git config
- **Project member management** — Add/remove members, assign project roles
- **Access request handling** — Guest users request access, admin approves/rejects
- **Git configuration** — Per-project git provider setup (GitLab/GitHub/Bitbucket/Azure)
- **Tool integrations** — JIRA, GitLab, GitHub, OnlyOffice, MPP, Slack, Teams
- **Master data** — Key-value configuration editor (priorities, statuses, workflow)
- **User manuals** — Upload/manage PDF/documentation files per module
- **Activity log viewer** — Recent 200 entries with user/IP

#### Access Request Flow

```
  Guest User                    Admin/PM
      │                            │
      ▼                            │
  Request Access                    │
  (select project + role)           │
      │                            │
      └────────── Pending ─────────►│
                                    │
                              ┌─────┴─────┐
                              │           │
                              ▼           ▼
                         ┌─────────┐ ┌─────────┐
                         │ APPROVE │ │  REJECT │
                         └────┬────┘ └─────────┘
                              │
                              ▼
                     User role upgraded
                     from GUEST to requested
                     role in project
```

#### Available Reports

| Report | Location | Format | Description |
|--------|----------|--------|-------------|
| Users | `/admin/default/users` | HTML | User list with status toggle |
| Projects | `/admin/default/projects` | HTML | Project list with config |
| Access Requests | `/admin/default/access-requests` | HTML | Pending requests with approve/reject |
| Activity Log | `/admin/default/activity-log` | HTML | Last 200 entries |
| User Manuals | `/admin/user-manual/index` | HTML | Uploaded manuals management |

---

## 10. Report Module

### Route: `/report/default/*`

#### Key Features

- **Progress Report** — Task stats by phase + team workload
  - Export: DOCX (PHPWord), PDF (mPDF)
- **Requirement Traceability Matrix (RTM)** — Bidirectional mapping
- **Impact Analysis** — Requirements grouped by document with status
- **Baseline Report** — Baselined version summaries
- **Plan Report** — Activities grouped by phase
- **Audit Log** — Filterable (module/action/user/date) with CSV export

#### Report Matrix

| Report | Filters | Export | Audience |
|--------|---------|--------|----------|
| Progress | Phase | DOCX, PDF | PM, Admin |
| RTM | — | HTML | PM, TL, BA |
| Impact Analysis | Requirement | HTML | PM, BA |
| Baseline | Baseline | HTML | PM, QA |
| Plan | Activity/Phase | HTML | PM, TL |
| Audit Log | Module, Action, User, Date | CSV | Admin |

---

## 11. Traceability Chain

### Complete End-to-End Traceability

```
                        ┌──────────────────────┐
                        │    Project Plan       │
                        │ (project_plans)       │
                        └──────────┬───────────┘
                                   │
                                   ▼
                        ┌──────────────────────┐
                        │    Plan Activity      │
                        │ (plan_activities)     │
                        └──────────┬───────────┘
                                   │ plan_activity_id
                                   ▼
                        ┌──────────────────────┐
                        │       TASK            │
                        │   (tasks)             │
                        └───┬────┬────┬────┬───┘
                            │    │    │    │
              ┌─────────────┘    │    │    └─────────────┐
              │                  │    │                  │
              ▼                  ▼    ▼                  ▼
     ┌────────────────┐  ┌──────────┐  ┌────────────┐  ┌────────────────┐
     │  Dev Task      │  │TestCase  │  │Deployment  │  │ Maintenance    │
     │(dev_tasks)     │  │(test_ca- │  │(deploy-    │  │(maintenance_  │
     │                │  │ses)      │  │ments)      │  │records)        │
     └────────────────┘  └──────────┘  └────────────┘  └────────────────┘
              │               │
              ▼               ▼
     ┌────────────────┐  ┌──────────┐
     │  Requirement   │  │ Defect   │
     │(requirements)  │  │(defects) │
     │                │  │          │
     └────────────────┘  └──────────┘
```

### Module Reference System

Tasks can link to any SDLC module via `module_ref_type` + `module_ref_id`:

```
Task.module_ref_type = 'REQUIREMENT' ──► /requirement/default/view?id=X
Task.module_ref_type = 'DESIGN'      ──► /design/default/view?id=X
Task.module_ref_type = 'DEVELOPMENT' ──► /development/default/view?id=X
Task.module_ref_type = 'TESTING'     ──► /testing/default/view?id=X
Task.module_ref_type = 'DEPLOYMENT'  ──► /deployment/default/view?id=X
Task.module_ref_type = 'MAINTENANCE' ──► /maintenance/default/view?id=X
```

### Project-Level Role Access

```
  User ──► Project Membership (project_members)
             │
             ├── role_in_project = 'pm'        → Effective: PM
             ├── role_in_project = 'tl'        → Effective: TL
             ├── role_in_project = 'developer' → Effective: Developer
             ├── role_in_project = 'tester'    → Effective: Tester
             ├── role_in_project = 'ba'        → Effective: BA
             ├── role_in_project = 'designer'  → Effective: Designer
             └── role_in_project = NULL        → Falls back to global role
```

---

## 12. Role-Based Access

### Module Permissions by Role

| Module | Admin | PM | TL | Dev | Tester | BA | Designer | Guest |
|--------|-------|----|----|-----|--------|----|----------|-------|
| Task | All | All | Own+Team | Own | Own | Own | Own | — |
| Requirement | All | All | Read | Read | Read | Create | Read | — |
| Design | All | All | Read | Read | Read | Read | Create | — |
| Development | All | All | All | Own+Create | Read | Read | Read | — |
| Testing | All | All | Read | Read | All | Read | Read | — |
| Deployment | All | All | Read | — | — | — | — | — |
| Maintenance | All | All | Assign | Own | Own | Own | Own | — |
| Admin | All | Partial | Partial | — | — | — | — | — |
| Reports | All | All | Partial | — | — | — | — | — |

### Dashboard by Role

| Role | Dashboard Content |
|------|------------------|
| Admin | System-wide stats: users, projects, tasks, defects, activity log |
| PM | Task stats by status, overdue tasks, requirements, defects, team members, phase breakdown, workload |
| TL | My tasks, team tasks, pending reviews, open defects |
| Developer | My active tasks, in-progress count, completed today, overdue |
| Tester | Same as Developer (own tasks) |
| Guest | Project listing + request access form |

---

## 13. Glossary

| Term | Definition |
|------|------------|
| **PM** | Project Manager — full project control |
| **TL** | Team Lead — manages team workflow |
| **BA** | Business Analyst — requirements ownership |
| **RTM** | Requirement Traceability Matrix |
| **STR** | Software Test Report |
| **UAT** | User Acceptance Testing |
| **SDLC** | Software Development Life Cycle |
| **Kanban** | Visual workflow board (drag-free in ProFlow) |
| **Baseline** | Frozen snapshot of requirements at a point in time |
| **Rollback** | Reverting to a previous version during deployment |
| **Dev Task ID** | Auto-generated ID format: `DEV-NNN` (e.g., DEV-042) |
| **Checklist** | JSON-based task list with done/undone items |
| **Plan Activity** | A scheduled activity within a Project Plan |
| **Phase** | SDLC phase (REQUIREMENT → DESIGN → DEVELOPMENT → TESTING → DEPLOYMENT → MAINTENANCE) |
| **Project Role** | Role assigned per-project via `project_members.role_in_project` (overrides global role) |
| **Effective Role** | The resolved role (project role if exists, otherwise global role) |
| **Audit Log** | Immutable record of all user actions (module, action, entity, description, IP, timestamp) |
