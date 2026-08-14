<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $configs app\models\DeploymentConfig[] */
/* @var $project app\models\Project */
/* @var $user app\models\User */

$this->title = 'Deployment Environments';
?>
<div class="testing-page">
  <?= $this->render('_header', [
      'title' => '<i class="fas fa-server" style="color:#C42828"></i> Environments',
      'subtitle' => Html::encode($project->name) . ' · deployment targets, tools and gates',
      'breadcrumbs' => [['label' => 'Environments']],
      'actionsHtml' => Html::a('<i class="fas fa-plus"></i> Add Environment', ['default/config-save'], ['class' => 'btn btn-pf btn-pf-primary']),
  ]) ?>

  <?php if (!empty($configs)): ?>
    <div class="pf-card">
      <div class="pf-card-body pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th>Environment</th>
              <th>Server URL</th>
              <th>Branch</th>
              <th>Tool</th>
              <th>Health Check</th>
              <th style="width:70px">Approval</th>
              <th style="width:70px">Test Gate</th>
              <th style="width:70px">Active</th>
              <th>Current Version</th>
              <th>Latest Status</th>
              <th style="width:100px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($configs as $c): ?>
              <?php $current = $c->getCurrentDeployment(); $latest = $c->getLatestDeployment(); ?>
              <tr class="<?= $c->is_active ? '' : 'text-muted' ?>">
                <td><?= $c->getEnvironmentBadge() ?></td>
                <td style="font-size:12px"><?= Html::encode($c->server_url) ?></td>
                <td><code style="font-size:11px"><?= Html::encode($c->branch_name ?: '-') ?></code></td>
                <td style="font-size:12px"><?= Html::encode($c->getToolLabel()) ?></td>
                <td style="font-size:11px"><?= $c->health_check_url ? Html::encode($c->health_check_url) : '-' ?></td>
                <td class="text-center">
                  <?php if ($c->requires_approval): ?>
                    <i class="fas fa-user-check" style="color:var(--pf-warning)" title="Requires approval"></i>
                  <?php else: ?>
                    <i class="fas fa-minus text-muted" title="No approval gate"></i>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <?php if ($c->require_testing_gate): ?>
                    <i class="fas fa-vial" style="color:var(--pf-primary)" title="Requires passing test run"></i>
                  <?php else: ?>
                    <i class="fas fa-minus text-muted" title="No testing gate"></i>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <?php if ($c->is_active): ?>
                    <i class="fas fa-check-circle text-success" title="Active"></i>
                  <?php else: ?>
                    <i class="fas fa-circle text-muted" title="Inactive"></i>
                  <?php endif; ?>
                </td>
                <td style="font-size:12px">
                  <?php if ($current): ?>
                    <a href="<?= Url::to(['default/view', 'id' => $current->id]) ?>" style="text-decoration:none;font-weight:600">v<?= Html::encode($current->version) ?></a>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($latest): ?>
                    <a href="<?= Url::to(['default/view', 'id' => $latest->id]) ?>" style="text-decoration:none"><?= $latest->getStatusBadge() ?></a>
                  <?php else: ?>
                    <span class="text-muted" style="font-size:12px">never deployed</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= Url::to(['default/config-save', 'id' => $c->id]) ?>" class="btn btn-pf btn-pf-sm btn-pf-outline" title="Edit"><i class="fas fa-edit"></i></a>
                    <button type="button" class="btn btn-pf btn-pf-sm btn-pf-danger" title="Delete" onclick="deleteConfig(<?= $c->id ?>, this)"><i class="fas fa-trash"></i></button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php else: ?>
    <div class="pf-card">
      <div class="empty-state">
        <i class="fas fa-server"></i>
        <p>No environments configured yet.</p>
        <a href="<?= Url::to(['default/config-save']) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-plus"></i> Add Environment</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
function deleteConfig(id, btn) {
  if (!confirm('Delete this environment configuration? This cannot be undone.')) return;
  fetch('<?= Url::to(['default/config-delete']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({id: id})
  }).then(r => r.json()).then(d => {
    if (d.success) {
      btn.closest('tr').remove();
    } else {
      alert(d.error || 'Could not delete the configuration.');
    }
  }).catch(() => alert('Could not delete the configuration.'));
}
</script>
