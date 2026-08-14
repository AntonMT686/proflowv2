# Proflow Generic Testing Workflow -- Revised End-to-End Architecture

## 1. Purpose

This document defines the recommended end-to-end Testing workflow for
the generic Proflow SDLC platform.

The Testing module remains generic and is not tightly coupled to
Playwright. Playwright is the first automation engine, while the
architecture remains open for Selenium, Cypress, Postman/Newman, JMeter,
OWASP ZAP, unit-test frameworks, and other tools.

Proflow remains the central system of record for test management,
execution history, results, evidence, defects, traceability, reporting,
and quality metrics.

------------------------------------------------------------------------

## 2. End-to-End Testing Lifecycle

``` text
Requirement
    ↓
Test Planning
    ↓
Test Suite
    ↓
Test Case Preparation
    ↓
Test Case Review
    ↓
Test Case Approval
    ↓
Automation Mapping / Test Preparation
    ↓
Test Run Creation
    ↓
Test Execution
    ↓
Test Result
    ↓
 ┌───────────────┴────────────────┐
 │                                │
PASS                             FAIL
 │                                │
 │                           Failure Analysis
 │                                │
 │                         Create / Link Defect
 │                                │
 │                           Defect Fix
 │                                │
 │                           Ready for Retest
 │                                │
 │                              Retest
 │                                │
 │                         ┌──────┴──────┐
 │                         │             │
 │                       PASS          FAIL
 │                         │             │
 │                         │        Continue Defect
 │                         │        Fix / Retest
 └─────────────────────────┴─────────────┘
                  ↓
          Regression Testing
                  ↓
          Test Completion
                  ↓
            Test Closure
                  ↓
         Test Reports / STR
                  ↓
           Quality Gate
                  ↓
              Release
```

The exact stages may be enabled or configured according to project
testing strategy.

------------------------------------------------------------------------

## 3. Requirement Traceability

Testing originates from approved requirements in the existing
Requirement module. Do not create a duplicate Requirement entity.

Primary traceability:

``` text
Requirement
    ↓
Test Case
    ↓
Test Run
    ↓
Test Execution
    ↓
Test Result
    ↓
Defect (if applicable)
```

The system should identify:

-   Requirements with test coverage
-   Requirements without coverage
-   Passed requirements
-   Failed requirements
-   Requirements affected by defects
-   Coverage completion

------------------------------------------------------------------------

## 4. Test Planning

A Test Plan defines what will be tested and under which conditions.

Typical information:

``` text
ID
Name
Description
Project
Release / Version
Objective
Scope
Test Strategy
Environment
Entry Criteria
Exit Criteria
Owner
Status
Created By
Created Date
Updated Date
```

Relationship:

``` text
Project / Release
       ↓
Test Plan
       ↓
Test Suites
       ↓
Test Cases
```

Reuse existing Project and Release entities.

------------------------------------------------------------------------

## 5. Test Suite

A Test Suite groups related test cases.

Examples:

``` text
Functional
Regression
Smoke
Sanity
Integration
System
API
UI
Performance
Security
UAT
Compatibility
```

These should be configurable rather than permanently hard-coded.

Suites may also be organized by project/module.

------------------------------------------------------------------------

## 6. Test Case Preparation

A Test Case defines what should be tested.

Reuse the existing Test Case implementation.

Typical information:

``` text
Test Case ID
Requirement
Title
Description
Preconditions
Test Steps
Test Data
Expected Result
Priority
Test Type
Execution Type
Status
```

Execution Type:

``` text
Manual
Automated
Hybrid
Not Automatable
```

Automation status may be:

``` text
Not Automated
Automation In Progress
Automated
Automation Failed
Deprecated
```

------------------------------------------------------------------------

## 7. Test Case Review and Approval

Recommended lifecycle:

