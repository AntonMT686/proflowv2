<?php
namespace app\helpers;

use Yii;

class AuditHelper
{
    public static function log($module, $action, $entityType, $entityId, $description)
    {
        try {
            Yii::$app->db->createCommand()->insert('activity_logs', [
                'user_id'     => Yii::$app->user->id ?? null,
                'project_id'  => Yii::$app->session->get('current_project_id'),
                'module'      => $module,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'description' => $description,
                'ip_address'  => Yii::$app->request->userIP,
                'user_agent'  => substr(Yii::$app->request->userAgent, 0, 500),
                'created_at'  => new \yii\db\Expression('NOW()'),
            ])->execute();
        } catch (\Exception $e) {}
    }
}
