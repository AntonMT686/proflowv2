-- ============================================================
-- ProFlow Testing Module Enhancement - Database Migration
-- Version 2.0 | August 2026
-- ============================================================
-- Run this migration to add Generic Test Management tables
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. TEST PLANS
-- ============================================================

CREATE TABLE IF NOT EXISTS `test_plans` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `plan_id` VARCHAR(50) COMMENT 'e.g. TP-001',
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `version` VARCHAR(20) DEFAULT '1.0',
  `objective` TEXT,
  `scope` TEXT,
  `test_strategy` TEXT,
  `environment` VARCHAR(100),
  `entry_criteria` TEXT,
  `exit_criteria` TEXT,
  `owner_id` INT UNSIGNED,
  `status` ENUM('draft','approved','active','completed','archived') DEFAULT 'draft',
  `start_date` DATE,
  `end_date` DATE,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  INDEX `idx_project` (`project_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB;

-- ============================================================
-- 2. TEST SUITES
-- ============================================================

CREATE TABLE IF NOT EXISTS `test_suites` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `suite_id` VARCHAR(50) COMMENT 'e.g. TS-001',
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `suite_type` ENUM('functional','regression','smoke','sanity','integration','system','api','ui','performance','security','uat','compatibility','custom') DEFAULT 'functional',
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`parent_id`) REFERENCES `test_suites`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  INDEX `idx_project` (`project_id`),
  INDEX `idx_type` (`suite_type`)
) ENGINE=InnoDB;

-- ============================================================
-- 3. TEST PLAN - SUITE RELATIONSHIP
-- ============================================================

CREATE TABLE IF NOT EXISTS `test_plan_suites` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `plan_id` INT UNSIGNED NOT NULL,
  `suite_id` INT UNSIGNED NOT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`plan_id`) REFERENCES `test_plans`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`suite_id`) REFERENCES `test_suites`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `uk_plan_suite` (`plan_id`, `suite_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 4. TEST SUITE - CASE RELATIONSHIP
-- ============================================================

CREATE TABLE IF NOT EXISTS `test_suite_cases` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `suite_id` INT UNSIGNED NOT NULL,
  `tc_id` INT UNSIGNED NOT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`suite_id`) REFERENCES `test_suites`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tc_id`) REFERENCES `test_cases`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `uk_suite_tc` (`suite_id`, `tc_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 5. TEST RUNS
-- ============================================================

CREATE TABLE IF NOT EXISTS `test_runs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED DEFAULT NULL,
  `run_id` VARCHAR(50) COMMENT 'e.g. TR-001',
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `environment` VARCHAR(100),
  `build_version` VARCHAR(50),
  `execution_type` ENUM('manual','automated','hybrid') DEFAULT 'manual',
  `automation_tool_id` INT UNSIGNED DEFAULT NULL,
  `browser` VARCHAR(50),
  `os` VARCHAR(50),
  `started_at` TIMESTAMP NULL,
  `completed_at` TIMESTAMP NULL,
  `executed_by` INT UNSIGNED,
  `status` ENUM('draft','planned','in_progress','completed','closed','cancelled') DEFAULT 'draft',
  `total_cases` INT DEFAULT 0,
  `passed` INT DEFAULT 0,
  `failed` INT DEFAULT 0,
  `blocked` INT DEFAULT 0,
  `skipped` INT DEFAULT 0,
  `not_run` INT DEFAULT 0,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`plan_id`) REFERENCES `test_plans`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`executed_by`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  INDEX `idx_project` (`project_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_plan` (`plan_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 6. TEST RUN - CASE ASSIGNMENTS
-- ============================================================

CREATE TABLE IF NOT EXISTS `test_run_cases` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `run_id` INT UNSIGNED NOT NULL,
  `tc_id` INT UNSIGNED NOT NULL,
  `execution_type` ENUM('manual','automated') DEFAULT 'manual',
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('not_run','in_progress','pass','fail','blocked','skipped') DEFAULT 'not_run',
  `execution_id` INT UNSIGNED DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`run_id`) REFERENCES `test_runs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tc_id`) REFERENCES `test_cases`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`),
  FOREIGN KEY (`execution_id`) REFERENCES `test_executions`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `uk_run_tc` (`run_id`, `tc_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 7. TEST EVIDENCE
-- ============================================================

