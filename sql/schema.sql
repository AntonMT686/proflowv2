-- ============================================================
-- ProFlow Application - MySQL Database Schema
-- Version 2.0 | June 2025
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Database
CREATE DATABASE IF NOT EXISTS `proflow_v2` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `proflow_v2`;

-- ============================================================
-- 1. USERS & ROLES
-- ============================================================

CREATE TABLE `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `label` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `permissions` JSON,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `auth_key` VARCHAR(32) NOT NULL,
  `access_token` VARCHAR(255) DEFAULT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(191) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `designation` VARCHAR(100) DEFAULT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `status` TINYINT(1) DEFAULT 1 COMMENT '1=active, 0=inactive',
  `password_reset_token` VARCHAR(255) DEFAULT NULL,
  `last_login` TIMESTAMP NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 2. MASTER DATA
-- ============================================================

CREATE TABLE `master_config` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `config_group` VARCHAR(100) NOT NULL,
  `config_key` VARCHAR(100) NOT NULL,
  `config_value` TEXT,
  `label` VARCHAR(191),
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  UNIQUE KEY `uq_group_key` (`config_group`, `config_key`)
) ENGINE=InnoDB;

CREATE TABLE `sdlc_phases` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `sort_order` INT DEFAULT 0,
  `color` VARCHAR(20) DEFAULT '#6c757d',
  `icon` VARCHAR(100) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- 3. PROJECTS
-- ============================================================

CREATE TABLE `projects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(191) NOT NULL,
  `description` TEXT,
  `start_date` DATE,
  `end_date` DATE,
  `status` ENUM('planning','active','on_hold','completed','cancelled') DEFAULT 'planning',
  `priority` ENUM('low','medium','high','critical') DEFAULT 'medium',
  `budget` DECIMAL(15,2) DEFAULT 0,
  `progress` DECIMAL(5,2) DEFAULT 0,
  `pm_id` INT UNSIGNED COMMENT 'Project Manager',
  `client_name` VARCHAR(191),
  `client_contact` VARCHAR(191),
  `logo` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`pm_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `project_members` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `role_in_project` ENUM('pm','tl','developer','tester','designer','ba','guest') DEFAULT 'developer',
  `joined_at` DATE,
  `is_active` TINYINT(1) DEFAULT 1,
  UNIQUE KEY `uq_proj_user` (`project_id`,`user_id`),
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 4. GIT CONFIGURATION
-- ============================================================

CREATE TABLE `git_config` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `provider` ENUM('gitlab','github','bitbucket','azure') DEFAULT 'gitlab',
  `server_url` VARCHAR(255),
  `access_token` VARCHAR(500),
  `group_namespace` VARCHAR(191),
  `repository_name` VARCHAR(191),
  `default_branch` VARCHAR(100) DEFAULT 'main',
  `branch_prefix` VARCHAR(50) DEFAULT 'feature/',
  `webhook_url` VARCHAR(500),
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `git_user_mapping` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `git_config_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `git_username` VARCHAR(191) NOT NULL,
  `git_email` VARCHAR(191),
  FOREIGN KEY (`git_config_id`) REFERENCES `git_config`(`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 5. PROJECT PLAN (MPP Integration)
-- ============================================================

CREATE TABLE `project_plans` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `description` TEXT,
  `mpp_file_path` VARCHAR(255),
  `version` VARCHAR(20) DEFAULT '1.0',
  `status` ENUM('draft','active','archived') DEFAULT 'draft',
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `plan_activities` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `plan_id` INT UNSIGNED NOT NULL,
  `project_id` INT UNSIGNED NOT NULL,
  `phase_id` INT UNSIGNED NOT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL COMMENT 'For sub-activities',
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `assigned_to` INT UNSIGNED COMMENT 'Assigned TL',
  `start_date` DATE,
  `end_date` DATE,
  `estimated_hours` DECIMAL(8,2) DEFAULT 0,
  `actual_hours` DECIMAL(8,2) DEFAULT 0,
  `priority` ENUM('low','medium','high','critical') DEFAULT 'medium',
  `status` ENUM('not_started','in_progress','completed','on_hold','cancelled') DEFAULT 'not_started',
  `progress` DECIMAL(5,2) DEFAULT 0,
  `predecessor_id` INT UNSIGNED DEFAULT NULL,
  `mpp_task_id` VARCHAR(50) DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`plan_id`) REFERENCES `project_plans`(`id`),
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`phase_id`) REFERENCES `sdlc_phases`(`id`),
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 6. TASKS (Role-Based)
-- ============================================================

CREATE TABLE `tasks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `plan_activity_id` INT UNSIGNED DEFAULT NULL,
  `phase_id` INT UNSIGNED NOT NULL,
  `parent_task_id` INT UNSIGNED DEFAULT NULL,
  `task_type` ENUM('plan','sub_task','dev_task','tc_task','bug') DEFAULT 'sub_task',
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `assigned_by` INT UNSIGNED,
  `assigned_to` INT UNSIGNED,
  `start_date` DATE,
  `due_date` DATE,
  `estimated_hours` DECIMAL(8,2) DEFAULT 0,
  `actual_hours` DECIMAL(8,2) DEFAULT 0,
  `priority` ENUM('low','medium','high','critical') DEFAULT 'medium',
  `status` ENUM('open','in_progress','review','completed','on_hold','cancelled') DEFAULT 'open',
  `progress` DECIMAL(5,2) DEFAULT 0,
  `predecessor_id` INT UNSIGNED DEFAULT NULL,
  `jira_issue_key` VARCHAR(50) DEFAULT NULL,
  `module_ref_id` INT UNSIGNED DEFAULT NULL COMMENT 'Reference to req/design/dev ID',
  `module_ref_type` VARCHAR(50) DEFAULT NULL,
  `checklist` JSON DEFAULT NULL,
  `tags` JSON DEFAULT NULL,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`phase_id`) REFERENCES `sdlc_phases`(`id`),
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`),
  FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `task_comments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `task_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `task_attachments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `task_id` INT UNSIGNED NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_size` INT DEFAULT 0,
  `uploaded_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 7. REQUIREMENTS MODULE
