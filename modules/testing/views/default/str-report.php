<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'STR Report';

$total     = count($executions);
$passCount = count(array_filter($executions, function($e) { return $e['result'] === 'pass'; }));
$failCount = count(array_filter($executions, function($e) { return $e['result'] === 'fail'; }));
$blocked   = count(array_filter($executions, function($e) { return $e['result'] === 'blocked'; }));
$passRate  = $total > 0 ? round(($passCount / $total) * 100, 1) : 0;

// Aggregate defect stats
$defBySeverity = []; $defByStatus = [];
foreach ($defectStats as $d) {
  $defBySeverity[$d['severity']] = ($defBySeverity[$d['severity']] ?? 0) + $d['cnt'];
  $defByStatus[$d['status']]     = ($defByStatus[$d['status']] ?? 0) + $d['cnt'];
}
$totalDefects = array_sum($defByStatus);

// Group by cycle
$cycles = [];
foreach ($executions as $e) {
  $cycles[$e['execution_cycle']][] = $e;
}
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'System Test Report',
      'subtitle' => 'Execution results and defect summary',
      'breadcrumbs' => [['label' => 'STR Report']],
      'actionsHtml' => '<button class="btn btn-pf btn-pf-primary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>',
  ]) ?>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= $total ?></div><div class="stat-label">Total Executions</div></div>
    <div class="stat-card"><div class="stat-value text-success"><?= $passCount ?></div><div class="stat-label">Passed</div></div>
    <div class="stat-card"><div class="stat-value text-danger"><?= $failCount ?></div><div class="stat-label">Failed</div></div>
    <div class="stat-card"><div class="stat-value text-warning"><?= $blocked ?></div><div class="stat-label">Blocked</div></div>
    <div class="stat-card"><div class="stat-value"><?= $passRate ?>%</div><div class="stat-label">Pass Rate</div></div>
    <div class="stat-card"><div class="stat-value text-danger"><?= $totalDefects ?></div><div class="stat-label">Defects</div></div>
  </div>

  <?php if ($totalDefects > 0): ?>
    <div class="pf-card mb-3">
      <div class="pf-card-header">Defect Summary</div>
      <div class="pf-card-body">
        <div class="row">
          <div class="col-md-6">
            <h6 class="fw-semibold">By Severity</h6>
            <div class="d-flex gap-2 flex-wrap">
              <?php foreach (['blocker' => 'danger', 'critical' => 'danger', 'major' => 'warning', 'minor' => 'info', 'trivial' => 'secondary'] as $sev => $color): ?>
                <?php if (isset($defBySeverity[$sev])): ?>
                  <span class="badge bg-<?= $color ?>"><?= ucfirst($sev) ?>: <?= $defBySeverity[$sev] ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="col-md-6">
            <h6 class="fw-semibold">By Status</h6>
            <div class="d-flex gap-2 flex-wrap">
              <?php foreach (['open' => 'danger', 'in_progress' => 'info', 'fixed' => 'primary', 'verified' => 'success', 'closed' => 'secondary'] as $st => $color): ?>
                <?php if (isset($defByStatus[$st])): ?>
                  <span class="badge bg-<?= $color ?>"><?= ucfirst(str_replace('_', ' ', $st)) ?>: <?= $defByStatus[$st] ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php foreach ($cycles as $cycle => $execs): ?>
    <div class="pf-card mb-3">
      <div class="pf-card-header d-flex justify-content-between">
        <span>Cycle: <?= Html::encode($cycle) ?></span>
        <span class="text-muted small"><?= count($execs) ?> execution(s)</span>
      </div>
      <div class="pf-card-body">
        <?php
        $cPass = count(array_filter($execs, function($e) { return $e['result'] === 'pass'; }));
        $cFail = count(array_filter($execs, function($e) { return $e['result'] === 'fail'; }));
        $cRate = count($execs) > 0 ? round(($cPass / count($execs)) * 100, 1) : 0;
        ?>
        <div class="d-flex gap-3 mb-3">
          <span><small class="text-muted">Pass: </small><strong class="text-success"><?= $cPass ?></strong></span>
          <span><small class="text-muted">Fail: </small><strong class="text-danger"><?= $cFail ?></strong></span>
          <span><small class="text-muted">Rate: </small><strong><?= $cRate ?>%</strong></span>
        </div>
        <div class="pf-progress mb-3" style="height:8px">
          <div class="pf-progress-bar bg-success" style="width:<?= $cRate ?>%"></div>
        </div>
        <div class="pf-table-responsive">
          <table class="pf-table table-sm">
            <thead><tr><th>TC ID</th><th>Title</th><th>Build</th><th>Environment</th><th>Result</th><th>Tester</th><th>Date</th><th>Actual Result</th></tr></thead>
            <tbody>
              <?php foreach ($execs as $e): ?>
                <tr>
                  <td><strong><?= Html::encode($e['tc_id']) ?></strong></td>
                  <td><?= Html::encode($e['title']) ?></td>
                  <td><small><?= Html::encode($e['build_version']) ?></small></td>
                  <td><small><?= Html::encode($e['environment']) ?></small></td>
                  <td>
                    <?php
                    $rMap = ['pass' => 'success', 'fail' => 'danger', 'blocked' => 'warning', 'skipped' => 'secondary', 'in_progress' => 'info'];
                    echo '<span class="badge bg-' . ($rMap[$e['result']] ?? 'secondary') . '">' . ucfirst($e['result']) . '</span>';
                    ?>
                  </td>
                  <td><small><?= Html::encode($e['tester_name'] ?: '—') ?></small></td>
                  <td><small><?= $e['executed_at'] ? date('d M Y', strtotime($e['executed_at'])) : '—' ?></small></td>
                  <td><small><?= Html::encode(mb_substr($e['actual_result'] ?: '', 0, 60)) ?></small></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($total === 0): ?>
    <div class="pf-card">
      <div class="pf-card-body text-center text-muted py-4">No execution data available. Run some tests first.</div>
    </div>
  <?php endif; ?>
</div>
