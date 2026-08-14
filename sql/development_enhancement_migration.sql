-- ============================================================
-- ProFlow Development Module Enhancement - Database Migration
-- Git workflow: extended statuses, commits, pull requests,
-- branch prefix, workflow seed data
-- Version 2.0 | August 2026
-- ============================================================
-- Idempotent: safe to run multiple times.
-- The development Module::init() applies the same changes automatically.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. EXTENDED DEV TASK STATUSES
-- ============================================================

SET @sql = IF(LOCATE('changes_requested', (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'dev_tasks' AND COLUMN_NAME = 'status')) = 0,
    'ALTER TABLE `dev_tasks` MODIFY COLUMN `status` ENUM(''open'',''in_progress'',''code_review'',''changes_requested'',''approved'',''merged'',''testing'',''completed'',''rejected'') DEFAULT ''open''',
    'SELECT "dev_tasks.status already includes new states"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================
-- 2. BRANCH PREFIX ON GIT CONFIG
-- ============================================================

SET @column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'git_config' AND COLUMN_NAME = 'branch_prefix');
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE `git_config` ADD COLUMN `branch_prefix` VARCHAR(50) DEFAULT ''feature/'' AFTER `default_branch`',
    'SELECT "Column branch_prefix already exists"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- 3. DEV COMMITS (commit history per task)
-- ============================================================

CREATE TABLE IF NOT EXISTS `dev_commits` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `dev_task_id` INT UNSIGNED NOT NULL,
  `commit_hash` VARCHAR(100) NOT NULL,
  `message` VARCHAR(500),
  `author_name` VARCHAR(191),
  `author_email` VARCHAR(191),
  `branch` VARCHAR(191),
  `committed_at` TIMESTAMP NULL,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`dev_task_id`) REFERENCES `dev_tasks`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  INDEX `idx_task` (`dev_task_id`),
  INDEX `idx_project` (`project_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 4. DEV PULL REQUESTS (PR tracking per task)
-- ============================================================

CREATE TABLE IF NOT EXISTS `dev_pull_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `dev_task_id` INT UNSIGNED NOT NULL,
  `provider` VARCHAR(30),
  `pr_number` VARCHAR(50),
  `pr_url` VARCHAR(500),
  `source_branch` VARCHAR(191),
  `target_branch` VARCHAR(191),
  `title` VARCHAR(500),
  `status` ENUM('open','merged','closed') DEFAULT 'open',
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `merged_at` TIMESTAMP NULL,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`dev_task_id`) REFERENCES `dev_tasks`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  INDEX `idx_task` (`dev_task_id`),
  INDEX `idx_project` (`project_id`)
) ENGINE=InnoDB;

-- ============================================================
-- 5. DEFAULT WORKFLOW TRANSITIONS (seed only when empty)
-- ============================================================

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'open__in_progress', '{"from":"open","to":"in_progress","roles":["admin","pm","tl","developer"],"label":"Start Development","completion":10}', 'Start Development', 1, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'open__in_progress');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'in_progress__code_review', '{"from":"in_progress","to":"code_review","roles":["admin","pm","tl","developer"],"label":"Submit for Review","completion":50}', 'Submit for Review', 2, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'in_progress__code_review');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'code_review__changes_requested', '{"from":"code_review","to":"changes_requested","roles":["admin","pm","tl"],"label":"Request Changes","completion":30}', 'Request Changes', 3, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'code_review__changes_requested');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'changes_requested__in_progress', '{"from":"changes_requested","to":"in_progress","roles":["admin","pm","tl","developer"],"label":"Resume Development","completion":30}', 'Resume Development', 4, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'changes_requested__in_progress');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'code_review__approved', '{"from":"code_review","to":"approved","roles":["admin","pm","tl"],"label":"Approve (TL)","completion":70}', 'Approve (TL)', 5, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'code_review__approved');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'approved__merged', '{"from":"approved","to":"merged","roles":["admin","pm","tl","developer"],"label":"Mark Merged","completion":85}', 'Mark Merged', 6, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'approved__merged');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'merged__testing', '{"from":"merged","to":"testing","roles":["admin","pm","tl","tester"],"label":"Ready for Testing","completion":90}', 'Ready for Testing', 7, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'merged__testing');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'testing__completed', '{"from":"testing","to":"completed","roles":["admin","pm","tl","tester"],"label":"Complete","completion":100}', 'Complete', 8, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'testing__completed');

-- Legacy transitions kept for backward compatibility with existing tasks
INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'in_progress__testing', '{"from":"in_progress","to":"testing","roles":["admin","pm","tl","developer"],"label":"Send to Testing (legacy)","completion":90}', 'Send to Testing (legacy)', 9, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'in_progress__testing');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'code_review__testing', '{"from":"code_review","to":"testing","roles":["admin","pm","tl"],"label":"Approve to Testing (legacy)","completion":90}', 'Approve to Testing (legacy)', 10, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'code_review__testing');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'open__rejected', '{"from":"open","to":"rejected","roles":["admin","pm","tl"],"label":"Reject","completion":0}', 'Reject', 11, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'open__rejected');

INSERT INTO `master_config` (config_group, config_key, config_value, label, sort_order, is_active)
SELECT 'dev_workflow', 'in_progress__rejected', '{"from":"in_progress","to":"rejected","roles":["admin","pm","tl"],"label":"Reject","completion":0}', 'Reject', 12, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `master_config` WHERE config_group = 'dev_workflow' AND config_key = 'in_progress__rejected');

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Migration Complete
-- ============================================================
