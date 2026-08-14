<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Maintenance Report';
$this->params['breadcrumbs'][] = ['label' => 'Maintenance', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Report';

$typeLabels = ['bug_fix' => 'Bug Fix', 'update' => 'Update', 'performance' => 'Performance', 'adaptation' => 'Adaptation'];
$typeColors = ['bug_fix' => '#dc3545', 'update' => '#0d6efd', 'performance' => '#198754', 'adaptation' => '#ffc107'];
?>
<div class="report-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0"><i class="fas fa-chart-bar" style="color:#1A7A8A"></i> Maintenance Report</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <div>
      <a href="<?= Url::to(['index']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="row g-3">
    <!-- By Type -->
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">Issues by Type</div>
        <div class="pf-card-body p-0">
          <div class="pf-table-responsive">
            <table class="pf-table">
              <thead><tr><th>Type</th><th>Total</th><th>Open</th><th>Resolved</th><th>Closed</th><th>Avg Days</th></tr></thead>
              <tbody>
                <?php foreach ($typeDetails as $t): ?>
                <tr>
                  <td>
                    <span class="badge" style="background:<?= $typeColors[$t['maintenance_type']] ?? '#6c757d' ?>;font-size:10px">
                      <i class="fas <?= $t['maintenance_type'] === 'bug_fix' ? 'fa-bug' : ($t['maintenance_type'] === 'update' ? 'fa-sync' : ($t['maintenance_type'] === 'performance' ? 'fa-tachometer-alt' : 'fa-arrows-alt')) ?>"></i>
                      <?= $typeLabels[$t['maintenance_type']] ?? $t['maintenance_type'] ?>
                    </span>
                  </td>
                  <td><strong><?= (int)$t['total'] ?></strong></td>
                  <td style="color:#dc3545"><?= (int)$t['open'] ?></td>
                  <td style="color:#0d6efd"><?= (int)$t['resolved'] ?></td>
                  <td style="color:#198754"><?= (int)$t['closed'] ?></td>
                  <td><?= $t['avg_resolution_days'] ? round($t['avg_resolution_days'], 1) . ' days' : '-' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- By Severity -->
    <div class="col-md-3">
      <div class="pf-card">
        <div class="pf-card-header">By Severity</div>
        <div class="pf-card-body">
          <?php $totalSeverity = array_sum(array_column($severityStats, 'cnt')); ?>
          <?php foreach ($severityStats as $s): ?>
          <div class="mb-3">
            <div class="d-flex justify-content-between" style="font-size:12px;margin-bottom:4px">
              <span style="color:<?= $s['severity'] === 'blocker' ? '#dc3545' : ($s['severity'] === 'critical' ? '#fd7e14' : ($s['severity'] === 'major' ? '#ffc107' : '#6c757d')) ?>;font-weight:500">
                <?= ucfirst($s['severity']) ?>
              </span>
              <span><?= (int)$s['cnt'] ?> (<?= $totalSeverity > 0 ? round(($s['cnt']/$totalSeverity)*100) : 0 ?>%)</span>
            </div>
            <div class="pf-progress" style="height:6px">
              <div class="pf-progress-bar" style="width:<?= $totalSeverity > 0 ? ($s['cnt']/$totalSeverity)*100 : 0 ?>%;background:<?= $s['severity'] === 'blocker' ? '#dc3545' : ($s['severity'] === 'critical' ? '#fd7e14' : ($s['severity'] === 'major' ? '#ffc107' : '#6c757d')) ?>"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- By Status -->
    <div class="col-md-3">
      <div class="pf-card">
        <div class="pf-card-header">By Status</div>
        <div class="pf-card-body">
          <?php foreach ($statusStats as $s): ?>
          <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:12px">
            <span><?= ucwords(str_replace('_', ' ', $s['status'])) ?></span>
            <span class="badge bg-secondary" style="font-size:10px"><?= (int)$s['cnt'] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Monthly Trend -->
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">Monthly Trend</div>
        <div class="pf-card-body">
          <?php if (!empty($monthly)): ?>
          <div style="display:flex;align-items:flex-end;gap:6px;height:120px;padding:0 4px">
            <?php $maxMonthly = max(array_column($monthly, 'cnt')); ?>
            <?php foreach (array_reverse($monthly) as $m): ?>
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;height:100%;justify-content:flex-end">
              <div style="display:flex;gap:2px;width:100%;align-items:flex-end;justify-content:center">
                <div style="width:8px;height:<?= $maxMonthly > 0 ? ($m['cnt']/$maxMonthly)*100 : 0 ?>%;background:#1A7A8A;border-radius:2px 2px 0 0;min-height:2px" title="Created: <?= (int)$m['cnt'] ?>"></div>
                <div style="width:8px;height:<?= $maxMonthly > 0 ? ($m['closed']/$maxMonthly)*100 : 0 ?>%;background:#198754;border-radius:2px 2px 0 0;min-height:2px" title="Closed: <?= (int)$m['closed'] ?>"></div>
              </div>
              <span style="font-size:9px;color:var(--text-muted);margin-top:2px"><?= substr($m['month'], 5, 2) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="d-flex gap-3 mt-2" style="font-size:11px">
            <span><span style="display:inline-block;width:10px;height:10px;background:#1A7A8A;border-radius:2px;vertical-align:middle"></span> Created</span>
            <span><span style="display:inline-block;width:10px;height:10px;background:#198754;border-radius:2px;vertical-align:middle"></span> Closed</span>
          </div>
          <?php else: ?>
          <p class="text-muted" style="font-size:13px">No monthly data yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Recent Issues -->
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">Recent Issues</div>
        <div class="pf-card-body p-0">
          <div class="pf-table-responsive">
            <table class="pf-table">
              <thead><tr><th>Issue</th><th>Type</th><th>Status</th><th>Age</th></tr></thead>
              <tbody>
                <?php foreach ($recent as $r): ?>
                <tr>
                  <td><a href="<?= Url::to(['view', 'id' => $r->id]) ?>" style="text-decoration:none;font-size:12px"><?= Html::encode($r->title) ?></a></td>
                  <td style="font-size:11px"><?= $typeLabels[$r->maintenance_type] ?? $r->maintenance_type ?></td>
                  <td><span class="badge bg-secondary" style="font-size:9px"><?= ucwords(str_replace('_', ' ', $r->status)) ?></span></td>
                  <td style="font-size:11px"><?= $r->created_at ? floor((time() - strtotime($r->created_at)) / 86400) . 'd' : '-' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
