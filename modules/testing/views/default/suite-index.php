<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Test Suites';
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Test Suites',
      'subtitle' => 'Organize test cases into logical groups',
      'breadcrumbs' => [['label' => 'Test Suites']],
      'actionsHtml' => Html::a('<i class="fas fa-plus"></i> Create Suite', ['default/suite-create'], ['class' => 'btn btn-pf btn-pf-primary']),
  ]) ?>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= $dataProvider->totalCount ?></div><div class="stat-label">Total Suites</div></div>
    <?php foreach (\app\models\TestSuite::getSuiteTypeOptions() as $key => $label): ?>
      <?php $count = \app\models\TestSuite::find()->where(['project_id' => $project->id, 'suite_type' => $key])->count(); ?>
      <?php if ($count > 0): ?>
        <div class="stat-card"><div class="stat-value"><?= $count ?></div><div class="stat-label"><?= $label ?></div></div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <div class="pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:40px">#</th>
              <th>Suite ID</th>
              <th>Name</th>
              <th>Type</th>
              <th>Test Cases</th>
              <th>Parent</th>
              <th>Created</th>
              <th style="width:80px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->getModels() as $i => $suite): ?>
              <tr>
                <td><?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + $i + 1 ?></td>
                <td><strong><?= Html::encode($suite->suite_id) ?></strong></td>
                <td>
                  <a href="<?= Url::to(['default/suite-view', 'id' => $suite->id]) ?>" class="text-decoration-none fw-semibold"><?= Html::encode($suite->name) ?></a>
                  <?php if ($suite->description): ?>
                    <br><small class="text-muted"><?= mb_substr(Html::encode($suite->description), 0, 60) ?>...</small>
                  <?php endif; ?>
                </td>
                <td><?= $suite->getTypeBadge() ?></td>
                <td><span class="badge bg-info"><?= $suite->getTestCasesCount() ?></span></td>
                <td><small><?= $suite->parent ? Html::encode($suite->parent->name) : '—' ?></small></td>
                <td><small><?= $suite->created_at ? date('d M Y', strtotime($suite->created_at)) : '—' ?></small></td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm btn-pf btn-pf-outline dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><?= Html::a('<i class="fas fa-eye"></i> View', ['default/suite-view', 'id' => $suite->id], ['class' => 'dropdown-item']) ?></li>
                      <li><?= Html::a('<i class="fas fa-edit"></i> Edit', ['default/suite-edit', 'id' => $suite->id], ['class' => 'dropdown-item']) ?></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><?= Html::a('<i class="fas fa-trash"></i> Delete', ['default/suite-delete', 'id' => $suite->id], ['class' => 'dropdown-item text-danger', 'data' => ['confirm' => 'Delete this test suite?', 'method' => 'post']]) ?></li>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($dataProvider->getModels())): ?>
              <tr><td colspan="8" class="text-center text-muted py-4">No test suites found.</td></tr>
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
