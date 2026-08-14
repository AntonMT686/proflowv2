<?php
namespace app\modules\design\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use yii\web\UploadedFile;
use app\models\DisplayDesign;
use app\models\DesignWidget;
use app\models\DesignArtifact;
use app\models\DesignArtifactVersion;
use app\models\DesignSectionMapping;
use app\models\DesignDocumentTemplate;
use app\models\DesignRequirementLink;
use app\models\Requirement;
use app\models\User;
use app\helpers\AuditHelper;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Mpdf\Mpdf;

class DefaultController extends Controller
{
    public $layout = '@app/views/layouts/main';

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
        // Disable CSRF validation for AJAX-only API actions
        $ajaxActions = [
            'artifact-save',
            'artifact-submit',
            'artifact-assign-review',
            'artifact-review-action',
            'artifact-version-create',
            'artifact-version-restore',
            'artifact-link-requirement',
            'artifact-unlink-requirement',
            'widget-save',
            'widget-delete',
            'widget-reorder',
            'approve',
        ];
        if (in_array($action->id, $ajaxActions)) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $query = DisplayDesign::find()->where(['project_id' => $project->id]);

        $status  = Yii::$app->request->get('status');
        $type    = Yii::$app->request->get('page_type');
        $reqId   = Yii::$app->request->get('req_id');
        if ($status) $query->andWhere(['status' => $status]);
        if ($type)   $query->andWhere(['page_type' => $type]);
        if ($reqId)  $query->andWhere(['req_id' => $reqId]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query->with(['requirement','createdBy']),
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        $requirements = Requirement::find()
            ->where(['project_id' => $project->id])
            ->andWhere(['not in', 'status', ['draft','rejected','deferred']])
            ->all();

        return $this->render('index', compact('dataProvider','project','requirements'));
    }

    public function actionCreate($req_id = null)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = new DisplayDesign();
        $model->project_id = $project->id;
        $model->created_by = $user->id;
        $model->status     = 'draft';
        $model->version    = '1.0';

        if ($req_id) {
            $req = Requirement::findOne($req_id);
            if ($req && $req->project_id == $project->id) {
                $model->req_id = $req->id;
            }
        }

