<?php
namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * ProjectMember Model
 */
class ProjectMember extends ActiveRecord
{
    public static function tableName() { return 'project_members'; }

    public function rules()
    {
        return [
            [['project_id', 'user_id'], 'required'],
            [['project_id', 'user_id'], 'integer'],
            ['role_in_project', 'in', 'range' => ['pm','tl','developer','tester','designer','ba','guest']],
            [['role_in_project', 'joined_at', 'is_active'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'role_in_project' => 'Project Role',
            'joined_at' => 'Joined Date',
            'is_active' => 'Active',
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }
}


/**
 * Role Model
 */
class Role extends ActiveRecord
{
    public static function tableName() { return 'roles'; }
}


/**
 * Task Model
 */
class Task extends ActiveRecord
{
    public static function tableName() { return 'tasks'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id','phase_id','title'], 'required'],
            [['description','checklist'], 'string'],
            [['start_date','due_date'], 'date', 'format' => 'php:Y-m-d'],
            ['status', 'in', 'range' => ['open','in_progress','review','completed','on_hold','cancelled']],
            ['priority', 'in', 'range' => ['low','medium','high','critical']],
            [['assigned_to','assigned_by', 'module_ref_id', 'plan_activity_id'], 'integer'],
            ['module_ref_type', 'string', 'max' => 50],
            ['progress', 'number', 'min' => 0, 'max' => 100],
            [['jira_issue_key'], 'string', 'max' => 50],
            [['jira_issue_key'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Task Title',
            'phase_id' => 'Module/Phase',
            'assigned_to' => 'Assigned To',
            'due_date' => 'Due Date',
            'priority' => 'Priority',
            'status' => 'Status',
            'plan_activity_id' => 'Plan Activity',
            'module_ref_id' => 'Linked Record',
            'module_ref_type' => 'Module Type',
        ];
    }

    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    public function getAssignedBy()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_by']);
    }

    public function getPhase()
    {
        return $this->hasOne(SdlcPhase::class, ['id' => 'phase_id']);
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getParent()
    {
        return $this->hasOne(Task::class, ['id' => 'parent_task_id']);
    }

    public function getChildren()
    {
        return $this->hasMany(Task::class, ['parent_task_id' => 'id']);
    }

    public function getPlanActivity()
    {
        return $this->hasOne(\app\models\PlanActivity::class, ['id' => 'plan_activity_id']);
    }

    public function getDevTasks()
    {
        return $this->hasMany(DevTask::class, ['task_id' => 'id']);
    }

    public function getMaintenanceRecords()
    {
        return $this->hasMany(MaintenanceRecord::class, ['task_id' => 'id']);
    }

    public function getDeployments()
    {
        return $this->hasMany(Deployment::class, ['task_id' => 'id']);
    }

    public function getStatusBadge()
    {
        $map = [
            'open'        => 'secondary',
            'in_progress' => 'primary',
            'review'      => 'warning',
            'completed'   => 'success',
            'on_hold'     => 'info',
            'cancelled'   => 'danger',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }

    public function getPriorityBadge()
    {
        $map = ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'];
        $color = $map[$this->priority] ?? 'secondary';
        return "<span class=\"badge bg-{$color}\">" . ucfirst($this->priority) . "</span>";
    }

    public function getTaskId()
    {
        return 'TASK-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    public function isOverdue()
    {
        return $this->due_date && $this->due_date < date('Y-m-d') && $this->status !== 'completed';
    }

    public function getModuleUrl()
    {
        if (!$this->module_ref_type || !$this->module_ref_id) return null;
        $routes = [
            'REQUIREMENT' => ['/requirement/default/view', 'id' => $this->module_ref_id],
            'DESIGN'      => ['/design/default/view', 'id' => $this->module_ref_id],
            'DEVELOPMENT' => ['/development/default/view', 'id' => $this->module_ref_id],
            'TESTING'     => ['/testing/default/view', 'id' => $this->module_ref_id],
            'DEPLOYMENT'  => ['/deployment/default/view', 'id' => $this->module_ref_id],
            'MAINTENANCE' => ['/maintenance/default/view', 'id' => $this->module_ref_id],
        ];
        return $routes[$this->module_ref_type] ?? null;
    }

    public function getModuleLabel()
    {
        if (!$this->module_ref_type || !$this->module_ref_id) return null;
        $labels = [
            'REQUIREMENT' => 'Requirement',
            'DESIGN'      => 'Display Design',
            'DEVELOPMENT' => 'Development',
            'TESTING'     => 'Test Case',
            'DEPLOYMENT'  => 'Deployment',
            'MAINTENANCE' => 'Maintenance',
        ];
        return $labels[$this->module_ref_type] ?? null;
    }

    public function getPhaseUrl()
    {
        if (!$this->phase) return null;
        $routes = [
            'REQUIREMENT' => ['/requirement/default/index'],
            'DESIGN'      => ['/design/default/index'],
            'DEVELOPMENT' => ['/development/default/index'],
            'TESTING'     => ['/testing/default/index'],
            'DEPLOYMENT'  => ['/deployment/default/index'],
            'MAINTENANCE' => ['/maintenance/default/index'],
        ];
        return $routes[$this->phase->code] ?? null;
    }

    public function getPhaseLabel()
    {
        if (!$this->phase) return null;
        $labels = [
            'REQUIREMENT' => 'Requirements',
            'DESIGN'      => 'Display Design',
            'DEVELOPMENT' => 'Development',
            'TESTING'     => 'Testing',
            'DEPLOYMENT'  => 'Deployment',
            'MAINTENANCE' => 'Maintenance',
        ];
        return $labels[$this->phase->code] ?? null;
    }

    public function getPhaseIcon()
    {
        if (!$this->phase) return 'fa-tasks';
        $icons = [
            'REQUIREMENT' => 'fa-file-alt',
            'DESIGN'      => 'fa-paint-brush',
            'DEVELOPMENT' => 'fa-code',
            'TESTING'     => 'fa-vial',
            'DEPLOYMENT'  => 'fa-rocket',
            'MAINTENANCE' => 'fa-tools',
        ];
        return $icons[$this->phase->code] ?? 'fa-tasks';
    }

    public static function getEnabledModules($projectId, $userId)
    {
        $phases = Yii::$app->db->createCommand('
            SELECT DISTINCT sp.code
            FROM tasks t
            JOIN sdlc_phases sp ON sp.id = t.phase_id
            WHERE t.project_id = :pid AND t.assigned_to = :uid AND sp.is_active = 1
        ', [':pid' => $projectId, ':uid' => $userId])->queryColumn();

        // Include MAINTENANCE if user has assigned maintenance records
        $hasMaintenance = Yii::$app->db->createCommand('
            SELECT 1 FROM maintenance_records
            WHERE project_id = :pid AND assigned_to = :uid LIMIT 1
        ', [':pid' => $projectId, ':uid' => $userId])->queryScalar();
        if ($hasMaintenance && !in_array('MAINTENANCE', $phases)) {
            $phases[] = 'MAINTENANCE';
        }

        return $phases;
    }
}


/**
 * SdlcPhase Model
 */
class SdlcPhase extends ActiveRecord
{
    public static function tableName() { return 'sdlc_phases'; }

    public static function getList()
    {
        return self::find()->where(['is_active'=>1])->orderBy('sort_order')->indexBy('id')->all();
    }

    public static function getDropdown()
    {
        return self::find()->where(['is_active'=>1])->orderBy('sort_order')->select(['name','id'])->column();
    }
}


/**
 * Requirement Model
 */
class Requirement extends ActiveRecord
{
    public static function tableName() { return 'requirements'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id','req_id','title'], 'required'],
            ['req_type', 'in', 'range' => ['functional','non_functional','business','technical','user_story']],
            ['priority', 'in', 'range' => ['low','medium','high','critical']],
            ['risk_level', 'in', 'range' => ['low','medium','high']],
            ['complexity', 'in', 'range' => ['simple','medium','complex']],
            ['status', 'in', 'range' => ['draft','under_analysis','under_review','approved','baselined','rejected','deferred']],
            [['description','acceptance_criteria','rationale'], 'string'],
            [['category','source','author','stakeholder'], 'string', 'max' => 191],
            [['estimation'], 'number'],
        ];
    }

    public function getDocument()
    {
        return $this->hasOne(RequirementDocument::class, ['id' => 'document_id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getReviewedBy()
    {
        return $this->hasOne(User::class, ['id' => 'reviewed_by']);
    }

    public function getApprovedBy()
    {
        return $this->hasOne(User::class, ['id' => 'approved_by']);
    }

    public function getStatusBadge()
    {
        $map = [
            'draft'          => 'secondary',
            'under_analysis' => 'info',
            'under_review'   => 'warning',
            'approved'       => 'success',
            'baselined'      => 'primary',
            'rejected'       => 'danger',
            'deferred'       => 'light',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }
}


/**
 * RequirementDocument Model
 */
class RequirementDocument extends ActiveRecord
{
    public static function tableName() { return 'requirement_documents'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function getRequirements()
    {
        return $this->hasMany(Requirement::class, ['document_id' => 'id']);
    }

    public function getUploadedBy()
    {
        return $this->hasOne(User::class, ['id' => 'uploaded_by']);
    }
}


/**
 * DevTask Model
 */
class DevTask extends ActiveRecord
{
    public static function tableName() { return 'dev_tasks'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id', 'title'], 'required'],
            [['description'], 'string'],
            [['start_date','due_date'], 'date', 'format' => 'php:Y-m-d'],
            ['dev_type', 'in', 'range' => ['feature','bug_fix','enhancement','refactor','config','documentation']],
            ['status', 'in', 'range' => ['open','in_progress','code_review','changes_requested','approved','merged','testing','completed','rejected']],
            ['priority', 'in', 'range' => ['low','medium','high','critical']],
            [['assigned_to','req_id','design_id','task_id','created_by'], 'integer'],
            [['estimated_hours','actual_hours'], 'number'],
            [['branch_name','commit_hash','pull_request_url','jira_issue_key'], 'string', 'max' => 191],
            ['checklist', 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Task Title',
            'dev_type' => 'Development Type',
            'assigned_to' => 'Assigned To',
            'req_id' => 'Linked Requirement',
            'design_id' => 'Linked Design',
            'task_id' => 'Linked Task',
            'start_date' => 'Start Date',
            'due_date' => 'Due Date',
            'estimated_hours' => 'Est. Hours',
            'actual_hours' => 'Actual Hours',
            'branch_name' => 'Branch Name',
            'commit_hash' => 'Commit Hash',
        ];
    }

    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    public function getRequirement()
    {
        return $this->hasOne(Requirement::class, ['id' => 'req_id']);
    }

    public function getDesign()
    {
        return $this->hasOne(DisplayDesign::class, ['id' => 'design_id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getFileVersions()
    {
        return $this->hasMany(DevFileVersion::class, ['dev_task_id' => 'id'])->orderBy(['version' => SORT_DESC]);
    }

    public function getTask()
    {
        return $this->hasOne(Task::class, ['id' => 'task_id']);
    }

    public function getCommits()
    {
        return $this->hasMany(DevCommit::class, ['dev_task_id' => 'id'])->orderBy(['committed_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public function getPullRequests()
    {
        return $this->hasMany(DevPullRequest::class, ['dev_task_id' => 'id'])->orderBy(['id' => SORT_DESC]);
    }

    public function getOpenPullRequest()
    {
        return $this->hasOne(DevPullRequest::class, ['dev_task_id' => 'id'])->andWhere(['status' => 'open'])->orderBy(['id' => SORT_DESC]);
    }

    /**
     * Suggested branch name: prefix from git config + DEV-id slug (e.g. feature/DEV-102-user-login)
     */
    public function getSuggestedBranch($prefix = 'feature/')
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $this->title));
        $slug = trim(mb_substr($slug, 0, 40), '-');
        return $prefix . ($this->dev_id ?: $this->getDevTaskId()) . ($slug ? '-' . $slug : '');
    }

    public function getStatusBadge()
    {
        $map = [
            'open'        => 'secondary',
            'in_progress' => 'primary',
            'code_review' => 'warning',
            'changes_requested' => 'danger',
            'approved'    => 'success',
            'merged'      => 'dark',
            'testing'     => 'info',
            'completed'   => 'success',
            'rejected'    => 'danger',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }

    public function getPriorityBadge()
    {
        $map = ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'];
        $color = $map[$this->priority] ?? 'secondary';
        return "<span class=\"badge bg-{$color}\">" . ucfirst($this->priority) . "</span>";
    }

    public function getChecklistData()
    {
        if (is_string($this->checklist)) return json_decode($this->checklist, true);
        return $this->checklist;
    }

    public function getDevTaskId()
    {
        return 'DEV-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    public function isOverdue()
    {
        return $this->due_date && $this->due_date < date('Y-m-d') && !in_array($this->status, ['completed','rejected']);
    }
}


/**
 * TestCase Model
 */
class TestCase extends ActiveRecord
{
    public static function tableName() { return 'test_cases'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id', 'tc_id', 'title'], 'required'],
            [['req_id', 'dev_task_id', 'reviewed_by', 'approved_by', 'created_by'], 'integer'],
            [['title', 'description', 'preconditions', 'expected_result', 'test_data', 'review_comments'], 'string'],
            [['tc_type', 'priority', 'status'], 'safe'],
            [['execution_type', 'automation_status'], 'safe'],
            [['test_steps'], 'safe'],
            [['tc_id', 'title'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'project_id' => 'Project',
            'req_id' => 'Requirement',
            'dev_task_id' => 'Dev Task',
            'tc_id' => 'Test Case ID',
            'title' => 'Title',
            'description' => 'Description',
            'tc_type' => 'Type',
            'priority' => 'Priority',
            'preconditions' => 'Preconditions',
            'test_steps' => 'Test Steps',
            'expected_result' => 'Expected Result',
            'test_data' => 'Test Data',
            'execution_type' => 'Execution Type',
            'automation_status' => 'Automation Status',
            'status' => 'Status',
            'reviewed_by' => 'Reviewed By',
            'approved_by' => 'Approved By',
            'review_comments' => 'Review Comments',
            'created_by' => 'Created By',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getReviewedBy()
    {
        return $this->hasOne(User::class, ['id' => 'reviewed_by']);
    }

    public function getRequirement()
    {
        return $this->hasOne(Requirement::class, ['id' => 'req_id']);
    }

    public function getExecutions()
    {
        return $this->hasMany(TestExecution::class, ['tc_id' => 'id']);
    }

    public function getApprovedBy()
    {
        return $this->hasOne(User::class, ['id' => 'approved_by']);
    }

    public function getStatusBadge()
    {
        $map = [
            'draft'       => 'secondary',
            'under_review' => 'info',
            'changes_requested' => 'warning',
            'approved'    => 'success',
            'active'      => 'primary',
            'deprecated'  => 'warning',
        ];
        return '<span class="badge bg-' . ($map[$this->status] ?? 'secondary') . '">' . ucfirst(str_replace('_', ' ', $this->status)) . '</span>';
    }

    public function getPriorityBadge()
    {
        $map = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'danger'];
        return '<span class="badge bg-' . ($map[$this->priority] ?? 'secondary') . '">' . ucfirst($this->priority) . '</span>';
    }

    public function getTypeLabel()
    {
        $types = [
            'unit'         => 'Unit',
            'integration'  => 'Integration',
            'functional'   => 'Functional',
            'regression'   => 'Regression',
            'performance'  => 'Performance',
            'security'     => 'Security',
            'uat'          => 'UAT',
        ];
        return $types[$this->tc_type] ?? ucfirst($this->tc_type);
    }

    public function getSteps()
    {
        $steps = $this->test_steps;
        if (is_string($steps)) {
            $steps = json_decode($steps, true);
        }
        return is_array($steps) ? $steps : [];
    }

    public function getStepCount()
    {
        return count($this->getSteps());
    }

    public function getLastExecution()
    {
        return TestExecution::find()->where(['tc_id' => $this->id])->orderBy(['executed_at' => SORT_DESC])->one();
    }

    public function getLastResult()
    {
        $last = $this->getLastExecution();
        return $last ? $last->getResultBadge() : '<span class="badge bg-secondary">Not executed</span>';
    }

    public function getExecutionTypeLabel()
    {
        $types = [
            'manual' => 'Manual',
            'automated' => 'Automated',
            'hybrid' => 'Hybrid',
            'not_automatable' => 'Not Automatable',
        ];
        return $types[$this->execution_type] ?? ucfirst($this->execution_type);
    }

    public function getAutomationStatusLabel()
    {
        $statuses = [
            'not_automated' => 'Not Automated',
            'automation_in_progress' => 'Automation In Progress',
            'automated' => 'Automated',
            'automation_failed' => 'Automation Failed',
            'deprecated' => 'Deprecated',
        ];
        return $statuses[$this->automation_status] ?? ucfirst($this->automation_status);
    }

    public function getAutomationStatusBadge()
    {
        $map = [
            'not_automated' => 'secondary',
            'automation_in_progress' => 'warning',
            'automated' => 'success',
            'automation_failed' => 'danger',
            'deprecated' => 'dark',
        ];
        $color = $map[$this->automation_status] ?? 'secondary';
        return '<span class="badge bg-' . $color . '">' . $this->getAutomationStatusLabel() . '</span>';
    }

    public function getSuites()
    {
        return $this->hasMany(\app\models\TestSuite::class, ['id' => 'suite_id'])
            ->viaTable('test_suite_cases', ['tc_id' => 'id']);
    }

    public function getRunCases()
    {
        return $this->hasMany(\app\models\TestRunCase::class, ['tc_id' => 'id']);
    }

    public function getAutomationMappings()
    {
        return $this->hasMany(\app\models\AutomationMapping::class, ['tc_id' => 'id']);
    }

    public function getEvidence()
    {
        $executionIds = $this->getExecutions()->select('id')->column();
        if (empty($executionIds)) return [];
        return \app\models\TestEvidence::find()->where(['in', 'execution_id', $executionIds])->all();
    }
}


/**
 * TestExecution Model
 */
class TestExecution extends ActiveRecord
{
    public static function tableName() { return 'test_executions'; }

    public function rules()
    {
        return [
            [['project_id', 'tc_id'], 'required'],
            [['tc_id', 'executed_by', 'execution_time', 'test_run_id', 'automation_job_id', 'duration_ms', 'evidence_count'], 'integer'],
            [['execution_cycle', 'build_version', 'environment', 'result', 'actual_result', 'notes'], 'string'],
            [['failure_cause'], 'string', 'max' => 50],
            [['failure_cause'], 'in', 'range' => ['application_defect', 'environment', 'test_data', 'automation_script', 'configuration', 'infrastructure', 'expected_behavior_changed']],
            [['defect_ids'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'project_id' => 'Project',
            'tc_id' => 'Test Case',
            'test_run_id' => 'Test Run',
            'automation_job_id' => 'Automation Job',
            'execution_cycle' => 'Cycle',
            'build_version' => 'Build Version',
            'environment' => 'Environment',
            'executed_by' => 'Executed By',
            'executed_at' => 'Executed At',
            'result' => 'Result',
            'actual_result' => 'Actual Result',
            'defect_ids' => 'Defects',
            'execution_time' => 'Duration (s)',
            'duration_ms' => 'Duration (ms)',
            'evidence_count' => 'Evidence Count',
            'failure_cause' => 'Failure Cause',
            'notes' => 'Notes',
        ];
    }

    /**
     * Failure causes per revised testing workflow (§15 Failure Analysis)
     */
    public static function getFailureCauseOptions()
    {
        return [
            'application_defect' => 'Application Defect',
            'environment' => 'Environment Problem',
            'test_data' => 'Test Data Problem',
            'automation_script' => 'Automation Script Problem',
            'configuration' => 'Configuration Problem',
            'infrastructure' => 'Infrastructure Problem',
            'expected_behavior_changed' => 'Expected Behavior Changed',
        ];
    }

    public function getFailureCauseLabel()
    {
        $options = self::getFailureCauseOptions();
        return $this->failure_cause ? ($options[$this->failure_cause] ?? ucfirst(str_replace('_', ' ', $this->failure_cause))) : null;
    }

    public function getTestCase()
    {
        return $this->hasOne(TestCase::class, ['id' => 'tc_id']);
    }

    public function getExecutedBy()
    {
        return $this->hasOne(User::class, ['id' => 'executed_by']);
    }

    public function getDefects()
    {
        return $this->hasMany(Defect::class, ['execution_id' => 'id']);
    }

    public function getTestRun()
    {
        return $this->hasOne(\app\models\TestRun::class, ['id' => 'test_run_id']);
    }

    public function getEvidence()
    {
        return $this->hasMany(\app\models\TestEvidence::class, ['execution_id' => 'id']);
    }

    public function getResultBadge()
    {
        $map = [
            'pass'       => 'success',
            'fail'       => 'danger',
            'blocked'    => 'warning',
            'skipped'    => 'secondary',
            'in_progress' => 'info',
        ];
        return '<span class="badge bg-' . ($map[$this->result] ?? 'secondary') . '">' . ucfirst(str_replace('_', ' ', $this->result)) . '</span>';
    }

    public function getDurationFormatted()
    {
        if ($this->duration_ms) {
            if ($this->duration_ms >= 60000) {
                return round($this->duration_ms / 60000, 1) . ' min';
            }
            return round($this->duration_ms / 1000, 1) . ' s';
        }
        if ($this->execution_time) {
            if ($this->execution_time >= 60) {
                return round($this->execution_time / 60, 1) . ' min';
            }
            return $this->execution_time . ' s';
        }
        return '—';
    }

    public function getExecutionId()
    {
        return 'EX-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }
}


/**
 * Defect Model
 */
class Defect extends ActiveRecord
{
    public static function tableName() { return 'defects'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id', 'title'], 'required'],
            [['tc_id', 'execution_id', 'req_id', 'reported_by', 'assigned_to'], 'integer'],
            [['title', 'description', 'steps_to_reproduce', 'root_cause', 'fix_notes'], 'string'],
            [['severity', 'priority', 'defect_type', 'status', 'fix_version', 'environment', 'jira_issue_key'], 'safe'],
            [['attachments'], 'safe'],
            [['title'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'project_id' => 'Project',
            'tc_id' => 'Test Case',
            'execution_id' => 'Execution',
            'req_id' => 'Requirement',
            'defect_id' => 'Defect ID',
            'title' => 'Title',
            'description' => 'Description',
            'severity' => 'Severity',
            'priority' => 'Priority',
            'defect_type' => 'Type',
            'status' => 'Status',
            'reported_by' => 'Reported By',
            'assigned_to' => 'Assigned To',
            'fix_version' => 'Fix Version',
            'environment' => 'Environment',
            'steps_to_reproduce' => 'Steps to Reproduce',
            'attachments' => 'Attachments',
            'root_cause' => 'Root Cause',
            'fix_notes' => 'Fix Notes',
            'jira_issue_key' => 'Jira Issue Key',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    public function getReportedBy()
    {
        return $this->hasOne(User::class, ['id' => 'reported_by']);
    }

    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    public function getTc()
    {
        return $this->hasOne(TestCase::class, ['id' => 'tc_id']);
    }

    public function getTcExecution()
    {
        return $this->hasOne(TestExecution::class, ['id' => 'execution_id']);
    }

    public function getSeverityBadge()
    {
        $map = [
            'blocker'  => 'danger',
            'critical' => 'danger',
            'major'    => 'warning',
            'minor'    => 'info',
            'trivial'  => 'secondary',
        ];
        $color = $map[$this->severity] ?? 'secondary';
        return "<span class=\"badge bg-{$color}\">" . ucfirst($this->severity) . "</span>";
    }

    public function getStatusBadge()
    {
        $map = [
            'open'        => 'danger',
            'in_progress' => 'info',
            'fixed'       => 'primary',
            'verified'    => 'success',
            'closed'      => 'secondary',
            'rejected'    => 'warning',
            'deferred'    => 'dark',
        ];
        return '<span class="badge bg-' . ($map[$this->status] ?? 'secondary') . '">' . ucfirst(str_replace('_', ' ', $this->status)) . '</span>';
    }

    public function getPriorityBadge()
    {
        $map = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'danger'];
        return '<span class="badge bg-' . ($map[$this->priority] ?? 'secondary') . '">' . ucfirst($this->priority) . '</span>';
    }

    /**
     * Allowed defect lifecycle transitions per revised testing workflow (§16):
     * open → in_progress → fixed → verified → closed (+rejected/deferred, reopen paths)
     */
    public static function getStatusTransitions()
    {
        return [
            'open'        => ['in_progress', 'rejected', 'deferred'],
            'in_progress' => ['fixed', 'open', 'deferred'],
            'fixed'       => ['verified', 'in_progress'],
            'verified'    => ['closed', 'in_progress'],
            'closed'      => ['in_progress'],
            'rejected'    => ['open'],
            'deferred'    => ['open'],
        ];
    }

    public function canTransitionTo($status)
    {
        $transitions = self::getStatusTransitions();
        return in_array($status, $transitions[$this->status] ?? []);
    }
}


/**
 * Notification Model
 */
class Notification extends ActiveRecord
{
    public static function tableName() { return 'notifications'; }

    public function getActor()
    {
        return $this->hasOne(User::class, ['id' => 'actor_id']);
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getEmails()
    {
        return $this->hasMany(NotificationEmail::class, ['notification_id' => 'id']);
    }

    public static function getUnreadCount($userId)
    {
        return static::find()->where(['user_id' => $userId, 'is_read' => 0])->count();
    }

    public static function getRecent($userId, $limit = 10)
    {
        return static::find()->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit($limit)->all();
    }

    /**
     * Priority display metadata (spec §17).
     */
    public static function getPriorityMap()
    {
        return [
            'low'      => ['label' => 'Low',      'color' => '#6B7280'],
            'normal'   => ['label' => 'Normal',   'color' => '#3B4FE8'],
            'high'     => ['label' => 'High',     'color' => '#D97706'],
            'critical' => ['label' => 'Critical', 'color' => '#DC2626'],
        ];
    }

    public function getPriorityMeta()
    {
        $map = self::getPriorityMap();
        return $map[$this->priority] ?? $map['normal'];
    }

    /**
     * Module display metadata for icons in the notification UI.
     */
    public static function getModuleIcon($module)
    {
        $icons = [
            'tasks'       => 'fas fa-tasks',
            'requirement' => 'fas fa-file-alt',
            'design'      => 'fas fa-pencil-ruler',
            'development' => 'fas fa-code-branch',
            'testing'     => 'fas fa-vial',
            'deployment'  => 'fas fa-rocket',
            'maintenance' => 'fas fa-tools',
            'admin'       => 'fas fa-cog',
            'site'        => 'fas fa-bell',
        ];
        return $icons[$module] ?? 'fas fa-bell';
    }
}


/**
 * Deployment Model
 */
class Deployment extends ActiveRecord
{
    public static function tableName() { return 'deployments'; }

    const STATUS_PLANNED = 'planned';
    const STATUS_AWAITING_APPROVAL = 'awaiting_approval';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_DEPLOYING = 'deploying';
    const STATUS_IN_PROGRESS = 'in_progress'; // legacy alias of deploying
    const STATUS_DEPLOYED = 'deployed';
    const STATUS_FAILED = 'failed';
    const STATUS_ROLLED_BACK = 'rolled_back';
    const STATUS_CANCELLED = 'cancelled';

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => false,
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['version', 'config_id'], 'required'],
            ['version', 'string', 'max' => 50],
            [['project_id', 'config_id', 'deployed_by', 'task_id', 'requested_by', 'approved_by', 'retry_of', 'rollback_of', 'job_id'], 'integer'],
            ['environment', 'in', 'range' => ['development','staging','uat','production']],
            ['status', 'in', 'range' => ['planned','awaiting_approval','approved','rejected','deploying','in_progress','deployed','failed','rolled_back','cancelled']],
            [['branch_name', 'tag_name', 'rollback_version'], 'string', 'max' => 191],
            ['commit_hash', 'string', 'max' => 100],
            [['release_notes', 'notes', 'rejection_reason', 'failure_reason'], 'string'],
            ['checklist', 'safe'],
            [['deployed_at', 'scheduled_at', 'started_at', 'completed_at', 'approved_at', 'created_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'Deployment ID',
            'version' => 'Version',
            'config_id' => 'Configuration',
            'environment' => 'Environment',
            'branch_name' => 'Branch',
            'commit_hash' => 'Commit Hash',
            'tag_name' => 'Tag',
            'release_notes' => 'Release Notes',
            'status' => 'Status',
            'deployed_by' => 'Deployed By',
            'deployed_at' => 'Deployed At',
            'requested_by' => 'Requested By',
            'approved_by' => 'Approved By',
            'approved_at' => 'Approved At',
            'rejection_reason' => 'Rejection Reason',
            'scheduled_at' => 'Scheduled At',
            'started_at' => 'Started At',
            'completed_at' => 'Completed At',
            'failure_reason' => 'Failure Reason',
            'rollback_version' => 'Rollback Version',
            'retry_of' => 'Retry Of',
            'rollback_of' => 'Rollback Of',
            'checklist' => 'Checklist',
            'notes' => 'Notes',
            'task_id' => 'Linked Task',
            'created_at' => 'Created',
        ];
    }

    public function getDeployedBy()
    {
        return $this->hasOne(User::class, ['id' => 'deployed_by']);
    }

    public function getRequestedBy()
    {
        return $this->hasOne(User::class, ['id' => 'requested_by']);
    }

    public function getApprovedBy()
    {
        return $this->hasOne(User::class, ['id' => 'approved_by']);
    }

    public function getConfig()
    {
        return $this->hasOne(\app\models\DeploymentConfig::class, ['id' => 'config_id']);
    }

    public function getTask()
    {
        return $this->hasOne(Task::class, ['id' => 'task_id']);
    }

    public function getJob()
    {
        return $this->hasOne(\app\models\DeploymentJob::class, ['id' => 'job_id']);
    }

    public function getJobs()
    {
        return $this->hasMany(\app\models\DeploymentJob::class, ['deployment_id' => 'id'])->orderBy(['id' => SORT_DESC]);
    }

    public function getRollbackOf()
    {
        return $this->hasOne(self::class, ['id' => 'rollback_of']);
    }

    public function getRetryOf()
    {
        return $this->hasOne(self::class, ['id' => 'retry_of']);
    }

    /**
     * Workflow transitions (deployment workflow redesign):
     * planned → awaiting_approval | approved | cancelled
     * awaiting_approval → approved | rejected | cancelled
     * approved → deploying | cancelled
     * deploying → deployed | failed   (worker-driven)
     * failed → deploying (retry) | cancelled
     * deployed → rolled_back (via rollback deployment)
     * in_progress is a legacy alias of deploying.
     */
    public static function getStatusTransitions()
    {
        return [
            self::STATUS_PLANNED => [self::STATUS_AWAITING_APPROVAL, self::STATUS_APPROVED, self::STATUS_DEPLOYING, self::STATUS_CANCELLED],
            self::STATUS_AWAITING_APPROVAL => [self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
            self::STATUS_APPROVED => [self::STATUS_DEPLOYING, self::STATUS_CANCELLED],
            self::STATUS_DEPLOYING => [self::STATUS_DEPLOYED, self::STATUS_FAILED, self::STATUS_CANCELLED],
            self::STATUS_IN_PROGRESS => [self::STATUS_DEPLOYED, self::STATUS_FAILED, self::STATUS_CANCELLED],
            self::STATUS_FAILED => [self::STATUS_DEPLOYING, self::STATUS_CANCELLED],
            self::STATUS_DEPLOYED => [self::STATUS_ROLLED_BACK],
            self::STATUS_REJECTED => [],
            self::STATUS_ROLLED_BACK => [],
            self::STATUS_CANCELLED => [self::STATUS_PLANNED],
        ];
    }

    public function canTransitionTo($status)
    {
        $transitions = self::getStatusTransitions();
        return in_array($status, $transitions[$this->status] ?? []);
    }

    public function isTerminal()
    {
        return in_array($this->status, [self::STATUS_REJECTED, self::STATUS_ROLLED_BACK, self::STATUS_CANCELLED]);
    }

    public function isActive()
    {
        return in_array($this->status, [self::STATUS_DEPLOYING, self::STATUS_IN_PROGRESS]);
    }

    public function getEnvironmentBadge()
    {
        $colors = ['development' => '#6c757d', 'staging' => '#ffc107', 'uat' => '#0d6efd', 'production' => '#198754'];
        $color = $colors[$this->environment] ?? '#6c757d';
        $icons = ['development' => 'fa-code', 'staging' => 'fa-stethoscope', 'uat' => 'fa-user-check', 'production' => 'fa-rocket'];
        $icon = $icons[$this->environment] ?? 'fa-server';
        return '<span class="badge" style="background:' . $color . ';font-size:10px"><i class="fas ' . $icon . '"></i> ' . ucfirst($this->environment) . '</span>';
    }

    public function getStatusBadge()
    {
        $colors = [
            'planned' => '#6c757d', 'awaiting_approval' => '#854F0B', 'approved' => '#0F6E56',
            'rejected' => '#C42828', 'deploying' => '#0d6efd', 'in_progress' => '#0d6efd',
            'deployed' => '#198754', 'failed' => '#dc3545', 'rolled_back' => '#ffc107',
            'cancelled' => '#6c757d',
        ];
        $color = $colors[$this->status] ?? '#6c757d';
        $icons = [
            'planned' => 'fa-clock', 'awaiting_approval' => 'fa-user-clock', 'approved' => 'fa-check',
            'rejected' => 'fa-ban', 'deploying' => 'fa-spinner fa-spin', 'in_progress' => 'fa-spinner fa-spin',
            'deployed' => 'fa-check-circle', 'failed' => 'fa-times-circle', 'rolled_back' => 'fa-undo',
            'cancelled' => 'fa-times',
        ];
        $icon = $icons[$this->status] ?? 'fa-circle';
        return '<span class="badge" style="background:' . $color . ';font-size:10px"><i class="fas ' . $icon . '"></i> ' . ucwords(str_replace('_', ' ', $this->status)) . '</span>';
    }

    public function getChecklistData()
    {
        if (is_string($this->checklist)) {
            return json_decode($this->checklist, true) ?: [];
        }
        return $this->checklist ?: [];
    }

    /**
     * Last successful deployment for the same project+environment (used for rollback).
     */
    public function getLastSuccessfulDeployment()
    {
        return self::find()
            ->where(['project_id' => $this->project_id, 'environment' => $this->environment, 'status' => self::STATUS_DEPLOYED])
            ->andWhere(['!=', 'id', $this->id])
            ->orderBy(['deployed_at' => SORT_DESC, 'id' => SORT_DESC])
            ->one();
    }

    /**
     * Pre-deployment validation report (§14). Returns list of checks:
     * [key, label, passed (bool), detail]. Testing gate is only evaluated
     * when the environment config requires it.
     */
    public function getValidationReport()
    {
        $checks = [];
        $config = $this->getConfig()->one();

        $checks[] = [
            'key' => 'version',
            'label' => 'Version selected',
            'passed' => !empty($this->version),
            'detail' => $this->version ?: 'No version',
        ];
        $checks[] = [
            'key' => 'config',
            'label' => 'Environment configuration active',
            'passed' => $config && $config->is_active,
            'detail' => $config ? ($config->server_url ?: $config->environment) : 'No configuration',
        ];

        if ($config && $config->require_testing_gate) {
            // Testing gate: latest closed test run (matching build_version when set) must have
            // no failed cases and no critical open defects.
            $runQuery = \app\models\TestRun::find()
                ->where(['project_id' => $this->project_id, 'status' => ['completed', 'closed']])
                ->orderBy(['id' => SORT_DESC]);
            $run = $runQuery->one();
            if ($run && $this->version) {
                $matching = \app\models\TestRun::find()
                    ->where(['project_id' => $this->project_id, 'status' => ['completed', 'closed'], 'build_version' => $this->version])
                    ->orderBy(['id' => SORT_DESC])
                    ->one();
                if ($matching) $run = $matching;
            }
            if (!$run) {
                $checks[] = [
                    'key' => 'testing',
                    'label' => 'Testing completed (closed test run)',
                    'passed' => false,
                    'detail' => 'No completed/closed test run found',
                ];
            } else {
                $eval = $run->getExitEvaluation();
                $passed = $run->failed == 0 && $eval['critical_open_defects'] == 0;
                $checks[] = [
                    'key' => 'testing',
                    'label' => 'Testing gate (' . $run->run_id . ')',
                    'passed' => $passed,
                    'detail' => $run->failed . ' failed · ' . $eval['critical_open_defects'] . ' critical defects · ' . $eval['pass_rate'] . '% pass',
                ];
            }
        }

        return $checks;
    }

    public function getValidationPassed()
    {
        foreach ($this->getValidationReport() as $check) {
            if (!$check['passed']) return false;
        }
        return true;
    }

    public function getDuration()
    {
        if (!$this->started_at) return null;
        $end = $this->completed_at ?: date('Y-m-d H:i:s');
        $start = new \DateTime($this->started_at);
        $finish = new \DateTime($end);
        $diff = $start->diff($finish);
        if ($diff->h > 0) return $diff->h . 'h ' . $diff->i . 'm';
        return $diff->i . 'm ' . $diff->s . 's';
    }
}


/**
 * DisplayDesign Model
 */
class DisplayDesign extends ActiveRecord
{
    public static function tableName() { return 'display_designs'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id', 'page_name', 'page_type'], 'required'],
            ['page_type', 'in', 'range' => ['list','form','detail','dashboard','report','popup','wizard']],
            ['status', 'in', 'range' => ['draft','under_review','approved','version_confirmed','rejected']],
            [['description','review_comments'], 'string'],
            [['wireframe_path','prototype_url'], 'string', 'max' => 500],
            [['req_id','reviewed_by','approved_by','created_by'], 'integer'],
            ['version', 'string', 'max' => 20],
        ];
    }

    public function attributeLabels()
    {
        return [
            'page_name' => 'Page Name',
            'page_type' => 'Page Type',
            'req_id' => 'Linked Requirement',
            'description' => 'Description',
            'wireframe_path' => 'Wireframe File',
            'prototype_url' => 'Prototype URL',
            'status' => 'Status',
            'version' => 'Version',
        ];
    }

    public function getRequirement()
    {
        return $this->hasOne(Requirement::class, ['id' => 'req_id']);
    }

    public function getWidgets()
    {
        return $this->hasMany(DesignWidget::class, ['design_id' => 'id'])->orderBy(['sort_order' => SORT_ASC]);
    }

    public function getArtifacts()
    {
        return $this->hasMany(\app\models\DesignArtifact::class, ['design_id' => 'id'])->orderBy(['sort_order' => SORT_ASC]);
    }

    public function getArtifactsCount()
    {
        return $this->hasMany(\app\models\DesignArtifact::class, ['design_id' => 'id'])->count();
    }

    public function getApprovedArtifacts()
    {
        return $this->hasMany(\app\models\DesignArtifact::class, ['design_id' => 'id'])
            ->andWhere(['status' => 'approved']);
    }

    public function getReviewedBy()
    {
        return $this->hasOne(User::class, ['id' => 'reviewed_by']);
    }

    public function getApprovedBy()
    {
        return $this->hasOne(User::class, ['id' => 'approved_by']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getDesignId()
    {
        return 'DD-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    public function getStatusBadge()
    {
        $map = [
            'draft'            => 'secondary',
            'under_review'     => 'warning',
            'approved'         => 'success',
            'version_confirmed' => 'primary',
            'rejected'         => 'danger',
        ];
        $color = $map[$this->status] ?? 'secondary';
        return "<span class=\"badge bg-{$color}\">" . ucwords(str_replace('_', ' ', $this->status)) . "</span>";
    }
}


/**
 * DesignWidget Model
 */
class DesignWidget extends ActiveRecord
{
    public static function tableName() { return 'design_widgets'; }

    public function rules()
    {
        return [
            [['design_id', 'widget_name', 'widget_type'], 'required'],
            ['widget_type', 'in', 'range' => ['text','number','date','dropdown','checkbox','radio','button','table','chart','image','modal','tab','accordion','card']],
            [['widget_name', 'label', 'field_name'], 'string', 'max' => 191],
            ['validation_rules', 'string'],
            ['properties', 'safe'],
            ['is_required', 'boolean'],
            ['sort_order', 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'widget_name' => 'Widget Name',
            'widget_type' => 'Widget Type',
            'label' => 'Display Label',
            'field_name' => 'Field Name',
            'is_required' => 'Required',
            'validation_rules' => 'Validation Rules',
        ];
    }

    public function getDesign()
    {
        return $this->hasOne(DisplayDesign::class, ['id' => 'design_id']);
    }

    public function getTypeIcon()
    {
        $icons = [
            'text'     => 'fa-font',
            'number'   => 'fa-hashtag',
            'date'     => 'fa-calendar',
            'dropdown' => 'fa-chevron-down',
            'checkbox' => 'fa-check-square',
            'radio'    => 'fa-dot-circle',
            'button'   => 'fa-hand-pointer',
            'table'    => 'fa-table',
            'chart'    => 'fa-chart-bar',
            'image'    => 'fa-image',
            'modal'    => 'fa-window-maximize',
            'tab'      => 'fa-folder',
            'accordion' => 'fa-chevron-circle-down',
            'card'     => 'fa-id-card',
        ];
        return $icons[$this->widget_type] ?? 'fa-puzzle-piece';
    }
}


/**
 * MaintenanceRecord Model
 */
class MaintenanceRecord extends ActiveRecord
{
    public static function tableName() { return 'maintenance_records'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['title', 'maintenance_type'], 'required'],
            ['maintenance_type', 'in', 'range' => ['bug_fix','update','performance','adaptation']],
            ['priority', 'in', 'range' => ['low','medium','high','critical']],
            ['severity', 'in', 'range' => ['minor','major','critical','blocker']],
            ['status', 'in', 'range' => ['reported','under_investigation','in_progress','testing','resolved','verified','closed']],
            [['title','affected_module'], 'string', 'max' => 500],
            [['description','root_cause','resolution'], 'string'],
            [['project_id','reported_by','assigned_to','task_id','related_entity_id','created_by'], 'integer'],
            [['related_entity_type'], 'string', 'max' => 50],
            [['resolution_date','verified_date'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Title',
            'description' => 'Description',
            'maintenance_type' => 'Type',
            'priority' => 'Priority',
            'severity' => 'Severity',
            'status' => 'Status',
            'reported_by' => 'Reported By',
            'assigned_to' => 'Assigned To',
            'root_cause' => 'Root Cause',
            'resolution' => 'Resolution',
            'resolution_date' => 'Resolution Date',
            'verified_by' => 'Verified By',
            'verified_date' => 'Verified Date',
            'task_id' => 'Linked Task',
            'affected_module' => 'Affected Module',
            'related_entity_type' => 'Related Entity Type',
            'related_entity_id' => 'Related Entity ID',
        ];
    }

    public function getReportedBy()
    {
        return $this->hasOne(User::class, ['id' => 'reported_by']);
    }

    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    public function getVerifiedBy()
    {
        return $this->hasOne(User::class, ['id' => 'verified_by']);
    }

    public function getTask()
    {
        return $this->hasOne(Task::class, ['id' => 'task_id']);
    }

    public function getPriorityBadge()
    {
        $colors = ['low' => '#6c757d', 'medium' => '#0d6efd', 'high' => '#fd7e14', 'critical' => '#dc3545'];
        $color = $colors[$this->priority] ?? '#6c757d';
        return '<span class="badge" style="background:' . $color . ';font-size:10px">' . ucfirst($this->priority) . '</span>';
    }

    public function getStatusBadge()
    {
        $colors = [
            'reported' => '#6c757d', 'under_investigation' => '#0d6efd',
            'in_progress' => '#ffc107', 'testing' => '#0dcaf0',
            'resolved' => '#198754', 'verified' => '#0d6efd', 'closed' => '#6c757d',
        ];
        $color = $colors[$this->status] ?? '#6c757d';
        return '<span class="badge" style="background:' . $color . ';font-size:10px">' . ucwords(str_replace('_', ' ', $this->status)) . '</span>';
    }
}