``` text
Draft
   ↓
Submitted for Review
   ↓
Under Review
   ↓
 ┌───────────────┴───────────────┐
 │                               │
Approved                    Changes Requested
 │                               │
 │                              Rework
 │                               │
 │                         Submit Again
 │                               │
 └───────────────────────────────┘
```

Review should validate:

-   Requirement understanding
-   Test coverage
-   Test steps
-   Expected result
-   Test data
-   Preconditions
-   Traceability
-   Test type
-   Execution suitability

Approved test cases become:

``` text
Approved
   ↓
Ready for Execution
```

Reuse the existing Proflow workflow engine.

------------------------------------------------------------------------

## 8. Automation Mapping

Automation is optional.

Example:

``` text
Test Case
TC-LOGIN-001
      ↓
Automation Mapping
      ├── Tool: Playwright
      ├── Repository
      ├── Branch
      ├── Test File
      ├── Test Identifier
      └── Configuration
```

Manual-only test cases must continue to work.

Do not place Playwright-specific fields into the core Test Case model.

------------------------------------------------------------------------

## 9. Test Run

A Test Case defines:

> What should be tested?

A Test Run defines:

> When, where, and under what conditions is it being tested?

Typical fields:

``` text
ID
Name
Test Plan
Project
Release
Environment
Build / Version
Execution Type
Automation Tool
Browser
OS
Started At
Completed At
Executed By
Status
```

Example:

``` text
Regression Test Run – Release 2.5
Test Plan: PMS Release 2.5
Environment: QA
Build: 2.5.0
Execution: Manual + Automated
```

A Test Run contains Test Executions.

------------------------------------------------------------------------

## 10. Manual and Automated Execution

A Test Run can contain both:

``` text
TC-001 → Manual
TC-002 → Playwright
TC-003 → Manual
TC-004 → Playwright
TC-005 → Not Automatable
```

Manual:

``` text
Tester
   ↓
Open Test Case
   ↓
Execute Steps
   ↓
Record Actual Result
   ↓
PASS / FAIL / BLOCKED / SKIPPED
```

Automated:

``` text
Test Run
   ↓
Automation Adapter
   ↓
Selected Testing Tool
   ↓
Execute Tests
   ↓
Collect Results
   ↓
Collect Evidence
   ↓
Send Results to Proflow
```

------------------------------------------------------------------------

## 11. Automation Adapter Architecture

Do not implement Playwright directly throughout the Testing module.

``` text
                    Proflow
                       │
                Automation Layer
                       │
              Automation Adapter
                       │
        ┌──────────────┼──────────────┐
        │              │              │
   Playwright       Selenium       Other Tool
```

Conceptually the adapter supports:

``` text
validateConfiguration()
executeTestRun()
getExecutionStatus()
collectResults()
collectArtifacts()
cancelExecution()
```

Use the existing project's architecture and conventions rather than
blindly copying this interface.

------------------------------------------------------------------------

## 12. Asynchronous Automation Execution

Do not run automation directly inside a normal web request.

Recommended:

``` text
Proflow
   ↓
Create Test Run
   ↓
Queue / Job
   ↓
Automation Runner
   ↓
Automation Adapter
   ↓
Testing Tool
   ↓
Execute Tests
   ↓
Collect Results
   ↓
Upload Artifacts
   ↓
Result Processor
   ↓
Update Proflow
```

Reuse the existing queue/worker mechanism if available.

------------------------------------------------------------------------

## 13. Test Execution and Result

Keep Test Case and Test Execution separate.

Example:

``` text
TC-LOGIN-001

Execution #101 → PASS
Execution #102 → PASS
Execution #103 → FAIL
Execution #104 → PASS
```

Never overwrite historical execution records.

Generic result states:

``` text
Not Run
In Progress
Passed
Failed
Blocked
Skipped
```

Result information may include:

``` text
Test Case ID
Execution ID
Status
Duration
Started At
Completed At
Actual Result
Error
Environment
Tester / Executor
Tool
Tool Version
Logs
Artifacts
```

