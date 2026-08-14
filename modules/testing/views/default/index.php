<?php
use app\models\TestCase;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

$this->title = 'Test Cases';

$statuses = ['draft' => 'Draft', 'under_review' => 'Under Review', 'changes_requested' => 'Changes Requested', 'approved' => 'Approved', 'active' => 'Active', 'deprecated' => 'Deprecated'];
$types    = ['unit' => 'Unit', 'integration' => 'Integration', 'functional' => 'Functional', 'regression' => 'Regression', 'performance' => 'Performance', 'security' => 'Security', 'uat' => 'UAT'];

$total      = $dataProvider->totalCount;
$draft      = TestCase::find()->where(['project_id' => $project->id, 'status' => 'draft'])->count();
$approved   = TestCase::find()->where(['project_id' => $project->id, 'status' => 'approved'])->count();
$active     = TestCase::find()->where(['project_id' => $project->id, 'status' => 'active'])->count();
$deprecated = TestCase::find()->where(['project_id' => $project->id, 'status' => 'deprecated'])->count();

$headerActions =
    Html::a('<i class="fas fa-plus"></i> Create Test Case', ['default/create'], ['class' => 'btn btn-pf btn-pf-primary']) .
    Html::a('<i class="fas fa-check-double"></i> Review', ['default/review'], ['class' => 'btn btn-pf btn-pf-outline']);
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Test Cases',
      'subtitle' => 'Create, review and manage test cases',
      'breadcrumbs' => [['label' => 'Test Cases']],
      'actionsHtml' => $headerActions,
  ]) ?>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= $total ?></div><div class="stat-label">Total Cases</div></div>
    <div class="stat-card"><div class="stat-value"><?= $draft ?></div><div class="stat-label">Draft</div></div>
    <div class="stat-card"><div class="stat-value text-success"><?= $approved ?></div><div class="stat-label">Approved</div></div>
    <div class="stat-card"><div class="stat-value text-primary"><?= $active ?></div><div class="stat-label">Active</div></div>
    <div class="stat-card"><div class="stat-value text-warning"><?= $deprecated ?></div><div class="stat-label">Deprecated</div></div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <form method="get" action="<?= Url::to(['default/test-cases']) ?>" class="d-flex gap-2 align-items-center flex-wrap">
          <input type="text" name="search" class="pf-input" style="width:180px" placeholder="Search..." value="<?= Html::encode(Yii::$app->request->get('search', '')) ?>">
          <select name="status" class="pf-select" style="width:170px" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach ($statuses as $k => $v): ?>
              <option value="<?= $k ?>" <?= Yii::$app->request->get('status') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
          <select name="tc_type" class="pf-select" style="width:160px" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach ($types as $k => $v): ?>
              <option value="<?= $k ?>" <?= Yii::$app->request->get('tc_type') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <span class="text-muted small"><?= $dataProvider->totalCount ?> test case(s)</span>
      </div>

      <div class="pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:40px">#</th>
              <th><?= $dataProvider->sort->link('tc_id') ?></th>
              <th><?= $dataProvider->sort->link('title') ?></th>
              <th><?= $dataProvider->sort->link('tc_type', ['label' => 'Type']) ?></th>
              <th><?= $dataProvider->sort->link('priority') ?></th>
              <th>Requirement</th>
              <th>Steps</th>
              <th>Last Result</th>
              <th><?= $dataProvider->sort->link('status') ?></th>
              <th style="width:100px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->getModels() as $i => $tc): ?>
              <tr>
                <td><?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + $i + 1 ?></td>
                <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                <td>
                  <a href="<?= Url::to(['default/view', 'id' => $tc->id]) ?>" class="text-decoration-none fw-semibold"><?= Html::encode($tc->title) ?></a>
                  <?php if ($tc->description): ?>
                    <br><small class="text-muted"><?= mb_substr(Html::encode($tc->description), 0, 80) ?><?= mb_strlen($tc->description) > 80 ? '...' : '' ?></small>
                  <?php endif; ?>
                </td>
                <td><span class="badge bg-secondary"><?= $tc->getTypeLabel() ?></span></td>
                <td><?= $tc->getPriorityBadge() ?></td>
                <td>
                  <?php if ($tc->requirement): ?>
                    <a href="<?= Url::to(['/requirement/default/view', 'id' => $tc->requirement->id]) ?>" class="text-decoration-none small"><?= Html::encode($tc->requirement->req_id) ?></a>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td><span class="badge bg-info"><?= $tc->getStepCount() ?></span></td>
                <td><?= $tc->getLastResult() ?></td>
                <td><?= $tc->getStatusBadge() ?></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-pf btn-pf-outline dropdown-toggle" data-bs-toggle="dropdown" title="Actions"><i class="fas fa-ellipsis-v"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><?= Html::a('<i class="fas fa-eye"></i> View', ['default/view', 'id' => $tc->id], ['class' => 'dropdown-item']) ?></li>
                      <?php if (in_array($tc->status, ['draft', 'changes_requested'])): ?>
                        <li><?= Html::a('<i class="fas fa-edit"></i> Edit', ['default/create', 'id' => $tc->id], ['class' => 'dropdown-item']) ?></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                          <form method="post" action="<?= Url::to(['default/delete', 'id' => $tc->id]) ?>" onsubmit="return confirm('Delete this test case? This cannot be undone.');">
                            <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                            <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash"></i> Delete</button>
                          </form>
                        </li>
                      <?php endif; ?>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($dataProvider->getModels())): ?>
              <tr>
                <td colspan="10">
                  <div class="empty-state py-4">
                    <i class="fas fa-file-alt"></i>
                    <p class="mb-2">No test cases found.</p>
                    <?= Html::a('<i class="fas fa-plus"></i> Create Test Case', ['default/create'], ['class' => 'btn btn-pf btn-pf-primary btn-pf-sm']) ?>
                  </div>
                </td>
              </tr>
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
