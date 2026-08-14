<?php
namespace app\modules\admin\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use app\models\User;
use app\models\Project;
use app\helpers\AuditHelper;

class DefaultController extends Controller
{
    public $layout = '@app/views/layouts/main';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [[
                    'allow' => true, 'roles' => ['@'],
                    'matchCallback' => function($rule, $action) {
                        $user = Yii::$app->user->identity;
                        return $user && ($user->isAdmin() || $user->isPM() || $user->isTL());
                    }
                ]],
            ],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        return $this->render('index', compact('user'));
    }

    // ---- USER MANAGEMENT (Admin/PM) ----
    public function actionUsers()
    {
        $user = Yii::$app->user->identity;
        if (!$user->isAdmin() && !$user->isPM()) {
            return $this->redirect(['default/index']);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => User::find()->with(['role'])->orderBy(['created_at' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('users', compact('dataProvider','user'));
    }

    public function actionCreateUser()
    {
        $currentUser = Yii::$app->user->identity;
        if (!$currentUser->isAdmin() && !$currentUser->isPM()) {
            return $this->redirect(['default/index']);
        }

        $model = new User();

        if ($model->load(Yii::$app->request->post())) {
            if (empty($model->password)) {
                $model->addError('password', 'Password is required.');
            }
            if ($model->hasErrors()) {
                Yii::$app->session->setFlash('error', 'Please fix the errors below.');
            } elseif (!$model->validate()) {
                Yii::$app->session->setFlash('error', 'Please fix the errors below.');
            } else {
                $model->setPassword($model->password);
                $model->generateAuthKey();
                $model->created_by = $currentUser->id;
                try {
                    if ($model->save()) {
                        AuditHelper::log('admin', 'create', 'user', $model->id, 'Created user: ' . $model->username);
                        Yii::$app->session->setFlash('success', 'User created successfully.');
                        return $this->redirect(['default/users']);
                    }
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                }
            }
        }

        $roles = \app\models\Role::find()->all();
        return $this->render('create-user', compact('model','roles'));
    }

    public function actionUpdateUser($id)
    {
        $currentUser = Yii::$app->user->identity;
        $user = User::findOne($id);

        if ($user->load(Yii::$app->request->post())) {
            if (!empty($user->password)) $user->setPassword($user->password);
            try {
                if ($user->save()) {
                    AuditHelper::log('admin', 'update', 'user', $user->id, 'Updated user: ' . $user->username);
                    Yii::$app->session->setFlash('success', 'User updated.');
                    return $this->redirect(['default/users']);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $roles = \app\models\Role::find()->all();
        return $this->render('update-user', compact('user','roles'));
    }

    public function actionToggleUser($id)
    {
        $user = User::findOne($id);
        if ($user) {
            $user->status = $user->status ? 0 : 1;
            try {
                $user->save(false);
                AuditHelper::log('admin', 'toggle', 'user', $user->id, ($user->status ? 'Activated' : 'Deactivated') . ' user: ' . $user->username);
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(['default/users']);
    }

    // ---- PROJECT MANAGEMENT ----
    public function actionProjects()
    {
        $user = Yii::$app->user->identity;
        $query = Project::find()->with(['pm']);
        if (!$user->isAdmin()) {
            $query->where(['pm_id' => $user->id]);
        }

        $dataProvider = new ActiveDataProvider(['query' => $query, 'pagination' => ['pageSize' => 20]]);
        return $this->render('projects', compact('dataProvider','user'));
    }

    public function actionCreateProject()
    {
        $currentUser = Yii::$app->user->identity;
        $model = new Project();
        $model->status = 'planning';
        $model->priority = 'medium';
        $model->pm_id = $currentUser->isPM() ? $currentUser->id : null;

        if ($model->load(Yii::$app->request->post())) {
            $model->created_by = $currentUser->id;
            // Auto code
            if (empty($model->code)) {
                $last = Project::find()->orderBy(['id' => SORT_DESC])->one();
                $next = $last ? $last->id + 1 : 1;
                $model->code = 'PRJ-' . str_pad($next, 3, '0', STR_PAD_LEFT);
            }
            try {
                if ($model->save()) {
                    AuditHelper::log('admin', 'create', 'project', $model->id, 'Created project: ' . $model->name);
                    // Add PM as member
                    try {
                        Yii::$app->db->createCommand()->insert('project_members', [
                            'project_id' => $model->id, 'user_id' => $model->pm_id,
                            'role_in_project' => 'pm', 'joined_at' => date('Y-m-d'), 'is_active' => 1
                        ])->execute();
                    } catch (\Exception $e) {
                        // Skip member insert failure
                    }
                    Yii::$app->session->setFlash('success', 'Project created.');
                    return $this->redirect(['default/project-config', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $pms = User::find()->where(['role_id' => User::ROLE_PM, 'status' => 1])->all();
        return $this->render('create-project', compact('model','pms'));
    }

    public function actionProjectConfig($id)
    {
        $project = Project::findOne($id);
        $members = \app\models\ProjectMember::find()->where(['project_id' => $id])->with(['user'])->all();
        $allUsers = User::find()->where(['status' => 1])->andWhere(['not in', 'role_id', [User::ROLE_ADMIN, User::ROLE_GUEST]])->all();
        $gitConfig = Yii::$app->db->createCommand('SELECT * FROM git_config WHERE project_id = :pid', [':pid' => $id])->queryOne();

        return $this->render('project-config', compact('project','members','allUsers','gitConfig'));
    }

    public function actionAddMember($projectId)
    {
        $userId = Yii::$app->request->post('user_id');
        $role   = Yii::$app->request->post('role_in_project', 'developer');
        $user   = \app\models\User::findOne($userId);

        $exists = \app\models\ProjectMember::findOne(['project_id' => $projectId, 'user_id' => $userId]);
        try {
            if (!$exists) {
                Yii::$app->db->createCommand()->insert('project_members', [
                    'project_id' => $projectId, 'user_id' => $userId,
                    'role_in_project' => $role, 'joined_at' => date('Y-m-d'), 'is_active' => 1
                ])->execute();
            } else {
                \app\models\ProjectMember::updateAll(['is_active' => 1, 'role_in_project' => $role], ['project_id' => $projectId, 'user_id' => $userId]);
            }
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            return $this->redirect(['default/project-config', 'id' => $projectId]);
        }

        AuditHelper::log('admin', 'add_member', 'project_member', 0, 'Added ' . ($user ? $user->full_name : '') . ' to project as ' . $role);
        Yii::$app->session->setFlash('success', 'Member added to project.');
        return $this->redirect(['default/project-config', 'id' => $projectId]);
    }

    public function actionRemoveMember($projectId)
    {
        $memberId = Yii::$app->request->post('member_id');
        if ($memberId) {
            try {
                \app\models\ProjectMember::deleteAll(['id' => $memberId, 'project_id' => $projectId]);
                AuditHelper::log('admin', 'remove_member', 'project_member', $memberId, 'Removed member #' . $memberId . ' from project');
                Yii::$app->session->setFlash('success', 'Member removed from project.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(['default/project-config', 'id' => $projectId]);
    }

    public function actionUpdateProject($id)
    {
        $model = Project::findOne($id);
        if ($model && $model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('admin', 'update', 'project', $model->id, 'Updated project: ' . $model->name);
                    Yii::$app->session->setFlash('success', 'Project updated.');
                } else {
                    Yii::$app->session->setFlash('error', 'Failed to update project.');
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(['default/project-config', 'id' => $id]);
    }

    // ---- GIT CONFIGURATION ----
    public function actionGitConfig($projectId)
    {
        $user = Yii::$app->user->identity;
        $project = Project::findOne($projectId);
        if (!$project) {
            throw new \yii\web\NotFoundHttpException('Project not found.');
        }

        $model = Yii::$app->db->createCommand('SELECT * FROM git_config WHERE project_id = :pid', [':pid' => $projectId])->queryOne();

        if (Yii::$app->request->isPost) {
            $data = Yii::$app->request->post();

            $provider = $data['provider'] ?? 'gitlab';
            $serverUrl = trim($data['server_url'] ?? '');
            $repositoryName = trim($data['repository_name'] ?? '');

            if (!array_key_exists($provider, \app\models\GitConfig::getProviderOptions())) {
                Yii::$app->session->setFlash('error', 'Invalid git provider selected.');
                return $this->redirect(['default/git-config', 'projectId' => $projectId]);
            }
            if ($serverUrl === '' || $repositoryName === '') {
                Yii::$app->session->setFlash('error', 'Server URL and Repository Name are required.');
                return $this->redirect(['default/git-config', 'projectId' => $projectId]);
            }

            // Keep the stored token when the password field is left blank
            $accessToken = trim($data['access_token'] ?? '');
            if ($accessToken === '' && $model) {
                $accessToken = $model['access_token'];
            }

            $columns = [
                'provider'         => $provider,
                'server_url'       => $serverUrl,
                'access_token'     => $accessToken !== '' ? $accessToken : null,
                'group_namespace'  => trim($data['group_namespace'] ?? ''),
                'repository_name'  => $repositoryName,
                'default_branch'   => trim($data['default_branch'] ?? '') ?: 'main',
                'branch_prefix'    => trim($data['branch_prefix'] ?? '') ?: 'feature/',
                'webhook_url'      => trim($data['webhook_url'] ?? '') ?: null,
                'is_active'        => !empty($data['is_active']) ? 1 : 0,
            ];

            try {
                if ($model) {
                    Yii::$app->db->createCommand()->update('git_config', $columns, ['id' => $model['id']])->execute();
                } else {
                    Yii::$app->db->createCommand()->insert('git_config', $columns + [
                        'project_id' => $projectId,
                        'created_by' => $user->id,
                    ])->execute();
                }
                $gitId = $model ? $model['id'] : (int)Yii::$app->db->getLastInsertID();
                AuditHelper::log('admin', 'save_git_config', 'git_config', $gitId, 'Saved git config for ' . $project->name);
                Yii::$app->session->setFlash('success', 'Git configuration saved.');
                return $this->redirect(['default/project-config', 'id' => $projectId]);
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        // Whether a global provider token exists (Admin → Integrations) for fallback display
        $globalTokenAvailable = false;
        if ($model && empty($model['access_token']) && in_array($model['provider'], ['gitlab', 'github'], true)) {
            $service = new \app\modules\development\components\GitService($projectId);
            $globalTokenAvailable = !empty($service->resolveToken());
        }

        return $this->render('git-config', compact('project','model','globalTokenAvailable'));
    }

    /**
     * AJAX: test connectivity for the posted (unsaved) git configuration.
     * Reuses the development module's GitService: node git service health
     * check first, then remote repository verification (ls-remote).
     */
    public function actionGitConfigTest($projectId)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $project = Project::findOne($projectId);
        if (!$project) {
            return ['success' => false, 'message' => 'Project not found.'];
        }

        $data = Yii::$app->request->post();
        $stored = Yii::$app->db->createCommand('SELECT * FROM git_config WHERE project_id = :pid', [':pid' => $projectId])->queryOne();

        // Use the stored token when the form field was left blank
        $accessToken = trim($data['access_token'] ?? '');
        if ($accessToken === '' && $stored) {
            $accessToken = $stored['access_token'];
        }

        $config = new \app\models\GitConfig();
        $config->project_id       = (int)$projectId;
        $config->provider         = $data['provider'] ?? 'gitlab';
        $config->server_url       = trim($data['server_url'] ?? '');
        $config->access_token     = $accessToken;
        $config->group_namespace  = trim($data['group_namespace'] ?? '');
        $config->repository_name  = trim($data['repository_name'] ?? '');
        $config->default_branch   = trim($data['default_branch'] ?? '') ?: 'main';
        $config->branch_prefix    = trim($data['branch_prefix'] ?? '') ?: 'feature/';

        $service = new \app\modules\development\components\GitService($projectId);
        $service->config = $config;

        if (empty($config->server_url) || empty($config->repository_name)) {
            return ['success' => false, 'message' => 'Server URL and Repository Name are required before testing.'];
        }

        list($available, $message) = $service->isAvailable();
        if (!$available) {
            return ['success' => false, 'message' => $message];
        }

        $result = $service->verifyRemote();
        if (!empty($result['success'])) {
            return ['success' => true, 'message' => 'Connection successful: remote repository is reachable.'];
        }
        return ['success' => false, 'message' => 'Remote verification failed: ' . ($result['error'] ?? 'unknown error')];
    }

    /**
     * Remove the git configuration for a project (POST only).
     */
    public function actionGitConfigRemove($projectId)
    {
        $project = Project::findOne($projectId);
        if (!$project) {
            throw new \yii\web\NotFoundHttpException('Project not found.');
        }
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['default/git-config', 'projectId' => $projectId]);
        }

        $model = Yii::$app->db->createCommand('SELECT id FROM git_config WHERE project_id = :pid', [':pid' => $projectId])->queryOne();
        if ($model) {
            try {
                Yii::$app->db->createCommand()->delete('git_config', ['id' => $model['id']])->execute();
                AuditHelper::log('admin', 'remove_git_config', 'git_config', $model['id'], 'Removed git config for ' . $project->name);
                Yii::$app->session->setFlash('success', 'Git configuration removed.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                return $this->redirect(['default/git-config', 'projectId' => $projectId]);
            }
        }
        return $this->redirect(['default/project-config', 'id' => $projectId]);
    }

    // ---- TOOL INTEGRATIONS ----
    public function actionIntegrations()
    {
        $tools = Yii::$app->db->createCommand('SELECT t1.* FROM tool_integrations t1 LEFT JOIN tool_integrations t2 ON t1.tool_type = t2.tool_type AND t1.id < t2.id WHERE t2.id IS NULL')->queryAll();
        return $this->render('integrations', compact('tools'));
    }

    public function actionSaveIntegration()
    {
        $user = Yii::$app->user->identity;
        $contentType = Yii::$app->request->headers->get('Content-Type', '');
        $isJson = strpos($contentType, 'application/json') !== false;
        $data = Yii::$app->request->post();

        $toolType = $data['tool_type'] ?? '';

        $existing = Yii::$app->db->createCommand('SELECT * FROM tool_integrations WHERE tool_type = :t ORDER BY id DESC LIMIT 1', [
            ':t' => $toolType,
        ])->queryOne();

        try {
            // Simple toggle (JSON) - just update is_active
            if ($isJson && empty($data['name'])) {
                if ($existing) {
                    Yii::$app->db->createCommand()->update('tool_integrations', [
                        'is_active' => $data['is_active'] ?? 0,
                    ], ['id' => $existing['id']])->execute();
                }
                Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
                return ['success' => true];
            }

            // Build config from tool-specific field definitions
            $fields = \app\models\ToolIntegration::getFieldDefinitions($toolType);
            $config = [];
            $existingConfig = $existing ? $this->decodeConfig($existing['config']) : [];
            foreach ($fields as $f) {
                $key = $f['key'];
                if ($f['type'] === 'password') {
                    // If password field is blank, check for existing value from hidden field or database
                    if (empty($data[$key])) {
                        $existingVal = $data['_existing_' . $key] ?? $existingConfig[$key] ?? '';
                        $config[$key] = $existingVal;
                    } else {
                        $config[$key] = $data[$key];
                    }
                } else {
                    $config[$key] = $data[$key] ?? '';
                }
            }

            if ($existing) {
                Yii::$app->db->createCommand()->update('tool_integrations', [
                    'name' => $data['name'] ?? $toolType,
                    'config' => json_encode($config),
                    'is_active' => isset($data['is_active']) ? (is_numeric($data['is_active']) ? $data['is_active'] : 1) : 0,
                ], ['id' => $existing['id']])->execute();
            } else {
                Yii::$app->db->createCommand()->insert('tool_integrations', [
                    'project_id' => null,
                    'tool_type'  => $toolType,
                    'name'       => $data['name'] ?? $toolType,
                    'config'     => json_encode($config),
                    'created_by' => $user->id,
                    'is_active'  => isset($data['is_active']) ? $data['is_active'] : 0,
                ])->execute();
            }

            $integrationId = $existing ? $existing['id'] : (int)Yii::$app->db->getLastInsertID();
            AuditHelper::log('admin', 'save_integration', 'tool_integration', $integrationId, 'Saved integration: ' . ($data['name'] ?? $toolType));

            if ($isJson) {
                Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
                return ['success' => true];
            }

            Yii::$app->session->setFlash('success', 'Integration saved.');
            return $this->redirect(['default/integrations']);
        } catch (\Exception $e) {
            if ($isJson) {
                Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
                return ['success' => false, 'error' => $e->getMessage()];
            }
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            return $this->redirect(['default/integrations']);
        }
    }

    private function decodeConfig($raw)
    {
        $d = json_decode($raw, true);
        if (!is_array($d) && is_string($d)) {
            $d = json_decode($d, true);
        }
        return is_array($d) ? $d : [];
    }

    public function actionTestIntegration()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $data = Yii::$app->request->post();
        $toolType = $data['tool_type'] ?? '';

        // Always read from database as primary source
        $cfg = Yii::$app->db->createCommand('SELECT * FROM tool_integrations WHERE tool_type = :t ORDER BY id DESC LIMIT 1', [
            ':t' => $toolType,
        ])->queryOne();

        if (!$cfg) {
            return ['success' => false, 'message' => 'Integration not configured.'];
        }

        $config = $this->decodeConfig($cfg['config']);

        // Merge frontend config (for password fields that may have been updated)
        if (!empty($data['config']) && is_array($data['config'])) {
            foreach ($data['config'] as $k => $v) {
                if (!empty($v) && $v !== '') {
                    $config[$k] = $v;
                }
            }
        }

        if (!is_array($config) || empty($config)) {
            return ['success' => false, 'message' => 'Integration config is invalid.'];
        }

        try {
            switch ($toolType) {
                case 'jira':
                    return $this->testJira($config);
                case 'gitlab':
                    return $this->testGitLab($config);
                case 'github':
                    return $this->testGitHub($config);
                case 'onlyoffice':
                    return $this->testOnlyOffice($config);
                case 'ldap':
                    return $this->testLdap($config);
                case 'smtp':
                    return $this->testSmtp($config);
                default:
                    return $this->testGeneric($config);
            }
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Connection error: ' . $e->getMessage()];
        }
    }

    private function testJira($config)
    {
        $url = rtrim($config['baseUrl'] ?? $config['url'] ?? '', '/') . '/rest/api/3/myself';
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? $config['token'] ?? '';
        if (empty($url) || empty($username)) {
            return ['success' => false, 'message' => 'Jira Base URL and Username are required.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERPWD => $username . ':' . $password,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        if ($curlError) {
            return ['success' => false, 'message' => 'Jira connection error: ' . $curlError];
        }
        if ($httpCode === 200) {
            return ['success' => true, 'message' => 'Jira connection successful.'];
        }
        return ['success' => false, 'message' => 'Jira authentication failed (HTTP ' . $httpCode . '). Check Base URL, username, and API token.'];
    }

    private function testGitLab($config)
    {
        $url = rtrim($config['url'] ?? '', '/') . '/api/v4/projects?per_page=1';
        $token = $config['token'] ?? '';
        if (empty($url)) {
            return ['success' => false, 'message' => 'GitLab URL is required.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER => ['PRIVATE-TOKEN: ' . $token, 'Accept: application/json'],
        ]);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode === 200) {
            return ['success' => true, 'message' => 'GitLab connection successful.'];
        }
        return ['success' => false, 'message' => 'GitLab connection failed (HTTP ' . $httpCode . '). Check URL and token.'];
    }

    private function testGitHub($config)
    {
        $url = rtrim($config['url'] ?? '', '/') . '/user';
        $token = $config['token'] ?? '';
        if (empty($url)) {
            return ['success' => false, 'message' => 'GitHub URL is required.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            // GitHub rejects requests without a User-Agent with HTTP 403
            CURLOPT_USERAGENT => 'ProFlow-Admin/2.0',
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Accept: application/vnd.github.v3+json'],
        ]);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode === 200) {
            return ['success' => true, 'message' => 'GitHub connection successful.'];
        }
        $detail = json_decode($res, true);
        $reason = !empty($detail['message']) ? $detail['message'] : trim((string)$res);
        return ['success' => false, 'message' => 'GitHub connection failed (HTTP ' . $httpCode . '). ' . ($reason !== '' ? $reason : 'Check URL and token.')];
    }

    private function testOnlyOffice($config)
    {
        $url = $config['onlyOfficeUrl'] ?? $config['url'] ?? '';
        if (empty($url)) {
            return ['success' => false, 'message' => 'OnlyOffice Document API URL is required.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode >= 200 && $httpCode < 500) {
            return ['success' => true, 'message' => 'OnlyOffice server is reachable (HTTP ' . $httpCode . ').'];
        }
        return ['success' => false, 'message' => 'OnlyOffice server unreachable (HTTP ' . $httpCode . ').'];
    }

    private function testLdap($config)
    {
        if (!function_exists('ldap_connect')) {
            return ['success' => false, 'message' => 'PHP LDAP extension is not installed.'];
        }
        $host = $config['host'] ?? '';
        $port = $config['port'] ?? 389;
        $bindDn = $config['bindDn'] ?? '';
        $bindPassword = $config['bindPassword'] ?? '';
        if (empty($host)) {
            return ['success' => false, 'message' => 'LDAP Host is required.'];
        }
        $conn = ldap_connect($host, (int)$port);
        if (!$conn) {
            return ['success' => false, 'message' => 'Could not connect to LDAP server.'];
        }
        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 10);
        if (!empty($bindDn)) {
            $bound = @ldap_bind($conn, $bindDn, $bindPassword);
        } else {
            $bound = @ldap_bind($conn);
        }
        ldap_close($conn);
        if ($bound) {
            return ['success' => true, 'message' => 'LDAP bind successful.'];
        }
        return ['success' => false, 'message' => 'LDAP bind failed. Check host, port, and bind credentials.'];
    }

    private function testSmtp($config)
    {
        if (empty($config['host'])) {
            return ['success' => false, 'message' => 'SMTP Host is required.'];
        }
        // The node email worker owns SMTP delivery — verify through it
        $base = rtrim(Yii::$app->params['nodeServerUrl'] ?? '', '/');
        if (!$base) {
            return ['success' => false, 'message' => 'nodeServerUrl is not configured.'];
        }
        $ch = curl_init($base . '/notifications/test-smtp');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['config' => $config]),
        ]);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        curl_close($ch);
        if ($errno) {
            return ['success' => false, 'message' => 'Node email worker unreachable — start node-app/server.js.'];
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return ['success' => false, 'message' => 'Unexpected response from the email worker (restart node-app/server.js).'];
        }
        return ['success' => !empty($data['success']), 'message' => $data['message'] ?? 'SMTP test completed.'];
    }

    private function testGeneric($config)
    {
        $url = $config['url'] ?? '';
        $token = $config['token'] ?? '';
        if (empty($url)) {
            return ['success' => false, 'message' => 'No URL configured for this integration.'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER => $token ? ['Authorization: Bearer ' . $token] : [],
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode >= 200 && $httpCode < 500) {
            return ['success' => true, 'message' => 'Connection successful (HTTP ' . $httpCode . ').'];
        }
        return ['success' => false, 'message' => 'Connection failed (HTTP ' . $httpCode . ').'];
    }

    // ---- MASTER DATA ----
    public function actionMasterData()
    {
        $configs = Yii::$app->db->createCommand('SELECT * FROM master_config ORDER BY config_group, sort_order')->queryAll();
        $groups  = array_unique(array_column($configs, 'config_group'));
        return $this->render('master-data', compact('configs','groups'));
    }

    public function actionSaveMasterConfig()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $data = Yii::$app->request->post();
        $id = $data['id'] ?? null;
        try {
            if ($id) {
                Yii::$app->db->createCommand()->update('master_config', [
                    'config_key'   => $data['config_key'],
                    'config_value' => $data['config_value'] ?? '',
                    'label'        => $data['label'] ?? '',
                    'sort_order'   => $data['sort_order'] ?? 0,
                    'is_active'    => isset($data['is_active']) ? 1 : 0,
                ], ['id' => $id])->execute();
                $configId = $id;
            } else {
                Yii::$app->db->createCommand()->insert('master_config', [
                    'config_group' => $data['config_group'],
                    'config_key'   => $data['config_key'],
                    'config_value' => $data['config_value'] ?? '',
                    'label'        => $data['label'] ?? '',
                    'sort_order'   => $data['sort_order'] ?? 0,
                    'is_active'    => isset($data['is_active']) ? 1 : 0,
                ])->execute();
                $configId = (int)Yii::$app->db->getLastInsertID();
            }
            AuditHelper::log('admin', 'save_config', 'master_config', $configId, 'Saved config: ' . $data['config_key']);
            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function actionToggleMasterConfig()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $data = Yii::$app->request->post();
        $id = $data['id'] ?? null;
        $active = $data['is_active'] ?? 0;
        if ($id) {
            try {
                Yii::$app->db->createCommand()->update('master_config', ['is_active' => $active], ['id' => $id])->execute();
                $configLabel = Yii::$app->db->createCommand('SELECT config_key FROM master_config WHERE id = :id', [':id' => $id])->queryScalar();
                AuditHelper::log('admin', 'toggle_config', 'master_config', $id, ($active ? 'Enabled' : 'Disabled') . ' config: ' . ($configLabel ?: ''));
                return ['success' => true];
            } catch (\Exception $e) {
                return ['success' => false, 'error' => $e->getMessage()];
            }
        }
        return ['success' => false];
    }

    // ---- ACCESS REQUESTS ----
    public function actionAccessRequests()
    {
        $user = Yii::$app->user->identity;
        $requests = Yii::$app->db->createCommand('
            SELECT ar.*, u.full_name, u.email, p.name as project_name
            FROM access_requests ar
            JOIN users u ON u.id = ar.user_id
            JOIN projects p ON p.id = ar.project_id
            WHERE ar.status = "pending"
            ORDER BY ar.created_at DESC
        ')->queryAll();
        return $this->render('access-requests', compact('requests','user'));
    }

    public function actionHandleAccessRequest($id)
    {
        $user   = Yii::$app->user->identity;
        $action = Yii::$app->request->post('action');
        $notes  = Yii::$app->request->post('notes');

        $req = Yii::$app->db->createCommand('SELECT * FROM access_requests WHERE id = :id', [':id' => $id])->queryOne();

        $requestUser = $req ? \app\models\User::findOne($req['user_id']) : null;

        if ($req && $action === 'approve') {
            try {
                Yii::$app->db->createCommand()->update('access_requests', [
                    'status' => 'approved', 'reviewed_by' => $user->id, 'review_notes' => $notes,
                ], ['id' => $id])->execute();

                // Add to project
                $exists = \app\models\ProjectMember::findOne(['project_id' => $req['project_id'], 'user_id' => $req['user_id']]);
                if (!$exists) {
                    Yii::$app->db->createCommand()->insert('project_members', [
                        'project_id' => $req['project_id'], 'user_id' => $req['user_id'],
                        'role_in_project' => $req['requested_role'], 'joined_at' => date('Y-m-d'), 'is_active' => 1
                    ])->execute();
                }

                // Promote user from guest to requested role
                $roleMap = ['developer' => 4, 'tester' => 5, 'ba' => 6, 'designer' => 7];
                $newRole = $roleMap[$req['requested_role']] ?? null;
                if ($newRole) {
                    if ($requestUser && $requestUser->role_id == \app\models\User::ROLE_GUEST) {
                        Yii::$app->db->createCommand()->update('users', ['role_id' => $newRole], ['id' => $req['user_id']])->execute();
                    }
                }

                AuditHelper::log('admin', $action, 'access_request', $req['id'], 'Approved access request for ' . ($requestUser ? $requestUser->full_name : '') . ' → ' . $req['requested_role']);
                Yii::$app->session->setFlash('success', 'Access request approved.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                return $this->redirect(['default/access-requests']);
            }
        } else {
            try {
                Yii::$app->db->createCommand()->update('access_requests', [
                    'status' => 'rejected', 'reviewed_by' => $user->id, 'review_notes' => $notes,
                ], ['id' => $id])->execute();
                AuditHelper::log('admin', $action, 'access_request', $req['id'], 'Rejected access request for ' . ($requestUser ? $requestUser->full_name : '') . ' → ' . $req['requested_role']);
                Yii::$app->session->setFlash('warning', 'Access request rejected.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->redirect(['default/access-requests']);
    }

    // ---- ACTIVITY LOG ----
    public function actionActivityLog()
    {
        $logs = $this->getActivityLogs(1, 50);

        $modules = Yii::$app->db->createCommand(
            'SELECT DISTINCT module FROM activity_logs WHERE module IS NOT NULL AND module != "" ORDER BY module'
        )->queryColumn();

        $actions = Yii::$app->db->createCommand(
            'SELECT DISTINCT action FROM activity_logs WHERE action IS NOT NULL AND action != "" ORDER BY action'
        )->queryColumn();

        $users = Yii::$app->db->createCommand('
            SELECT DISTINCT u.id, u.full_name FROM activity_logs al
            JOIN users u ON u.id = al.user_id
            ORDER BY u.full_name
        ')->queryAll();

        $totalCount = Yii::$app->db->createCommand('SELECT COUNT(*) FROM activity_logs')->queryScalar();
        $hasMore = $totalCount > 50;

        return $this->render('activity-log', compact('logs', 'modules', 'actions', 'users', 'hasMore'));
    }

    public function actionActivityLogData()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_HTML;

        $page = (int) Yii::$app->request->get('page', 2);
        $pageSize = 50;
        $logs = $this->getActivityLogs($page, $pageSize);

        $offset = ($page - 1) * $pageSize;
        $totalCount = Yii::$app->db->createCommand('SELECT COUNT(*) FROM activity_logs')->queryScalar();
        $hasMore = $totalCount > $offset + $pageSize;

        $groupedByDate = [];
        foreach ($logs as $l) {
            $date = substr($l['created_at'], 0, 10);
            $groupedByDate[$date][] = $l;
        }

        $html = $this->renderPartial('_activity-log-entries', compact('groupedByDate', 'hasMore'));
        return $html;
    }

    private function getActivityLogs($page, $pageSize)
    {
        $where = 'WHERE 1=1';
        $params = [];

        $module = Yii::$app->request->get('module');
        $action = Yii::$app->request->get('action_type');
        $userId = Yii::$app->request->get('user_id');
        $dateFrom = Yii::$app->request->get('date_from');
        $dateTo = Yii::$app->request->get('date_to');

        if ($module) { $where .= ' AND al.module = :mod'; $params[':mod'] = $module; }
        if ($action) { $where .= ' AND al.action = :act'; $params[':act'] = $action; }
        if ($userId) { $where .= ' AND al.user_id = :uid'; $params[':uid'] = $userId; }
        if ($dateFrom) { $where .= ' AND al.created_at >= :df'; $params[':df'] = $dateFrom . ' 00:00:00'; }
        if ($dateTo) { $where .= ' AND al.created_at <= :dt'; $params[':dt'] = $dateTo . ' 23:59:59'; }

        $offset = ($page - 1) * $pageSize;
        $params[':limit'] = $pageSize;
        $params[':offset'] = $offset;

        return Yii::$app->db->createCommand("
            SELECT al.*, u.full_name
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            $where
            ORDER BY al.created_at DESC
            LIMIT :limit OFFSET :offset
        ", $params)->queryAll();
    }

}