------------------------------------------------------------------------

## 14. Test Evidence

Test Execution should support:

-   Screenshot
-   Video
-   Trace
-   Log
-   Attachment
-   API response
-   Console output
-   Automation report

Reuse existing Proflow attachment/file management where possible.

------------------------------------------------------------------------

## 15. Failure Analysis

A failed test should not automatically create a defect.

Analyze the failure first:

``` text
Test Execution
      ↓
FAILED
      ↓
Failure Analysis
      ↓
Determine Cause
```

Possible causes:

``` text
Application Defect
Environment Problem
Test Data Problem
Automation Script Problem
Configuration Problem
Infrastructure Problem
Expected Behavior Changed
```

Only a genuine product/application issue should create or link a Defect.

------------------------------------------------------------------------

## 16. Defect and Retest

Reuse the existing Defect module.

``` text
Test Execution
      ↓
FAILED
      ↓
Failure Analysis
      ↓
Create / Link Defect
      ↓
Defect Fixed
      ↓
Ready for Retest
      ↓
Retest
```

If retest passes:

``` text
Retest → PASS → Defect proceeds toward closure
```

If retest fails:

``` text
Retest → FAIL → Defect remains/reopens → Fix → Retest
```

Preserve all execution history.

------------------------------------------------------------------------

## 17. Regression Testing

After fixes or changes:

``` text
Defect Fix
    ↓
Retest Failed Test
    ↓
Regression Test Suite
    ↓
Execute
    ↓
Review Results
```

Regression can be manual, automated, or hybrid.

------------------------------------------------------------------------

## 18. Additional Testing Types

Support configurable types such as:

``` text
Functional
Regression
Smoke
Sanity
Integration
System
API
UI
Performance
Security
UAT
Compatibility
Hardware
Other
```

Not every project requires every type.

For applicable projects, security/VAPT can be represented as a test type
or suite.

------------------------------------------------------------------------

## 19. Test Completion

Completion depends on configured exit criteria, not simply the number of
executed tests.

Example:

``` text
Total Tests: 100
Passed:       95
Failed:        0
Blocked:       2
Skipped:       3

Critical Open Defects: 0
Required Coverage:     Achieved
Regression:            Completed
```

The system should evaluate Test Plan/Test Run exit criteria before
closure.

------------------------------------------------------------------------

## 20. Test Closure

Once exit criteria are satisfied:

``` text
Test Run
   ↓
Completed
   ↓
Reviewed
   ↓
Closed
```

All execution history and evidence must remain available after closure.

------------------------------------------------------------------------

## 21. Test Reporting

Reports should include:

### Test Execution Summary

-   Total tests
-   Passed
-   Failed
-   Blocked
-   Skipped
-   Not Run
-   Pass rate
-   Execution progress

### Test Coverage

-   Requirement coverage
-   Test case coverage
-   Manual coverage
-   Automation coverage

### Requirement Traceability

``` text
Requirement
    ↓
Test Case
    ↓
Test Run
    ↓
Result
    ↓
Defect
```

### Defect Summary

-   Critical
-   High
-   Medium
-   Low
-   Open
-   Fixed
-   Retest
-   Closed

### Regression Report

Compare results across Test Runs/releases.

### Automation Report

-   Automated tests
-   Manual tests
-   Automation pass/fail
-   Execution duration
-   Failed automation tests
-   Tool-wise results

### Test Trend

Track quality across Test Runs/builds.

### Release Quality Summary

Summarize testing exit criteria and quality conditions.

------------------------------------------------------------------------

## 22. Software Test Report / STR

For projects requiring a formal Software Test Report:

``` text
Software Test Report
│
├── Test Objective
├── Scope
├── Test Environment
├── Test Plan
├── Test Suites
├── Test Cases
├── Requirement Traceability
├── Test Execution Summary
├── Functional Testing
├── Regression Testing
├── Security / VAPT
├── Defects
├── Retesting
├── Final Results
├── Open Issues
└── Test Conclusion
```

