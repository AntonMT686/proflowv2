<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Defects';

$statuses = ['open' => 'Open', 'in_progress' => 'In Progress', 'fixed' => 'Fixed', 'verified' => 'Verified', 'closed' => 'Closed', 'rejected' => 'Rejected', 'deferred' => 'Deferred'];
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Defects',
      'subtitle' => 'Track defects from discovery to closure',
      'breadcrumbs' => [['label' => 'Defects']],
      'actionsHtml' => Html::a('<i class="fas fa-plus"></i> Log Defect', ['default/create-defect'], ['class' => 'btn btn-pf btn-pf-primary']),
  ]) ?>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= array_sum($stats) ?></div><div class="stat-label">Total Defects</div></div>
    <div class="stat-card"><div class="stat-value text-danger"><?= $stats['open'] ?></div><div class="stat-label">Open</div></div>
    <div class="stat-card"><div class="stat-value text-info"><?= $stats['in_progress'] ?></div><div class="stat-label">In Progress</div></div>
    <div class="stat-card"><div class="stat-value text-primary"><?= $stats['fixed'] ?></div><div class="stat-label">Fixed</div></div>
    <div class="stat-card"><div class="stat-value text-success"><?= $stats['closed'] ?></div><div class="stat-label">Closed</div></div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <form method="get" class="d-flex gap-2 align-items-center">
          <input type="hidden" name="r" value="testing/default/defects">
          <select name="status" class="pf-select" style="width:180px" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach ($statuses as $k => $v): ?>
              <option value="<?= $k ?>" <?= Yii::$app->request->get('status') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <span class="text-muted small"><?= $dataProvider->totalCount ?> defect(s)</span>
      </div>

      <div class="pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:40px">#</th>
              <th>Defect ID</th>
              <th>Title</th>
              <th>Severity</th>
              <th>Priority</th>
              <th>Type</th>
              <th>TC</th>
              <th>Status</th>
              <th>Assigned To</th>
              <th>Created</th>
              <th style="width:60px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->getModels() as $i => $def): ?>
              <tr>
                <td><?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + $i + 1 ?></td>
                <td><strong><?= Html::encode($def->defect_id) ?></strong></td>
                <td>
                  <span class="fw-semibold"><?= Html::encode($def->title) ?></span>
                  <?php if ($def->description): ?>
                    <br><small class="text-muted"><?= mb_substr(Html::encode($def->description), 0, 60) ?><?= mb_strlen($def->description) > 60 ? '...' : '' ?></small>
                  <?php endif; ?>
                </td>
                <td><?= $def->getSeverityBadge() ?></td>
                <td><?= $def->getPriorityBadge() ?></td>
                <td><span class="badge bg-secondary"><?= ucfirst($def->defect_type ?: 'functional') ?></span></td>
                <td><small><?= $def->tc ? Html::encode($def->tc->tc_id) : '—' ?></small></td>
                <td><?= $def->getStatusBadge() ?></td>
                <td><small><?= $def->assignedTo ? Html::encode($def->assignedTo->full_name) : '—' ?></small></td>
                <td><small><?= $def->created_at ? date('d M Y', strtotime($def->created_at)) : '—' ?></small></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-pf btn-pf-outline dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><?= Html::a('<i class="fas fa-eye"></i> View', ['default/view-defect', 'id' => $def->id], ['class' => 'dropdown-item']) ?></li>
                      <li><?= Html::a('<i class="fas fa-edit"></i> Edit', ['default/update-defect', 'id' => $def->id], ['class' => 'dropdown-item']) ?></li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($dataProvider->getModels())): ?>
              <tr><td colspan="11" class="text-center text-muted py-4">No defects found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($dataProvider->pagination->pageCount > 1): ?>
        <div class="mt-3">
          <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination pagination-sm mb-0']]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
