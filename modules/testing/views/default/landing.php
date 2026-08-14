<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Testing';

$projectId = $project->id;

// ---- Counts --------------------------------------------------------------
$totalCases     = \app\models\TestCase::find()->where(['project_id' => $projectId])->count();
$draftCases     = \app\models\TestCase::find()->where(['project_id' => $projectId, 'status' => 'draft'])->count();
$reviewCases    = \app\models\TestCase::find()->where(['project_id' => $projectId, 'status' => 'under_review'])->count();
$changesCases   = \app\models\TestCase::find()->where(['project_id' => $projectId, 'status' => 'changes_requested'])->count();
$approvedCases  = \app\models\TestCase::find()->where(['project_id' => $projectId, 'status' => 'approved'])->count();
$reviewQueue    = $draftCases + $reviewCases + $changesCases;

$totalPlans  = \app\models\TestPlan::find()->where(['project_id' => $projectId])->count();
$activePlans = \app\models\TestPlan::find()->where(['project_id' => $projectId, 'status' => 'active'])->count();

$totalSuites = \app\models\TestSuite::find()->where(['project_id' => $projectId])->count();

$totalRuns       = \app\models\TestRun::find()->where(['project_id' => $projectId])->count();
$inProgressRuns  = \app\models\TestRun::find()->where(['project_id' => $projectId, 'status' => 'in_progress'])->count();
$completedRuns   = \app\models\TestRun::find()->where(['project_id' => $projectId, 'status' => ['completed', 'closed']])->count();

