<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;
$this->title = $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Maintenance', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->title;

$typeLabels = ['bug_fix' => 'Bug Fix', 'update' => 'Update', 'performance' => 'Performance', 'adaptation' => 'Adaptation'];
$typeIcons = ['bug_fix' => 'fa-bug', 'update' => 'fa-sync', 'performance' => 'fa-tachometer-alt', 'adaptation' => 'fa-arrows-alt'];
$severityColors = ['minor' => '#6c757d', 'major' => '#fd7e14', 'critical' => '#dc3545', 'blocker' => '#dc3545'];
$statusColors = [
    'reported' => '#6c757d', 'under_investigation' => '#0d6efd',
    'in_progress' => '#ffc107', 'testing' => '#0dcaf0',
    'resolved' => '#198754', 'verified' => '#0d6efd', 'closed' => '#6c757d',
];
$statusTransitions = [
    'reported' => ['under_investigation' => 'Start Investigation'],
    'under_investigation' => ['in_progress' => 'Start Fixing'],
    'in_progress' => ['testing' => 'Ready for Testing'],
    'testing' => ['resolved' => 'Resolve'],
    'resolved' => ['verified' => 'Verify'],
    'verified' => ['closed' => 'Close'],
];
?>
<div class="report-page">
  <div class="page-header">
    <div>
      <div style="display:flex;align-items:center;gap:10px">
        <i class="fas <?= $typeIcons[$model->maintenance_type] ?? 'fa-tools' ?>" style="font-size:20px;color:#1A7A8A"></i>
        <div>
          <h4 class="page-title mb-0">#<?= $model->id ?> <?= Html::encode($model->title) ?></h4>
          <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
        </div>
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['report']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="Report"><i class="fas fa-chart-bar"></i></a>
      <?php if ($model->status !== 'closed'): ?>
      <a href="<?= Url::to(['update', 'id' => $model->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-edit"></i> Edit</a>
      <?php endif; ?>
      <?php if (Yii::$app->user->identity->isManagerOrAbove()): ?>
      <a href="<?= Url::to(['delete', 'id' => $model->id]) ?>" class="btn-pf btn-pf-danger btn-pf-sm" data-confirm="Delete this record?" data-method="post" title="Delete"><i class="fas fa-trash"></i></a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Status workflow buttons -->
  <?php if (isset($statusTransitions[$model->status])): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-body" style="display:flex;gap:8px;align-items:center">
      <span style="font-size:12px;font-weight:500;color:var(--text-muted);margin-right:8px">Next Step:</span>
      <?php foreach ($statusTransitions[$model->status] as $nextStatus => $btnLabel):
        if ($nextStatus === 'resolved'): ?>
        <a href="<?= Url::to(['resolve', 'id' => $model->id]) ?>" class="btn-pf btn-pf-success btn-pf-sm">
          <i class="fas fa-check"></i> <?= $btnLabel ?>
        </a>
        <?php else: ?>
        <form method="post" action="<?= Url::to(['update-status', 'id' => $model->id]) ?>" style="display:inline">
          <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
          <input type="hidden" name="status" value="<?= $nextStatus ?>">
          <button type="submit" class="btn-pf btn-pf-<?= $nextStatus === 'verified' ? 'info' : ($nextStatus === 'closed' ? 'secondary' : 'primary') ?> btn-pf-sm">
            <i class="fas fa-arrow-right"></i> <?= $btnLabel ?>
          </button>
        </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Description</div>
        <div class="pf-card-body">
          <?= $model->description ? nl2br(Html::encode($model->description)) : '<p class="text-muted" style="font-size:13px">No description provided.</p>' ?>
        </div>
      </div>

      <?php if ($model->root_cause || $model->resolution): ?>
      <div class="pf-card mb-3">
        <div class="pf-card-header">Resolution Details</div>
        <div class="pf-card-body">
          <?php if ($model->root_cause): ?>
          <div class="mb-2">
            <strong style="font-size:12px">Root Cause:</strong>
            <p style="font-size:13px;margin-top:4px"><?= nl2br(Html::encode($model->root_cause)) ?></p>
          </div>
          <?php endif; ?>
          <?php if ($model->resolution): ?>
          <div>
            <strong style="font-size:12px">Resolution:</strong>
            <p style="font-size:13px;margin-top:4px"><?= nl2br(Html::encode($model->resolution)) ?></p>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body" style="font-size:13px">
          <?= DetailView::widget([
            'model' => $model,
            'options' => ['class' => 'table table-borderless', 'style' => 'margin:0;font-size:13px'],
            'template' => '<tr><th style="width:40%;padding:4px 0;color:var(--text-muted);font-weight:400">{label}</th><td style="padding:4px 0">{value}</td></tr>',
            'attributes' => [
              [
                'label' => 'Type',
                'value' => '<span class="badge" style="background:#1A7A8A;font-size:10px"><i class="fas ' . ($typeIcons[$model->maintenance_type] ?? 'fa-tools') . '"></i> ' . ($typeLabels[$model->maintenance_type] ?? $model->maintenance_type) . '</span>',
                'format' => 'raw',
              ],
              [
                'label' => 'Severity',
                'value' => '<span style="color:' . ($severityColors[$model->severity] ?? '#6c757d') . ';font-weight:500">' . ucfirst($model->severity) . '</span>',
                'format' => 'raw',
              ],
              [
                'label' => 'Priority',
                'value' => $model->getPriorityBadge(),
                'format' => 'raw',
              ],
              [
                'label' => 'Status',
                'value' => '<span class="badge" style="background:' . ($statusColors[$model->status] ?? '#6c757d') . ';font-size:10px">' . ucwords(str_replace('_', ' ', $model->status)) . '</span>',
                'format' => 'raw',
              ],
              [
                'label' => 'Affected Module',
                'value' => $model->affected_module ? Html::encode($model->affected_module) : '<span class="text-muted">-</span>',
                'format' => 'raw',
              ],
              [
                'label' => 'Reported By',
                'value' => $model->reportedBy ? Html::encode($model->reportedBy->full_name) : '<span class="text-muted">-</span>',
                'format' => 'raw',
              ],
              [
                'label' => 'Assigned To',
                'value' => $model->assignedTo ? Html::encode($model->assignedTo->full_name) : '<span class="text-muted">Unassigned</span>',
                'format' => 'raw',
              ],
              [
                'label' => 'Created',
                'value' => $model->created_at ? date('d-m-Y H:i', strtotime($model->created_at)) : '-',
              ],
              [
                'label' => 'Resolution Date',
                'value' => $model->resolution_date ? date('d-m-Y', strtotime($model->resolution_date)) : '-',
              ],
              [
                'label' => 'Verified Date',
                'value' => $model->verified_date ? date('d-m-Y', strtotime($model->verified_date)) : '-',
              ],
            ],
          ]) ?>
        </div>
      </div>

      <?php if ($model->task): ?>
      <div class="pf-card mb-3">
        <div class="pf-card-header">Linked Task</div>
        <div class="pf-card-body" style="font-size:13px">
          <a href="<?= Url::to(['/task/view', 'id' => $model->task->id]) ?>" style="text-decoration:none;font-weight:500">
            <i class="fas fa-tasks" style="color:#0f6e56"></i> <?= Html::encode($model->task->title) ?>
          </a>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($model->related_entity_type): ?>
      <div class="pf-card mb-3">
        <div class="pf-card-header">Related Entity</div>
        <div class="pf-card-body" style="font-size:13px">
          <strong><?= Html::encode(ucfirst($model->related_entity_type)) ?>:</strong>
          <span>#<?= $model->related_entity_id ?></span>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
