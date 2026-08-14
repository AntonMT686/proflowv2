<?php
use yii\helpers\Html;
use yii\helpers\Url;
use app\models\UserManual;

$this->title = 'User Manuals';
$this->params['breadcrumbs'][] = ['label' => 'Dashboard', 'url' => ['dashboard/index']];
$this->params['breadcrumbs'][] = 'User Manuals';

$moduleOptions = UserManual::getModuleOptions();
$currentModule = Yii::$app->request->get('module');

$grouped = [];
foreach ($manuals as $m) {
    $grouped[$m->module][] = $m;
}
?>
<div class="manual-page">
  <div class="page-header">
    <div>
      <h4 class="mb-1">User Manuals</h4>
      <p class="text-muted mb-0">
        <?php if ($project): ?>
        Documentation for <?= Html::encode($project->name) ?>
        <?php else: ?>
        Browse available documentation
        <?php endif; ?>
      </p>
    </div>
  </div>

  <div class="d-flex gap-2 flex-wrap mb-3">
    <a href="<?= Url::to(['manual']) ?>" class="btn-pf btn-pf-sm <?= !$currentModule ? 'btn-pf-primary' : 'btn-pf-secondary' ?>">
      All
    </a>
    <?php foreach ($moduleOptions as $val => $label): ?>
    <?php $count = count(array_filter($manuals, fn($m) => $m->module === $val)); ?>
    <?php if ($count === 0) continue; ?>
    <a href="<?= Url::to(['manual', 'module' => $val]) ?>" class="btn-pf btn-pf-sm <?= $currentModule === $val ? 'btn-pf-primary' : 'btn-pf-secondary' ?>">
      <?= $label ?> (<?= $count ?>)
    </a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($manuals)): ?>
  <div class="empty-state">
    <i class="fas fa-book-open"></i>
    <p>No user manuals available for this project.</p>
  </div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($manuals as $m): ?>
    <div class="col-md-6 col-lg-4">
      <div class="pf-card h-100">
        <div class="pf-card-body">
          <div class="d-flex align-items-start gap-3">
            <div style="width:48px;height:48px;border-radius:var(--radius-md);background:<?= $m->getFileColor() ?>15;display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="<?= $m->getFileIcon() ?>" style="font-size:22px;color:<?= $m->getFileColor() ?>"></i>
            </div>
            <div class="flex-grow-1" style="min-width:0">
              <div class="fw-600" style="font-size:14px"><?= Html::encode($m->title) ?></div>
              <div style="font-size:11px;color:var(--text-muted);margin:2px 0 6px">
                <span class="badge bg-secondary"><?= $m->getModuleLabel() ?></span>
                <span class="badge bg-light text-dark ms-1">v<?= Html::encode($m->version) ?></span>
                <span class="ms-1"><?= $m->getFileSizeFormatted() ?></span>
              </div>
              <?php if ($m->description): ?>
              <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
                <?= Html::encode($m->description) ?>
              </div>
              <?php endif; ?>
              <div style="font-size:11px;color:var(--text-muted)">
                <i class="far fa-calendar-alt"></i> <?= Yii::$app->formatter->asDate($m->created_at) ?>
                <?php if ($m->uploadedBy): ?>
                &middot; <?= Html::encode($m->uploadedBy->full_name) ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="mt-3 pt-2 border-top">
            <?php if ($m->allow_download): ?>
            <a href="<?= Url::to(['admin/user-manual/download', 'id' => $m->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm" target="_blank">
              <i class="fas fa-download"></i> Download
            </a>
            <?php else: ?>
            <button class="btn-pf btn-pf-secondary btn-pf-sm" disabled title="Download restricted by admin">
              <i class="fas fa-ban"></i> Restricted
            </button>
            <?php endif; ?>
            <span style="font-size:11px;color:var(--text-muted);margin-left:8px"><?= Html::encode($m->file_name) ?></span>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
