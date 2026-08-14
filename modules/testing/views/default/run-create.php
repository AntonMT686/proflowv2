<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Create Test Run';
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Create Test Run <span class="badge bg-secondary align-middle">' . Html::encode($model->run_id) . '</span>',
      'subtitle' => 'Define a new test run',
      'breadcrumbs' => [['label' => 'Test Runs', 'url' => ['default/run-index']], ['label' => 'Create']],
  ]) ?>

  <?php if ($model->hasErrors()): ?>
    <div class="alert alert-danger"><?= implode('<br>', $model->getFirstErrors()) ?></div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

    <div class="row">
      <div class="col-md-8">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Run Information</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Run Name <span class="text-danger">*</span></label>
              <input type="text" name="TestRun[name]" class="pf-input" value="<?= Html::encode($model->name) ?>" required maxlength="255" placeholder="e.g. Regression Run - Release 2.0">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Description</label>
              <textarea name="TestRun[description]" class="pf-textarea" rows="2" placeholder="Describe this test run..."><?= Html::encode($model->description) ?></textarea>
            </div>
            <div class="row mb-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Linked Plan</label>
                <select name="TestRun[plan_id]" class="pf-select">
                  <option value="">None</option>
                  <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan->id ?>" <?= $model->plan_id == $plan->id ? 'selected' : '' ?>><?= Html::encode($plan->getPlanId() . ' - ' . $plan->name) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Execution Type</label>
                <select name="TestRun[execution_type]" class="pf-select">
                  <option value="manual" <?= $model->execution_type === 'manual' ? 'selected' : '' ?>>Manual</option>
                  <option value="automated" <?= $model->execution_type === 'automated' ? 'selected' : '' ?>>Automated</option>
                  <option value="hybrid" <?= $model->execution_type === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="TestRun[status]" class="pf-select">
                  <option value="draft" <?= $model->status === 'draft' ? 'selected' : '' ?>>Draft</option>
                  <option value="planned" <?= $model->status === 'planned' ? 'selected' : '' ?>>Planned</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <div class="pf-card mb-3">
          <div class="pf-card-header">Environment & Build</div>
          <div class="pf-card-body">
            <div class="row">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Environment</label>
                <select name="TestRun[environment]" class="pf-select">
                  <option value="">Select</option>
                  <option value="Development" <?= $model->environment === 'Development' ? 'selected' : '' ?>>Development</option>
                  <option value="Staging" <?= $model->environment === 'Staging' ? 'selected' : '' ?>>Staging</option>
                  <option value="UAT" <?= $model->environment === 'UAT' ? 'selected' : '' ?>>UAT</option>
                  <option value="Production" <?= $model->environment === 'Production' ? 'selected' : '' ?>>Production</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Build Version</label>
                <input type="text" name="TestRun[build_version]" class="pf-input" value="<?= Html::encode($model->build_version) ?>" placeholder="e.g. v2.0.1">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Browser</label>
                <input type="text" name="TestRun[browser]" class="pf-input" value="<?= Html::encode($model->browser) ?>" placeholder="e.g. Chrome">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="pf-card">
          <div class="pf-card-body">
            <button type="submit" class="btn btn-pf btn-pf-primary w-100 mb-2"><i class="fas fa-save"></i> Create Run</button>
            <a href="<?= Url::to(['default/run-index']) ?>" class="btn btn-pf btn-pf-outline w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
