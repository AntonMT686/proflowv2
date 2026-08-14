-- ============================================================
-- Display Design Enhancement Migration
-- Adds design artifacts, versions, and document mapping
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. DESIGN ARTIFACTS - Multiple diagrams per Design Task
-- ============================================================

CREATE TABLE IF NOT EXISTS `design_artifacts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `design_id` INT UNSIGNED NOT NULL COMMENT 'FK to display_designs.id (the Design Task)',
  `artifact_name` VARCHAR(255) NOT NULL,
  `artifact_type` ENUM(
    'high_level_design',
    'low_level_design',
    'architecture_diagram',
    'workflow_diagram',
    'flowchart',
    'sequence_diagram',
    'activity_diagram',
    'state_diagram',
    'component_diagram',
    'class_diagram',
    'er_diagram',
    'data_flow_diagram',
    'deployment_diagram',
    'network_diagram',
    'process_diagram',
    'block_diagram',
    'interface_diagram',
    'wireframe',
    'prototype',
    'general_diagram'
  ) NOT NULL DEFAULT 'general_diagram',
  `description` TEXT,
  `design_domain` VARCHAR(100) DEFAULT 'software' COMMENT 'software, hardware, electronics, embedded, mechanical, aerospace, infrastructure, process, other',
  `source_type` ENUM('integrated_tool', 'external_link', 'uploaded_file') DEFAULT 'integrated_tool',
  `external_url` VARCHAR(500) COMMENT 'External design link (legacy support)',
  `file_path` VARCHAR(500) COMMENT 'Uploaded design file path',
  `diagram_xml` LONGTEXT COMMENT 'draw.io XML source (editable)',
  `diagram_svg` LONGTEXT COMMENT 'SVG preview for document generation',
  `diagram_thumbnail` VARCHAR(500) COMMENT 'Thumbnail image path',
  `req_id` INT UNSIGNED DEFAULT NULL COMMENT 'FK to requirements.id - linked requirement',
  `document_section` VARCHAR(100) DEFAULT NULL COMMENT 'Mapped document section name',
  `sort_order` INT DEFAULT 0,
  `version` VARCHAR(20) DEFAULT '1.0',
  `status` ENUM('draft','in_progress','submitted','under_review','changes_requested','approved','baselined') DEFAULT 'draft',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `review_comments` TEXT,
  `reviewed_at` TIMESTAMP NULL,
  `approved_at` TIMESTAMP NULL,
  `is_current_version` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`design_id`) REFERENCES `display_designs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`req_id`) REFERENCES `requirements`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_design_id` (`design_id`),
  INDEX `idx_artifact_type` (`artifact_type`),
  INDEX `idx_status` (`status`),
  INDEX `idx_document_section` (`document_section`)
) ENGINE=InnoDB;

-- ============================================================
-- 2. DESIGN ARTIFACT VERSIONS - Version history
-- ============================================================

CREATE TABLE IF NOT EXISTS `design_artifact_versions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `artifact_id` INT UNSIGNED NOT NULL COMMENT 'FK to design_artifacts.id',
  `version` VARCHAR(20) NOT NULL,
  `diagram_xml` LONGTEXT COMMENT 'draw.io XML snapshot',
  `diagram_svg` LONGTEXT COMMENT 'SVG snapshot',
  `file_path` VARCHAR(500) COMMENT 'Exported file path',
  `change_notes` TEXT COMMENT 'What changed in this version',
  `status` ENUM('draft','submitted','under_review','changes_requested','approved','baselined') DEFAULT 'draft',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `review_comments` TEXT,
  `reviewed_at` TIMESTAMP NULL,
  `approved_at` TIMESTAMP NULL,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`artifact_id`) REFERENCES `design_artifacts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_artifact_id` (`artifact_id`),
  INDEX `idx_version` (`version`)
) ENGINE=InnoDB;

-- ============================================================
-- 3. DESIGN TYPE TO DOCUMENT SECTION MAPPING
-- ============================================================

CREATE TABLE IF NOT EXISTS `design_section_mappings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `artifact_type` VARCHAR(100) NOT NULL COMMENT 'Design artifact type enum value',
  `document_section` VARCHAR(100) NOT NULL COMMENT 'Document section heading',
  `section_order` INT DEFAULT 0 COMMENT 'Order within document',
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_type_section` (`artifact_type`, `document_section`)
) ENGINE=InnoDB;

-- ============================================================
-- 4. DESIGN DOCUMENT TEMPLATES
-- ============================================================

