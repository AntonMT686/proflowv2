<?php
namespace app\modules\deployment;

use Yii;

class Module extends \yii\base\Module
{
    public $controllerNamespace = 'app\modules\deployment\controllers';

    public function init()
    {
        parent::init();
        $db = Yii::$app->db;

        // Legacy: task_id column (upgrade from earlier schema)
        try {
            $db->createCommand('ALTER TABLE `deployments` ADD COLUMN `task_id` int(11) DEFAULT NULL AFTER `deployed_by`, ADD KEY `idx_dep_task` (`task_id`)')->execute();
        } catch (\Exception $e) {}

        // Workflow columns (idempotent)
        $alters = [
            "ALTER TABLE `deployments` ADD COLUMN `requested_by` INT UNSIGNED DEFAULT NULL AFTER `deployed_by`",
            "ALTER TABLE `deployments` ADD COLUMN `approved_by` INT UNSIGNED DEFAULT NULL AFTER `requested_by`, ADD COLUMN `approved_at` TIMESTAMP NULL DEFAULT NULL AFTER `approved_by`, ADD COLUMN `rejection_reason` TEXT DEFAULT NULL AFTER `approved_at`",
            "ALTER TABLE `deployments` ADD COLUMN `scheduled_at` TIMESTAMP NULL DEFAULT NULL AFTER `deployed_at`, ADD COLUMN `started_at` TIMESTAMP NULL DEFAULT NULL AFTER `scheduled_at`, ADD COLUMN `completed_at` TIMESTAMP NULL DEFAULT NULL AFTER `started_at`",
            "ALTER TABLE `deployments` ADD COLUMN `failure_reason` TEXT DEFAULT NULL AFTER `rollback_version`, ADD COLUMN `retry_of` INT UNSIGNED DEFAULT NULL AFTER `failure_reason`, ADD COLUMN `rollback_of` INT UNSIGNED DEFAULT NULL AFTER `retry_of`, ADD COLUMN `job_id` INT UNSIGNED DEFAULT NULL AFTER `rollback_of`",
            "ALTER TABLE `deployment_configs` ADD COLUMN `requires_approval` TINYINT(1) DEFAULT 0 AFTER `is_active`, ADD COLUMN `require_testing_gate` TINYINT(1) DEFAULT 0 AFTER `requires_approval`, ADD COLUMN `health_check_url` VARCHAR(500) DEFAULT NULL AFTER `require_testing_gate`, ADD COLUMN `tool_type` VARCHAR(50) DEFAULT 'deploy_script' AFTER `health_check_url`, ADD COLUMN `tool_config` TEXT DEFAULT NULL AFTER `tool_type`",
        ];
        foreach ($alters as $sql) {
            try { $db->createCommand($sql)->execute(); } catch (\Exception $e) {}
        }

        // Workflow statuses (guarded by COLUMN_TYPE check)
        try {
            $type = $db->createCommand("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deployments' AND COLUMN_NAME = 'status'")->queryScalar();
            if ($type && strpos($type, 'awaiting_approval') === false) {
                $db->createCommand("ALTER TABLE `deployments` MODIFY COLUMN `status` ENUM('planned','awaiting_approval','approved','rejected','deploying','in_progress','deployed','failed','rolled_back','cancelled') DEFAULT 'planned'")->execute();
            }
        } catch (\Exception $e) {}

        // Deployment tool types in registry (guarded)
        try {
            $type = $db->createCommand("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tool_integrations' AND COLUMN_NAME = 'tool_type'")->queryScalar();
            if ($type && strpos($type, 'deploy_script') === false) {
                $db->createCommand("ALTER TABLE `tool_integrations` MODIFY COLUMN `tool_type` ENUM('jira','gitlab','github','onlyoffice','drawio','mpp','slack','teams','ldap','playwright','selenium','cypress','postman','jmeter','zap','deploy_script','jenkins','github_actions','gitlab_ci','docker','kubernetes','ansible') NOT NULL")->execute();
            }
        } catch (\Exception $e) {}

        // Async execution queue
        try {
            $db->createCommand('CREATE TABLE IF NOT EXISTS `deployment_jobs` (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                `project_id` int(11) unsigned NOT NULL,
                `deployment_id` int(11) unsigned NOT NULL,
                `tool_type` varchar(50) NOT NULL DEFAULT \'deploy_script\',
                `status` enum(\'queued\',\'running\',\'completed\',\'failed\',\'cancelled\') DEFAULT \'queued\',
                `payload` text,
                `log` text,
                `error` text,
                `queued_by` int(11) unsigned DEFAULT NULL,
                `queued_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                `started_at` timestamp NULL DEFAULT NULL,
                `finished_at` timestamp NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_project` (`project_id`),
                KEY `idx_deployment` (`deployment_id`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        } catch (\Exception $e) {}
    }
}
