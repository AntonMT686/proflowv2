<?php
use yii\helpers\Html;
use yii\helpers\Url;

$isEdit = !$model->isNewRecord;
$this->title = $isEdit ? 'Edit ' . $model->tc_id : 'Create Test Case';

$breadcrumbs = [['label' => 'Test Cases', 'url' => ['default/test-cases']]];
if ($isEdit) {
    $breadcrumbs[] = ['label' => $model->tc_id, 'url' => ['default/view', 'id' => $model->id]];
    $breadcrumbs[] = ['label' => 'Edit'];
} else {
    $breadcrumbs[] = ['label' => 'Create'];
}

$typeOptions = ['unit' => 'Unit', 'integration' => 'Integration', 'functional' => 'Functional', 'regression' => 'Regression', 'performance' => 'Performance', 'security' => 'Security', 'uat' => 'UAT'];
$priorityOptions = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'];
$statusOptions = ['draft' => 'Draft', 'under_review' => 'Under Review', 'approved' => 'Approved', 'active' => 'Active'];

$existingSteps = $isEdit ? $model->getSteps() : [];
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => $isEdit ? 'Edit Test Case <span class="badge bg-secondary align-middle">' . Html::encode($model->tc_id) . '</span>' : 'Create Test Case <span class="badge bg-secondary align-middle">' . Html::encode($model->tc_id) . '</span>',
      'subtitle' => $isEdit ? 'Update the test case details' : 'Define a new test case',
      'breadcrumbs' => $breadcrumbs,
  ]) ?>

  <?php if ($model->hasErrors()): ?>
    <div class="alert alert-danger"><?= implode('<br>', $model->getFirstErrors()) ?></div>
  <?php endif; ?>

  <form method="post" id="tc-form">
    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

    <div class="row">
      <div class="col-md-8">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Basic Information</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
              <input type="text" name="TestCase[title]" class="pf-input" value="<?= Html::encode($model->title) ?>" required maxlength="255">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Description</label>
              <textarea name="TestCase[description]" class="pf-textarea" rows="3"><?= Html::encode($model->description) ?></textarea>
            </div>
            <div class="row mb-3">
              <div class="col-md-4">
                <label class="form-label fw-semibold">Type</label>
                <select name="TestCase[tc_type]" class="pf-select">
                  <?php foreach ($typeOptions as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $model->tc_type === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Priority</label>
                <select name="TestCase[priority]" class="pf-select">
                  <?php foreach ($priorityOptions as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $model->priority === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="TestCase[status]" class="pf-select">
                  <?php foreach ($statusOptions as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $model->status === $k ? 'selected' : '' ?>><?= $v ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>
        </div>

        <div class="pf-card mb-3">
          <div class="pf-card-header">Preconditions & Test Data</div>
          <div class="pf-card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold">Preconditions</label>
              <textarea name="TestCase[preconditions]" class="pf-textarea" rows="2" placeholder="e.g. User must be logged in with admin role"><?= Html::encode($model->preconditions) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Test Data</label>
              <textarea name="TestCase[test_data]" class="pf-textarea" rows="2" placeholder="e.g. username: admin, password: test123"><?= Html::encode($model->test_data) ?></textarea>
            </div>
          </div>
        </div>

        <div class="pf-card mb-3">
          <div class="pf-card-header d-flex justify-content-between align-items-center">
            <span>Test Steps</span>
            <button type="button" class="btn btn-sm btn-pf btn-pf-primary" onclick="addStep()"><i class="fas fa-plus"></i> Add Step</button>
          </div>
          <div class="pf-card-body">
            <div id="steps-container">
              <?php if (!empty($existingSteps)): ?>
                <?php foreach ($existingSteps as $i => $step): ?>
                  <div class="step-item border rounded p-3 mb-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <strong class="step-number">Step <?= $i + 1 ?></strong>
                      <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeStep(this)"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Action</label>
                      <input type="text" name="test_steps[<?= $i ?>][action]" class="pf-input" value="<?= Html::encode($step['action'] ?? '') ?>" placeholder="e.g. Click login button">
                    </div>
                    <div>
                      <label class="form-label small fw-semibold">Expected Result</label>
                      <input type="text" name="test_steps[<?= $i ?>][expected_result]" class="pf-input" value="<?= Html::encode($step['expected_result'] ?? '') ?>" placeholder="e.g. Dashboard page loads">
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="step-item border rounded p-3 mb-2 bg-light">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="step-number">Step 1</strong>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeStep(this)"><i class="fas fa-times"></i></button>
                  </div>
                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Action</label>
                    <input type="text" name="test_steps[0][action]" class="pf-input" placeholder="e.g. Click login button">
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Expected Result</label>
                    <input type="text" name="test_steps[0][expected_result]" class="pf-input" placeholder="e.g. Dashboard page loads">
                  </div>
                </div>
              <?php endif; ?>
            </div>
            <div class="mt-2">
              <label class="form-label fw-semibold">Overall Expected Result</label>
              <textarea name="TestCase[expected_result]" class="pf-textarea" rows="2" placeholder="Expected outcome after all steps"><?= Html::encode($model->expected_result) ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="pf-card mb-3">
          <div class="pf-card-header">Linked Requirement</div>
          <div class="pf-card-body">
            <select name="TestCase[req_id]" class="pf-select">
              <option value="">None</option>
              <?php foreach ($requirements as $req): ?>
                <option value="<?= $req->id ?>" <?= $model->req_id == $req->id ? 'selected' : '' ?>><?= Html::encode($req->req_id . ' - ' . mb_substr($req->title, 0, 50)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="pf-card">
          <div class="pf-card-body">
            <button type="submit" class="btn btn-pf btn-pf-primary w-100 mb-2"><i class="fas fa-save"></i> <?= $isEdit ? 'Save Changes' : 'Save Test Case' ?></button>
            <a href="<?= Url::to($isEdit ? ['default/view', 'id' => $model->id] : ['default/test-cases']) ?>" class="btn btn-pf btn-pf-outline w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<script>
let stepIndex = <?= max(1, count($existingSteps)) ?>;
function addStep() {
  const html = `<div class="step-item border rounded p-3 mb-2 bg-light">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <strong class="step-number">Step ${stepIndex + 1}</strong>
      <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeStep(this)"><i class="fas fa-times"></i></button>
    </div>
    <div class="mb-2">
      <label class="form-label small fw-semibold">Action</label>
      <input type="text" name="test_steps[${stepIndex}][action]" class="pf-input">
    </div>
    <div>
      <label class="form-label small fw-semibold">Expected Result</label>
      <input type="text" name="test_steps[${stepIndex}][expected_result]" class="pf-input">
    </div>
  </div>`;
  document.getElementById('steps-container').insertAdjacentHTML('beforeend', html);
  stepIndex++;
  renumberSteps();
}
function removeStep(btn) {
  btn.closest('.step-item').remove();
  renumberSteps();
}
function renumberSteps() {
  document.querySelectorAll('.step-item').forEach((el, i) => {
    el.querySelector('.step-number').textContent = `Step ${i + 1}`;
    el.querySelectorAll('input[name^="test_steps"]').forEach(inp => {
      const name = inp.getAttribute('name');
      inp.setAttribute('name', name.replace(/\[\d+\]/, `[${i}]`));
    });
  });
  stepIndex = document.querySelectorAll('.step-item').length;
}
</script>
