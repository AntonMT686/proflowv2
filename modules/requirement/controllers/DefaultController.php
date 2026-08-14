<?php
namespace app\modules\requirement\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use yii\helpers\Url;
use app\models\Requirement;
use app\models\RequirementDocument;
use app\models\User;
use app\helpers\AuditHelper;

/**
 * RequirementController - Full Requirement Module
 */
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

    // ---- GATHERING ----

    public function actionIndex()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $query = Requirement::find()->where(['project_id' => $project->id]);

        // Filters
        $type   = Yii::$app->request->get('req_type');
        $status = Yii::$app->request->get('status');
        $docId  = Yii::$app->request->get('document_id');
        if ($type)   $query->andWhere(['req_type' => $type]);
        if ($status) $query->andWhere(['status' => $status]);
        if ($docId)  $query->andWhere(['document_id' => $docId]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query->with(['document','createdBy']),
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['req_id' => SORT_ASC]],
        ]);

        $documents = RequirementDocument::find()->where(['project_id' => $project->id])->all();

        return $this->render('index', compact('dataProvider','project','documents','user'));
    }

    // Document Upload
    public function actionDocuments()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $documents = RequirementDocument::find()->where(['project_id' => $project->id])->with(['uploadedBy'])->all();
        return $this->render('documents', compact('documents','project','user'));
    }

    public function actionUploadDocument()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $model = new RequirementDocument();
        $model->project_id   = $project->id;
        $model->uploaded_by  = $user->id;
        $model->status       = 'draft';
        $model->version      = '1.0';

        if ($model->load(Yii::$app->request->post())) {
            $file = \yii\web\UploadedFile::getInstance($model, 'file_name');
            if ($file) {
                $uploadPath = Yii::getAlias('@webroot/uploads/requirements/');
                if (!is_dir($uploadPath)) mkdir($uploadPath, 0777, true);
                $fileName   = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->name);
                try {
                    $file->saveAs($uploadPath . $fileName);
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'File upload failed: ' . $e->getMessage());
                    return $this->render('upload-document', compact('model','project'));
                }
                $model->file_name = $file->name;
                $model->file_path = 'uploads/requirements/' . $fileName;
                $model->file_type = $file->extension;
                $model->file_size = $file->size;
            }
            try {
                if ($model->save()) {
                    AuditHelper::log('requirement', 'upload', 'requirement_document', $model->id, 'Uploaded document: ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Document uploaded successfully.');
                    return $this->redirect(['default/documents']);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->render('upload-document', compact('model','project'));
    }

    // View document with OnlyOffice Editor
    public function actionViewDocument($id)
    {
        $doc     = RequirementDocument::findOne($id);
        $project = User::getCurrentProject();

        // Fetch OnlyOffice config from integration settings
        $ooConfig = Yii::$app->db->createCommand(
            'SELECT config FROM tool_integrations WHERE tool_type = :t ORDER BY id DESC LIMIT 1',
            [':t' => 'onlyoffice']
        )->queryScalar();
        $ooSettings = $ooConfig ? json_decode($ooConfig, true) : [];
        if (is_string($ooSettings)) $ooSettings = json_decode($ooSettings, true);
        if (!is_array($ooSettings)) $ooSettings = [];

        $onlyofficeDocApiUrl = $ooSettings['onlyOfficeUrl'] ?? Yii::$app->params['onlyofficeDocApiUrl'];
        $nodeServerUrl       = $ooSettings['nodeServerUrl'] ?? Yii::$app->params['nodeServerUrl'];

        // Document key - unique per file+version
        $docKey = md5($doc->file_path . $doc->updated_at . $doc->version);

        // File URL that the OnlyOffice editor can reach
        $fileUrl = rtrim($nodeServerUrl, '/') . '/files/' . rawurlencode(basename($doc->file_path));
        $fileType = strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
        if ($fileType === 'docx') $fileType = 'docx';
        else if (in_array($fileType, ['doc'])) $fileType = 'doc';
        else if (in_array($fileType, ['xlsx', 'xls'])) $fileType = 'xlsx';
        else if (in_array($fileType, ['pptx', 'ppt'])) $fileType = 'pptx';
        else if ($fileType === 'pdf') $fileType = 'pdf';
        else $fileType = 'docx';

        $isBaselined = $doc->is_baselined || $doc->status === 'baselined';
        $user = Yii::$app->user->identity;

        return $this->render('view-document', compact(
            'doc', 'project', 'docKey', 'fileUrl', 'fileType',
            'onlyofficeDocApiUrl', 'nodeServerUrl', 'isBaselined', 'user'
        ));
    }

    // Tag requirements from document
    public function actionTagRequirements($docId)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        $doc     = RequirementDocument::findOne($docId);

        $model = new Requirement();
        $model->project_id  = $project->id;
        $model->document_id = $docId;
        $model->created_by  = $user->id;
        $model->status      = 'draft';
        $model->version     = '1.0';

        // Auto-generate req_id
        $lastReq = Requirement::find()->where(['project_id' => $project->id])->orderBy(['id' => SORT_DESC])->one();
        $nextNum  = $lastReq ? ((int)substr($lastReq->req_id, 4)) + 1 : 1;
        $model->req_id = 'REQ-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        if ($model->load(Yii::$app->request->post())) {
            try {
                if ($model->save()) {
                    AuditHelper::log('requirement', 'create', 'requirement', $model->id, 'Tagged requirement: ' . $model->req_id . ' - ' . $model->title);
                    Yii::$app->session->setFlash('success', 'Requirement tagged successfully.');
                    return $this->redirect(['default/tag-requirements', 'docId' => $docId]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        $requirements = Requirement::find()->where(['document_id' => $docId])->all();
        return $this->render('tag-requirements', compact('model','doc','requirements','project'));
    }

    // ---- ANALYSIS ----

    public function actionAnalysis()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        $requirements = Requirement::find()
            ->where(['project_id' => $project->id])
            ->andWhere(['not in', 'status', ['approved','baselined']])
            ->with(['document'])->all();

        return $this->render('analysis', compact('requirements','project','user'));
    }

    public function actionAnalyze($id)
    {
        $req = Requirement::findOne($id);
        $project = User::getCurrentProject();

        if ($req->load(Yii::$app->request->post())) {
            $req->status = 'under_analysis';
            try {
                if ($req->save()) {
                    AuditHelper::log('requirement', 'analyze', 'requirement', $req->id, 'Analyzed requirement: ' . $req->req_id);
                    Yii::$app->session->setFlash('success', 'Requirement analysis saved. You can now assign reviewers.');
                    return $this->redirect(['default/review']);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        // Traceability links
        $traces = \app\models\RequirementTraceability::find()
            ->where(['source_req_id' => $id])
            ->orWhere(['target_req_id' => $id])
            ->with(['sourceReq','targetReq'])->all();

        $allReqs = Requirement::find()->where(['project_id' => $project->id])
            ->andWhere(['!=', 'id', $id])->all();

        return $this->render('analyze', compact('req','traces','allReqs','project'));
    }

    // Add traceability link
    public function actionAddTrace()
    {
        $user = Yii::$app->user->identity;
        $trace = new \app\models\RequirementTraceability();
        $trace->source_req_id = Yii::$app->request->post('source_req_id');
        $trace->target_req_id = Yii::$app->request->post('target_req_id');
        $trace->link_type     = Yii::$app->request->post('link_type', 'related_to');
        $trace->notes         = Yii::$app->request->post('notes');
        $trace->created_by    = $user->id;

        try {
            if ($trace->save()) {
                $sourceReq = \app\models\Requirement::findOne($trace->source_req_id)->req_id;
                $targetReq = \app\models\Requirement::findOne($trace->target_req_id)->req_id;
                AuditHelper::log('requirement', 'add_trace', 'requirement_traceability', $trace->id, 'Added trace: ' . $sourceReq . ' → ' . $targetReq);
                return $this->asJson(['success' => true]);
            }
            return $this->asJson(['success' => false, 'errors' => $trace->errors]);
        } catch (\Exception $e) {
            return $this->asJson(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // ---- REVIEW / APPROVE ----

    public function actionReview()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        // Assign req for review
        if (Yii::$app->request->isPost && Yii::$app->request->post('action') === 'assign') {
            $reqIds   = Yii::$app->request->post('req_ids', []);
            $reviewer = Yii::$app->request->post('reviewer_id');

            if (empty($reqIds)) {
                Yii::$app->session->setFlash('error', 'Please select at least one requirement to assign.');
                return $this->redirect(['default/review']);
            }
            if (empty($reviewer)) {
                Yii::$app->session->setFlash('error', 'Please select a reviewer.');
                return $this->redirect(['default/review']);
            }

            Requirement::updateAll(
                ['status' => 'under_review', 'reviewed_by' => $reviewer],
                ['id' => $reqIds]
            );
            $count = count($reqIds);
            $this->sendNotification(
                $reviewer,
                'req_review',
                'Requirements assigned for review',
                $count . ' requirement(s) have been assigned to you by ' . $user->full_name . ' for review.',
                ['req_ids' => $reqIds, 'assigned_by' => $user->id]
            );
            Yii::$app->session->setFlash('success', $count . ' requirement(s) assigned for review.');
            return $this->redirect(['default/review']);
        }

        $pendingReview = Requirement::find()
            ->where(['project_id' => $project->id, 'status' => 'under_analysis'])
            ->with(['createdBy'])->all();

        $underReview = Requirement::find()
            ->where(['project_id' => $project->id, 'status' => 'under_review'])
            ->with(['reviewedBy','createdBy'])->all();

        // If user is reviewer, show their assignments
        $myReviews = [];
        if ($user->isTL() || $user->isPM() || $user->isAdmin()) {
            $myReviews = Requirement::find()
                ->where(['project_id' => $project->id, 'status' => 'under_review', 'reviewed_by' => $user->id])
                ->all();
        }

        $members = $this->getProjectMembers($project->id, ['pm','tl','developer','tester','ba']);
        return $this->render('review', compact('pendingReview','underReview','myReviews','members','project','user'));
    }

    public function actionApprove($id)
    {
        $user  = Yii::$app->user->identity;
        $req   = Requirement::findOne($id);
        $action = Yii::$app->request->post('action');
        $comments = Yii::$app->request->post('comments');

        if ($action === 'approve') {
            $req->status      = 'approved';
            $req->approved_by = $user->id;
            $req->approved_at = new \yii\db\Expression('NOW()');
            $req->review_comments = $comments;
            try {
                $req->save(false);
                AuditHelper::log('requirement', 'approve', 'requirement', $req->id, 'Requirement approved: ' . $req->req_id);
                Yii::$app->session->setFlash('success', 'Requirement approved.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        } elseif ($action === 'reject') {
            $req->status = 'rejected';
            $req->review_comments = $comments;
            try {
                $req->save(false);
                AuditHelper::log('requirement', 'reject', 'requirement', $req->id, 'Requirement rejected: ' . $req->req_id);
                Yii::$app->session->setFlash('warning', 'Requirement rejected.');
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->redirect(['default/review']);
    }

    // ---- BASELINE ----

    public function actionBaseline()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['default/index']);
        }

        // All approved requirements available for baselining (regardless of prior baseline)
        $approvedReqs = Requirement::find()
            ->where(['project_id' => $project->id, 'status' => 'approved'])
            ->with(['document'])->all();

        $baselines = \app\models\RequirementBaseline::find()
            ->where(['project_id' => $project->id])
            ->with(['document', 'items'])->all();

        // All documents (including previously baselined ones, but not locked ones)
        $documents = RequirementDocument::find()
            ->where(['project_id' => $project->id, 'is_baselined' => 0])->all();

        return $this->render('baseline', compact('approvedReqs','baselines','documents','project','user'));
    }

    public function actionCreateBaseline()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();

        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['default/index']);
        }

        $reqIds  = Yii::$app->request->post('req_ids', []);
        $docId   = Yii::$app->request->post('document_id');
        $name    = Yii::$app->request->post('baseline_name');

        if (!empty($reqIds) && $docId) {
            // Auto-increment version based on last baseline for this document
            $lastVer = \app\models\RequirementBaseline::find()
                ->where(['document_id' => $docId])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            $nextVer = $lastVer ? ((int)$lastVer->version) + 1 : 1;
            $version = $nextVer . '.0';

            // Create baseline record
            $baseline = new \app\models\RequirementBaseline();
            $baseline->project_id         = $project->id;
            $baseline->document_id        = $docId;
            $baseline->baseline_name      = $name;
            $baseline->version            = $version;
            $baseline->total_requirements = count($reqIds);
            $baseline->baselined_by       = $user->id;
            try {
                $baseline->save();
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
                return $this->redirect(['default/baseline']);
            }

            // Save requirement snapshots into baseline_items
            $reqs = Requirement::find()->where(['id' => $reqIds])->all();
            foreach ($reqs as $req) {
                $item = new \app\models\BaselineItem();
                $item->baseline_id       = $baseline->id;
                $item->requirement_id    = $req->id;
                $item->req_id            = $req->req_id;
                $item->title             = $req->title;
                $item->req_type          = $req->req_type;
                $item->priority          = $req->priority;
                $item->category          = $req->category;
                $item->source            = $req->source;
                $item->author            = $req->author;
                $item->stakeholder       = $req->stakeholder;
                $item->acceptance_criteria = $req->acceptance_criteria;
                $item->rationale         = $req->rationale;
                $item->risk_level        = $req->risk_level;
                $item->complexity        = $req->complexity;
                $item->estimation        = $req->estimation;
                $item->description       = $req->description;
                $item->save();
            }

            AuditHelper::log('requirement', 'create_baseline', 'requirement_baseline', $baseline->id,
                'Created baseline v' . $version . ' with ' . count($reqIds) . ' requirements (document still active)');
            Yii::$app->session->setFlash('success',
                'Baseline v' . $version . ' created. The document remains active — new requirements can be added.');
        }

        return $this->redirect(['default/baseline']);
    }

    // Lock a document explicitly (makes it read-only)
    public function actionBaselineDocument($id)
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$user->isPM() && !$user->isAdmin()) {
            return $this->redirect(['default/index']);
        }

        $doc = RequirementDocument::findOne($id);
        if (!$doc) {
            Yii::$app->session->setFlash('error', 'Document not found.');
            return $this->redirect(['default/baseline']);
        }

        $doc->status = 'baselined';
        $doc->is_baselined = 1;
        $doc->baselined_at = new \yii\db\Expression('NOW()');
        $doc->baselined_by = $user->id;
        $doc->save(false);

        AuditHelper::log('requirement', 'baseline_document', 'requirement_document', $doc->id, 'Document locked (baselined): ' . $doc->title);
        Yii::$app->session->setFlash('success', 'Document locked. It is now read-only.');
        return $this->redirect(['default/baseline']);
    }

    // Baseline Summary Report (uses snapshot data from baseline_items)
    public function actionBaselineReport($id)
    {
        $baseline = \app\models\RequirementBaseline::findOne($id);
        $project = User::getCurrentProject();

        // Load snapshot items from baseline_items table
        $items = \app\models\BaselineItem::find()
            ->where(['baseline_id' => $id])
            ->all();

        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::$app->response->headers->add('Content-Type', 'text/html; charset=utf-8');
        Yii::$app->response->headers->add('Content-Disposition', 'inline; filename="baseline-report-' . $baseline->id . '.html"');

        return $this->renderPartial('baseline-report', compact('baseline', 'project', 'items'));
    }

    // Requirement Detail View
    public function actionView($id)
    {
        $req     = Requirement::findOne($id);
        $project = User::getCurrentProject();

        $traces = \app\models\RequirementTraceability::find()
            ->where(['source_req_id' => $id])->orWhere(['target_req_id' => $id])
            ->with(['sourceReq','targetReq'])->all();

        $testCases = \app\models\TestCase::find()->where(['req_id' => $id])->all();
        $devTasks  = \app\models\DevTask::find()->where(['req_id' => $id])->with(['assignedTo'])->all();

        // Baseline versions this requirement belongs to
        $baselines = \app\models\RequirementBaseline::find()
            ->where(['project_id' => $project->id])
            ->joinWith(['items'])
            ->andWhere(['baseline_items.requirement_id' => $id])
            ->orderBy(['requirement_baselines.id' => SORT_DESC])
            ->all();

        return $this->render('view', compact('req','traces','testCases','devTasks','project','baselines'));
    }

    public function actionUpdate($id)
    {
        $user  = Yii::$app->user->identity;
        $req   = Requirement::findOne($id);
        $project = User::getCurrentProject();

        if ($req->document && $req->document->is_baselined) {
            Yii::$app->session->setFlash('error', 'Cannot edit a requirement from a locked document.');
            return $this->redirect(['default/view', 'id' => $id]);
        }

        if ($req->load(Yii::$app->request->post())) {
            try {
                if ($req->save()) {
                    AuditHelper::log('requirement', 'update', 'requirement', $req->id, 'Updated requirement: ' . $req->req_id);
                    Yii::$app->session->setFlash('success', 'Requirement updated.');
                    return $this->redirect(['default/view', 'id' => $id]);
                }
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', 'Operation failed: ' . $e->getMessage());
            }
        }

        return $this->render('update', compact('req','project','user'));
    }

    // RTM (Requirement Traceability Matrix)
    public function actionRtm()
    {
        $user    = Yii::$app->user->identity;
        if (!$user->isManagerOrAbove()) {
            return $this->redirect(['default/index']);
        }

        $project = User::getCurrentProject();

        $rtm = Yii::$app->db->createCommand('
            SELECT
                r.req_id, r.title AS req_title, r.req_type, r.status AS req_status,
                dd.design_id, dd.page_name AS design_title,
                dt.dev_id, dt.title AS dev_title, dt.status AS dev_status,
                tc.tc_id, tc.title AS tc_title, tc.status AS tc_status,
                d.defect_id, d.title AS defect_title, d.severity
            FROM requirements r
            LEFT JOIN display_designs dd ON dd.req_id = r.id AND dd.project_id = :pid
            LEFT JOIN dev_tasks dt ON dt.req_id = r.id AND dt.project_id = :pid
            LEFT JOIN test_cases tc ON tc.req_id = r.id AND tc.project_id = :pid
            LEFT JOIN defects d ON d.req_id = r.id AND d.project_id = :pid
            WHERE r.project_id = :pid
            ORDER BY r.req_id
        ', [':pid' => $project->id])->queryAll();

        return $this->render('rtm', compact('rtm','project'));
    }

    // ---- Tag Prefix Management ----
    public function actionPrefixes()
    {
        $user    = Yii::$app->user->identity;
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            $db = Yii::$app->db;
            if (isset($post['delete_id'])) {
                $db->createCommand()->delete('tag_prefixes', ['id' => $post['delete_id'], 'project_id' => $project->id])->execute();
                return $this->redirect(['prefixes']);
            }
            $prefix = strtoupper(trim($post['prefix'] ?? ''));
            if (!preg_match('/^[A-Z][A-Z0-9]*$/', $prefix)) {
                Yii::$app->session->setFlash('error', 'Prefix must start with a letter and contain only uppercase letters and numbers.');
                return $this->redirect(['prefixes']);
            }
            $default = isset($post['is_default']) ? 1 : 0;
            if ($default) {
                $db->createCommand()->update('tag_prefixes', ['is_default' => 0], 'project_id = :pid', [':pid' => $project->id])->execute();
            }
            $id = $post['id'] ?? null;
            if ($id) {
                $db->createCommand()->update('tag_prefixes', [
                    'prefix' => $prefix, 'description' => $post['description'] ?? '',
                    'is_default' => $default
                ], 'id = :id AND project_id = :pid', [':id' => $id, ':pid' => $project->id])->execute();
            } else {
                $db->createCommand()->insert('tag_prefixes', [
                    'project_id' => $project->id, 'prefix' => $prefix,
                    'description' => $post['description'] ?? '', 'is_default' => $default,
                    'next_number' => 1
                ])->execute();
            }
            return $this->redirect(['prefixes']);
        }

        $prefixes = Yii::$app->db->createCommand('
            SELECT * FROM tag_prefixes WHERE project_id = :pid ORDER BY is_default DESC, prefix ASC
        ', [':pid' => $project->id])->queryAll();

        return $this->render('prefixes', compact('prefixes', 'project'));
    }

    // Proxy all OnlyOffice Document Server requests to bypass self-signed cert issues
    // Serve plugin config.json with docId/projectId/nodeServerUrl embedded in the plugin URL
    public function actionPluginConfig($docId = '', $projectId = '', $nodeServerUrl = '')
    {
        $onlyofficeUrl = Yii::$app->params['onlyofficeDocApiUrl'];
        $parsed = parse_url($onlyofficeUrl);
        $baseUrl = $parsed['scheme'] . '://' . $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
        $configUrl = $baseUrl . '/sdkjs-plugins/tagging/config.json';

        $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $json = @file_get_contents($configUrl, false, $ctx);

        if ($json === false) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
            Yii::$app->response->setStatusCode(502);
            return 'Failed to fetch plugin config';
        }

        $config = json_decode($json, true);
        if ($config && isset($config['variations']) && is_array($config['variations'])) {
            // Set baseUrl to the actual plugin directory on the OnlyOffice server
            $config['baseUrl'] = $baseUrl . '/sdkjs-plugins/tagging/';
            $params = http_build_query(array_filter(['docId' => $docId, 'projectId' => $projectId, 'nodeServerUrl' => $nodeServerUrl]));
            foreach ($config['variations'] as &$v) {
                if (isset($v['url'])) {
                    $sep = (strpos($v['url'], '?') === false) ? '?' : '&';
                    $v['url'] = $v['url'] . $sep . $params;
                }
            }
            $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', 'application/json');
        Yii::$app->response->headers->set('Access-Control-Allow-Origin', '*');
        Yii::$app->response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        return $json;
    }

    public function actionProxyOnlyoffice($path = '')
    {
        $onlyofficeUrl = Yii::$app->params['onlyofficeDocApiUrl'];
        $parsed = parse_url($onlyofficeUrl);
        $baseUrl = $parsed['scheme'] . '://' . $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
        $targetUrl = $baseUrl . '/' . ltrim($path, '/');

        $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $content = @file_get_contents($targetUrl, false, $ctx);
        $httpCode = isset($http_response_header) ? (explode(' ', $http_response_header[0])[1] ?? 502) : 502;

        if ($content === false) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
            Yii::$app->response->setStatusCode((int)$httpCode);
            return 'Failed to proxy: ' . $targetUrl;
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $mimeTypes = [
            'js' => 'application/javascript', 'css' => 'text/css',
            'png' => 'image/png', 'svg' => 'image/svg+xml',
            'html' => 'text/html', 'htm' => 'text/html',
            'json' => 'application/json', 'woff2' => 'font/woff2',
            'woff' => 'font/woff', 'ttf' => 'font/ttf',
            'wasm' => 'application/wasm',
            'ico' => 'image/x-icon', 'gif' => 'image/gif',
        ];
        $mime = $mimeTypes[$ext] ?? 'application/octet-stream';

        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', $mime);
        Yii::$app->response->headers->set('Cache-Control', 'public, max-age=3600');
        return $content;
    }

    private function getProjectMembers($projectId, $roles = [])
    {
        $query = Yii::$app->db->createCommand('
            SELECT u.id, u.full_name, u.email, pm.role_in_project
            FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            WHERE pm.project_id = :pid AND pm.is_active = 1
            ORDER BY u.full_name
        ', [':pid' => $projectId]);
        $members = $query->queryAll();
        if (!empty($roles)) {
            $members = array_filter($members, function ($m) use ($roles) {
                return in_array($m['role_in_project'], $roles);
            });
        }
        return array_values($members);
    }

    private function sendNotification($userId, $type, $title, $message, $data = [])
    {
        if (!$userId) return;
        try {
            Yii::$app->db->createCommand()->insert('notifications', [
                'user_id'    => $userId,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'data'       => json_encode($data),
                'is_read'    => 0,
                'created_at' => new \yii\db\Expression('NOW()'),
            ])->execute();

            // Send email notification
            $user = User::findOne($userId);
            if ($user && $user->email) {
                try {
                    Yii::$app->mailer
                        ->compose(['html' => 'review-assignment-html'], [
                            'user'        => $user,
                            'title'       => $title,
                            'message'     => strip_tags($message),
                            'data'        => $data,
                        ])
                        ->setFrom([Yii::$app->params['supportEmail'] => Yii::$app->name . ' - Notifications'])
                        ->setTo($user->email)
                        ->setSubject($title)
                        ->send();
                } catch (\Exception $e) {
                    Yii::error('Failed to send email notification: ' . $e->getMessage());
                }
            }
        } catch (\Exception $e) {}
    }
}
