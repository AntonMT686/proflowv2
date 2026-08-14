<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Project Progress Report';
$this->params['breadcrumbs'] = [['label' => 'Report'], ['label' => 'Progress']];

$totalTasks = array_sum(array_column($taskStats, 'total'));
$totalDone  = array_sum(array_column($taskStats, 'completed'));
$overallPct = $totalTasks > 0 ? round(($totalDone / $totalTasks) * 100, 1) : 0;
$totalTeam  = count($teamStats);
$overdueCnt = array_sum(array_column($teamStats, 'overdue'));
?>
<div class="report-page">
  <div class="page-header d-flex justify-content-between align-items-center mb-3">
    <div>
      <h4 class="mb-0">Project Progress Report</h4>
      <p class="text-muted mb-0" style="font-size:12px"><?= Html::encode($project->name) ?> (<?= Html::encode($project->code) ?>)</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['/report/default/download-progress-docx']) ?>" class="btn btn-sm btn-pf btn-pf-primary"><i class="fas fa-file-word"></i> Download DOCX</a>
      <a href="<?= Url::to(['/report/default/download-progress-pdf']) ?>" class="btn btn-sm btn-pf btn-pf-danger"><i class="fas fa-file-pdf"></i> Download PDF</a>
      <button class="btn btn-sm btn-pf btn-pf-outline" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
    </div>
  </div>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= $totalTasks ?></div><div class="stat-label">Total Tasks</div></div>
    <div class="stat-card"><div class="stat-value text-success"><?= $totalDone ?></div><div class="stat-label">Completed</div></div>
    <div class="stat-card"><div class="stat-value"><?= $overallPct ?>%</div><div class="stat-label">Completion Rate</div></div>
    <div class="stat-card"><div class="stat-value text-danger"><?= $overdueCnt ?></div><div class="stat-label">Overdue Tasks</div></div>
    <div class="stat-card"><div class="stat-value"><?= $totalTeam ?></div><div class="stat-label">Team Members</div></div>
  </div>

  <?php if (!empty($taskStats)): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-header">Phase-wise Progress</div>
    <div class="pf-card-body">
      <table class="pf-table">
        <thead><tr><th>Phase</th><th>Total</th><th>Completed</th><th>In Progress</th><th>Open</th><th>Avg Progress</th><th>Completion</th></tr></thead>
        <tbody>
          <?php foreach ($taskStats as $s): ?>
          <?php $pct = $s['total'] > 0 ? round(($s['completed'] / $s['total']) * 100) : 0; ?>
          <tr>
            <td>
              <div style="width:4px;height:16px;border-radius:2px;background:<?= $s['color'] ?? '#6c757d' ?>;display:inline-block;vertical-align:middle;margin-right:6px"></div>
              <strong><?= Html::encode($s['phase']) ?></strong>
            </td>
            <td><?= $s['total'] ?></td>
            <td><span class="badge bg-success"><?= $s['completed'] ?></span></td>
            <td><span class="badge bg-primary"><?= $s['in_progress'] ?></span></td>
            <td><span class="badge bg-secondary"><?= $s['open'] ?></span></td>
            <td><?= $s['avg_progress'] ?>%</td>
            <td style="min-width:140px">
              <div class="d-flex align-items-center gap-2">
                <div class="pf-progress" style="flex:1;height:8px"><div class="pf-progress-bar" style="width:<?= $pct ?>%"></div></div>
                <span style="font-size:12px;font-weight:600"><?= $pct ?>%</span>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($teamStats)): ?>
  <div class="pf-card">
    <div class="pf-card-header">Team Workload</div>
    <div class="pf-card-body">
      <table class="pf-table">
        <thead><tr><th>Member</th><th>Role</th><th>Total Tasks</th><th>Completed</th><th>Overdue</th><th>Progress</th></tr></thead>
        <tbody>
          <?php foreach ($teamStats as $w): ?>
          <?php $tPct = $w['total'] > 0 ? round(($w['completed'] / $w['total']) * 100) : 0; ?>
          <tr>
            <td><strong><?= Html::encode($w['full_name']) ?></strong></td>
            <td><span class="badge bg-secondary"><?= Html::encode($w['role'] ?? '—') ?></span></td>
            <td><?= $w['total'] ?></td>
            <td><span class="badge bg-success"><?= $w['completed'] ?></span></td>
            <td><span class="badge bg-<?= $w['overdue'] > 0 ? 'danger' : 'secondary' ?>"><?= $w['overdue'] ?></span></td>
            <td style="min-width:120px">
              <div class="d-flex align-items-center gap-2">
                <div class="pf-progress" style="flex:1;height:6px"><div class="pf-progress-bar" style="width:<?= $tPct ?>%"></div></div>
                <span style="font-size:11px"><?= $tPct ?>%</span>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
