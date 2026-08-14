<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Test Plans';
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Test Plans',
      'subtitle' => 'Define testing strategy, scope and criteria',
      'breadcrumbs' => [['label' => 'Test Plans']],
      'actionsHtml' => Html::a('<i class="fas fa-plus"></i> Create Plan', ['default/plan-create'], ['class' => 'btn btn-pf btn-pf-primary']),
  ]) ?>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= $dataProvider->totalCount ?></div><div class="stat-label">Total Plans</div></div>
    <div class="stat-card"><div class="stat-value text-success"><?= \app\models\TestPlan::find()->where(['project_id' => $project->id, 'status' => 'active'])->count() ?></div><div class="stat-label">Active</div></div>
    <div class="stat-card"><div class="stat-value text-primary"><?= \app\models\TestPlan::find()->where(['project_id' => $project->id, 'status' => 'completed'])->count() ?></div><div class="stat-label">Completed</div></div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <div class="pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:40px">#</th>
              <th>Plan ID</th>
              <th>Name</th>
              <th>Version</th>
              <th>Suites</th>
              <th>Runs</th>
              <th>Owner</th>
              <th>Status</th>
              <th>Created</th>
              <th style="width:80px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->getModels() as $i => $plan): ?>
              <tr>
                <td><?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + $i + 1 ?></td>
                <td><strong><?= Html::encode($plan->getPlanId()) ?></strong></td>
                <td>
                  <a href="<?= Url::to(['default/plan-view', 'id' => $plan->id]) ?>" class="text-decoration-none fw-semibold"><?= Html::encode($plan->name) ?></a>
                  <?php if ($plan->description): ?>
                    <br><small class="text-muted"><?= mb_substr(Html::encode($plan->description), 0, 60) ?>...</small>
                  <?php endif; ?>
                </td>
                <td><span class="badge bg-secondary"><?= Html::encode($plan->version) ?></span></td>
                <td><span class="badge bg-info"><?= $plan->getSuites()->count() ?></span></td>
                <td><span class="badge bg-info"><?= $plan->getRuns()->count() ?></span></td>
                <td><small><?= $plan->owner ? Html::encode($plan->owner->full_name) : '—' ?></small></td>
                <td><?= $plan->getStatusBadge() ?></td>
                <td><small><?= $plan->created_at ? date('d M Y', strtotime($plan->created_at)) : '—' ?></small></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-pf btn-pf-outline dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><?= Html::a('<i class="fas fa-eye"></i> View', ['default/plan-view', 'id' => $plan->id], ['class' => 'dropdown-item']) ?></li>
                      <li><?= Html::a('<i class="fas fa-edit"></i> Edit', ['default/plan-edit', 'id' => $plan->id], ['class' => 'dropdown-item']) ?></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><?= Html::a('<i class="fas fa-trash"></i> Delete', ['default/plan-delete', 'id' => $plan->id], ['class' => 'dropdown-item text-danger', 'data' => ['confirm' => 'Delete this test plan?', 'method' => 'post']]) ?></li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($dataProvider->getModels())): ?>
              <tr><td colspan="10" class="text-center text-muted py-4">No test plans found.</td></tr>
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
