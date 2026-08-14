<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use app\models\Notification;

class NotificationController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
        ];
    }

    public function actionRead($id)
    {
        $notif = Notification::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        if ($notif) {
            $notif->is_read = 1;
            $notif->save(false);
        }
        return $this->asJson(['success' => true]);
    }

    public function actionMarkAllRead()
    {
        Notification::updateAll(['is_read' => 1], ['user_id' => Yii::$app->user->id, 'is_read' => 0]);
        return $this->asJson(['success' => true]);
    }
}