-- ============================================================

CREATE TABLE `requirement_documents` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `file_name` VARCHAR(255),
  `file_path` VARCHAR(500),
  `file_type` VARCHAR(50),
  `file_size` INT DEFAULT 0,
  `version` VARCHAR(20) DEFAULT '1.0',
  `status` ENUM('draft','under_review','approved','baselined','rejected') DEFAULT 'draft',
  `is_baselined` TINYINT(1) DEFAULT 0,
  `baselined_at` TIMESTAMP NULL,
  `baselined_by` INT UNSIGNED DEFAULT NULL,
  `uploaded_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `requirements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `document_id` INT UNSIGNED DEFAULT NULL,
  `req_id` VARCHAR(50) NOT NULL COMMENT 'e.g. REQ-001',
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `req_type` ENUM('functional','non_functional','business','technical','user_story') DEFAULT 'functional',
  `priority` ENUM('low','medium','high','critical') DEFAULT 'medium',
  `category` VARCHAR(100),
  `source` VARCHAR(191),
  `author` VARCHAR(191),
  `stakeholder` VARCHAR(191),
  `acceptance_criteria` TEXT,
  `rationale` TEXT,
  `risk_level` ENUM('low','medium','high') DEFAULT 'low',
  `complexity` ENUM('simple','medium','complex') DEFAULT 'simple',
  `estimation` DECIMAL(8,2) DEFAULT 0,
  `status` ENUM('draft','under_analysis','under_review','approved','baselined','rejected','deferred') DEFAULT 'draft',
  `phase_id` INT UNSIGNED DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` TIMESTAMP NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `approved_at` TIMESTAMP NULL,
  `review_comments` TEXT,
  `is_baselined` TINYINT(1) DEFAULT 0,
  `version` VARCHAR(20) DEFAULT '1.0',
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`document_id`) REFERENCES `requirement_documents`(`id`),
  FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`),
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `requirement_traceability` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `source_req_id` INT UNSIGNED NOT NULL,
  `target_req_id` INT UNSIGNED NOT NULL,
  `link_type` ENUM('depends_on','related_to','conflicts_with','implements','derived_from') DEFAULT 'related_to',
  `notes` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`source_req_id`) REFERENCES `requirements`(`id`),
  FOREIGN KEY (`target_req_id`) REFERENCES `requirements`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `requirement_baselines` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `document_id` INT UNSIGNED NOT NULL,
  `baseline_name` VARCHAR(191) NOT NULL,
  `version` VARCHAR(20) DEFAULT '1.0',
  `description` TEXT,
  `total_requirements` INT DEFAULT 0,
  `baselined_by` INT UNSIGNED,
  `baselined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`document_id`) REFERENCES `requirement_documents`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `baseline_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `baseline_id` INT UNSIGNED NOT NULL,
  `requirement_id` INT UNSIGNED NOT NULL,
  `req_id` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `req_type` VARCHAR(50) DEFAULT '',
  `priority` VARCHAR(20) DEFAULT '',
  `category` VARCHAR(100) DEFAULT '',
  `source` VARCHAR(191) DEFAULT '',
  `author` VARCHAR(191) DEFAULT '',
  `stakeholder` VARCHAR(191) DEFAULT '',
  `acceptance_criteria` TEXT,
  `rationale` TEXT,
  `risk_level` VARCHAR(20) DEFAULT '',
  `complexity` VARCHAR(20) DEFAULT '',
  `estimation` DECIMAL(8,2) DEFAULT 0,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`baseline_id`) REFERENCES `requirement_baselines`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`requirement_id`) REFERENCES `requirements`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `editor_sessions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `doc_key` VARCHAR(255) NOT NULL UNIQUE,
  `filename` VARCHAR(255) NOT NULL,
  `doc_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`doc_id`) REFERENCES `requirement_documents`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `tag_prefixes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `prefix` VARCHAR(20) NOT NULL,
  `description` VARCHAR(255) DEFAULT '',
  `is_default` TINYINT(1) DEFAULT 0,
  `next_number` INT UNSIGNED DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  UNIQUE KEY `uk_prefix_project` (`project_id`, `prefix`)
) ENGINE=InnoDB;

CREATE TABLE `document_versions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `document_id` INT UNSIGNED NOT NULL,
  `version` VARCHAR(20) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_size` INT DEFAULT 0,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `notes` VARCHAR(255) DEFAULT '',
  FOREIGN KEY (`document_id`) REFERENCES `requirement_documents`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 8. DISPLAY DESIGN MODULE
-- ============================================================

CREATE TABLE `display_designs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `req_id` INT UNSIGNED DEFAULT NULL,
  `design_id` VARCHAR(50) COMMENT 'e.g. DD-001',
  `page_name` VARCHAR(191) NOT NULL,
  `page_type` ENUM('list','form','detail','dashboard','report','popup','wizard') DEFAULT 'form',
  `description` TEXT,
  `wireframe_path` VARCHAR(500),
  `prototype_url` VARCHAR(500),
  `version` VARCHAR(20) DEFAULT '1.0',
  `status` ENUM('draft','under_review','approved','version_confirmed','rejected') DEFAULT 'draft',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `review_comments` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`req_id`) REFERENCES `requirements`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `design_widgets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `design_id` INT UNSIGNED NOT NULL,
  `widget_name` VARCHAR(191) NOT NULL,
  `widget_type` ENUM('text','number','date','dropdown','checkbox','radio','button','table','chart','image','modal','tab','accordion','card') DEFAULT 'text',
  `label` VARCHAR(191),
  `field_name` VARCHAR(100),
  `is_required` TINYINT(1) DEFAULT 0,
  `validation_rules` TEXT,
  `properties` JSON,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`design_id`) REFERENCES `display_designs`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 9. DEVELOPMENT MODULE
-- ============================================================

CREATE TABLE `dev_tasks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `task_id` INT UNSIGNED DEFAULT NULL,
  `req_id` INT UNSIGNED DEFAULT NULL,
  `design_id` INT UNSIGNED DEFAULT NULL,
  `dev_id` VARCHAR(50) COMMENT 'e.g. DEV-001',
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `dev_type` ENUM('feature','bug_fix','enhancement','refactor','config','documentation') DEFAULT 'feature',
  `assigned_to` INT UNSIGNED,
  `start_date` DATE,
  `due_date` DATE,
  `estimated_hours` DECIMAL(8,2) DEFAULT 0,
  `actual_hours` DECIMAL(8,2) DEFAULT 0,
  `priority` ENUM('low','medium','high','critical') DEFAULT 'medium',
  `status` ENUM('open','in_progress','code_review','changes_requested','approved','merged','testing','completed','rejected') DEFAULT 'open',
  `branch_name` VARCHAR(191),
  `commit_hash` VARCHAR(100),
  `pull_request_url` VARCHAR(500),
  `jira_issue_key` VARCHAR(50),
  `checklist` JSON DEFAULT NULL,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`),
  FOREIGN KEY (`req_id`) REFERENCES `requirements`(`id`),
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `dev_state_history` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `dev_task_id` INT UNSIGNED NOT NULL,
  `from_status` VARCHAR(50),
  `to_status` VARCHAR(50) NOT NULL,
  `comments` TEXT,
  `changed_by` INT UNSIGNED,
  `changed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`dev_task_id`) REFERENCES `dev_tasks`(`id`),
  FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- Commit history per dev task (written by the node git service / UI)
