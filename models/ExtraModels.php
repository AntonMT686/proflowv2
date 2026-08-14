<?php
namespace app\models;

use Yii;
use yii\base\Model;

/**
 * RequirementTraceability Model
 */
class RequirementTraceability extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'requirement_traceability'; }

    public function rules()
    {
        return [
            [['source_req_id', 'target_req_id'], 'required'],
            [['source_req_id', 'target_req_id', 'created_by'], 'integer'],
            ['link_type', 'in', 'range' => ['depends_on','related_to','conflicts_with','implements','derived_from']],
            [['notes'], 'string'],
        ];
    }

    public function getSourceReq()
    {
        return $this->hasOne(Requirement::class, ['id' => 'source_req_id']);
    }
    public function getTargetReq()
    {
        return $this->hasOne(Requirement::class, ['id' => 'target_req_id']);
    }
}


/**
 * BaselineItem Model - stores snapshot of each requirement at baseline time
 */
class BaselineItem extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'baseline_items'; }

    public function getBaseline()
    {
        return $this->hasOne(RequirementBaseline::class, ['id' => 'baseline_id']);
    }

    public function getRequirement()
    {
        return $this->hasOne(Requirement::class, ['id' => 'requirement_id']);
    }
}

/**
 * RequirementBaseline Model
 */
class RequirementBaseline extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'requirement_baselines'; }

    public function getDocument()
    {
        return $this->hasOne(RequirementDocument::class, ['id' => 'document_id']);
    }
    public function getBaselinedBy()
    {
        return $this->hasOne(User::class, ['id' => 'baselined_by']);
    }
    public function getItems()
    {
        return $this->hasMany(BaselineItem::class, ['baseline_id' => 'id']);
    }
}


/**
 * ProjectPlan Model
 */
class ProjectPlan extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'project_plans'; }

    public function getActivities()
    {
        return $this->hasMany(PlanActivity::class, ['plan_id' => 'id']);
    }
}


/**
 * PlanActivity Model
 */
class PlanActivity extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'plan_activities'; }

    public function behaviors()
    {
        return [[
            'class' => \yii\behaviors\TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['plan_id', 'project_id', 'phase_id', 'title'], 'required'],
            [['plan_id', 'project_id', 'phase_id', 'assigned_to', 'parent_id', 'predecessor_id', 'created_by', 'sort_order'], 'integer'],
            [['description'], 'string'],
            [['title'], 'string', 'max' => 255],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d'],
            [['estimated_hours', 'actual_hours', 'progress'], 'number'],
            [['priority'], 'in', 'range' => ['low','medium','high','critical']],
            [['status'], 'in', 'range' => ['not_started','in_progress','completed','on_hold','cancelled']],
            [['mpp_task_id'], 'string', 'max' => 50],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Activity Title',
            'phase_id' => 'Phase',
            'assigned_to' => 'Assignee',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'estimated_hours' => 'Est. Hours',
            'priority' => 'Priority',
            'status' => 'Status',
            'progress' => 'Progress',
        ];
    }

    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    public function getPhase()
    {
        return $this->hasOne(SdlcPhase::class, ['id' => 'phase_id']);
    }

    public function getParent()
    {
        return $this->hasOne(PlanActivity::class, ['id' => 'parent_id']);
    }

    public function getChildren()
    {
        return $this->hasMany(PlanActivity::class, ['parent_id' => 'id']);
    }

    public function getPlan()
    {
        return $this->hasOne(ProjectPlan::class, ['id' => 'plan_id']);
    }

    public function getTasks()
    {
        return $this->hasMany(Task::class, ['plan_activity_id' => 'id']);
    }
}


/**
 * TaskComment Model
 */
class TaskComment extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'task_comments'; }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}


/**
 * GitConfig Model
 */
class GitConfig extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'git_config'; }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    /**
     * Supported git providers (matches git_config.provider ENUM).
     */
    public static function getProviderOptions()
    {
        return [
            'gitlab'    => 'GitLab',
            'github'    => 'GitHub',
            'bitbucket' => 'Bitbucket',
            'azure'     => 'Azure DevOps',
        ];
    }

    public function getProviderLabel()
    {
        $options = self::getProviderOptions();
        return $options[$this->provider] ?? ucfirst($this->provider);
    }
}


/**
 * NotificationEmail Model — email delivery queue + log for notifications
 */
class NotificationEmail extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'notification_emails'; }

    public function getNotification()
    {
        return $this->hasOne(Notification::class, ['id' => 'notification_id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public static function getStatusOptions()
    {
        return [
            'queued'             => 'Queued',
            'sent'               => 'Sent',
            'failed'             => 'Failed',
            'skipped_disabled'   => 'Not Sent — Email Disabled',
            'skipped_no_config'  => 'Not Sent — SMTP Not Configured',
        ];
    }

    public function getStatusBadge()
    {
        $colors = [
            'queued' => 'warning', 'sent' => 'success', 'failed' => 'danger',
            'skipped_disabled' => 'secondary', 'skipped_no_config' => 'secondary',
        ];
        $labels = self::getStatusOptions();
        $color = $colors[$this->status] ?? 'secondary';
        return '<span class="badge bg-' . $color . '">' . ($labels[$this->status] ?? $this->status) . '</span>';
    }
}


/**
 * DeploymentConfig Model - Environment configuration for deployments
 */
class DeploymentConfig extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'deployment_configs'; }

    public function rules()
    {
        return [
            [['project_id', 'environment', 'server_url'], 'required'],
            ['environment', 'in', 'range' => ['development','staging','uat','production']],
            [['server_url', 'branch_name'], 'string', 'max' => 255],
            ['deploy_path', 'string', 'max' => 500],
            [['deploy_script', 'tool_config'], 'string'],
            [['is_active', 'requires_approval', 'require_testing_gate'], 'boolean'],
            [['project_id', 'git_config_id', 'created_by'], 'integer'],
            ['health_check_url', 'string', 'max' => 500],
            ['tool_type', 'string', 'max' => 50],
            ['tool_type', 'in', 'range' => array_keys(self::getDeployToolOptions())],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'environment' => 'Environment',
            'server_url' => 'Server URL',
            'branch_name' => 'Branch',
            'deploy_path' => 'Deploy Path',
            'deploy_script' => 'Deploy Script / Command',
            'is_active' => 'Active',
            'requires_approval' => 'Requires Approval',
            'require_testing_gate' => 'Require Testing Gate',
            'health_check_url' => 'Health Check URL',
            'tool_type' => 'Deployment Tool',
            'tool_config' => 'Tool Config (JSON)',
            'git_config_id' => 'Git Config',
        ];
    }

    public function getDeployments()
    {
        return $this->hasMany(\app\models\Deployment::class, ['config_id' => 'id']);
    }

    /**
     * Deployment tool types supported by the adapter layer.
     * deploy_script + webhook-capable CI tools are runnable today;
     * the rest are registry placeholders for future adapters.
     */
    public static function getDeployToolOptions()
    {
        return [
            'deploy_script'  => 'Script / Command (SSH, Docker, kubectl, ...)',
            'jenkins'        => 'Jenkins (Webhook)',
            'github_actions' => 'GitHub Actions (Webhook)',
            'gitlab_ci'      => 'GitLab CI (Webhook)',
            'docker'         => 'Docker (Script)',
            'kubernetes'     => 'Kubernetes (Script)',
            'ansible'        => 'Ansible (Script)',
        ];
    }

    public function getToolLabel()
    {
        $options = self::getDeployToolOptions();
        return $options[$this->tool_type] ?? ucfirst($this->tool_type ?: 'deploy_script');
    }

    public function getToolConfigArray()
    {
        $config = $this->tool_config;
        for ($i = 0; $i < 3 && is_string($config); $i++) {
            $config = json_decode($config, true);
        }
        return is_array($config) ? $config : [];
    }

    public function getEnvironmentBadge()
    {
        $colors = ['development' => '#6c757d', 'staging' => '#ffc107', 'uat' => '#0d6efd', 'production' => '#198754'];
        $color = $colors[$this->environment] ?? '#6c757d';
        return '<span class="badge" style="background:' . $color . ';font-size:10px">' . ucfirst($this->environment) . '</span>';
    }

    /**
     * Latest deployment for this environment config.
     */
    public function getLatestDeployment()
    {
        return \app\models\Deployment::find()
            ->where(['config_id' => $this->id])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }

    /**
     * Currently deployed (successful) version for this environment config.
     */
    public function getCurrentDeployment()
    {
        return \app\models\Deployment::find()
            ->where(['config_id' => $this->id, 'status' => 'deployed'])
            ->orderBy(['deployed_at' => SORT_DESC, 'id' => SORT_DESC])
            ->one();
    }
}


/**
 * DeploymentJob Model - Async deployment execution queue
 */
