<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Update ' . $model->defect_id;
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Update Defect: ' . Html::encode($model->defect_id),
      'subtitle' => 'Edit defect details',
      'breadcrumbs' => [['label' => 'Defects', 'url' => ['default/defects']], ['label' => $model->defect_id, 'url' => ['default/view-defect', 'id' => $model->id]], ['label' => 'Update']],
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
              <input type="text" name="Defect[title]" class="pf-input" value="<?= Html::encode($model->title) ?>" required maxlength="255">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Description</label>
              <textarea name="Defect[description]" class="pf-textarea" rows="4"><?= Html::encode($model->description) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Steps to Reproduce</label>
              <textarea name="Defect[steps_to_reproduce]" class="pf-textarea" rows="4"><?= Html::encode($model->steps_to_reproduce) ?></textarea>
            </div>
            <div class="row mb-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Severity</label>
                <select name="Defect[severity]" class="pf-select">
                  <?php foreach (['blocker' => 'Blocker', 'critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor', 'trivial' => 'Trivial'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $model->severity === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Priority</label>
                <select name="Defect[priority]" class="pf-select">
                  <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $model->priority === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Type</label>
                <select name="Defect[defect_type]" class="pf-select">
                  <?php foreach (['functional' => 'Functional', 'ui' => 'UI', 'performance' => 'Performance', 'security' => 'Security', 'data' => 'Data', 'configuration' => 'Configuration'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $model->defect_type === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="row mb-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="Defect[status]" class="pf-select">
                  <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'fixed' => 'Fixed', 'verified' => 'Verified', 'closed' => 'Closed', 'rejected' => 'Rejected', 'deferred' => 'Deferred'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $model->status === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Environment</label>
                <select name="Defect[environment]" class="pf-select">
                  <option value="">Select</option>
                  <?php foreach (['Development', 'Staging', 'UAT', 'Production'] as $env): ?>
                    <option value="<?= $env ?>" <?= $model->environment === $env ? 'selected' : '' ?>><?= $env ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Fix Version</label>
                <input type="text" name="Defect[fix_version]" class="pf-input" value="<?= Html::encode($model->fix_version) ?>">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Root Cause</label>
              <textarea name="Defect[root_cause]" class="pf-textarea" rows="2"><?= Html::encode($model->root_cause) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Fix Notes</label>
              <textarea name="Defect[fix_notes]" class="pf-textarea" rows="2"><?= Html::encode($model->fix_notes) ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Linking</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Test Case</label>
              <select name="Defect[tc_id]" class="pf-select">
                <option value="">None</option>
                <?php foreach ($testCases as $tc): ?>
                  <option value="<?= $tc->id ?>" <?= $model->tc_id == $tc->id ? 'selected' : '' ?>><?= Html::encode($tc->tc_id . ' - ' . mb_substr($tc->title, 0, 40)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Assigned To</label>
              <select name="Defect[assigned_to]" class="pf-select">
                <option value="">Unassigned</option>
                <?php foreach ($members as $m): ?>
                  <option value="<?= $m['id'] ?>" <?= $model->assigned_to == $m['id'] ? 'selected' : '' ?>><?= Html::encode($m['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Jira Issue Key</label>
              <input type="text" name="Defect[jira_issue_key]" class="pf-input" value="<?= Html::encode($model->jira_issue_key) ?>">
            </div>
          </div>
        </div>

        <div class="pf-card">
          <div class="pf-card-body">
            <button type="submit" class="btn btn-pf btn-pf-primary w-100 mb-2"><i class="fas fa-save"></i> Save Changes</button>
            <a href="<?= Url::to(['default/view-defect', 'id' => $model->id]) ?>" class="btn btn-pf btn-pf-outline w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