CREATE TABLE `dev_commits` (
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

-- Pull request / merge request tracking per dev task
CREATE TABLE `dev_pull_requests` (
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
-- 10. TESTING MODULE
-- ============================================================

CREATE TABLE `test_cases` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `req_id` INT UNSIGNED DEFAULT NULL,
  `dev_task_id` INT UNSIGNED DEFAULT NULL,
  `tc_id` VARCHAR(50) COMMENT 'e.g. TC-001',
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `tc_type` ENUM('unit','integration','functional','regression','performance','security','uat') DEFAULT 'functional',
  `priority` ENUM('low','medium','high','critical') DEFAULT 'medium',
  `preconditions` TEXT,
  `test_steps` JSON COMMENT '[{step, action, expected_result}]',
  `expected_result` TEXT,
  `test_data` TEXT,
  `status` ENUM('draft','under_review','approved','active','deprecated') DEFAULT 'draft',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `review_comments` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`req_id`) REFERENCES `requirements`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `test_executions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `tc_id` INT UNSIGNED NOT NULL,
  `execution_cycle` VARCHAR(100),
  `build_version` VARCHAR(50),
  `environment` VARCHAR(100),
  `executed_by` INT UNSIGNED,
  `executed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `result` ENUM('pass','fail','blocked','skipped','in_progress') DEFAULT 'in_progress',
  `actual_result` TEXT,
  `defect_ids` JSON COMMENT '[defect_id, ...]',
  `execution_time` INT DEFAULT 0 COMMENT 'seconds',
  `notes` TEXT,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`tc_id`) REFERENCES `test_cases`(`id`),
  FOREIGN KEY (`executed_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `defects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `tc_id` INT UNSIGNED DEFAULT NULL,
  `execution_id` INT UNSIGNED DEFAULT NULL,
  `req_id` INT UNSIGNED DEFAULT NULL,
  `defect_id` VARCHAR(50) COMMENT 'e.g. DEF-001',
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `severity` ENUM('blocker','critical','major','minor','trivial') DEFAULT 'major',
  `priority` ENUM('low','medium','high','critical') DEFAULT 'medium',
  `defect_type` ENUM('functional','ui','performance','security','data','configuration') DEFAULT 'functional',
  `status` ENUM('open','in_progress','fixed','verified','closed','rejected','deferred') DEFAULT 'open',
  `reported_by` INT UNSIGNED,
  `assigned_to` INT UNSIGNED,
  `fix_version` VARCHAR(50),
  `environment` VARCHAR(100),
  `steps_to_reproduce` TEXT,
  `attachments` JSON,
  `root_cause` TEXT,
  `fix_notes` TEXT,
  `jira_issue_key` VARCHAR(50),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`tc_id`) REFERENCES `test_cases`(`id`),
  FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`),
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 11. DEPLOYMENT MODULE
-- ============================================================

CREATE TABLE `deployment_configs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `git_config_id` INT UNSIGNED DEFAULT NULL,
  `environment` ENUM('development','staging','uat','production') DEFAULT 'development',
  `server_url` VARCHAR(255),
  `branch_name` VARCHAR(191),
  `deploy_path` VARCHAR(500),
  `deploy_script` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `requires_approval` TINYINT(1) DEFAULT 0,
  `require_testing_gate` TINYINT(1) DEFAULT 0,
  `health_check_url` VARCHAR(500),
  `tool_type` VARCHAR(50) DEFAULT 'deploy_script',
  `tool_config` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `deployments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `config_id` INT UNSIGNED NOT NULL,
  `version` VARCHAR(50) NOT NULL,
  `release_notes` TEXT,
  `branch_name` VARCHAR(191),
  `commit_hash` VARCHAR(100),
  `tag_name` VARCHAR(100),
  `environment` ENUM('development','staging','uat','production') DEFAULT 'staging',
  `status` ENUM('planned','awaiting_approval','approved','rejected','deploying','in_progress','deployed','failed','rolled_back','cancelled') DEFAULT 'planned',
  `deployed_by` INT UNSIGNED,
  `task_id` INT,
  `requested_by` INT UNSIGNED,
  `approved_by` INT UNSIGNED,
  `approved_at` TIMESTAMP NULL,
  `rejection_reason` TEXT,
  `deployed_at` TIMESTAMP NULL,
  `scheduled_at` TIMESTAMP NULL,
  `started_at` TIMESTAMP NULL,
  `completed_at` TIMESTAMP NULL,
  `rollback_version` VARCHAR(50),
  `failure_reason` TEXT,
  `retry_of` INT UNSIGNED,
  `rollback_of` INT UNSIGNED,
  `job_id` INT UNSIGNED,
  `checklist` JSON,
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`deployed_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

