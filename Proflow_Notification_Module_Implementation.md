# Proflow Notification Module – Implementation Specification

## Objective

Improve and implement the Notification module of the existing Proflow SDLC application.

Proflow is a generic SDLC platform with multiple modules and workflows. Notifications can originate from any module or workflow and must inform the appropriate users about important events, especially state changes and actions requiring the user's attention.

The target architecture must be centralized and generic.

Core principle:

```text
Any Proflow Module
       ↓
Workflow / Business Event
       ↓
Central Notification Service
       ↓
Recipient Resolution
       ↓
┌───────────────────────┬───────────────────────┐
│                       │                       │
In-App Notification     Email Notification
MANDATORY               CONFIGURABLE
│                       │
└───────────────────────┴───────────────────────┘
       ↓
User takes next action
```

---

## 1. IMPORTANT IMPLEMENTATION RULES

This is an existing application.

Before changing anything:

1. Analyze the existing project documentation.
2. Analyze the actual source code.
3. Analyze the existing database.
4. Analyze existing workflows and state transitions.
5. Analyze existing user/role/permission implementation.
6. Analyze existing email configuration/service.
7. Analyze existing queue/background-job mechanism.
8. Analyze the current Notification module.
9. Identify reusable components and services.

Do not blindly implement a new notification architecture if an equivalent mechanism already exists.

Reuse and extend existing infrastructure wherever possible.

The current source code and database are the final source of truth if documentation differs from implementation.

Do not modify unrelated modules unnecessarily.

---

## 2. PROJECT CONTEXT

Before implementation, read these files if available:

```text
PROJECT_CONTEXT.md
HANDOFF.md
TODO.md
CHANGELOG.md
SETUP.md
README.md
```

Use them to understand:

- Project scope
- Modules
- Architecture
- Roles
- Integrations
- Current development status
- Existing workflows
- Previous changes
- Setup/configuration
- Pending activities

Then verify relevant information against the actual implementation.

---

## 3. FIRST PHASE – ANALYSIS ONLY

Do not start coding immediately.

First analyze the existing implementation and provide:

1. Current Notification architecture
2. Current Notification workflow
3. Existing notification tables/entities
4. Existing notification APIs
5. Existing notification UI
6. Existing email implementation
7. Existing application configuration
8. Existing queue/background-job mechanism
9. Existing event/workflow mechanism
10. Existing user/role/permission model
11. Existing audit/history mechanism
12. Existing module workflows
13. Existing state transitions
14. Existing reusable services/components
15. Gaps in the current Notification implementation
16. Recommended target architecture
17. Recommended database changes
18. Recommended API changes
19. Recommended UI changes
20. Recommended module integration points
21. Risks and impact on other modules

Do not modify code during this analysis stage.

---

## 4. NOTIFICATION SCOPE

The framework must be generic and capable of receiving events from any current or future Proflow module.

At minimum analyze these modules where they exist:

- Project Management
- Requirement Management
- Design / Display Design
- Schedule Management
- Activity Management
- Development
- Testing
- Defect Management
- Deployment
- Configuration / Deployment
- Document Management
- Review workflows
- Approval workflows

Do not assume every module requires every notification. Analyze the actual workflow and identify meaningful events.

---

## 5. STATE CHANGE NOTIFICATION

A major objective is to notify users when a workflow state changes and the next action is assigned to another user or role.

For every important transition:

```text
State A
   ↓
State B
```

determine:

- What happened?
- Which record is affected?
- Who should be notified?
- Why should they be notified?
- What action is expected?
- Where should the notification navigate the user?

Examples:

```text
Draft
  ↓
Submitted
  ↓
Notify Reviewer
  ↓
Reviewer opens Review page
```

```text
Review
  ↓
Changes Requested
  ↓
Notify Owner
  ↓
Owner opens affected record
```

```text
Testing
  ↓
Failed
  ↓
Notify responsible developer/tester/TL
  ↓
Analyze failure / defect
```

Notifications should help users understand the next action rather than merely report an event.

---

## 6. GENERIC NOTIFICATION EVENT

Use a generic event concept.

Conceptually:

```text
Notification Event
----------------------------
Module
Event Type
Entity Type
Entity ID
Actor
Previous State
New State
Timestamp
Metadata
```

Example:

```text
Module:
Development

Event:
PULL_REQUEST_CREATED

Entity:
Pull Request

Entity ID:
PR-102

Actor:
Developer

Recipients:
Team Lead
```

Do not hard-code module-specific notification behavior into every controller if a centralized event/service mechanism is appropriate.

Prefer:

```text
Workflow / Business Action
        ↓
Event
        ↓
Notification Service
        ↓
Recipient Resolver
        ↓
Notification Channels
```

Use the application's existing architecture and naming conventions.

---

