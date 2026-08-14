<?php
namespace app\modules\maintenance;

use Yii;

class Module extends \yii\base\Module
{
    public $controllerNamespace = 'app\modules\maintenance\controllers';

    public function init()
    {
        parent::init();
        try {
            Yii::$app->db->createCommand('CREATE TABLE IF NOT EXISTS `maintenance_records` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `project_id` int(11) NOT NULL,
                `title` varchar(500) NOT NULL,
                `description` text,
                `maintenance_type` enum(\'bug_fix\',\'update\',\'performance\',\'adaptation\') NOT NULL DEFAULT \'bug_fix\',
                `priority` enum(\'low\',\'medium\',\'high\',\'critical\') NOT NULL DEFAULT \'medium\',
                `severity` enum(\'minor\',\'major\',\'critical\',\'blocker\') NOT NULL DEFAULT \'minor\',
                `status` enum(\'reported\',\'under_investigation\',\'in_progress\',\'testing\',\'resolved\',\'verified\',\'closed\') NOT NULL DEFAULT \'reported\',
                `reported_by` int(11) DEFAULT NULL,
                `assigned_to` int(11) DEFAULT NULL,
                `root_cause` text,
                `resolution` text,
                `resolution_date` date DEFAULT NULL,
                `verified_by` int(11) DEFAULT NULL,
                `verified_date` date DEFAULT NULL,
                `task_id` int(11) DEFAULT NULL,
                `affected_module` varchar(100) DEFAULT NULL,
                `related_entity_type` varchar(50) DEFAULT NULL,
                `related_entity_id` int(11) DEFAULT NULL,
                `created_at` datetime DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                `created_by` int(11) DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_mr_project` (`project_id`),
                KEY `idx_mr_status` (`status`),
                KEY `idx_mr_type` (`maintenance_type`),
                KEY `idx_mr_assigned` (`assigned_to`),
                KEY `idx_mr_task` (`task_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        } catch (\Exception $e) {}

        // Add task_id column if missing on existing tables
        try {
            Yii::$app->db->createCommand('ALTER TABLE `maintenance_records` ADD COLUMN `task_id` int(11) DEFAULT NULL AFTER `assigned_to`, ADD KEY `idx_mr_task` (`task_id`)')->execute();
        } catch (\Exception $e) {}
    }
}
