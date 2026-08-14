-- ============================================================
-- ProFlow Deployment Module Enhancement - Database Migration
-- Workflow redesign: approval, validation, async execution,
-- tool integration, verification, rollback, logs
-- Version 2.0 | August 2026
-- ============================================================
-- Idempotent: safe to run multiple times.
-- The deployment Module::init() applies the same changes automatically.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. DEPLOYMENT WORKFLOW STATUSES
-- ============================================================

SET @sql = IF(LOCATE('awaiting_approval', (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deployments' AND COLUMN_NAME = 'status')) = 0,
    'ALTER TABLE `deployments` MODIFY COLUMN `status` ENUM(''planned'',''awaiting_approval'',''approved'',''rejected'',''deploying'',''in_progress'',''deployed'',''failed'',''rolled_back'',''cancelled'') DEFAULT ''planned''',
    'SELECT "deployments.status already includes new workflow states"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================
-- 2. DEPLOYMENT WORKFLOW COLUMNS
-- ============================================================

-- requested_by
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deployments' AND COLUMN_NAME = 'requested_by');
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE `deployments` ADD COLUMN `requested_by` INT UNSIGNED DEFAULT NULL AFTER `deployed_by`',
    'SELECT "Column requested_by already exists"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- approval tracking
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deployments' AND COLUMN_NAME = 'approved_by');
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE `deployments` ADD COLUMN `approved_by` INT UNSIGNED DEFAULT NULL AFTER `requested_by`, ADD COLUMN `approved_at` TIMESTAMP NULL DEFAULT NULL AFTER `approved_by`, ADD COLUMN `rejection_reason` TEXT DEFAULT NULL AFTER `approved_at`',
    'SELECT "Approval columns already exist"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- execution tracking
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deployments' AND COLUMN_NAME = 'started_at');
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE `deployments` ADD COLUMN `scheduled_at` TIMESTAMP NULL DEFAULT NULL AFTER `deployed_at`, ADD COLUMN `started_at` TIMESTAMP NULL DEFAULT NULL AFTER `scheduled_at`, ADD COLUMN `completed_at` TIMESTAMP NULL DEFAULT NULL AFTER `started_at`',
    'SELECT "Execution columns already exist"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- failure / retry / rollback / job linkage
SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deployments' AND COLUMN_NAME = 'failure_reason');
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE `deployments` ADD COLUMN `failure_reason` TEXT DEFAULT NULL AFTER `rollback_version`, ADD COLUMN `retry_of` INT UNSIGNED DEFAULT NULL AFTER `failure_reason`, ADD COLUMN `rollback_of` INT UNSIGNED DEFAULT NULL AFTER `retry_of`, ADD COLUMN `job_id` INT UNSIGNED DEFAULT NULL AFTER `rollback_of`',
    'SELECT "Failure/retry/rollback columns already exist"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- 3. ENVIRONMENT CONFIG ENHANCEMENTS
-- ============================================================

SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deployment_configs' AND COLUMN_NAME = 'requires_approval');
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE `deployment_configs` ADD COLUMN `requires_approval` TINYINT(1) DEFAULT 0 AFTER `is_active`, ADD COLUMN `require_testing_gate` TINYINT(1) DEFAULT 0 AFTER `requires_approval`, ADD COLUMN `health_check_url` VARCHAR(500) DEFAULT NULL AFTER `require_testing_gate`, ADD COLUMN `tool_type` VARCHAR(50) DEFAULT ''deploy_script'' AFTER `health_check_url`, ADD COLUMN `tool_config` TEXT DEFAULT NULL AFTER `tool_type`',
    'SELECT "Config enhancement columns already exist"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Default approval requirement for controlled environments
UPDATE `deployment_configs` SET `requires_approval` = 1 WHERE `environment` IN ('uat','production') AND `requires_approval` = 0;

-- ============================================================
-- 4. DEPLOYMENT JOBS (async execution queue)
-- ============================================================

CREATE TABLE IF NOT EXISTS `deployment_jobs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `deployment_id` INT UNSIGNED NOT NULL,
  `tool_type` VARCHAR(50) NOT NULL DEFAULT 'deploy_script',
  `status` ENUM('queued','running','completed','failed','cancelled') DEFAULT 'queued',
  `payload` TEXT COMMENT 'Job payload JSON (config, version, target)',
  `log` TEXT,
  `error` TEXT,
  `queued_by` INT UNSIGNED,
  `queued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `started_at` TIMESTAMP NULL DEFAULT NULL,
  `finished_at` TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`deployment_id`) REFERENCES `deployments`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`queued_by`) REFERENCES `users`(`id`),
  INDEX `idx_project` (`project_id`),
  INDEX `idx_deployment` (`deployment_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB;

-- ============================================================
-- 5. DEPLOYMENT TOOL TYPES IN REGISTRY
-- ============================================================

SET @sql = IF(LOCATE('deploy_script', (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tool_integrations' AND COLUMN_NAME = 'tool_type')) = 0,
    'ALTER TABLE `tool_integrations` MODIFY COLUMN `tool_type` ENUM(''jira'',''gitlab'',''github'',''onlyoffice'',''drawio'',''mpp'',''slack'',''teams'',''ldap'',''playwright'',''selenium'',''cypress'',''postman'',''jmeter'',''zap'',''deploy_script'',''jenkins'',''github_actions'',''gitlab_ci'',''docker'',''kubernetes'',''ansible'') NOT NULL',
    'SELECT "tool_type ENUM already includes deployment tools"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Migration Complete
-- ============================================================
