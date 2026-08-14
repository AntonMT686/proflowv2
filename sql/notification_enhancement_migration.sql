-- ============================================================
-- ProFlow Notification Module Enhancement - Database Migration
-- Centralized notification framework: event model, priority,
-- action URLs, dedupe, email queue + delivery tracking,
-- SMTP tool type, email on/off switch
-- Version 2.0 | August 2026
-- ============================================================
-- Idempotent: safe to run multiple times.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. NOTIFICATIONS — EVENT MODEL COLUMNS
-- ============================================================

SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND COLUMN_NAME = 'module');
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE `notifications`
       ADD COLUMN `module` VARCHAR(50) DEFAULT NULL AFTER `type`,
       ADD COLUMN `event` VARCHAR(80) DEFAULT NULL AFTER `module`,
       ADD COLUMN `entity_type` VARCHAR(50) DEFAULT NULL AFTER `event`,
       ADD COLUMN `entity_id` VARCHAR(64) DEFAULT NULL AFTER `entity_type`,
       ADD COLUMN `actor_id` INT UNSIGNED DEFAULT NULL AFTER `entity_id`,
       ADD COLUMN `project_id` INT UNSIGNED DEFAULT NULL AFTER `actor_id`,
       ADD COLUMN `priority` VARCHAR(10) DEFAULT ''normal'' AFTER `project_id`,
       ADD COLUMN `action_url` VARCHAR(500) DEFAULT NULL AFTER `priority`,
       ADD COLUMN `dedupe_key` VARCHAR(191) DEFAULT NULL AFTER `action_url`,
       ADD COLUMN `read_at` TIMESTAMP NULL DEFAULT NULL AFTER `is_read`',
    'SELECT "notifications event columns already exist"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- 2. NOTIFICATIONS — INDEXES (dedupe + unread lookups)
-- ============================================================

SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND INDEX_NAME = 'uq_dedupe');
SET @sql = IF(@index_exists = 0,
    'ALTER TABLE `notifications` ADD UNIQUE KEY `uq_dedupe` (`user_id`,`dedupe_key`)',
    'SELECT "uq_dedupe already exists"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND INDEX_NAME = 'idx_user_unread');
SET @sql = IF(@index_exists = 0,
    'ALTER TABLE `notifications` ADD INDEX `idx_user_unread` (`user_id`,`is_read`)',
    'SELECT "idx_user_unread already exists"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- 3. NOTIFICATION EMAILS — QUEUE + DELIVERY LOG
-- ============================================================

CREATE TABLE IF NOT EXISTS `notification_emails` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `notification_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `to_email` VARCHAR(191) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `body_html` MEDIUMTEXT,
  `status` ENUM('queued','sent','failed','skipped_disabled','skipped_no_config') DEFAULT 'queued',
  `error` TEXT,
  `attempts` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (`notification_id`) REFERENCES `notifications`(`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB;

-- ============================================================
-- 4. TOOL INTEGRATIONS — SMTP TOOL TYPE
-- ============================================================

SET @sql = IF(LOCATE('smtp', (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tool_integrations' AND COLUMN_NAME = 'tool_type')) = 0,
    'ALTER TABLE `tool_integrations` MODIFY COLUMN `tool_type` ENUM(''jira'',''gitlab'',''github'',''onlyoffice'',''drawio'',''mpp'',''slack'',''teams'',''ldap'',''playwright'',''selenium'',''cypress'',''postman'',''jmeter'',''zap'',''deploy_script'',''jenkins'',''github_actions'',''gitlab_ci'',''docker'',''kubernetes'',''ansible'',''smtp'') NOT NULL',
    'SELECT "tool_integrations.tool_type already includes smtp"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- 5. MASTER CONFIG — EMAIL NOTIFICATION SWITCH (default OFF)
-- ============================================================

INSERT INTO `master_config` (`config_group`,`config_key`,`config_value`,`label`,`sort_order`)
SELECT 'notification','email_enabled','0','Email Notifications Enabled',1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE `config_group`='notification' AND `config_key`='email_enabled');

SET FOREIGN_KEY_CHECKS = 1;
