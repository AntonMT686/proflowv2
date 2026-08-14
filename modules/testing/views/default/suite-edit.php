<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Edit: ' . $model->name;
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Edit Test Suite <span class="badge bg-secondary align-middle">' . Html::encode($model->suite_id) . '</span>',
      'subtitle' => 'Update the test suite details',
      'breadcrumbs' => [['label' => 'Test Suites', 'url' => ['default/suite-index']], ['label' => $model->suite_id, 'url' => ['default/suite-view', 'id' => $model->id]], ['label' => 'Edit']],
  ]) ?>

  <?php if ($model->hasErrors()): ?>
    <div class="alert alert-danger"><?= implode('<br>', $model->getFirstErrors()) ?></div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

    <div class="row">
      <div class="col-md-8">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Suite Information</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Suite Name <span class="text-danger">*</span></label>
              <input type="text" name="TestSuite[name]" class="pf-input" value="<?= Html::encode($model->name) ?>" required maxlength="255">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Description</label>
              <textarea name="TestSuite[description]" class="pf-textarea" rows="3"><?= Html::encode($model->description) ?></textarea>
            </div>
            <div class="row mb-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Suite Type <span class="text-danger">*</span></label>
                <select name="TestSuite[suite_type]" class="pf-select">
                  <?php foreach (\app\models\TestSuite::getSuiteTypeOptions() as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $model->suite_type === $key ? 'selected' : '' ?>><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Parent Suite</label>
                <select name="TestSuite[parent_id]" class="pf-select">
                  <option value="">None (Top Level)</option>
                  <?php foreach ($parentSuites as $ps): ?>
                    <option value="<?= $ps->id ?>" <?= $model->parent_id == $ps->id ? 'selected' : '' ?>><?= Html::encode($ps->suite_id . ' - ' . $ps->name) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Sort Order</label>
              <input type="number" name="TestSuite[sort_order]" class="pf-input" value="<?= Html::encode($model->sort_order) ?>" min="0">
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="pf-card">
          <div class="pf-card-body">
            <button type="submit" class="btn btn-pf btn-pf-primary w-100 mb-2"><i class="fas fa-save"></i> Save Changes</button>
            <a href="<?= Url::to(['default/suite-view', 'id' => $model->id]) ?>" class="btn btn-pf btn-pf-outline w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