class DeploymentJob extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'deployment_jobs'; }

    const STATUS_QUEUED = 'queued';
    const STATUS_RUNNING = 'running';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';

    public function rules()
    {
        return [
            [['project_id', 'deployment_id'], 'required'],
            [['project_id', 'deployment_id', 'queued_by'], 'integer'],
            ['tool_type', 'string', 'max' => 50],
            ['status', 'in', 'range' => [self::STATUS_QUEUED, self::STATUS_RUNNING, self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED]],
            [['payload', 'log', 'error'], 'string'],
            [['queued_at', 'started_at', 'finished_at'], 'safe'],
        ];
    }

    public function getDeployment()
    {
        return $this->hasOne(\app\models\Deployment::class, ['id' => 'deployment_id']);
    }

    public function getQueuedBy()
    {
        return $this->hasOne(User::class, ['id' => 'queued_by']);
    }

    public function getJobId()
    {
        return 'DJ-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    public function getStatusBadge()
    {
        $map = [
            self::STATUS_QUEUED => 'secondary',
            self::STATUS_RUNNING => 'warning',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_FAILED => 'danger',
            self::STATUS_CANCELLED => 'dark',
        ];
        $color = $map[$this->status] ?? 'secondary';
        return '<span class="badge bg-' . $color . '">' . ucfirst($this->status) . '</span>';
    }

    public function isFinished()
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED]);
    }

    public function getPayloadArray()
    {
        $payload = $this->payload;
        for ($i = 0; $i < 3 && is_string($payload); $i++) {
            $payload = json_decode($payload, true);
        }
        return is_array($payload) ? $payload : [];
    }
}


/**
 * ToolIntegration Model
 */
class ToolIntegration extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'tool_integrations'; }

    public function rules()
    {
        return [
            [['tool_type', 'name'], 'required'],
            ['tool_type', 'in', 'range' => array_keys(self::getToolList())],
            [['name'], 'string', 'max' => 191],
            [['is_active'], 'boolean'],
            [['project_id', 'created_by'], 'integer'],
            ['config', 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'tool_type' => 'Tool',
            'name' => 'Name',
            'is_active' => 'Active',
        ];
    }

    public function getConfigValue($key, $default = null)
    {
        $config = $this->config;
        // Tolerate double-encoded JSON (legacy rows stored the JSON string encoded again)
        for ($i = 0; $i < 3 && is_string($config); $i++) {
            $config = json_decode($config, true);
        }
        return is_array($config) ? ($config[$key] ?? $default) : $default;
    }

    public static function getToolList()
    {
        return [
            'jira'      => ['label' => 'Jira',             'icon' => 'fab fa-jira',          'color' => '#0052CC'],
            'gitlab'    => ['label' => 'GitLab',           'icon' => 'fab fa-gitlab',        'color' => '#FC6D26'],
            'github'    => ['label' => 'GitHub',           'icon' => 'fab fa-github',        'color' => '#333'],
            'onlyoffice' => ['label' => 'OnlyOffice',       'icon' => 'fas fa-file-word',    'color' => '#0D6EFD'],
            'drawio'    => ['label' => 'draw.io',          'icon' => 'fas fa-draw-polygon',  'color' => '#F0870A'],
            'ldap'      => ['label' => 'LDAP',             'icon' => 'fas fa-address-book',  'color' => '#6F42C1'],
            'mpp'       => ['label' => 'MS Project',       'icon' => 'fas fa-project-diagram','color' => '#217346'],
            'slack'     => ['label' => 'Slack',            'icon' => 'fab fa-slack',         'color' => '#4A154B'],
            'teams'     => ['label' => 'MS Teams',         'icon' => 'fab fa-microsoft',     'color' => '#6264A7'],
            // Automation tools (testing module — adapter architecture)
            'playwright' => ['label' => 'Playwright',      'icon' => 'fas fa-robot',         'color' => '#2EAD33'],
            'selenium'  => ['label' => 'Selenium',         'icon' => 'fas fa-robot',         'color' => '#43B02A'],
            'cypress'   => ['label' => 'Cypress',          'icon' => 'fas fa-robot',         'color' => '#17202C'],
            'postman'   => ['label' => 'Postman/Newman',   'icon' => 'fas fa-paper-plane',   'color' => '#FF6C37'],
            'jmeter'    => ['label' => 'JMeter',           'icon' => 'fas fa-tachometer-alt','color' => '#D22128'],
            'zap'       => ['label' => 'OWASP ZAP',        'icon' => 'fas fa-shield-alt',    'color' => '#00549E'],
            // Deployment tools (deployment module — adapter architecture)
            'deploy_script' => ['label' => 'Deploy Script','icon' => 'fas fa-terminal',      'color' => '#185FA5'],
            'jenkins'   => ['label' => 'Jenkins',          'icon' => 'fab fa-jenkins',       'color' => '#D24939'],
            'github_actions' => ['label' => 'GitHub Actions', 'icon' => 'fab fa-github',     'color' => '#333'],
            'gitlab_ci' => ['label' => 'GitLab CI',        'icon' => 'fab fa-gitlab',        'color' => '#FC6D26'],
            'docker'    => ['label' => 'Docker',           'icon' => 'fab fa-docker',        'color' => '#0DB7ED'],
            'kubernetes' => ['label' => 'Kubernetes',      'icon' => 'fas fa-dharmachakra',  'color' => '#326CE5'],
            'ansible'   => ['label' => 'Ansible',          'icon' => 'fas fa-network-wired', 'color' => '#EE0000'],
            // Notification email (notification module — SMTP relay for the email queue)
            'smtp'      => ['label' => 'SMTP (Email)',     'icon' => 'fas fa-envelope',      'color' => '#C42828'],
        ];
    }

    public static function getFieldDefinitions($toolType)
    {
        $fields = [
            'jira' => [
                ['key' => 'baseUrl',    'label' => 'Jira Base URL',     'type' => 'url',   'required' => true,  'placeholder' => 'https://your-domain.atlassian.net'],
                ['key' => 'username',   'label' => 'Username',          'type' => 'text',  'required' => true,  'placeholder' => 'user@example.com'],
                ['key' => 'password',   'label' => 'API Token',         'type' => 'password', 'required' => true, 'placeholder' => 'Jira API token'],
                ['key' => 'projectKey', 'label' => 'Project Key',       'type' => 'text',  'required' => true,  'placeholder' => 'e.g. PROJ'],
            ],
            'gitlab' => [
                ['key' => 'url',     'label' => 'GitLab Server URL',  'type' => 'url',   'required' => true,  'placeholder' => 'https://gitlab.example.com'],
                ['key' => 'token',   'label' => 'Personal Access Token', 'type' => 'password', 'required' => true, 'placeholder' => 'GitLab PAT'],
            ],
            'github' => [
                ['key' => 'url',     'label' => 'GitHub API URL',     'type' => 'url',   'required' => true,  'placeholder' => 'https://api.github.com'],
                ['key' => 'token',   'label' => 'Personal Access Token', 'type' => 'password', 'required' => true, 'placeholder' => 'GitHub PAT'],
            ],
            'onlyoffice' => [
                ['key' => 'onlyOfficeUrl',       'label' => 'Document API URL',  'type' => 'url',   'required' => true,  'placeholder' => 'https://server:9443/web-apps/apps/api/documents/api.js'],
                ['key' => 'onlyOfficePluginUrl', 'label' => 'Plugins API URL',     'type' => 'url',   'required' => false, 'placeholder' => 'https://server:9443/web-apps/apps/api/documents/plugin.js'],
                ['key' => 'nodeServerUrl',       'label' => 'Node Server URL',     'type' => 'url',   'required' => false, 'placeholder' => 'https://node-server:3010'],
            ],
            'drawio' => [
                ['key' => 'embedUrl',    'label' => 'Embed Editor URL',    'type' => 'url',   'required' => true,  'placeholder' => 'https://embed.diagrams.net'],
                ['key' => 'exportUrl',   'label' => 'Export Service URL',  'type' => 'url',   'required' => false, 'placeholder' => 'https://convert.diagrams.net/node/export'],
                ['key' => 'saveUrl',     'label' => 'Save Service URL',    'type' => 'url',   'required' => false, 'placeholder' => 'https://convert.diagrams.net/node/save'],
            ],
            'ldap' => [
                ['key' => 'host',         'label' => 'LDAP Host',        'type' => 'text',   'required' => true,  'placeholder' => 'ldap://ldap.example.com'],
                ['key' => 'port',         'label' => 'Port',             'type' => 'number', 'required' => true,  'placeholder' => '389'],
                ['key' => 'baseDn',       'label' => 'Base DN',          'type' => 'text',   'required' => true,  'placeholder' => 'dc=example,dc=com'],
                ['key' => 'userDn',       'label' => 'User DN',          'type' => 'text',   'required' => true,  'placeholder' => 'ou=people,dc=example,dc=com'],
                ['key' => 'bindDn',       'label' => 'Bind DN',          'type' => 'text',   'required' => false, 'placeholder' => 'cn=admin,dc=example,dc=com'],
                ['key' => 'bindPassword', 'label' => 'Bind Password',    'type' => 'password', 'required' => false, 'placeholder' => 'Bind DN password'],
            ],
            'mpp' => [
                ['key' => 'url',   'label' => 'Server URL',    'type' => 'url',   'required' => true,  'placeholder' => 'https://mpp-server'],
                ['key' => 'token', 'label' => 'API Key',       'type' => 'password', 'required' => false, 'placeholder' => 'Optional API key'],
            ],
            'slack' => [
                ['key' => 'url',   'label' => 'Webhook URL',   'type' => 'url',   'required' => true,  'placeholder' => 'https://hooks.slack.com/services/...'],
                ['key' => 'token', 'label' => 'Bot Token',     'type' => 'password', 'required' => false, 'placeholder' => 'xoxb-...'],
            ],
            'teams' => [
                ['key' => 'url',   'label' => 'Webhook URL',   'type' => 'url',   'required' => true,  'placeholder' => 'https://outlook.office.com/webhook/...'],
                ['key' => 'token', 'label' => 'Access Token',  'type' => 'password', 'required' => false, 'placeholder' => 'Optional token'],
            ],
            'playwright' => [
                ['key' => 'repoPath',   'label' => 'Automation Repository Path', 'type' => 'text', 'required' => true,  'placeholder' => 'D:\\automation\\my-tests (path on the Node server)'],
                ['key' => 'testDir',    'label' => 'Test Directory',             'type' => 'text', 'required' => false, 'placeholder' => 'tests'],
                ['key' => 'baseUrl',    'label' => 'Application Base URL',       'type' => 'url',  'required' => true,  'placeholder' => 'https://app.example.com'],
                ['key' => 'browser',    'label' => 'Browser',                    'type' => 'text', 'required' => false, 'placeholder' => 'chromium | firefox | webkit'],
                ['key' => 'headed',     'label' => 'Headed Mode (true/false)',   'type' => 'text', 'required' => false, 'placeholder' => 'false'],
                ['key' => 'extraArgs',  'label' => 'Extra CLI Arguments',        'type' => 'text', 'required' => false, 'placeholder' => '--retries=1'],
            ],
            'selenium' => [
                ['key' => 'url',        'label' => 'Selenium Grid URL',   'type' => 'url',  'required' => true,  'placeholder' => 'http://localhost:4444/wd/hub'],
                ['key' => 'repoPath',   'label' => 'Test Repository Path','type' => 'text', 'required' => false, 'placeholder' => 'Path on the Node server'],
            ],
            'cypress' => [
                ['key' => 'repoPath',   'label' => 'Test Repository Path','type' => 'text', 'required' => true,  'placeholder' => 'Path on the Node server'],
                ['key' => 'baseUrl',    'label' => 'Application Base URL','type' => 'url',  'required' => false, 'placeholder' => 'https://app.example.com'],
            ],
            'postman' => [
                ['key' => 'repoPath',   'label' => 'Collection Path',     'type' => 'text', 'required' => true,  'placeholder' => 'Path to Postman collection JSON'],
                ['key' => 'baseUrl',    'label' => 'Environment Base URL','type' => 'url',  'required' => false, 'placeholder' => 'https://api.example.com'],
            ],
            'jmeter' => [
                ['key' => 'repoPath',   'label' => 'Test Plan Path (.jmx)','type' => 'text', 'required' => true, 'placeholder' => 'Path on the Node server'],
            ],
            'zap' => [
                ['key' => 'url',        'label' => 'ZAP API URL',         'type' => 'url',  'required' => true,  'placeholder' => 'http://localhost:8080'],
                ['key' => 'token',      'label' => 'API Key',             'type' => 'password', 'required' => false, 'placeholder' => 'ZAP API key'],
            ],
            'deploy_script' => [
                ['key' => 'workDir',    'label' => 'Working Directory',   'type' => 'text', 'required' => false, 'placeholder' => 'Path on the Node server (optional)'],
                ['key' => 'secrets',    'label' => 'Secrets to Mask in Logs (comma-separated)', 'type' => 'password', 'required' => false, 'placeholder' => 'token1,token2'],
            ],
            'jenkins' => [
                ['key' => 'url',        'label' => 'Jenkins Base URL',    'type' => 'url',  'required' => true,  'placeholder' => 'https://jenkins.example.com'],
                ['key' => 'token',      'label' => 'API Token',           'type' => 'password', 'required' => true, 'placeholder' => 'Jenkins API token'],
                ['key' => 'username',   'label' => 'Username',            'type' => 'text', 'required' => true,  'placeholder' => 'Jenkins user'],
            ],
            'github_actions' => [
                ['key' => 'token',      'label' => 'Personal Access Token', 'type' => 'password', 'required' => true, 'placeholder' => 'GitHub PAT with workflow scope'],
                ['key' => 'repository', 'label' => 'Repository (owner/repo)', 'type' => 'text', 'required' => true, 'placeholder' => 'owner/repo'],
            ],
            'gitlab_ci' => [
                ['key' => 'url',        'label' => 'GitLab URL',          'type' => 'url',  'required' => true,  'placeholder' => 'https://gitlab.com'],
                ['key' => 'token',      'label' => 'Trigger Token',       'type' => 'password', 'required' => true, 'placeholder' => 'Pipeline trigger token'],
            ],
            'docker' => [
                ['key' => 'workDir',    'label' => 'Compose Project Directory', 'type' => 'text', 'required' => false, 'placeholder' => 'Path on the Node server'],
            ],
            'kubernetes' => [
                ['key' => 'kubeconfig', 'label' => 'Kubeconfig Path',     'type' => 'text', 'required' => false, 'placeholder' => 'Path on the Node server'],
                ['key' => 'namespace',  'label' => 'Namespace',           'type' => 'text', 'required' => false, 'placeholder' => 'default'],
            ],
            'ansible' => [
                ['key' => 'workDir',    'label' => 'Playbook Directory',  'type' => 'text', 'required' => false, 'placeholder' => 'Path on the Node server'],
                ['key' => 'inventory',  'label' => 'Inventory File',      'type' => 'text', 'required' => false, 'placeholder' => 'hosts.ini'],
            ],
            'smtp' => [
                ['key' => 'host',       'label' => 'SMTP Host',           'type' => 'text',   'required' => true,  'placeholder' => 'smtp.example.com'],
                ['key' => 'port',       'label' => 'SMTP Port',           'type' => 'number', 'required' => true,  'placeholder' => '587'],
                ['key' => 'encryption', 'label' => 'Encryption (none/tls/ssl)', 'type' => 'text', 'required' => false, 'placeholder' => 'tls'],
                ['key' => 'username',   'label' => 'SMTP Username',       'type' => 'text',   'required' => false, 'placeholder' => 'user@example.com'],
                ['key' => 'password',   'label' => 'SMTP Password',       'type' => 'password', 'required' => false, 'placeholder' => 'SMTP password or app password'],
                ['key' => 'fromEmail',  'label' => 'From Email',          'type' => 'text',   'required' => true,  'placeholder' => 'noreply@example.com'],
                ['key' => 'fromName',   'label' => 'From Name',           'type' => 'text',   'required' => false, 'placeholder' => 'ProFlow Notifications'],
            ],
        ];
        return $fields[$toolType] ?? [];
    }
}


