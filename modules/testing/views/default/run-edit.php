<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Edit: ' . $model->name;
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Edit Test Run <span class="badge bg-secondary align-middle">' . Html::encode($model->run_id) . '</span>',
      'subtitle' => 'Update the test run details',
      'breadcrumbs' => [['label' => 'Test Runs', 'url' => ['default/run-index']], ['label' => $model->run_id, 'url' => ['default/run-view', 'id' => $model->id]], ['label' => 'Edit']],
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
              <input type="text" name="TestRun[name]" class="pf-input" value="<?= Html::encode($model->name) ?>" required maxlength="255">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Description</label>
              <textarea name="TestRun[description]" class="pf-textarea" rows="2"><?= Html::encode($model->description) ?></textarea>
            </div>
            <div class="row mb-3">
              <div class="col-md-3">
                <label class="form-label fw-semibold">Linked Plan</label>
                <select name="TestRun[plan_id]" class="pf-select">
                  <option value="">None</option>
                  <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan->id ?>" <?= $model->plan_id == $plan->id ? 'selected' : '' ?>><?= Html::encode($plan->getPlanId()) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Execution Type</label>
                <select name="TestRun[execution_type]" class="pf-select">
                  <option value="manual" <?= $model->execution_type === 'manual' ? 'selected' : '' ?>>Manual</option>
                  <option value="automated" <?= $model->execution_type === 'automated' ? 'selected' : '' ?>>Automated</option>
                  <option value="hybrid" <?= $model->execution_type === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="TestRun[status]" class="pf-select">
                  <?php foreach (\app\models\TestRun::getStatusOptions() as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $model->status === $key ? 'selected' : '' ?>><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Started At</label>
                <input type="datetime-local" name="TestRun[started_at]" class="pf-input" value="<?= $model->started_at ? date('Y-m-d\TH:i', strtotime($model->started_at)) : '' ?>">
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
                <input type="text" name="TestRun[build_version]" class="pf-input" value="<?= Html::encode($model->build_version) ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Browser</label>
                <input type="text" name="TestRun[browser]" class="pf-input" value="<?= Html::encode($model->browser) ?>">
              </div>
            </div>
            <div class="row mt-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Completed At</label>
                <input type="datetime-local" name="TestRun[completed_at]" class="pf-input" value="<?= $model->completed_at ? date('Y-m-d\TH:i', strtotime($model->completed_at)) : '' ?>">
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="pf-card">
          <div class="pf-card-body">
            <button type="submit" class="btn btn-pf btn-pf-primary w-100 mb-2"><i class="fas fa-save"></i> Save Changes</button>
            <a href="<?= Url::to(['default/run-view', 'id' => $model->id]) ?>" class="btn btn-pf btn-pf-outline w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