CREATE TABLE IF NOT EXISTS `design_document_templates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED DEFAULT NULL COMMENT 'NULL = global template',
  `template_name` VARCHAR(191) NOT NULL,
  `description` TEXT,
  `sections` JSON NOT NULL COMMENT 'JSON array of section definitions',
  `template_path` VARCHAR(500) DEFAULT NULL COMMENT 'Path to DOCX template file for OnlyOffice generation',
  `is_default` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 5. DESIGN REQUIREMENTS MAPPING (traceability)
-- ============================================================

CREATE TABLE IF NOT EXISTS `design_requirement_links` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `artifact_id` INT UNSIGNED NOT NULL,
  `req_id` INT UNSIGNED NOT NULL,
  `link_type` ENUM('implements','derived_from','related_to') DEFAULT 'implements',
  `notes` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`artifact_id`) REFERENCES `design_artifacts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`req_id`) REFERENCES `requirements`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `uk_artifact_req` (`artifact_id`, `req_id`)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA: Default Section Mappings
-- ============================================================

INSERT INTO `design_section_mappings` (`artifact_type`, `document_section`, `section_order`, `description`) VALUES
('high_level_design', 'High Level Design', 1, 'System overview and high-level architecture'),
('architecture_diagram', 'High Level Design', 1, 'Architecture diagrams'),
('block_diagram', 'High Level Design', 1, 'System block diagrams'),
('low_level_design', 'Detailed Design', 2, 'Detailed design specifications'),
('component_diagram', 'Detailed Design', 2, 'Component diagrams'),
('class_diagram', 'Detailed Design', 2, 'Class diagrams'),
('sequence_diagram', 'Detailed Design', 2, 'Sequence diagrams'),
('workflow_diagram', 'Workflow Design', 3, 'Workflow and process diagrams'),
('flowchart', 'Workflow Design', 3, 'Flowcharts'),
('activity_diagram', 'Workflow Design', 3, 'Activity diagrams'),
('state_diagram', 'Workflow Design', 3, 'State diagrams'),
('process_diagram', 'Workflow Design', 3, 'Process diagrams'),
('er_diagram', 'Data Design', 4, 'Entity-Relationship diagrams'),
('data_flow_diagram', 'Data Design', 4, 'Data flow diagrams'),
('interface_diagram', 'Interface Design', 5, 'Interface and API diagrams'),
('deployment_diagram', 'Deployment Architecture', 6, 'Deployment diagrams'),
('network_diagram', 'Deployment Architecture', 6, 'Network diagrams'),
('wireframe', 'User Interface Design', 7, 'UI wireframes and mockups'),
('prototype', 'User Interface Design', 7, 'Interactive prototypes'),
('general_diagram', 'General Design', 8, 'Other design artifacts');

-- ============================================================
-- SEED DATA: Default Design Document Template
-- ============================================================

INSERT INTO `design_document_templates` (`project_id`, `template_name`, `description`, `sections`, `template_path`, `is_default`) VALUES
(NULL, 'Standard Design Document', 'Default organization design document template', '[
  {"name": "Introduction", "order": 1, "description": "Document purpose, scope, and references"},
  {"name": "System Overview", "order": 2, "description": "High-level system description and context"},
  {"name": "High Level Design", "order": 3, "description": "Architecture and high-level design diagrams"},
  {"name": "Detailed Design", "order": 4, "description": "Component, class, and sequence diagrams"},
  {"name": "Workflow Design", "order": 5, "description": "Process, workflow, and activity diagrams"},
  {"name": "Data Design", "order": 6, "description": "ER diagrams and data models"},
  {"name": "Interface Design", "order": 7, "description": "API and interface diagrams"},
  {"name": "User Interface Design", "order": 8, "description": "Wireframes and UI prototypes"},
  {"name": "Deployment Architecture", "order": 9, "description": "Deployment and network diagrams"},
  {"name": "General Design", "order": 10, "description": "Other design artifacts"},
  {"name": "Design Decisions", "order": 11, "description": "Key design decisions and rationale"},
  {"name": "Traceability", "order": 12, "description": "Requirements to design traceability matrix"},
  {"name": "Version History", "order": 13, "description": "Document and design version history"},
  {"name": "Review & Approval", "order": 14, "description": "Review comments and approval records"}
]', 'web/uploads/designs/templates/DesignTemplate.docx', 1);

SET FOREIGN_KEY_CHECKS = 1;
