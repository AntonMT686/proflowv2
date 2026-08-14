<?php
namespace app\modules\testing\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use yii\web\UploadedFile;
use app\models\TestCase;
use app\models\TestExecution;
use app\models\Defect;
use app\models\User;
use app\models\Requirement;
use app\models\TestPlan;
use app\models\TestSuite;
use app\models\TestPlanSuite;
use app\models\TestSuiteCase;
use app\models\TestRun;
use app\models\TestRunCase;
use app\models\TestEvidence;
use app\models\AutomationMapping;
use app\models\AutomationJob;
use app\models\ToolIntegration;
use app\modules\testing\components\AutomationAdapter;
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
        $ajaxActions = [
            'execute-case',
            'analyze-failure',
            'update-defect-status',
            'plan-save-suite',
            'plan-remove-suite',
            'plan-update-status',
            'suite-save-case',
            'suite-remove-case',
            'run-save-case',
            'run-remove-case',
            'run-start',
            'run-update-status',
            'run-update-case-status',
            'evidence-upload',
            'evidence-delete',
            'mapping-save',
            'mapping-delete',
            'run-automate',
            'job-cancel',
        ];
        if (in_array($action->id, $ajaxActions)) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    // ============================================================
    // LANDING PAGE & TEST CASES
    // ============================================================

    public function actionIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        return $this->render('landing', compact('project','user'));
    }

    public function actionTestCases()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $query  = TestCase::find()->where(['project_id' => $project->id]);
        $status = Yii::$app->request->get('status');
        $type   = Yii::$app->request->get('tc_type');
        if ($status) $query->andWhere(['status' => $status]);
        if ($type)   $query->andWhere(['tc_type' => $type]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query->with(['requirement']),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', compact('dataProvider','project','user'));
    }

    public function actionCreate()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $model = new TestCase();
        $model->project_id  = $project->id;
        $model->created_by  = $user->id;
        $model->status      = 'draft';
        $model->execution_type = 'manual';
        $model->automation_status = 'not_automated';

        $last = TestCase::find()->where(['project_id' => $project->id])->orderBy(['id' => SORT_DESC])->one();
        $next = $last ? ((int)substr($last->tc_id, 3)) + 1 : 1;
        $model->tc_id = 'TC-' . str_pad($next, 3, '0', STR_PAD_LEFT);

        if ($model->load(Yii::$app->request->post())) {
            $steps = Yii::$app->request->post('test_steps', []);
            $model->test_steps = json_encode($steps);
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'create', 'test_case', $model->id, 'Created test case: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Test case created.');
                    return $this->redirect(['default/view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $requirements = Requirement::find()->where(['project_id' => $project->id])->all();
        return $this->render('create', compact('model','requirements','project'));
    }

    public function actionView($id)
    {
        $project = User::getCurrentProject();
        $tc      = TestCase::find()->where(['id' => $id, 'project_id' => $project->id])->with(['requirement'])->one();
        if (!$tc) throw new \yii\web\NotFoundHttpException('Test case not found.');
        $executions = TestExecution::find()->where(['tc_id' => $id])->with(['executedBy','evidence'])->orderBy(['executed_at' => SORT_DESC])->all();
        $defects = Defect::find()->where(['tc_id' => $id])->all();
        return $this->render('view', compact('tc','executions','defects','project'));
    }

    public function actionDelete($id)
    {
        $project = User::getCurrentProject();
        $tc = TestCase::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$tc) throw new \yii\web\NotFoundHttpException('Test case not found.');

        // Only cases that have never been executed can be deleted (preserve execution history)
        $hasExecutions = TestExecution::find()->where(['tc_id' => $tc->id])->exists();
        if ($hasExecutions) {
            Yii::$app->session->setFlash('error', 'Cannot delete a test case with execution history. Deprecate it instead.');
            return $this->redirect(['default/view', 'id' => $tc->id]);
        }

        try {
            TestSuiteCase::deleteAll(['tc_id' => $tc->id]);
            TestRunCase::deleteAll(['tc_id' => $tc->id]);
            AuditHelper::log('testing', 'delete', 'test_case', $tc->id, 'Deleted test case: ' . $tc->title);
            $tc->delete();
            Yii::$app->session->setFlash('success', 'Test case deleted.');
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
        }
        return $this->redirect(['default/test-cases']);
    }

    // Review/Approve Test Cases
    public function actionReview()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $pending = TestCase::find()->where(['project_id' => $project->id, 'status' => ['draft', 'changes_requested']])->all();
        $review  = TestCase::find()->where(['project_id' => $project->id, 'status' => 'under_review'])->all();

        return $this->render('review', compact('pending','review','project','user'));
    }

    public function actionApproveCase($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $tc      = TestCase::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$tc) throw new \yii\web\NotFoundHttpException('Test case not found.');
        $action = Yii::$app->request->post('action');

        if ($action === 'approve') {
            $tc->status = 'approved';
            $tc->approved_by = $user->id;
            $tc->review_comments = Yii::$app->request->post('comments');
        } elseif ($action === 'review') {
            // Submit for review (draft or rework after changes requested)
            $tc->status = 'under_review';
            $tc->reviewed_by = $user->id;
        } elseif ($action === 'changes_requested') {
            $tc->status = 'changes_requested';
            $tc->review_comments = Yii::$app->request->post('comments');
        } else {
            $tc->status = 'draft';
            $tc->review_comments = Yii::$app->request->post('comments');
        }
        try {
            $tc->save(false);
            AuditHelper::log('testing', $action, 'test_case', $tc->id, 'Test case ' . $action . ': ' . $tc->title);

            // Notify the person who must act next
            if ($action === 'approve' || $action === 'changes_requested') {
                \app\components\NotificationService::notify([
                    'module'     => 'testing',
                    'event'      => $action === 'approve' ? 'case_approved' : 'case_changes_requested',
                    'entityType' => 'test_case',
                    'entityId'   => $tc->tc_id,
                    'projectId'  => $tc->project_id,
                    'actorId'    => $user->id,
                    'recipients' => ['users' => [$tc->created_by]],
                    'title'      => ($action === 'approve' ? 'Test case approved — ' : 'Changes requested — ') . $tc->tc_id,
                    'message'    => $user->full_name . ($action === 'approve'
                        ? ' approved your test case "' . $tc->title . '".'
                        : ' requested changes on "' . $tc->title . '". Comments: ' . Yii::$app->request->post('comments')),
                    'actionUrl'  => ['default/view', 'id' => $tc->id],
                    'data'       => ['new_status' => $tc->status],
                ]);
            } elseif ($action === 'review') {
                \app\components\NotificationService::notify([
                    'module'     => 'testing',
                    'event'      => 'case_submitted',
                    'entityType' => 'test_case',
                    'entityId'   => $tc->tc_id,
                    'projectId'  => $tc->project_id,
                    'actorId'    => $user->id,
                    'recipients' => ['users' => \app\components\NotificationService::usersWithProjectRole($tc->project_id, ['tl', 'pm'])],
                    'title'      => 'Test case ready for review — ' . $tc->tc_id,
                    'message'    => $user->full_name . ' submitted "' . $tc->title . '" for review.',
                    'actionUrl'  => ['default/view', 'id' => $tc->id],
                    'data'       => ['new_status' => 'under_review'],
                ]);
            }
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            return $this->redirect(['default/review']);
        }
        $labels = [
            'approve' => 'approved',
            'review' => 'submitted for review',
            'changes_requested' => 'returned with changes requested',
        ];
        Yii::$app->session->setFlash('success', 'Test case ' . ($labels[$action] ?? 'updated') . '.');
        return $this->redirect(['default/review']);
    }

    // Test Execution (Enhanced with evidence support)
    public function actionExecution()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $testCases = TestCase::find()->where(['project_id' => $project->id, 'status' => 'approved'])->with(['requirement'])->all();
        $cycles    = TestExecution::find()
            ->select(['execution_cycle'])->distinct()
            ->where(['project_id' => $project->id])->column();

        // Optional context: preselect a case (e.g. retest from a defect) and/or a run
        $preselectTcId = (int)Yii::$app->request->get('id') ?: null;
        $runId = (int)Yii::$app->request->get('run_id') ?: null;
        $run = null;
        if ($runId) {
            $run = TestRun::find()->where(['id' => $runId, 'project_id' => $project->id])->one();
            if ($run) {
                // Inside a run context only that run's approved cases are listed
                $runTcIds = $run->getRunCases()->select('tc_id')->column();
                if (!empty($runTcIds)) {
                    $testCases = TestCase::find()->where(['id' => $runTcIds, 'status' => 'approved'])->with(['requirement'])->all();
                }
            }
        }

        return $this->render('execution', compact('testCases','cycles','project','user','run','preselectTcId'));
    }

    public function actionExecuteCase()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $result = Yii::$app->request->post('result');
        if (!in_array($result, ['pass', 'fail', 'blocked', 'skipped'])) {
            return $this->asJson(['success' => false, 'error' => 'Invalid result.']);
        }

        $exec = new TestExecution();
        $exec->project_id      = $project->id;
        $exec->tc_id           = Yii::$app->request->post('tc_id');
        $exec->execution_cycle = Yii::$app->request->post('execution_cycle');
        $exec->build_version   = Yii::$app->request->post('build_version');
        $exec->environment     = Yii::$app->request->post('environment');
        $exec->result          = $result;
        $exec->actual_result   = Yii::$app->request->post('actual_result');
        $exec->notes           = Yii::$app->request->post('notes');
        $exec->executed_by     = $user->id;
        $exec->test_run_id     = Yii::$app->request->post('test_run_id') ?: null;

        // Failure analysis (§15): a defect is only created for genuine application defects
        $failureCause = Yii::$app->request->post('failure_cause');
        if ($result === 'fail' && $failureCause) {
            $exec->failure_cause = $failureCause;
        }

        try {
            if ($exec->save()) {
                $tc = TestCase::findOne($exec->tc_id);
                AuditHelper::log('testing', 'execute', 'test_execution', $exec->id, 'Executed test case: ' . ($tc ? $tc->title : '') . ' → ' . $exec->result);

                $defectId = null;
                $defectLinked = false;
                $verifiedDefects = [];

                if ($result === 'fail' && $failureCause === 'application_defect') {
                    // Link to existing open defect for this case instead of creating duplicates
                    $defect = Defect::find()
                        ->where(['project_id' => $project->id, 'tc_id' => $exec->tc_id])
                        ->andWhere(['in', 'status', ['open', 'in_progress']])
                        ->one();
                    if ($defect) {
                        $defect->execution_id = $exec->id;
                        $defect->save(false);
                        $defectLinked = true;
                    } else {
                        $defect = new Defect();
                        $defect->project_id  = $project->id;
                        $defect->tc_id       = $exec->tc_id;
                        $defect->execution_id= $exec->id;
                        $defect->title       = 'Defect from TC: ' . ($tc ? $tc->title : '');
                        $defect->description = $exec->actual_result;
                        $defect->severity    = 'major';
                        $defect->priority    = 'medium';
                        $defect->status      = 'open';
                        $defect->reported_by = $user->id;
                        $last = Defect::find()->where(['project_id' => $project->id])->orderBy(['id' => SORT_DESC])->one();
                        $next = $last ? ((int)substr($last->defect_id, 4)) + 1 : 1;
                        $defect->defect_id   = 'DEF-' . str_pad($next, 3, '0', STR_PAD_LEFT);
                        $defect->save(false);
                        AuditHelper::log('testing', 'create', 'defect', $defect->id, 'Defect created from failed execution: ' . $defect->defect_id);
                        \app\components\NotificationService::notify([
                            'module'     => 'testing',
                            'event'      => 'defect_created',
                            'entityType' => 'defect',
                            'entityId'   => $defect->defect_id,
                            'projectId'  => $project->id,
                            'actorId'    => $user->id,
                            'recipients' => ['users' => \app\components\NotificationService::usersWithProjectRole($project->id, ['tl', 'pm'])],
                            'title'      => 'New defect ' . $defect->defect_id . ' from failed test',
                            'message'    => 'A failed execution of ' . ($tc ? $tc->tc_id : 'a test case') . ' created defect "' . $defect->title . '". Please analyze and assign it.',
                            'actionUrl'  => ['default/view-defect', 'id' => $defect->id],
                            'data'       => ['new_status' => 'open'],
                        ]);
                    }
                    $defectId = $defect->id;
                }

                // Retest pass (§16): a passing re-execution verifies defects awaiting retest
                if ($result === 'pass') {
                    $fixedDefects = Defect::find()
                        ->where(['project_id' => $project->id, 'tc_id' => $exec->tc_id, 'status' => 'fixed'])
                        ->all();
                    foreach ($fixedDefects as $fd) {
                        $fd->status = 'verified';
                        $fd->save(false);
                        AuditHelper::log('testing', 'status_change', 'defect', $fd->id, 'Defect verified via retest pass: ' . $fd->defect_id);
                        $verifiedDefects[] = $fd->defect_id;
                    }
                }

                // Update test run case status if linked to a run
                if ($exec->test_run_id) {
                    $runCase = TestRunCase::find()->where([
                        'run_id' => $exec->test_run_id,
                        'tc_id' => $exec->tc_id
                    ])->one();
                    if ($runCase) {
                        $runCase->status = $result === 'pass' ? 'pass' : ($result === 'fail' ? 'fail' : $result);
                        $runCase->execution_id = $exec->id;
                        $runCase->save(false);

                        // Update run stats
                        $run = TestRun::findOne($exec->test_run_id);
                        if ($run) $run->updateStats();
                    }
                }

                return $this->asJson([
                    'success' => true,
                    'execution_id' => $exec->id,
                    'defect_id' => $defectId,
                    'defect_linked' => $defectLinked,
                    'verified_defects' => $verifiedDefects,
                ]);
            }
            return $this->asJson(['success' => false, 'error' => 'Validation failed: ' . json_encode($exec->getErrors())]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Failure analysis (§15) — save/udpate the failure cause for a failed
     * execution and optionally create/link a defect afterwards.
     */
    public function actionAnalyzeFailure()
    {
        $project = User::getCurrentProject();
        $execId = Yii::$app->request->post('execution_id');
        $cause  = Yii::$app->request->post('failure_cause');

        $exec = TestExecution::find()->where(['id' => $execId, 'project_id' => $project->id])->one();
        if (!$exec) return $this->asJson(['success' => false, 'error' => 'Execution not found.']);
        if ($exec->result !== 'fail') return $this->asJson(['success' => false, 'error' => 'Only failed executions can be analyzed.']);
        if (!array_key_exists($cause, TestExecution::getFailureCauseOptions())) {
            return $this->asJson(['success' => false, 'error' => 'Invalid failure cause.']);
        }

        $exec->failure_cause = $cause;
        try {
            $exec->save(false);
            AuditHelper::log('testing', 'failure_analysis', 'test_execution', $exec->id, 'Failure analyzed: ' . $cause);
            return $this->asJson(['success' => true, 'needs_defect' => $cause === 'application_defect']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // ============================================================
    // TEST PLANS
    // ============================================================

    public function actionPlanIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $dataProvider = new ActiveDataProvider([
            'query' => TestPlan::find()->where(['project_id' => $project->id])->with(['owner','runs']),
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        return $this->render('plan-index', compact('dataProvider','project'));
    }

    public function actionPlanCreate()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $model = new TestPlan();
        $model->project_id = $project->id;
        $model->created_by = $user->id;
        $model->owner_id   = $user->id;
        $model->status     = TestPlan::STATUS_DRAFT;
        $model->plan_id    = TestPlan::generatePlanId($project->id);

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'create', 'test_plan', $model->id, 'Created test plan: ' . $model->name);
                    Yii::$app->session->setFlash('success', 'Test plan created.');
                    return $this->redirect(['default/plan-view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $members = $this->getMembers($project->id);
        return $this->render('plan-create', compact('model','project','members'));
    }

    public function actionPlanView($id)
    {
        $project = User::getCurrentProject();
        $plan    = TestPlan::find()->where(['id' => $id, 'project_id' => $project->id])->with(['owner','suites','runs'])->one();
        if (!$plan) throw new \yii\web\NotFoundHttpException('Test plan not found.');

        $suites = TestSuite::find()->where(['project_id' => $project->id])->all();
        $linkedSuiteIds = $plan->getSuites()->select('id')->column();

        return $this->render('plan-view', compact('plan','project','suites','linkedSuiteIds'));
    }

    public function actionPlanEdit($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $model   = TestPlan::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$model) throw new \yii\web\NotFoundHttpException('Test plan not found.');

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'update', 'test_plan', $model->id, 'Updated test plan: ' . $model->name);
                    Yii::$app->session->setFlash('success', 'Test plan updated.');
                    return $this->redirect(['default/plan-view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $members = $this->getMembers($project->id);
        return $this->render('plan-edit', compact('model','project','members'));
    }

    public function actionPlanDelete($id)
    {
        $project = User::getCurrentProject();
        $model = TestPlan::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if ($model) {
            AuditHelper::log('testing', 'delete', 'test_plan', $model->id, 'Deleted test plan: ' . $model->name);
            $model->delete();
            Yii::$app->session->setFlash('success', 'Test plan deleted.');
        }
        return $this->redirect(['default/plan-index']);
    }

    /**
     * Plan lifecycle transitions (draft → approved → active → completed, archived)
     */
    public function actionPlanUpdateStatus()
    {
        $project = User::getCurrentProject();
        $id     = Yii::$app->request->post('id');
        $status = Yii::$app->request->post('status');

        $plan = TestPlan::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$plan) return $this->asJson(['success' => false, 'error' => 'Plan not found.']);
        if (!$plan->canTransitionTo($status)) {
            return $this->asJson(['success' => false, 'error' => "Cannot move plan from '{$plan->status}' to '{$status}'."]);
        }

        $oldStatus = $plan->status;
        $plan->status = $status;
        try {
            if ($plan->save(false)) {
                AuditHelper::log('testing', 'status_change', 'test_plan', $plan->id, 'Plan status: ' . $oldStatus . ' → ' . $status);
                return $this->asJson(['success' => true, 'status' => $status]);
            }
            return $this->asJson(['success' => false, 'error' => 'Save failed.']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionPlanSaveSuite()
    {
        $planId  = Yii::$app->request->post('plan_id');
        $suiteId = Yii::$app->request->post('suite_id');

        $existing = TestPlanSuite::find()->where(['plan_id' => $planId, 'suite_id' => $suiteId])->one();
        if ($existing) {
            return $this->asJson(['success' => true, 'message' => 'Suite already linked.']);
        }

        $model = new TestPlanSuite();
        $model->plan_id = $planId;
        $model->suite_id = $suiteId;
        $model->sort_order = TestPlanSuite::find()->where(['plan_id' => $planId])->count();

        if ($model->save()) {
            return $this->asJson(['success' => true]);
        }
        return $this->asJson(['success' => false, 'error' => $model->getFirstError('suite_id')]);
    }

    public function actionPlanRemoveSuite()
    {
        $planId  = Yii::$app->request->post('plan_id');
        $suiteId = Yii::$app->request->post('suite_id');

        $model = TestPlanSuite::find()->where(['plan_id' => $planId, 'suite_id' => $suiteId])->one();
        if ($model) {
            $model->delete();
            return $this->asJson(['success' => true]);
        }
        return $this->asJson(['success' => false, 'error' => 'Not found.']);
    }

    // ============================================================
    // TEST SUITES
    // ============================================================

    public function actionSuiteIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $dataProvider = new ActiveDataProvider([
            'query' => TestSuite::find()->where(['project_id' => $project->id, 'parent_id' => null])->with(['children','testCases']),
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['sort_order' => SORT_ASC]],
        ]);

        return $this->render('suite-index', compact('dataProvider','project'));
    }

    public function actionSuiteCreate()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $model = new TestSuite();
        $model->project_id = $project->id;
        $model->created_by = $user->id;
        $model->suite_id   = TestSuite::generateSuiteId($project->id);

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'create', 'test_suite', $model->id, 'Created test suite: ' . $model->name);
                    Yii::$app->session->setFlash('success', 'Test suite created.');
                    return $this->redirect(['default/suite-view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $parentSuites = TestSuite::find()->where(['project_id' => $project->id, 'parent_id' => null])->all();
        return $this->render('suite-create', compact('model','project','parentSuites'));
    }

    public function actionSuiteView($id)
    {
        $project = User::getCurrentProject();
        $suite   = TestSuite::find()->where(['id' => $id, 'project_id' => $project->id])->with(['parent','children','testCases'])->one();
        if (!$suite) throw new \yii\web\NotFoundHttpException('Test suite not found.');

        $allCases = TestCase::find()->where(['project_id' => $project->id])->all();
        $linkedCaseIds = $suite->getTestCases()->select('id')->column();

        return $this->render('suite-view', compact('suite','project','allCases','linkedCaseIds'));
    }

    public function actionSuiteEdit($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $model   = TestSuite::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$model) throw new \yii\web\NotFoundHttpException('Test suite not found.');

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'update', 'test_suite', $model->id, 'Updated test suite: ' . $model->name);
                    Yii::$app->session->setFlash('success', 'Test suite updated.');
                    return $this->redirect(['default/suite-view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $parentSuites = TestSuite::find()->where(['project_id' => $project->id, 'parent_id' => null, 'id' => ['!=', $id]])->all();
        return $this->render('suite-edit', compact('model','project','parentSuites'));
    }

    public function actionSuiteDelete($id)
    {
        $project = User::getCurrentProject();
        $model = TestSuite::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if ($model) {
            AuditHelper::log('testing', 'delete', 'test_suite', $model->id, 'Deleted test suite: ' . $model->name);
            $model->delete();
            Yii::$app->session->setFlash('success', 'Test suite deleted.');
        }
        return $this->redirect(['default/suite-index']);
    }

    public function actionSuiteSaveCase()
    {
        $suiteId = Yii::$app->request->post('suite_id');
        $tcId    = Yii::$app->request->post('tc_id');

        $existing = TestSuiteCase::find()->where(['suite_id' => $suiteId, 'tc_id' => $tcId])->one();
        if ($existing) {
            return $this->asJson(['success' => true, 'message' => 'Test case already in suite.']);
        }

        $model = new TestSuiteCase();
        $model->suite_id = $suiteId;
        $model->tc_id = $tcId;
        $model->sort_order = TestSuiteCase::find()->where(['suite_id' => $suiteId])->count();

        if ($model->save()) {
            return $this->asJson(['success' => true]);
        }
        return $this->asJson(['success' => false, 'error' => $model->getFirstError('tc_id')]);
    }

    public function actionSuiteRemoveCase()
    {
        $suiteId = Yii::$app->request->post('suite_id');
        $tcId    = Yii::$app->request->post('tc_id');

        $model = TestSuiteCase::find()->where(['suite_id' => $suiteId, 'tc_id' => $tcId])->one();
        if ($model) {
            $model->delete();
            return $this->asJson(['success' => true]);
        }
        return $this->asJson(['success' => false, 'error' => 'Not found.']);
    }

    // ============================================================
    // TEST RUNS
    // ============================================================

    public function actionRunIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $dataProvider = new ActiveDataProvider([
            'query' => TestRun::find()->where(['project_id' => $project->id])->with(['plan','executedBy']),
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        return $this->render('run-index', compact('dataProvider','project'));
    }

    public function actionRunCreate()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $model = new TestRun();
        $model->project_id = $project->id;
        $model->created_by = $user->id;
        $model->status     = TestRun::STATUS_DRAFT;
        $model->run_id     = TestRun::generateRunId($project->id);

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'create', 'test_run', $model->id, 'Created test run: ' . $model->name);
                    Yii::$app->session->setFlash('success', 'Test run created.');
                    return $this->redirect(['default/run-view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        // Runs can be created for approved or active plans (approved = ready for execution)
        $plans = TestPlan::find()->where(['project_id' => $project->id, 'status' => [TestPlan::STATUS_APPROVED, TestPlan::STATUS_ACTIVE]])->all();
        $members = $this->getMembers($project->id);
        $preselectPlanId = (int)Yii::$app->request->get('plan_id') ?: null;
        if ($preselectPlanId) $model->plan_id = $preselectPlanId;
        return $this->render('run-create', compact('model','project','plans','members'));
    }

    public function actionRunView($id)
    {
        $project = User::getCurrentProject();
        $run     = TestRun::find()->where(['id' => $id, 'project_id' => $project->id])->with(['plan','executedBy','runCases.testCase','runCases.assignedTo'])->one();
        if (!$run) throw new \yii\web\NotFoundHttpException('Test run not found.');

        $allCases = TestCase::find()->where(['project_id' => $project->id, 'status' => 'approved'])->all();
        $linkedCaseIds = $run->getRunCases()->select('tc_id')->column();

        return $this->render('run-view', compact('run','project','allCases','linkedCaseIds'));
    }

    public function actionRunEdit($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $model   = TestRun::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$model) throw new \yii\web\NotFoundHttpException('Test run not found.');

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'update', 'test_run', $model->id, 'Updated test run: ' . $model->name);
                    Yii::$app->session->setFlash('success', 'Test run updated.');
                    return $this->redirect(['default/run-view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $plans = TestPlan::find()->where(['project_id' => $project->id])->all();
        $members = $this->getMembers($project->id);
        return $this->render('run-edit', compact('model','project','plans','members'));
    }

    public function actionRunDelete($id)
    {
        $project = User::getCurrentProject();
        $model = TestRun::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if ($model) {
            AuditHelper::log('testing', 'delete', 'test_run', $model->id, 'Deleted test run: ' . $model->name);
            $model->delete();
            Yii::$app->session->setFlash('success', 'Test run deleted.');
        }
        return $this->redirect(['default/run-index']);
    }

    public function actionRunSaveCase()
    {
        $runId = Yii::$app->request->post('run_id');
        $tcId  = Yii::$app->request->post('tc_id');
        $executionType = Yii::$app->request->post('execution_type') ?: 'manual';
        $assignedTo = Yii::$app->request->post('assigned_to') ?: null;

        $existing = TestRunCase::find()->where(['run_id' => $runId, 'tc_id' => $tcId])->one();
        if ($existing) {
            return $this->asJson(['success' => true, 'message' => 'Test case already in run.']);
        }

        $model = new TestRunCase();
        $model->run_id = $runId;
        $model->tc_id = $tcId;
        $model->execution_type = $executionType;
        $model->assigned_to = $assignedTo;
        $model->status = 'not_run';
        $model->sort_order = TestRunCase::find()->where(['run_id' => $runId])->count();

        if ($model->save()) {
            // Update run total
            $run = TestRun::findOne($runId);
            if ($run) $run->updateStats();
            return $this->asJson(['success' => true]);
        }
        return $this->asJson(['success' => false, 'error' => $model->getFirstError('tc_id')]);
    }

    public function actionRunRemoveCase()
    {
        $runId = Yii::$app->request->post('run_id');
        $tcId  = Yii::$app->request->post('tc_id');

        $model = TestRunCase::find()->where(['run_id' => $runId, 'tc_id' => $tcId])->one();
        if ($model) {
            $model->delete();
            $run = TestRun::findOne($runId);
            if ($run) $run->updateStats();
            return $this->asJson(['success' => true]);
        }
        return $this->asJson(['success' => false, 'error' => 'Not found.']);
    }

    /**
     * Start a run (fixes run-view Start buttons) — draft/planned → in_progress
     */
    public function actionRunStart()
    {
        $project = User::getCurrentProject();
        $id = Yii::$app->request->post('id');

        $run = TestRun::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$run) return $this->asJson(['success' => false, 'error' => 'Run not found.']);
        if (!$run->canTransitionTo(TestRun::STATUS_IN_PROGRESS)) {
            return $this->asJson(['success' => false, 'error' => "Run cannot be started from '{$run->status}'."]);
        }

        $run->status = TestRun::STATUS_IN_PROGRESS;
        if (!$run->started_at) {
            $run->started_at = date('Y-m-d H:i:s');
            $run->executed_by = Yii::$app->user->id;
        }
        try {
            if ($run->save(false)) {
                AuditHelper::log('testing', 'status_change', 'test_run', $run->id, 'Run started: ' . $run->name);
                return $this->asJson(['success' => true, 'status' => $run->status]);
            }
            return $this->asJson(['success' => false, 'error' => 'Save failed.']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionRunUpdateStatus()
    {
        $project = User::getCurrentProject();
        $id     = Yii::$app->request->post('id');
        $status = Yii::$app->request->post('status');

        $run = TestRun::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$run) return $this->asJson(['success' => false, 'error' => 'Run not found.']);
        if (!$run->canTransitionTo($status)) {
            return $this->asJson(['success' => false, 'error' => "Cannot move run from '{$run->status}' to '{$status}'."]);
        }

        $oldStatus = $run->status;
        $run->status = $status;

        if ($status === TestRun::STATUS_IN_PROGRESS && !$run->started_at) {
            $run->started_at = date('Y-m-d H:i:s');
            $run->executed_by = Yii::$app->user->id;
        }
        if ($status === TestRun::STATUS_COMPLETED) {
            $run->completed_at = date('Y-m-d H:i:s');
        }
        if ($status === TestRun::STATUS_CLOSED) {
            // Closure (§20): requires completed first, stores review notes
            $run->closed_at = date('Y-m-d H:i:s');
            $run->review_notes = Yii::$app->request->post('review_notes');
        }

        try {
            if ($run->save(false)) {
                AuditHelper::log('testing', 'status_change', 'test_run', $run->id, 'Run status: ' . $oldStatus . ' → ' . $status);
                $response = ['success' => true, 'status' => $status];
                if ($status === TestRun::STATUS_COMPLETED) {
                    $response['exit_evaluation'] = $run->getExitEvaluation();
                }
                return $this->asJson($response);
            }
            return $this->asJson(['success' => false, 'error' => 'Save failed.']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionRunUpdateCaseStatus()
    {
        $rcId   = Yii::$app->request->post('rc_id');
        $status = Yii::$app->request->post('status');

        if (!in_array($status, ['not_run', 'in_progress', 'pass', 'fail', 'blocked', 'skipped'])) {
            return $this->asJson(['success' => false, 'error' => 'Invalid status.']);
        }

        $runCase = TestRunCase::findOne($rcId);
        if (!$runCase) return $this->asJson(['success' => false, 'error' => 'Run case not found.']);

        $oldStatus = $runCase->status;
        $runCase->status = $status;

        try {
            if ($runCase->save(false)) {
                // Update run stats
                $run = TestRun::findOne($runCase->run_id);
                if ($run) $run->updateStats();
                
                AuditHelper::log('testing', 'status_change', 'test_run_case', $runCase->id, 'Run case status: ' . $oldStatus . ' → ' . $status);
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'error' => 'Save failed.']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // ============================================================
    // TEST EVIDENCE
    // ============================================================

    public function actionEvidenceUpload()
    {
        $project = User::getCurrentProject();
        $executionId = Yii::$app->request->post('execution_id');
        $evidenceType = Yii::$app->request->post('evidence_type') ?: 'attachment';
        $description = Yii::$app->request->post('description');

        // Verify the execution belongs to the current project
        $exec = TestExecution::find()->where(['id' => $executionId, 'project_id' => $project->id])->one();
        if (!$exec) {
            return $this->asJson(['success' => false, 'error' => 'Execution not found.']);
        }

        $file = UploadedFile::getInstanceByName('evidence_file');
        if (!$file) {
            return $this->asJson(['success' => false, 'error' => 'No file uploaded.']);
        }

        $allowedExtensions = ['png','jpg','jpeg','gif','webp','pdf','txt','log','csv','json','xml','zip','mp4','webm','doc','docx','xls','xlsx','har'];
        $ext = strtolower($file->extension);
        if (!in_array($ext, $allowedExtensions)) {
            return $this->asJson(['success' => false, 'error' => 'File type not allowed: .' . $ext]);
        }
        if ($file->size > 20 * 1024 * 1024) {
            return $this->asJson(['success' => false, 'error' => 'File exceeds the 20MB limit.']);
        }

        $uploadPath = Yii::$app->basePath . '/web/uploads/test-evidence';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0777, true)) {
            return $this->asJson(['success' => false, 'error' => 'Failed to create upload directory.']);
        }

        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->baseName);
        $fileName = 'evidence_' . (int)$executionId . '_' . time() . '_' . $safeBase . '.' . $ext;
        $filePath = $uploadPath . '/' . $fileName;

        if ($file->saveAs($filePath)) {
            $model = new TestEvidence();
            $model->execution_id = $executionId;
            $model->evidence_type = $evidenceType;
            $model->file_path = '/uploads/test-evidence/' . $fileName;
            $model->file_name = $file->baseName . '.' . $file->extension;
            $model->file_size = $file->size;
            $model->mime_type = $file->type;
            $model->description = $description;
            $model->created_by = Yii::$app->user->id;

            if ($model->save()) {
                // Update evidence count on execution
                $exec->evidence_count = TestEvidence::find()->where(['execution_id' => $executionId])->count();
                $exec->save(false);
                return $this->asJson(['success' => true, 'evidence_id' => $model->id]);
            }
            return $this->asJson(['success' => false, 'error' => $model->getFirstError('file_name')]);
        }
        return $this->asJson(['success' => false, 'error' => 'Failed to save file.']);
    }

    public function actionEvidenceDownload($id)
    {
        $project = User::getCurrentProject();
        $model = TestEvidence::findOne($id);
        if (!$model) throw new \yii\web\NotFoundHttpException('Evidence not found.');

        // Verify access via the parent execution's project
        $exec = TestExecution::find()->where(['id' => $model->execution_id, 'project_id' => $project->id])->one();
        if (!$exec) throw new \yii\web\NotFoundHttpException('Evidence not found.');

        $filePath = Yii::$app->basePath . '/web' . $model->file_path;
        if (!file_exists($filePath)) throw new \yii\web\NotFoundHttpException('File missing on disk.');

        return Yii::$app->response->sendFile($filePath, $model->file_name, [
            'mimeType' => $model->mime_type ?: 'application/octet-stream',
        ]);
    }

    public function actionEvidenceDelete($id)
    {
        $model = TestEvidence::findOne($id);
        if ($model) {
            $filePath = Yii::$app->basePath . '/web' . $model->file_path;
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $executionId = $model->execution_id;
            $model->delete();

            // Update evidence count
            $exec = TestExecution::findOne($executionId);
            if ($exec) {
                $exec->evidence_count = TestEvidence::find()->where(['execution_id' => $executionId])->count();
                $exec->save(false);
            }
            return $this->asJson(['success' => true]);
        }
        return $this->asJson(['success' => false, 'error' => 'Not found.']);
    }

    // ============================================================
    // DEFECTS (Existing - Preserved)
    // ============================================================

    public function actionDefects()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $query  = Defect::find()->where(['project_id' => $project->id]);
        $status = Yii::$app->request->get('status');
        if ($status) $query->andWhere(['status' => $status]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query->with(['reportedBy','assignedTo']),
            'pagination' => ['pageSize' => 20],
        ]);

        $stats = [
            'open'      => Defect::find()->where(['project_id' => $project->id, 'status' => 'open'])->count(),
            'in_progress'=> Defect::find()->where(['project_id' => $project->id, 'status' => 'in_progress'])->count(),
            'fixed'     => Defect::find()->where(['project_id' => $project->id, 'status' => 'fixed'])->count(),
            'closed'    => Defect::find()->where(['project_id' => $project->id, 'status' => 'closed'])->count(),
        ];

        return $this->render('defects', compact('dataProvider','stats','project','user'));
    }

    public function actionCreateDefect()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $model = new Defect();
        $model->project_id  = $project->id;
        $model->reported_by = $user->id;
        $model->status      = 'open';

        $last = Defect::find()->where(['project_id' => $project->id])->orderBy(['id' => SORT_DESC])->one();
        $next = $last ? ((int)substr($last->defect_id, 4)) + 1 : 1;
        $model->defect_id = 'DEF-' . str_pad($next, 3, '0', STR_PAD_LEFT);

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'create', 'defect', $model->id, 'Created defect: ' . $model->title);
                    $defectRecipients = \app\components\NotificationService::usersWithProjectRole($project->id, ['tl', 'pm']);
                    if ($model->assigned_to) $defectRecipients[] = (int)$model->assigned_to;
                    \app\components\NotificationService::notify([
                        'module'     => 'testing',
                        'event'      => 'defect_created',
                        'entityType' => 'defect',
                        'entityId'   => $model->defect_id,
                        'projectId'  => $project->id,
                        'actorId'    => $user->id,
                        'recipients' => ['users' => $defectRecipients],
                        'title'      => 'New defect ' . $model->defect_id,
                        'message'    => $user->full_name . ' logged defect "' . $model->title . '" (' . $model->severity . '). Please analyze and assign it.',
                        'actionUrl'  => ['default/view-defect', 'id' => $model->id],
                        'data'       => ['new_status' => 'open'],
                    ]);
                    Yii::$app->session->setFlash('success', 'Defect logged successfully.');
                    return $this->redirect(['default/defects']);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $members = $this->getMembers($project->id);
        $testCases = TestCase::find()->where(['project_id' => $project->id])->all();
        return $this->render('create-defect', compact('model','members','testCases','project'));
    }

    public function actionViewDefect($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $defect  = Defect::find()->where(['id' => $id, 'project_id' => $project->id])->with(['reportedBy','assignedTo','tc','tcExecution'])->one();
        if (!$defect) throw new \yii\web\NotFoundHttpException('Defect not found.');

        $executions = [];
        if ($defect->tc_id) {
            $executions = TestExecution::find()->where(['tc_id' => $defect->tc_id])->with(['executedBy'])->orderBy(['executed_at' => SORT_DESC])->all();
        }

        return $this->render('view-defect', compact('defect','executions','project','user'));
    }

    public function actionUpdateDefect($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $model   = Defect::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$model) throw new \yii\web\NotFoundHttpException('Defect not found.');

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('testing', 'update', 'defect', $model->id, 'Updated defect: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Defect updated successfully.');
                    return $this->redirect(['default/view-defect', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $members = $this->getMembers($project->id);
        $testCases = TestCase::find()->where(['project_id' => $project->id])->all();
        return $this->render('update-defect', compact('model','members','testCases','project'));
    }

    public function actionUpdateDefectStatus()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $id      = Yii::$app->request->post('id');
        $status  = Yii::$app->request->post('status');
        $rootCause = Yii::$app->request->post('root_cause');
        $fixNotes  = Yii::$app->request->post('fix_notes');

        $defect = Defect::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$defect) return $this->asJson(['success' => false, 'error' => 'Defect not found.']);
        if (!$defect->canTransitionTo($status)) {
            return $this->asJson(['success' => false, 'error' => "Cannot move defect from '{$defect->status}' to '{$status}'."]);
        }

        $oldStatus = $defect->status;
        $defect->status = $status;
        if ($rootCause) $defect->root_cause = $rootCause;
        if ($fixNotes)  $defect->fix_notes = $fixNotes;
        if ($status === 'in_progress' && !$defect->assigned_to) {
            $defect->assigned_to = $user->id;
        }
        try {
            if ($defect->save(false)) {
                AuditHelper::log('testing', 'status_change', 'defect', $defect->id, 'Defect status: ' . $oldStatus . ' → ' . $status);

                // Retest (§16): when a fix is ready, send the linked run cases back to not_run
                if ($status === 'fixed' && $defect->tc_id) {
                    $runCases = TestRunCase::find()->where(['tc_id' => $defect->tc_id, 'status' => 'fail'])->all();
                    $touchedRuns = [];
                    foreach ($runCases as $rc) {
                        $rc->status = 'not_run';
                        $rc->save(false);
                        $touchedRuns[$rc->run_id] = true;
                    }
                    foreach (array_keys($touchedRuns) as $runId) {
                        $run = TestRun::findOne($runId);
                        if ($run) $run->updateStats();
                    }
                }

                // Notify the reporter that the fix is ready for retest
                if ($status === 'fixed' && $defect->reported_by) {
                    \app\components\NotificationService::notify([
                        'module'     => 'testing',
                        'event'      => 'defect_fixed',
                        'entityType' => 'defect',
                        'entityId'   => $defect->defect_id,
                        'projectId'  => $project->id,
                        'actorId'    => $user->id,
                        'recipients' => ['users' => [$defect->reported_by]],
                        'title'      => 'Defect fixed, ready for retest — ' . $defect->defect_id,
                        'message'    => $user->full_name . ' marked defect "' . $defect->title . '" as fixed. Please retest the linked test case.',
                        'actionUrl'  => ['default/view-defect', 'id' => $defect->id],
                        'data'       => ['old_status' => $oldStatus, 'new_status' => 'fixed'],
                    ]);
                }

                return $this->asJson(['success' => true, 'ready_for_retest' => $status === 'fixed']);
            }
            return $this->asJson(['success' => false, 'error' => 'Save failed.']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // ============================================================
    // REPORTS (Existing - Enhanced)
    // ============================================================

    public function actionStrReport()
    {
        $project = User::getCurrentProject();
        $executions = Yii::$app->db->createCommand('
            SELECT tc.tc_id, tc.title, te.execution_cycle, te.build_version, te.environment,
                   te.result, te.executed_at, u.full_name as tester_name, te.actual_result
            FROM test_executions te
            JOIN test_cases tc ON tc.id = te.tc_id
            LEFT JOIN users u ON u.id = te.executed_by
            WHERE te.project_id = :pid
            ORDER BY te.execution_cycle, tc.tc_id
        ', [':pid' => $project->id])->queryAll();

        $defectStats = Yii::$app->db->createCommand('
            SELECT severity, status, COUNT(*) as cnt FROM defects
            WHERE project_id = :pid GROUP BY severity, status
        ', [':pid' => $project->id])->queryAll();

        return $this->render('str-report', compact('executions','defectStats','project'));
    }

    /**
     * The standalone dashboard was merged into the guided landing overview
     * (single-page workflow status). Keep the route as a redirect so old
     * links keep working.
     */
    public function actionTestDashboard()
    {
        return $this->redirect(['default/index']);
    }

    // ============================================================
    // AUTOMATION (Phase 2 — tool-agnostic adapter architecture)
    // ============================================================

    public function actionAutomation()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $toolTypes = array_keys(AutomationMapping::getAutomationToolOptions());
        $tools = ToolIntegration::find()
            ->where(['tool_type' => $toolTypes, 'is_active' => 1])
            ->andWhere(['or', ['project_id' => $project->id], ['project_id' => null]])
            ->all();

        // Availability probe for tools that have an adapter implementation
        $availability = [];
        foreach (AutomationAdapter::getSupportedTools() as $supported) {
            $adapter = AutomationAdapter::for($supported);
            $availability[$supported] = $adapter ? $adapter->isAvailable() : [false, 'No adapter.'];
        }

        $mappings = AutomationMapping::find()
            ->where(['project_id' => $project->id])
            ->with(['testCase'])
            ->orderBy(['id' => SORT_DESC])
            ->all();

        $jobs = AutomationJob::find()
            ->where(['project_id' => $project->id])
            ->with(['run', 'queuedBy'])
            ->orderBy(['id' => SORT_DESC])
            ->limit(20)
            ->all();

        $mappedCases = AutomationMapping::find()
            ->where(['project_id' => $project->id, 'is_active' => 1])
            ->select('tc_id')->column();

        // Cases available for new mappings
        $testCases = TestCase::find()
            ->where(['project_id' => $project->id, 'status' => ['approved', 'active', 'draft', 'under_review']])
            ->orderBy(['tc_id' => SORT_ASC])
            ->all();

        return $this->render('automation', compact('project', 'user', 'tools', 'availability', 'mappings', 'jobs', 'mappedCases', 'testCases'));
    }

    public function actionMappingSave()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $id = Yii::$app->request->post('id');
        if ($id) {
            $model = AutomationMapping::find()->where(['id' => $id, 'project_id' => $project->id])->one();
            if (!$model) return $this->asJson(['success' => false, 'error' => 'Mapping not found.']);
        } else {
            $model = new AutomationMapping();
            $model->project_id = $project->id;
            $model->created_by = $user->id;
        }

        $model->tc_id           = Yii::$app->request->post('tc_id');
        $model->tool_type       = Yii::$app->request->post('tool_type');
        $model->test_file       = Yii::$app->request->post('test_file');
        $model->test_identifier = Yii::$app->request->post('test_identifier');
        $model->is_active       = (int)(bool)Yii::$app->request->post('is_active', 1);

        $config = trim((string)Yii::$app->request->post('config', ''));
        if ($config !== '') {
            if (json_decode($config, true) === null && json_last_error() !== JSON_ERROR_NONE) {
                return $this->asJson(['success' => false, 'error' => 'Config must be valid JSON.']);
            }
            $model->config = $config;
        } else {
            $model->config = null;
        }

        // Verify the test case belongs to this project
        $tc = TestCase::find()->where(['id' => $model->tc_id, 'project_id' => $project->id])->one();
        if (!$tc) return $this->asJson(['success' => false, 'error' => 'Test case not found.']);

        try {
            if ($model->save()) {
                // Keep the case's automation_status in sync with its active mappings
                $hasActive = AutomationMapping::find()
                    ->where(['tc_id' => $tc->id, 'is_active' => 1])
                    ->exists();
                $tc->automation_status = $hasActive ? 'automated' : 'not_automated';
                $tc->save(false);

                AuditHelper::log('testing', $id ? 'update' : 'create', 'automation_mapping', $model->id,
                    'Automation mapping: ' . $tc->tc_id . ' ↔ ' . $model->tool_type);
                return $this->asJson(['success' => true, 'id' => $model->id]);
            }
            return $this->asJson(['success' => false, 'error' => json_encode($model->getErrors())]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionMappingDelete()
    {
        $project = User::getCurrentProject();
        $id = Yii::$app->request->post('id');

        $model = AutomationMapping::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$model) return $this->asJson(['success' => false, 'error' => 'Mapping not found.']);

        $tcId = $model->tc_id;
        try {
            AuditHelper::log('testing', 'delete', 'automation_mapping', $model->id, 'Automation mapping removed');
            $model->delete();

            $hasActive = AutomationMapping::find()->where(['tc_id' => $tcId, 'is_active' => 1])->exists();
            if (!$hasActive) {
                $tc = TestCase::findOne($tcId);
                if ($tc) {
                    $tc->automation_status = 'not_automated';
                    $tc->save(false);
                }
            }
            return $this->asJson(['success' => true]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Dispatch automated execution for a test run (async via Node.js runner).
     */
    public function actionRunAutomate()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $runId   = Yii::$app->request->post('id');

        $run = TestRun::find()->where(['id' => $runId, 'project_id' => $project->id])->one();
        if (!$run) return $this->asJson(['success' => false, 'error' => 'Run not found.']);
        if (!in_array($run->status, [TestRun::STATUS_PLANNED, TestRun::STATUS_IN_PROGRESS])) {
            return $this->asJson(['success' => false, 'error' => 'Run must be planned or in progress to automate.']);
        }

        // Run cases still pending, grouped by mapped tool
        $runCases = TestRunCase::find()
            ->where(['run_id' => $run->id, 'status' => ['not_run', 'in_progress']])
            ->all();
        if (empty($runCases)) {
            return $this->asJson(['success' => false, 'error' => 'No pending cases in this run.']);
        }

        $tcIds = array_map(function ($rc) { return $rc->tc_id; }, $runCases);
        $mappings = AutomationMapping::find()
            ->where(['project_id' => $project->id, 'is_active' => 1, 'tc_id' => $tcIds])
            ->all();

        $mappingByTc = [];
        foreach ($mappings as $m) {
            $mappingByTc[$m->tc_id][] = $m;
        }

        $casesByTool = [];
        $unmapped = [];
        foreach ($runCases as $rc) {
            $tcMappings = $mappingByTc[$rc->tc_id] ?? [];
            if (empty($tcMappings)) {
                $unmapped[] = $rc->tc_id;
                continue;
            }
            foreach ($tcMappings as $m) {
                $casesByTool[$m->tool_type][] = [
                    'tc_id'           => $rc->tc_id,
                    'run_case_id'     => $rc->id,
                    'test_file'       => $m->test_file,
                    'test_identifier' => $m->test_identifier,
                    'config'          => $m->getConfigArray(),
                ];
            }
        }

        if (empty($casesByTool)) {
            return $this->asJson(['success' => false, 'error' => 'No pending cases have automation mappings.']);
        }

        $jobs = [];
        $errors = [];
        foreach ($casesByTool as $toolType => $cases) {
            $adapter = AutomationAdapter::for($toolType);
            if (!$adapter) {
                $errors[] = ucfirst($toolType) . ': no adapter implementation yet.';
                continue;
            }
            list($ok, $message) = $adapter->validateConfiguration($project->id);
            if (!$ok) {
                $errors[] = $message;
                continue;
            }

            $job = new AutomationJob();
            $job->project_id  = $project->id;
            $job->test_run_id = $run->id;
            $job->tool_type   = $toolType;
            $job->status      = AutomationJob::STATUS_QUEUED;
            $job->total       = count($cases);
            $job->queued_by   = $user->id;
            $job->payload     = json_encode($adapter->buildPayload($job, $cases, $adapter->getToolConfig($project->id)));

            try {
                if ($job->save()) {
                    list($dispatched, $dispatchMessage) = $adapter->executeTestRun($job);
                    if (!$dispatched) {
                        $job->status = AutomationJob::STATUS_FAILED;
                        $job->error  = $dispatchMessage;
                        $job->finished_at = date('Y-m-d H:i:s');
                        $job->save(false);
                        $errors[] = ucfirst($toolType) . ': ' . $dispatchMessage;
                        continue;
                    }
                    AuditHelper::log('testing', 'automation_dispatch', 'automation_job', $job->id,
                        'Automation job dispatched: ' . $toolType . ' for run ' . $run->run_id . ' (' . count($cases) . ' cases)');
                    $jobs[] = ['id' => $job->id, 'tool' => $toolType, 'cases' => count($cases)];
                }
            } catch (\Exception $e) {
                $errors[] = ucfirst($toolType) . ': ' . $e->getMessage();
            }
        }

        if (empty($jobs) && !empty($errors)) {
            return $this->asJson(['success' => false, 'error' => implode(' ', $errors)]);
        }

        return $this->asJson([
            'success' => true,
            'jobs' => $jobs,
            'unmapped_cases' => count($unmapped),
            'warnings' => $errors,
        ]);
    }

    public function actionJobStatus($id)
    {
        $project = User::getCurrentProject();
        $job = AutomationJob::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$job) return $this->asJson(['success' => false, 'error' => 'Job not found.']);

        $response = [
            'success' => true,
            'status' => $job->status,
            'total' => (int)$job->total,
            'passed' => (int)$job->passed,
            'failed' => (int)$job->failed,
            'skipped' => (int)$job->skipped,
            'progress' => $job->getProgress(),
            'error' => $job->error,
            'finished' => $job->isFinished(),
        ];
        if ($job->test_run_id) {
            $run = TestRun::findOne($job->test_run_id);
            if ($run) {
                $response['run'] = [
                    'status' => $run->status,
                    'passed' => (int)$run->passed,
                    'failed' => (int)$run->failed,
                    'not_run' => (int)$run->not_run,
                    'progress' => $run->getExecutionProgress(),
                ];
            }
        }
        return $this->asJson($response);
    }

    public function actionJobCancel()
    {
        $project = User::getCurrentProject();
        $id = Yii::$app->request->post('id');

        $job = AutomationJob::find()->where(['id' => $id, 'project_id' => $project->id])->one();
        if (!$job) return $this->asJson(['success' => false, 'error' => 'Job not found.']);
        if ($job->isFinished()) {
            return $this->asJson(['success' => false, 'error' => 'Job already finished.']);
        }

        $adapter = AutomationAdapter::for($job->tool_type);
        if ($adapter) {
            $adapter->cancelExecution($job);
        }
        // Runner updates the status; mark locally as fallback for queued jobs
        if ($job->status === AutomationJob::STATUS_QUEUED) {
            $job->status = AutomationJob::STATUS_CANCELLED;
            $job->finished_at = date('Y-m-d H:i:s');
            $job->save(false);
        }
        AuditHelper::log('testing', 'automation_cancel', 'automation_job', $job->id, 'Automation job cancelled');
        return $this->asJson(['success' => true]);
    }

    // ============================================================
    // HELPER METHODS
    // ============================================================

    private function getMembers($projectId)
    {
        return Yii::$app->db->createCommand('
            SELECT u.id, u.full_name FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            WHERE pm.project_id = :pid AND pm.is_active = 1
        ', [':pid' => $projectId])->queryAll();
    }
}