/**
 * AccessRequest Model
 */
class AccessRequest extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'access_requests'; }

    public function rules()
    {
        return [
            [['user_id', 'project_id'], 'required'],
            ['requested_role', 'in', 'range' => ['developer','tester','designer','ba']],
            [['requested_role', 'message', 'status'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'project_id' => 'Project',
            'requested_role' => 'Requested Role',
            'message' => 'Message',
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
 * UserManual Model
 */
class UserManual extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'user_manuals'; }

    public function rules()
    {
        return [
            [['project_id', 'title', 'file_name', 'file_path', 'file_type', 'uploaded_by'], 'required'],
            [['project_id', 'file_size', 'uploaded_by'], 'integer'],
            [['description'], 'string'],
            [['module', 'file_name', 'file_type'], 'string', 'max' => 50],
            [['title'], 'string', 'max' => 255],
            [['file_path'], 'string', 'max' => 500],
            [['version'], 'string', 'max' => 20],
            [['is_active', 'allow_download'], 'boolean'],
            [['module', 'version', 'is_active', 'allow_download', 'description'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'project_id' => 'Project',
            'module' => 'Module',
            'title' => 'Title',
            'description' => 'Description',
            'file_name' => 'File Name',
            'file_type' => 'File Type',
            'file_size' => 'File Size',
            'version' => 'Version',
            'is_active' => 'Active',
            'allow_download' => 'Allow Download',
            'uploaded_by' => 'Uploaded By',
            'created_at' => 'Uploaded At',
        ];
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getUploadedBy()
    {
        return $this->hasOne(User::class, ['id' => 'uploaded_by']);
    }

    public static function getModuleOptions()
    {
        return [
            'general' => 'General',
            'requirement' => 'Requirements',
            'design' => 'Design',
            'development' => 'Development',
            'testing' => 'Testing',
            'deployment' => 'Deployment',
            'report' => 'Reports',
            'admin' => 'Administration',
        ];
    }

    public function getModuleLabel()
    {
        $opts = self::getModuleOptions();
        return $opts[$this->module] ?? ucfirst($this->module);
    }

    public function getFileSizeFormatted()
    {
        if ($this->file_size >= 1048576) {
            return round($this->file_size / 1048576, 1) . ' MB';
        }
        if ($this->file_size >= 1024) {
            return round($this->file_size / 1024, 1) . ' KB';
        }
        return $this->file_size . ' B';
    }

    public function getFileIcon()
    {
        $map = [
            'pdf' => 'fas fa-file-pdf',
            'doc' => 'fas fa-file-word',
            'docx' => 'fas fa-file-word',
            'xls' => 'fas fa-file-excel',
            'xlsx' => 'fas fa-file-excel',
        ];
        $ext = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));
        return $map[$ext] ?? 'fas fa-file';
    }

    public function getFileColor()
    {
        $map = [
            'pdf' => '#dc3545',
            'doc' => '#0d6efd',
            'docx' => '#0d6efd',
            'xls' => '#198754',
            'xlsx' => '#198754',
        ];
        $ext = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));
        return $map[$ext] ?? '#6c757d';
    }
}


/**
 * MasterConfig Model
 */
class MasterConfig extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'master_config'; }

    public static function getGroup($group)
    {
        return static::find()->where(['config_group' => $group, 'is_active' => 1])->orderBy('sort_order')->all();
    }

    public static function getDropdown($group)
    {
        return \yii\helpers\ArrayHelper::map(
            static::find()->where(['config_group' => $group, 'is_active' => 1])->orderBy('sort_order')->all(),
            'config_key', 'label'
        );
    }
}


