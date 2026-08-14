<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\User;
use app\models\Project;
use app\models\AccessRequest;
use app\models\UserManual;

/**
 * SiteController - Login, Logout, Project Selection, Error
 */
class SiteController extends Controller
{
    public $layout = 'main';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout', 'select-project', 'manual', 'change-password', 'forgot-password', 'reset-password'],
                'rules' => [
                    ['allow' => true, 'actions' => ['forgot-password', 'reset-password'], 'roles' => ['?']],
                    ['allow' => true, 'actions' => ['logout', 'select-project', 'manual', 'change-password'], 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    public function actions()
    {
        return [
            'error' => ['class' => 'yii\web\ErrorAction'],
            'captcha' => ['class' => 'yii\captcha\CaptchaAction', 'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null],
        ];
    }

    public function actionIndex()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }
        // Redirect to dashboard
        return $this->redirect(['dashboard/index']);
    }

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['site/index']);
        }

        $model = new \app\models\LoginForm();

        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            $user = Yii::$app->user->identity;

            // Update last login
            User::updateAll(['last_login' => new \yii\db\Expression('NOW()')], ['id' => $user->id]);

            // Log activity
            $this->logActivity('auth', 'login', 'user', $user->id, 'User logged in');

            // Create welcome notification
            $this->createNotification($user->id, 'login', 'Welcome back!',
                "You logged in as {$user->full_name} (" . strtolower($user->getRoleName()) . ')');

            // Check how many projects user has
            $projects = $user->getProjects();

            if ($user->isAdmin()) {
                return $this->redirect(['admin/default/index']);
            }

            if (count($projects) === 0) {
                if ($user->isGuest()) {
                    return $this->redirect(['dashboard/guest']);
                }
                Yii::$app->session->setFlash('warning', 'You are not assigned to any project. Please request project access.');
                return $this->redirect(['dashboard/index']);
            }

            if (count($projects) === 1) {
                Yii::$app->session->set('current_project_id', $projects[0]->id);
                return $this->redirect(['dashboard/index']);
            }

            // Multiple projects - show selection page
            return $this->redirect(['site/select-project']);
        }

        $this->layout = 'auth';
        return $this->render('login', ['model' => $model]);
    }

    public function actionLogout()
    {
        $userId = Yii::$app->user->id;
        $this->logActivity('auth', 'logout', 'user', $userId, 'User logged out');
        Yii::$app->session->remove('current_project_id');
        Yii::$app->user->logout();
        return $this->goHome();
    }

    public function actionSelectProject()
    {
        $user = Yii::$app->user->identity;
        $projects = $user->getProjects();

        if (Yii::$app->request->isPost) {
            $projectId = Yii::$app->request->post('project_id');
            $project = Project::findOne($projectId);

            if ($project) {
                Yii::$app->session->set('current_project_id', $projectId);
                return $this->redirect(['dashboard/index']);
            }
        }

        $this->layout = 'auth';
        return $this->render('select-project', ['projects' => $projects]);
    }

    public function actionProfile()
    {
        $user = Yii::$app->user->identity;
        return $this->render('profile', ['user' => $user]);
    }

    public function actionSettings()
    {
        $user = Yii::$app->user->identity;
        return $this->render('settings', ['user' => $user]);
    }

    public function actionManual()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $query = UserManual::find()->with('uploadedBy')
            ->andWhere(['is_active' => 1]);

        if ($project) {
            $query->andWhere(['project_id' => $project->id]);
        } elseif (!$user->isAdmin()) {
            $query->andWhere(['project_id' => 0]);
        }

        $module = Yii::$app->request->get('module');
        if ($module) $query->andWhere(['module' => $module]);

        $manuals = $query->orderBy(['created_at' => SORT_DESC])->all();

        return $this->render('manual', compact('manuals', 'project'));
    }

    public function actionRequestAccess()
    {
        $user = Yii::$app->user->identity;
        $projects = Project::find()->where(['status' => ['planning','active']])->limit(10)->all();

        if (Yii::$app->request->isPost) {
            $projectId = Yii::$app->request->post('project_id');
            $requestedRole = Yii::$app->request->post('requested_role', 'developer');
            $message = Yii::$app->request->post('message');

            if (!$projectId) {
                Yii::$app->session->setFlash('error', 'Please select a project.');
                return $this->render('request-access', compact('user','projects'));
            }

            Yii::$app->db->createCommand()->insert('access_requests', [
                'user_id' => $user->id,
                'project_id' => $projectId,
                'requested_role' => $requestedRole,
                'message' => $message,
                'status' => 'pending',
                'created_at' => new \yii\db\Expression('NOW()'),
            ])->execute();

            $project = Project::findOne($projectId);
            \app\helpers\AuditHelper::log('access', 'request', 'access_request', 0,
                $user->full_name . ' requested ' . $requestedRole . ' access to ' . ($project ? $project->name : '#' . $projectId));

            Yii::$app->session->setFlash('success', 'Access request submitted successfully.');
            return $this->redirect(['dashboard/guest']);
        }

        return $this->render('request-access', compact('user','projects'));
    }

    public function actionForgotPassword()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['site/index']);
        }

        $model = new \app\models\PasswordResetRequestForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->session->setFlash('success', 'Check your email for further instructions.');
                return $this->goHome();
            }
            Yii::$app->session->setFlash('error', 'Sorry, we were unable to send the email. Please try again later.');
        }

        $this->layout = 'auth';
        return $this->render('request-password-reset', ['model' => $model]);
    }

    public function actionResetPassword($token)
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['site/index']);
        }

        try {
            $model = new \app\models\ResetPasswordForm($token);
        } catch (\yii\base\InvalidArgumentException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->redirect(['site/forgot-password']);
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            $this->logActivity('auth', 'reset_password', 'user', Yii::$app->user->id ?? 0, 'Password reset successfully');
            Yii::$app->session->setFlash('success', 'New password saved successfully. You can now login.');
            return $this->redirect(['site/login']);
        }

        $this->layout = 'auth';
        return $this->render('reset-password', ['model' => $model]);
    }

    public function actionChangePassword()
    {
        $model = new \app\models\ChangePasswordForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->changePassword()) {
            $this->logActivity('auth', 'change_password', 'user', Yii::$app->user->id, 'Password changed');
            Yii::$app->session->setFlash('success', 'Your password has been changed successfully.');
            return $this->redirect(['site/profile']);
        }

        return $this->render('change-password', ['model' => $model]);
    }

    private function createNotification($userId, $type, $title, $message, $data = [])
    {
        try {
            Yii::$app->db->createCommand()->insert('notifications', [
                'user_id' => $userId,
                'type'    => $type,
                'title'   => $title,
                'message' => $message,
                'data'    => json_encode($data),
                'is_read' => 0,
                'created_at' => new \yii\db\Expression('NOW()'),
            ])->execute();
        } catch (\Exception $e) {}
    }

    private function logActivity($module, $action, $entityType, $entityId, $description)
    {
        try {
            Yii::$app->db->createCommand()->insert('activity_logs', [
                'user_id'     => Yii::$app->user->id ?? null,
                'project_id'  => Yii::$app->session->get('current_project_id'),
                'module'      => $module,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'description' => $description,
                'ip_address'  => Yii::$app->request->userIP,
                'user_agent'  => substr(Yii::$app->request->userAgent, 0, 500),
                'created_at'  => new \yii\db\Expression('NOW()'),
            ])->execute();
        } catch (\Exception $e) {}
    }
}
