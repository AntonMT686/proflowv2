<?php
use yii\helpers\Html;

$actionIcons = [
    'create' => ['icon' => 'fa-plus-circle', 'color' => 'var(--pf-success)'],
    'update' => ['icon' => 'fa-edit', 'color' => 'var(--pf-primary)'],
    'delete' => ['icon' => 'fa-trash', 'color' => 'var(--pf-danger)'],
    'login'  => ['icon' => 'fa-sign-in-alt', 'color' => 'var(--pf-info)'],
    'approve' => ['icon' => 'fa-check-circle', 'color' => 'var(--pf-success)'],
    'reject' => ['icon' => 'fa-times-circle', 'color' => 'var(--pf-danger)'],
    'comment' => ['icon' => 'fa-comment', 'color' => 'var(--pf-warning)'],
    'upload' => ['icon' => 'fa-upload', 'color' => 'var(--pf-primary)'],
    'status_change' => ['icon' => 'fa-exchange-alt', 'color' => 'var(--pf-warning)'],
];
?>

<?php foreach ($groupedByDate as $date => $dayLogs): ?>
<div style="margin-bottom:28px">
  <div style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:12px;text-transform:uppercase;letter-spacing:0.05em">
    <?= Yii::$app->formatter->asDate($date, 'long') ?>
  </div>
  <?php foreach ($dayLogs as $l):
    $act = $actionIcons[$l['action']] ?? ['icon' => 'fa-circle', 'color' => 'var(--text-muted)'];
    $moduleLabel = $l['module'] ? ucfirst($l['module']) : 'System';
  ?>
  <div class="pf-card mb-2" style="border-left:3px solid <?= $act['color'] ?>">
    <div class="pf-card-body" style="padding:12px 16px">
      <div class="d-flex align-items-start gap-3">
        <div style="width:32px;height:32px;border-radius:50%;background:<?= $act['color'] ?>15;display:flex;align-items:center;justify-content:center;flex-shrink:0">
          <i class="fas <?= $act['icon'] ?>" style="font-size:13px;color:<?= $act['color'] ?>"></i>
        </div>
        <div class="flex-grow-1">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-600" style="font-size:13px">
              <?php if ($l['full_name']): ?>
              <?= Html::encode($l['full_name']) ?>
              <?php else: ?>
              <span class="text-muted">System</span>
              <?php endif; ?>
            </span>
            <span class="badge bg-<?= $l['action'] === 'create' ? 'success' : ($l['action'] === 'delete' ? 'danger' : ($l['action'] === 'update' ? 'primary' : 'secondary')) ?>" style="font-size:10px">
              <?= ucfirst($l['action']) ?>
            </span>
            <?php if ($l['module']): ?>
            <span style="font-size:11px;color:var(--text-muted)">in <?= Html::encode(ucfirst($l['module'])) ?></span>
            <?php endif; ?>
          </div>
          <div style="font-size:12px;color:var(--text-muted);margin-top:2px">
            <?= Html::encode($l['description']) ?>
          </div>
          <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
            <i class="far fa-clock me-1"></i><?= Yii::$app->formatter->asRelativeTime($l['created_at']) ?>
            <?php if ($l['ip_address']): ?>
            &middot; <i class="fas fa-network-wired me-1"></i><?= Html::encode($l['ip_address']) ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>

<?php if ($hasMore): ?>
<div class="scroll-sentinel"></div>
<?php endif; ?>