CREATE TABLE `deployment_jobs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `deployment_id` INT UNSIGNED NOT NULL,
  `tool_type` VARCHAR(50) NOT NULL DEFAULT 'deploy_script',
  `status` ENUM('queued','running','completed','failed','cancelled') DEFAULT 'queued',
  `payload` TEXT,
  `log` TEXT,
  `error` TEXT,
  `queued_by` INT UNSIGNED,
  `queued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `started_at` TIMESTAMP NULL,
  `finished_at` TIMESTAMP NULL,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
  FOREIGN KEY (`deployment_id`) REFERENCES `deployments`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`queued_by`) REFERENCES `users`(`id`),
  INDEX `idx_project` (`project_id`),
  INDEX `idx_deployment` (`deployment_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB;

-- ============================================================
-- 12. NOTIFICATIONS & ACCESS REQUESTS
-- ============================================================

CREATE TABLE `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `module` VARCHAR(50) DEFAULT NULL,
  `event` VARCHAR(80) DEFAULT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL,
  `entity_id` VARCHAR(64) DEFAULT NULL,
  `actor_id` INT UNSIGNED DEFAULT NULL,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `priority` VARCHAR(10) DEFAULT 'normal',
  `action_url` VARCHAR(500) DEFAULT NULL,
  `dedupe_key` VARCHAR(191) DEFAULT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT,
  `data` JSON,
  `is_read` TINYINT(1) DEFAULT 0,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  UNIQUE KEY `uq_dedupe` (`user_id`,`dedupe_key`),
  INDEX `idx_user_unread` (`user_id`,`is_read`)
) ENGINE=InnoDB;

