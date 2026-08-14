<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Create Test Plan';
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Create Test Plan <span class="badge bg-secondary align-middle">' . Html::encode($model->plan_id) . '</span>',
      'subtitle' => 'Define a new test plan',
      'breadcrumbs' => [['label' => 'Test Plans', 'url' => ['default/plan-index']], ['label' => 'Create']],
  ]) ?>

  <?php if ($model->hasErrors()): ?>
    <div class="alert alert-danger"><?= implode('<br>', $model->getFirstErrors()) ?></div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

    <div class="row">
      <div class="col-md-8">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Basic Information</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Plan Name <span class="text-danger">*</span></label>
              <input type="text" name="TestPlan[name]" class="pf-input" value="<?= Html::encode($model->name) ?>" required maxlength="255" placeholder="e.g. Regression Test Plan - Release 2.0">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Description</label>
              <textarea name="TestPlan[description]" class="pf-textarea" rows="3" placeholder="Describe the purpose of this test plan..."><?= Html::encode($model->description) ?></textarea>
            </div>
            <div class="row mb-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Version</label>
                <input type="text" name="TestPlan[version]" class="pf-input" value="<?= Html::encode($model->version ?: '1.0') ?>" maxlength="20">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Start Date</label>
                <input type="date" name="TestPlan[start_date]" class="pf-input" value="<?= Html::encode($model->start_date) ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">End Date</label>
                <input type="date" name="TestPlan[end_date]" class="pf-input" value="<?= Html::encode($model->end_date) ?>">
              </div>
            </div>
          </div>
        </div>

        <div class="pf-card mb-3">
          <div class="pf-card-header">Scope & Strategy</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Objective</label>
              <textarea name="TestPlan[objective]" class="pf-textarea" rows="2" placeholder="What is the objective of this test plan?"><?= Html::encode($model->objective) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Scope</label>
              <textarea name="TestPlan[scope]" class="pf-textarea" rows="2" placeholder="What is included/excluded in this test plan?"><?= Html::encode($model->scope) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Test Strategy</label>
              <textarea name="TestPlan[test_strategy]" class="pf-textarea" rows="2" placeholder="Describe the testing approach..."><?= Html::encode($model->test_strategy) ?></textarea>
            </div>
          </div>
        </div>

        <div class="pf-card mb-3">
          <div class="pf-card-header">Criteria & Environment</div>
          <div class="pf-card-body">
            <div class="row">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Entry Criteria</label>
                <textarea name="TestPlan[entry_criteria]" class="pf-textarea" rows="2" placeholder="Conditions to start testing..."><?= Html::encode($model->entry_criteria) ?></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Exit Criteria</label>
                <textarea name="TestPlan[exit_criteria]" class="pf-textarea" rows="2" placeholder="Conditions to complete testing..."><?= Html::encode($model->exit_criteria) ?></textarea>
              </div>
            </div>
            <div class="mb-3 mt-3">
              <label class="form-label fw-semibold">Environment</label>
              <input type="text" name="TestPlan[environment]" class="pf-input" value="<?= Html::encode($model->environment) ?>" placeholder="e.g. Staging, UAT">
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Ownership</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Owner</label>
              <select name="TestPlan[owner_id]" class="pf-select">
                <?php foreach ($members as $m): ?>
                  <option value="<?= $m['id'] ?>" <?= $model->owner_id == $m['id'] ? 'selected' : '' ?>><?= Html::encode($m['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Status</label>
              <select name="TestPlan[status]" class="pf-select">
                <option value="draft" <?= $model->status === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="active" <?= $model->status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="completed" <?= $model->status === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="archived" <?= $model->status === 'archived' ? 'selected' : '' ?>>Archived</option>
              </select>
            </div>
          </div>
        </div>

        <div class="pf-card">
          <div class="pf-card-body">
            <button type="submit" class="btn btn-pf btn-pf-primary w-100 mb-2"><i class="fas fa-save"></i> Create Plan</button>
            <a href="<?= Url::to(['default/plan-index']) ?>" class="btn btn-pf btn-pf-outline w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
