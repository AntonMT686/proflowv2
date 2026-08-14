<?php
namespace app\modules\admin;

use Yii;

class Module extends \yii\base\Module
{
    public $controllerNamespace = 'app\modules\admin\controllers';

    public function init()
    {
        parent::init();
        Yii::$app->db->createCommand("CREATE TABLE IF NOT EXISTS `user_manuals` (
          `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          `project_id` INT UNSIGNED NOT NULL,
          `module` VARCHAR(50) NOT NULL DEFAULT 'general',
          `title` VARCHAR(255) NOT NULL,
          `description` TEXT,
          `file_name` VARCHAR(255) NOT NULL,
          `file_path` VARCHAR(500) NOT NULL,
          `file_type` VARCHAR(50) NOT NULL,
          `file_size` INT UNSIGNED DEFAULT 0,
          `version` VARCHAR(20) DEFAULT '1.0',
          `is_active` TINYINT(1) DEFAULT 1,
          `allow_download` TINYINT(1) DEFAULT 1,
          `uploaded_by` INT UNSIGNED NOT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`),
          FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")->execute();
    }
}