The report format should be configurable according to project/customer
requirements.

------------------------------------------------------------------------

## 23. Quality Gate and Release Decision

After Testing closure:

``` text
Testing Complete
      ↓
Quality Metrics
      ↓
Open Defects
      ↓
Requirement Coverage
      ↓
Test Exit Criteria
      ↓
Quality Gate
      ↓
Release / Rework Decision
```

The Testing module supplies the evidence for the quality gate. It should
not automatically release software unless release automation is
explicitly in scope.

------------------------------------------------------------------------

## 24. Recommended User Journey

The UI should behave as a guided workflow.

``` text
No Test Plan
    ↓
Create Test Plan
    ↓
Create Test Suite
    ↓
Create / Assign Test Cases
    ↓
Submit for Review
    ↓
Review / Approve
    ↓
Prepare Automation Mapping if required
    ↓
Create Test Run
    ↓
Execute Tests
    ↓
Review Results
```

For failures:

``` text
FAIL
 ↓
Failure Analysis
 ↓
Defect if required
 ↓
Fix
 ↓
Retest
 ↓
Regression
```

Then:

``` text
Testing Complete
    ↓
Reports
    ↓
Closure
    ↓
Quality Gate
```

At every point the UI should make these clear:

``` text
Current State
What Has Been Completed
What Should Be Done Next
```

------------------------------------------------------------------------

## 25. Recommended Navigation

Prefer a guided structure:

``` text
Testing
│
├── Overview
│
├── Planning
│   ├── Test Plans
│   └── Test Suites
│
├── Test Cases
│
├── Test Runs
│
├── Automation
│   ├── Tools
│   ├── Configurations
│   └── Mappings
│
└── Reports
```

Defects should continue using the existing Defect module.

Do not force users to manually navigate through every stage when
contextual actions can guide them.

------------------------------------------------------------------------

## 26. UI/UX Principle

The Testing module should feel like a guided workflow, not a collection
of unrelated CRUD pages.

Avoid:

-   Unnecessary navigation buttons
-   Duplicate links
-   Repeated menus
-   Unrelated actions
-   Invalid actions for the current state
-   Screens that make users guess the next step

Use:

-   Workflow step indicators
-   Current-state indicators
-   Progress indicators
-   Contextual actions
-   Status cards
-   Useful empty states
-   Execution statistics
-   Failure/fix/retest indicators
-   Clear next-action guidance

Example:

``` text
Current State
Test Cases Approved ✓

Next Action
Create a Test Run

[Create Test Run]
```

------------------------------------------------------------------------

## 27. Generic Architecture

``` text
                         PROFLOW
                            │
        ┌───────────────────┼───────────────────┐
        │                   │                   │
   REQUIREMENTS         TESTING              DEFECTS
        │                   │                   │
        │            TEST MANAGEMENT           │
        │                   │                   │
        │             Test Plan                │
        │             Test Suite               │
        │             Test Case                │
        │             Test Run                 │
        │             Test Execution           │
        │             Test Result              │
        │             Evidence                 │
        │                   │                   │
        └───────────────────┼───────────────────┘
                            │
                    AUTOMATION LAYER
                            │
                   Automation Adapter
                            │
          ┌─────────────────┼─────────────────┐
          │                 │                 │
     Playwright         Selenium          Other Tool
          │                 │                 │
          └─────────────────┼─────────────────┘
                            │
                     Result Processor
                            │
                     Generic Result
                            │
                         Proflow
                            │
                ┌───────────┼───────────┐
                │           │           │
             Reports     Dashboard   Traceability
```

------------------------------------------------------------------------

## 28. Key Differences From the Earlier Architecture

This revised workflow makes these concepts explicit:

1.  Test Planning comes before detailed execution.
2.  Test Suite is an organizational layer between planning and test
    cases.
