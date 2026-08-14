<?php
namespace app\modules\maintenance\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use app\models\MaintenanceRecord;
use app\models\User;
use app\helpers\AuditHelper;

class DefaultController extends Controller
{
    public $layout = '@app/views/layouts/main';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $query = MaintenanceRecord::find()->where(['project_id' => $project->id]);

        if (!$user->isManagerOrAbove()) {
            $query->andWhere(['assigned_to' => $user->id]);
        }

        $status = Yii::$app->request->get('status');
        $type = Yii::$app->request->get('type');
        $severity = Yii::$app->request->get('severity');
        $priority = Yii::$app->request->get('priority');
        $search = Yii::$app->request->get('search');

        if ($status)   $query->andWhere(['status' => $status]);
        if ($type)     $query->andWhere(['maintenance_type' => $type]);
        if ($severity) $query->andWhere(['severity' => $severity]);
        if ($priority) $query->andWhere(['priority' => $priority]);
        if ($search)   $query->andWhere(['or', ['like', 'title', $search], ['like', 'description', $search]]);

        $query->with(['reportedBy','assignedTo','task'])->orderBy(['created_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);

        $stats = Yii::$app->db->createCommand('
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status IN (\'reported\',\'under_investigation\',\'in_progress\',\'testing\') THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = \'resolved\' THEN 1 ELSE 0 END) as resolved,
                SUM(CASE WHEN severity = \'critical\' OR severity = \'blocker\' THEN 1 ELSE 0 END) as critical_count
            FROM maintenance_records WHERE project_id = :pid
        ', [':pid' => $project->id])->queryOne();

        return $this->render('index', compact('dataProvider','project','user','stats','status','type','severity','priority','search'));
    }

    public function actionView($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = MaintenanceRecord::find()->where(['id' => $id, 'project_id' => $project->id])->with(['reportedBy','assignedTo','verifiedBy','task'])->one();
        if (!$model) throw new \yii\web\NotFoundHttpException('Record not found.');

        return $this->render('view', compact('model','project'));
    }

    public function actionCreate()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = new MaintenanceRecord();
        $model->project_id = $project->id;
        $model->reported_by = $user->id;
        $model->created_by = $user->id;

        // Pre-populate from task context
        $taskId = Yii::$app->request->get('task_id');
        if ($taskId) {
            $task = \app\models\Task::findOne($taskId);
            if ($task && $task->project_id == $project->id) {
                $model->task_id = $task->id;
                $model->affected_module = $task->title;
            }
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            AuditHelper::log('maintenance', 'create', 'maintenance_record', $model->id, 'Reported maintenance: ' . $model->title);
            Yii::$app->session->setFlash('success', 'Maintenance record created.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $members = $this->getProjectMembers($project->id);
        return $this->render('create', compact('model','project','members'));
    }

    public function actionUpdate($id)
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = MaintenanceRecord::findOne(['id' => $id, 'project_id' => $project->id]);
        if (!$model) throw new \yii\web\NotFoundHttpException('Record not found.');

        if ($model->status === 'closed') {
            Yii::$app->session->setFlash('error', 'Closed records cannot be edited.');
            return $this->redirect(['view', 'id' => $id]);
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            AuditHelper::log('maintenance', 'update', 'maintenance_record', $model->id, 'Updated maintenance: ' . $model->title);
            Yii::$app->session->setFlash('success', 'Maintenance record updated.');
            return $this->redirect(['view', 'id' => $id]);
        }

        $members = $this->getProjectMembers($project->id);
        return $this->render('update', compact('model','project','members'));
    }

    public function actionUpdateStatus($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = MaintenanceRecord::findOne(['id' => $id, 'project_id' => $project->id]);
        if (!$model) throw new \yii\web\NotFoundHttpException('Record not found.');

        $status = Yii::$app->request->post('status');
        $validStatuses = ['reported','under_investigation','in_progress','testing','resolved','verified','closed'];
        if ($status && in_array($status, $validStatuses)) {
            $oldStatus = $model->status;
            $model->status = $status;
            if ($status === 'resolved') {
                $model->resolution_date = date('Y-m-d');
                $model->verified_by = Yii::$app->user->id;
            }
            if ($status === 'closed') {
                $model->verified_date = date('Y-m-d');
            }
            if ($model->save(false)) {
                AuditHelper::log('maintenance', 'status_change', 'maintenance_record', $model->id, "Maintenance status: {$oldStatus} → {$status}");
            }
        }

        if (Yii::$app->request->isAjax) {
            return $this->asJson(['success' => true]);
        }
        return $this->redirect(['view', 'id' => $id]);
    }

    public function actionResolve($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = MaintenanceRecord::findOne(['id' => $id, 'project_id' => $project->id]);
        if (!$model) throw new \yii\web\NotFoundHttpException('Record not found.');

        $model->scenario = 'resolve';
        $post = Yii::$app->request->post();
        if ($post) {
            $model->root_cause = $post['root_cause'] ?? '';
            $model->resolution = $post['resolution'] ?? '';
            $model->status = 'resolved';
            $model->resolution_date = date('Y-m-d');
            $model->verified_by = Yii::$app->user->id;
            if ($model->save(false)) {
                AuditHelper::log('maintenance', 'resolve', 'maintenance_record', $model->id, 'Resolved maintenance: ' . $model->title);
                Yii::$app->session->setFlash('success', 'Maintenance record resolved.');
                return $this->redirect(['view', 'id' => $id]);
            }
        }

        $members = $this->getProjectMembers($project->id);
        return $this->render('resolve', compact('model','project','members'));
    }

    public function actionDelete($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user->isManagerOrAbove()) {
            Yii::$app->session->setFlash('error', 'Permission denied.');
            return $this->redirect(['index']);
        }

        $model = MaintenanceRecord::findOne($id);
        if ($model) {
            AuditHelper::log('maintenance', 'delete', 'maintenance_record', $model->id, 'Deleted maintenance: ' . $model->title);
            $model->delete();
            Yii::$app->session->setFlash('success', 'Maintenance record deleted.');
        }
        return $this->redirect(['index']);
    }

    public function actionReport()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $typeDetails = Yii::$app->db->createCommand('
            SELECT maintenance_type,
                   COUNT(*) as total,
                   SUM(CASE WHEN status = \'closed\' THEN 1 ELSE 0 END) as closed,
                   SUM(CASE WHEN status = \'resolved\' THEN 1 ELSE 0 END) as resolved,
                   SUM(CASE WHEN status IN (\'reported\',\'under_investigation\',\'in_progress\',\'testing\') THEN 1 ELSE 0 END) as open,
                   AVG(CASE WHEN resolution_date IS NOT NULL THEN DATEDIFF(resolution_date, created_at) ELSE NULL END) as avg_resolution_days
            FROM maintenance_records
            WHERE project_id = :pid
            GROUP BY maintenance_type
        ', [':pid' => $project->id])->queryAll();

        $severityStats = Yii::$app->db->createCommand('
            SELECT severity, COUNT(*) as cnt
            FROM maintenance_records WHERE project_id = :pid
            GROUP BY severity ORDER BY FIELD(severity,\'blocker\',\'critical\',\'major\',\'minor\')
        ', [':pid' => $project->id])->queryAll();

        $statusStats = Yii::$app->db->createCommand('
            SELECT status, COUNT(*) as cnt
            FROM maintenance_records WHERE project_id = :pid
            GROUP BY status ORDER BY cnt DESC
        ', [':pid' => $project->id])->queryAll();

        $monthly = Yii::$app->db->createCommand('
            SELECT DATE_FORMAT(created_at, \'%Y-%m\') as month,
                   COUNT(*) as cnt,
                   SUM(CASE WHEN status = \'closed\' THEN 1 ELSE 0 END) as closed
            FROM maintenance_records WHERE project_id = :pid
            GROUP BY DATE_FORMAT(created_at, \'%Y-%m\') ORDER BY month DESC LIMIT 12
        ', [':pid' => $project->id])->queryAll();

        $recent = MaintenanceRecord::find()
            ->where(['project_id' => $project->id])
            ->with(['assignedTo'])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(20)
            ->all();

        return $this->render('report', compact('project','typeDetails','severityStats','statusStats','monthly','recent'));
    }

    private function getProjectMembers($projectId)
    {
        return Yii::$app->db->createCommand('
            SELECT u.id, u.full_name, r.label as role_label
            FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            JOIN roles r ON r.id = u.role_id
            WHERE pm.project_id = :pid AND pm.is_active = 1 AND u.status = 1
            ORDER BY u.full_name
        ', [':pid' => $projectId])->queryAll();
    }
}
