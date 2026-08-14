<?php
namespace app\modules\report\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\helpers\Html;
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
        return ['access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]]];
    }

    // Project Progress Summary
    public function actionProgress()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);
        $taskStats = Yii::$app->db->createCommand('
            SELECT sp.name as phase, sp.color,
                   COUNT(t.id) as total,
                   SUM(CASE WHEN t.status="completed" THEN 1 ELSE 0 END) as completed,
                   SUM(CASE WHEN t.status="in_progress" THEN 1 ELSE 0 END) as in_progress,
                   SUM(CASE WHEN t.status="open" THEN 1 ELSE 0 END) as open,
                   ROUND(AVG(t.progress),1) as avg_progress
            FROM sdlc_phases sp
            LEFT JOIN tasks t ON t.phase_id = sp.id AND t.project_id = :pid
            WHERE sp.is_active = 1
            GROUP BY sp.id, sp.name, sp.color ORDER BY sp.sort_order
        ', [':pid' => $project->id])->queryAll();

        $teamStats = Yii::$app->db->createCommand('
            SELECT u.full_name, r.label as role,
                   COUNT(t.id) as total,
                   SUM(CASE WHEN t.status="completed" THEN 1 ELSE 0 END) as completed,
                   SUM(CASE WHEN t.status IN ("open","in_progress") AND t.due_date < CURDATE() THEN 1 ELSE 0 END) as overdue
            FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            JOIN roles r ON r.id = u.role_id
            LEFT JOIN tasks t ON t.assigned_to = pm.user_id AND t.project_id = pm.project_id
            WHERE pm.project_id = :pid AND pm.is_active = 1
            GROUP BY u.id, u.full_name, r.label
        ', [':pid' => $project->id])->queryAll();

        return $this->render('progress', compact('project','taskStats','teamStats'));
    }

    public function actionDownloadProgressDocx()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $taskStats = Yii::$app->db->createCommand('
            SELECT sp.name as phase, COUNT(t.id) as total,
                   SUM(CASE WHEN t.status="completed" THEN 1 ELSE 0 END) as completed,
                   ROUND(AVG(t.progress),1) as avg_progress
            FROM sdlc_phases sp
            LEFT JOIN tasks t ON t.phase_id = sp.id AND t.project_id = :pid
            WHERE sp.is_active = 1
            GROUP BY sp.id, sp.name ORDER BY sp.sort_order
        ', [':pid' => $project->id])->queryAll();

        $phpWord = new PhpWord();
        $section = $phpWord->addSection(['orientation' => 'landscape']);
        $section->addTitle("Project Progress Report - {$project->name}", 1);
        $section->addText("Project: {$project->name} ({$project->code})", ['bold' => true]);
        $section->addText("Generated: " . date('Y-m-d H:i'), ['italic' => true]);
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999']);
        $table->addRow();
        $table->addCell(2000)->addText('Phase', ['bold' => true]);
        $table->addCell(1000)->addText('Total', ['bold' => true]);
        $table->addCell(1000)->addText('Completed', ['bold' => true]);
        $table->addCell(1500)->addText('Avg Progress', ['bold' => true]);
        $table->addCell(2000)->addText('Completion %', ['bold' => true]);

        foreach ($taskStats as $s) {
            $pct = $s['total'] > 0 ? round(($s['completed'] / $s['total']) * 100) : 0;
            $table->addRow();
            $table->addCell(2000)->addText($s['phase']);
            $table->addCell(1000)->addText((string)$s['total']);
            $table->addCell(1000)->addText((string)$s['completed']);
            $table->addCell(1500)->addText($s['avg_progress'] . '%');
            $table->addCell(2000)->addText($pct . '%');
        }

        $filename = "progress_report_{$project->code}_" . date('Ymd') . '.docx';
        $tempFile = Yii::getAlias('@runtime') . '/' . $filename;
        try {
            $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save($tempFile);
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Failed to generate DOCX: ' . $e->getMessage());
            return $this->redirect(['progress']);
        }

        return Yii::$app->response->sendFile($tempFile, $filename)->on(\yii\web\Response::EVENT_AFTER_SEND, function() use ($tempFile) {
            @unlink($tempFile);
        });
    }

    public function actionDownloadProgressPdf()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $taskStats = Yii::$app->db->createCommand('
            SELECT sp.name as phase, COUNT(t.id) as total,
                   SUM(CASE WHEN t.status="completed" THEN 1 ELSE 0 END) as completed,
                   ROUND(AVG(t.progress),1) as avg_progress
            FROM sdlc_phases sp
            LEFT JOIN tasks t ON t.phase_id = sp.id AND t.project_id = :pid
            WHERE sp.is_active = 1
            GROUP BY sp.id, sp.name ORDER BY sp.sort_order
        ', [':pid' => $project->id])->queryAll();

        $html = '<h1>Project Progress Report - ' . $project->name . '</h1>';
        $html .= '<p>Project: ' . $project->name . ' (' . $project->code . ')</p>';
        $html .= '<p>Generated: ' . date('Y-m-d H:i') . '</p>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%">';
        $html .= '<tr style="background:#f0f0f0"><th>Phase</th><th>Total</th><th>Completed</th><th>Avg Progress</th><th>Completion %</th></tr>';

        foreach ($taskStats as $s) {
            $pct = $s['total'] > 0 ? round(($s['completed'] / $s['total']) * 100) : 0;
            $html .= "<tr><td>{$s['phase']}</td><td>{$s['total']}</td><td>{$s['completed']}</td><td>{$s['avg_progress']}%</td><td>{$pct}%</td></tr>";
        }

        $html .= '</table>';

        try {
            $mpdf = new Mpdf(['tempDir' => Yii::getAlias('@runtime')]);
            $mpdf->WriteHTML($html);
            $filename = "progress_report_{$project->code}_" . date('Ymd') . '.pdf';
            $mpdf->Output($filename, 'D');
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Failed to generate PDF: ' . $e->getMessage());
            return $this->redirect(['progress']);
        }
    }

    // Requirement Traceability Matrix
    public function actionRtm()
    {
        $user = Yii::$app->user->identity;
        if (!$user->isManagerOrAbove()) {
            Yii::$app->session->setFlash('error', 'Access denied.');
            return $this->redirect(['/dashboard/index']);
        }

        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);
        $matrix  = Yii::$app->db->createCommand('
            SELECT
                r.req_id, r.title AS req_title, r.req_type, r.priority, r.status AS req_status,
                GROUP_CONCAT(DISTINCT dd.design_id ORDER BY dd.design_id SEPARATOR ", ") AS design_ids,
                GROUP_CONCAT(DISTINCT dt.dev_id ORDER BY dt.dev_id SEPARATOR ", ") AS dev_ids,
                GROUP_CONCAT(DISTINCT tc.tc_id ORDER BY tc.tc_id SEPARATOR ", ") AS tc_ids,
                GROUP_CONCAT(DISTINCT d.defect_id ORDER BY d.defect_id SEPARATOR ", ") AS defect_ids
            FROM requirements r
            LEFT JOIN display_designs dd ON dd.req_id = r.id AND dd.project_id = :pid
            LEFT JOIN dev_tasks dt ON dt.req_id = r.id AND dt.project_id = :pid
            LEFT JOIN test_cases tc ON tc.req_id = r.id AND tc.project_id = :pid
            LEFT JOIN defects d ON d.req_id = r.id AND d.project_id = :pid
            WHERE r.project_id = :pid
            GROUP BY r.id, r.req_id, r.title, r.req_type, r.priority, r.status
            ORDER BY r.req_id
        ', [':pid' => $project->id])->queryAll();

        return $this->render('rtm', compact('matrix','project'));
    }

    // Impact Analysis
    public function actionImpactAnalysis()
    {
        $user = Yii::$app->user->identity;
        if (!$user->isManagerOrAbove()) {
            return $this->redirect(['/dashboard/index']);
        }

        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);
        $reqId   = Yii::$app->request->get('req_id');
        $impact  = null;

        if ($reqId) {
            $impact = $this->analyzeImpact($reqId, $project->id);
        }

        $requirements = \app\models\Requirement::find()->where(['project_id' => $project->id])->orderBy('req_id')->all();
        return $this->render('impact-analysis', compact('requirements','impact','project','reqId'));
    }

    private function analyzeImpact($reqId, $projectId)
    {
        $req = \app\models\Requirement::findOne($reqId);

        $designs = Yii::$app->db->createCommand(
            'SELECT * FROM display_designs WHERE req_id = :rid AND project_id = :pid', [':rid' => $reqId, ':pid' => $projectId]
        )->queryAll();

        $devTasks = Yii::$app->db->createCommand(
            'SELECT dt.*, u.full_name FROM dev_tasks dt LEFT JOIN users u ON u.id = dt.assigned_to WHERE dt.req_id = :rid AND dt.project_id = :pid', [':rid' => $reqId, ':pid' => $projectId]
        )->queryAll();

        $testCases = Yii::$app->db->createCommand(
            'SELECT * FROM test_cases WHERE req_id = :rid AND project_id = :pid', [':rid' => $reqId, ':pid' => $projectId]
        )->queryAll();

        $defects = Yii::$app->db->createCommand(
            'SELECT d.*, u.full_name FROM defects d LEFT JOIN users u ON u.id = d.reported_by WHERE d.req_id = :rid AND d.project_id = :pid', [':rid' => $reqId, ':pid' => $projectId]
        )->queryAll();

        $traces = Yii::$app->db->createCommand('
            SELECT rt.*, r1.req_id as src_id, r1.title as src_title, r2.req_id as tgt_id, r2.title as tgt_title
            FROM requirement_traceability rt
            JOIN requirements r1 ON r1.id = rt.source_req_id
            JOIN requirements r2 ON r2.id = rt.target_req_id
            WHERE rt.source_req_id = :rid OR rt.target_req_id = :rid
        ', [':rid' => $reqId])->queryAll();

        return compact('req','designs','devTasks','testCases','defects','traces');
    }

    // Baseline Summary Report
    public function actionBaselineReport()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);
        $baselines = Yii::$app->db->createCommand('
            SELECT rb.*, rd.title as doc_title, u.full_name as baselined_by_name
            FROM requirement_baselines rb
            JOIN requirement_documents rd ON rd.id = rb.document_id
            LEFT JOIN users u ON u.id = rb.baselined_by
            WHERE rb.project_id = :pid ORDER BY rb.baselined_at DESC
        ', [':pid' => $project->id])->queryAll();

        return $this->render('baseline-report', compact('baselines','project'));
    }

    // Project Plan Report
    public function actionPlanReport()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);
        $activities = Yii::$app->db->createCommand('
            SELECT pa.*, sp.name as phase_name, sp.color, u.full_name as assigned_name
            FROM plan_activities pa
            JOIN project_plans pp ON pp.id = pa.plan_id AND pp.project_id = :pid
            JOIN sdlc_phases sp ON sp.id = pa.phase_id
            LEFT JOIN users u ON u.id = pa.assigned_to
            WHERE pa.project_id = :pid
            ORDER BY sp.sort_order, pa.sort_order
        ', [':pid' => $project->id])->queryAll();

        return $this->render('plan-report', compact('activities','project'));
    }

    // Audit Log Report
    public function actionAuditLog()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $params = [':pid' => $project->id];
        $where  = 'WHERE al.project_id = :pid';

        $module = Yii::$app->request->get('module');
        $action = Yii::$app->request->get('action_type');
        $userId = Yii::$app->request->get('user_id');
        $dateFrom = Yii::$app->request->get('date_from');
        $dateTo = Yii::$app->request->get('date_to');

        if ($module) { $where .= ' AND al.module = :mod'; $params[':mod'] = $module; }
        if ($action) { $where .= ' AND al.action = :act'; $params[':act'] = $action; }
        if ($userId) { $where .= ' AND al.user_id = :uid'; $params[':uid'] = $userId; }
        if ($dateFrom) { $where .= ' AND al.created_at >= :df'; $params[':df'] = $dateFrom . ' 00:00:00'; }
        if ($dateTo)   { $where .= ' AND al.created_at <= :dt'; $params[':dt'] = $dateTo . ' 23:59:59'; }

        $logs = Yii::$app->db->createCommand("
            SELECT al.*, u.full_name
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            $where
            ORDER BY al.created_at DESC
            LIMIT 50
        ", $params)->queryAll();

        $totalCount = (int)Yii::$app->db->createCommand("
            SELECT COUNT(*)
            FROM activity_logs al
            $where
        ", $params)->queryScalar();

        $modules = Yii::$app->db->createCommand(
            'SELECT DISTINCT module FROM activity_logs WHERE project_id = :pid AND module IS NOT NULL AND module != "" ORDER BY module'
        , [':pid' => $project->id])->queryColumn();

        $actions = Yii::$app->db->createCommand(
            'SELECT DISTINCT action FROM activity_logs WHERE project_id = :pid AND action IS NOT NULL AND action != "" ORDER BY action'
        , [':pid' => $project->id])->queryColumn();

        $users = Yii::$app->db->createCommand('
            SELECT DISTINCT u.id, u.full_name FROM activity_logs al
            JOIN users u ON u.id = al.user_id
            WHERE al.project_id = :pid ORDER BY u.full_name
        ', [':pid' => $project->id])->queryAll();

        $stats = Yii::$app->db->createCommand('
            SELECT al.module, al.action, COUNT(*) as cnt
            FROM activity_logs al
            WHERE al.project_id = :pid
            GROUP BY al.module, al.action ORDER BY cnt DESC LIMIT 20
        ', [':pid' => $project->id])->queryAll();

        return $this->render('audit-log', compact('logs','project','modules','actions','users','stats',
            'module','action','userId','dateFrom','dateTo','totalCount'));
    }

    public function actionAuditLogData()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_HTML;

        $project = User::getCurrentProject();
        if (!$project) return '';

        $params = [':pid' => $project->id];
        $where  = 'WHERE al.project_id = :pid';

        $module = Yii::$app->request->get('module');
        $action = Yii::$app->request->get('action_type');
        $userId = Yii::$app->request->get('user_id');
        $dateFrom = Yii::$app->request->get('date_from');
        $dateTo = Yii::$app->request->get('date_to');

        if ($module) { $where .= ' AND al.module = :mod'; $params[':mod'] = $module; }
        if ($action) { $where .= ' AND al.action = :act'; $params[':act'] = $action; }
        if ($userId) { $where .= ' AND al.user_id = :uid'; $params[':uid'] = $userId; }
        if ($dateFrom) { $where .= ' AND al.created_at >= :df'; $params[':df'] = $dateFrom . ' 00:00:00'; }
        if ($dateTo)   { $where .= ' AND al.created_at <= :dt'; $params[':dt'] = $dateTo . ' 23:59:59'; }

        $page = max(1, (int)Yii::$app->request->get('page', 1));
        $perPage = 50;
        $offset = ($page - 1) * $perPage;

        $logs = Yii::$app->db->createCommand("
            SELECT al.*, u.full_name
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            $where
            ORDER BY al.created_at DESC
            LIMIT $perPage OFFSET $offset
        ", $params)->queryAll();

        $actionIcons = [
            'create' => ['icon' => 'fa-plus-circle', 'color' => '#198754'],
            'update' => ['icon' => 'fa-edit', 'color' => '#0d6efd'],
            'delete' => ['icon' => 'fa-trash', 'color' => '#dc3545'],
            'login'  => ['icon' => 'fa-sign-in-alt', 'color' => '#0dcaf0'],
            'logout' => ['icon' => 'fa-sign-out-alt', 'color' => '#6c757d'],
            'approve' => ['icon' => 'fa-check-circle', 'color' => '#198754'],
            'reject' => ['icon' => 'fa-times-circle', 'color' => '#dc3545'],
            'comment' => ['icon' => 'fa-comment', 'color' => '#ffc107'],
            'upload' => ['icon' => 'fa-upload', 'color' => '#0d6efd'],
            'status_change' => ['icon' => 'fa-exchange-alt', 'color' => '#ffc107'],
        ];

        ob_start();
        foreach ($logs as $l) {
            $icon = $actionIcons[$l['action']] ?? ['icon' => 'fa-circle', 'color' => '#6c757d'];
            ?>
            <tr>
              <td style="font-size:11px;white-space:nowrap"><?= $l['created_at'] ?></td>
              <td style="font-size:12px"><?= Html::encode($l['full_name'] ?: 'System') ?></td>
              <td>
                <span class="badge bg-secondary" style="font-size:10px"><?= Html::encode(ucfirst($l['module'] ?: '-')) ?></span>
              </td>
              <td>
                <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px">
                  <i class="fas <?= $icon['icon'] ?>" style="color:<?= $icon['color'] ?>"></i>
                  <?= Html::encode(ucfirst($l['action'])) ?>
                </span>
              </td>
              <td style="font-size:12px;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                <?= Html::encode($l['description']) ?>
              </td>
              <td style="font-size:11px"><?= Html::encode($l['entity_type'] ?: '-') ?></td>
              <td style="font-size:11px"><?= $l['entity_id'] ?: '-' ?></td>
              <td style="font-size:11px;font-family:monospace"><?= Html::encode($l['ip_address'] ?: '-') ?></td>
            </tr>
            <?php
        }
        return ob_get_clean();
    }

    public function actionDownloadAuditLogCsv()
    {
        $project = User::getCurrentProject();
        if (!$project) return $this->redirect(['/site/select-project']);

        $params = [':pid' => $project->id];
        $where  = 'WHERE al.project_id = :pid';

        $module = Yii::$app->request->get('module');
        $action = Yii::$app->request->get('action_type');
        $userId = Yii::$app->request->get('user_id');
        $dateFrom = Yii::$app->request->get('date_from');
        $dateTo = Yii::$app->request->get('date_to');

        if ($module) { $where .= ' AND al.module = :mod'; $params[':mod'] = $module; }
        if ($action) { $where .= ' AND al.action = :act'; $params[':act'] = $action; }
        if ($userId) { $where .= ' AND al.user_id = :uid'; $params[':uid'] = $userId; }
        if ($dateFrom) { $where .= ' AND al.created_at >= :df'; $params[':df'] = $dateFrom . ' 00:00:00'; }
        if ($dateTo)   { $where .= ' AND al.created_at <= :dt'; $params[':dt'] = $dateTo . ' 23:59:59'; }

        $logs = Yii::$app->db->createCommand("
            SELECT al.*, u.full_name
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            $where
            ORDER BY al.created_at DESC
        ", $params)->queryAll();

        try {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="audit_log_' . $project->code . '_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, ['Date', 'User', 'Module', 'Action', 'Description', 'Entity Type', 'Entity ID', 'IP Address']);

            foreach ($logs as $l) {
                fputcsv($out, [
                    $l['created_at'], $l['full_name'] ?? 'System',
                    $l['module'], $l['action'], $l['description'],
                    $l['entity_type'], $l['entity_id'], $l['ip_address'],
                ]);
            }
            fclose($out);
            exit;
        } catch (\Exception $e) {
            Yii::$app->session->setFlash('error', 'Failed to export CSV: ' . $e->getMessage());
            return $this->redirect(['audit-log']);
        }
    }
}
