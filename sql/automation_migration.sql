-- ============================================================
-- ProFlow Testing Module - Automation Architecture Migration
-- Phase 2: Tool registry, case mappings, execution jobs
-- Version 2.0 | August 2026
-- ============================================================
-- Idempotent: safe to run multiple times.
-- The testing Module::init() applies the same changes automatically.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. EXTEND tool_integrations.tool_type WITH AUTOMATION TOOLS
--    (also adds 'drawio' which was missing from schema.sql)
-- ============================================================

SET @sql = IF(LOCATE('playwright', (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tool_integrations' AND COLUMN_NAME = 'tool_type')) = 0,
    'ALTER TABLE `tool_integrations` MODIFY COLUMN `tool_type` ENUM(''jira'',''gitlab'',''github'',''onlyoffice'',''drawio'',''mpp'',''slack'',''teams'',''ldap'',''playwright'',''selenium'',''cypress'',''postman'',''jmeter'',''zap'') NOT NULL',
    'SELECT "tool_type ENUM already includes automation tools"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================
-- 2. AUTOMATION MAPPINGS (test case <-> tool test identifier)
-- ============================================================

CREATE TABLE IF NOT EXISTS `automation_mappings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `tc_id` INT UNSIGNED NOT NULL,
  `tool_type` VARCHAR(50) NOT NULL COMMENT 'playwright, selenium, cypress, ...',
  `test_file` VARCHAR(500) DEFAULT NULL COMMENT 'e.g. tests/login.spec.js',
  `test_identifier` VARCHAR(255) DEFAULT NULL COMMENT 'Test title / grep pattern',
  `config` TEXT DEFAULT NULL COMMENT 'Tool-specific JSON overrides',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tc_id`) REFERENCES `test_cases`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  UNIQUE KEY `uk_tc_tool` (`tc_id`, `tool_type`),
  INDEX `idx_project` (`project_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 3. AUTOMATION JOBS (async execution queue)
-- ============================================================

CREATE TABLE IF NOT EXISTS `automation_jobs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `test_run_id` INT UNSIGNED DEFAULT NULL,
  `tool_type` VARCHAR(50) NOT NULL,
  `status` ENUM('queued','running','completed','failed','cancelled') DEFAULT 'queued',
  `total` INT DEFAULT 0,
  `passed` INT DEFAULT 0,
  `failed` INT DEFAULT 0,
  `skipped` INT DEFAULT 0,
  `payload` TEXT COMMENT 'Job payload JSON (cases, config)',
  `result_summary` TEXT,
  `log` TEXT,
  `error` TEXT,
  `queued_by` INT UNSIGNED,
  `queued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `started_at` TIMESTAMP NULL DEFAULT NULL,
  `finished_at` TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`test_run_id`) REFERENCES `test_runs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`queued_by`) REFERENCES `users`(`id`),
  INDEX `idx_project` (`project_id`),
  INDEX `idx_run` (`test_run_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Migration Complete
-- ============================================================
