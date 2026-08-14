<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $project app\models\Project */
/* @var $envStats array */
/* @var $statusStats array */
/* @var $versionHistory app\models\Deployment[] */
/* @var $failureReport array  — rows of ['deployment' => Deployment, 'job_error' => string|null] */
/* @var $durationStats array  — rows of environment, cnt, avg_seconds, min_seconds, max_seconds */

$this->title = 'Deployment Report';

$envColors = ['development' => '#6c757d', 'staging' => '#ffc107', 'uat' => '#0d6efd', 'production' => '#198754'];
$envIcons  = ['development' => 'fa-code', 'staging' => 'fa-stethoscope', 'uat' => 'fa-user-check', 'production' => 'fa-rocket'];

$fmtSeconds = function ($secs) {
    if ($secs === null) return '-';
    $secs = (int)round($secs);
    if ($secs >= 3600) return floor($secs / 3600) . 'h ' . floor(($secs % 3600) / 60) . 'm';
    return floor($secs / 60) . 'm ' . ($secs % 60) . 's';
};
?>
<div class="testing-page">
  <?= $this->render('_header', [
      'title' => '<i class="fas fa-chart-bar" style="color:#C42828"></i> Deployment Report',
      'subtitle' => Html::encode($project->name),
      'breadcrumbs' => [['label' => 'Report']],
      'actionsHtml' => Html::a('<i class="fas fa-arrow-left"></i> Back to Deployments', ['default/index'], ['class' => 'btn btn-pf btn-pf-outline']),
  ]) ?>

  <div class="row g-3">
    <!-- By Environment -->
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">Deployments by Environment</div>
        <div class="pf-card-body p-0">
          <div class="pf-table-responsive">
            <table class="pf-table">
              <thead><tr><th>Environment</th><th>Total</th><th>Deployed</th><th>Failed</th><th>Success Rate</th></tr></thead>
              <tbody>
                <?php if (!empty($envStats)): ?>
                  <?php foreach ($envStats as $e): ?>
                    <tr>
                      <td>
                        <span class="badge" style="background:<?= $envColors[$e['environment']] ?? '#6c757d' ?>;font-size:10px">
                          <i class="fas <?= $envIcons[$e['environment']] ?? 'fa-server' ?>"></i>
                          <?= ucfirst($e['environment']) ?>
                        </span>
                      </td>
                      <td><strong><?= (int)$e['total'] ?></strong></td>
                      <td style="color:#198754"><?= (int)$e['deployed'] ?></td>
                      <td style="color:#dc3545"><?= (int)$e['failed'] ?></td>
                      <td><?= $e['total'] > 0 ? round(($e['deployed'] / $e['total']) * 100) . '%' : '-' ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="5" class="text-center text-muted" style="padding:20px">No deployment data yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- By Status -->
    <div class="col-md-3">
      <div class="pf-card">
        <div class="pf-card-header">By Status</div>
        <div class="pf-card-body">
          <?php $totalStatus = array_sum(array_column($statusStats, 'cnt')); ?>
          <?php if (!empty($statusStats)): ?>
            <?php foreach ($statusStats as $s): ?>
              <div class="mb-3">
                <div class="d-flex justify-content-between" style="font-size:12px;margin-bottom:4px">
                  <span><?= ucwords(str_replace('_', ' ', $s['status'])) ?></span>
                  <span><?= (int)$s['cnt'] ?> (<?= $totalStatus > 0 ? round(($s['cnt'] / $totalStatus) * 100) : 0 ?>%)</span>
                </div>
                <div class="pf-progress" style="height:6px">
                  <div class="pf-progress-bar" style="width:<?= $totalStatus > 0 ? ($s['cnt'] / $totalStatus) * 100 : 0 ?>%;background:<?= $s['status'] === 'deployed' ? '#198754' : ($s['status'] === 'failed' ? '#dc3545' : ($s['status'] === 'rolled_back' ? '#ffc107' : '#0d6efd')) ?>"></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="text-muted" style="font-size:13px;margin:0">No deployment data yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Summary -->
    <div class="col-md-3">
      <div class="pf-card">
        <div class="pf-card-header">Summary</div>
        <div class="pf-card-body" style="font-size:13px">
          <?php
          $total = array_sum(array_column($statusStats, 'cnt'));
          $deployed = 0; $failed = 0;
          foreach ($statusStats as $s) {
              if ($s['status'] === 'deployed') $deployed = $s['cnt'];
              if ($s['status'] === 'failed') $failed = $s['cnt'];
          }
          ?>
          <div class="mb-2"><strong>Total:</strong> <?= $total ?></div>
          <div class="mb-2"><strong>Success Rate:</strong> <?= $total > 0 ? round(($deployed / $total) * 100) : 0 ?>%</div>
          <div class="mb-2"><strong>Failed:</strong> <span style="color:#dc3545"><?= $failed ?></span></div>
          <div class="mb-2"><strong>Active Environments:</strong> <?= count($envStats) ?></div>
        </div>
      </div>
    </div>

    <!-- Duration stats -->
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header"><i class="fas fa-stopwatch me-1"></i> Deployment Duration by Environment</div>
        <div class="pf-card-body p-0">
          <div class="pf-table-responsive">
            <table class="pf-table">
              <thead><tr><th>Environment</th><th>Runs</th><th>Average</th><th>Fastest</th><th>Slowest</th></tr></thead>
              <tbody>
                <?php if (!empty($durationStats)): ?>
                  <?php foreach ($durationStats as $d): ?>
                    <tr>
                      <td>
                        <span class="badge" style="background:<?= $envColors[$d['environment']] ?? '#6c757d' ?>;font-size:10px">
                          <i class="fas <?= $envIcons[$d['environment']] ?? 'fa-server' ?>"></i>
                          <?= ucfirst($d['environment']) ?>
                        </span>
                      </td>
                      <td><?= (int)$d['cnt'] ?></td>
                      <td><strong><?= $fmtSeconds($d['avg_seconds']) ?></strong></td>
                      <td><?= $fmtSeconds($d['min_seconds']) ?></td>
                      <td><?= $fmtSeconds($d['max_seconds']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="5" class="text-center text-muted" style="padding:20px">No completed deployments to measure yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Failure report -->
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header"><i class="fas fa-times-circle me-1" style="color:var(--pf-danger)"></i> Failure Report (Last 50)</div>
        <div class="pf-card-body p-0">
          <div class="pf-table-responsive">
            <table class="pf-table">
              <thead><tr><th>ID</th><th>Version</th><th>Env</th><th>Failure Reason</th><th>When</th><th></th></tr></thead>
              <tbody>
                <?php if (!empty($failureReport)): ?>
                  <?php foreach ($failureReport as $row): ?>
                    <?php $fd = $row['deployment']; $reason = $fd->failure_reason ?: $row['job_error']; ?>
                    <tr>
                      <td style="font-size:11px">DEP-<?= $fd->id ?></td>
                      <td><strong>v<?= Html::encode($fd->version) ?></strong></td>
                      <td><?= $fd->getEnvironmentBadge() ?></td>
                      <td style="font-size:11px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= Html::encode($reason ?: '') ?>">
                        <?= $reason ? Html::encode(mb_substr($reason, 0, 80)) . (mb_strlen($reason) > 80 ? '…' : '') : '<span class="text-muted">-</span>' ?>
                      </td>
                      <td style="font-size:11px;white-space:nowrap"><?= $fd->created_at ? date('d-m-Y', strtotime($fd->created_at)) : '-' ?></td>
                      <td><a href="<?= Url::to(['default/view', 'id' => $fd->id]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary" style="padding:2px 8px"><i class="fas fa-eye" title="View"></i></a></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="6" class="text-center text-muted" style="padding:20px"><i class="fas fa-check-circle text-success"></i> No failed deployments.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Version History -->
    <div class="col-12">
      <div class="pf-card">
        <div class="pf-card-header">Version History (Last 50)</div>
        <div class="pf-card-body p-0">
          <div class="pf-table-responsive">
            <table class="pf-table">
              <thead><tr><th>Version</th><th>Env</th><th>Status</th><th>Branch</th><th>Deployed By</th><th>Duration</th><th>When</th></tr></thead>
              <tbody>
                <?php if (!empty($versionHistory)): ?>
                  <?php foreach ($versionHistory as $d): ?>
                    <tr>
                      <td><a href="<?= Url::to(['default/view', 'id' => $d->id]) ?>" style="text-decoration:none;font-weight:500">v<?= Html::encode($d->version) ?></a></td>
                      <td><?= $d->getEnvironmentBadge() ?></td>
                      <td><?= $d->getStatusBadge() ?></td>
                      <td style="font-size:11px;font-family:monospace"><?= Html::encode($d->branch_name ?: '-') ?></td>
                      <td style="font-size:12px"><?= $d->deployedBy ? Html::encode($d->deployedBy->full_name) : '-' ?></td>
                      <td style="font-size:12px"><?= $d->getDuration() ?: '-' ?></td>
                      <td style="font-size:11px;white-space:nowrap"><?= $d->created_at ? date('d-m-Y', strtotime($d->created_at)) : '-' ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="7" class="text-center text-muted" style="padding:20px">No deployments yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