3.  Test Case Review and Approval occur before formal execution.
4.  Automation Mapping is separate from Test Case definition.
5.  Test Run is separate from Test Case and Test Execution.
6.  Failure Analysis occurs before automatically creating a defect.
7.  Retest is part of the defect lifecycle.
8.  Regression testing is explicitly included after fixes/changes.
9.  Test Completion depends on configured exit criteria.
10. Test Closure is followed by formal reporting and, where applicable,
    a Quality Gate.
11. The UI guides the user toward the next valid workflow action.

------------------------------------------------------------------------

## 29. Implementation Guidance

Before changing the existing Testing module:

1.  Read:

    -   PROJECT_CONTEXT.md
    -   HANDOFF.md
    -   TODO.md
    -   CHANGELOG.md
    -   SETUP.md
    -   README.md

2.  Read this document completely.

3.  Analyze the existing Testing module.

4.  Map the existing implementation against this target workflow.

5.  Identify:

    -   Existing entities
    -   Existing workflow states
    -   Existing menus
    -   Existing screens
    -   Existing APIs
    -   Existing database tables
    -   Existing roles/permissions
    -   Existing Test Case workflow
    -   Existing Test Execution
    -   Existing Defect integration
    -   Existing Requirement integration
    -   Existing reporting

6.  Do not immediately modify code.

7.  Produce a gap analysis and implementation plan first.

8.  Reuse existing entities and services wherever possible.

9.  Do not create duplicate Requirement, Defect, Project, Release, RBAC,
    workflow, or attachment systems.

10. Do not modify unrelated Proflow modules.

------------------------------------------------------------------------

## 30. Implementation Phases

### Phase 1 -- Generic Test Management

Implement/enhance:

-   Test Plan
-   Test Suite
-   Test Case
-   Review
-   Approval
-   Test Run
-   Test Execution
-   Test Result
-   Evidence
-   Requirement Traceability
-   Defect Integration
-   Retest
-   Regression
-   Workflow
-   Roles/Permissions
-   Basic Reports

### Phase 2 -- Automation Architecture

Implement:

-   Automation Tool abstraction
-   Automation Adapter
-   Automation Tool Registry
-   Automation Configuration
-   Automation Mapping
-   Execution Job abstraction
-   Generic Result Ingestion
-   Artifact Handling

### Phase 3 -- Playwright Adapter

Implement:

-   Playwright execution
-   Test mapping
-   Result collection
-   Screenshot
-   Video
-   Trace
-   Logs
-   Duration
-   Errors
-   Environment
-   Browser information

### Phase 4 -- Test Run Dashboard

Implement:

-   Execution progress
-   Pass/fail statistics
-   Manual vs automated
-   Failure details
-   Evidence
-   Defect links
-   Retest status

### Phase 5 -- Reporting

Implement:

-   Test Summary
-   Requirement Traceability
-   Coverage
-   Automation Coverage
-   Regression Report
-   Defect Summary
-   Test Trend
-   Release Quality Summary
-   Configurable STR

### Phase 6 -- CI/CD Readiness

Prepare:

``` text
Git / Bitbucket
      ↓
Build
      ↓
Test Run
      ↓
Automation
      ↓
Result
      ↓
Quality Gate
```

Implement actual CI/CD integration only when approved.

------------------------------------------------------------------------

## 31. Final Principle

The Testing module should always answer:

``` text
What are we testing?
        ↓
Why are we testing it?
        ↓
Has the test been reviewed and approved?
        ↓
When are we testing it?
        ↓
How are we testing it?
        ↓
What happened?
        ↓
If it failed, why?
        ↓
Is a defect required?
        ↓
Was the fix successfully retested?
        ↓
Did regression testing pass?
        ↓
Have testing exit criteria been met?
        ↓
Can testing be closed?
        ↓
What does the final report say?
        ↓
Is the release ready for the quality gate?
```

This is the target end-to-end Testing workflow for the generic Proflow
SDLC platform.