CREATE TABLE IF NOT EXISTS `test_evidence` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `execution_id` INT UNSIGNED NOT NULL,
  `evidence_type` ENUM('screenshot','video','log','trace','attachment','api_response','console_output','report') DEFAULT 'attachment',
  `file_path` VARCHAR(500) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_size` INT DEFAULT 0,
  `mime_type` VARCHAR(100),
  `description` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`execution_id`) REFERENCES `test_executions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  INDEX `idx_execution` (`execution_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 8. ENHANCE EXISTING TABLES
-- ============================================================

-- Add execution_type to test_cases if not exists
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_cases' 
                       AND COLUMN_NAME = 'execution_type');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_cases` ADD COLUMN `execution_type` ENUM(''manual'',''automated'',''hybrid'',''not_automatable'') DEFAULT ''manual'' AFTER `test_data`',
    'SELECT "Column execution_type already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add automation_status to test_cases if not exists
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_cases' 
                       AND COLUMN_NAME = 'automation_status');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_cases` ADD COLUMN `automation_status` ENUM(''not_automated'',''automation_in_progress'',''automated'',''automation_failed'',''deprecated'') DEFAULT ''not_automated'' AFTER `execution_type`',
    'SELECT "Column automation_status already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add test_run_id to test_executions if not exists
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_executions' 
                       AND COLUMN_NAME = 'test_run_id');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_executions` ADD COLUMN `test_run_id` INT UNSIGNED DEFAULT NULL AFTER `project_id`',
    'SELECT "Column test_run_id already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add automation_job_id to test_executions if not exists
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_executions' 
                       AND COLUMN_NAME = 'automation_job_id');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_executions` ADD COLUMN `automation_job_id` INT UNSIGNED DEFAULT NULL AFTER `test_run_id`',
    'SELECT "Column automation_job_id already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add duration_ms to test_executions if not exists
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_executions' 
                       AND COLUMN_NAME = 'duration_ms');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_executions` ADD COLUMN `duration_ms` INT DEFAULT NULL AFTER `execution_time`',
    'SELECT "Column duration_ms already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add evidence_count to test_executions if not exists
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_executions' 
                       AND COLUMN_NAME = 'evidence_count');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_executions` ADD COLUMN `evidence_count` INT DEFAULT 0 AFTER `duration_ms`',
    'SELECT "Column evidence_count already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add 'playwright' to tool_integrations.tool_type ENUM if not exists
SET @ tool_type_enum = (SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS 
                        WHERE TABLE_SCHEMA = DATABASE() 
                        AND TABLE_NAME = 'tool_integrations' 
                        AND COLUMN_NAME = 'tool_type');

-- Note: ENUM modification requires table recreation in MySQL
-- We'll handle this via the ToolIntegration model instead

-- ============================================================
-- 8B. WORKFLOW ALIGNMENT UPDATES (Session 2026-08-12)
-- ============================================================

-- Add 'approved' to test_plans.status ENUM (plan review workflow)
SET @sql = IF(LOCATE('approved', (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'test_plans' AND COLUMN_NAME = 'status')) = 0,
    'ALTER TABLE `test_plans` MODIFY COLUMN `status` ENUM(''draft'',''approved'',''active'',''completed'',''archived'') DEFAULT ''draft''',
    'SELECT "test_plans.status already includes approved"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add 'closed' to test_runs.status ENUM (run closure workflow)
SET @sql = IF(LOCATE('closed', (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'test_runs' AND COLUMN_NAME = 'status')) = 0,
    'ALTER TABLE `test_runs` MODIFY COLUMN `status` ENUM(''draft'',''planned'',''in_progress'',''completed'',''closed'',''cancelled'') DEFAULT ''draft''',
    'SELECT "test_runs.status already includes closed"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add review_notes to test_runs if not exists (closure review)
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_runs' 
                       AND COLUMN_NAME = 'review_notes');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_runs` ADD COLUMN `review_notes` TEXT DEFAULT NULL AFTER `not_run`',
    'SELECT "Column review_notes already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add closed_at to test_runs if not exists (closure timestamp)
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_runs' 
                       AND COLUMN_NAME = 'closed_at');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_runs` ADD COLUMN `closed_at` TIMESTAMP NULL DEFAULT NULL AFTER `completed_at`',
    'SELECT "Column closed_at already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add failure_cause to test_executions if not exists (failure analysis before defect)
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
                       WHERE TABLE_SCHEMA = DATABASE() 
                       AND TABLE_NAME = 'test_executions' 
                       AND COLUMN_NAME = 'failure_cause');

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE `test_executions` ADD COLUMN `failure_cause` VARCHAR(50) DEFAULT NULL AFTER `evidence_count`',
    'SELECT "Column failure_cause already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================
-- 9. SEED DATA - Default Test Suites
-- ============================================================

-- Note: Test suites are project-specific, created per project
-- Default suite types are defined in the ENUM above

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Migration Complete
-- ============================================================
