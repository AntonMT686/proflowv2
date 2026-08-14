<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Test Runs';
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Test Runs',
      'subtitle' => 'Plan, execute and close test runs',
      'breadcrumbs' => [['label' => 'Test Runs']],
      'actionsHtml' => Html::a('<i class="fas fa-plus"></i> Create Run', ['default/run-create'], ['class' => 'btn btn-pf btn-pf-primary']),
  ]) ?>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= $dataProvider->totalCount ?></div><div class="stat-label">Total Runs</div></div>
    <div class="stat-card"><div class="stat-value text-warning"><?= \app\models\TestRun::find()->where(['project_id' => $project->id, 'status' => 'in_progress'])->count() ?></div><div class="stat-label">In Progress</div></div>
    <div class="stat-card"><div class="stat-value text-success"><?= \app\models\TestRun::find()->where(['project_id' => $project->id, 'status' => 'completed'])->count() ?></div><div class="stat-label">Completed</div></div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <div class="pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:40px">#</th>
              <th>Run ID</th>
              <th>Name</th>
              <th>Plan</th>
              <th>Type</th>
              <th>Environment</th>
              <th>Status</th>
              <th>Progress</th>
              <th>Pass Rate</th>
              <th style="width:80px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->getModels() as $i => $run): ?>
              <tr>
                <td><?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + $i + 1 ?></td>
                <td><strong><?= Html::encode($run->run_id) ?></strong></td>
                <td>
                  <a href="<?= Url::to(['default/run-view', 'id' => $run->id]) ?>" class="text-decoration-none fw-semibold"><?= Html::encode($run->name) ?></a>
                </td>
                <td><small><?= $run->plan ? Html::encode($run->plan->name) : '—' ?></small></td>
                <td><?= $run->getExecutionTypeBadge() ?></td>
                <td><small><?= Html::encode($run->environment ?: '—') ?></small></td>
                <td><?= $run->getStatusBadge() ?></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="pf-progress flex-grow-1" style="height:6px;min-width:60px">
                      <div class="pf-progress-bar bg-success" style="width:<?= $run->getExecutionProgress() ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $run->getExecutionProgress() ?>%</small>
                  </div>
                </td>
                <td><strong class="<?= $run->getPassRate() >= 80 ? 'text-success' : ($run->getPassRate() >= 50 ? 'text-warning' : 'text-danger') ?>"><?= $run->getPassRate() ?>%</strong></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-pf btn-pf-outline dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><?= Html::a('<i class="fas fa-eye"></i> View', ['default/run-view', 'id' => $run->id], ['class' => 'dropdown-item']) ?></li>
                      <li><?= Html::a('<i class="fas fa-edit"></i> Edit', ['default/run-edit', 'id' => $run->id], ['class' => 'dropdown-item']) ?></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><?= Html::a('<i class="fas fa-trash"></i> Delete', ['default/run-delete', 'id' => $run->id], ['class' => 'dropdown-item text-danger', 'data' => ['confirm' => 'Delete this test run?', 'method' => 'post']]) ?></li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($dataProvider->getModels())): ?>
              <tr><td colspan="10" class="text-center text-muted py-4">No test runs found.</td></tr>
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
