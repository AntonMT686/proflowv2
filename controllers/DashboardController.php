<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use app\models\Project;
use app\models\Task;
use app\models\Requirement;
use app\models\DevTask;
use app\models\TestCase;
use app\models\Defect;
use app\models\Deployment;
use app\models\Notification;
use app\models\User;

/**
 * DashboardController - Role-Based Dashboard
 */
class DashboardController extends Controller
{
    public $layout = 'main';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$project && !$user->isAdmin() && !$user->isGuest()) {
            return $this->redirect(['site/select-project']);
        }

        switch ($user->role_id) {
            case User::ROLE_ADMIN:
                return $this->actionAdmin();
            case User::ROLE_PM:
                return $this->actionPM($project);
            case User::ROLE_TL:
                return $this->actionTL($project);
            case User::ROLE_GUEST:
                return $this->actionGuest();
            default:
                return $this->actionTeamMember($project, $user);
        }
    }

    private function actionAdmin()
    {
        $stats = [
            'total_users'    => User::find()->where(['status' => 1])->count(),
            'total_projects' => Project::find()->where(['status' => 'active'])->count(),
            'active_tasks'   => Task::find()->where(['status' => 'in_progress'])->count(),
            'open_defects'   => Defect::find()->where(['status' => 'open'])->count(),
        ];

        $recentUsers    = User::find()->orderBy(['created_at' => SORT_DESC])->limit(5)->all();
        $activeProjects = Project::find()->where(['status' => 'active'])->limit(5)->all();
        $activityLogs   = $this->getRecentActivity();

        // Projects progress chart data
        $projectChartData = $this->getProjectProgressData();

        return $this->render('admin', compact('stats','recentUsers','activeProjects','activityLogs','projectChartData'));
    }

    private function actionPM($project)
    {
        if (!$project) {
            return $this->render('no-project');
        }

        $stats = [
            'total_tasks'     => Task::find()->where(['project_id' => $project->id])->count(),
            'completed_tasks' => Task::find()->where(['project_id' => $project->id, 'status' => 'completed'])->count(),
            'in_progress_tasks'=> Task::find()->where(['project_id' => $project->id, 'status' => 'in_progress'])->count(),
            'open_tasks'      => Task::find()->where(['project_id' => $project->id, 'status' => 'open'])->count(),
            'overdue_tasks'   => Task::find()->where(['project_id' => $project->id])
                ->andWhere(['<', 'due_date', date('Y-m-d')])
                ->andWhere(['not in', 'status', ['completed','cancelled']])->count(),
            'total_req'       => Requirement::find()->where(['project_id' => $project->id])->count(),
            'approved_req'    => Requirement::find()->where(['project_id' => $project->id, 'status' => 'approved'])->count(),
            'total_defects'   => Defect::find()->where(['project_id' => $project->id])->count(),
            'open_defects'    => Defect::find()->where(['project_id' => $project->id, 'status' => 'open'])->count(),
            'team_members'    => \app\models\ProjectMember::find()->where(['project_id' => $project->id, 'is_active' => 1])->count(),
        ];

        $recentTasks    = Task::find()->where(['project_id' => $project->id])->orderBy(['updated_at' => SORT_DESC])->limit(5)->with(['assignedTo','phase'])->all();
        $tasksByPhase   = $this->getTasksByPhase($project->id);
        $taskProgress   = $this->getTaskProgressData($project->id);
        $teamWorkload   = $this->getTeamWorkload($project->id);
        $moduleProgress = $this->getModuleProgress($project->id);

        return $this->render('pm', compact('project','stats','recentTasks','tasksByPhase','taskProgress','teamWorkload','moduleProgress'));
    }

    private function actionTL($project)
    {
        if (!$project) return $this->render('no-project');

        $user = Yii::$app->user->identity;

        $stats = [
            'my_tasks'        => Task::find()->where(['project_id' => $project->id, 'assigned_to' => $user->id])->count(),
            'team_tasks'      => Task::find()->where(['project_id' => $project->id, 'assigned_by' => $user->id])->count(),
            'pending_review'  => Task::find()->where(['project_id' => $project->id, 'status' => 'review'])->count(),
            'open_defects'    => Defect::find()->where(['project_id' => $project->id, 'status' => 'open'])->count(),
        ];

        $myTasks      = Task::find()->where(['project_id' => $project->id, 'assigned_to' => $user->id])->limit(5)->with(['phase'])->all();
        $teamTasks    = Task::find()->where(['project_id' => $project->id, 'assigned_by' => $user->id])->orderBy(['due_date' => SORT_ASC])->limit(10)->with(['assignedTo','phase'])->all();

        return $this->render('tl', compact('project','stats','myTasks','teamTasks'));
    }

    private function actionTeamMember($project, $user)
    {
        if (!$project) return $this->render('no-project');

        $stats = [
            'my_tasks'       => Task::find()->where(['project_id' => $project->id, 'assigned_to' => $user->id])
                ->andWhere(['not in', 'status', ['completed','cancelled']])->count(),
            'in_progress'    => Task::find()->where(['project_id' => $project->id, 'assigned_to' => $user->id, 'status' => 'in_progress'])->count(),
            'completed_today'=> Task::find()->where(['project_id' => $project->id, 'assigned_to' => $user->id, 'status' => 'completed'])
                ->andWhere(['>=', 'updated_at', date('Y-m-d')])->count(),
            'overdue'        => Task::find()->where(['project_id' => $project->id, 'assigned_to' => $user->id])
                ->andWhere(['<', 'due_date', date('Y-m-d')])
                ->andWhere(['not in', 'status', ['completed','cancelled']])->count(),
        ];

        $myTasks = Task::find()
            ->where(['project_id' => $project->id, 'assigned_to' => $user->id])
            ->andWhere(['not in', 'status', ['completed','cancelled']])
            ->orderBy(['priority' => SORT_DESC, 'due_date' => SORT_ASC])
            ->limit(10)->with(['phase','assignedBy'])->all();

        $completedTasks = Task::find()
            ->where(['project_id' => $project->id, 'assigned_to' => $user->id, 'status' => 'completed'])
            ->orderBy(['updated_at' => SORT_DESC])->limit(5)->all();

        return $this->render('team-member', compact('project','stats','myTasks','completedTasks','user'));
    }

    public function actionGuest()
    {
        $user = Yii::$app->user->identity;
        $projects = Project::find()->where(['status' => ['planning','active']])->limit(10)->all();
        return $this->render('guest', compact('user','projects'));
    }

    // ---- Chart data helpers ----

    private function getTasksByPhase($projectId)
    {
        return Yii::$app->db->createCommand('
            SELECT sp.name, sp.color, COUNT(t.id) as total,
                   SUM(CASE WHEN t.status="completed" THEN 1 ELSE 0 END) as completed
            FROM sdlc_phases sp
            LEFT JOIN tasks t ON t.phase_id = sp.id AND t.project_id = :pid
            WHERE sp.is_active = 1
            GROUP BY sp.id, sp.name, sp.color
            ORDER BY sp.sort_order
        ', [':pid' => $projectId])->queryAll();
    }

    private function getTaskProgressData($projectId)
    {
        return Yii::$app->db->createCommand('
            SELECT status, COUNT(*) as cnt
            FROM tasks WHERE project_id = :pid
            GROUP BY status
        ', [':pid' => $projectId])->queryAll();
    }

    private function getTeamWorkload($projectId)
    {
        return Yii::$app->db->createCommand('
            SELECT u.full_name, u.id,
                   COUNT(t.id) as total_tasks,
                   SUM(CASE WHEN t.status="in_progress" THEN 1 ELSE 0 END) as in_progress,
                   SUM(CASE WHEN t.status="completed" THEN 1 ELSE 0 END) as completed
            FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            LEFT JOIN tasks t ON t.assigned_to = pm.user_id AND t.project_id = pm.project_id
            WHERE pm.project_id = :pid AND pm.is_active = 1
            GROUP BY u.id, u.full_name
            ORDER BY total_tasks DESC
        ', [':pid' => $projectId])->queryAll();
    }

    private function getModuleProgress($projectId)
    {
        return Yii::$app->db->createCommand('
            SELECT sp.code, sp.name, sp.color, sp.icon,
                   COUNT(t.id) as total_tasks,
                   SUM(CASE WHEN t.status="completed" THEN 1 ELSE 0 END) as completed_tasks,
                   ROUND(AVG(t.progress),1) as avg_progress
            FROM sdlc_phases sp
            LEFT JOIN tasks t ON t.phase_id = sp.id AND t.project_id = :pid
            WHERE sp.is_active = 1 AND sp.code IN ("REQUIREMENT","DESIGN","DEVELOPMENT","TESTING","DEPLOYMENT")
            GROUP BY sp.id, sp.code, sp.name, sp.color, sp.icon
            ORDER BY sp.sort_order
        ', [':pid' => $projectId])->queryAll();
    }

    private function getProjectProgressData()
    {
        return Project::find()->where(['status' => 'active'])->select(['name','progress'])->asArray()->all();
    }

    private function getRecentActivity($limit = 10)
    {
        return Yii::$app->db->createCommand('
            SELECT al.*, u.full_name, u.role_id
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            ORDER BY al.created_at DESC
            LIMIT :lim
        ')->bindValue(':lim', $limit, \PDO::PARAM_INT)->queryAll();
    }
}
