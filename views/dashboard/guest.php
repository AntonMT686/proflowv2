<?php
/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var array $projects */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Guest Dashboard';
$this->params['breadcrumbs'] = [['label' => 'Dashboard']];
?>
<div class="dashboard-guest">
  <div class="page-header">
    <div>
      <h4 class="mb-1">Welcome, <?= Html::encode($user->full_name) ?></h4>
      <p class="text-muted mb-0">You have guest-level access. Request access to a project to get started.</p>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-header">Available Projects</div>
    <div class="pf-card-body">
      <?php if (empty($projects)): ?>
        <div class="empty-state">
          <i class="fas fa-folder-open"></i>
          <p>No projects available at this time.</p>
        </div>
      <?php else: ?>
      <div class="d-flex gap-3 flex-wrap">
        <?php foreach ($projects as $p): ?>
        <div class="pf-card" style="flex:1;min-width:220px">
          <div class="pf-card-body">
            <div style="font-size:14px;font-weight:600;margin-bottom:4px"><?= Html::encode($p->name) ?></div>
            <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px"><?= Html::encode($p->code) ?></div>
            <a href="<?= Url::to(['site/request-access', 'project_id' => $p->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm">
              <i class="fas fa-key"></i>Request Access
            </a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
