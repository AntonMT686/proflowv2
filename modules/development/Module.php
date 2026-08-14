<?php
namespace app\modules\development;

use Yii;

class Module extends \yii\base\Module
{
    public $controllerNamespace = 'app\modules\development\controllers';

    public function init()
    {
        parent::init();
        $db = Yii::$app->db;

        try {
            $db->createCommand('CREATE TABLE IF NOT EXISTS `dev_file_versions` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `dev_task_id` INT UNSIGNED NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `file_path` VARCHAR(500) NOT NULL,
                `version` INT UNSIGNED DEFAULT 1,
                `content_hash` VARCHAR(64) DEFAULT NULL,
                `content_diff` LONGTEXT DEFAULT NULL COMMENT "Unified diff text",
                `added_lines` INT DEFAULT 0,
                `deleted_lines` INT DEFAULT 0,
                `commit_hash` VARCHAR(100) DEFAULT NULL,
                `commit_message` TEXT DEFAULT NULL,
                `created_by` INT UNSIGNED DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_dev_task` (`dev_task_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        } catch (\Exception $e) {}

        // Workflow enhancement (sql/development_enhancement_migration.sql) — idempotent self-heal

        // dev_tasks.status ENUM extension (guarded to avoid table rewrites)
        try {
            $type = $db->createCommand("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'dev_tasks' AND COLUMN_NAME = 'status'")->queryScalar();
            if ($type && strpos($type, 'changes_requested') === false) {
                $db->createCommand("ALTER TABLE `dev_tasks` MODIFY COLUMN `status` ENUM('open','in_progress','code_review','changes_requested','approved','merged','testing','completed','rejected') DEFAULT 'open'")->execute();
            }
        } catch (\Exception $e) {}

        // git_config.branch_prefix — branch naming strategy per repository
        try {
            $db->createCommand("ALTER TABLE `git_config` ADD COLUMN `branch_prefix` VARCHAR(50) DEFAULT 'feature/' AFTER `default_branch`")->execute();
        } catch (\Exception $e) {}

        // dev_commits — commit history per dev task (written by node git service / UI)
        try {
            $db->createCommand('CREATE TABLE IF NOT EXISTS `dev_commits` (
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
                INDEX `idx_task` (`dev_task_id`),
                INDEX `idx_project` (`project_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        } catch (\Exception $e) {}

        // dev_pull_requests — PR/MR tracking per dev task
        try {
            $db->createCommand('CREATE TABLE IF NOT EXISTS `dev_pull_requests` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `project_id` INT UNSIGNED NOT NULL,
                `dev_task_id` INT UNSIGNED NOT NULL,
                `provider` VARCHAR(30),
                `pr_number` VARCHAR(50),
                `pr_url` VARCHAR(500),
                `source_branch` VARCHAR(191),
                `target_branch` VARCHAR(191),
                `title` VARCHAR(500),
                `status` ENUM(\'open\',\'merged\',\'closed\') DEFAULT \'open\',
                `created_by` INT UNSIGNED,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `merged_at` TIMESTAMP NULL,
                INDEX `idx_task` (`dev_task_id`),
                INDEX `idx_project` (`project_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        } catch (\Exception $e) {}

        // Default workflow transitions — seed only when the group is empty
        try {
            $count = (int)$db->createCommand("SELECT COUNT(*) FROM `master_config` WHERE config_group = 'dev_workflow'")->queryScalar();
            if ($count === 0) {
                $seeds = [
                    ['open__in_progress', '{"from":"open","to":"in_progress","roles":["admin","pm","tl","developer"],"label":"Start Development","completion":10}', 'Start Development', 1],
                    ['in_progress__code_review', '{"from":"in_progress","to":"code_review","roles":["admin","pm","tl","developer"],"label":"Submit for Review","completion":50}', 'Submit for Review', 2],
                    ['code_review__changes_requested', '{"from":"code_review","to":"changes_requested","roles":["admin","pm","tl"],"label":"Request Changes","completion":30}', 'Request Changes', 3],
                    ['changes_requested__in_progress', '{"from":"changes_requested","to":"in_progress","roles":["admin","pm","tl","developer"],"label":"Resume Development","completion":30}', 'Resume Development', 4],
                    ['code_review__approved', '{"from":"code_review","to":"approved","roles":["admin","pm","tl"],"label":"Approve (TL)","completion":70}', 'Approve (TL)', 5],
                    ['approved__merged', '{"from":"approved","to":"merged","roles":["admin","pm","tl","developer"],"label":"Mark Merged","completion":85}', 'Mark Merged', 6],
                    ['merged__testing', '{"from":"merged","to":"testing","roles":["admin","pm","tl","tester"],"label":"Ready for Testing","completion":90}', 'Ready for Testing', 7],
                    ['testing__completed', '{"from":"testing","to":"completed","roles":["admin","pm","tl","tester"],"label":"Complete","completion":100}', 'Complete', 8],
                    ['in_progress__testing', '{"from":"in_progress","to":"testing","roles":["admin","pm","tl","developer"],"label":"Send to Testing (legacy)","completion":90}', 'Send to Testing (legacy)', 9],
                    ['code_review__testing', '{"from":"code_review","to":"testing","roles":["admin","pm","tl"],"label":"Approve to Testing (legacy)","completion":90}', 'Approve to Testing (legacy)', 10],
                    ['open__rejected', '{"from":"open","to":"rejected","roles":["admin","pm","tl"],"label":"Reject","completion":0}', 'Reject', 11],
                    ['in_progress__rejected', '{"from":"in_progress","to":"rejected","roles":["admin","pm","tl"],"label":"Reject","completion":0}', 'Reject', 12],
                ];
                foreach ($seeds as $s) {
                    $db->createCommand()->insert('master_config', [
                        'config_group' => 'dev_workflow', 'config_key' => $s[0],
                        'config_value' => $s[1], 'label' => $s[2],
                        'sort_order' => $s[3], 'is_active' => 1,
                    ])->execute();
                }
            }
        } catch (\Exception $e) {}
    }
}