// ---- Execution stats -----------------------------------------------------
$executionStats = Yii::$app->db->createCommand('
    SELECT result, COUNT(*) as cnt FROM test_executions
    WHERE project_id = :pid GROUP BY result
', [':pid' => $projectId])->queryAll();

$execCounts = ['pass' => 0, 'fail' => 0, 'blocked' => 0, 'skipped' => 0, 'in_progress' => 0];
foreach ($executionStats as $row) {
    $execCounts[$row['result']] = (int)$row['cnt'];
}
$executedTotal = $execCounts['pass'] + $execCounts['fail'] + $execCounts['blocked'] + $execCounts['skipped'];
$passRate = $executedTotal > 0 ? round($execCounts['pass'] / $executedTotal * 100, 1) : 0;

// ---- Automation breakdown -------------------------------------------------
$autoStats = \app\models\TestCase::find()
    ->select(['execution_type', 'COUNT(*) AS cnt'])
    ->where(['project_id' => $projectId])
    ->groupBy('execution_type')
    ->asArray()
    ->all();
$autoCounts = ['manual' => 0, 'automated' => 0, 'hybrid' => 0];
foreach ($autoStats as $row) {
    if (isset($autoCounts[$row['execution_type']])) {
        $autoCounts[$row['execution_type']] = (int)$row['cnt'];
    }
}

// ---- Defects ---------------------------------------------------------------
$openDefectCount = \app\models\Defect::find()->where(['project_id' => $projectId, 'status' => 'open'])->count();
$openDefects = \app\models\Defect::find()
    ->where(['project_id' => $projectId, 'status' => ['open', 'in_progress']])
    ->orderBy(['created_at' => SORT_DESC])
    ->limit(5)
    ->all();

// ---- Recent runs -----------------------------------------------------------
$recentRuns = \app\models\TestRun::find()
    ->where(['project_id' => $projectId])
    ->orderBy(['created_at' => SORT_DESC])
    ->limit(5)
    ->all();

// ---- Current workflow stage -------------------------------------------------
$currentStage = 'planning';
if ($totalPlans > 0)     $currentStage = 'suites';
if ($totalSuites > 0)    $currentStage = 'cases';
if ($totalCases > 0)     $currentStage = 'review';
if ($totalCases > 0 && $reviewQueue === 0) $currentStage = 'execution';
if ($inProgressRuns > 0) $currentStage = 'execution';
if ($totalRuns > 0 && $inProgressRuns === 0 && $openDefectCount > 0) $currentStage = 'defects';
if ($completedRuns > 0 && $openDefectCount === 0 && $reviewQueue === 0) $currentStage = 'reports';

$stripStages = [
    ['key' => 'planning',  'label' => 'Planning',   'icon' => 'fa-clipboard-list', 'count' => $totalPlans,      'url' => ['default/plan-index']],
    ['key' => 'suites',    'label' => 'Suites',     'icon' => 'fa-th-large',       'count' => $totalSuites,     'url' => ['default/suite-index']],
    ['key' => 'cases',     'label' => 'Test Cases', 'icon' => 'fa-file-alt',       'count' => $totalCases,      'url' => ['default/test-cases']],
    ['key' => 'review',    'label' => 'Review',     'icon' => 'fa-check-double',   'count' => $reviewQueue,     'url' => ['default/review']],
    ['key' => 'execution', 'label' => 'Execution',  'icon' => 'fa-play-circle',    'count' => $inProgressRuns,  'url' => ['default/run-index']],
    ['key' => 'defects',   'label' => 'Defects',    'icon' => 'fa-bug',            'count' => $openDefectCount, 'url' => ['default/defects']],
    ['key' => 'reports',   'label' => 'Reports',    'icon' => 'fa-chart-bar',      'count' => $completedRuns,   'url' => ['default/str-report']],
];
$stageOrder = array_column($stripStages, 'key');
$currentIdx = array_search($currentStage, $stageOrder);

// ---- Next recommended action -------------------------------------------------
$nextAction = null;
$nextActionText = '';
$nextActionDesc = '';

if ($totalPlans == 0) {
    $nextAction = ['default/plan-create'];
    $nextActionText = 'Create Test Plan';
    $nextActionDesc = 'Start by creating a test plan to define your testing strategy';
} elseif ($totalSuites == 0) {
    $nextAction = ['default/suite-create'];
    $nextActionText = 'Create Test Suite';
    $nextActionDesc = 'Organize test cases into logical groups';
} elseif ($totalCases == 0) {
    $nextAction = ['default/create'];
    $nextActionText = 'Add Test Cases';
    $nextActionDesc = 'Create test cases for your test suites';
} elseif ($draftCases > 0) {
    $nextAction = ['default/review'];
    $nextActionText = 'Submit for Review';
    $nextActionDesc = "You have {$draftCases} draft test case(s) ready to submit for review";
} elseif ($reviewCases > 0) {
    $nextAction = ['default/review'];
    $nextActionText = 'Review Test Cases';
    $nextActionDesc = "You have {$reviewCases} test case(s) waiting for review";
} elseif ($approvedCases > 0 && $totalRuns == 0) {
    $nextAction = ['default/run-create'];
    $nextActionText = 'Create Test Run';
    $nextActionDesc = 'Create a test run to start execution';
} elseif ($inProgressRuns > 0) {
    $nextAction = ['default/execution'];
    $nextActionText = 'Execute Tests';
    $nextActionDesc = "You have {$inProgressRuns} test run(s) in progress";
} elseif ($openDefectCount > 0) {
    $nextAction = ['default/defects'];
    $nextActionText = 'Review Defects';
    $nextActionDesc = "You have {$openDefectCount} open defect(s) requiring attention";
} else {
    $nextAction = ['default/str-report'];
    $nextActionText = 'View STR Report';
    $nextActionDesc = 'Review the system test report for this project';
}

$headerActions =
    Html::a('<i class="fas fa-robot"></i> Automation', ['default/automation'], ['class' => 'btn btn-pf btn-pf-outline']) .
    Html::a('<i class="fas fa-plus"></i> New Test Case', ['default/create'], ['class' => 'btn btn-pf btn-pf-primary']) .
    Html::a('<i class="fas fa-play"></i> New Run', ['default/run-create'], ['class' => 'btn btn-pf btn-pf-outline']);
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Testing',
      'subtitle' => 'Guided workflow from planning to closure',
      'breadcrumbs' => [],
      'actionsHtml' => $headerActions,
  ]) ?>

  <!-- Workflow stage strip -->
  <div class="wf-strip">
    <?php foreach ($stripStages as $i => $stg): ?>
      <a href="<?= Url::to($stg['url']) ?>" class="wf-strip-item <?= $i === $currentIdx ? 'current' : ($i < $currentIdx ? 'done' : '') ?>">
        <i class="fas <?= $stg['icon'] ?>"></i>
        <span class="wf-strip-count"><?= $stg['count'] ?></span>
        <span class="wf-strip-label"><?= $stg['label'] ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Next action -->
  <?= $this->render('_next-action', [
      'stateText' => $stripStages[$currentIdx]['label'],
      'actionText' => $nextActionText,
      'actionUrl' => $nextAction,
      'description' => $nextActionDesc,
  ]) ?>

  <!-- Stat cards -->
  <div class="stats-grid mb-4">
    <div class="stat-card">
      <div class="stat-icon purple"><i class="fas fa-file-alt"></i></div>
      <div><div class="stat-value"><?= $totalCases ?></div><div class="stat-label">Total Cases</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
      <div><div class="stat-value"><?= $approvedCases ?></div><div class="stat-label">Approved</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-percentage"></i></div>
      <div><div class="stat-value"><?= $passRate ?>%</div><div class="stat-label">Pass Rate</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i class="fas fa-bug"></i></div>
      <div><div class="stat-value"><?= $openDefectCount ?></div><div class="stat-label">Open Defects</div></div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Recent Test Runs -->
    <div class="col-lg-7">
      <div class="pf-card h-100">
        <div class="pf-card-header d-flex justify-content-between align-items-center">
          <span><i class="fas fa-play-circle text-primary me-2"></i>Recent Test Runs</span>
          <?= Html::a('View All', ['default/run-index'], ['class' => 'small text-primary text-decoration-none']) ?>
        </div>
        <div class="pf-card-body p-0">
          <?php if (!empty($recentRuns)): ?>
            <div class="pf-table-responsive">
              <table class="pf-table mb-0">
                <thead>
                  <tr>
                    <th>Run ID</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th style="min-width:140px">Progress</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentRuns as $run): ?>
                    <?php $progress = $run->getExecutionProgress(); ?>
                    <tr>
                      <td><strong><?= Html::encode($run->run_id) ?></strong></td>
                      <td>
                        <a href="<?= Url::to(['default/run-view', 'id' => $run->id]) ?>" class="text-decoration-none fw-semibold">
                          <?= Html::encode($run->name) ?>
                        </a>
                      </td>
                      <td><?= $run->getStatusBadge() ?></td>
                      <td>
                        <div class="d-flex align-items-center gap-2">
                          <div class="pf-progress flex-grow-1">
                            <div class="pf-progress-bar <?= $progress >= 80 ? 'success' : ($progress >= 50 ? 'warning' : '') ?>" style="width: <?= $progress ?>%"></div>
                          </div>
                          <small class="text-muted"><?= $progress ?>%</small>
                        </div>
                      </td>
                      <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                          <a href="<?= Url::to(['default/run-view', 'id' => $run->id]) ?>" class="btn btn-pf btn-pf-sm btn-pf-secondary" title="View">
                            <i class="fas fa-eye"></i>
                          </a>
                          <?php if ($run->status === 'in_progress'): ?>
                            <a href="<?= Url::to(['default/execution', 'run_id' => $run->id]) ?>" class="btn btn-pf btn-pf-sm btn-pf-primary" title="Execute">
                              <i class="fas fa-play"></i>
                            </a>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <i class="fas fa-play-circle"></i>
              <h5>No test runs yet</h5>
              <p>Create a test run once you have approved test cases to start execution.</p>
              <?= Html::a('<i class="fas fa-plus"></i> Create Test Run', ['default/run-create'], ['class' => 'btn btn-pf btn-pf-primary']) ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Execution summary + automation breakdown -->
    <div class="col-lg-5">
      <div class="pf-card mb-4">
        <div class="pf-card-header">
          <span><i class="fas fa-chart-bar text-primary me-2"></i>Execution Summary</span>
        </div>
        <div class="pf-card-body">
          <?php
          $summaryRows = [
              ['label' => 'Passed',  'count' => $execCounts['pass'],    'class' => 'success', 'color' => 'text-success'],
              ['label' => 'Failed',  'count' => $execCounts['fail'],    'class' => 'danger',  'color' => 'text-danger'],
              ['label' => 'Blocked', 'count' => $execCounts['blocked'], 'class' => 'warning', 'color' => 'text-warning'],
              ['label' => 'Skipped', 'count' => $execCounts['skipped'], 'class' => '',        'color' => 'text-secondary'],
          ];
          ?>
          <?php foreach ($summaryRows as $sr): ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1">
                <small class="text-muted"><?= $sr['label'] ?></small>
                <small class="fw-semibold <?= $sr['color'] ?>"><?= $sr['count'] ?></small>
              </div>
              <div class="pf-progress">
                <div class="pf-progress-bar <?= $sr['class'] ?>" style="width: <?= $executedTotal > 0 ? round($sr['count'] / $executedTotal * 100, 1) : 0 ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if ($executedTotal === 0): ?>
            <p class="text-muted small mb-0">No executions recorded yet.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="pf-card">
        <div class="pf-card-header">
          <span><i class="fas fa-robot text-primary me-2"></i>Automation Breakdown</span>
        </div>
        <div class="pf-card-body">
          <?php
          $autoRows = [
              ['label' => 'Manual',    'count' => $autoCounts['manual'],    'class' => ''],
              ['label' => 'Automated', 'count' => $autoCounts['automated'], 'class' => 'success'],
              ['label' => 'Hybrid',    'count' => $autoCounts['hybrid'],    'class' => 'warning'],
          ];
          ?>
          <?php foreach ($autoRows as $ar): ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between mb-1">
                <small class="text-muted"><?= $ar['label'] ?></small>
                <small class="text-muted"><?= $ar['count'] ?></small>
              </div>
              <div class="pf-progress">
                <div class="pf-progress-bar <?= $ar['class'] ?>" style="width: <?= $totalCases > 0 ? round($ar['count'] / $totalCases * 100, 1) : 0 ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mt-0">
    <!-- Open defects -->
    <div class="col-lg-7">
      <div class="pf-card h-100">
        <div class="pf-card-header d-flex justify-content-between align-items-center">
          <span><i class="fas fa-bug text-danger me-2"></i>Open Defects</span>
          <?= Html::a('View All', ['default/defects'], ['class' => 'small text-primary text-decoration-none']) ?>
        </div>
        <div class="pf-card-body <?= empty($openDefects) ? '' : 'p-0' ?>">
          <?php if (!empty($openDefects)): ?>
            <div class="pf-table-responsive">
              <table class="pf-table mb-0">
                <thead><tr><th>ID</th><th>Title</th><th>Severity</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($openDefects as $def): ?>
                    <tr>
                      <td><strong><?= Html::encode($def->defect_id) ?></strong></td>
                      <td>
                        <a href="<?= Url::to(['default/view-defect', 'id' => $def->id]) ?>" class="text-decoration-none">
                          <?= Html::encode(mb_substr($def->title, 0, 60)) ?><?= mb_strlen($def->title) > 60 ? '…' : '' ?>
                        </a>
                      </td>
                      <td><?= $def->getSeverityBadge() ?></td>
                      <td><?= $def->getStatusBadge() ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state py-4">
              <i class="fas fa-check-circle"></i>
              <p class="mb-0">No open defects. Keep it up!</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Quick links -->
    <div class="col-lg-5">
      <div class="pf-card h-100">
        <div class="pf-card-header">
          <span><i class="fas fa-bolt text-primary me-2"></i>Quick Links</span>
        </div>
        <div class="pf-card-body">
          <div class="d-grid gap-2">
            <?= Html::a('<i class="fas fa-file-alt"></i> System Test Report (STR)', ['default/str-report'], ['class' => 'btn btn-pf btn-pf-outline']) ?>
            <?= Html::a('<i class="fas fa-list"></i> Test Cases', ['default/test-cases'], ['class' => 'btn btn-pf btn-pf-outline']) ?>
            <?= Html::a('<i class="fas fa-check-double"></i> Review Queue', ['default/review'], ['class' => 'btn btn-pf btn-pf-outline']) ?>
            <?= Html::a('<i class="fas fa-play-circle"></i> Execution', ['default/execution'], ['class' => 'btn btn-pf btn-pf-outline']) ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($totalPlans == 0 && $totalCases == 0): ?>
    <div class="pf-card mt-4">
      <div class="pf-card-body">
        <div class="empty-state">
          <i class="fas fa-clipboard-list"></i>
          <h5>Getting started with Testing</h5>
          <p>Create a test plan, organize suites, add test cases, then review and execute them.</p>
          <?= Html::a('<i class="fas fa-plus"></i> Create your first Test Plan', ['default/plan-create'], ['class' => 'btn btn-pf btn-pf-primary']) ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