CREATE TABLE `notification_emails` (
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

CREATE TABLE `access_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `project_id` INT UNSIGNED NOT NULL,
  `requested_role` ENUM('developer','tester','designer','ba') DEFAULT 'developer',
  `message` TEXT,
  `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `review_notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 13. TOOL INTEGRATIONS
-- ============================================================

CREATE TABLE `tool_integrations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED DEFAULT NULL COMMENT 'NULL = global',
  `tool_type` ENUM('jira','gitlab','github','onlyoffice','drawio','mpp','slack','teams','ldap','playwright','selenium','cypress','postman','jmeter','zap','deploy_script','jenkins','github_actions','gitlab_ci','docker','kubernetes','ansible','smtp') NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `config` JSON NOT NULL COMMENT 'Tool-specific config',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`)
) ENGINE=InnoDB;

-- ============================================================
-- 14. ACTIVITY LOGS
-- ============================================================

CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `module` VARCHAR(100),
  `action` VARCHAR(100),
  `entity_type` VARCHAR(100),
  `entity_id` INT UNSIGNED,
  `description` TEXT,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(500),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_project` (`project_id`),
  INDEX `idx_module` (`module`)
) ENGINE=InnoDB;

-- ============================================================
-- 15. USER MANUAL
-- ============================================================

CREATE TABLE `user_manual_sections` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(191) UNIQUE NOT NULL,
  `content` LONGTEXT,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Roles
