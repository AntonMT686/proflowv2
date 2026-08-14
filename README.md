# ProFlow v2.0

> Role-Based SDLC Project Management System

ProFlow is a comprehensive project management application covering the full software development lifecycle — from requirements gathering through design, development, testing, deployment, and maintenance.

---

## Key Features

- **8 SDLC Modules** — Requirement, Design, Development, Testing, Deployment, Maintenance, Admin, Reports
- **Role-Based Access** — 8 roles (Admin, PM, TL, Developer, Tester, BA, Designer, Guest) with project-level overrides
- **Multi-Project** — Users can work across multiple projects with different roles
- **Full Traceability** — End-to-end linking from requirements → designs → development → testing → deployment
- **Centralized Notifications** — Event-driven in-app notifications (mandatory) + configurable email channel with delivery tracking
- **OnlyOffice Integration** — In-document requirement tagging and editing
- **draw.io Diagrams** — Embedded diagram editor for design artifacts
- **Document Generation** — DOCX and PDF export for reports and design documents
- **Audit Logging** — Complete activity trail for compliance

---

## Technology Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 7.4 / Yii 2.0.55 |
| Database | MySQL (`proflow_v2`, port 3309) |
| Frontend | Bootstrap 5.3 / jQuery / Chart.js |
| Node.js | Express 5.x (OnlyOffice companion server) |
| Document Gen | PHPWord (DOCX) / mPDF (PDF) |

---

## Modules

| Module | Purpose | Route |
|--------|---------|-------|
| Admin | User/project management, integrations, master data | `/admin/*` |
| Requirement | BRD/SRS documents, tagging, baselines, RTM | `/requirement/*` |
| Design | Screen designs, widgets, draw.io artifacts | `/design/*` |
| Development | Dev tasks, Kanban, Git integration | `/development/*` |
| Testing | Test cases, execution, defects, STR | `/testing/*` |
| Deployment | Environments, releases, rollbacks | `/deployment/*` |
| Maintenance | Bug fixes, updates, performance tracking | `/maintenance/*` |
| Reports | Progress, RTM, baseline, audit log | `/report/*` |

---

## Quick Start

```bash
# 1. Install PHP dependencies
composer install

# 2. Install Node.js dependencies
cd node-app && npm install && cd ..

# 3. Create database and import schema
mysql -u root -p -e "CREATE DATABASE proflow_v2"
mysql -u root -p proflow_v2 < sql/schema.sql
mysql -u root -p proflow_v2 < sql/design_enhancement_migration.sql

# 4. Configure database connection
# Edit config/db.php (set port, username, password)

# 5. Start PHP server
cd web && php -S localhost:8050

# 6. Start Node.js server (optional, for OnlyOffice)
cd node-app && node server.js

# 7. Open browser
# http://localhost:8050
# Login: admin / Admin@123
```

---

## Project Structure

```
proflow/
├── config/          # Application configuration
├── controllers/     # Root controllers (Site, Task, Dashboard, Notification)
├── models/          # All domain models (User, Project, 28+ AR models)
├── modules/         # 8 SDLC modules
├── views/           # View templates and layouts
├── helpers/         # Utility classes (AuditHelper)
├── mail/            # Email templates
├── web/             # Web root (CSS, JS, uploads)
├── node-app/        # Node.js companion server
├── sql/             # Database schemas and migrations
└── vendor/          # Composer dependencies
```

---

## Documentation

| File | Purpose |
|------|---------|
| [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md) | Complete project knowledge — architecture, modules, roles, database |
| [HANDOFF.md](HANDOFF.md) | Current development state and session continuity |
| [TODO.md](TODO.md) | Development progress and task tracking |
| [CHANGELOG.md](CHANGELOG.md) | Project change history |
| [SETUP.md](SETUP.md) | Installation and development guide |
| [PROFLOW_DOCUMENTATION.md](PROFLOW_DOCUMENTATION.md) | Detailed module workflows and role permissions |
| [NOTIFICATION_WORKFLOW.md](NOTIFICATION_WORKFLOW.md) | Notification architecture, events, email, and integration guide |

---

## Default Credentials

| User | Password | Role |
|------|----------|------|
| admin | Admin@123 | Administrator |
| pm_john | Pass@1234 | Project Manager |
| tl_sarah | Pass@1234 | Team Lead |
| dev_mike | Pass@1234 | Developer |
| tester_lisa | Pass@1234 | Tester |
| designer_kate | Pass@1234 | Designer |

---

## Current Status

**Version:** v2.0 (Active Development)

**Completed:** All 8 SDLC modules fully functional with complete database schema, role-based access, audit logging, and document generation. Design artifact enhancement with draw.io integration delivered. Testing module aligned with the revised generic testing workflow (plans, suites, runs, review/approval, failure analysis, retest loop, run closure, evidence, guided single-page overview).

**In Progress:** Testing module runtime validation (pending database migration execution).

**Known Issues:** See [TODO.md](TODO.md) for current issues and limitations.
