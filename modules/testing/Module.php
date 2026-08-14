<?php
namespace app\modules\testing;

use Yii;

class Module extends \yii\base\Module
{
    public $controllerNamespace = 'app\modules\testing\controllers';

    public function init()
    {
        parent::init();
        $db = Yii::$app->db;

        // Workflow alignment columns (idempotent, self-heals if migration already ran)

        // test_executions.failure_cause — failure analysis before defect creation
        try {
            $db->createCommand('ALTER TABLE `test_executions` ADD COLUMN `failure_cause` VARCHAR(50) DEFAULT NULL AFTER `evidence_count`')->execute();
        } catch (\Exception $e) {}

        // test_runs.review_notes + closed_at — run closure review
        try {
            $db->createCommand('ALTER TABLE `test_runs` ADD COLUMN `review_notes` TEXT DEFAULT NULL AFTER `not_run`')->execute();
        } catch (\Exception $e) {}
        try {
            $db->createCommand('ALTER TABLE `test_runs` ADD COLUMN `closed_at` TIMESTAMP NULL DEFAULT NULL AFTER `completed_at`')->execute();
        } catch (\Exception $e) {}

        // ENUM extensions — guarded by COLUMN_TYPE check to avoid table rewrites
        try {
            $type = $db->createCommand("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'test_plans' AND COLUMN_NAME = 'status'")->queryScalar();
            if ($type && strpos($type, 'approved') === false) {
                $db->createCommand("ALTER TABLE `test_plans` MODIFY COLUMN `status` ENUM('draft','approved','active','completed','archived') DEFAULT 'draft'")->execute();
            }
        } catch (\Exception $e) {}
        try {
            $type = $db->createCommand("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'test_runs' AND COLUMN_NAME = 'status'")->queryScalar();
            if ($type && strpos($type, 'closed') === false) {
                $db->createCommand("ALTER TABLE `test_runs` MODIFY COLUMN `status` ENUM('draft','planned','in_progress','completed','closed','cancelled') DEFAULT 'draft'")->execute();
            }
        } catch (\Exception $e) {}

        // Automation architecture (Phase 2) — tool registry ENUM + mapping/job tables
        try {
            $type = $db->createCommand("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tool_integrations' AND COLUMN_NAME = 'tool_type'")->queryScalar();
            if ($type && strpos($type, 'playwright') === false) {
                $db->createCommand("ALTER TABLE `tool_integrations` MODIFY COLUMN `tool_type` ENUM('jira','gitlab','github','onlyoffice','drawio','mpp','slack','teams','ldap','playwright','selenium','cypress','postman','jmeter','zap') NOT NULL")->execute();
            }
        } catch (\Exception $e) {}

        try {
            $db->createCommand('CREATE TABLE IF NOT EXISTS `automation_mappings` (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                `project_id` int(11) unsigned NOT NULL,
                `tc_id` int(11) unsigned NOT NULL,
                `tool_type` varchar(50) NOT NULL,
                `test_file` varchar(500) DEFAULT NULL,
                `test_identifier` varchar(255) DEFAULT NULL,
                `config` text DEFAULT NULL,
                `is_active` tinyint(1) DEFAULT 1,
                `created_by` int(11) unsigned DEFAULT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_tc_tool` (`tc_id`,`tool_type`),
                KEY `idx_project` (`project_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        } catch (\Exception $e) {}

        try {
            $db->createCommand('CREATE TABLE IF NOT EXISTS `automation_jobs` (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                `project_id` int(11) unsigned NOT NULL,
                `test_run_id` int(11) unsigned DEFAULT NULL,
                `tool_type` varchar(50) NOT NULL,
                `status` enum(\'queued\',\'running\',\'completed\',\'failed\',\'cancelled\') DEFAULT \'queued\',
                `total` int(11) DEFAULT 0,
                `passed` int(11) DEFAULT 0,
                `failed` int(11) DEFAULT 0,
                `skipped` int(11) DEFAULT 0,
                `payload` text,
                `result_summary` text,
                `log` text,
                `error` text,
                `queued_by` int(11) unsigned DEFAULT NULL,
                `queued_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                `started_at` timestamp NULL DEFAULT NULL,
                `finished_at` timestamp NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_project` (`project_id`),
                KEY `idx_run` (`test_run_id`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        } catch (\Exception $e) {}
    }
}