/**
 * DevFileVersion Model
 */
class DevFileVersion extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'dev_file_versions'; }

    public function rules()
    {
        return [
            [['dev_task_id', 'file_name', 'file_path'], 'required'],
            [['added_lines', 'deleted_lines', 'version'], 'integer'],
            [['content_diff', 'commit_message'], 'string'],
            [['file_name', 'commit_hash'], 'string', 'max' => 255],
            [['file_path'], 'string', 'max' => 500],
        ];
    }

    public function getDevTask()
    {
        return $this->hasOne(DevTask::class, ['id' => 'dev_task_id']);
    }
}


/**
 * WorkflowConfig helper for status transitions
 * Stored in master_config table with config_group = 'dev_workflow'
 */
class WorkflowConfig
{
    public static function getTransitions()
    {
        $rows = MasterConfig::find()
            ->where(['config_group' => 'dev_workflow', 'is_active' => 1])
            ->orderBy('sort_order')
            ->all();
        $transitions = [];
        foreach ($rows as $row) {
            $val = json_decode($row->config_value, true);
            if ($val) {
                $val['_id'] = $row->id;
                $val['_config_key'] = $row->config_key;
                $transitions[] = $val;
            }
        }
        return $transitions;
    }

    public static function getNextStates($currentStatus, $role)
    {
        $transitions = self::getTransitions();
        $next = [];
        foreach ($transitions as $t) {
            if ($t['from'] === $currentStatus && in_array($role, $t['roles'])) {
                $next[] = $t;
            }
        }
        return $next;
    }

    public static function getAllStatuses()
    {
        return ['open','in_progress','code_review','changes_requested','approved','merged','testing','completed','rejected'];
    }

    public static function getAllRoles()
    {
        return ['developer','tl','pm','admin','tester'];
    }

    public static function getCompletionPercent($status)
    {
        $map = ['open'=>0,'in_progress'=>20,'code_review'=>50,'changes_requested'=>30,'approved'=>70,'merged'=>85,'testing'=>90,'completed'=>100,'rejected'=>0];
        return $map[$status] ?? 0;
    }
}


/**
 * DevCommit Model - commit history per development task
 */
class DevCommit extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'dev_commits'; }

    public function rules()
    {
        return [
            [['project_id', 'dev_task_id', 'commit_hash'], 'required'],
            [['project_id', 'dev_task_id', 'created_by'], 'integer'],
            [['message'], 'string', 'max' => 500],
            [['commit_hash'], 'string', 'max' => 100],
            [['author_name', 'author_email', 'branch'], 'string', 'max' => 191],
            [['committed_at'], 'safe'],
        ];
    }

    public function getDevTask()
    {
        return $this->hasOne(DevTask::class, ['id' => 'dev_task_id']);
    }

    public function getAuthor()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getShortHash()
    {
        return $this->commit_hash ? mb_substr($this->commit_hash, 0, 8) : '-';
    }
}


/**
 * DevPullRequest Model - PR/MR tracking per development task
 */
class DevPullRequest extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'dev_pull_requests'; }

    public function rules()
    {
        return [
            [['project_id', 'dev_task_id'], 'required'],
            [['project_id', 'dev_task_id', 'created_by'], 'integer'],
            [['provider'], 'string', 'max' => 30],
            [['pr_number'], 'string', 'max' => 50],
            [['title'], 'string', 'max' => 500],
            [['pr_url'], 'string', 'max' => 500],
            [['pr_url'], 'url'],
            [['source_branch', 'target_branch'], 'string', 'max' => 191],
            ['status', 'in', 'range' => ['open', 'merged', 'closed']],
            [['merged_at'], 'safe'],
        ];
    }

    public function getDevTask()
    {
        return $this->hasOne(DevTask::class, ['id' => 'dev_task_id']);
    }

    public function getCreator()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getStatusBadge()
    {
        $map = ['open' => 'primary', 'merged' => 'success', 'closed' => 'secondary'];
        $color = $map[$this->status] ?? 'secondary';
        $label = $this->status === 'merged' ? 'Merged' : ($this->status === 'closed' ? 'Closed' : 'Open');
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }
}


/**
 * DesignArtifact Model - Multiple design diagrams per Display Design
 */
