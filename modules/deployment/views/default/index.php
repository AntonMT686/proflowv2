<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $project app\models\Project */
/* @var $user app\models\User */
/* @var $stats array */
/* @var $configs app\models\DeploymentConfig[] */
/* @var $recentDeployments app\models\Deployment[] */
/* @var $pendingApprovals app\models\Deployment[] */

$this->title = 'Deployments';
?>
<div class="testing-page">
  <?= $this->render('_header', [
      'title' => '<i class="fas fa-rocket" style="color:#C42828"></i> Deployments',
      'subtitle' => Html::encode($project->name) . ' · guided release workflow',
      'breadcrumbs' => [],
      'actionsHtml' =>
          Html::a('<i class="fas fa-server"></i> Environments', ['default/config-index'], ['class' => 'btn btn-pf btn-pf-outline'])
          . Html::a('<i class="fas fa-chart-bar"></i> Report', ['default/report'], ['class' => 'btn btn-pf btn-pf-outline'])
          . Html::a('<i class="fas fa-plus"></i> New Deployment', ['default/create'], ['class' => 'btn btn-pf btn-pf-primary']),
  ]) ?>

  <div class="stats-grid mb-3">
    <div class="stat-card"><div class="stat-value"><?= (int)$stats['total'] ?></div><div class="stat-label">Total</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#198754"><?= (int)$stats['deployed'] ?></div><div class="stat-label">Deployed</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#dc3545"><?= (int)$stats['failed'] ?></div><div class="stat-label">Failed</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#0d6efd"><?= (int)$stats['deploying'] ?></div><div class="stat-label">Deploying</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#854F0B"><?= (int)$stats['awaiting_approval'] ?></div><div class="stat-label">Awaiting Approval</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#c98f00"><?= (int)$stats['rolled_back'] ?></div><div class="stat-label">Rolled Back</div></div>
  </div>

  <!-- Environment cards -->
  <?php if (!empty($configs)): ?>
    <div class="pf-card mb-3">
      <div class="pf-card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-server me-1"></i> Environments</span>
        <?= Html::a('<i class="fas fa-cog"></i> Manage', ['default/config-index'], ['class' => 'btn btn-pf btn-pf-sm btn-pf-outline']) ?>
      </div>
      <div class="pf-card-body">
        <div class="row g-3">
          <?php foreach ($configs as $c): ?>
            <?php $current = $c->getCurrentDeployment(); $latest = $c->getLatestDeployment(); ?>
            <div class="col-md-6 col-lg-3">
              <div class="pf-card h-100 mb-0">
                <div class="pf-card-body" style="font-size:13px">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <?= $c->getEnvironmentBadge() ?>
                    <small class="text-muted"><?= Html::encode($c->getToolLabel()) ?></small>
                  </div>
                  <div class="mb-1 text-muted" style="font-size:11px"><?= Html::encode($c->server_url) ?></div>
                  <div class="mb-1">
                    <span class="text-muted">Current:</span>
                    <?php if ($current): ?>
                      <a href="<?= Url::to(['default/view', 'id' => $current->id]) ?>" style="text-decoration:none;font-weight:600">v<?= Html::encode($current->version) ?></a>
                      <small class="text-muted">· <?= $current->deployed_at ? date('d M Y', strtotime($current->deployed_at)) : date('d M Y', strtotime($current->created_at)) ?></small>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </div>
                  <div class="mb-2">
                    <span class="text-muted">Latest:</span>
                    <?php if ($latest): ?>
                      <a href="<?= Url::to(['default/view', 'id' => $latest->id]) ?>" style="text-decoration:none">v<?= Html::encode($latest->version) ?></a>
                      <?= $latest->getStatusBadge() ?>
                    <?php else: ?>
                      <span class="text-muted">never deployed</span>
                    <?php endif; ?>
                  </div>
                  <a href="<?= Url::to(['default/create', 'config_id' => $c->id]) ?>" class="btn btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-rocket"></i> Deploy</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="pf-card mb-3">
      <div class="empty-state py-4">
        <i class="fas fa-server"></i>
        <p class="mb-2">No active environments configured yet.</p>
        <?= Html::a('<i class="fas fa-plus"></i> Add Environment', ['default/config-save'], ['class' => 'btn btn-pf btn-pf-primary btn-pf-sm']) ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Pending approvals (managers) -->
  <?php if (!empty($pendingApprovals)): ?>
    <div class="pf-card mb-3">
      <div class="pf-card-header"><i class="fas fa-user-clock me-1"></i> Pending Approvals (<?= count($pendingApprovals) ?>)</div>
      <div class="pf-card-body pf-table-responsive">
        <table class="pf-table">
          <thead><tr><th>ID</th><th>Version</th><th>Environment</th><th>Requested By</th><th>Requested</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($pendingApprovals as $d): ?>
              <tr>
                <td style="font-size:11px">DEP-<?= $d->id ?></td>
                <td><strong>v<?= Html::encode($d->version) ?></strong></td>
                <td><?= $d->getEnvironmentBadge() ?></td>
                <td style="font-size:12px"><?= $d->requestedBy ? Html::encode($d->requestedBy->full_name) : '-' ?></td>
                <td style="font-size:11px;white-space:nowrap"><?= $d->created_at ? date('d-m-Y H:i', strtotime($d->created_at)) : '-' ?></td>
                <td><a href="<?= Url::to(['default/view', 'id' => $d->id]) ?>" class="btn btn-pf btn-pf-warning btn-pf-sm"><i class="fas fa-user-check"></i> Review</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <!-- Recent deployments -->
  <?php if (!empty($recentDeployments)): ?>
    <div class="pf-card">
      <div class="pf-card-header"><i class="fas fa-history me-1"></i> Recent Deployments</div>
      <div class="pf-card-body pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:70px">ID</th>
              <th>Version</th>
              <th style="width:110px">Environment</th>
              <th style="width:130px">Status</th>
              <th>Requested By</th>
              <th style="width:90px">Duration</th>
              <th style="width:110px">Created</th>
              <th style="width:60px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentDeployments as $d): ?>
              <tr class="<?= $d->status === 'failed' ? 'table-danger' : ($d->status === 'deployed' ? 'table-success' : '') ?>">
                <td style="font-size:11px">DEP-<?= $d->id ?></td>
                <td><strong>v<?= Html::encode($d->version) ?></strong></td>
                <td><?= $d->getEnvironmentBadge() ?></td>
                <td><?= $d->getStatusBadge() ?></td>
                <td style="font-size:12px"><?= $d->requestedBy ? Html::encode($d->requestedBy->full_name) : '-' ?></td>
                <td style="font-size:12px"><?= $d->getDuration() ?: '-' ?></td>
                <td style="font-size:11px;white-space:nowrap"><?= $d->created_at ? date('d-m-Y H:i', strtotime($d->created_at)) : '-' ?></td>
                <td><a href="<?= Url::to(['default/view', 'id' => $d->id]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary" style="padding:2px 8px"><i class="fas fa-eye" title="View"></i></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php else: ?>
    <div class="pf-card">
      <div class="empty-state">
        <i class="fas fa-rocket"></i>
        <p>No deployments yet.</p>
        <a href="<?= Url::to(['default/create']) ?>" class="btn-pf btn-pf-primary btn-pf-sm">Create Deployment</a>
      </div>
    </div>
  <?php endif; ?>
</div>