        if ($model->load(Yii::$app->request->post())) {
            $lastDd = DisplayDesign::find()->where(['project_id' => $project->id])->orderBy(['id' => SORT_DESC])->one();
            $nextNum = $lastDd ? ((int)str_replace('DD-', '', $lastDd->getDesignId())) + 1 : 1;
            $model->design_id = 'DD-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

            $wireframe = UploadedFile::getInstance($model, 'wireframe_path');
            if ($wireframe) {
                $uploadPath = Yii::getAlias('@webroot/uploads/designs/');
                if (!is_dir($uploadPath)) mkdir($uploadPath, 0777, true);
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $wireframe->name);
                try {
                    $wireframe->saveAs($uploadPath . $fileName);
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'Wireframe upload failed: ' . $e->getMessage());
                    return $this->render('create', compact('model','project','requirements'));
                }
                $model->wireframe_path = 'uploads/designs/' . $fileName;
            }

            try {
                if ($model->save()) {
                    AuditHelper::log('design', 'create', 'display_design', $model->id, 'Created design: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Design created successfully.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $requirements = Requirement::find()
            ->where(['project_id' => $project->id])
            ->andWhere(['not in', 'status', ['draft','rejected','deferred']])
            ->all();

        return $this->render('create', compact('model','project','requirements'));
    }

    public function actionView($id)
    {
        $project = User::getCurrentProject();
        $model   = DisplayDesign::findOne($id);
        if (!$model || $model->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Design not found.');
            return $this->redirect(['index']);
        }

        $widgets = DesignWidget::find()
            ->where(['design_id' => $id])
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        $artifacts = DesignArtifact::find()
            ->where(['design_id' => $id])
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        $allReqs = Requirement::find()
            ->where(['project_id' => $project->id])
            ->andWhere(['not in', 'status', ['draft','rejected','deferred']])
            ->all();

        return $this->render('view', compact('model','widgets','artifacts','allReqs','project'));
    }

    public function actionUpdate($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $model   = DisplayDesign::findOne($id);
        if (!$model || $model->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Design not found.');
            return $this->redirect(['index']);
        }

        $oldWireframe = $model->wireframe_path;

        if ($model->load(Yii::$app->request->post())) {
            $wireframe = UploadedFile::getInstance($model, 'wireframe_path');
            if ($wireframe) {
                $uploadPath = Yii::getAlias('@webroot/uploads/designs/');
                if (!is_dir($uploadPath)) mkdir($uploadPath, 0777, true);
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $wireframe->name);
                try {
                    $wireframe->saveAs($uploadPath . $fileName);
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'Wireframe upload failed: ' . $e->getMessage());
                    return $this->render('update', compact('model','project','requirements'));
                }
                $model->wireframe_path = 'uploads/designs/' . $fileName;
            } else {
                $model->wireframe_path = $oldWireframe;
            }

            try {
                if ($model->save()) {
                    AuditHelper::log('design', 'update', 'display_design', $model->id, 'Updated design: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Design updated successfully.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $requirements = Requirement::find()
            ->where(['project_id' => $project->id])
            ->andWhere(['not in', 'status', ['draft','rejected','deferred']])
            ->all();

        return $this->render('update', compact('model','project','requirements'));
    }

    public function actionDelete($id)
    {
        $project = User::getCurrentProject();
        $model   = DisplayDesign::findOne($id);
        if ($model && $model->project_id == $project->id) {
            DesignWidget::deleteAll(['design_id' => $id]);
            if ($model->wireframe_path) {
                $fpath = Yii::getAlias('@webroot/' . $model->wireframe_path);
                if (file_exists($fpath)) {
                    try {
                        unlink($fpath);
                    } catch (\Exception $e) {
                        Yii::$app->session->setFlash('error', 'Failed to delete wireframe file: ' . $e->getMessage());
                    }
                }
            }
            AuditHelper::log('design', 'delete', 'display_design', $model->id, 'Deleted design: ' . $model->title);
            try {
                $model->delete();
                Yii::$app->session->setFlash('success', 'Design deleted.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(['index']);
    }

    public function actionReview()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $isReviewer = $user->isTL() || $user->isPM() || $user->isAdmin();

        if (Yii::$app->request->isPost && Yii::$app->request->post('action') === 'assign') {
            $ddIds    = Yii::$app->request->post('dd_ids', []);
            $reviewer = Yii::$app->request->post('reviewer_id');
            DisplayDesign::updateAll(
                ['status' => 'under_review', 'reviewed_by' => $reviewer],
                ['id' => $ddIds, 'project_id' => $project->id]
            );
            Yii::$app->session->setFlash('success', 'Designs assigned for review.');
            return $this->redirect(['review']);
        }

        $pendingReview = DisplayDesign::find()
            ->where(['project_id' => $project->id, 'status' => 'draft'])
            ->with(['createdBy', 'requirement'])->all();

        $underReview = DisplayDesign::find()
            ->where(['project_id' => $project->id, 'status' => 'under_review'])
            ->with(['reviewedBy', 'createdBy', 'requirement'])->all();

        $myReviews = [];
        if ($isReviewer) {
            $myReviews = DisplayDesign::find()
                ->where(['project_id' => $project->id, 'status' => 'under_review', 'reviewed_by' => $user->id])
                ->with(['createdBy', 'requirement'])->all();
        }

        $members = $this->getProjectMembers($project->id, ['tl','pm']);
        return $this->render('review', compact('pendingReview','underReview','myReviews','members','project','user'));
    }

    public function actionApprove($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $model   = DisplayDesign::findOne($id);
        if (!$model || $model->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Not found']);
        }

        $action   = Yii::$app->request->post('action');
        $comments = Yii::$app->request->post('comments');

        if ($action === 'approve') {
            $model->status         = 'approved';
            $model->approved_by    = $user->id;
            $model->review_comments = $comments;
            try {
                $model->save(false);
                AuditHelper::log('design', 'approve', 'display_design', $model->id, 'Design approved: ' . $model->title);
                
                // Send notification to design creator
                if ($model->created_by && $model->created_by != $user->id) {
                    $this->sendNotification(
                        $model->created_by,
                        'design_approved',
                        'Design Approved',
                        "Your design '" . $model->page_name . "' has been approved by " . $user->full_name,
                        ['design_id' => $model->id, 'design_name' => $model->page_name]
                    );
                }
                
                return $this->asJson(['success' => true]);
            } catch (\Exception $e) {
                return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
            }
        } elseif ($action === 'reject') {
            $model->status         = 'rejected';
            $model->review_comments = $comments;
            try {
                $model->save(false);
                AuditHelper::log('design', 'reject', 'display_design', $model->id, 'Design rejected: ' . $model->title);
                
                // Send notification to design creator
                if ($model->created_by && $model->created_by != $user->id) {
                    $this->sendNotification(
                        $model->created_by,
                        'design_rejected',
                        'Design Rejected',
                        "Your design '" . $model->page_name . "' has been rejected by " . $user->full_name . ". Comments: " . $comments,
                        ['design_id' => $model->id, 'design_name' => $model->page_name]
                    );
                }
                
                return $this->asJson(['success' => true]);
            } catch (\Exception $e) {
                return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
            }
        }

        return $this->asJson(['success' => false, 'error' => 'Invalid action']);
    }

    public function actionWidgetSave()
    {
        $project = User::getCurrentProject();
        $id      = Yii::$app->request->post('id');
        $data    = Yii::$app->request->post();

        if ($id) {
            $widget = DesignWidget::findOne($id);
            if (!$widget) return $this->asJson(['success' => false]);
            $design = DisplayDesign::findOne($widget->design_id);
            if (!$design || $design->project_id != $project->id) return $this->asJson(['success' => false]);
            $isNew = false;
        } else {
            $widget = new DesignWidget();
            $widget->design_id  = $data['design_id'];
            $widget->sort_order = (int)(DesignWidget::find()->where(['design_id' => $data['design_id']])->max('sort_order')) + 1;
            $design = DisplayDesign::findOne($widget->design_id);
            if (!$design || $design->project_id != $project->id) return $this->asJson(['success' => false]);
            $isNew = true;
        }

        $widget->widget_name = $data['widget_name'] ?? '';
        $widget->widget_type = $data['widget_type'] ?? 'text';
        $widget->label       = $data['label'] ?? '';
        $widget->field_name  = $data['field_name'] ?? '';
        $widget->is_required = !empty($data['is_required']) ? 1 : 0;
        $widget->validation_rules = $data['validation_rules'] ?? '';

        if (!empty($data['properties'])) {
            $widget->properties = is_string($data['properties']) ? $data['properties'] : json_encode($data['properties']);
        }

        try {
            if ($widget->save()) {
                $designId = $widget->design_id;
                AuditHelper::log('design', $isNew ? 'create_widget' : 'update_widget', 'design_widget', $widget->id, ($isNew ? 'Created' : 'Updated') . ' widget: ' . $widget->widget_type . ' in design #' . $designId);
                return $this->asJson(['success' => true, 'widget' => $widget->toArray()]);
            }
            return $this->asJson(['success' => false, 'errors' => $widget->errors]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionWidgetDelete($id)
    {
        $project = User::getCurrentProject();
        $widget  = DesignWidget::findOne($id);
        if ($widget) {
            $design = DisplayDesign::findOne($widget->design_id);
            if ($design && $design->project_id == $project->id) {
                $designId = $widget->design_id;
                AuditHelper::log('design', 'delete_widget', 'design_widget', $widget->id, 'Deleted widget #' . $widget->id . ' from design #' . $designId);
                try {
                    $widget->delete();
                    return $this->asJson(['success' => true]);
                } catch (\Exception $e) {
                    return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
                }
            }
        }
        return $this->asJson(['success' => false]);
    }

    public function actionWidgetReorder()
    {
        $project = User::getCurrentProject();
        $order   = Yii::$app->request->post('order', []);
        foreach ($order as $item) {
            $widget = DesignWidget::findOne($item['id']);
            if ($widget) {
                $design = DisplayDesign::findOne($widget->design_id);
                if ($design && $design->project_id == $project->id) {
                    $widget->sort_order = (int)$item['sort_order'];
                    try {
                        $widget->save(false);
                    } catch (\Exception $e) {
                        // Skip failed reorder
                    }
                }
            }
        }
        return $this->asJson(['success' => true]);
    }

    // ============================================================
    // DESIGN ARTIFACT MANAGEMENT
    // ============================================================

    public function actionArtifactCreate($design_id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $design = DisplayDesign::findOne($design_id);
        if (!$design || $design->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Design not found.');
            return $this->redirect(['index']);
        }

        $model = new DesignArtifact();
        $model->design_id = $design_id;
        $model->created_by = Yii::$app->user->id;
        $model->status = 'draft';
        $model->version = '1.0';
        $model->source_type = 'integrated_tool';

        if ($model->load(Yii::$app->request->post())) {
            $model->sort_order = (int)(DesignArtifact::find()->where(['design_id' => $design_id])->max('sort_order')) + 1;

            // Auto-set document section from mapping
            $mapping = DesignSectionMapping::getMappingForType($model->artifact_type);
            if ($mapping) {
                $model->document_section = $mapping->document_section;
            }

            // Handle external URL
            if ($model->source_type === 'external_link' && $model->external_url) {
                // External link only, no XML needed
            }

            // Handle file upload
            $file = UploadedFile::getInstance($model, 'file');
            if ($file) {
                $uploadPath = Yii::getAlias('@webroot/uploads/designs/artifacts/');
                if (!is_dir($uploadPath)) mkdir($uploadPath, 0777, true);
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->name);
                try {
                    $file->saveAs($uploadPath . $fileName);
                    $model->file_path = 'uploads/designs/artifacts/' . $fileName;
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'File upload failed: ' . $e->getMessage());
                    return $this->render('artifact-create', compact('model', 'design', 'project'));
                }
            }

            try {
                if ($model->save()) {
                    AuditHelper::log('design', 'create_artifact', 'design_artifacts', $model->id, 'Created artifact: ' . $model->artifact_name);
                    Yii::$app->session->setFlash('success', 'Design artifact created successfully.');
                    return $this->redirect(['view', 'id' => $design_id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->render('artifact-create', compact('model', 'design', 'project'));
    }

    public function actionArtifactView($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $artifact = DesignArtifact::findOne($id);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Artifact not found.');
            return $this->redirect(['index']);
        }

        $versions = $artifact->getVersions()->all();
        $linkedReqs = Requirement::find()
            ->where(['project_id' => $project->id])
            ->andWhere(['not in', 'status', ['draft', 'rejected', 'deferred']])
            ->all();

        $members = $this->getProjectMembers($project->id, ['tl', 'pm']);

        return $this->render('artifact-view', compact('artifact', 'versions', 'linkedReqs', 'project', 'members'));
    }

    public function actionArtifactEdit($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $model = DesignArtifact::findOne($id);
        if (!$model || $model->design->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Artifact not found.');
            return $this->redirect(['index']);
        }

        if (!$model->canEdit()) {
            Yii::$app->session->setFlash('error', 'This artifact cannot be edited in its current status.');
            return $this->redirect(['artifact-view', 'id' => $id]);
        }

        if ($model->load(Yii::$app->request->post())) {
            // Auto-set document section from mapping
            $mapping = DesignSectionMapping::getMappingForType($model->artifact_type);
            if ($mapping) {
                $model->document_section = $mapping->document_section;
            }

            // Handle file upload
            $file = UploadedFile::getInstance($model, 'file');
            if ($file) {
                $uploadPath = Yii::getAlias('@webroot/uploads/designs/artifacts/');
                if (!is_dir($uploadPath)) mkdir($uploadPath, 0777, true);
                $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->name);
                try {
                    $file->saveAs($uploadPath . $fileName);
                    $model->file_path = 'uploads/designs/artifacts/' . $fileName;
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'File upload failed: ' . $e->getMessage());
                    return $this->render('artifact-edit', compact('model', 'project'));
                }
            }

            try {
                if ($model->save()) {
                    AuditHelper::log('design', 'update_artifact', 'design_artifacts', $model->id, 'Updated artifact: ' . $model->artifact_name);
                    Yii::$app->session->setFlash('success', 'Design artifact updated successfully.');
                    return $this->redirect(['artifact-view', 'id' => $id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->render('artifact-edit', compact('model', 'project'));
    }

    public function actionArtifactDelete($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $artifact = DesignArtifact::findOne($id);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Artifact not found.');
            return $this->redirect(['index']);
        }

        $designId = $artifact->design_id;
        try {
            AuditHelper::log('design', 'delete_artifact', 'design_artifacts', $artifact->id, 'Deleted artifact: ' . $artifact->artifact_name);
            $artifact->delete();
            Yii::$app->session->setFlash('success', 'Design artifact deleted.');
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $designId]);
    }

    public function actionArtifactEditor($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $artifact = DesignArtifact::findOne($id);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Artifact not found.');
            return $this->redirect(['index']);
        }

        // Fetch draw.io config from integration settings
        $drawioSettings = Yii::$app->db->createCommand(
            'SELECT config FROM tool_integrations WHERE tool_type = :t AND is_active = 1 ORDER BY id DESC LIMIT 1',
            [':t' => 'drawio']
        )->queryOne();

        $drawioConfig = [];
        if ($drawioSettings && $drawioSettings['config']) {
            $drawioConfig = json_decode($drawioSettings['config'], true) ?: [];
        }

        $drawioEmbedUrl = $drawioConfig['embedUrl'] ?? 'https://embed.diagrams.net';

        return $this->render('artifact-editor', compact('artifact', 'project', 'drawioEmbedUrl'));
    }

    public function actionArtifactSave()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $id = Yii::$app->request->post('id');
        $xml = Yii::$app->request->post('xml');
        $svg = Yii::$app->request->post('svg');

        if (!$id) return $this->asJson(['success' => false, 'error' => 'Missing artifact ID']);

        $artifact = DesignArtifact::findOne($id);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Artifact not found']);
        }

        if (!$artifact->canEdit()) {
            return $this->asJson(['success' => false, 'error' => 'Cannot edit in current status']);
        }

        $artifact->diagram_xml = $xml;
        if ($svg) {
            $artifact->diagram_svg = $svg;
        }

        try {
            if ($artifact->save(false)) {
                AuditHelper::log('design', 'save_diagram', 'design_artifacts', $artifact->id, 'Saved diagram: ' . $artifact->artifact_name);
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'error' => 'Save failed']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionArtifactSubmit($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $artifact = DesignArtifact::findOne($id);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Artifact not found']);
        }

        if (!$artifact->canSubmit()) {
            return $this->asJson(['success' => false, 'error' => 'Cannot submit in current status']);
        }

        $artifact->status = 'submitted';
        try {
            if ($artifact->save(false)) {
                AuditHelper::log('design', 'submit_artifact', 'design_artifacts', $artifact->id, 'Submitted artifact: ' . $artifact->artifact_name);
                
                // Notify PM/TL/Admin about artifact submission
                $user = Yii::$app->user->identity;
                $members = $this->getProjectMembers($project->id, ['pm', 'tl', 'admin']);
                foreach ($members as $member) {
                    if ($member['id'] != $user->id) {
                        $this->sendNotification(
                            $member['id'],
                            'artifact_submitted',
                            'Artifact Submitted for Review',
                            $user->full_name . " submitted '" . $artifact->artifact_name . "' for review in design " . $artifact->design->getDesignId(),
                            ['artifact_id' => $artifact->id, 'design_id' => $artifact->design_id]
                        );
                    }
                }
                
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'error' => 'Submit failed']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionArtifactAssignReview()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $artifactId = Yii::$app->request->post('artifact_id');
        $reviewerId = Yii::$app->request->post('reviewer_id');

        $artifact = DesignArtifact::findOne($artifactId);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Artifact not found']);
        }

        $artifact->status = 'under_review';
        $artifact->reviewed_by = $reviewerId;

        try {
            if ($artifact->save(false)) {
                AuditHelper::log('design', 'assign_review', 'design_artifacts', $artifact->id, 'Assigned for review: ' . $artifact->artifact_name);
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'error' => 'Assignment failed']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionArtifactReviewAction()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $artifactId = Yii::$app->request->post('artifact_id');
        $action = Yii::$app->request->post('action');
        $comments = Yii::$app->request->post('comments');

        $artifact = DesignArtifact::findOne($artifactId);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Artifact not found']);
        }

        $user = Yii::$app->user->identity;

        if ($action === 'approve') {
            $artifact->status = 'approved';
            $artifact->approved_by = $user->id;
            $artifact->review_comments = $comments;
            $artifact->approved_at = new \yii\db\Expression('NOW()');
        } elseif ($action === 'reject') {
            $artifact->status = 'changes_requested';
            $artifact->review_comments = $comments;
        } else {
            return $this->asJson(['success' => false, 'error' => 'Invalid action']);
        }

        try {
            if ($artifact->save(false)) {
                AuditHelper::log('design', $action . '_artifact', 'design_artifacts', $artifact->id, ucfirst($action) . ' artifact: ' . $artifact->artifact_name);
                
                // Notify artifact creator
                if ($artifact->created_by && $artifact->created_by != $user->id) {
                    $notificationType = $action === 'approve' ? 'artifact_approved' : 'artifact_changes_requested';
                    $notificationTitle = $action === 'approve' ? 'Artifact Approved' : 'Changes Requested';
                    $notificationMessage = $action === 'approve' 
                        ? "Your artifact '" . $artifact->artifact_name . "' has been approved by " . $user->full_name
                        : "Changes requested on '" . $artifact->artifact_name . "' by " . $user->full_name . ". Comments: " . $comments;
                    
                    $this->sendNotification(
                        $artifact->created_by,
                        $notificationType,
                        $notificationTitle,
                        $notificationMessage,
                        ['artifact_id' => $artifact->id, 'design_id' => $artifact->design_id]
                    );
                }
                
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'error' => 'Action failed']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionArtifactVersionCreate()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $artifactId = Yii::$app->request->post('artifact_id');
        $changeNotes = Yii::$app->request->post('change_notes', '');

        $artifact = DesignArtifact::findOne($artifactId);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Artifact not found']);
        }

        // Get next version number
        $lastVersion = DesignArtifactVersion::find()
            ->where(['artifact_id' => $artifactId])
            ->orderBy(['version' => SORT_DESC])
            ->one();

        if ($lastVersion) {
            $parts = explode('.', $lastVersion->version);
            $minor = isset($parts[1]) ? (int)$parts[1] + 1 : 1;
            $nextVersion = $parts[0] . '.' . $minor;
        } else {
            $nextVersion = '1.0';
        }

        $version = new DesignArtifactVersion();
        $version->artifact_id = $artifactId;
        $version->version = $nextVersion;
        $version->diagram_xml = $artifact->diagram_xml;
        $version->diagram_svg = $artifact->diagram_svg;
        $version->change_notes = $changeNotes;
        $version->status = $artifact->status;
        $version->created_by = Yii::$app->user->id;

        try {
            if ($version->save()) {
                // Update artifact version
                $artifact->version = $nextVersion;
                $artifact->save(false);

                AuditHelper::log('design', 'create_version', 'design_artifact_versions', $version->id, 'Created version ' . $nextVersion . ' for: ' . $artifact->artifact_name);
                return $this->asJson(['success' => true, 'version' => $nextVersion]);
            }
            return $this->asJson(['success' => false, 'error' => 'Version creation failed']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionArtifactVersionRestore($id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $version = DesignArtifactVersion::findOne($id);
        if (!$version || $version->artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Version not found']);
        }

        $artifact = $version->artifact;
        if (!$artifact->canEdit()) {
            return $this->asJson(['success' => false, 'error' => 'Cannot restore in current status']);
        }

        $artifact->diagram_xml = $version->diagram_xml;
        $artifact->diagram_svg = $version->diagram_svg;

        try {
            if ($artifact->save(false)) {
                AuditHelper::log('design', 'restore_version', 'design_artifacts', $artifact->id, 'Restored version ' . $version->version . ' for: ' . $artifact->artifact_name);
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'error' => 'Restore failed']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionArtifactLinkRequirement()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $artifactId = Yii::$app->request->post('artifact_id');
        $reqId = Yii::$app->request->post('req_id');
        $linkType = Yii::$app->request->post('link_type', 'implements');

        $artifact = DesignArtifact::findOne($artifactId);
        if (!$artifact || $artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Artifact not found']);
        }

        $req = Requirement::findOne($reqId);
        if (!$req || $req->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Requirement not found']);
        }

        // Check if link already exists
        $existing = DesignRequirementLink::find()
            ->where(['artifact_id' => $artifactId, 'req_id' => $reqId])
            ->one();

        if ($existing) {
            return $this->asJson(['success' => false, 'error' => 'Requirement already linked']);
        }

        $link = new DesignRequirementLink();
        $link->artifact_id = $artifactId;
        $link->req_id = $reqId;
        $link->link_type = $linkType;
        $link->created_by = Yii::$app->user->id;

        try {
            if ($link->save()) {
                AuditHelper::log('design', 'link_requirement', 'design_artifact_links', $link->id, 'Linked requirement ' . $req->req_id . ' to artifact');
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'error' => 'Link failed']);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionArtifactUnlinkRequirement()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->asJson(['success' => false, 'error' => 'No project selected']);

        $linkId = Yii::$app->request->post('link_id');

        $link = DesignRequirementLink::findOne($linkId);
        if (!$link || $link->artifact->design->project_id != $project->id) {
            return $this->asJson(['success' => false, 'error' => 'Link not found']);
        }

        try {
            $link->delete();
            AuditHelper::log('design', 'unlink_requirement', 'design_artifacts', $link->artifact_id, 'Unlinked requirement from artifact');
            return $this->asJson(['success' => true]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function actionGenerateDesignDocument($design_id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $design = DisplayDesign::findOne($design_id);
        if (!$design || $design->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Design not found.');
            return $this->redirect(['index']);
        }

        $artifacts = DesignArtifact::find()
            ->where(['design_id' => $design_id])
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        $template = DesignDocumentTemplate::getDefaultTemplate($project->id);
        $sections = $template ? $template->getSections() : [];

        $format = Yii::$app->request->get('format', 'docx');

        if ($format === 'pdf') {
            return $this->generateDesignPdf($design, $artifacts, $sections, $project);
        }

        return $this->generateDesignDocx($design, $artifacts, $sections, $project);
    }

    /**
     * Open design document in OnlyOffice editor
     * Generates DOCX from template, saves to uploads, renders OnlyOffice editor inline.
     */
    public function actionOpenDesignDocument($design_id)
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $design = DisplayDesign::findOne($design_id);
        if (!$design || $design->project_id != $project->id) {
            Yii::$app->session->setFlash('error', 'Design not found.');
            return $this->redirect(['index']);
        }

        $artifacts = DesignArtifact::find()
            ->where(['design_id' => $design_id])
            ->orderBy(['sort_order' => SORT_ASC])
            ->all();

        $template = DesignDocumentTemplate::getDefaultTemplate($project->id);
        $sections = $template ? $template->getSections() : [];

        // Fetch OnlyOffice config from integration settings
        $ooConfig = Yii::$app->db->createCommand(
            'SELECT config FROM tool_integrations WHERE tool_type = :t ORDER BY id DESC LIMIT 1',
            [':t' => 'onlyoffice']
        )->queryScalar();
        $ooSettings = $ooConfig ? json_decode($ooConfig, true) : [];
        if (is_string($ooSettings)) $ooSettings = json_decode($ooSettings, true);
        if (!is_array($ooSettings)) $ooSettings = [];

        $onlyofficeDocApiUrl = $ooSettings['onlyOfficeUrl'] ?? Yii::$app->params['onlyofficeDocApiUrl'] ?? '';
        $nodeServerUrl       = $ooSettings['nodeServerUrl'] ?? Yii::$app->params['nodeServerUrl'] ?? '';

        $user = Yii::$app->user->identity;

        // Build DOCX from template and save to design documents directory
        $designDocDir = Yii::getAlias('@webroot/uploads/designs/documents');
        if (!is_dir($designDocDir)) {
            mkdir($designDocDir, 0775, true);
        }

        $filename = 'design_doc_' . $design->getDesignId() . '_' . date('Ymd_His') . '.docx';
        $savedPath = $designDocDir . '/' . $filename;

        try {
            // Build section content map
            $sectionContentMap = [];
            foreach ($sections as $sectionDef) {
                $sectionName = $sectionDef['name'];
                $content = '';
                if (isset($artifactsBySection[$sectionName]) && !empty($artifactsBySection[$sectionName])) {
                    foreach ($artifactsBySection[$sectionName] as $artifact) {
                        $content .= "Artifact: {$artifact->artifact_name}\n";
                        $content .= "Type: {$artifact->getTypeLabel()}\n";
                        $content .= "Domain: " . ucfirst($artifact->design_domain) . "\n";
                        $content .= "Version: {$artifact->version}\n";
                        $content .= "Status: " . ucfirst(str_replace('_', ' ', $artifact->status)) . "\n";
                        if ($artifact->description) $content .= "{$artifact->description}\n";
                        $content .= "\n";
                    }
                } else {
                    $content = "No design artifacts mapped to this section.\n";
                }
                $sectionContentMap[strtoupper(str_replace(' ', '_', $sectionName)) . '_CONTENT'] = $content;
            }

            // Build traceability rows
            $traceRows = [];
            foreach ($artifacts as $artifact) {
                $links = DesignRequirementLink::find()->where(['artifact_id' => $artifact->id])->all();
                foreach ($links as $link) {
                    $req = $link->requirement;
                    if ($req) {
                        $traceRows[] = [
                            'req_id' => $req->req_id,
                            'title' => $req->title,
                            'artifact' => $artifact->artifact_name,
                            'link_type' => $link->link_type,
                        ];
                    }
                }
            }

            // Build Python script input JSON
            $pythonInput = [
                'template_path' => $template && $template->template_path
                    ? Yii::getAlias('@webroot/' . $template->template_path)
                    : null,
                'output_path' => $savedPath,
                'project_name' => $project->name,
                'project_code' => $project->code,
                'design_id' => $design->getDesignId(),
                'design_title' => $design->page_name,
                'design_version' => $design->version ?: '1.0',
                'design_status' => ucfirst(str_replace('_', ' ', $design->status)),
                'author_name' => $user->full_name ?? $user->username,
                'generated_date' => date('Y-m-d'),
                'sections' => $sectionContentMap,
                'traceability_rows' => $traceRows,
            ];

            // Write JSON to temp file and call Python script
            $jsonFile = Yii::getAlias('@runtime/design_doc_input_' . $design->id . '.json');
            file_put_contents($jsonFile, json_encode($pythonInput, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $scriptPath = Yii::getAlias('@webroot/../scripts/generate_design_doc.py');
            $pythonCmd = 'python "' . $scriptPath . '" "' . $jsonFile . '" 2>&1';
            $output = [];
            $returnCode = 0;
            exec($pythonCmd, $output, $returnCode);

            // Clean up temp JSON
            @unlink($jsonFile);

            if ($returnCode !== 0) {
                throw new \Exception('Python script failed: ' . implode("\n", $output));
            }

            // Parse Python output
            $result = json_decode(implode("\n", $output), true);
            if (!$result || !$result['success']) {
                throw new \Exception($result['error'] ?? 'Unknown Python script error');
            }

            Yii::info("DesignDoc: Generated via Python - {$savedPath} ({$result['file_size']} bytes)", 'design');
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Failed to generate document: ' . $e->getMessage());
            return $this->redirect(['view', 'id' => $design->id]);
        }

        // Build OnlyOffice config
        $designId = $design->id;
        $docKey = md5($filename . time() . $designId);
        $fileUrl = rtrim($nodeServerUrl, '/') . '/design-files/' . rawurlencode($filename);
        $fileType = 'docx';
        $isReadonly = false;

        AuditHelper::log('design', 'generate_document', 'display_designs', $design->id, 'Generated design document for OnlyOffice: ' . $design->page_name);

        return $this->render('view-document', compact(
            'design', 'project', 'docKey', 'fileUrl', 'fileType',
            'onlyofficeDocApiUrl', 'nodeServerUrl', 'isReadonly', 'user',
            'filename', 'artifacts'
        ));
    }

    private function generateDesignDocx($design, $artifacts, $sections, $project)
    {
        // Helper to sanitize text for XML
        $sanitizeXml = function($text) {
            if ($text === null) return '';
            return htmlspecialchars((string)$text, ENT_XML1, 'UTF-8');
        };

        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'portrait']);

        // Title page
        $section->addTitle($sanitizeXml("Design Document - {$design->page_name}"), 1);
        $section->addText($sanitizeXml("Project: {$project->name} ({$project->code})"), ['bold' => true]);
        $section->addText($sanitizeXml("Design ID: {$design->getDesignId()}"));
        $section->addText($sanitizeXml("Version: " . ($design->version ?: '1.0')));
        $section->addText($sanitizeXml("Generated: " . date('Y-m-d H:i')));
        $section->addTextBreak(1);

        // Group artifacts by document section
        $artifactsBySection = [];
        $unmappedArtifacts = [];
        foreach ($artifacts as $artifact) {
            $sectionName = $artifact->document_section ?: '';
            if ($sectionName) {
                $artifactsBySection[$sectionName][] = $artifact;
            } else {
                $unmappedArtifacts[] = $artifact;
            }
        }

        // Use default sections if none provided
        if (empty($sections)) {
            $sections = [
                ['name' => 'Introduction', 'order' => 1],
                ['name' => 'System Overview', 'order' => 2],
                ['name' => 'High Level Design', 'order' => 3],
                ['name' => 'Detailed Design', 'order' => 4],
                ['name' => 'Workflow Design', 'order' => 5],
                ['name' => 'Data Design', 'order' => 6],
                ['name' => 'Interface Design', 'order' => 7],
                ['name' => 'User Interface Design', 'order' => 8],
                ['name' => 'Deployment Architecture', 'order' => 9],
                ['name' => 'General Design', 'order' => 10],
            ];
        }

        // Add sections in order
        foreach ($sections as $sectionDef) {
            $sectionName = $sectionDef['name'];
            $section->addTitle($sanitizeXml($sectionName), 1);

            if (isset($artifactsBySection[$sectionName]) && !empty($artifactsBySection[$sectionName])) {
                foreach ($artifactsBySection[$sectionName] as $artifact) {
                    $section->addTitle($sanitizeXml($artifact->artifact_name), 2);
                    $section->addText($sanitizeXml("Type: " . $artifact->getTypeLabel()));
                    $section->addText($sanitizeXml("Domain: " . ucfirst($artifact->design_domain)));
                    $section->addText($sanitizeXml("Version: " . $artifact->version));
                    $section->addText($sanitizeXml("Status: " . ucfirst(str_replace('_', ' ', $artifact->status))));

                    if ($artifact->description) {
                        $section->addText($sanitizeXml($artifact->description));
                    }

                    if ($artifact->diagram_xml) {
                        $section->addText("[Diagram created with draw.io - Open in editor to view]");
                    }

                    $links = DesignRequirementLink::find()
                        ->where(['artifact_id' => $artifact->id])
                        ->all();
                    if (!empty($links)) {
                        $section->addText("Linked Requirements:", ['bold' => true]);
                        foreach ($links as $link) {
                            $req = $link->requirement;
                            if ($req) {
                                $section->addText($sanitizeXml("- {$req->req_id}: {$req->title}"));
                            }
                        }
                    }

                    $section->addTextBreak(1);
                }
            } else {
                $section->addText("No design artifacts mapped to this section.");
            }
        }

        // Add unmapped artifacts
        if (!empty($unmappedArtifacts)) {
            $section->addTitle("Unmapped Design Artifacts", 1);
            foreach ($unmappedArtifacts as $artifact) {
                $section->addTitle($sanitizeXml($artifact->artifact_name), 2);
                $section->addText($sanitizeXml("Type: " . $artifact->getTypeLabel()));
                $section->addText($sanitizeXml("Domain: " . ucfirst($artifact->design_domain)));
                $section->addText($sanitizeXml("Version: " . $artifact->version));
                $section->addText($sanitizeXml("Status: " . ucfirst(str_replace('_', ' ', $artifact->status))));

                if ($artifact->description) {
                    $section->addText($sanitizeXml($artifact->description));
                }

                if ($artifact->diagram_xml) {
                    $section->addText("[Diagram created with draw.io - Open in editor to view]");
                }

                $section->addTextBreak(1);
            }
        }

        // Add version history
        $section->addTitle("Version History", 1);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999']);
        $table->addRow();
        $table->addCell(2000)->addText('Artifact', ['bold' => true]);
        $table->addCell(1000)->addText('Version', ['bold' => true]);
        $table->addCell(1500)->addText('Status', ['bold' => true]);
        $table->addCell(2000)->addText('Last Updated', ['bold' => true]);

        foreach ($artifacts as $artifact) {
            $table->addRow();
            $table->addCell(2000)->addText($sanitizeXml($artifact->artifact_name));
            $table->addCell(1000)->addText($sanitizeXml($artifact->version));
            $table->addCell(1500)->addText($sanitizeXml(ucfirst(str_replace('_', ' ', $artifact->status))));
            $table->addCell(2000)->addText($sanitizeXml($artifact->updated_at ? date('d-m-Y H:i', strtotime($artifact->updated_at)) : '-'));
        }

        $filename = "design_doc_{$design->getDesignId()}_" . date('Ymd') . '.docx';
        $tempFile = Yii::getAlias('@runtime') . '/' . $filename;
        try {
            $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save($tempFile);
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Failed to generate DOCX: ' . $e->getMessage());
            return $this->redirect(['view', 'id' => $design->id]);
        }

        AuditHelper::log('design', 'generate_document', 'display_designs', $design->id, 'Generated DOCX document for: ' . $design->page_name);

        return Yii::$app->response->sendFile($tempFile, $filename)->on(\yii\web\Response::EVENT_AFTER_SEND, function() use ($tempFile) {
            @unlink($tempFile);
        });
    }

    private function generateDesignPdf($design, $artifacts, $sections, $project)
    {
        $html = '<h1>Design Document - ' . htmlspecialchars($design->page_name) . '</h1>';
        $html .= '<p><strong>Project:</strong> ' . htmlspecialchars($project->name) . ' (' . htmlspecialchars($project->code) . ')</p>';
        $html .= '<p><strong>Design ID:</strong> ' . $design->getDesignId() . '</p>';
        $html .= '<p><strong>Version:</strong> ' . ($design->version ?: '1.0') . '</p>';
        $html .= '<p><strong>Generated:</strong> ' . date('Y-m-d H:i') . '</p>';
        $html .= '<hr>';

        // Group artifacts by document section
        $artifactsBySection = [];
        $unmappedArtifacts = [];
        foreach ($artifacts as $artifact) {
            $sectionName = $artifact->document_section ?: '';
            if ($sectionName) {
                $artifactsBySection[$sectionName][] = $artifact;
            } else {
                $unmappedArtifacts[] = $artifact;
            }
        }

        // Use default sections if none provided
        if (empty($sections)) {
            $sections = [
                ['name' => 'Introduction', 'order' => 1],
                ['name' => 'System Overview', 'order' => 2],
                ['name' => 'High Level Design', 'order' => 3],
                ['name' => 'Detailed Design', 'order' => 4],
                ['name' => 'Workflow Design', 'order' => 5],
                ['name' => 'Data Design', 'order' => 6],
                ['name' => 'Interface Design', 'order' => 7],
                ['name' => 'User Interface Design', 'order' => 8],
                ['name' => 'Deployment Architecture', 'order' => 9],
                ['name' => 'General Design', 'order' => 10],
            ];
        }

        foreach ($sections as $sectionDef) {
            $sectionName = $sectionDef['name'];
            $html .= '<h2>' . htmlspecialchars($sectionName) . '</h2>';

            if (isset($artifactsBySection[$sectionName]) && !empty($artifactsBySection[$sectionName])) {
                foreach ($artifactsBySection[$sectionName] as $artifact) {
                    $html .= '<h3>' . htmlspecialchars($artifact->artifact_name) . '</h3>';
                    $html .= '<p><strong>Type:</strong> ' . $artifact->getTypeLabel() . '</p>';
                    $html .= '<p><strong>Domain:</strong> ' . ucfirst($artifact->design_domain) . '</p>';
                    $html .= '<p><strong>Version:</strong> ' . $artifact->version . '</p>';
                    $html .= '<p><strong>Status:</strong> ' . ucfirst(str_replace('_', ' ', $artifact->status)) . '</p>';

                    if ($artifact->description) {
                        $html .= '<p>' . htmlspecialchars($artifact->description) . '</p>';
                    }

                    if ($artifact->diagram_xml) {
                        $html .= '<p><em>[Diagram created with draw.io - Open in editor to view]</em></p>';
                    }

                    $links = DesignRequirementLink::find()
                        ->where(['artifact_id' => $artifact->id])
                        ->all();
                    if (!empty($links)) {
                        $html .= '<p><strong>Linked Requirements:</strong></p><ul>';
                        foreach ($links as $link) {
                            $req = $link->requirement;
                            if ($req) {
                                $html .= '<li>' . htmlspecialchars($req->req_id) . ': ' . htmlspecialchars($req->title) . '</li>';
                            }
                        }
                        $html .= '</ul>';
                    }
                }
            } else {
                $html .= '<p><em>No design artifacts mapped to this section.</em></p>';
            }
        }

        // Add unmapped artifacts
        if (!empty($unmappedArtifacts)) {
            $html .= '<h2>Unmapped Design Artifacts</h2>';
            foreach ($unmappedArtifacts as $artifact) {
                $html .= '<h3>' . htmlspecialchars($artifact->artifact_name) . '</h3>';
                $html .= '<p><strong>Type:</strong> ' . $artifact->getTypeLabel() . '</p>';
                $html .= '<p><strong>Domain:</strong> ' . ucfirst($artifact->design_domain) . '</p>';
                $html .= '<p><strong>Version:</strong> ' . $artifact->version . '</p>';
                $html .= '<p><strong>Status:</strong> ' . ucfirst(str_replace('_', ' ', $artifact->status)) . '</p>';

                if ($artifact->description) {
                    $html .= '<p>' . htmlspecialchars($artifact->description) . '</p>';
                }

                if ($artifact->diagram_xml) {
                    $html .= '<p><em>[Diagram created with draw.io - Open in editor to view]</em></p>';
                }
            }
        }

        // Version history
        $html .= '<h2>Version History</h2>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">';
        $html .= '<tr style="background:#f0f0f0"><th>Artifact</th><th>Version</th><th>Status</th><th>Last Updated</th></tr>';
        foreach ($artifacts as $artifact) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($artifact->artifact_name) . '</td>';
            $html .= '<td>' . $artifact->version . '</td>';
            $html .= '<td>' . ucfirst(str_replace('_', ' ', $artifact->status)) . '</td>';
            $html .= '<td>' . ($artifact->updated_at ? date('d-m-Y H:i', strtotime($artifact->updated_at)) : '-') . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';

        try {
            $mpdf = new Mpdf(['tempDir' => Yii::getAlias('@runtime')]);
            $mpdf->WriteHTML($html);
            $filename = "design_doc_{$design->getDesignId()}_" . date('Ymd') . '.pdf';
            $mpdf->Output($filename, 'D');
            AuditHelper::log('design', 'generate_document', 'display_designs', $design->id, 'Generated PDF document for: ' . $design->page_name);
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Failed to generate PDF: ' . $e->getMessage());
            return $this->redirect(['view', 'id' => $design->id]);
        }
    }

    private function getProjectMembers($projectId, $roles = [])
    {
        $query = Yii::$app->db->createCommand('
            SELECT u.id, u.full_name, pm.role_in_project
            FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            WHERE pm.project_id = :pid AND pm.is_active = 1
            ORDER BY u.full_name
        ', [':pid' => $projectId]);
        return $query->queryAll();
    }

    private function sendNotification($userId, $type, $title, $message, $data = [])
    {
        if (!$userId) return;
        \app\components\NotificationService::notify([
            'module'     => 'design',
            'event'      => $type,
            'entityType' => isset($data['artifact_id']) ? 'design_artifact' : 'display_design',
            'entityId'   => $data['artifact_id'] ?? ($data['design_id'] ?? null),
            'projectId'  => Yii::$app->session->get('current_project_id'),
            'recipients' => ['users' => [$userId]],
            'title'      => $title,
            'message'    => $message,
            'actionUrl'  => isset($data['artifact_id'])
                ? ['default/artifact-view', 'id' => $data['artifact_id']]
                : (isset($data['design_id']) ? ['default/view', 'id' => $data['design_id']] : null),
            'data'       => $data,
        ]);
    }

    private function notifyDesignTeam($projectId, $excludeUserId, $type, $title, $message, $data = [])
    {
        $members = $this->getProjectMembers($projectId);
        foreach ($members as $member) {
            if ($member['id'] != $excludeUserId) {
                $this->sendNotification($member['id'], $type, $title, $message, $data);
            }
        }
    }

    /**
     * Recursively walk PHPWord elements and replace {{PLACEHOLDER}} in text runs.
     */
    private function replacePlaceholdersInElements($elements, $map)
    {
        foreach ($elements as $element) {
            // TextRun / Title: directly get/set text
            if (method_exists($element, 'getText') && method_exists($element, 'setText')) {
                $text = $element->getText();
                $changed = false;
                foreach ($map as $key => $value) {
                    $newText = str_replace('{{' . $key . '}}', $value, $text);
                    if ($newText !== $text) {
                        $text = $newText;
                        $changed = true;
                    }
                }
                if ($changed) {
                    $element->setText($text);
                }
            }
            // Table: recurse into rows/cells
            if (method_exists($element, 'getRows')) {
                foreach ($element->getRows() as $row) {
                    foreach ($row->getCells() as $cell) {
                        $this->replacePlaceholdersInElements($cell->getElements(), $map);
                    }
                }
            }
            // Container elements (Section, etc.): recurse into children
            if (method_exists($element, 'getElements') && !($element instanceof \PhpOffice\PhpWord\Element\Table)) {
                $this->replacePlaceholdersInElements($element->getElements(), $map);
            }
        }
    }

    /**
     * Build a design DOCX from scratch (same logic as generateDesignDocx but returns PhpWord).
     */
    private function buildDesignDocxFromScratch($design, $artifacts, $sections, $project)
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'portrait']);

        $section->addTitle("Design Document - {$design->page_name}", 1);
        $section->addText("Project: {$project->name} ({$project->code})", ['bold' => true]);
        $section->addText("Design ID: {$design->getDesignId()}");
        $section->addText("Version: " . ($design->version ?: '1.0'));
        $section->addText("Generated: " . date('Y-m-d H:i'));
        $section->addTextBreak(1);

        $artifactsBySection = [];
        foreach ($artifacts as $artifact) {
            $sectionName = $artifact->document_section ?: '';
            if ($sectionName) $artifactsBySection[$sectionName][] = $artifact;
        }

        if (empty($sections)) {
            $sections = [
                ['name' => 'Introduction', 'order' => 1],
                ['name' => 'System Overview', 'order' => 2],
                ['name' => 'High Level Design', 'order' => 3],
                ['name' => 'Detailed Design', 'order' => 4],
                ['name' => 'Workflow Design', 'order' => 5],
                ['name' => 'Data Design', 'order' => 6],
                ['name' => 'Interface Design', 'order' => 7],
                ['name' => 'User Interface Design', 'order' => 8],
                ['name' => 'Deployment Architecture', 'order' => 9],
                ['name' => 'General Design', 'order' => 10],
            ];
        }

        foreach ($sections as $sectionDef) {
            $sectionName = $sectionDef['name'];
            $section->addTitle($sectionName, 2);

            if (isset($artifactsBySection[$sectionName]) && !empty($artifactsBySection[$sectionName])) {
                foreach ($artifactsBySection[$sectionName] as $artifact) {
                    $section->addTitle($artifact->artifact_name, 3);
                    $section->addText("Type: " . $artifact->getTypeLabel());
                    $section->addText("Domain: " . ucfirst($artifact->design_domain));
                    $section->addText("Version: " . $artifact->version);
                    $section->addText("Status: " . ucfirst(str_replace('_', ' ', $artifact->status)));
                    if ($artifact->description) {
                        $section->addText($artifact->description);
                    }
                    $section->addTextBreak(1);
                }
            } else {
                $section->addText("No design artifacts mapped to this section.");
            }
        }

        $section->addTitle('Version History', 2);
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999']);
        $table->addRow();
        $table->addCell(2500)->addText('Artifact', ['bold' => true]);
        $table->addCell(1500)->addText('Version', ['bold' => true]);
        $table->addCell(2000)->addText('Status', ['bold' => true]);
        foreach ($artifacts as $artifact) {
            $table->addRow();
            $table->addCell(2500)->addText($artifact->artifact_name);
            $table->addCell(1500)->addText($artifact->version);
            $table->addCell(2000)->addText(ucfirst(str_replace('_', ' ', $artifact->status)));
        }

        return $phpWord;
    }
}
