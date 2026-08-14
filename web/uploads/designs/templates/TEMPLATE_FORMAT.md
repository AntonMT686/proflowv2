# Design Document Template Format

## Overview
This file describes the template structure for the Design Document.
Create a DOCX file using Microsoft Word, Google Docs, or any word processor,
then save it to: `web/uploads/designs/templates/DesignTemplate.docx`

---

## Placeholder Format
All dynamic content uses `{{PLACEHOLDER_NAME}}` syntax.
The application replaces these placeholders with actual data from the database.

---

## Template Structure

### Cover Page

```
{{PROJECT_NAME}}

Design Document

{{DESIGN_TITLE}}

Document Information
--------------------
Design ID:      {{DESIGN_ID}}
Version:        {{DESIGN_VERSION}}
Status:         {{DESIGN_STATUS}}
Project Code:   {{PROJECT_CODE}}
Generated:      {{GENERATED_DATE}}
Author:         {{AUTHOR_NAME}}
```

### Revision History Table

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| {{DESIGN_VERSION}} | {{GENERATED_DATE}} | {{AUTHOR_NAME}} | Initial document generation |

### Section 1: Introduction

```
{{INTRODUCTION_CONTENT}}
```

### Section 2: System Overview

```
{{SYSTEM_OVERVIEW_CONTENT}}
```

### Section 3: High Level Design

```
{{HIGH_LEVEL_DESIGN_CONTENT}}
```

### Section 4: Detailed Design

```
{{DETAILED_DESIGN_CONTENT}}
```

### Section 5: Workflow Design

```
{{WORKFLOW_DESIGN_CONTENT}}
```

### Section 6: Data Design

```
{{DATA_DESIGN_CONTENT}}
```

### Section 7: Interface Design

```
{{INTERFACE_DESIGN_CONTENT}}
```

### Section 8: User Interface Design

```
{{USER_INTERFACE_DESIGN_CONTENT}}
```

### Section 9: Deployment Architecture

```
{{DEPLOYMENT_ARCHITECTURE_CONTENT}}
```

### Section 10: General Design

```
{{GENERAL_DESIGN_CONTENT}}
```

### Section 11: Design Artifacts

```
{{DESIGN_ARTIFACTS_CONTENT}}
```

### Section 12: Requirements Traceability

| Requirement | Title | Design Artifact | Link Type |
|-------------|-------|-----------------|-----------|
| {{TRACEABILITY_ROWS}} |

> Note: Each row is tab-separated. Multiple rows are newline-separated.

### Section 13: References

```
{{REFERENCES_CONTENT}}
```

### Section 14: Review & Approval

| Role | Name | Date | Status |
|------|------|------|--------|
| Designer | {{AUTHOR_NAME}} | {{GENERATED_DATE}} | {{DESIGN_STATUS}} |

---

## Available Placeholders

### Document Info
| Placeholder | Description | Example |
|-------------|-------------|---------|
| `{{PROJECT_NAME}}` | Full project name | ProFlow SDLC |
| `{{PROJECT_CODE}}` | Project short code | PFL-001 |
| `{{DESIGN_ID}}` | Design document ID | DD-001 |
| `{{DESIGN_TITLE}}` | Design title/name | Login Module Design |
| `{{DESIGN_VERSION}}` | Current version | 1.0 |
| `{{DESIGN_STATUS}}` | Current status | draft |
| `{{GENERATED_DATE}}` | Document generation date | 2026-08-05 |
| `{{AUTHOR_NAME}}` | Creator's full name | John Doe |

### Section Content (auto-populated from artifacts)
| Placeholder | Description |
|-------------|-------------|
| `{{INTRODUCTION_CONTENT}}` | Artifacts mapped to Introduction section |
| `{{SYSTEM_OVERVIEW_CONTENT}}` | Artifacts mapped to System Overview |
| `{{HIGH_LEVEL_DESIGN_CONTENT}}` | Artifacts mapped to High Level Design |
| `{{DETAILED_DESIGN_CONTENT}}` | Artifacts mapped to Detailed Design |
| `{{WORKFLOW_DESIGN_CONTENT}}` | Artifacts mapped to Workflow Design |
| `{{DATA_DESIGN_CONTENT}}` | Artifacts mapped to Data Design |
| `{{INTERFACE_DESIGN_CONTENT}}` | Artifacts mapped to Interface Design |
| `{{USER_INTERFACE_DESIGN_CONTENT}}` | Artifacts mapped to User Interface Design |
| `{{DEPLOYMENT_ARCHITECTURE_CONTENT}}` | Artifacts mapped to Deployment Architecture |
| `{{GENERAL_DESIGN_CONTENT}}` | Artifacts mapped to General Design |
| `{{DESIGN_ARTIFACTS_CONTENT}}` | All design artifacts summary |

### Traceability
| Placeholder | Description |
|-------------|-------------|
| `{{TRACEABILITY_ROWS}}` | Requirements-to-artifacts traceability matrix |

---

## Notes

1. **Placeholders are case-sensitive** — use exactly as shown above
2. **Section content placeholders** are replaced with formatted artifact details:
   - Artifact name, type, domain, version, status, and description
   - Multiple artifacts in a section appear one after another
3. **TRACEABILITY_ROWS** format: `REQ-001\tRequirement Title\tArtifact Name\timplements`
4. You can add your own styling, headers, footers, logos — placeholders will be replaced in-place
5. If a placeholder has no data, it will remain as-is or show "No data"
