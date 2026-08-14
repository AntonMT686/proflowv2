<?php
namespace app\modules\admin\controllers;

use Yii;
use yii\web\Controller;
use yii\web\UploadedFile;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;
use app\models\User;
use app\models\UserManual;
use app\helpers\AuditHelper;

class UserManualController extends Controller
{
    public $layout = '@app/views/layouts/main';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['download'],
                        'roles' => ['@'],
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function($rule, $action) {
                            $user = Yii::$app->user->identity;
                            return $user && ($user->isAdmin() || $user->isPM());
                        }
                    ],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $projectId = $project ? $project->id : null;

        $query = UserManual::find()->with(['project', 'uploadedBy']);

        if (!$user->isAdmin()) {
            $query->andWhere(['project_id' => $projectId]);
        }

        $module = Yii::$app->request->get('module');
        $active = Yii::$app->request->get('active');

        if ($module) $query->andWhere(['module' => $module]);
        if ($active !== '') $query->andWhere(['is_active' => $active !== null ? (int)$active : 1]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query->orderBy(['created_at' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', compact('dataProvider', 'project', 'user'));
    }

    public function actionCreate()
    {
        $user = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $projectId = $project ? $project->id : null;

        if (!$projectId && !$user->isAdmin()) {
            Yii::$app->session->setFlash('error', 'Please select a project first.');
            return $this->redirect(['default/index']);
        }

        $model = new UserManual();

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());
            $file = UploadedFile::getInstance($model, 'file_name');

            if ($file) {
                $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
                $ext = strtolower($file->extension);
                if (!in_array($ext, $allowed)) {
                    Yii::$app->session->setFlash('error', 'Only PDF, Word, and Excel files are allowed.');
                    return $this->render('create', compact('model', 'project', 'user'));
                }

                $uploadDir = Yii::getAlias('@webroot/uploads/manuals/');
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                $safeName = uniqid('manual_') . '.' . $ext;
                $filePath = 'uploads/manuals/' . $safeName;
                $fullPath = Yii::getAlias('@webroot/') . $filePath;

                try {
                    if ($file->saveAs($fullPath)) {
                        $model->project_id = $projectId ?: Yii::$app->request->post('UserManual')['project_id'];
                        $model->file_name = $file->name;
                        $model->file_path = $filePath;
                        $model->file_type = $ext;
                        $model->file_size = $file->size;
                        $model->uploaded_by = $user->id;

                        try {
                            if ($model->save()) {
                                AuditHelper::log('admin', 'upload_manual', 'user_manual', $model->id, 'Uploaded manual: ' . $model->file_name);
                                Yii::$app->session->setFlash('success', 'User manual uploaded successfully.');
                                return $this->redirect(['index']);
                            }
                        } catch (\Exception $e) {
                            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                            return $this->render('create', compact('model', 'project', 'user'));
                        }
                    }
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'File upload failed: ' . $e->getMessage());
                    return $this->render('create', compact('model', 'project', 'user'));
                }
            } else {
                Yii::$app->session->setFlash('error', 'Please select a file to upload.');
            }
        }

        return $this->render('create', compact('model', 'project', 'user'));
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $user = Yii::$app->user->identity;

        if (Yii::$app->request->isPost) {
            $model->load(Yii::$app->request->post());
            $file = UploadedFile::getInstance($model, 'file_name');

            if ($file) {
                $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
                $ext = strtolower($file->extension);
                if (!in_array($ext, $allowed)) {
                    Yii::$app->session->setFlash('error', 'Only PDF, Word, and Excel files are allowed.');
                    return $this->render('update', compact('model', 'user'));
                }

                $oldFile = Yii::getAlias('@webroot/') . $model->file_path;
                if (is_file($oldFile)) {
                    try {
                        unlink($oldFile);
                    } catch (\Exception $e) {
                        Yii::$app->session->setFlash('error', 'Failed to delete old file: ' . $e->getMessage());
                        return $this->render('update', compact('model', 'user'));
                    }
                }

                $uploadDir = Yii::getAlias('@webroot/uploads/manuals/');
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                $safeName = uniqid('manual_') . '.' . $ext;
                $filePath = 'uploads/manuals/' . $safeName;
                $fullPath = Yii::getAlias('@webroot/') . $filePath;

                try {
                    if ($file->saveAs($fullPath)) {
                        $model->file_name = $file->name;
                        $model->file_path = $filePath;
                        $model->file_type = $ext;
                        $model->file_size = $file->size;
                    }
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'File upload failed: ' . $e->getMessage());
                    return $this->render('update', compact('model', 'user'));
                }
            }

            try {
                if ($model->save()) {
                    AuditHelper::log('admin', 'update_manual', 'user_manual', $model->id, 'Updated manual: ' . $model->file_name);
                    Yii::$app->session->setFlash('success', 'User manual updated successfully.');
                    return $this->redirect(['index']);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->render('update', compact('model', 'user'));
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $filePath = Yii::getAlias('@webroot/') . $model->file_path;
        if (is_file($filePath)) {
            try {
                unlink($filePath);
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Failed to delete file: ' . $e->getMessage());
                return $this->redirect(['index']);
            }
        }
        AuditHelper::log('admin', 'delete_manual', 'user_manual', $model->id, 'Deleted manual: ' . $model->file_name);
        try {
            $model->delete();
            Yii::$app->session->setFlash('success', 'User manual deleted.');
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
        }
        return $this->redirect(['index']);
    }

    public function actionToggle($id)
    {
        $model = $this->findModel($id);
        $model->is_active = $model->is_active ? 0 : 1;
        try {
            $model->save(false);
            AuditHelper::log('admin', 'toggle_manual', 'user_manual', $model->id, ($model->is_active ? 'Enabled' : 'Disabled') . ' manual: ' . $model->file_name);
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
        }
        return $this->redirect(['index']);
    }

    public function actionToggleDownload($id)
    {
        $model = $this->findModel($id);
        $model->allow_download = $model->allow_download ? 0 : 1;
        try {
            $model->save(false);
            AuditHelper::log('admin', 'toggle_download', 'user_manual', $model->id, ($model->allow_download ? 'Enabled' : 'Disabled') . ' download for manual: ' . $model->file_name);
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
        }
        return $this->redirect(['index']);
    }

    public function actionDownload($id)
    {
        $model = $this->findModel($id);

        if (!$model->is_active) {
            throw new NotFoundHttpException('The requested manual is not available.');
        }

        if (!$model->allow_download) {
            $user = Yii::$app->user->identity;
            if (!$user || (!$user->isAdmin() && !$user->isPM())) {
                throw new NotFoundHttpException('Download not allowed.');
            }
        }

        $fullPath = Yii::getAlias('@webroot/') . $model->file_path;
        if (!is_file($fullPath)) {
            throw new NotFoundHttpException('File not found.');
        }

        return Yii::$app->response->sendFile($fullPath, $model->file_name);
    }

    protected function findModel($id)
    {
        $model = UserManual::findOne($id);
        if (!$model) throw new NotFoundHttpException('User manual not found.');
        return $model;
    }
}