INSERT INTO `roles` (`id`,`name`,`label`,`description`,`permissions`) VALUES
(1,'admin','Administrator','System-wide access','{"all":true}'),
(2,'pm','Project Manager','Project creation, team, reports','{"project":["create","read","update","delete"],"task":["create","read","update","delete"],"requirement":["all"],"design":["all"],"development":["all"],"testing":["all"],"deployment":["all"],"report":["all"],"config":["read","update"]}'),
(3,'tl','Team Lead','View plans, assign tasks, RTM','{"project":["read"],"task":["create","read","update"],"requirement":["read","review"],"design":["read","review"],"development":["create","read","update"],"testing":["create","read","update"],"deployment":["read"],"report":["read"],"jira":["read","write"]}'),
(4,'developer','Developer','Dev tasks, code push','{"task":["read","update"],"requirement":["read"],"design":["read"],"development":["create","read","update"],"testing":["read"],"report":["read"]}'),
(5,'tester','Tester','Test cases, execution, defects','{"task":["read","update"],"requirement":["read"],"development":["read"],"testing":["create","read","update"],"report":["read"]}'),
(6,'ba','Business Analyst','Requirements, analysis','{"task":["read","update"],"requirement":["create","read","update"],"design":["read"],"report":["read"]}'),
(7,'designer','Designer','Display design','{"task":["read","update"],"requirement":["read"],"design":["create","read","update"],"report":["read"]}'),
(8,'guest','Guest User','Read-only, access requests','{"project":["read"],"dashboard":["read"],"manual":["read"],"access_request":["create"]}');

-- SDLC Phases
INSERT INTO `sdlc_phases` (`id`,`code`,`name`,`sort_order`,`color`,`icon`) VALUES
(1,'REQUIREMENT','Requirement',1,'#185FA5','fa-file-alt'),
(2,'DESIGN','Display Design',2,'#854F0B','fa-paint-brush'),
(3,'DEVELOPMENT','Development',3,'#0F6E56','fa-code'),
(4,'TESTING','Testing',4,'#6A3D9A','fa-vial'),
(5,'REPORTS','Reports',5,'#888820','fa-chart-bar'),
(6,'DEPLOYMENT','Deployment',6,'#C42828','fa-rocket'),
(7,'MAINTENANCE','Maintenance',7,'#1A7A8A','fa-tools');

-- Master Config
INSERT INTO `master_config` (`config_group`,`config_key`,`config_value`,`label`,`sort_order`) VALUES
('priority','low','low','Low',1),
('priority','medium','medium','Medium',2),
('priority','high','high','High',3),
('priority','critical','critical','Critical',4),
('project_status','planning','planning','Planning',1),
('project_status','active','active','Active',2),
('project_status','on_hold','on_hold','On Hold',3),
('project_status','completed','completed','Completed',4),
('task_status','open','open','Open',1),
('task_status','in_progress','in_progress','In Progress',2),
('task_status','review','review','Under Review',3),
('task_status','completed','completed','Completed',4),
('req_type','functional','functional','Functional',1),
('req_type','non_functional','non_functional','Non-Functional',2),
('req_type','business','business','Business',3),
('defect_severity','blocker','blocker','Blocker',1),
('defect_severity','critical','critical','Critical',2),
('defect_severity','major','major','Major',3),
('defect_severity','minor','minor','Minor',4),
('app_config','app_name','ProFlow','Application Name',1),
('app_config','app_version','2.0','Application Version',2),
('app_config','timezone','Asia/Kolkata','Default Timezone',3),
('app_config','date_format','d-m-Y','Date Format',4),
('notification','email_enabled','0','Email Notifications Enabled',1);

-- Default Admin User (password: Admin@123)
INSERT INTO `users` (`id`,`username`,`email`,`password_hash`,`auth_key`,`role_id`,`full_name`,`designation`,`department`,`status`) VALUES
(1,'admin','admin@proflow.com','$2y$13$sFapqXYoTdPX4ogJANGyD.1pa4clkQ4e7wzLfRtCgxpER70QvTYem','a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6',1,'System Administrator','System Admin','IT',1);

