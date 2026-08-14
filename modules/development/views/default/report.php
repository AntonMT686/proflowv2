<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Development Report';
$this->params['breadcrumbs'] = [['label' => 'Development'], ['label' => 'Report']];

$statusColors = ['open'=>'secondary','in_progress'=>'primary','code_review'=>'warning','changes_requested'=>'danger','approved'=>'success','merged'=>'dark','testing'=>'info','completed'=>'success','rejected'=>'danger'];
$statusLabels = ['open'=>'Open','in_progress'=>'In Progress','code_review'=>'Code Review','changes_requested'=>'Changes Requested','approved'=>'Approved','merged'=>'Merged','testing'=>'Testing','completed'=>'Completed','rejected'=>'Rejected'];
$typeLabels = ['feature'=>'Feature','bug_fix'=>'Bug Fix','enhancement'=>'Enhancement','refactor'=>'Refactor','config'=>'Configuration','documentation'=>'Documentation'];

$statusSummary = []; $typeSummary = [];
foreach ($data as $d) {
    if (!isset($statusSummary[$d['status']])) $statusSummary[$d['status']] = ['cnt'=>0, 'est'=>0, 'act'=>0];
    $statusSummary[$d['status']]['cnt'] += $d['cnt'];
    $statusSummary[$d['status']]['est'] += $d['est_hrs'];
    $statusSummary[$d['status']]['act'] += $d['act_hrs'];
    if (!isset($typeSummary[$d['dev_type']])) $typeSummary[$d['dev_type']] = ['cnt'=>0, 'est'=>0, 'act'=>0];
    $typeSummary[$d['dev_type']]['cnt'] += $d['cnt'];
    $typeSummary[$d['dev_type']]['est'] += $d['est_hrs'];
    $typeSummary[$d['dev_type']]['act'] += $d['act_hrs'];
}
$totalCnt = array_sum(array_column($statusSummary, 'cnt'));
$totalEst = array_sum(array_column($statusSummary, 'est'));
$totalAct = array_sum(array_column($statusSummary, 'act'));
?>
<div class="development-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Development Report</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
  </div>

  <div class="stats-grid mb-3">
    <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-tasks"></i></div><div><div class="stat-value"><?= $totalCnt ?></div><div class="stat-label">Total Tasks</div></div></div>
    <div class="stat-card"><div class="stat-icon orange"><i class="fas fa-clock"></i></div><div><div class="stat-value"><?= $totalEst ?></div><div class="stat-label">Est. Hours</div></div></div>
    <div class="stat-card"><div class="stat-icon green"><i class="fas fa-check-circle"></i></div><div><div class="stat-value"><?= (int)($statusSummary['completed']['cnt'] ?? 0) ?></div><div class="stat-label">Completed</div></div></div>
    <div class="stat-card"><div class="stat-icon red"><i class="fas fa-chart-line"></i></div><div><div class="stat-value"><?= $totalAct ? round(($totalAct / ($totalEst ?: 1)) * 100) . '%' : '0%' ?></div><div class="stat-label">Utilization</div></div></div>
  </div>

  <div class="row g-3">
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">By Status</div>
        <div class="pf-card-body p-0">
          <table class="pf-table">
            <thead><tr><th>Status</th><th>Count</th><th>Est. Hrs</th><th>Actual Hrs</th></tr></thead>
            <tbody>
              <?php foreach ($statusLabels as $k => $l):
                $s = $statusSummary[$k] ?? ['cnt'=>0,'est'=>0,'act'=>0];
              ?>
              <tr>
                <td><span class="badge bg-<?= $statusColors[$k] ?>"><?= $l ?></span></td>
                <td><?= $s['cnt'] ?></td>
                <td><?= $s['est'] ?></td>
                <td><?= $s['act'] ?></td>
              </tr>
              <?php endforeach; ?>
              <tr style="font-weight:600;background:var(--bg-main)">
                <td>Total</td><td><?= $totalCnt ?></td><td><?= $totalEst ?></td><td><?= $totalAct ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">By Type</div>
        <div class="pf-card-body p-0">
          <table class="pf-table">
            <thead><tr><th>Type</th><th>Count</th><th>Est. Hrs</th><th>Actual Hrs</th></tr></thead>
            <tbody>
              <?php foreach ($typeLabels as $k => $l):
                $s = $typeSummary[$k] ?? ['cnt'=>0,'est'=>0,'act'=>0];
              ?>
              <tr>
                <td><?= $l ?></td>
                <td><?= $s['cnt'] ?></td>
                <td><?= $s['est'] ?></td>
                <td><?= $s['act'] ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <?php if (!empty($memberStats)): ?>
  <div class="pf-card mt-3">
    <div class="pf-card-header">Per-Developer Stats</div>
    <div class="pf-card-body p-0">
      <table class="pf-table">
        <thead><tr><th>Developer</th><th>Total Tasks</th><th>Completed</th><th>Completion %</th><th>Est. Hrs</th><th>Actual Hrs</th></tr></thead>
        <tbody>
          <?php foreach ($memberStats as $ms): ?>
          <tr>
            <td style="font-weight:500"><?= Html::encode($ms['full_name']) ?></td>
            <td><?= (int)$ms['total'] ?></td>
            <td><?= (int)$ms['done'] ?></td>
            <td><div class="pf-progress" style="width:80px"><div class="pf-progress-bar <?= (int)$ms['total'] > 0 && (int)$ms['done'] === (int)$ms['total'] ? 'success' : '' ?>" style="width:<?= (int)$ms['total'] > 0 ? round(((int)$ms['done']/(int)$ms['total'])*100) : 0 ?>%"></div></div></td>
            <td><?= round($ms['est_hrs'], 1) ?></td>
            <td><?= round($ms['act_hrs'], 1) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <div class="row g-3 mt-1">
    <!-- Code Review Report -->
    <div class="col-md-4">
      <div class="pf-card h-100">
        <div class="pf-card-header">Code Review</div>
        <div class="pf-card-body">
          <div class="d-flex justify-content-between py-1" style="font-size:13px;border-bottom:1px solid var(--card-border)"><span>Pending reviews</span><span class="badge bg-warning"><?= (int)$reviewStats['pending'] ?></span></div>
          <div class="d-flex justify-content-between py-1" style="font-size:13px;border-bottom:1px solid var(--card-border)"><span>Changes requested (open)</span><span class="badge bg-danger"><?= (int)$reviewStats['changes_requested'] ?></span></div>
          <div class="d-flex justify-content-between py-1" style="font-size:13px;border-bottom:1px solid var(--card-border)"><span>Approved (all time)</span><span class="badge bg-success"><?= (int)$reviewStats['approved'] ?></span></div>
          <div class="d-flex justify-content-between py-1" style="font-size:13px"><span>Avg. review duration</span><span style="font-weight:600"><?= $reviewStats['avg_review_hours'] !== null ? round($reviewStats['avg_review_hours'], 1) . ' h' : '-' ?></span></div>
        </div>
      </div>
    </div>

    <!-- Git Activity -->
    <div class="col-md-8">
      <div class="pf-card h-100">
        <div class="pf-card-header">Git Activity</div>
        <div class="pf-card-body p-0">
          <?php if (empty($gitActivity)): ?>
          <div class="empty-state" style="padding:16px"><i class="fas fa-code-branch"></i><p>No branch/commit activity recorded yet.</p></div>
          <?php else: ?>
          <table class="pf-table">
            <thead><tr><th>Task</th><th>Branch</th><th>Commits</th><th>PRs</th><th>Latest PR</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($gitActivity as $ga): ?>
              <tr>
                <td><a href="<?= Url::to(['default/view', 'id' => $ga['id']]) ?>" style="text-decoration:none;font-weight:500"><?= Html::encode($ga['dev_id'] ?: ('DEV-' . $ga['id'])) ?></a></td>
                <td style="font-size:11px;font-family:monospace"><?= Html::encode(mb_substr($ga['branch_name'], 0, 32)) ?></td>
                <td><?= (int)$ga['commits'] ?></td>
                <td><?= (int)$ga['prs'] ?></td>
                <td><?= $ga['last_pr_status'] ? '<span class="badge bg-' . ($ga['last_pr_status'] === 'merged' ? 'success' : ($ga['last_pr_status'] === 'open' ? 'primary' : 'secondary')) . '">' . ucfirst($ga['last_pr_status']) . '</span>' : '-' ?></td>
                <td><span class="badge bg-<?= $statusColors[$ga['status']] ?? 'secondary' ?>" style="font-size:10px"><?= ucwords(str_replace('_', ' ', $ga['status'])) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Development Traceability -->
  <div class="pf-card mt-3">
    <div class="pf-card-header">Traceability — Requirement → Design → Task → Branch → Commits → PR → Testing</div>
    <div class="pf-card-body p-0">
      <?php if (empty($traceability)): ?>
      <div class="empty-state" style="padding:16px"><i class="fas fa-link"></i><p>No development tasks yet.</p></div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead><tr><th>Requirement</th><th>Design</th><th>Dev Task</th><th>Branch</th><th>Commits</th><th>Pull Request</th><th>Test Cases</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($traceability as $t): ?>
            <tr>
              <td style="font-size:12px"><?= Html::encode($t['req_id'] ?: '-') ?></td>
              <td style="font-size:12px"><?= Html::encode($t['design_ref'] ?: '-') ?></td>
              <td><a href="<?= Url::to(['default/view', 'id' => $t['id']]) ?>" style="text-decoration:none;font-weight:500"><?= Html::encode($t['dev_id'] ?: ('DEV-' . $t['id'])) ?></a></td>
              <td style="font-size:11px;font-family:monospace"><?= $t['branch_name'] ? Html::encode(mb_substr($t['branch_name'], 0, 28)) : '-' ?></td>
              <td><?= (int)$t['commits'] ?></td>
              <td><?= $t['pr_status'] ? '<span class="badge bg-' . ($t['pr_status'] === 'merged' ? 'success' : ($t['pr_status'] === 'open' ? 'primary' : 'secondary')) . '">' . ucfirst($t['pr_status']) . '</span>' : '-' ?></td>
              <td><?= (int)$t['test_cases'] ?></td>
              <td><span class="badge bg-<?= $statusColors[$t['status']] ?? 'secondary' ?>" style="font-size:10px"><?= ucwords(str_replace('_', ' ', $t['status'])) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
