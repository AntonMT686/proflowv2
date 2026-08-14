# NOTIFICATION_WORKFLOW.md — ProFlow Notification Module

> Central notification architecture, event model, and integration guide.
> Implemented per `Proflow_Notification_Module_Implementation.md` — 2026-08-14.

---

## 1. Architecture

```text
Any ProFlow module (workflow/state transition)
        │
        ▼
NotificationService::notify()          (components/NotificationService.php — PHP, central)
        │
        ├──► Recipient resolution      (explicit user IDs; resolvers reuse project_members + users)
        │
        ├──► IN-APP (MANDATORY)        → notifications table (deduplicated)
        │
        └──► EMAIL (CONFIGURABLE)      → notification_emails queue (status: queued/skipped_*)
                                              │
                                              ▼
                              node-app/notifications worker (nodemailer, SMTP)
                                              │
                                              ▼
                              status written back: sent / failed (with masked error)
```

Node-side workers (deployment terminal states) call the mirror implementation
`notify()` in `node-app/notifications/index.js` — same tables, same dedupe scheme.

**Failure policy:** notification/email errors are caught and logged (`Yii::error` /
console.error) and never roll back or fail the business workflow that fired the event.

---

## 2. Event Model

Every notification is created from a generic event:

| Field | Source column | Notes |
|---|---|---|
| Module | `notifications.module` | e.g. `tasks`, `testing`, `deployment` |
| Event | `notifications.event` | e.g. `task_assigned`, `defect_created` (legacy `type` column kept in sync) |
| Entity | `entity_type` + `entity_id` | e.g. `task` + `11`, `defect` + `DEF-001` |
| Actor | `actor_id` | the user who caused the event; auto-excluded from recipients (pass `actorId => null` for system/self events) |
| Recipient | `user_id` | one row per recipient |
| States | `data.old_status` / `data.new_status` | JSON context |
| Priority | `priority` | `low` / `normal` / `high` / `critical` |
| Navigation | `action_url` | existing app route — normal authorization applies |
| Idempotency | `dedupe_key` | sha1(module\|event\|entityType\|entityId\|user\|newStatus), UNIQUE `(user_id, dedupe_key)` |

### Calling convention (PHP)

```php
\app\components\NotificationService::notify([
    'module'     => 'testing',
    'event'      => 'defect_created',
    'entityType' => 'defect',
    'entityId'   => $defect->defect_id,
    'projectId'  => $project->id,
    'recipients' => ['users' => NotificationService::usersWithProjectRole($project->id, ['tl','pm'])],
    'title'      => 'New defect ' . $defect->defect_id,
    'message'    => '...',
    'actionUrl'  => ['default/view-defect', 'id' => $defect->id], // route array or string
    'priority'   => 'high',
    'data'       => ['new_status' => 'open'],
]);
```

---

## 3. Module-wise Notification Matrix

| Module | Event | Trigger point | Recipients | Priority | Navigation |
|---|---|---|---|---|---|
| Tasks | `task_assigned` | task create / reassign | assignee | normal | task view |
| Tasks | `task_review` | status → review | assigner | normal | task view |
| Requirement | `review_assigned` | requirements assigned for review | reviewer | high | requirement review |
| Design | `design_approved` / `design_rejected` | design review action | design creator | normal / high | design view |
| Design | `artifact_submitted` | artifact submit | project PM/TL | high | artifact view |
| Design | `artifact_approved` / `artifact_changes_requested` | artifact review action | artifact creator | normal / high | artifact view |
| Development | `pr_created` | PR recorded/created via API | project TL+PM | high | dev task view |
| Development | `changes_requested` / `approved` / `merged` | dev task status transition / PR merge | task assignee | high / normal / normal | dev task view |
| Testing | `case_submitted` | case submitted for review | project TL+PM | normal | test case view |
| Testing | `case_approved` / `case_changes_requested` | case review action | case creator | normal | test case view |
| Testing | `defect_created` | failed execution (application_defect) or manual log | project TL+PM (+ assignee) | high | defect view |
| Testing | `defect_fixed` | defect → fixed | defect reporter | normal | defect view |
| Deployment | `awaiting_approval` | deployment created on approval-gated env | project PMs | high | deployment view |
| Deployment | `deployed` / `failed` | node worker terminal state | requester + project PMs | normal / high | deployment view |
| Site | `login` | successful login | the user themself | low | notifications page |

