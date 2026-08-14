<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Log Defect';
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Log Defect <span class="badge bg-secondary align-middle">' . Html::encode($model->defect_id) . '</span>',
      'subtitle' => 'Record a new defect',
      'breadcrumbs' => [['label' => 'Defects', 'url' => ['default/defects']], ['label' => 'Log Defect']],
  ]) ?>

  <?php if ($model->hasErrors()): ?>
    <div class="alert alert-danger"><?= implode('<br>', $model->getFirstErrors()) ?></div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

    <div class="row">
      <div class="col-md-8">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Defect Information</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
              <input type="text" name="Defect[title]" class="pf-input" value="<?= Html::encode($model->title) ?>" required maxlength="255" placeholder="Brief description of the defect">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Description</label>
              <textarea name="Defect[description]" class="pf-textarea" rows="4" placeholder="Detailed description of the defect..."><?= Html::encode($model->description) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Steps to Reproduce</label>
              <textarea name="Defect[steps_to_reproduce]" class="pf-textarea" rows="4" placeholder="1. Navigate to...&#10;2. Click on...&#10;3. Observe..."><?= Html::encode($model->steps_to_reproduce) ?></textarea>
            </div>
            <div class="row mb-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Severity <span class="text-danger">*</span></label>
                <select name="Defect[severity]" class="pf-select">
                  <option value="blocker">Blocker</option>
                  <option value="critical">Critical</option>
                  <option value="major" selected>Major</option>
                  <option value="minor">Minor</option>
                  <option value="trivial">Trivial</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
                <select name="Defect[priority]" class="pf-select">
                  <option value="low">Low</option>
                  <option value="medium" selected>Medium</option>
                  <option value="high">High</option>
                  <option value="critical">Critical</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Type</label>
                <select name="Defect[defect_type]" class="pf-select">
                  <option value="functional">Functional</option>
                  <option value="ui">UI</option>
                  <option value="performance">Performance</option>
                  <option value="security">Security</option>
                  <option value="data">Data</option>
                  <option value="configuration">Configuration</option>
                </select>
              </div>
            </div>
            <div class="row mb-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Environment</label>
                <select name="Defect[environment]" class="pf-select">
                  <option value="">Select</option>
                  <option value="Development">Development</option>
                  <option value="Staging">Staging</option>
                  <option value="UAT">UAT</option>
                  <option value="Production">Production</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Fix Version</label>
                <input type="text" name="Defect[fix_version]" class="pf-input" value="<?= Html::encode($model->fix_version) ?>" placeholder="e.g. v1.1">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Root Cause</label>
              <textarea name="Defect[root_cause]" class="pf-textarea" rows="2" placeholder="If known, describe the root cause..."><?= Html::encode($model->root_cause) ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Linking</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Related Test Case</label>
              <select name="Defect[tc_id]" class="pf-select">
                <option value="">None</option>
                <?php foreach ($testCases as $tc): ?>
                  <option value="<?= $tc->id ?>" <?= $model->tc_id == $tc->id ? 'selected' : '' ?>><?= Html::encode($tc->tc_id . ' - ' . mb_substr($tc->title, 0, 40)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Assign To</label>
              <select name="Defect[assigned_to]" class="pf-select">
                <option value="">Unassigned</option>
                <?php foreach ($members as $m): ?>
                  <option value="<?= $m['id'] ?>" <?= $model->assigned_to == $m['id'] ? 'selected' : '' ?>><?= Html::encode($m['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <div class="pf-card mb-3">
          <div class="pf-card-header">Jira Integration</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Jira Issue Key</label>
              <input type="text" name="Defect[jira_issue_key]" class="pf-input" value="<?= Html::encode($model->jira_issue_key) ?>" placeholder="e.g. PROJ-123">
            </div>
          </div>
        </div>

        <div class="pf-card">
          <div class="pf-card-body">
            <button type="submit" class="btn btn-pf btn-pf-primary w-100 mb-2"><i class="fas fa-save"></i> Log Defect</button>
            <a href="<?= Url::to(['default/defects']) ?>" class="btn btn-pf btn-pf-outline w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