-- Demo Users (password: Pass@1234 for all)
INSERT INTO `users` (`id`,`username`,`email`,`password_hash`,`auth_key`,`role_id`,`full_name`,`designation`,`department`,`status`,`created_by`) VALUES
(2,'pm_john','john.pm@proflow.com','$2y$13$1gaC/zU.4j0aDTdKxvhrqOvdqVJ7eDERteobixc/M4NzSR1Ny/s6m','b1c2d3e4f5g6h7i8j9k0l1m2n3o4p5q6',2,'John Anderson','Project Manager','Engineering',1,1),
(3,'tl_sarah','sarah.tl@proflow.com','$2y$13$1gaC/zU.4j0aDTdKxvhrqOvdqVJ7eDERteobixc/M4NzSR1Ny/s6m','c1d2e3f4g5h6i7j8k9l0m1n2o3p4q5r6',3,'Sarah Chen','Team Lead','Engineering',1,1),
(4,'dev_mike','mike.dev@proflow.com','$2y$13$1gaC/zU.4j0aDTdKxvhrqOvdqVJ7eDERteobixc/M4NzSR1Ny/s6m','d1e2f3g4h5i6j7k8l9m0n1o2p3q4r5s6',4,'Mike Johnson','Senior Developer','Engineering',1,1),
(5,'dev_emma','emma.dev@proflow.com','$2y$13$1gaC/zU.4j0aDTdKxvhrqOvdqVJ7eDERteobixc/M4NzSR1Ny/s6m','e1f2g3h4i5j6k7l8m9n0o1p2q3r4s5t6',4,'Emma Wilson','Developer','Engineering',1,1),
(6,'qa_alex','alex.qa@proflow.com','$2y$13$1gaC/zU.4j0aDTdKxvhrqOvdqVJ7eDERteobixc/M4NzSR1Ny/s6m','f1g2h3i4j5k6l7m8n9o0p1q2r3s4t5u6',5,'Alex Turner','QA Engineer','Quality',1,1),
(7,'ba_lisa','lisa.ba@proflow.com','$2y$13$1gaC/zU.4j0aDTdKxvhrqOvdqVJ7eDERteobixc/M4NzSR1Ny/s6m','g1h2i3j4k5l6m7n8o9p0q1r2s3t4u5v6',6,'Lisa Park','Business Analyst','Business',1,1),
(8,'guest_user','guest@proflow.com','$2y$13$1gaC/zU.4j0aDTdKxvhrqOvdqVJ7eDERteobixc/M4NzSR1Ny/s6m','h1i2j3k4l5m6n7o8p9q0r1s2t3u4v5w6',8,'Guest User','Visitor','External',1,1);

-- Demo Project
INSERT INTO `projects` (`id`,`code`,`name`,`description`,`start_date`,`end_date`,`status`,`priority`,`pm_id`,`client_name`,`progress`,`created_by`) VALUES
(1,'PRJ-001','E-Commerce Platform','End-to-end e-commerce solution with payment gateway integration','2025-01-01','2025-12-31','active','high',2,'ABC Corp',45.00,1),
(2,'PRJ-002','HR Management System','Complete HR module for employee management','2025-03-01','2025-09-30','active','medium',2,'XYZ Ltd',22.00,1);

-- Project Members
INSERT INTO `project_members` (`project_id`,`user_id`,`role_in_project`,`joined_at`) VALUES
(1,2,'pm','2025-01-01'),
(1,3,'tl','2025-01-01'),
(1,4,'developer','2025-01-05'),
(1,5,'developer','2025-01-05'),
(1,6,'tester','2025-01-05'),
(1,7,'ba','2025-01-05'),
(2,2,'pm','2025-03-01'),
(2,3,'tl','2025-03-01'),
(2,4,'developer','2025-03-05');

-- Project Plans
INSERT INTO `project_plans` (`id`,`project_id`,`name`,`version`,`status`,`created_by`) VALUES
(1,1,'E-Commerce Phase 1 Plan','1.0','active',2),
(2,2,'HR System Plan','1.0','active',2);

-- Plan Activities
INSERT INTO `plan_activities` (`id`,`plan_id`,`project_id`,`phase_id`,`title`,`description`,`assigned_to`,`start_date`,`end_date`,`estimated_hours`,`priority`,`status`,`progress`) VALUES
(1,1,1,1,'Requirement Gathering','Collect and document all business requirements',3,'2025-01-10','2025-01-20',40,'high','completed',100),
(2,1,1,1,'Requirement Analysis','Analyze and categorize requirements',3,'2025-01-21','2025-02-05',30,'high','completed',100),
(3,1,1,2,'UI/UX Design','Create wireframes and prototypes',3,'2025-02-06','2025-02-28',60,'high','in_progress',70),
(4,1,1,3,'Frontend Development','Implement React-based frontend',3,'2025-03-01','2025-05-31',200,'high','in_progress',40),
(5,1,1,3,'Backend Development','Implement API and business logic',3,'2025-03-01','2025-05-31',200,'high','in_progress',35),
(6,1,1,4,'Integration Testing','End-to-end testing of all modules',3,'2025-06-01','2025-07-31',80,'high','not_started',0),
(7,1,1,6,'Production Deployment','Deploy to production environment',3,'2025-08-01','2025-08-15',20,'critical','not_started',0);

