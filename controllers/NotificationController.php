<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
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

    /**
     * Full notification page — paginated, read/unread filter.
     */
    public function actionIndex()
    {
        $query = Notification::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->orderBy(['created_at' => SORT_DESC]);

        $filter = Yii::$app->request->get('filter');
        if ($filter === 'unread') {
            $query->andWhere(['is_read' => 0]);
        } elseif ($filter === 'read') {
            $query->andWhere(['is_read' => 1]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', compact('dataProvider', 'filter'));
    }

    /**
     * Mark one notification read. Returns its action URL so the UI can
     * navigate to the record that needs attention (spec §11).
     */
    public function actionRead($id)
    {
        $notif = Notification::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        $actionUrl = null;
        if ($notif) {
            $notif->is_read = 1;
            if (!$notif->read_at) {
                $notif->read_at = new \yii\db\Expression('NOW()');
            }
            $notif->save(false);
            $actionUrl = $notif->action_url;
        }
        return $this->asJson(['success' => true, 'action_url' => $actionUrl]);
    }

    public function actionUnread($id)
    {
        $notif = Notification::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        if ($notif) {
            $notif->is_read = 0;
            $notif->read_at = null;
            $notif->save(false);
        }
        return $this->asJson(['success' => true]);
    }

    public function actionMarkAllRead()
    {
        Notification::updateAll(
            ['is_read' => 1, 'read_at' => new \yii\db\Expression('NOW()')],
            ['user_id' => Yii::$app->user->id, 'is_read' => 0]
        );
        return $this->asJson(['success' => true]);
    }

    /**
     * Lightweight unread count for the bell badge poller.
     */
    public function actionUnreadCount()
    {
        return $this->asJson([
            'success' => true,
            'count'   => (int)Notification::getUnreadCount(Yii::$app->user->id),
        ]);
    }
}