class DesignArtifact extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'design_artifacts'; }

    public function behaviors()
    {
        return [[
            'class' => \yii\behaviors\TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    const STATUS_DRAFT = 'draft';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_CHANGES_REQUESTED = 'changes_requested';
    const STATUS_APPROVED = 'approved';
    const STATUS_BASELINED = 'baselined';

    const TYPE_HIGH_LEVEL_DESIGN = 'high_level_design';
    const TYPE_LOW_LEVEL_DESIGN = 'low_level_design';
    const TYPE_ARCHITECTURE_DIAGRAM = 'architecture_diagram';
    const TYPE_WORKFLOW_DIAGRAM = 'workflow_diagram';
    const TYPE_FLOWCHART = 'flowchart';
    const TYPE_SEQUENCE_DIAGRAM = 'sequence_diagram';
    const TYPE_ACTIVITY_DIAGRAM = 'activity_diagram';
    const TYPE_STATE_DIAGRAM = 'state_diagram';
    const TYPE_COMPONENT_DIAGRAM = 'component_diagram';
    const TYPE_CLASS_DIAGRAM = 'class_diagram';
    const TYPE_ER_DIAGRAM = 'er_diagram';
    const TYPE_DATA_FLOW_DIAGRAM = 'data_flow_diagram';
    const TYPE_DEPLOYMENT_DIAGRAM = 'deployment_diagram';
    const TYPE_NETWORK_DIAGRAM = 'network_diagram';
    const TYPE_PROCESS_DIAGRAM = 'process_diagram';
    const TYPE_BLOCK_DIAGRAM = 'block_diagram';
    const TYPE_INTERFACE_DIAGRAM = 'interface_diagram';
    const TYPE_WIREFRAME = 'wireframe';
    const TYPE_PROTOTYPE = 'prototype';
    const TYPE_GENERAL_DIAGRAM = 'general_diagram';

    public function rules()
    {
        return [
            [['design_id', 'artifact_name', 'artifact_type'], 'required'],
            [['design_id', 'req_id', 'reviewed_by', 'approved_by', 'created_by', 'sort_order'], 'integer'],
            [['description', 'diagram_xml', 'diagram_svg', 'review_comments'], 'string'],
            [['artifact_name'], 'string', 'max' => 255],
            [['artifact_type'], 'string', 'max' => 100],
            [['design_domain'], 'string', 'max' => 100],
            [['source_type'], 'in', 'range' => ['integrated_tool', 'external_link', 'uploaded_file']],
            [['external_url', 'file_path', 'diagram_thumbnail'], 'string', 'max' => 500],
            [['document_section'], 'string', 'max' => 100],
            [['version'], 'string', 'max' => 20],
            [['status'], 'in', 'range' => [
                self::STATUS_DRAFT, self::STATUS_IN_PROGRESS, self::STATUS_SUBMITTED,
                self::STATUS_UNDER_REVIEW, self::STATUS_CHANGES_REQUESTED,
                self::STATUS_APPROVED, self::STATUS_BASELINED
            ]],
            [['is_current_version'], 'boolean'],
            [['reviewed_at', 'approved_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'artifact_name' => 'Artifact Name',
            'artifact_type' => 'Design Type',
            'description' => 'Description',
            'design_domain' => 'Design Domain',
            'source_type' => 'Source Type',
            'external_url' => 'External URL',
            'file_path' => 'File',
            'diagram_xml' => 'Diagram Source',
            'req_id' => 'Linked Requirement',
            'document_section' => 'Document Section',
            'version' => 'Version',
            'status' => 'Status',
            'review_comments' => 'Review Comments',
        ];
    }

    public function getDesign()
    {
        return $this->hasOne(DisplayDesign::class, ['id' => 'design_id']);
    }

    public function getRequirement()
    {
        return $this->hasOne(Requirement::class, ['id' => 'req_id']);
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

    public function getVersions()
    {
        return $this->hasMany(DesignArtifactVersion::class, ['artifact_id' => 'id'])->orderBy(['created_at' => SORT_DESC]);
    }

    public function getRequirementLinks()
    {
        return $this->hasMany(DesignRequirementLink::class, ['artifact_id' => 'id']);
    }

    public function getLinkedRequirements()
    {
        return $this->hasOne(Requirement::class, ['id' => 'req_id']);
    }

    public function getStatusBadge()
    {
        $map = [
            self::STATUS_DRAFT => 'secondary',
            self::STATUS_IN_PROGRESS => 'info',
            self::STATUS_SUBMITTED => 'warning',
            self::STATUS_UNDER_REVIEW => 'warning',
            self::STATUS_CHANGES_REQUESTED => 'danger',
            self::STATUS_APPROVED => 'success',
            self::STATUS_BASELINED => 'primary',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }

    public function getTypeLabel()
    {
        $types = [
            self::TYPE_HIGH_LEVEL_DESIGN => 'High Level Design',
            self::TYPE_LOW_LEVEL_DESIGN => 'Low Level Design',
            self::TYPE_ARCHITECTURE_DIAGRAM => 'Architecture Diagram',
            self::TYPE_WORKFLOW_DIAGRAM => 'Workflow Diagram',
            self::TYPE_FLOWCHART => 'Flowchart',
            self::TYPE_SEQUENCE_DIAGRAM => 'Sequence Diagram',
            self::TYPE_ACTIVITY_DIAGRAM => 'Activity Diagram',
            self::TYPE_STATE_DIAGRAM => 'State Diagram',
            self::TYPE_COMPONENT_DIAGRAM => 'Component Diagram',
            self::TYPE_CLASS_DIAGRAM => 'Class Diagram',
            self::TYPE_ER_DIAGRAM => 'ER Diagram',
            self::TYPE_DATA_FLOW_DIAGRAM => 'Data Flow Diagram',
            self::TYPE_DEPLOYMENT_DIAGRAM => 'Deployment Diagram',
            self::TYPE_NETWORK_DIAGRAM => 'Network Diagram',
            self::TYPE_PROCESS_DIAGRAM => 'Process Diagram',
            self::TYPE_BLOCK_DIAGRAM => 'Block Diagram',
            self::TYPE_INTERFACE_DIAGRAM => 'Interface Diagram',
            self::TYPE_WIREFRAME => 'Wireframe',
            self::TYPE_PROTOTYPE => 'Prototype',
            self::TYPE_GENERAL_DIAGRAM => 'General Diagram',
        ];
        return $types[$this->artifact_type] ?? ucfirst(str_replace('_', ' ', $this->artifact_type));
    }

    public function getTypeIcon()
    {
        $icons = [
            self::TYPE_HIGH_LEVEL_DESIGN => 'fa-sitemap',
            self::TYPE_LOW_LEVEL_DESIGN => 'fa-project-diagram',
            self::TYPE_ARCHITECTURE_DIAGRAM => 'fa-layer-group',
            self::TYPE_WORKFLOW_DIAGRAM => 'fa-random',
            self::TYPE_FLOWCHART => 'fa-stream',
            self::TYPE_SEQUENCE_DIAGRAM => 'fa-exchange-alt',
            self::TYPE_ACTIVITY_DIAGRAM => 'fa-cog',
            self::TYPE_STATE_DIAGRAM => 'fa-toggle-on',
            self::TYPE_COMPONENT_DIAGRAM => 'fa-puzzle-piece',
            self::TYPE_CLASS_DIAGRAM => 'fa-cubes',
            self::TYPE_ER_DIAGRAM => 'fa-database',
            self::TYPE_DATA_FLOW_DIAGRAM => 'fa-arrows-alt',
            self::TYPE_DEPLOYMENT_DIAGRAM => 'fa-server',
            self::TYPE_NETWORK_DIAGRAM => 'fa-network-wired',
            self::TYPE_PROCESS_DIAGRAM => 'fa-tasks',
            self::TYPE_BLOCK_DIAGRAM => 'fa-th-large',
            self::TYPE_INTERFACE_DIAGRAM => 'fa-plug',
            self::TYPE_WIREFRAME => 'fa-object-group',
            self::TYPE_PROTOTYPE => 'fa-mobile-alt',
            self::TYPE_GENERAL_DIAGRAM => 'fa-draw-polygon',
        ];
        return $icons[$this->artifact_type] ?? 'fa-draw-polygon';
    }

    public function getArtifactId()
    {
        return 'DA-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }

    public static function getAllTypes()
    {
        return [
            self::TYPE_HIGH_LEVEL_DESIGN => 'High Level Design',
            self::TYPE_LOW_LEVEL_DESIGN => 'Low Level Design',
            self::TYPE_ARCHITECTURE_DIAGRAM => 'Architecture Diagram',
            self::TYPE_WORKFLOW_DIAGRAM => 'Workflow Diagram',
            self::TYPE_FLOWCHART => 'Flowchart',
            self::TYPE_SEQUENCE_DIAGRAM => 'Sequence Diagram',
            self::TYPE_ACTIVITY_DIAGRAM => 'Activity Diagram',
            self::TYPE_STATE_DIAGRAM => 'State Diagram',
            self::TYPE_COMPONENT_DIAGRAM => 'Component Diagram',
            self::TYPE_CLASS_DIAGRAM => 'Class Diagram',
            self::TYPE_ER_DIAGRAM => 'ER Diagram',
            self::TYPE_DATA_FLOW_DIAGRAM => 'Data Flow Diagram',
            self::TYPE_DEPLOYMENT_DIAGRAM => 'Deployment Diagram',
            self::TYPE_NETWORK_DIAGRAM => 'Network Diagram',
            self::TYPE_PROCESS_DIAGRAM => 'Process Diagram',
            self::TYPE_BLOCK_DIAGRAM => 'Block Diagram',
            self::TYPE_INTERFACE_DIAGRAM => 'Interface Diagram',
            self::TYPE_WIREFRAME => 'Wireframe',
            self::TYPE_PROTOTYPE => 'Prototype',
            self::TYPE_GENERAL_DIAGRAM => 'General Diagram',
        ];
    }

    public static function getDomainOptions()
    {
        return [
            'software' => 'Software',
            'hardware' => 'Hardware',
            'electronics' => 'Electronics',
            'embedded' => 'Embedded Systems',
            'mechanical' => 'Mechanical',
            'aerospace' => 'Aerospace',
            'infrastructure' => 'Infrastructure',
            'process' => 'Process/Workflow',
            'other' => 'Other',
        ];
    }

    public function canEdit()
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_IN_PROGRESS,
            self::STATUS_CHANGES_REQUESTED,
        ]);
    }

    public function canSubmit()
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_IN_PROGRESS,
            self::STATUS_CHANGES_REQUESTED,
        ]);
    }

    public function canApprove()
    {
        return $this->status === self::STATUS_UNDER_REVIEW;
    }

    public function getDocumentSectionMapping()
    {
        return DesignSectionMapping::find()
            ->where(['artifact_type' => $this->artifact_type, 'is_active' => 1])
            ->one();
    }
}


/**
 * DesignArtifactVersion Model - Version history for design artifacts
 */
class DesignArtifactVersion extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'design_artifact_versions'; }

    public function behaviors()
    {
        return [[
            'class' => \yii\behaviors\TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => false,
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['artifact_id', 'version'], 'required'],
            [['artifact_id', 'reviewed_by', 'approved_by', 'created_by'], 'integer'],
            [['diagram_xml', 'diagram_svg', 'change_notes', 'review_comments'], 'string'],
            [['version'], 'string', 'max' => 20],
            [['file_path'], 'string', 'max' => 500],
            [['status'], 'in', 'range' => ['draft', 'submitted', 'under_review', 'changes_requested', 'approved', 'baselined']],
            [['reviewed_at', 'approved_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'version' => 'Version',
            'change_notes' => 'Change Notes',
            'status' => 'Status',
            'review_comments' => 'Review Comments',
        ];
    }

    public function getArtifact()
    {
        return $this->hasOne(DesignArtifact::class, ['id' => 'artifact_id']);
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

    public function getStatusBadge()
    {
        $map = [
            'draft' => 'secondary',
            'submitted' => 'info',
            'under_review' => 'warning',
            'changes_requested' => 'danger',
            'approved' => 'success',
            'baselined' => 'primary',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }
}


/**
 * DesignSectionMapping Model - Maps design types to document sections
 */
class DesignSectionMapping extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'design_section_mappings'; }

    public function rules()
    {
        return [
            [['artifact_type', 'document_section'], 'required'],
            [['artifact_type', 'document_section'], 'string', 'max' => 100],
            [['section_order'], 'integer'],
            [['description'], 'string', 'max' => 255],
            [['is_active'], 'boolean'],
        ];
    }

    public static function getMappingForType($artifactType)
    {
        return static::find()
            ->where(['artifact_type' => $artifactType, 'is_active' => 1])
            ->one();
    }

    public static function getAllMappings()
    {
        return static::find()->where(['is_active' => 1])->orderBy('section_order')->all();
    }

    public static function getDocumentSections()
    {
        return static::find()
            ->select('document_section')
            ->where(['is_active' => 1])
            ->groupBy('document_section')
            ->orderBy('section_order')
            ->column();
    }
}


/**
 * DesignDocumentTemplate Model - Design document templates
 */
class DesignDocumentTemplate extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'design_document_templates'; }

    public function rules()
    {
        return [
            [['template_name', 'sections'], 'required'],
            [['project_id', 'created_by'], 'integer'],
            [['template_name'], 'string', 'max' => 191],
            [['description'], 'string'],
            [['template_path'], 'string', 'max' => 500],
            [['sections'], 'safe'],
            [['is_default', 'is_active'], 'boolean'],
        ];
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getSections()
    {
        $sections = $this->sections;
        if (is_string($sections)) {
            $sections = json_decode($sections, true);
        }
        return is_array($sections) ? $sections : [];
    }

    public static function getDefaultTemplate($projectId = null)
    {
        $template = static::find()
            ->where(['is_default' => 1, 'is_active' => 1])
            ->andWhere(['or', ['project_id' => $projectId], ['project_id' => null]])
            ->orderBy(['project_id' => SORT_DESC])
            ->one();
        return $template;
    }
}