## 7. CENTRAL NOTIFICATION SERVICE

Create or enhance a centralized notification service.

Responsibilities should include:

- Validate notification event
- Determine notification rule
- Determine recipients
- Create in-app notification
- Check email configuration
- Queue email when enabled
- Resolve notification template
- Generate related action URL
- Record notification history
- Prevent unnecessary duplicates
- Handle notification failures

Do not introduce a duplicate service if an appropriate existing service already exists.

---

## 8. RECIPIENT RESOLUTION

Recipients must be determined from actual workflow context.

Possible recipients:

- Specific user
- Assigned user
- Reviewer
- Approver
- Task owner
- Project Manager
- Team Lead
- Developer
- Tester
- QA
- Defect assignee
- Deployment responsible person
- Project stakeholders
- Users with a relevant role

Do not notify all users.

Reuse existing user, role, assignment, project and permission mechanisms.

Do not create a parallel RBAC/user system.

---

## 9. IN-APP NOTIFICATION – MANDATORY

For every valid notification event:

```text
In-App Notification = ON
```

This is mandatory.

Email configuration must never disable the in-app notification.

Recommended notification data:

```text
Notification ID
Title
Message
Module
Event
Entity Type
Entity ID
Recipient
Actor
Priority
Created Date
Read / Unread
Read Date
Action URL / Route
Previous State
New State
```

Only include fields appropriate to the existing database design.

---

## 10. USER EXPERIENCE

Review the existing Proflow UI before redesigning the notification UI.

Recommended experience:

```text
Notification Bell
      ↓
Unread Count
      ↓
Notification Panel / Page
      ↓
Notification Item
      ↓
Related Record / Next Action
```

Example:

```text
Design DGN-102 requires your review.

Design
2 minutes ago

[Review Design]
```

The notification should clearly communicate:

1. What happened?
2. Which record is affected?
3. Why am I receiving this?
4. What do I need to do?
5. Where do I go to perform the action?

Use a modern UI while maintaining Proflow's existing visual language.

Do not redesign unrelated modules.

---

## 11. ACTION / NAVIGATION

Where an action is required, provide a meaningful action link or route.

Examples:

- Review Design
- Review Test Case
- Execute Test
- Analyze Defect
- Review Pull Request
- Approve Deployment
- View Deployment Result

The action must:

- Navigate to the correct Proflow page
- Preserve normal authorization
- Not bypass workflow permissions
- Not create broken routes
- Not introduce unnecessary navigation

---

## 12. EMAIL NOTIFICATION – CONFIGURABLE

Email notification is optional.

The application configuration should control whether email notifications are enabled.

### Email Disabled

```text
Notification Event
      ↓
In-App = YES
Email = NO
```

### Email Enabled and Configured

```text
Notification Event
      ↓
In-App = YES
Email = YES
```

### Email Enabled but Configuration Invalid

```text
Notification Event
      ↓
In-App = YES
Email = Failed / Not Sent
Workflow = Must still succeed
```

Email failure must never cause the primary business workflow transaction to fail.

---

## 13. EMAIL CONFIGURATION

First inspect the existing application configuration and email service.

If already available, reuse it.

If insufficient, enhance it rather than creating a duplicate system.

Potential configuration:

```text
Email Notification Enabled
SMTP Host
SMTP Port
Encryption
SMTP Username
SMTP Password / Secret Reference
From Email
From Name
```

Do not expose or store credentials insecurely.

Use the existing secure secret/configuration mechanism if available.

Never place SMTP passwords, API keys, or tokens in source code.

---

## 14. ASYNCHRONOUS EMAIL

Email should preferably be sent asynchronously.

Use the existing queue/job/background processing mechanism if available.

Do not introduce a new queue technology unnecessarily.

Preferred flow:

```text
Workflow Action
      ↓
Workflow Transaction
      ↓
Create Notification Event
      ↓
Create In-App Notification
      ↓
Queue Email
      ↓
Return to User
```

Email processing:

```text
Email Job
   ↓
Generate Email
   ↓
Send
   ↓
Record Status
```

---

## 15. EMAIL FAILURE HANDLING

Example:

```text
Task Approved
      ↓
Workflow State Updated
      ↓
In-App Notification Created
      ↓
Email Attempt
      ↓
Email Failed
      ↓
Record Failure
```

The task must remain approved.

Email failure must not roll back the business workflow.

Track meaningful email delivery states where supported:

```text
Queued
Sent
Failed
Not Sent - Email Disabled
```

---

## 16. NOTIFICATION TEMPLATES

Use standardized notification templates.

### In-App

```text
Title
Message
Action
```

### Email

```text
Subject
Greeting
Message
Context
Action Link/Button
Footer
```

Support dynamic values where appropriate:

```text
{{user_name}}
{{project_name}}
{{entity_name}}
{{entity_id}}
{{actor_name}}
{{old_status}}
{{new_status}}
{{action_url}}
```

Reuse existing templating infrastructure if available.

---

## 17. NOTIFICATION PRIORITY

If compatible with the existing application, support:

```text
Low
Normal
High
Critical
```

Use priority meaningfully.

Examples:

```text
Approval Required → High
Deployment Failed → High
Critical Production Failure → Critical
Informational State Change → Normal
```

Do not overuse Critical.

---

## 18. READ / UNREAD

Users should be able to:

- View notification
- Mark as read
- Mark as unread
- Mark all as read

Display unread count.

Opening a notification should follow existing UX conventions.

---

## 19. NOTIFICATION HISTORY / AUDIT

Maintain sufficient history to determine:

- What notification was generated?
- For which module?
- For which event?
- For which entity?
- For whom?
- When?
- Was it read?
- Was email enabled?
- Was email queued/sent/failed?
- What action URL was provided?

Reuse the existing audit/history mechanism if appropriate.

Do not store sensitive credentials in notification history.

---

## 20. DUPLICATE PREVENTION

Notification processing may be retried.

Prevent unnecessary duplicate notifications.

For example:

```text
Event:
TASK_APPROVED

Task:
1001

Recipient:
User 25
```

If the same event is accidentally processed twice, use an appropriate event/reference/idempotency mechanism to avoid duplicate notifications.

Do not prevent legitimate repeated events.

---

## 21. NOTIFICATION RULES

Where appropriate, support a generic rule structure:

```text
Notification Rule
----------------------------
Module
Event
Enabled
Recipient Rule
In-App
Email
Priority
Template
Action
```

Important:

**In-App notification remains mandatory at the system level.**

Email is configurable.

Do not allow normal module configuration to accidentally disable the core in-app notification mechanism.

---

## 22. MODULE-WISE EVENT ANALYSIS

For each existing module, identify important notification events.

Use a matrix like:

| Module | Event | Trigger | Recipient | Required Action | In-App | Email | Navigation |
|---|---|---|---|---|---|---|---|
| Requirement | Submitted | Requirement submitted | Reviewer | Review | Yes | Configurable | Requirement |
| Design | Review Requested | Design submitted | Reviewer | Review | Yes | Configurable | Design |
| Development | PR Created | Pull request created | TL | Review | Yes | Configurable | PR |
| Testing | Test Failed | Test execution failed | Responsible user | Analyze | Yes | Configurable | Test Result |
| Deployment | Completed | Deployment completed | Stakeholders | Verify | Yes | Configurable | Deployment |

These are examples only. Analyze the actual Proflow workflows and create the correct notification matrix.

---

## 23. DOCUMENTATION

Create or update:

```text
NOTIFICATION_WORKFLOW.md
```

It must contain:

1. Notification architecture
2. Notification event model
3. Module-wise notification matrix
4. State-change notifications
5. Recipient rules
6. In-app notification behavior
7. Email configuration
8. Email workflow
9. Notification templates
10. Notification priority
11. Read/unread behavior
12. Notification history
13. Duplicate prevention
14. Failure handling
15. Integration points
16. Future extension approach

After implementation, update relevant:

```text
PROJECT_CONTEXT.md
HANDOFF.md
TODO.md
CHANGELOG.md
README.md
```

Update only files whose information actually changed.

---

## 24. SECURITY

Ensure:

- Users can only access their authorized notifications.
- Users cannot read another user's private notifications.
- Notification action URLs enforce normal authorization.
- Notification APIs require authentication.
- Notification APIs enforce authorization.
- Sensitive data is not exposed.
- SMTP credentials are never displayed.
- Secrets are not stored in source code.
- Notification content cannot bypass application access controls.

---

## 25. PERFORMANCE

Notification processing must not unnecessarily slow down normal user operations.

Use asynchronous processing for email where possible.

Do not perform unnecessary notification queries or duplicate processing.

Use existing application caching, queue and database conventions where applicable.

---

## 26. TRANSACTION CONSISTENCY

Notifications must represent successful business events.

Do not generate a permanent notification for a workflow transition that ultimately rolls back.

Analyze the application's transaction/event architecture and dispatch notifications at the correct point.

---

## 27. DATABASE DESIGN

First inspect the current database.

Do not create duplicate tables.

Potential conceptual entities may include:

```text
notifications
notification_events
notification_rules
notification_templates
notification_delivery_logs
```

These are examples only.

Use existing database naming conventions and reuse existing tables where suitable.

Before creating a new table/entity, verify that an existing one cannot fulfill the requirement.

---

## 28. API DESIGN

Reuse existing APIs where appropriate.

Potential capabilities:

```text
Get user notifications
Get unread count
Mark notification as read
Mark notification as unread
Mark all as read
Get notification details
Create/process notification event
Notification delivery status
```

Ensure authentication and authorization.

---

## 29. IMPLEMENTATION PHASES

### Phase 1 – Analysis

Analyze the current system without changing code.

Deliver:

- Existing architecture
- Existing notification flow
- Existing entities
- Existing APIs
- Existing UI
- Existing email system
- Existing queue
- Existing workflows
- Notification gaps
- Target architecture
- Implementation plan

### Phase 2 – Core Notification Framework

Implement/enhance:

- Event handling
- Notification service
- Recipient resolution
- In-app notification
- Notification history
- Duplicate prevention

### Phase 3 – Workflow Integration

Integrate important notification events into existing modules.

Prioritize:

- State changes
- Assignments
- Review requests
- Approvals
- Rejections
- Changes requested
- Failures
- Defect events
- Deployment events
- Other actions requiring user attention

### Phase 4 – Email

Implement:

- Email configuration
- Email templates
- Email queue
- Delivery status
- Failure handling

Reuse existing email infrastructure.

### Phase 5 – UI

Implement/enhance:

- Notification bell
- Unread count
- Notification panel/page
- Read/unread
- Mark all read
- Related action navigation
- Notification details

### Phase 6 – Documentation

Create/update notification documentation and project context files.

### Phase 7 – Testing

Perform functional, integration, security, performance and regression testing.

---

## 30. TESTING ACCEPTANCE CRITERIA

### In-App

Verify:

- Correct notification generated
- Correct recipient
- Correct title/message
- Correct module
- Correct entity
- Correct action/navigation
- Read/unread
- Unread count
- Mark all as read

### Email Disabled

Expected:

```text
In-App = Created
Email = Not Sent
Workflow = Successful
```

### Email Enabled

Expected:

```text
In-App = Created
Email = Queued/Sent
Workflow = Successful
```

### Email Failure

Expected:

```text
In-App = Created
Email = Failed
Workflow = Successful
```

### Duplicate Handling

Verify repeated processing does not create unnecessary duplicate notifications.

### Security

Verify users cannot access notifications belonging to other users.

### Regression

Verify all affected modules continue working normally.

---

## 31. DO NOT MODIFY UNRELATED MODULES

This is an existing production-oriented SDLC application.

Do not:

- Rewrite unrelated modules.
- Replace existing authentication.
- Replace existing RBAC.
- Replace existing workflow engine.
- Create duplicate user management.
- Create duplicate email infrastructure.
- Create duplicate configuration infrastructure.
- Create duplicate queue infrastructure.
- Change unrelated business logic.
- Redesign unrelated module UI.

If a shared service must be changed:

1. Identify all consumers.
2. Analyze impact.
3. Maintain backward compatibility.
4. Test affected functionality.

Scope changes to the Notification module and the minimum required integration points.

---

## 32. FINAL TARGET ARCHITECTURE

```text
                         PROflow
                            │
            ┌───────────────┼────────────────┐
            │               │                │
       Requirement       Design          Development
            │               │                │
       Testing          Deployment       Defect
            │               │                │
            └───────────────┼────────────────┘
                            │
                            ▼
                    Workflow / Event
                            │
                            ▼
                 Central Notification Service
                            │
                 ┌──────────┴──────────┐
                 │                     │
          Recipient Resolver       Template Resolver
                 │                     │
                 └──────────┬──────────┘
                            │
                 ┌──────────┴──────────┐
                 │                     │
          IN-APP NOTIFICATION      EMAIL
             ALWAYS ON          CONFIGURABLE
                 │                     │
                 │                Queue / Worker
                 │                     │
                 ▼                     ▼
               USER                 SMTP
                 │
                 ▼
          NEXT ACTION / WORKFLOW
```

The final architecture must keep Proflow as the central system of record and notification orchestration layer.

---

## 33. START IMPLEMENTATION

Start with analysis.

### Step 1

Read:

```text
PROJECT_CONTEXT.md
HANDOFF.md
TODO.md
CHANGELOG.md
SETUP.md
README.md
```

### Step 2

Inspect the actual source code and database.

### Step 3

Analyze the current Notification module and relevant workflow integrations.

### Step 4

Do NOT modify code yet.

Provide the analysis and proposed implementation plan.

### Step 5

After the analysis, implement the changes in phases.

For every phase follow:

```text
Analyze
   ↓
Plan
   ↓
Implement
   ↓
Test
   ↓
Regression Check
   ↓
Update Documentation
   ↓
Mark Complete
```

Do not mark a phase complete until it has been validated.

The primary goal is a reliable, generic, centralized notification system where:

```text
In-App Notification = Mandatory
Email Notification   = Configurable
```

and every important workflow/state change can notify the correct user and guide them to the next required action.
