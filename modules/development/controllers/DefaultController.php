<?php
namespace app\modules\development\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use app\models\DevTask;
use app\models\DevFileVersion;
use app\models\DevCommit;
use app\models\DevPullRequest;
use app\models\WorkflowConfig;
use app\models\User;
use app\models\Requirement;
use app\models\DisplayDesign;
use app\models\MasterConfig;
use app\models\Task;
use app\helpers\AuditHelper;
use app\modules\development\components\GitService;

class DefaultController extends Controller
{
    public $layout = '@app/views/layouts/main';

    public function behaviors()
    {
        return ['access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]]];
    }

    public function beforeAction($action)
    {
        $ajaxActions = [
            'update-status', 'save-file-version', 'branch',
            'add-commit', 'add-pr', 'update-pr', 'delete',
            'repo-verify', 'git-sync', 'git-status', 'git-tree', 'git-file',
            'git-diff', 'git-branch', 'git-commit', 'git-push', 'git-log',
            'create-pr', 'merge-pr',
        ];
        if (in_array($action->id, $ajaxActions)) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    private function getProject()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);
        return $project;
    }

    public function actionIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = call_user_func(function() { $p = User::getCurrentProject(); if (!$p) Yii::$app->response->redirect(['/site/select-project'])->send(); return $p; });
        if (!$project) return $this->redirect(['/site/select-project']);

        $query = DevTask::find()->where(['project_id' => $project->id]);

        if ($user->isDeveloper()) {
            $query->andWhere(['assigned_to' => $user->id]);
        }

        $status = Yii::$app->request->get('status');
        $type   = Yii::$app->request->get('dev_type');
        $priority = Yii::$app->request->get('priority');
        $assigned = Yii::$app->request->get('assigned_to');
        $search  = Yii::$app->request->get('search');
        if ($status)   $query->andWhere(['status' => $status]);
        if ($type)     $query->andWhere(['dev_type' => $type]);
        if ($priority) $query->andWhere(['priority' => $priority]);
        if ($assigned) $query->andWhere(['assigned_to' => $assigned]);
        if ($search)   $query->andWhere(['like', 'title', $search]);

        $viewMode = Yii::$app->request->get('view', 'table');