/**
 * DesignRequirementLink Model - Links artifacts to requirements
 */
class DesignRequirementLink extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'design_requirement_links'; }

    public function rules()
    {
        return [
            [['artifact_id', 'req_id'], 'required'],
            [['artifact_id', 'req_id', 'created_by'], 'integer'],
            [['link_type'], 'in', 'range' => ['implements', 'derived_from', 'related_to']],
            [['notes'], 'string'],
        ];
    }

    public function getArtifact()
    {
        return $this->hasOne(DesignArtifact::class, ['id' => 'artifact_id']);
    }

    public function getRequirement()
    {
        return $this->hasOne(Requirement::class, ['id' => 'req_id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }
}


/**
 * TestPlan Model - Generic test plan for organizing test activities
 */
class TestPlan extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'test_plans'; }

    public function behaviors()
    {
        return [[
            'class' => \yii\behaviors\TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    const STATUS_DRAFT = 'draft';
    const STATUS_APPROVED = 'approved';
    const STATUS_ACTIVE = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_ARCHIVED = 'archived';

    public function rules()
    {
        return [
            [['project_id', 'name'], 'required'],
            [['project_id', 'owner_id', 'created_by'], 'integer'],
            [['name', 'description', 'objective', 'scope', 'test_strategy', 'entry_criteria', 'exit_criteria'], 'string'],
            [['plan_id', 'version', 'environment'], 'string', 'max' => 50],
            [['name'], 'string', 'max' => 255],
            [['status'], 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_APPROVED, self::STATUS_ACTIVE, self::STATUS_COMPLETED, self::STATUS_ARCHIVED]],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'plan_id' => 'Plan ID',
            'name' => 'Plan Name',
            'description' => 'Description',
            'version' => 'Version',
            'objective' => 'Objective',
            'scope' => 'Scope',
            'test_strategy' => 'Test Strategy',
            'environment' => 'Environment',
            'entry_criteria' => 'Entry Criteria',
            'exit_criteria' => 'Exit Criteria',
            'owner_id' => 'Owner',
            'status' => 'Status',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'created_by' => 'Created By',
        ];
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'owner_id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getSuites()
    {
        return $this->hasMany(TestSuite::class, ['id' => 'suite_id'])
            ->viaTable('test_plan_suites', ['plan_id' => 'id']);
    }

    public function getRuns()
    {
        return $this->hasMany(TestRun::class, ['plan_id' => 'id']);
    }

    public function getStatusBadge()
    {
        $map = [
            self::STATUS_DRAFT => 'secondary',
            self::STATUS_APPROVED => 'info',
            self::STATUS_ACTIVE => 'success',
            self::STATUS_COMPLETED => 'primary',
            self::STATUS_ARCHIVED => 'dark',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucfirst(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }

    /**
     * Allowed plan lifecycle transitions per revised testing workflow (§4).
     * draft → approved → active → completed (archived from any state)
     */
    public static function getStatusTransitions()
    {
        return [
            self::STATUS_DRAFT => [self::STATUS_APPROVED, self::STATUS_ARCHIVED],
            self::STATUS_APPROVED => [self::STATUS_ACTIVE, self::STATUS_DRAFT, self::STATUS_ARCHIVED],
            self::STATUS_ACTIVE => [self::STATUS_COMPLETED, self::STATUS_ARCHIVED],
            self::STATUS_COMPLETED => [self::STATUS_ARCHIVED],
            self::STATUS_ARCHIVED => [],
        ];
    }

    public function canTransitionTo($status)
    {
        $transitions = self::getStatusTransitions();
        return in_array($status, $transitions[$this->status] ?? []);
    }

    public static function getStatusOptions()
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_ARCHIVED => 'Archived',
        ];
    }

    public function getPlanId()
    {
        return $this->plan_id ?: 'TP-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    public function getTestCasesCount()
    {
        $suiteIds = $this->getSuites()->select('id')->column();
        if (empty($suiteIds)) return 0;
        return TestSuiteCase::find()->where(['in', 'suite_id', $suiteIds])->count();
    }

    public function getRunsCount()
    {
        return $this->getRuns()->count();
    }

    public static function generatePlanId($projectId)
    {
        $last = static::find()->where(['project_id' => $projectId])->orderBy(['id' => SORT_DESC])->one();
        $next = $last ? ((int)substr($last->plan_id, 3)) + 1 : 1;
        return 'TP-' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }
}


/**
 * TestSuite Model - Organize test cases into suites/categories
 */
class TestSuite extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'test_suites'; }

    public function behaviors()
    {
        return [[
            'class' => \yii\behaviors\TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id', 'name'], 'required'],
            [['project_id', 'parent_id', 'created_by', 'sort_order'], 'integer'],
            [['name', 'description'], 'string'],
            [['suite_id'], 'string', 'max' => 50],
            [['name'], 'string', 'max' => 255],
            [['suite_type'], 'in', 'range' => ['functional','regression','smoke','sanity','integration','system','api','ui','performance','security','uat','compatibility','custom']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'suite_id' => 'Suite ID',
            'name' => 'Suite Name',
            'description' => 'Description',
            'suite_type' => 'Suite Type',
            'parent_id' => 'Parent Suite',
            'sort_order' => 'Sort Order',
            'created_by' => 'Created By',
        ];
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getParent()
    {
        return $this->hasOne(TestSuite::class, ['id' => 'parent_id']);
    }

    public function getChildren()
    {
        return $this->hasMany(TestSuite::class, ['parent_id' => 'id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getTestCases()
    {
        return $this->hasMany(TestCase::class, ['id' => 'tc_id'])
            ->viaTable('test_suite_cases', ['suite_id' => 'id']);
    }

    public function getPlans()
    {
        return $this->hasMany(TestPlan::class, ['id' => 'plan_id'])
            ->viaTable('test_plan_suites', ['suite_id' => 'id']);
    }

    public function getTypeLabel()
    {
        $types = [
            'functional' => 'Functional',
            'regression' => 'Regression',
            'smoke' => 'Smoke',
            'sanity' => 'Sanity',
            'integration' => 'Integration',
            'system' => 'System',
            'api' => 'API',
            'ui' => 'UI',
            'performance' => 'Performance',
            'security' => 'Security',
            'uat' => 'UAT',
            'compatibility' => 'Compatibility',
            'custom' => 'Custom',
        ];
        return $types[$this->suite_type] ?? ucfirst($this->suite_type);
    }

    public function getTypeBadge()
    {
        $map = [
            'functional' => 'primary',
            'regression' => 'warning',
            'smoke' => 'success',
            'sanity' => 'info',
            'integration' => 'secondary',
            'system' => 'dark',
            'api' => 'danger',
            'ui' => 'primary',
            'performance' => 'warning',
            'security' => 'danger',
            'uat' => 'success',
            'compatibility' => 'info',
            'custom' => 'secondary',
        ];
        $color = $map[$this->suite_type] ?? 'secondary';
        return "<span class=\"badge bg-{$color}\">{$this->getTypeLabel()}</span>";
    }

    public function getTestCasesCount()
    {
        return $this->getTestCases()->count();
    }

    public static function generateSuiteId($projectId)
    {
        $last = static::find()->where(['project_id' => $projectId])->orderBy(['id' => SORT_DESC])->one();
        $next = $last ? ((int)substr($last->suite_id, 3)) + 1 : 1;
        return 'TS-' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    public static function getSuiteTypeOptions()
    {
        return [
            'functional' => 'Functional',
            'regression' => 'Regression',
            'smoke' => 'Smoke',
            'sanity' => 'Sanity',
            'integration' => 'Integration',
            'system' => 'System',
            'api' => 'API',
            'ui' => 'UI',
            'performance' => 'Performance',
            'security' => 'Security',
            'uat' => 'UAT',
            'compatibility' => 'Compatibility',
            'custom' => 'Custom',
        ];
    }
}


/**
 * TestPlanSuite Model - Links test plans to test suites
 */
class TestPlanSuite extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'test_plan_suites'; }

    public function rules()
    {
        return [
            [['plan_id', 'suite_id'], 'required'],
            [['plan_id', 'suite_id', 'sort_order'], 'integer'],
        ];
    }

    public function getPlan()
    {
        return $this->hasOne(TestPlan::class, ['id' => 'plan_id']);
    }

    public function getSuite()
    {
        return $this->hasOne(TestSuite::class, ['id' => 'suite_id']);
    }
}


/**
 * TestSuiteCase Model - Links test suites to test cases
 */
class TestSuiteCase extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'test_suite_cases'; }

    public function rules()
    {
        return [
            [['suite_id', 'tc_id'], 'required'],
            [['suite_id', 'tc_id', 'sort_order'], 'integer'],
        ];
    }

    public function getSuite()
    {
        return $this->hasOne(TestSuite::class, ['id' => 'suite_id']);
    }

    public function getTestCase()
    {
        return $this->hasOne(TestCase::class, ['id' => 'tc_id']);
    }
}


/**
 * TestRun Model - Represents a testing execution cycle
 */
class TestRun extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'test_runs'; }

    public function behaviors()
    {
        return [[
            'class' => \yii\behaviors\TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    const STATUS_DRAFT = 'draft';
    const STATUS_PLANNED = 'planned';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CLOSED = 'closed';
    const STATUS_CANCELLED = 'cancelled';

    const EXECUTION_MANUAL = 'manual';
    const EXECUTION_AUTOMATED = 'automated';
    const EXECUTION_HYBRID = 'hybrid';

    public function rules()
    {
        return [
            [['project_id', 'name'], 'required'],
            [['project_id', 'plan_id', 'automation_tool_id', 'executed_by', 'created_by', 'total_cases', 'passed', 'failed', 'blocked', 'skipped', 'not_run'], 'integer'],
            [['name', 'description', 'review_notes'], 'string'],
            [['run_id'], 'string', 'max' => 50],
            [['name'], 'string', 'max' => 255],
            [['environment', 'build_version', 'browser', 'os'], 'string', 'max' => 100],
            [['execution_type'], 'in', 'range' => [self::EXECUTION_MANUAL, self::EXECUTION_AUTOMATED, self::EXECUTION_HYBRID]],
            [['status'], 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_PLANNED, self::STATUS_IN_PROGRESS, self::STATUS_COMPLETED, self::STATUS_CLOSED, self::STATUS_CANCELLED]],
            [['started_at', 'completed_at', 'closed_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'run_id' => 'Run ID',
            'name' => 'Run Name',
            'description' => 'Description',
            'plan_id' => 'Test Plan',
            'environment' => 'Environment',
            'build_version' => 'Build Version',
            'execution_type' => 'Execution Type',
            'automation_tool_id' => 'Automation Tool',
            'browser' => 'Browser',
            'os' => 'Operating System',
            'started_at' => 'Started At',
            'completed_at' => 'Completed At',
            'executed_by' => 'Executed By',
            'status' => 'Status',
            'total_cases' => 'Total Cases',
            'passed' => 'Passed',
            'failed' => 'Failed',
            'blocked' => 'Blocked',
            'skipped' => 'Skipped',
            'not_run' => 'Not Run',
            'created_by' => 'Created By',
        ];
    }

    public function getProject()
    {
        return $this->hasOne(Project::class, ['id' => 'project_id']);
    }

    public function getPlan()
    {
        return $this->hasOne(TestPlan::class, ['id' => 'plan_id']);
    }

    public function getExecutedBy()
    {
        return $this->hasOne(User::class, ['id' => 'executed_by']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getRunCases()
    {
        return $this->hasMany(TestRunCase::class, ['run_id' => 'id']);
    }

    public function getTestCases()
    {
        return $this->hasMany(TestCase::class, ['id' => 'tc_id'])
            ->viaTable('test_run_cases', ['run_id' => 'id']);
    }

    public function getStatusBadge()
    {
        $map = [
            self::STATUS_DRAFT => 'secondary',
            self::STATUS_PLANNED => 'info',
            self::STATUS_IN_PROGRESS => 'warning',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CLOSED => 'dark',
            self::STATUS_CANCELLED => 'danger',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }

    public static function getStatusOptions()
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PLANNED => 'Planned',
            self::STATUS_IN_PROGRESS => 'In Progress',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CLOSED => 'Closed',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    /**
     * Allowed run lifecycle transitions per revised testing workflow (§20):
     * draft → planned → in_progress → completed → closed (cancelled from early states)
     */
    public static function getStatusTransitions()
    {
        return [
            self::STATUS_DRAFT => [self::STATUS_PLANNED, self::STATUS_IN_PROGRESS, self::STATUS_CANCELLED],
            self::STATUS_PLANNED => [self::STATUS_IN_PROGRESS, self::STATUS_CANCELLED],
            self::STATUS_IN_PROGRESS => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_COMPLETED => [self::STATUS_CLOSED, self::STATUS_IN_PROGRESS],
            self::STATUS_CLOSED => [],
            self::STATUS_CANCELLED => [self::STATUS_DRAFT],
        ];
    }

    public function canTransitionTo($status)
    {
        $transitions = self::getStatusTransitions();
        return in_array($status, $transitions[$this->status] ?? []);
    }

    public function getExecutionTypeLabel()
    {
        $types = [
            self::EXECUTION_MANUAL => 'Manual',
            self::EXECUTION_AUTOMATED => 'Automated',
            self::EXECUTION_HYBRID => 'Hybrid',
        ];
        return $types[$this->execution_type] ?? ucfirst($this->execution_type);
    }

    public function getExecutionTypeBadge()
    {
        $map = [
            self::EXECUTION_MANUAL => 'secondary',
            self::EXECUTION_AUTOMATED => 'primary',
            self::EXECUTION_HYBRID => 'info',
        ];
        $color = $map[$this->execution_type] ?? 'secondary';
        return "<span class=\"badge bg-{$color}\">{$this->getExecutionTypeLabel()}</span>";
    }

    public function getPassRate()
    {
        $executed = $this->passed + $this->failed + $this->blocked + $this->skipped;
        if ($executed == 0) return 0;
        return round(($this->passed / $executed) * 100, 1);
    }

    public function getExecutionProgress()
    {
        if ($this->total_cases == 0) return 0;
        $executed = $this->passed + $this->failed + $this->blocked + $this->skipped;
        return round(($executed / $this->total_cases) * 100, 1);
    }

    public function getDuration()
    {
        if (!$this->started_at) return null;
        $end = $this->completed_at ?: date('Y-m-d H:i:s');
        $start = new \DateTime($this->started_at);
        $finish = new \DateTime($end);
        $diff = $start->diff($finish);
        if ($diff->days > 0) return $diff->days . 'd ' . $diff->h . 'h';
        if ($diff->h > 0) return $diff->h . 'h ' . $diff->i . 'm';
        return $diff->i . 'm ' . $diff->s . 's';
    }

    public function updateStats()
    {
        $stats = TestRunCase::find()
            ->where(['run_id' => $this->id])
            ->select(['status', 'COUNT(*) as cnt'])
            ->groupBy('status')
            ->asArray()
            ->all();

        // Reset counters first — regrouped stats only include statuses currently present
        $this->passed = 0;
        $this->failed = 0;
        $this->blocked = 0;
        $this->skipped = 0;
        $this->not_run = 0;
        $this->total_cases = TestRunCase::find()->where(['run_id' => $this->id])->count();
        foreach ($stats as $stat) {
            switch ($stat['status']) {
                case 'pass': $this->passed = $stat['cnt']; break;
                case 'fail': $this->failed = $stat['cnt']; break;
                case 'blocked': $this->blocked = $stat['cnt']; break;
                case 'skipped': $this->skipped = $stat['cnt']; break;
                case 'not_run': $this->not_run = $stat['cnt']; break;
                default: $this->not_run += $stat['cnt']; break; // in_progress counts as pending
            }
        }
        $this->save(false);
    }

    public function getTestCasesCount()
    {
        return $this->total_cases;
    }

    public function getProgress()
    {
        return [
            'pending' => $this->not_run,
            'passed' => $this->passed,
            'failed' => $this->failed,
            'blocked' => $this->blocked,
            'skipped' => $this->skipped,
        ];
    }

    public function canStart()
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PLANNED]);
    }

    /**
     * Evaluate run results against completion conditions before closure (§19).
     * Returns counts, pass rate, open defect stats for the run's cases,
     * and boolean checks used by the closure UI.
     */
    public function getExitEvaluation()
    {
        $tcIds = TestRunCase::find()->where(['run_id' => $this->id])->select('tc_id')->column();

        $openDefects = 0;
        $criticalOpenDefects = 0;
        if (!empty($tcIds)) {
            $openDefects = \app\models\Defect::find()
                ->where(['in', 'tc_id', $tcIds])
                ->andWhere(['in', 'status', ['open', 'in_progress', 'fixed']])
                ->count();
            $criticalOpenDefects = \app\models\Defect::find()
                ->where(['in', 'tc_id', $tcIds])
                ->andWhere(['in', 'status', ['open', 'in_progress', 'fixed']])
                ->andWhere(['in', 'severity', ['critical', 'blocker']])
                ->count();
        }

        $pending = $this->not_run;
        $evaluation = [
            'total' => (int)$this->total_cases,
            'passed' => (int)$this->passed,
            'failed' => (int)$this->failed,
            'blocked' => (int)$this->blocked,
            'skipped' => (int)$this->skipped,
            'not_run' => (int)$pending,
            'pass_rate' => $this->getPassRate(),
            'progress' => $this->getExecutionProgress(),
            'open_defects' => (int)$openDefects,
            'critical_open_defects' => (int)$criticalOpenDefects,
        ];
        $evaluation['checks'] = [
            'all_executed' => $this->total_cases > 0 && $pending == 0,
            'no_failures' => $this->failed == 0,
            'no_critical_defects' => $criticalOpenDefects == 0,
            'no_open_defects' => $openDefects == 0,
        ];
        $evaluation['ready_for_closure'] = $evaluation['checks']['all_executed']
            && $evaluation['checks']['no_critical_defects'];
        return $evaluation;
    }

    public static function generateRunId($projectId)
    {
        $last = static::find()->where(['project_id' => $projectId])->orderBy(['id' => SORT_DESC])->one();
        $next = $last ? ((int)substr($last->run_id, 3)) + 1 : 1;
        return 'TR-' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }
}


/**
 * TestRunCase Model - Links test runs to test cases with execution status
 */
class TestRunCase extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'test_run_cases'; }

    public function rules()
    {
        return [
            [['run_id', 'tc_id'], 'required'],
            [['run_id', 'tc_id', 'assigned_to', 'execution_id', 'sort_order'], 'integer'],
            [['execution_type'], 'in', 'range' => ['manual', 'automated']],
            [['status'], 'in', 'range' => ['not_run', 'in_progress', 'pass', 'fail', 'blocked', 'skipped']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'run_id' => 'Test Run',
            'tc_id' => 'Test Case',
            'execution_type' => 'Execution Type',
            'assigned_to' => 'Assigned To',
            'status' => 'Status',
            'execution_id' => 'Execution',
        ];
    }

    public function getRun()
    {
        return $this->hasOne(TestRun::class, ['id' => 'run_id']);
    }

    public function getTestCase()
    {
        return $this->hasOne(TestCase::class, ['id' => 'tc_id']);
    }

    public function getAssignedTo()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_to']);
    }

    public function getExecution()
    {
        return $this->hasOne(TestExecution::class, ['id' => 'execution_id']);
    }

    public function getStatusBadge()
    {
        $map = [
            'not_run' => 'secondary',
            'in_progress' => 'info',
            'pass' => 'success',
            'fail' => 'danger',
            'blocked' => 'warning',
            'skipped' => 'dark',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }
}


/**
 * TestEvidence Model - Stores evidence/artifacts for test executions
 */
class TestEvidence extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'test_evidence'; }

    public function rules()
    {
        return [
            [['execution_id', 'evidence_type', 'file_path', 'file_name'], 'required'],
            [['execution_id', 'file_size', 'created_by'], 'integer'],
            [['evidence_type'], 'in', 'range' => ['screenshot','video','log','trace','attachment','api_response','console_output','report']],
            [['file_path', 'file_name', 'mime_type'], 'string', 'max' => 500],
            [['description'], 'string'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'execution_id' => 'Execution',
            'evidence_type' => 'Type',
            'file_path' => 'File Path',
            'file_name' => 'File Name',
            'file_size' => 'File Size',
            'mime_type' => 'MIME Type',
            'description' => 'Description',
            'created_by' => 'Uploaded By',
        ];
    }

    public function getExecution()
    {
        return $this->hasOne(TestExecution::class, ['id' => 'execution_id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getTypeIcon()
    {
        $icons = [
            'screenshot' => 'fas fa-camera',
            'video' => 'fas fa-video',
            'log' => 'fas fa-file-alt',
            'trace' => 'fas fa-project-diagram',
            'attachment' => 'fas fa-paperclip',
            'api_response' => 'fas fa-exchange-alt',
            'console_output' => 'fas fa-terminal',
            'report' => 'fas fa-file-pdf',
        ];
        return $icons[$this->evidence_type] ?? 'fas fa-file';
    }

    public function getTypeBadge()
    {
        $map = [
            'screenshot' => 'info',
            'video' => 'primary',
            'log' => 'secondary',
            'trace' => 'warning',
            'attachment' => 'dark',
            'api_response' => 'success',
            'console_output' => 'info',
            'report' => 'danger',
        ];
        $color = $map[$this->evidence_type] ?? 'secondary';
        $label = ucwords(str_replace('_', ' ', $this->evidence_type));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }

    public function getFileSizeFormatted()
    {
        if ($this->file_size >= 1048576) {
            return round($this->file_size / 1048576, 1) . ' MB';
        }
        if ($this->file_size >= 1024) {
            return round($this->file_size / 1024, 1) . ' KB';
        }
        return $this->file_size . ' B';
    }
}


/**
 * AutomationMapping Model - Maps a test case to an automation tool test (§8)
 */
class AutomationMapping extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'automation_mappings'; }

    public function behaviors()
    {
        return [[
            'class' => \yii\behaviors\TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['project_id', 'tc_id', 'tool_type'], 'required'],
            [['project_id', 'tc_id', 'created_by'], 'integer'],
            [['tool_type'], 'string', 'max' => 50],
            [['tool_type'], 'in', 'range' => array_keys(self::getAutomationToolOptions())],
            [['test_file'], 'string', 'max' => 500],
            [['test_identifier'], 'string', 'max' => 255],
            [['config'], 'string'],
            [['is_active'], 'boolean'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'tc_id' => 'Test Case',
            'tool_type' => 'Automation Tool',
            'test_file' => 'Test File',
            'test_identifier' => 'Test Identifier',
            'config' => 'Tool Configuration (JSON)',
            'is_active' => 'Active',
        ];
    }

    public function getTestCase()
    {
        return $this->hasOne(TestCase::class, ['id' => 'tc_id']);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Automation tool types supported by the adapter layer.
     * Only 'playwright' has a runner implementation today; the rest are
     * registry placeholders so configurations can be prepared in advance.
     */
    public static function getAutomationToolOptions()
    {
        return [
            'playwright' => 'Playwright',
            'selenium'   => 'Selenium',
            'cypress'    => 'Cypress',
            'postman'    => 'Postman/Newman',
            'jmeter'     => 'JMeter',
            'zap'        => 'OWASP ZAP',
        ];
    }

    public function getToolLabel()
    {
        $options = self::getAutomationToolOptions();
        return $options[$this->tool_type] ?? ucfirst($this->tool_type);
    }

    public function getToolBadge()
    {
        $map = [
            'playwright' => 'success',
            'selenium'   => 'primary',
            'cypress'    => 'info',
            'postman'    => 'warning',
            'jmeter'     => 'danger',
            'zap'        => 'dark',
        ];
        $color = $map[$this->tool_type] ?? 'secondary';
        return '<span class="badge bg-' . $color . '">' . $this->getToolLabel() . '</span>';
    }

    public function getConfigArray()
    {
        $config = $this->config;
        if (is_string($config)) {
            $config = json_decode($config, true);
        }
        return is_array($config) ? $config : [];
    }
}


/**
 * AutomationJob Model - Asynchronous automation execution job (§12)
 */
class AutomationJob extends \yii\db\ActiveRecord
{
    public static function tableName() { return 'automation_jobs'; }

    const STATUS_QUEUED = 'queued';
    const STATUS_RUNNING = 'running';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';

    public function rules()
    {
        return [
            [['project_id', 'tool_type'], 'required'],
            [['project_id', 'test_run_id', 'total', 'passed', 'failed', 'skipped', 'queued_by'], 'integer'],
            [['tool_type'], 'string', 'max' => 50],
            [['status'], 'in', 'range' => [self::STATUS_QUEUED, self::STATUS_RUNNING, self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED]],
            [['payload', 'result_summary', 'log', 'error'], 'string'],
            [['queued_at', 'started_at', 'finished_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'Job ID',
            'test_run_id' => 'Test Run',
            'tool_type' => 'Tool',
            'status' => 'Status',
            'total' => 'Total',
            'passed' => 'Passed',
            'failed' => 'Failed',
            'skipped' => 'Skipped',
            'queued_by' => 'Queued By',
            'queued_at' => 'Queued At',
            'started_at' => 'Started At',
            'finished_at' => 'Finished At',
        ];
    }

    public function getRun()
    {
        return $this->hasOne(TestRun::class, ['id' => 'test_run_id']);
    }

    public function getQueuedBy()
    {
        return $this->hasOne(User::class, ['id' => 'queued_by']);
    }

    public function getStatusBadge()
    {
        $map = [
            self::STATUS_QUEUED => 'secondary',
            self::STATUS_RUNNING => 'warning',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_FAILED => 'danger',
            self::STATUS_CANCELLED => 'dark',
        ];
        $color = $map[$this->status] ?? 'secondary';
        $label = ucfirst($this->status);
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }

    public function getJobId()
    {
        return 'JOB-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    public function getProgress()
    {
        if (!$this->total) return 0;
        return round((($this->passed + $this->failed + $this->skipped) / $this->total) * 100, 1);
    }

    public function isFinished()
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED]);
    }

    public function getDuration()
    {
        if (!$this->started_at) return null;
        $end = $this->finished_at ?: date('Y-m-d H:i:s');
        $start = new \DateTime($this->started_at);
        $finish = new \DateTime($end);
        $diff = $start->diff($finish);
        if ($diff->h > 0) return $diff->h . 'h ' . $diff->i . 'm';
        return $diff->i . 'm ' . $diff->s . 's';
    }
}