-- Sample Tasks
INSERT INTO `tasks` (`id`,`project_id`,`plan_activity_id`,`phase_id`,`task_type`,`title`,`description`,`assigned_by`,`assigned_to`,`start_date`,`due_date`,`priority`,`status`,`progress`) VALUES
(1,1,4,3,'sub_task','Implement Login Module','Create login, registration and password reset',3,4,'2025-03-01','2025-03-10','high','completed',100),
(2,1,4,3,'sub_task','Implement Product Catalog','Build product listing and detail pages',3,4,'2025-03-11','2025-03-25','high','in_progress',60),
(3,1,4,3,'sub_task','Shopping Cart Implementation','Build add to cart, checkout flow',3,5,'2025-03-26','2025-04-10','high','open',0),
(4,1,5,3,'sub_task','User API Development','REST API for user management',3,4,'2025-03-01','2025-03-15','high','completed',100),
(5,1,6,4,'sub_task','Test Login Module','Write and execute test cases for login',3,6,'2025-03-11','2025-03-20','high','completed',100),
(6,1,1,1,'sub_task','Document Functional Requirements','Upload and tag requirements from BRD',3,7,'2025-01-10','2025-01-15','high','completed',100);

-- Sample Requirements
INSERT INTO `requirements` (`id`,`project_id`,`document_id`,`req_id`,`title`,`description`,`req_type`,`priority`,`status`,`version`,`created_by`) VALUES
(1,1,NULL,'REQ-001','User Authentication','System shall support user login with email/password and OAuth','functional','critical','approved','1.0',7),
(2,1,NULL,'REQ-002','Product Catalog Management','System shall allow admin to manage product catalog','functional','high','approved','1.0',7),
(3,1,NULL,'REQ-003','Shopping Cart','Users shall be able to add/remove items from cart','functional','high','under_review','1.0',7),
(4,1,NULL,'REQ-004','Payment Gateway Integration','System shall integrate with Stripe for payment processing','functional','critical','draft','1.0',7),
(5,1,NULL,'REQ-005','Performance Requirements','Page load time shall not exceed 2 seconds','non_functional','high','draft','1.0',7);

-- Sample Test Cases
INSERT INTO `test_cases` (`id`,`project_id`,`req_id`,`tc_id`,`title`,`tc_type`,`priority`,`status`,`created_by`) VALUES
(1,1,1,'TC-001','Verify Login with Valid Credentials','functional','high','approved',6),
(2,1,1,'TC-002','Verify Login with Invalid Password','functional','high','approved',6),
(3,1,2,'TC-003','Verify Product Listing Page','functional','medium','active',6),
(4,1,3,'TC-004','Verify Add to Cart Functionality','functional','high','draft',6);

-- Sample Defects
INSERT INTO `defects` (`id`,`project_id`,`tc_id`,`defect_id`,`title`,`description`,`severity`,`priority`,`status`,`reported_by`,`assigned_to`) VALUES
(1,1,1,'DEF-001','Login button not responsive on mobile','The login button doesnt respond to click on iOS Safari','major','high','open',6,4),
(2,1,3,'DEF-002','Product images not loading','Product thumbnail images return 404 error','critical','critical','in_progress',6,5);

-- User Manual Sections
INSERT INTO `user_manual_sections` (`title`,`slug`,`content`,`sort_order`) VALUES
('Getting Started','/getting-started','<h2>Welcome to ProFlow</h2><p>ProFlow is a comprehensive project management system designed for SDLC workflows.</p><h3>Quick Start</h3><ol><li>Login with your credentials</li><li>Select your project</li><li>Navigate to your role-based dashboard</li></ol>',1),
('User Roles','/user-roles','<h2>User Roles in ProFlow</h2><p>ProFlow supports multiple roles with specific access levels...</p>',2),
('Task Management','/task-management','<h2>Task Management</h2><p>Learn how to create, assign and track tasks...</p>',3),
('Requirements','/requirements','<h2>Requirements Module</h2><p>Manage requirements from gathering to baseline...</p>',4),
('Development','/development','<h2>Development Module</h2><p>Track development tasks, branches and code commits...</p>',5);

SET FOREIGN_KEY_CHECKS = 1;