        $dataProvider = new ActiveDataProvider([
            'query' => $query->with(['assignedTo','requirement','createdBy']),
            'pagination' => ['pageSize' => 30],
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        // Stats
        $stats = Yii::$app->db->createCommand('
            SELECT status, COUNT(*) as cnt, SUM(estimated_hours) as est, SUM(actual_hours) as act
            FROM dev_tasks WHERE project_id = :pid GROUP BY status
        ', [':pid' => $project->id])->queryAll();

        $totalReqs = Requirement::find()->where(['project_id' => $project->id])->andWhere(['not in', 'status', ['draft','rejected','deferred']])->count();
        $members = $this->getProjectMembers($project->id);
        $transitions = WorkflowConfig::getTransitions();
        $allStatuses = WorkflowConfig::getAllStatuses();

        return $this->render('index', compact('dataProvider','project','user','stats','members','transitions','viewMode','allStatuses','totalReqs'));
    }

    public function actionKanban()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $tasks = DevTask::find()->where(['project_id' => $project->id])->with(['assignedTo','requirement'])->orderBy(['priority' => SORT_DESC, 'id' => SORT_DESC])->all();
        $grouped = ['open'=>[],'in_progress'=>[],'code_review'=>[],'testing'=>[],'completed'=>[],'rejected'=>[]];
        foreach ($tasks as $t) {
            $s = $t->status ?: 'open';
            if (!isset($grouped[$s])) $grouped[$s] = [];
            $grouped[$s][] = $t;
        }

        return $this->renderPartial('_kanban', compact('grouped','project'));
    }

    public function actionCreate()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = new DevTask();
        $model->project_id = $project->id;
        $model->created_by = $user->id;
        $model->status     = 'open';

        $last = DevTask::find()->where(['project_id' => $project->id])->orderBy(['id' => SORT_DESC])->one();
        $next = $last ? ((int)substr($last->dev_id ?: ('DEV-'.$last->id), 4)) + 1 : 1;
        $model->dev_id = 'DEV-' . str_pad($next, 3, '0', STR_PAD_LEFT);

        // Pre-populate from parent task
        $taskId = Yii::$app->request->get('task_id');
        if ($taskId) {
            $parentTask = Task::findOne($taskId);
            if ($parentTask) {
                $model->task_id = $parentTask->id;
                $model->title = 'Dev: ' . $parentTask->title;
                $model->description = $parentTask->description;
                if ($parentTask->due_date) $model->due_date = $parentTask->due_date;
            }
        }

        if ($model->load(Yii::$app->request->post())) {
            $model->checklist = null;
            try {
                if ($model->save()) {
                    Yii::$app->db->createCommand()->insert('dev_state_history', [
                        'dev_task_id' => $model->id, 'from_status' => null,
                        'to_status' => 'open', 'changed_by' => $user->id,
                        'changed_at' => new \yii\db\Expression('NOW()'),
                    ])->execute();
                    AuditHelper::log('development', 'create', 'dev_task', $model->id, 'Created dev task: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Development task created.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $members  = $this->getProjectMembers($project->id, ['developer','tl']);
        $requirements = Requirement::find()->where(['project_id' => $project->id])->andWhere(['not in', 'status', ['draft','rejected','deferred']])->all();
        $designs = DisplayDesign::find()->where(['project_id' => $project->id, 'status' => 'approved'])->all();
        $tasks = Task::find()->where(['project_id' => $project->id])->orderBy(['title' => SORT_ASC])->all();

        return $this->render('create', compact('model','members','requirements','designs','project','tasks'));
    }

    public function actionView($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $dev = DevTask::find()->where(['id' => $id, 'project_id' => $project->id])
            ->with(['assignedTo','requirement','design','createdBy','fileVersions','task'])->one();
        if (!$dev) { Yii::$app->session->setFlash('error', 'Task not found.'); return $this->redirect(['index']); }

        $history = Yii::$app->db->createCommand(
            'SELECT dsh.*, u.full_name FROM dev_state_history dsh
             LEFT JOIN users u ON u.id = dsh.changed_by WHERE dsh.dev_task_id = :id ORDER BY changed_at ASC',
            [':id' => $id]
        )->queryAll();

        $nextStates = WorkflowConfig::getNextStates($dev->status, Yii::$app->user->identity->getRoleName());
        $completion = WorkflowConfig::getCompletionPercent($dev->status);

        $git = new GitService($project->id);
        $openPr = DevPullRequest::find()->where(['dev_task_id' => $dev->id, 'status' => 'open'])->orderBy(['id' => SORT_DESC])->one();

        return $this->render('view', compact('dev','history','nextStates','completion','project','git','openPr'));
    }

    public function actionUpdate($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = DevTask::findOne($id);
        if (!$model || $model->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Task not found.');
            return $this->redirect(['index']);
        }

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('development', 'update', 'dev_task', $model->id, 'Updated dev task: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Task updated.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $members  = $this->getProjectMembers($project->id, ['developer','tl']);
        $requirements = Requirement::find()->where(['project_id' => $project->id])->andWhere(['not in', 'status', ['draft','rejected','deferred']])->all();
        $designs = DisplayDesign::find()->where(['project_id' => $project->id, 'status' => 'approved'])->all();
        $tasks = Task::find()->where(['project_id' => $project->id])->orderBy(['title' => SORT_ASC])->all();

        return $this->render('update', compact('model','members','requirements','designs','project','tasks'));
    }

    public function actionDelete($id)
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->session->setFlash('error', 'Delete requires a POST request.');
            return $this->redirect(['index']);
        }
        $project = User::getCurrentProject();
        $model   = DevTask::findOne($id);
        if ($model && $model->project_id == $project->id) {
            DevFileVersion::deleteAll(['dev_task_id' => $id]);
            try {
                Yii::$app->db->createCommand()->delete('dev_state_history', ['dev_task_id' => $id])->execute();
            } catch (\Exception $e) {
                // Skip history cleanup failure
            }
            AuditHelper::log('development', 'delete', 'dev_task', $model->id, 'Deleted dev task: ' . $model->title);
            try {
                $model->delete();
                Yii::$app->session->setFlash('success', 'Task deleted.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(['index']);
    }

    public function actionUpdateStatus($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $dev     = DevTask::findOne($id);
        if (!$dev || $dev->project_id != $project->id) return ['success' => false, 'error' => 'Not found'];

        $status = Yii::$app->request->post('status');
        $notes  = Yii::$app->request->post('notes', '');
        $checklist = Yii::$app->request->post('checklist');

        if (!$status) return ['success' => false, 'error' => 'Status required'];

        // Review comments are mandatory when requesting changes (workflow §27)
        if ($status === 'changes_requested' && trim($notes) === '') {
            return ['success' => false, 'error' => 'Review comments are required when requesting changes.'];
        }

        $nextStates = WorkflowConfig::getNextStates($dev->status, $user->getRoleName());
        $allowed = array_filter($nextStates, function($t) use ($status) { return $t['to'] === $status; });
        // Same-status POST = notes/checklist update, not a transition
        if (empty($allowed) && $status !== $dev->status && !$user->isAdmin()) {
            return ['success' => false, 'error' => 'Transition not allowed for your role'];
        }

        $oldStatus = $dev->status;
        $dev->status = $status;
        if ($checklist) {
            $dev->checklist = is_string($checklist) ? $checklist : json_encode($checklist);
        }
        if ($status === 'completed' && $dev->actual_hours == 0) {
            $dev->actual_hours = $dev->estimated_hours;
        }
        try {
            $dev->save(false);
        } catch (\Exception $e) {
            return ['success' => false, 'error' => 'Failed to save: ' . $e->getMessage()];
        }

        try {
            if ($status !== $oldStatus) {
                Yii::$app->db->createCommand()->insert('dev_state_history', [
                    'dev_task_id' => $id, 'from_status' => $oldStatus,
                    'to_status' => $status, 'comments' => $notes,
                    'changed_by' => $user->id, 'changed_at' => new \yii\db\Expression('NOW()'),
                ])->execute();
                AuditHelper::log('development', 'status_change', 'dev_task', $dev->id, 'Dev task status: ' . $oldStatus . ' → ' . $status);

                // Notify the assignee when the review loop hands the task back/moves it forward
                if (in_array($status, ['changes_requested', 'approved', 'merged'], true) && $dev->assigned_to) {
                    \app\components\NotificationService::notify([
                        'module'     => 'development',
                        'event'      => $status,
                        'entityType' => 'dev_task',
                        'entityId'   => $dev->dev_id,
                        'projectId'  => $dev->project_id,
                        'actorId'    => $user->id,
                        'recipients' => ['users' => [$dev->assigned_to]],
                        'title'      => $status === 'changes_requested' ? 'Changes requested on ' . $dev->dev_id
                            : ($status === 'approved' ? $dev->dev_id . ' approved' : $dev->dev_id . ' merged'),
                        'message'    => $user->full_name . ' changed "' . $dev->title . '" to ' . str_replace('_', ' ', $status)
                            . ($notes ? '. Comments: ' . $notes : ''),
                        'actionUrl'  => ['default/view', 'id' => $dev->id],
                        'data'       => ['old_status' => $oldStatus, 'new_status' => $status],
                    ]);
                }
            } else {
                AuditHelper::log('development', 'update_notes', 'dev_task', $dev->id, 'Updated notes/checklist on dev task');
            }
        } catch (\Exception $e) {
            // Skip history logging failure
        }

        return ['success' => true, 'completion' => WorkflowConfig::getCompletionPercent($status)];
    }

    public function actionSaveFileVersion()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $taskId  = Yii::$app->request->post('dev_task_id');
        $dev     = DevTask::findOne($taskId);
        if (!$dev || $dev->project_id != $project->id) return ['success' => false, 'error' => 'Not found'];

        $model = new DevFileVersion();
        $model->dev_task_id   = $taskId;
        $model->file_name     = Yii::$app->request->post('file_name');
        $model->file_path     = Yii::$app->request->post('file_path', $model->file_name);
        $model->content_diff  = Yii::$app->request->post('content_diff');
        $model->added_lines   = (int)Yii::$app->request->post('added_lines', 0);
        $model->deleted_lines = (int)Yii::$app->request->post('deleted_lines', 0);
        $model->commit_hash   = Yii::$app->request->post('commit_hash');
        $model->commit_message = Yii::$app->request->post('commit_message');
        $model->created_by    = $user->id;

        $lastVer = DevFileVersion::find()->where(['dev_task_id' => $taskId, 'file_name' => $model->file_name])
            ->max('version');
        $model->version = $lastVer ? $lastVer + 1 : 1;
        $model->content_hash = md5($model->content_diff ?: time());

        try {
            if ($model->save()) {
                $dev->branch_name = Yii::$app->request->post('branch_name', $dev->branch_name);
                $dev->commit_hash = Yii::$app->request->post('commit_hash', $dev->commit_hash);
                $dev->save(false);
                AuditHelper::log('development', 'save_file_version', 'dev_file_version', $model->id, 'Saved file version for dev task: ' . $taskId . ' (' . $model->file_name . ')');
                return ['success' => true];
            }
            return ['success' => false, 'errors' => $model->errors];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function actionFileDiff($id, $v1, $v2)
    {
        $project = User::getCurrentProject();
        $f1 = DevFileVersion::find()->where(['dev_task_id' => $id, 'version' => $v1])->one();
        $f2 = DevFileVersion::find()->where(['dev_task_id' => $id, 'version' => $v2])->one();
        $dev = DevTask::findOne($id);
        if (!$f1 || !$f2 || !$dev || $dev->project_id != $project->id) {
            return 'Files not found';
        }
        return $this->renderPartial('_diff', compact('f1','f2','dev'));
    }

    public function actionFileVersions($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $project = User::getCurrentProject();
        $files = DevFileVersion::find()
            ->where(['dev_task_id' => $id])
            ->orderBy(['version' => SORT_DESC])
            ->asArray()->all();
        $dev = DevTask::findOne($id);
        if (!$dev || $dev->project_id != $project->id) return [];
        return $files;
    }

    public function actionBranch($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $dev = DevTask::findOne($id);
        if (!$dev) return ['success' => false];
        $branch = Yii::$app->request->post('branch_name', $dev->branch_name);
        $dev->branch_name = $branch;
        $dev->commit_hash = Yii::$app->request->post('commit_hash', $dev->commit_hash);
        $dev->pull_request_url = Yii::$app->request->post('pull_request_url', $dev->pull_request_url);
        try {
            $dev->save(false);
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        AuditHelper::log('development', 'update_branch', 'dev_task', $dev->id, 'Updated branch/commit: ' . $branch);
        return ['success' => true];
    }

    // ==================================================================
    // Commit / Pull Request tracking
    // ==================================================================

    public function actionAddCommit()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $dev     = $this->findTask(Yii::$app->request->post('dev_task_id'), $project);
        if (!$dev) return ['success' => false, 'error' => 'Not found'];
        if (!$this->canWorkOn($dev, $user)) return ['success' => false, 'error' => 'You can only record commits on tasks assigned to you.'];

        $hash = trim((string)Yii::$app->request->post('commit_hash'));
        if (!$hash) return ['success' => false, 'error' => 'Commit hash is required.'];

        // Deduplicate by hash within the task
        $exists = DevCommit::find()->where(['dev_task_id' => $dev->id, 'commit_hash' => $hash])->exists();
        if ($exists) return ['success' => false, 'error' => 'This commit is already recorded for the task.'];

        $model = new DevCommit();
        $model->project_id   = $project->id;
        $model->dev_task_id  = $dev->id;
        $model->commit_hash  = $hash;
        $model->message      = Yii::$app->request->post('message');
        $model->author_name  = Yii::$app->request->post('author_name', $user->full_name);
        $model->author_email = Yii::$app->request->post('author_email', $user->email);
        $model->branch       = Yii::$app->request->post('branch', $dev->branch_name);
        $model->committed_at = Yii::$app->request->post('committed_at') ?: new \yii\db\Expression('NOW()');
        $model->created_by   = $user->id;

        try {
            if (!$model->save()) return ['success' => false, 'errors' => $model->errors];
            $dev->commit_hash = $hash;
            if ($model->branch) $dev->branch_name = $model->branch;
            $dev->save(false);
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        AuditHelper::log('development', 'add_commit', 'dev_task', $dev->id, 'Recorded commit ' . substr($hash, 0, 8) . ' on ' . $dev->id);
        return ['success' => true];
    }

    public function actionAddPr()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $dev     = $this->findTask(Yii::$app->request->post('dev_task_id'), $project);
        if (!$dev) return ['success' => false, 'error' => 'Not found'];
        if (!$this->canWorkOn($dev, $user)) return ['success' => false, 'error' => 'You can only create pull requests on tasks assigned to you.'];

        $url = trim((string)Yii::$app->request->post('pr_url'));
        if (!$url) return ['success' => false, 'error' => 'Pull request URL is required.'];

        $model = new DevPullRequest();
        $model->project_id    = $project->id;
        $model->dev_task_id   = $dev->id;
        $model->provider      = Yii::$app->request->post('provider');
        $model->pr_number     = Yii::$app->request->post('pr_number');
        $model->pr_url        = $url;
        $model->source_branch = Yii::$app->request->post('source_branch', $dev->branch_name);
        $model->target_branch = Yii::$app->request->post('target_branch');
        $model->title         = Yii::$app->request->post('title', $dev->dev_id . ': ' . $dev->title);
        $model->status        = 'open';
        $model->created_by    = $user->id;

        try {
            if (!$model->save()) return ['success' => false, 'errors' => $model->errors];
            $dev->pull_request_url = $url;
            $dev->save(false);
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        AuditHelper::log('development', 'add_pr', 'dev_task', $dev->id, 'Recorded pull request: ' . $url);

        // Notify reviewers (TL/PM) that a PR awaits review
        \app\components\NotificationService::notify([
            'module'     => 'development',
            'event'      => 'pr_created',
            'entityType' => 'dev_task',
            'entityId'   => $dev->dev_id,
            'projectId'  => $project->id,
            'actorId'    => $user->id,
            'recipients' => ['users' => \app\components\NotificationService::usersWithProjectRole($project->id, ['tl', 'pm'])],
            'title'      => 'Pull request ready for review — ' . $dev->dev_id,
            'message'    => $user->full_name . ' recorded a pull request for "' . $dev->title . '". Please review it.',
            'actionUrl'  => ['default/view', 'id' => $dev->id],
            'data'       => ['pr_url' => $url, 'new_status' => 'open'],
        ]);
        return ['success' => true, 'id' => $model->id];
    }

    public function actionUpdatePr($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $pr      = DevPullRequest::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$pr) return ['success' => false, 'error' => 'Not found'];

        $status = Yii::$app->request->post('status');
        if (!in_array($status, ['open', 'merged', 'closed'])) {
            return ['success' => false, 'error' => 'Invalid PR status.'];
        }
        // Only reviewers (tl/pm/admin) may mark merged/closed; developer keeps it open
        if ($status !== 'open' && !$this->canReview($user)) {
            return ['success' => false, 'error' => 'Only TL/PM/Admin can mark a pull request merged or closed.'];
        }
        $pr->status = $status;
        if ($status === 'merged') $pr->merged_at = new \yii\db\Expression('NOW()');
        try {
            $pr->save(false);
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        AuditHelper::log('development', 'update_pr', 'dev_task', $pr->dev_task_id, 'PR #' . $pr->id . ' → ' . $status);
        return ['success' => true];
    }

    // ==================================================================
    // Git workspace (node git service)
    // ==================================================================

    public function actionWorkspace($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $dev = DevTask::find()->where(['id' => $id, 'project_id' => $project->id])
            ->with(['assignedTo','requirement','design','createdBy'])->one();
        if (!$dev) { Yii::$app->session->setFlash('error', 'Task not found.'); return $this->redirect(['index']); }

        $git = new GitService($project->id);
        $configured = $git->isConfigured();
        list($available, $serviceMsg) = $git->isAvailable();

        return $this->render('workspace', [
            'dev' => $dev,
            'project' => $project,
            'gitConfigured' => $configured,
            'gitConfig' => $git->config,
            'gitAvailable' => $available,
            'gitMessage' => $serviceMsg,
            'canWork' => $this->canWorkOn($dev, $user),
        ]);
    }

    public function actionRepoVerify()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $project = User::getCurrentProject();
        $git = new GitService($project->id);
        if (!$git->isConfigured()) return ['success' => false, 'error' => 'No repository configured. Ask an admin under Admin → Git Config.'];
        return $git->verifyRemote();
    }

    public function actionGitSync($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        list($dev, $git, $err) = $this->gitContext($id);
        if ($err) return ['success' => false, 'error' => $err];
        $result = $git->sync($dev->id, $dev->branch_name);
        if (!empty($result['success'])) {
            AuditHelper::log('development', 'git_sync', 'dev_task', $dev->id, 'Workspace synced for ' . ($dev->dev_id ?: $dev->id));
        }
        return $result;
    }

    public function actionGitStatus($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        list($dev, $git, $err) = $this->gitContext($id);
        if ($err) return ['success' => false, 'error' => $err];
        return $git->status($dev->branch_name);
    }

    public function actionGitTree($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        list($dev, $git, $err) = $this->gitContext($id);
        if ($err) return ['success' => false, 'error' => $err];
        return $git->tree($dev->branch_name);
    }

    public function actionGitFile($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user = Yii::$app->user->identity;
        list($dev, $git, $err) = $this->gitContext($id);
        if ($err) return ['success' => false, 'error' => $err];

        if (Yii::$app->request->isPost && Yii::$app->request->post('content') !== null) {
            if (!$this->canWorkOn($dev, $user)) return ['success' => false, 'error' => 'You can only edit files on tasks assigned to you.'];
            $result = $git->writeFile(Yii::$app->request->post('path'), Yii::$app->request->post('content'), $dev->branch_name);
        } else {
            $result = $git->readFile(Yii::$app->request->post('path', Yii::$app->request->get('path')), $dev->branch_name);
        }
        return $result;
    }

    public function actionGitDiff($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        list($dev, $git, $err) = $this->gitContext($id);
        if ($err) return ['success' => false, 'error' => $err];
        return $git->diff(Yii::$app->request->post('file', Yii::$app->request->get('file')),
            Yii::$app->request->post('staged', Yii::$app->request->get('staged')), $dev->branch_name);
    }

    public function actionGitBranch($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user = Yii::$app->user->identity;
        list($dev, $git, $err) = $this->gitContext($id, true);
        if ($err) return ['success' => false, 'error' => $err];

        // Reuse existing branch (§19: no duplicates per active task)
        $branch = trim((string)Yii::$app->request->post('branch_name'));
        if (!$branch) {
            if ($dev->branch_name) return ['success' => true, 'branch' => $dev->branch_name, 'existed' => true];
            $prefix = ($git->config && isset($git->config->branch_prefix) && $git->config->branch_prefix) ? $git->config->branch_prefix : 'feature/';
            $branch = $dev->getSuggestedBranch($prefix);
        }

        $result = $git->createBranch($branch, $dev->id);
        if (!empty($result['success'])) {
            $dev->branch_name = $branch;
            $dev->save(false);
            AuditHelper::log('development', 'git_branch', 'dev_task', $dev->id, 'Branch created: ' . $branch);
            $result['branch'] = $branch;
        }
        return $result;
    }

    public function actionGitCommit($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user = Yii::$app->user->identity;
        list($dev, $git, $err) = $this->gitContext($id, true);
        if ($err) return ['success' => false, 'error' => $err];

        $message = trim((string)Yii::$app->request->post('message'));
        $files   = Yii::$app->request->post('files', []);
        if (!$message) return ['success' => false, 'error' => 'Commit message is required.'];
        if (!is_array($files) || empty($files)) return ['success' => false, 'error' => 'Select at least one file to commit.'];

        $result = $git->commit($dev->id, $message, $files, $user->full_name, $user->email, $dev->branch_name, $user->id);
        if (!empty($result['success']) && !empty($result['commit_hash'])) {
            $dev->commit_hash = $result['commit_hash'];
            $dev->save(false);
            AuditHelper::log('development', 'git_commit', 'dev_task', $dev->id, 'Commit ' . substr($result['commit_hash'], 0, 8) . ': ' . mb_substr($message, 0, 80));
        }
        return $result;
    }

    public function actionGitPush($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        list($dev, $git, $err) = $this->gitContext($id, true);
        if ($err) return ['success' => false, 'error' => $err];
        $result = $git->push($dev->id, $dev->branch_name);
        if (!empty($result['success'])) {
            AuditHelper::log('development', 'git_push', 'dev_task', $dev->id, 'Pushed branch ' . $dev->branch_name);
        }
        return $result;
    }

    public function actionGitLog($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        list($dev, $git, $err) = $this->gitContext($id);
        if ($err) return ['success' => false, 'error' => $err];
        return $git->log($dev->id, $dev->branch_name);
    }

    public function actionCreatePr($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user = Yii::$app->user->identity;
        list($dev, $git, $err) = $this->gitContext($id, true);
        if ($err) return ['success' => false, 'error' => $err];
        if (!$dev->branch_name) return ['success' => false, 'error' => 'No development branch yet — create the branch and push your changes first.'];

        $title  = trim((string)Yii::$app->request->post('title')) ?: ($dev->dev_id . ': ' . $dev->title);
        $target = trim((string)Yii::$app->request->post('target_branch')) ?: ($git->config->default_branch ?: 'main');
        $desc   = (string)Yii::$app->request->post('description', '');

        list($ok, $msg, $prData) = $git->createPullRequestApi($dev->branch_name, $target, $title, $desc);
        if (!$ok) return ['success' => false, 'error' => $msg];

        $pr = new DevPullRequest();
        $pr->project_id    = $dev->project_id;
        $pr->dev_task_id   = $dev->id;
        $pr->provider      = $git->config->provider;
        $pr->pr_number     = $prData['pr_number'] ?? null;
        $pr->pr_url        = $prData['pr_url'] ?? null;
        $pr->source_branch = $dev->branch_name;
        $pr->target_branch = $target;
        $pr->title         = $title;
        $pr->status        = 'open';
        $pr->created_by    = $user->id;
        try {
            if (!$pr->save()) return ['success' => false, 'errors' => $pr->errors];
            $dev->pull_request_url = $pr->pr_url;
            $dev->save(false);
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        AuditHelper::log('development', 'create_pr', 'dev_task', $dev->id, 'PR created via API: ' . $pr->pr_url);

        // Notify reviewers (TL/PM) that a PR awaits review
        \app\components\NotificationService::notify([
            'module'     => 'development',
            'event'      => 'pr_created',
            'entityType' => 'dev_task',
            'entityId'   => $dev->dev_id,
            'projectId'  => $dev->project_id,
            'actorId'    => $user->id,
            'recipients' => ['users' => \app\components\NotificationService::usersWithProjectRole($dev->project_id, ['tl', 'pm'])],
            'title'      => 'Pull request ready for review — ' . $dev->dev_id,
            'message'    => $user->full_name . ' created a pull request for "' . $dev->title . '". Please review it.',
            'actionUrl'  => ['default/view', 'id' => $dev->id],
            'data'       => ['pr_url' => $pr->pr_url, 'new_status' => 'open'],
        ]);
        return ['success' => true, 'pr_url' => $pr->pr_url, 'pr_number' => $pr->pr_number];
    }

    public function actionMergePr($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $dev     = $this->findTask($id, $project);
        if (!$dev) return ['success' => false, 'error' => 'Not found'];
        if (!$this->canReview($user)) return ['success' => false, 'error' => 'Only TL/PM/Admin can merge.'];

        $pr = DevPullRequest::find()->where(['dev_task_id' => $dev->id, 'status' => 'open'])->orderBy(['id' => SORT_DESC])->one();
        if (!$pr) return ['success' => false, 'error' => 'No open pull request for this task.'];

        $git = new GitService($project->id);
        if ($git->isConfigured() && $pr->pr_number) {
            list($ok, $msg) = $git->mergePullRequestApi($pr->pr_number);
            if (!$ok) return ['success' => false, 'error' => $msg];
        }
        // Manual-merge fallback: no API configured → record the merge locally
        $pr->status = 'merged';
        $pr->merged_at = new \yii\db\Expression('NOW()');
        $pr->save(false);
        AuditHelper::log('development', 'merge_pr', 'dev_task', $dev->id, 'PR #' . $pr->id . ' merged by ' . $user->full_name);

        // Notify the assignee — merged work can move to testing
        if ($dev->assigned_to) {
            \app\components\NotificationService::notify([
                'module'     => 'development',
                'event'      => 'merged',
                'entityType' => 'dev_task',
                'entityId'   => $dev->dev_id,
                'projectId'  => $dev->project_id,
                'actorId'    => $user->id,
                'recipients' => ['users' => [$dev->assigned_to]],
                'title'      => 'Pull request merged — ' . $dev->dev_id,
                'message'    => $user->full_name . ' merged the pull request for "' . $dev->title . '". The task can move to testing.',
                'actionUrl'  => ['default/view', 'id' => $dev->id],
                'data'       => ['pr_url' => $pr->pr_url, 'new_status' => 'merged'],
            ]);
        }
        return ['success' => true];
    }

    // ==================================================================
    // Helpers
    // ==================================================================

    private function findTask($id, $project)
    {
        if (!$id || !$project) return null;
        return DevTask::find()->where(['id' => $id, 'project_id' => $project->id])->one();
    }

    /** Developers may only work on their own tasks; tl/pm/admin on any. */
    private function canWorkOn($dev, $user)
    {
        $role = $user->getRoleName();
        if (in_array($role, ['admin', 'pm', 'tl'])) return true;
        return $dev->assigned_to == $user->id;
    }

    private function canReview($user)
    {
        return in_array($user->getRoleName(), ['admin', 'pm', 'tl']);
    }

    /**
     * Shared guard for git actions: task exists in project, git configured.
     * @return array [DevTask|null, GitService|null, string|null $error]
     */
    private function gitContext($id, $requireWrite = false)
    {
        $project = User::getCurrentProject();
        $dev     = $this->findTask($id, $project);
        if (!$dev) return [null, null, 'Task not found.'];
        if ($requireWrite && !$this->canWorkOn($dev, Yii::$app->user->identity)) {
            return [null, null, 'You can only modify the workspace of tasks assigned to you.'];
        }
        $git = new GitService($project->id);
        if (!$git->isConfigured()) {
            return [null, null, 'No repository configured for this project. Ask an admin under Admin → Git Config.'];
        }
        return [$dev, $git, null];
    }

    public function actionReport()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $data = Yii::$app->db->createCommand('
            SELECT status, dev_type, COUNT(*) as cnt, SUM(estimated_hours) as est_hrs, SUM(actual_hours) as act_hrs
            FROM dev_tasks WHERE project_id = :pid GROUP BY status, dev_type ORDER BY status, dev_type
        ', [':pid' => $project->id])->queryAll();

        $memberStats = Yii::$app->db->createCommand('
            SELECT u.full_name, COUNT(*) as total,
                   SUM(CASE WHEN dt.status="completed" THEN 1 ELSE 0 END) as done,
                   SUM(dt.estimated_hours) as est_hrs, SUM(dt.actual_hours) as act_hrs
            FROM dev_tasks dt JOIN users u ON u.id = dt.assigned_to
            WHERE dt.project_id = :pid GROUP BY dt.assigned_to
        ', [':pid' => $project->id])->queryAll();

        // Git activity: commits + branches + PRs per task
        $gitActivity = [];
        try {
            $gitActivity = Yii::$app->db->createCommand('
                SELECT dt.id, dt.dev_id, dt.title, dt.status, dt.branch_name,
                       (SELECT COUNT(*) FROM dev_commits dc WHERE dc.dev_task_id = dt.id) as commits,
                       (SELECT COUNT(*) FROM dev_pull_requests pr WHERE pr.dev_task_id = dt.id) as prs,
                       (SELECT status FROM dev_pull_requests pr WHERE pr.dev_task_id = dt.id ORDER BY pr.id DESC LIMIT 1) as last_pr_status
                FROM dev_tasks dt WHERE dt.project_id = :pid AND dt.branch_name IS NOT NULL
                ORDER BY dt.id DESC LIMIT 50
            ', [':pid' => $project->id])->queryAll();
        } catch (\Exception $e) {}

        // Code review report: pending reviews, review cycle durations from state history
        $reviewStats = ['pending' => 0, 'approved' => 0, 'changes_requested' => 0, 'avg_review_hours' => null];
        try {
            $reviewStats['pending'] = (int)Yii::$app->db->createCommand(
                "SELECT COUNT(*) FROM dev_tasks WHERE project_id = :pid AND status = 'code_review'",
                [':pid' => $project->id])->queryScalar();
            $reviewStats['changes_requested'] = (int)Yii::$app->db->createCommand(
                "SELECT COUNT(*) FROM dev_tasks WHERE project_id = :pid AND status = 'changes_requested'",
                [':pid' => $project->id])->queryScalar();
            $reviewStats['approved'] = (int)Yii::$app->db->createCommand(
                "SELECT COUNT(DISTINCT dev_task_id) FROM dev_state_history h JOIN dev_tasks dt ON dt.id = h.dev_task_id
                 WHERE dt.project_id = :pid AND h.to_status = 'approved'",
                [':pid' => $project->id])->queryScalar();
            $reviewStats['avg_review_hours'] = Yii::$app->db->createCommand(
                "SELECT AVG(TIMESTAMPDIFF(HOUR, a.changed_at, b.changed_at))
                 FROM dev_state_history a JOIN dev_state_history b ON b.dev_task_id = a.dev_task_id AND b.from_status = 'code_review'
                 JOIN dev_tasks dt ON dt.id = a.dev_task_id
                 WHERE dt.project_id = :pid AND a.to_status = 'code_review'",
                [':pid' => $project->id])->queryScalar();
        } catch (\Exception $e) {}

        // Traceability chain: requirement → design → task → branch → commits → PR → testing
        $traceability = [];
        try {
            $traceability = Yii::$app->db->createCommand('
                SELECT dt.id, dt.dev_id, dt.title, dt.status, dt.branch_name, dt.commit_hash,
                       r.req_id, dd.design_id as design_ref,
                       (SELECT COUNT(*) FROM dev_commits dc WHERE dc.dev_task_id = dt.id) as commits,
                       (SELECT status FROM dev_pull_requests pr WHERE pr.dev_task_id = dt.id ORDER BY pr.id DESC LIMIT 1) as pr_status,
                       (SELECT COUNT(*) FROM test_cases tc WHERE tc.dev_task_id = dt.id) as test_cases
                FROM dev_tasks dt
                LEFT JOIN requirements r ON r.id = dt.req_id
                LEFT JOIN display_designs dd ON dd.id = dt.design_id
                WHERE dt.project_id = :pid ORDER BY dt.id DESC LIMIT 100
            ', [':pid' => $project->id])->queryAll();
        } catch (\Exception $e) {}

        return $this->render('report', compact('data','memberStats','project','gitActivity','reviewStats','traceability'));
    }

    public function actionWorkflowConfig()
    {
        $user = Yii::$app->user->identity;
        if (!$user->isAdmin()) {
            Yii::$app->session->setFlash('error', 'Access denied.');
            return $this->redirect(['index']);
        }

        if (Yii::$app->request->isPost) {
            $action = Yii::$app->request->post('wf_action');
            if ($action === 'save') {
                $from = Yii::$app->request->post('from_status');
                $to   = Yii::$app->request->post('to_status');
                $roles = Yii::$app->request->post('roles', []);
                $label = Yii::$app->request->post('transition_label');
                $completion = (int)Yii::$app->request->post('completion', 0);

                $key = $from . '__' . $to;
                $val = json_encode(['from'=>$from,'to'=>$to,'roles'=>$roles,'label'=>$label,'completion'=>$completion]);

                $existing = MasterConfig::find()->where(['config_group' => 'dev_workflow', 'config_key' => $key])->one();
                try {
                    if ($existing) {
                        $existing->config_value = $val;
                        $existing->label = $label;
                        $existing->save();
                        $wfId = $existing->id;
                    } else {
                        $mc = new MasterConfig();
                        $mc->config_group = 'dev_workflow';
                        $mc->config_key = $key;
                        $mc->config_value = $val;
                        $mc->label = $label;
                        $mc->sort_order = MasterConfig::find()->where(['config_group' => 'dev_workflow'])->max('sort_order') + 1;
                        $mc->save();
                        $wfId = $mc->id;
                    }
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                    return $this->redirect(['workflow-config']);
                }
                AuditHelper::log('development', 'save_workflow', 'workflow_config', $wfId, 'Saved workflow transition: ' . $from . ' → ' . $to);
                Yii::$app->session->setFlash('success', 'Workflow transition saved.');
                return $this->redirect(['workflow-config']);
            } elseif ($action === 'delete') {
                $id = Yii::$app->request->post('id');
                $mc = MasterConfig::findOne($id);
                if ($mc) {
                    try {
                        $mc->delete();
                    } catch (\Exception $e) {
                        Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                        return $this->redirect(['workflow-config']);
                    }
                }
                AuditHelper::log('development', 'delete_workflow', 'workflow_config', $id, 'Deleted workflow transition #' . $id);
                Yii::$app->session->setFlash('success', 'Transition deleted.');
                return $this->redirect(['workflow-config']);
            }
        }

        $transitions = WorkflowConfig::getTransitions();
        $allStatuses = WorkflowConfig::getAllStatuses();
        $allRoles    = WorkflowConfig::getAllRoles();
        $project     = User::getCurrentProject();
        return $this->render('workflow-config', compact('transitions','allStatuses','allRoles','project'));
    }

    private function getProjectMembers($projectId, $roles = [])
    {
        $sql = 'SELECT u.id, u.full_name, pm.role_in_project FROM project_members pm
                JOIN users u ON u.id = pm.user_id
                WHERE pm.project_id = :pid AND pm.is_active = 1';
        $params = [':pid' => $projectId];
        if ($roles) {
            $placeholders = [];
            foreach ($roles as $i => $r) { $placeholders[] = ":role{$i}"; $params[":role{$i}"] = $r; }
            $sql .= ' AND pm.role_in_project IN (' . implode(',', $placeholders) . ')';
        }
        $sql .= ' ORDER BY u.full_name';
        return Yii::$app->db->createCommand($sql, $params)->queryAll();
    }
}