---

## 4. Recipient Rules

- Recipients are **explicit user IDs** resolved from workflow context — never broadcast.
- Resolvers (reuse `project_members` + `users`, no parallel RBAC):
  - `NotificationService::usersWithProjectRole($projectId, ['tl','pm'])` — project role, falling back to global role
  - `NotificationService::projectManagers($projectId)` — PM members + `projects.pm_id`
- The actor is always excluded (except explicit `actorId => null` self-notifications).
- Inactive users (`users.status = 0`) are filtered out.

## 5. In-App Behavior (mandatory)

- Always created for every valid event; email config can never disable it.
- Bell dropdown (layout): last 5, unread badge, module icon, priority dot, click → mark read + navigate to `action_url`, "View all" link, 60s unread-count polling.
- Full page `/notification/index`: paginated (20), All/Unread/Read filters, per-item read/unread toggle, mark-all-read, Open button navigating to the record.
- API (auth required, all scoped to the current user): `read/<id>` (returns action_url), `unread/<id>`, `mark-all-read`, `unread-count`.

## 6. Email (configurable)

- Master switch: `master_config` `notification.email_enabled` (Admin → Master Data), default **0**.
- SMTP settings: **Admin → Integrations → SMTP (Email)** (`tool_integrations` tool_type `smtp`): host, port, encryption (none/tls/ssl), username, password (password field — never rendered), fromEmail, fromName. Test button verifies via the node worker (`nodemailer.verify()`).
- Queue: `notification_emails` rows with pre-rendered HTML body (`mail/notification-html.php`).
- Delivery states: `queued → sent / failed(error, attempts)`; when gated off: `skipped_disabled` / `skipped_no_config` (full history per spec §19).
- Worker: `node-app/notifications/index.js` — POST `/notifications/process` nudge after queueing + 30s backup poller; `nodemailer` is an `optionalDependencies` entry (missing → clear failure message, nothing crashes).
- Email failure never affects the triggering workflow (validated: task create succeeded while SMTP was refused).

## 7. Duplicate Prevention

Entity-bound events carry a `dedupe_key` (sha1 of module|event|entity|recipient|newStatus) with a UNIQUE index — reprocessing the same event is silently skipped. Entity-less events (login greeting) legitimately repeat and get no key.

## 8. Security

- All notification APIs require authentication and scope every query by `user_id` (verified: cross-user read attempts are no-ops).
- Action URLs are existing routes — target pages enforce their own authorization.
- SMTP password stored only in `tool_integrations.config`, never rendered (password field pattern); worker masks credentials in errors.
- No secrets in source code; no notification content bypasses module access control.

## 9. Integration Points (for new modules/events)

1. Fire `NotificationService::notify([...])` after the business write succeeds (never inside a failure path).
2. Add the event to `$eventCatalog` in the service for a default priority (optional).
3. Node workers: `require('../notifications').notify(db, {...})` — used by `node-app/deployment`.
4. Reuse resolver helpers for recipients; do not query users directly per-controller.

## 10. Database

- Migration: `sql/notification_enhancement_migration.sql` (idempotent; mirrored in `sql/schema.sql`).
- `notifications` extended: module/event/entity/actor/project/priority/action_url/dedupe_key/read_at + `uq_dedupe`, `idx_user_unread`.
- `notification_emails` — queue + delivery log.
- `tool_integrations.tool_type` ENUM +`smtp`; `master_config` seed `notification.email_enabled=0`.

## 11. Future Extensions

- Per-event/per-user notification preferences (rules table) — the event catalog is the seam.
- Slack/Teams channels via existing webhook integrations.
- Email retry backoff for `failed` rows (worker currently single-attempt; rows remain inspectable).
- Batch digest emails.
