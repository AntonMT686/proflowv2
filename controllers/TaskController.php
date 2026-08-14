<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use app\models\Task;
use app\models\Project;
use app\models\User;
use app\models\SdlcPhase;
use app\models\ProjectMember;
use app\models\Requirement;
use app\models\DisplayDesign;
use app\models\DevTask;
use app\models\TestCase;
use app\models\PlanActivity;
use app\helpers\AuditHelper;

/**
 * TaskController - Role-Based Task Management
 */
class TaskController extends Controller
{
    public $layout = 'main';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
        ];
    }

    public function beforeAction($action)
    {
        $ajaxActions = ['jira-push', 'jira-update', 'jira-sync-all', 'jira-fetch', 'jira-save-selected'];
        if (in_array($action->id, $ajaxActions)) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$project) return $this->redirect(['site/select-project']);

        $query = Task::find()->where(['project_id' => $project->id]);

        // Role-based filter
        if (!$user->isManagerOrAbove()) {
            $query->andWhere(['assigned_to' => $user->id]);
        }

        // Filters from GET
        $status   = Yii::$app->request->get('status');
        $priority = Yii::$app->request->get('priority');
        $phaseId  = Yii::$app->request->get('phase_id');

        if ($status)   $query->andWhere(['status' => $status]);
        if ($priority) $query->andWhere(['priority' => $priority]);
        if ($phaseId)  $query->andWhere(['phase_id' => $phaseId]);

        $query->with(['assignedTo','assignedBy','phase','parent'])->orderBy(['due_date' => SORT_ASC, 'priority' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);

        $phases = SdlcPhase::find()->where(['is_active' => 1])->orderBy('sort_order')->all();

        return $this->render('index', compact('dataProvider','project','phases','user'));
    }

    public function actionCreate()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$user->isManagerOrAbove()) {
            Yii::$app->session->setFlash('error', 'You do not have permission to create tasks.');
            return $this->redirect(['task/index']);
        }

        $model = new Task();
        $model->project_id  = $project->id;
        $model->assigned_by = $user->id;
        $model->status      = 'open';
        $model->priority    = 'medium';

        // Pre-populate from plan activity link
        $paId = Yii::$app->request->get('plan_activity_id');
        if ($paId) {
            $pa = PlanActivity::findOne($paId);
            if ($pa) {
                $model->plan_activity_id = $pa->id;
                $model->phase_id = $pa->phase_id;
                if ($pa->start_date) $model->start_date = $pa->start_date;
                if ($pa->end_date) $model->due_date = $pa->end_date;
            }
        }

        if ($model->load(Yii::$app->request->post())) {
            $model->module_ref_type = Yii::$app->request->post('module_ref_type');
            $model->module_ref_id   = Yii::$app->request->post('module_ref_id');
            try {
                if ($model->save()) {
                    AuditHelper::log('tasks', 'create', 'task', $model->id, "Created task: {$model->title}");
                    $this->sendNotification($model->assigned_to, 'task_assigned',
                        'New Task Assigned',
                        "You have been assigned task: {$model->title}",
                        ['task_id' => $model->id]
                    );
                    Yii::$app->session->setFlash('success', 'Task created successfully.');
                    return $this->redirect(['task/view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $phases    = SdlcPhase::find()->where(['is_active' => 1])->orderBy('sort_order')->all();
        $members   = $this->getProjectMembers($project->id);
        $parentTasks = Task::find()->where(['project_id' => $project->id])->orderBy('title')->all();
        $requirements = Requirement::find()->where(['project_id' => $project->id])->all();
        $designs    = DisplayDesign::find()->where(['project_id' => $project->id])->all();
        $devTasks   = DevTask::find()->where(['project_id' => $project->id])->all();
        $testCases  = TestCase::find()->where(['project_id' => $project->id])->all();
        $planActivities = PlanActivity::find()
            ->with(['plan', 'phase'])
            ->where(['project_id' => $project->id])
            ->orderBy(['plan_id' => SORT_ASC, 'sort_order' => SORT_ASC])
            ->all();

        return $this->render('create', compact('model','phases','members','parentTasks','project','requirements','designs','devTasks','testCases','planActivities'));
    }

    public function actionView($id)
    {
        $user  = Yii::$app->user->identity;
        $task  = $this->findTask($id, $user);
        $project = User::getCurrentProject();

        $subTasks = Task::find()->where(['parent_task_id' => $id])->with(['assignedTo','phase'])->all();
        $comments = \app\models\TaskComment::find()->where(['task_id' => $id])->with(['user'])->orderBy(['created_at' => SORT_ASC])->all();

        return $this->render('view', compact('task','subTasks','comments','user','project'));
    }

    public function actionUpdate($id)
    {
        $user  = Yii::$app->user->identity;
        $task  = $this->findTask($id, $user);

        // Permission check
        $canEdit = $user->isManagerOrAbove() || $task->assigned_to == $user->id;
        if (!$canEdit) {
            Yii::$app->session->setFlash('error', 'You do not have permission to edit this task.');
            return $this->redirect(['task/view', 'id' => $id]);
        }

        $oldAssignee = $task->assigned_to;
        $oldStatus   = $task->status;

        if ($task->load(Yii::$app->request->post())) {
            $task->module_ref_type = Yii::$app->request->post('module_ref_type');
            $task->module_ref_id   = Yii::$app->request->post('module_ref_id');
            try {
                if ($task->save()) {
                    $changes = [];
                    if ($task->assigned_to != $oldAssignee) $changes[] = 'assignee changed';
                    if ($task->status != $oldStatus) $changes[] = "status: {$oldStatus} → {$task->status}";
                    AuditHelper::log('tasks', 'update', 'task', $task->id, 'Updated task: ' . $task->title . (!empty($changes) ? ' (' . implode(', ', $changes) . ')' : ''));
                    // Notify if assignee changed
                    if ($task->assigned_to && $task->assigned_to != $oldAssignee) {
                        $this->sendNotification($task->assigned_to, 'task_assigned',
                            'Task Reassigned',
                            "You have been assigned task: {$task->title}",
                            ['task_id' => $task->id]
                        );
                    }
                    // Notify if status changed to review
                    if ($task->status === 'review' && $oldStatus !== 'review') {
                        $assigner = User::findOne($task->assigned_by);
                        if ($assigner) {
                            $this->sendNotification($assigner->id, 'task_review',
                                'Task Ready for Review',
                                "Task '{$task->title}' is ready for your review",
                                ['task_id' => $task->id]
                            );
                        }
                    }
                    Yii::$app->session->setFlash('success', 'Task updated successfully.');
                    return $this->redirect(['task/view', 'id' => $id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $project = User::getCurrentProject();
        $phases  = SdlcPhase::find()->where(['is_active' => 1])->orderBy('sort_order')->all();
        $members = $this->getProjectMembers($project->id);
        $requirements = Requirement::find()->where(['project_id' => $project->id])->all();
        $designs    = DisplayDesign::find()->where(['project_id' => $project->id])->all();
        $devTasks   = DevTask::find()->where(['project_id' => $project->id])->all();
        $testCases  = TestCase::find()->where(['project_id' => $project->id])->all();
        $planActivities = PlanActivity::find()
            ->with(['plan', 'phase'])
            ->where(['project_id' => $project->id])
            ->orderBy(['plan_id' => SORT_ASC, 'sort_order' => SORT_ASC])
            ->all();

        return $this->render('update', compact('task','phases','members','project','requirements','designs','devTasks','testCases','planActivities'));
    }

    public function actionUpdateStatus($id)
    {
        $task   = Task::findOne($id);
        $status = Yii::$app->request->post('status');

        if ($task && $status) {
            $task->status = $status;
            if ($status === 'completed') $task->progress = 100;
            try {
                $task->save(false);
                AuditHelper::log('tasks', 'status_change', 'task', $task->id, "Task status changed to {$status}: {$task->title}");
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        if (Yii::$app->request->isAjax) {
            return $this->asJson(['success' => true]);
        }
        return $this->redirect(['task/view', 'id' => $id]);
    }

    public function actionUpdateChecklist($id)
    {
        $task     = Task::findOne($id);
        $checklist = Yii::$app->request->post('checklist', []);

        if ($task) {
            $task->checklist = json_encode($checklist);
            if (!empty($checklist)) {
                $total     = count($checklist);
                $completed = count(array_filter($checklist, fn($i) => !empty($i['done'])));
                $task->progress = round(($completed / $total) * 100);
            }
            try {
                $task->save(false);
                AuditHelper::log('tasks', 'update_checklist', 'task', $task->id, 'Updated checklist for task: ' . $task->title);
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->asJson(['success' => true, 'progress' => $task->progress]);
    }

    public function actionAddComment($id)
    {
        $user    = Yii::$app->user->identity;
        $comment = new \app\models\TaskComment();
        $comment->task_id  = $id;
        $comment->user_id  = $user->id;
        $comment->comment  = Yii::$app->request->post('comment');

        try {
            if ($comment->save()) {
                AuditHelper::log('tasks', 'add_comment', 'task_comment', $comment->id, 'Added comment to task #' . $id);
                return $this->asJson(['success' => true, 'message' => 'Comment added.']);
            }
            return $this->asJson(['success' => false]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionDelete($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user->isManagerOrAbove()) {
            Yii::$app->session->setFlash('error', 'Permission denied.');
            return $this->redirect(['task/index']);
        }
        if ($task = Task::findOne($id)) {
            AuditHelper::log('tasks', 'delete', 'task', $task->id, "Deleted task: {$task->title}");
            try {
                $task->delete();
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                return $this->redirect(['task/index']);
            }
        }
        Yii::$app->session->setFlash('success', 'Task deleted.');
        return $this->redirect(['task/index']);
    }

    // PM: Plan Activities
    public function actionPlanActivities()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['task/index']);
        }

        // Handle plan creation
        $planModel = new \app\models\ProjectPlan();
        if ($planModel->load(Yii::$app->request->post())) {
            $planModel->project_id = $project->id;
            $planModel->created_by = $user->id;
            try {
                if ($planModel->save()) {
                    Yii::$app->session->setFlash('success', 'Plan created.');
                } else {
                    Yii::$app->session->setFlash('error', 'Failed to create plan.');
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
            return $this->redirect(['task/plan-activities']);
        }

        $plans = \app\models\ProjectPlan::find()->where(['project_id' => $project->id])->with(['activities.phase','activities.assignedTo','activities.tasks'])->orderBy(['created_at' => SORT_DESC])->all();
        $phases = SdlcPhase::find()->where(['is_active' => 1])->orderBy('sort_order')->all();
        $members = $this->getProjectMembers($project->id);

        return $this->render('plan-activities', compact('plans','phases','members','project'));
    }

    public function actionSaveActivity()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $post    = Yii::$app->request->post();

        $id     = $post['id'] ?? null;
        $planId = $post['plan_id'] ?? null;

        if (!$planId) {
            Yii::$app->session->setFlash('error', 'Plan ID required.');
            return $this->redirect(['task/plan-activities']);
        }

        $model = $id ? \app\models\PlanActivity::findOne($id) : new \app\models\PlanActivity();

        if (!$model) {
            Yii::$app->session->setFlash('error', 'Activity not found.');
            return $this->redirect(['task/plan-activities']);
        }

        if ($model->load($post, '')) {
            if (!$id) {
                $model->plan_id   = $planId;
                $model->project_id = $project->id;
                $model->created_by = $user->id;
            }
            try {
                if ($model->save()) {
                    $verb = $id ? 'update' : 'create';
                    AuditHelper::log('planning', $verb, 'plan_activity', $model->id, ucfirst($verb) . 'd activity: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Activity saved.');
                } else {
                    Yii::$app->session->setFlash('error', 'Failed to save activity.');
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->redirect(['task/plan-activities']);
    }

    public function actionDeleteActivity($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['task/index']);
        }
        $activity = \app\models\PlanActivity::findOne($id);
        if ($activity) {
            AuditHelper::log('planning', 'delete', 'plan_activity', $activity->id, 'Deleted activity: ' . $activity->title);
            try {
                $activity->delete();
                Yii::$app->session->setFlash('success', 'Activity deleted.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(['task/plan-activities']);
    }

    public function actionDeletePlan($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['task/index']);
        }
        $plan = \app\models\ProjectPlan::findOne($id);
        if ($plan) {
            // Delete activities first (no cascade in schema)
            \app\models\PlanActivity::deleteAll(['plan_id' => $id]);
            AuditHelper::log('planning', 'delete', 'project_plan', $plan->id, 'Deleted plan: ' . $plan->name);
            try {
                $plan->delete();
                Yii::$app->session->setFlash('success', 'Plan deleted.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(['task/plan-activities']);
    }

    // PM: Export Plan as CSV
    public function actionExportPlan($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['task/index']);
        }

        $plan = \app\models\ProjectPlan::findOne($id);
        if (!$plan) {
            Yii::$app->session->setFlash('error', 'Plan not found.');
            return $this->redirect(['task/plan-activities']);
        }

        $activities = \app\models\PlanActivity::find()->where(['plan_id' => $id])->with(['phase','assignedTo'])->orderBy(['sort_order' => SORT_ASC, 'start_date' => SORT_ASC])->all();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_]/', '_', $plan->name) . '_' . date('Ymd') . '.csv"');
        header('Pragma: no-cache');

        try {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for Excel

            fputcsv($out, ['Title', 'Description', 'Phase', 'Assignee', 'Start Date', 'End Date', 'Est. Hours', 'Priority', 'Status', 'Progress (%)']);

            foreach ($activities as $a) {
                fputcsv($out, [
                    $a->title,
                    $a->description,
                    $a->phase ? $a->phase->name : '',
                    $a->assignedTo ? $a->assignedTo->full_name : '',
                    $a->start_date,
                    $a->end_date,
                    $a->estimated_hours,
                    $a->priority,
                    $a->status,
                    $a->progress,
                ]);
            }
            fclose($out);
            exit;
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Failed to export CSV: ' . $e->getMessage());
            return $this->redirect(['task/plan-activities']);
        }
    }

    // PM: Export Plan as MS Project XML
    public function actionExportPlanXml($id)
    {
        $user = Yii::$app->user->identity;
        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['task/index']);
        }

        $plan = \app\models\ProjectPlan::findOne($id);
        if (!$plan) {
            Yii::$app->session->setFlash('error', 'Plan not found.');
            return $this->redirect(['task/plan-activities']);
        }

        $activities = \app\models\PlanActivity::find()->where(['plan_id' => $id])->with(['phase','assignedTo'])->orderBy(['sort_order' => SORT_ASC, 'start_date' => SORT_ASC])->all();
        $project = User::getCurrentProject();

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $proj = $doc->createElement('Project');
        $proj->setAttribute('xmlns', 'http://schemas.microsoft.com/project');
        $proj->setAttribute('Revision', '1');
        $proj->setAttribute('Name', $plan->name);
        $proj->setAttribute('StartDate', $plan->created_at ? date('Y-m-d', strtotime($plan->created_at)) : date('Y-m-d'));
        $doc->appendChild($proj);

        // Tasks
        $tasks = $doc->createElement('Tasks');
        $uid = 1;
        foreach ($activities as $a) {
            $task = $doc->createElement('Task');
            $task->appendChild($doc->createElement('UID', $uid));
            $task->appendChild($doc->createElement('ID', $uid));
            $task->appendChild($doc->createElement('Name', $a->title));
            $task->appendChild($doc->createElement('Duration', $a->start_date && $a->end_date ? 'PT' . (max(1, (strtotime($a->end_date) - strtotime($a->start_date)) / 86400 + 1)) . 'D' : 'PT1D'));
            if ($a->start_date) $task->appendChild($doc->createElement('Start', $a->start_date));
            if ($a->end_date) $task->appendChild($doc->createElement('Finish', $a->end_date));
            $task->appendChild($doc->createElement('PercentComplete', (string)(int)$a->progress));
            $task->appendChild($doc->createElement('Priority', $a->priority === 'critical' ? 900 : ($a->priority === 'high' ? 700 : ($a->priority === 'medium' ? 500 : 300))));
            $task->appendChild($doc->createElement('Notes', $a->description ?: ''));
            $tasks->appendChild($task);
            $uid++;
        }
        $proj->appendChild($tasks);

        // Resources
        $resources = $doc->createElement('Resources');
        $resNames = [];
        $resUid = 1;
        foreach ($activities as $a) {
            if ($a->assignedTo && !in_array($a->assignedTo->full_name, $resNames)) {
                $resNames[] = $a->assignedTo->full_name;
                $res = $doc->createElement('Resource');
                $res->appendChild($doc->createElement('UID', $resUid));
                $res->appendChild($doc->createElement('ID', $resUid));
                $res->appendChild($doc->createElement('Name', $a->assignedTo->full_name));
                $res->appendChild($doc->createElement('Type', '1'));
                $resources->appendChild($res);
                $resUid++;
            }
        }
        $proj->appendChild($resources);

        // Assignments
        $assignments = $doc->createElement('Assignments');
        $aUid = 1;
        $taskUid = 1;
        foreach ($activities as $a) {
            if ($a->assignedTo) {
                $resIdx = array_search($a->assignedTo->full_name, $resNames) + 1;
                $ass = $doc->createElement('Assignment');
                $ass->appendChild($doc->createElement('UID', $aUid));
                $ass->appendChild($doc->createElement('TaskUID', $taskUid));
                $ass->appendChild($doc->createElement('ResourceUID', $resIdx));
                $assignments->appendChild($ass);
                $aUid++;
            }
            $taskUid++;
        }
        $proj->appendChild($assignments);

        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_]/', '_', $plan->name) . '_' . date('Ymd') . '.xml"');
        echo $doc->saveXML();
        exit;
    }

    // PM: Import Plan from XML/MPP file
    public function actionImportPlan()
    {
        $user = Yii::$app->user->identity;
        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['task/index']);
        }

        $project = User::getCurrentProject();
        $planId  = Yii::$app->request->post('plan_id');
        $file    = \yii\web\UploadedFile::getInstanceByName('import_file');

        if (!$file || !$planId) {
            Yii::$app->session->setFlash('error', 'No file uploaded or plan not specified.');
            return $this->redirect(['task/plan-activities']);
        }

        $plan = \app\models\ProjectPlan::findOne($planId);
        if (!$plan) {
            Yii::$app->session->setFlash('error', 'Plan not found.');
            return $this->redirect(['task/plan-activities']);
        }

        $ext = strtolower($file->extension);
        $imported = 0;

        if ($ext === 'xml') {
            try {
                $xml = simplexml_load_file($file->tempName);
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Failed to parse XML file: ' . $e->getMessage());
                return $this->redirect(['task/plan-activities']);
            }
            if ($xml && isset($xml->Tasks->Task)) {
                foreach ($xml->Tasks->Task as $taskNode) {
                    $name = (string)$taskNode->Name;
                    if (empty($name)) continue;

                    $start = (string)$taskNode->Start;
                    $end   = (string)$taskNode->Finish;
                    $pct   = (int)$taskNode->PercentComplete;

                    $model = new \app\models\PlanActivity();
                    $model->plan_id         = $planId;
                    $model->project_id      = $project->id;
                    $model->title           = $name;
                    $model->description     = (string)$taskNode->Notes;
                    $model->start_date      = $start ? date('Y-m-d', strtotime($start)) : null;
                    $model->end_date        = $end ? date('Y-m-d', strtotime($end)) : null;
                    $model->estimated_hours = 0;
                    $model->status          = $pct >= 100 ? 'completed' : ($pct > 0 ? 'in_progress' : 'not_started');
                    $model->progress        = $pct;
                    $model->created_by      = $user->id;

                    try {
                        if ($model->save()) {
                            $imported++;
                        }
                    } catch (\Exception $e) {
                        // Skip failed import
                    }
                }
            }
            AuditHelper::log('planning', 'import_plan', 'project_plan', $planId, 'Imported ' . $imported . ' activities from XML into plan: ' . $plan->name);
        } elseif (in_array($ext, ['mpp', 'mpt'])) {
            // Store MPP file as reference
            $uploadDir = Yii::getAlias('@webroot/uploads/plans');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $fileName = 'plan_' . $planId . '_' . date('Ymd_His') . '.' . $file->extension;
            try {
                if ($file->saveAs($uploadDir . '/' . $fileName)) {
                    Yii::$app->db->createCommand()->update('project_plans', ['mpp_file_path' => 'uploads/plans/' . $fileName], ['id' => $planId])->execute();
                    AuditHelper::log('planning', 'upload_mpp', 'project_plan', $planId, 'Uploaded MPP file for plan: ' . $plan->name);
                    Yii::$app->session->setFlash('success', 'MPP file uploaded. Activities must be added manually as binary .mpp parsing is not supported. Use XML format for automatic import.');
                    return $this->redirect(['task/plan-activities']);
                } else {
                    Yii::$app->session->setFlash('error', 'Failed to upload MPP file.');
                    return $this->redirect(['task/plan-activities']);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Failed to upload MPP file: ' . $e->getMessage());
                return $this->redirect(['task/plan-activities']);
            }
        } else {
            Yii::$app->session->setFlash('error', 'Unsupported format. Please upload .xml or .mpp files.');
            return $this->redirect(['task/plan-activities']);
        }

        Yii::$app->session->setFlash('success', "Imported {$imported} activities from XML.");
        return $this->redirect(['task/plan-activities']);
    }

    // TL: Create Sub Task
    public function actionCreateSubTask($parent_id)
    {
        $user   = Yii::$app->user->identity;
        $parent = Task::findOne($parent_id);

        if (!$user->isTL() && !$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['task/index']);
        }

        $model = new Task();
        $model->parent_task_id = $parent_id;
        $model->project_id     = $parent->project_id;
        $model->phase_id       = $parent->phase_id;
        $model->assigned_by    = $user->id;
        $model->task_type      = 'sub_task';

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('tasks', 'create', 'sub_task', $model->id, "Created sub-task: {$model->title}");
                    $this->sendNotification($model->assigned_to, 'task_assigned',
                        'Sub-task Assigned', "Sub-task assigned: {$model->title}", ['task_id' => $model->id]);
                    return $this->redirect(['task/view', 'id' => $parent_id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $project = User::getCurrentProject();
        $members = $this->getProjectMembers($project->id);

        return $this->render('create-sub-task', compact('model','parent','members'));
    }

    // ─── Jira Integration ───────────────────────────────────────────

    private function getJiraConfig()
    {
        $row = Yii::$app->db->createCommand(
            'SELECT config FROM tool_integrations WHERE tool_type = :t AND is_active = 1 ORDER BY id DESC LIMIT 1',
            [':t' => 'jira']
        )->queryOne();

        if (!$row) return ['error' => 'Jira integration is not configured. Go to Admin > Integrations to set it up.'];

        $config = $row['config'];
        if (is_string($config)) {
            $config = json_decode($config, true);
            // Handle double-encoded JSON
            if (!is_array($config) && is_string($config)) {
                $config = json_decode($config, true);
            }
        }
        if (!is_array($config)) $config = [];

        if (empty($config['baseUrl'])) return ['error' => 'Jira Base URL is not configured. Go to Admin > Integrations > Jira.'];
        if (empty($config['username'])) return ['error' => 'Jira Username is not configured. Go to Admin > Integrations > Jira.'];
        if (empty($config['password'])) return ['error' => 'Jira API Token is not configured. Go to Admin > Integrations > Jira.'];
        if (empty($config['projectKey'])) return ['error' => 'Jira Project Key is not configured. Go to Admin > Integrations > Jira and add your project key.'];
        return $config;
    }

    private function jiraRequest($method, $endpoint, $config, $body = null)
    {
        $url = rtrim($config['baseUrl'], '/') . $endpoint;

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERPWD        => $config['username'] . ':' . $config['password'],
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        } elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) throw new \Exception('Jira API error: ' . $error);
        $data = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $msg = $data['errors'] ?? $data['errorMessages'] ?? $response;
            throw new \Exception('Jira API returned HTTP ' . $httpCode . ': ' . (is_array($msg) ? json_encode($msg) : $msg));
        }
        return $data;
    }

    private function mapJiraStatusToProFlow($jiraStatus)
    {
        $map = [
            'to do'        => 'open',
            'in progress'  => 'in_progress',
            'in review'    => 'review',
            'done'         => 'completed',
            'closed'       => 'completed',
            'cancelled'    => 'cancelled',
        ];
        return $map[strtolower($jiraStatus)] ?? 'open';
    }

    private function mapProFlowPriorityToJira($priority)
    {
        return ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Highest'][$priority] ?? 'Medium';
    }

    private function mapJiraPriorityToProFlow($jiraPriority)
    {
        $map = [
            'lowest'  => 'low',
            'low'     => 'low',
            'medium'  => 'medium',
            'high'    => 'high',
            'highest' => 'critical',
        ];
        return $map[strtolower($jiraPriority)] ?? 'medium';
    }

    public function actionJiraPull()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$user->isManagerOrAbove()) {
            return $this->asJson(['success' => false, 'error' => 'Permission denied.']);
        }

        $config = $this->getJiraConfig();
        if (isset($config['error'])) {
            return $this->asJson(['success' => false, 'error' => $config['error']]);
        }

        try {
            $projectKey = $config['projectKey'];
            $jql  = "project={$projectKey} AND status!=Done ORDER BY updated DESC";
            $data = $this->jiraRequest('POST', '/rest/api/3/search/jql', $config, [
                'jql' => $jql,
                'maxResults' => 50,
                'fields' => ['summary', 'status', 'priority', 'assignee', 'issuetype', 'duedate'],
            ]);

            $imported  = 0;
            $skipped   = 0;
            $phaseId   = SdlcPhase::find()->where(['is_active' => 1])->orderBy('sort_order')->select('id')->scalar();

            foreach ($data['issues'] ?? [] as $issue) {
                $issueKey = $issue['key'];
                $fields   = $issue['fields'];

                $existing = Task::find()->where(['jira_issue_key' => $issueKey])->one();
                if ($existing) {
                    $skipped++;
                    continue;
                }

                $task           = new Task();
                $task->project_id    = $project->id;
                $task->phase_id      = $phaseId;
                $task->title         = '[' . $issueKey . '] ' . ($fields['summary'] ?? 'Untitled');
                $task->description   = $this->extractJiraText($fields['description'] ?? '');
                $task->status        = $this->mapJiraStatusToProFlow($fields['status']['name'] ?? 'open');
                $task->priority      = $this->mapJiraPriorityToProFlow($fields['priority']['name'] ?? 'Medium');
                $task->assigned_by   = $user->id;
                $task->jira_issue_key = $issueKey;

                if (!empty($fields['duedate'])) {
                    $task->due_date = substr($fields['duedate'], 0, 10);
                }
                if (!empty($fields['assignee'])) {
                    $assigneeEmail = $fields['assignee']['emailAddress'] ?? null;
                    if ($assigneeEmail) {
                        $member = User::find()->where(['email' => $assigneeEmail])->one();
                        if ($member) $task->assigned_to = $member->id;
                    }
                }

                if ($task->save()) {
                    $imported++;
                }
            }

            AuditHelper::log('tasks', 'jira_pull', 'project', $project->id, "Jira pull: imported {$imported}, skipped {$skipped} issues");
            return $this->asJson(['success' => true, 'imported' => $imported, 'skipped' => $skipped, 'total' => count($data['issues'] ?? [])]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionJiraPush($id = null)
    {
        $user = Yii::$app->user->identity;
        if (!$id) $id = Yii::$app->request->post('id');
        $task = Task::findOne($id);

        if (!$task) {
            return $this->asJson(['success' => false, 'error' => 'Task not found.']);
        }
        if (!$user->isManagerOrAbove()) {
            return $this->asJson(['success' => false, 'error' => 'Permission denied.']);
        }

        $config = $this->getJiraConfig();
        if (isset($config['error'])) {
            return $this->asJson(['success' => false, 'error' => $config['error']]);
        }

        try {
            $projectKey = $config['projectKey'];
            $body = [
                'fields' => [
                    'project'     => ['key' => $projectKey],
                    'summary'     => $task->title,
                    'description' => $this->textToJiraAdf($task->description ?: ''),
                    'issuetype'   => ['name' => 'Task'],
                    'priority'    => ['name' => $this->mapProFlowPriorityToJira($task->priority)],
                ],
            ];

            if ($task->due_date) {
                $body['fields']['duedate'] = $task->due_date;
            }

            $result = $this->jiraRequest('POST', '/rest/api/3/issue', $config, $body);

            $task->jira_issue_key = $result['key'];
            $task->save(false);

            AuditHelper::log('tasks', 'jira_push', 'task', $task->id, "Pushed task to Jira: {$result['key']}");
            return $this->asJson(['success' => true, 'issue_key' => $result['key']]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionJiraUpdate($id = null)
    {
        $user = Yii::$app->user->identity;
        if (!$id) $id = Yii::$app->request->post('id');
        $task = Task::findOne($id);

        if (!$task) {
            return $this->asJson(['success' => false, 'error' => 'Task not found.']);
        }
        if (!$user->isManagerOrAbove()) {
            return $this->asJson(['success' => false, 'error' => 'Permission denied.']);
        }
        if (!$task->jira_issue_key) {
            return $this->asJson(['success' => false, 'error' => 'Task is not linked to a Jira issue.']);
        }

        $config = $this->getJiraConfig();
        if (isset($config['error'])) {
            return $this->asJson(['success' => false, 'error' => $config['error']]);
        }

        try {
            $body = [
                'fields' => [
                    'summary'     => $task->title,
                    'description' => $this->textToJiraAdf($task->description ?: ''),
                    'priority'    => ['name' => $this->mapProFlowPriorityToJira($task->priority)],
                ],
            ];

            $this->jiraRequest('PUT', '/rest/api/3/issue/' . $task->jira_issue_key, $config, $body);

            AuditHelper::log('tasks', 'jira_update', 'task', $task->id, "Updated Jira issue {$task->jira_issue_key} from ProFlow task");
            return $this->asJson(['success' => true]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionJiraSyncAll()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$user->isManagerOrAbove()) {
            return $this->asJson(['success' => false, 'error' => 'Permission denied.']);
        }

        $config = $this->getJiraConfig();
        if (isset($config['error'])) {
            return $this->asJson(['success' => false, 'error' => $config['error']]);
        }

        $tasks = Task::find()->where(['project_id' => $project->id])->andWhere(['not', ['jira_issue_key' => null]])->all();
        $synced = 0;
        $errors = [];

        foreach ($tasks as $task) {
            try {
                $body = [
                    'fields' => [
                        'summary'     => $task->title,
                        'description' => $this->textToJiraAdf($task->description ?: ''),
                        'priority'    => ['name' => $this->mapProFlowPriorityToJira($task->priority)],
                    ],
                ];
                $this->jiraRequest('PUT', '/rest/api/3/issue/' . $task->jira_issue_key, $config, $body);
                $synced++;
            } catch (\Exception $e) {
                $errors[] = $task->jira_issue_key . ': ' . $e->getMessage();
            }
        }

        AuditHelper::log('tasks', 'jira_sync_all', 'project', $project->id, "Jira sync all: synced {$synced} tasks");
        return $this->asJson(['success' => true, 'synced' => $synced, 'errors' => $errors]);
    }

    private function findTask($id, $user)
    {
        $task = Task::find()->where(['id' => $id])->with(['phase','assignedTo','assignedBy','project','planActivity','devTasks'])->one();
        if (!$task) throw new \yii\web\NotFoundHttpException('Task not found.');

        // Non-managers can only see their own tasks
        if (!$user->isManagerOrAbove() && $task->assigned_to != $user->id) {
            throw new \yii\web\ForbiddenHttpException('Access denied.');
        }
        return $task;
    }

    public function actionJiraFetch()
    {
        $user = Yii::$app->user->identity;
        if (!$user->isManagerOrAbove()) {
            return $this->asJson(['success' => false, 'error' => 'Permission denied.']);
        }

        $config = $this->getJiraConfig();
        if (isset($config['error'])) {
            return $this->asJson(['success' => false, 'error' => $config['error']]);
        }

        try {
            $projectKey = $config['projectKey'];
            $jql = "project={$projectKey} ORDER BY updated DESC";
            $data = $this->jiraRequest('POST', '/rest/api/3/search/jql', $config, [
                'jql' => $jql,
                'maxResults' => 50,
                'fields' => ['summary', 'status', 'priority', 'assignee', 'issuetype', 'created', 'updated'],
            ]);

            $issues = $data['issues'] ?? [];
            $existingKeys = Task::find()
                ->select('jira_issue_key')
                ->where(['not', ['jira_issue_key' => null]])
                ->column();

            $tasks = [];
            foreach ($issues as $issue) {
                $key = $issue['key'];
                $fields = $issue['fields'] ?? [];
                $tasks[] = [
                    'key' => $key,
                    'summary' => $fields['summary'] ?? '',
                    'status' => $fields['status']['name'] ?? '',
                    'priority' => $fields['priority']['name'] ?? '',
                    'assignee' => $fields['assignee']['displayName'] ?? ($fields['assignee']['emailAddress'] ?? ''),
                    'type' => $fields['issuetype']['name'] ?? '',
                    'created' => $fields['created'] ?? '',
                    'updated' => $fields['updated'] ?? '',
                    'already_imported' => in_array($key, $existingKeys),
                ];
            }

            return $this->asJson(['success' => true, 'tasks' => $tasks]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionJiraSaveSelected()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$user->isManagerOrAbove()) {
            return $this->asJson(['success' => false, 'error' => 'Permission denied.']);
        }

        $config = $this->getJiraConfig();
        if (isset($config['error'])) {
            return $this->asJson(['success' => false, 'error' => $config['error']]);
        }

        $keys = Yii::$app->request->post('keys', []);
        if (empty($keys)) {
            return $this->asJson(['success' => false, 'error' => 'No tasks selected.']);
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $phaseId = SdlcPhase::find()->where(['is_active' => 1])->orderBy('sort_order')->select('id')->scalar();

        foreach ($keys as $issueKey) {
            $existing = Task::find()->where(['jira_issue_key' => $issueKey])->one();
            if ($existing) {
                $skipped++;
                continue;
            }

            try {
                $issueData = $this->jiraRequest('GET', '/rest/api/3/issue/' . $issueKey, $config);
                $fields = $issueData['fields'] ?? [];

                $task = new Task();
                $task->project_id = $project->id;
                $task->phase_id = $phaseId;
                $task->title = '[' . $issueKey . '] ' . ($fields['summary'] ?? 'Untitled');
                $task->description = $this->extractJiraText($fields['description'] ?? '');
                $task->status = $this->mapJiraStatusToProFlow($fields['status']['name'] ?? 'open');
                $task->priority = $this->mapJiraPriorityToProFlow($fields['priority']['name'] ?? 'Medium');
                $task->assigned_by = $user->id;
                $task->jira_issue_key = $issueKey;

                if (!empty($fields['duedate'])) {
                    $task->due_date = substr($fields['duedate'], 0, 10);
                }
                if (!empty($fields['assignee'])) {
                    $assigneeEmail = $fields['assignee']['emailAddress'] ?? null;
                    if ($assigneeEmail) {
                        $member = User::find()->where(['email' => $assigneeEmail])->one();
                        if ($member) $task->assigned_to = $member->id;
                    }
                }

                if ($task->save()) {
                    $imported++;
                } else {
                    $errors[] = $issueKey . ': ' . implode(', ', $task->getFirstErrors());
                }
            } catch (\Exception $e) {
                $errors[] = $issueKey . ': ' . $e->getMessage();
            }
        }

        AuditHelper::log('tasks', 'jira_pull', 'project', $project->id, "Jira pull: imported {$imported}, skipped {$skipped} issues");
        return $this->asJson([
            'success' => true,
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ]);
    }

    private function extractJiraText($description)
    {
        if (empty($description)) return '';
        if (is_string($description)) return $description;
        if (!is_array($description)) return '';

        $text = '';
        if (isset($description['content']) && is_array($description['content'])) {
            foreach ($description['content'] as $block) {
                $text .= $this->extractJiraBlockText($block);
            }
        }
        return trim($text);
    }

    private function extractJiraBlockText($block)
    {
        $text = '';
        if (isset($block['content']) && is_array($block['content'])) {
            foreach ($block['content'] as $inline) {
                if (isset($inline['text'])) {
                    $text .= $inline['text'];
                }
                if (isset($inline['content']) && is_array($inline['content'])) {
                    foreach ($inline['content'] as $nested) {
                        if (isset($nested['text'])) {
                            $text .= $nested['text'];
                        }
                    }
                }
            }
        }
        if ($block['type'] ?? '' === 'paragraph') {
            $text .= "\n";
        }
        return $text;
    }

    private function textToJiraAdf($text)
    {
        if (empty($text)) return null;
        $lines = explode("\n", $text);
        $content = [];
        foreach ($lines as $line) {
            $content[] = [
                'type'    => 'paragraph',
                'content' => [
                    ['type' => 'text', 'text' => $line],
                ],
            ];
        }
        return [
            'type'    => 'doc',
            'version' => 1,
            'content' => $content,
        ];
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

    private function getProjectMembersByRole($projectId, $role)
    {
        return Yii::$app->db->createCommand('
            SELECT u.id, u.full_name
            FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            WHERE pm.project_id = :pid AND pm.role_in_project = :role AND pm.is_active = 1
        ', [':pid' => $projectId, ':role' => $role])->queryAll();
    }

    private function sendNotification($userId, $type, $title, $message, $data = [])
    {
        if (!$userId) return;
        $taskId = $data['task_id'] ?? null;
        \app\components\NotificationService::notify([
            'module'     => 'tasks',
            'event'      => $type,
            'entityType' => 'task',
            'entityId'   => $taskId,
            'projectId'  => Yii::$app->session->get('current_project_id'),
            'recipients' => ['users' => [$userId]],
            'title'      => $title,
            'message'    => $message,
            'actionUrl'  => $taskId ? ['task/view', 'id' => $taskId] : null,
            'data'       => $data,
        ]);
    }
}
