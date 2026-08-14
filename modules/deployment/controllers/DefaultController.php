<?php
namespace app\modules\deployment\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use app\models\Deployment;
use app\models\DeploymentConfig;
use app\models\DeploymentJob;
use app\models\Task;
use app\models\User;
use app\modules\deployment\components\DeploymentAdapter;
use app\helpers\AuditHelper;

class DefaultController extends Controller
{
    public $layout = '@app/views/layouts/main';

    public function behaviors()
    {
        return ['access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]]];
    }

    public function beforeAction($action)
    {
        // AJAX/fetch actions — views post without a CSRF token field
        $ajaxActions = ['approve', 'reject', 'deploy', 'cancel', 'retry', 'job-status', 'config-delete'];
        if (in_array($action->id, $ajaxActions)) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    // ============================================================
    // DASHBOARD
    // ============================================================

    public function actionIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $stats = Yii::$app->db->createCommand('
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = \'deployed\' THEN 1 ELSE 0 END) as deployed,
                SUM(CASE WHEN status = \'failed\' THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN status IN (\'deploying\',\'in_progress\') THEN 1 ELSE 0 END) as deploying,
                SUM(CASE WHEN status = \'awaiting_approval\' THEN 1 ELSE 0 END) as awaiting_approval,
                SUM(CASE WHEN status = \'rolled_back\' THEN 1 ELSE 0 END) as rolled_back
            FROM deployments WHERE project_id = :pid
        ', [':pid' => $project->id])->queryOne();

        // Environment cards — views call getCurrentDeployment()/getLatestDeployment()
        $configs = DeploymentConfig::find()->where(['project_id' => $project->id, 'is_active' => 1])->all();

        $recentDeployments = Deployment::find()->where(['project_id' => $project->id])
            ->with(['deployedBy', 'config', 'requestedBy'])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(10)->all();

        $pendingApprovals = [];
        if ($user->isManagerOrAbove()) {
            $pendingApprovals = Deployment::find()
                ->where(['project_id' => $project->id, 'status' => Deployment::STATUS_AWAITING_APPROVAL])
                ->with(['requestedBy', 'config'])
                ->orderBy(['created_at' => SORT_ASC])->all();
        }

        return $this->render('index', compact('project', 'user', 'stats', 'configs', 'recentDeployments', 'pendingApprovals'));
    }

    public function actionView($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = $this->findDeployment($id);
        $config = $model->config;
        $isManager = $user->isManagerOrAbove();

        $validationReport    = $model->getValidationReport();
        $jobs                = $model->jobs;
        $lastSuccessful      = $model->getLastSuccessfulDeployment();

        $canApprove  = $isManager && $model->status === Deployment::STATUS_AWAITING_APPROVAL && $model->canTransitionTo(Deployment::STATUS_APPROVED);
        $canReject   = $canApprove;
        $canDeploy   = $isManager && $model->canTransitionTo(Deployment::STATUS_DEPLOYING)
                       && ($model->status !== Deployment::STATUS_PLANNED || !($config && $config->requires_approval));
        $canCancel   = $isManager && $model->canTransitionTo(Deployment::STATUS_CANCELLED);
        $canRetry    = $isManager && $model->status === Deployment::STATUS_FAILED;
        $canRollback = $isManager && in_array($model->status, [Deployment::STATUS_DEPLOYED, Deployment::STATUS_FAILED]);
        $canEdit     = $isManager && in_array($model->status, [Deployment::STATUS_PLANNED, Deployment::STATUS_AWAITING_APPROVAL, Deployment::STATUS_REJECTED]);

        return $this->render('view', compact(
            'model', 'project', 'user', 'config', 'validationReport', 'jobs', 'lastSuccessful',
            'canApprove', 'canReject', 'canDeploy', 'canCancel', 'canRetry', 'canRollback', 'canEdit'
        ));
    }

    // ============================================================
    // CREATE / UPDATE / DELETE
    // ============================================================

    public function actionCreate()
    {
        $user    = $this->requireManager();
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = new Deployment();
        $model->project_id   = $project->id;
        $model->status       = Deployment::STATUS_PLANNED;
        $model->requested_by = $user->id;
        $model->deployed_by  = $user->id;

        $taskId = Yii::$app->request->get('task_id');
        if ($taskId) {
            $task = Task::findOne($taskId);
            if ($task && $task->project_id == $project->id) {
                $model->task_id = $task->id;
            }
        }

        if ($model->load(Yii::$app->request->post())) {
            $model->project_id   = $project->id;
            $model->requested_by = $user->id;
            $model->deployed_by  = $user->id;

            // Status derives from the target environment's approval rule — never from POST
            $config = DeploymentConfig::find()->where(['id' => $model->config_id, 'project_id' => $project->id])->one();
            if ($config) {
                $model->environment = $config->environment;
                $model->status = $config->requires_approval ? Deployment::STATUS_AWAITING_APPROVAL : Deployment::STATUS_PLANNED;
            } else {
                $model->status = Deployment::STATUS_PLANNED;
            }

            $model->checklist = json_encode(Yii::$app->request->post('checklist', []));

            try {
                if ($model->save()) {
                    AuditHelper::log('deployment', 'create', 'deployment', $model->id, "Created deployment v{$model->version} to {$model->environment}");

                    // Approval-required environments: notify the project PMs
                    if ($model->status === Deployment::STATUS_AWAITING_APPROVAL) {
                        \app\components\NotificationService::notify([
                            'module'     => 'deployment',
                            'event'      => 'awaiting_approval',
                            'entityType' => 'deployment',
                            'entityId'   => (string)$model->id,
                            'projectId'  => $project->id,
                            'actorId'    => $user->id,
                            'recipients' => ['users' => \app\components\NotificationService::projectManagers($project->id)],
                            'title'      => 'Deployment awaiting approval — v' . $model->version,
                            'message'    => $user->full_name . ' requested deployment of v' . $model->version . ' to ' . $model->environment . '. Please review and approve or reject it.',
                            'actionUrl'  => ['default/view', 'id' => $model->id],
                            'data'       => ['new_status' => 'awaiting_approval'],
                        ]);
                    }

                    Yii::$app->session->setFlash('success', 'Deployment plan created.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $configs = DeploymentConfig::find()->where(['project_id' => $project->id, 'is_active' => 1])->all();
        $gitConfig = Yii::$app->db->createCommand(
            'SELECT * FROM git_config WHERE project_id = :pid', [':pid' => $project->id]
        )->queryOne();
        if (!$model->branch_name && !empty($gitConfig['default_branch'])) {
            $model->branch_name = $gitConfig['default_branch'];
        }

        return $this->render('create', compact('model', 'configs', 'gitConfig', 'project'));
    }

    public function actionUpdate($id)
    {
        $user    = $this->requireManager();
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = $this->findDeployment($id);

        if (!in_array($model->status, [Deployment::STATUS_PLANNED, Deployment::STATUS_AWAITING_APPROVAL, Deployment::STATUS_REJECTED])) {
            Yii::$app->session->setFlash('error', "Deployments in '{$model->status}' status cannot be edited.");
            return $this->redirect(['view', 'id' => $id]);
        }

        $oldStatus = $model->status;
        if ($model->load(Yii::$app->request->post())) {
            $model->status = $oldStatus; // status changes via workflow actions only, never the form

            // Only touch the checklist when it is actually posted (unchecked
            // boxes post nothing and must not wipe existing data)
            $checklist = Yii::$app->request->post('checklist');
            if ($checklist !== null) {
                $model->checklist = json_encode($checklist);
            }

            try {
                if ($model->save()) {
                    AuditHelper::log('deployment', 'update', 'deployment', $model->id, "Updated deployment v{$model->version}");
                    Yii::$app->session->setFlash('success', 'Deployment updated.');
                    return $this->redirect(['view', 'id' => $id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $configs = DeploymentConfig::find()->where(['project_id' => $project->id, 'is_active' => 1])->all();
        $gitConfig = Yii::$app->db->createCommand(
            'SELECT * FROM git_config WHERE project_id = :pid', [':pid' => $project->id]
        )->queryOne();

        return $this->render('update', compact('model', 'configs', 'gitConfig', 'project'));
    }

    public function actionDelete($id)
    {
        $user = $this->requireManager();
        $this->checkPost();

        $model = $this->findDeployment($id);

        if ($model->isActive()) {
            Yii::$app->session->setFlash('error', 'Cannot delete a deployment that is currently running. Cancel it first.');
            return $this->redirect(['view', 'id' => $id]);
        }

        AuditHelper::log('deployment', 'delete', 'deployment', $model->id, "Deleted deployment v{$model->version}");
        $model->delete();
        Yii::$app->session->setFlash('success', 'Deployment deleted.');
        return $this->redirect(['index']);
    }

    // ============================================================
    // APPROVAL WORKFLOW (AJAX)
    // ============================================================

    public function actionApprove()
    {
        $user = $this->requireManager();
        $this->checkPost();

        $model = $this->findDeployment(Yii::$app->request->post('id'));

        if (!$model->canTransitionTo(Deployment::STATUS_APPROVED)) {
            return $this->asJson(['success' => false, 'error' => "Cannot approve from status '{$model->status}'."]);
        }

        $model->status      = Deployment::STATUS_APPROVED;
        $model->approved_by = $user->id;
        $model->approved_at = date('Y-m-d H:i:s');
        try {
            $model->save(false);
            AuditHelper::log('deployment', 'approve', 'deployment', $model->id, "Approved deployment v{$model->version} to {$model->environment}");
            return $this->asJson(['success' => true, 'status' => $model->status]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionReject()
    {
        $user = $this->requireManager();
        $this->checkPost();

        $reason = trim((string)Yii::$app->request->post('reason'));
        if ($reason === '') {
            return $this->asJson(['success' => false, 'error' => 'A rejection reason is required.']);
        }

        $model = $this->findDeployment(Yii::$app->request->post('id'));

        if (!$model->canTransitionTo(Deployment::STATUS_REJECTED)) {
            return $this->asJson(['success' => false, 'error' => "Cannot reject from status '{$model->status}'."]);
        }

        $model->status           = Deployment::STATUS_REJECTED;
        $model->rejection_reason = $reason;
        try {
            $model->save(false);
            AuditHelper::log('deployment', 'reject', 'deployment', $model->id, "Rejected deployment v{$model->version}: {$reason}");
            return $this->asJson(['success' => true, 'status' => $model->status]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // ============================================================
    // EXECUTION (dispatch / cancel / retry / rollback)
    // ============================================================

    public function actionDeploy()
    {
        $user = $this->requireManager();
        $this->checkPost();

        $model = $this->findDeployment(Yii::$app->request->post('id'));

        if (!$model->canTransitionTo(Deployment::STATUS_DEPLOYING)) {
            return $this->asJson(['success' => false, 'error' => "Cannot deploy from status '{$model->status}'."]);
        }
        if (!$model->getValidationPassed()) {
            return $this->asJson([
                'success'    => false,
                'error'      => 'Pre-deployment validation failed.',
                'validation' => $model->getValidationReport(),
            ]);
        }

        list($ok, $message, $jobId) = $this->startDeployment($model, $user);
        if (!$ok) {
            return $this->asJson(['success' => false, 'error' => $message]);
        }

        AuditHelper::log('deployment', 'deploy', 'deployment', $model->id, "Deployment v{$model->version} to {$model->environment} dispatched (job #{$jobId})");
        return $this->asJson(['success' => true, 'job_id' => $jobId, 'status' => $model->status]);
    }

    public function actionCancel()
    {
        $user = $this->requireManager();
        $this->checkPost();

        $model = $this->findDeployment(Yii::$app->request->post('id'));

        $job = $model->job;
        if ($job && !$job->isFinished()) {
            $adapter = DeploymentAdapter::for($job->tool_type ?: 'deploy_script');
            if ($adapter) {
                $adapter->cancelExecution($job);
            }
            // Runner updates the status; mark locally as fallback for queued jobs
            if ($job->status === DeploymentJob::STATUS_QUEUED) {
                $job->status      = DeploymentJob::STATUS_CANCELLED;
                $job->finished_at = date('Y-m-d H:i:s');
                $job->save(false);
            }
        }

        if (!$model->canTransitionTo(Deployment::STATUS_CANCELLED)) {
            return $this->asJson(['success' => false, 'error' => "Cannot cancel from status '{$model->status}'."]);
        }

        $model->status = Deployment::STATUS_CANCELLED;
        try {
            $model->save(false);
            AuditHelper::log('deployment', 'cancel', 'deployment', $model->id, "Cancelled deployment v{$model->version} to {$model->environment}");
            return $this->asJson(['success' => true, 'status' => $model->status]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Retry a failed deployment — same record, new job (failed → deploying).
     */
    public function actionRetry($id)
    {
        $user = $this->requireManager();
        $this->checkPost();

        $model = $this->findDeployment($id);

        if ($model->status !== Deployment::STATUS_FAILED) {
            Yii::$app->session->setFlash('error', 'Only failed deployments can be retried.');
            return $this->redirect(['view', 'id' => $id]);
        }

        list($ok, $message, $jobId) = $this->startDeployment($model, $user);
        if (!$ok) {
            Yii::$app->session->setFlash('error', $message);
            return $this->redirect(['view', 'id' => $id]);
        }

        AuditHelper::log('deployment', 'retry', 'deployment', $model->id, "Retried deployment v{$model->version} to {$model->environment} (job #{$jobId})");
        Yii::$app->session->setFlash('success', "Retry dispatched (job #{$jobId}).");
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Roll back by planning a NEW deployment of the last successful version.
     */
    public function actionRollback($id)
    {
        $user = $this->requireManager();
        $this->checkPost();

        $model = $this->findDeployment($id);

        if (!in_array($model->status, [Deployment::STATUS_DEPLOYED, Deployment::STATUS_FAILED])) {
            Yii::$app->session->setFlash('error', 'Only deployed or failed deployments can be rolled back.');
            return $this->redirect(['view', 'id' => $id]);
        }

        $lastSuccessful = $model->getLastSuccessfulDeployment();
        if (!$lastSuccessful) {
            Yii::$app->session->setFlash('error', 'No previous successful deployment to roll back to.');
            return $this->redirect(['view', 'id' => $id]);
        }

        $config = $model->config;

        $rollback = new Deployment();
        $rollback->project_id    = $model->project_id;
        $rollback->config_id     = $model->config_id;
        $rollback->environment   = $model->environment;
        $rollback->version       = $lastSuccessful->version;
        $rollback->branch_name   = $lastSuccessful->branch_name;
        $rollback->commit_hash   = $lastSuccessful->commit_hash;
        $rollback->tag_name      = $lastSuccessful->tag_name;
        $rollback->rollback_of   = $model->id;
        $rollback->requested_by  = $user->id;
        $rollback->deployed_by   = $user->id;
        $rollback->release_notes = 'Rollback of ' . $model->version;
        $rollback->status        = ($config && $config->requires_approval)
            ? Deployment::STATUS_AWAITING_APPROVAL
            : Deployment::STATUS_PLANNED;

        try {
            if ($rollback->save()) {
                AuditHelper::log('deployment', 'rollback', 'deployment', $rollback->id, "Rollback of v{$model->version} to v{$lastSuccessful->version} on {$model->environment}");
                Yii::$app->session->setFlash('success', "Rollback to v{$lastSuccessful->version} planned.");
                return $this->redirect(['view', 'id' => $rollback->id]);
            }
            Yii::$app->session->setFlash('error', 'Could not create rollback: ' . json_encode($rollback->getErrors()));
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
        }
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Polling endpoint: job status + deployment status + log tail.
     */
    public function actionJobStatus($id)
    {
        $project = User::getCurrentProject();
        $job = DeploymentJob::find()->where(['id' => $id, 'project_id' => $project ? $project->id : 0])->one();
        if (!$job) return $this->asJson(['success' => false, 'error' => 'Job not found.']);

        $deployment = $job->deployment;

        return $this->asJson([
            'success'           => true,
            'job_id'            => $job->id,
            'job_status'        => $job->status,
            'deployment_id'     => $job->deployment_id,
            'deployment_status' => $deployment ? $deployment->status : null,
            'error'             => $job->error,
            'log_tail'          => $job->log ? substr($job->log, -4000) : '',
            'finished'          => $job->isFinished(),
        ]);
    }

    // ============================================================
    // ENVIRONMENT CONFIGURATIONS
    // ============================================================

    public function actionConfigIndex()
    {
        $user    = $this->requireManager();
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        // Views call getCurrentDeployment()/getLatestDeployment() per config
        $configs = DeploymentConfig::find()->where(['project_id' => $project->id])
            ->orderBy(['id' => SORT_ASC])->all();

        return $this->render('config-index', compact('configs', 'project', 'user'));
    }

    public function actionConfigSave($id = null)
    {
        $user    = $this->requireManager();
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        if ($id) {
            $model = DeploymentConfig::find()->where(['id' => $id, 'project_id' => $project->id])->one();
            if (!$model) throw new \yii\web\NotFoundHttpException('Configuration not found.');
        } else {
            $model = new DeploymentConfig();
            $model->project_id = $project->id;
            $model->is_active  = 1;
            $model->tool_type  = 'deploy_script';
        }

        if ($model->load(Yii::$app->request->post())) {
            $model->project_id = $project->id;
            $model->created_by = $user->id;

            // uat/production default to requiring approval when the flag is not posted
            $posted = Yii::$app->request->post('DeploymentConfig', []);
            if (in_array($model->environment, ['uat', 'production']) && !array_key_exists('requires_approval', $posted)) {
                $model->requires_approval = 1;
            }

            try {
                if ($model->save()) {
                    AuditHelper::log('deployment', $id ? 'config_update' : 'config_create', 'deployment_config', $model->id, "Saved deployment config for {$model->environment}");
                    Yii::$app->session->setFlash('success', 'Environment configuration saved.');
                    return $this->redirect(['config-index']);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->render('config-form', compact('model', 'project'));
    }

    public function actionConfigDelete()
    {
        $user = $this->requireManager();
        $this->checkPost();

        $project = User::getCurrentProject();
        $model = DeploymentConfig::find()
            ->where(['id' => Yii::$app->request->post('id'), 'project_id' => $project ? $project->id : 0])
            ->one();
        if (!$model) return $this->asJson(['success' => false, 'error' => 'Configuration not found.']);

        $inUse = Deployment::find()->where(['config_id' => $model->id])->exists();
        if ($inUse) {
            return $this->asJson(['success' => false, 'error' => 'Cannot delete: deployments reference this configuration. Deactivate it instead.']);
        }

        try {
            AuditHelper::log('deployment', 'config_delete', 'deployment_config', $model->id, "Deleted deployment config for {$model->environment}");
            $model->delete();
            return $this->asJson(['success' => true]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // ============================================================
    // REPORTS
    // ============================================================

    public function actionReport()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $envStats = Yii::$app->db->createCommand('
            SELECT environment,
                   COUNT(*) as total,
                   SUM(CASE WHEN status = \'deployed\' THEN 1 ELSE 0 END) as deployed,
                   SUM(CASE WHEN status = \'failed\' THEN 1 ELSE 0 END) as failed
            FROM deployments WHERE project_id = :pid
            GROUP BY environment ORDER BY FIELD(environment,\'development\',\'staging\',\'uat\',\'production\')
        ', [':pid' => $project->id])->queryAll();

        $statusStats = Yii::$app->db->createCommand('
            SELECT status, COUNT(*) as cnt
            FROM deployments WHERE project_id = :pid
            GROUP BY status ORDER BY cnt DESC
        ', [':pid' => $project->id])->queryAll();

        $versionHistory = Deployment::find()->where(['project_id' => $project->id])
            ->with(['deployedBy', 'config'])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(50)->all();

        // Failure report: failed deployments + their latest job error
        $failedDeployments = Deployment::find()
            ->where(['project_id' => $project->id, 'status' => Deployment::STATUS_FAILED])
            ->with(['jobs', 'config', 'deployedBy'])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(50)->all();
        $failureReport = [];
        foreach ($failedDeployments as $fd) {
            $jobError = null;
            foreach ($fd->jobs as $j) { // jobs are ordered newest first
                if ($j->error) { $jobError = $j->error; break; }
            }
            $failureReport[] = ['deployment' => $fd, 'job_error' => $jobError];
        }

        // Average duration per environment (started_at → completed_at)
        $durationStats = Yii::$app->db->createCommand('
            SELECT environment,
                   COUNT(*) as cnt,
                   AVG(TIMESTAMPDIFF(SECOND, started_at, completed_at)) as avg_seconds,
                   MIN(TIMESTAMPDIFF(SECOND, started_at, completed_at)) as min_seconds,
                   MAX(TIMESTAMPDIFF(SECOND, started_at, completed_at)) as max_seconds
            FROM deployments
            WHERE project_id = :pid AND started_at IS NOT NULL AND completed_at IS NOT NULL
            GROUP BY environment ORDER BY FIELD(environment,\'development\',\'staging\',\'uat\',\'production\')
        ', [':pid' => $project->id])->queryAll();

        return $this->render('report', compact('project', 'envStats', 'statusStats', 'versionHistory', 'failureReport', 'durationStats'));
    }

    // ============================================================
    // HELPERS
    // ============================================================

    /**
     * Project-scoped deployment lookup (IDOR-safe).
     * @return Deployment
     */
    private function findDeployment($id)
    {
        $project = User::getCurrentProject();
        $model = Deployment::find()->where(['id' => $id, 'project_id' => $project ? $project->id : 0])->one();
        if (!$model) throw new \yii\web\NotFoundHttpException('Deployment not found.');
        return $model;
    }

    /**
     * Manager-only guard for mutation actions.
     * @return User
     */
    private function requireManager()
    {
        $user = Yii::$app->user->identity;
        if (!$user || !$user->isManagerOrAbove()) {
            throw new \yii\web\ForbiddenHttpException('Manager role or above is required for this action.');
        }
        return $user;
    }

    /**
     * POST-only guard: JSON 405 for AJAX, HTTP 405 otherwise.
     */
    private function checkPost()
    {
        if (Yii::$app->request->isPost) return;
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 405;
            Yii::$app->response->data = ['success' => false, 'error' => 'This action requires POST.'];
            Yii::$app->response->send();
            Yii::$app->end();
        }
        throw new \yii\web\MethodNotAllowedHttpException('This action requires POST.');
    }

    /**
     * Shared dispatch logic for deploy + retry: validates the configuration,
     * queues a DeploymentJob, moves the deployment to deploying and dispatches
     * to the runner. On dispatch failure the deployment falls back to failed.
     * @return array [bool $ok, string $message, int|null $jobId]
     */
    private function startDeployment(Deployment $model, User $user)
    {
        if (!$model->canTransitionTo(Deployment::STATUS_DEPLOYING)) {
            return [false, "Cannot deploy from status '{$model->status}'.", null];
        }

        $config = $model->config;
        if (!$config || !$config->is_active) {
            return [false, 'The environment configuration is missing or inactive.', null];
        }

        $toolType = $config->tool_type ?: 'deploy_script';
        $adapter  = DeploymentAdapter::for($toolType);
        if (!$adapter) {
            return [false, "No adapter implementation for deployment tool '{$toolType}'.", null];
        }

        list($ok, $message) = $adapter->validateConfiguration($config);
        if (!$ok) {
            return [false, $message, null];
        }

        if (!$model->getValidationPassed()) {
            return [false, 'Pre-deployment validation failed.', null];
        }

        $job = new DeploymentJob();
        $job->project_id    = $model->project_id;
        $job->deployment_id = $model->id;
        $job->tool_type     = $toolType;
        $job->status        = DeploymentJob::STATUS_QUEUED;
        $job->queued_by     = $user->id;
        $job->queued_at     = date('Y-m-d H:i:s');
        if (!$job->save()) {
            return [false, 'Could not queue deployment job: ' . json_encode($job->getErrors()), null];
        }
        $job->payload = json_encode($adapter->buildPayload($model, $job));
        $job->save(false);

        $model->status         = Deployment::STATUS_DEPLOYING;
        $model->started_at     = null; // the worker stamps this when execution begins
        $model->completed_at   = null;
        $model->failure_reason = null;
        $model->job_id         = $job->id;
        $model->save(false);

        list($dispatched, $dispatchMessage) = $adapter->executeDeployment($job);
        if (!$dispatched) {
            $job->status      = DeploymentJob::STATUS_FAILED;
            $job->error       = $dispatchMessage;
            $job->finished_at = date('Y-m-d H:i:s');
            $job->save(false);

            $model->status         = Deployment::STATUS_FAILED;
            $model->failure_reason = $dispatchMessage;
            $model->save(false);
            return [false, 'Dispatch failed: ' . $dispatchMessage, $job->id];
        }

        return [true, 'Deployment dispatched.', $job->id];
    }
}
