<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/* @var $model app\models\Deployment */
/* @var $configs app\models\DeploymentConfig[] */
/* @var $gitConfig array|false */
/* @var $project app\models\Project */

$this->title = 'Create Deployment';

// Optional pre-selection from the environment cards on the dashboard
$preselect = (int)Yii::$app->request->get('config_id');
if (!$model->config_id && $preselect) {
    foreach ($configs as $c) {
        if ($c->id == $preselect) { $model->config_id = $c->id; break; }
    }
}

$configItems = [];
$configOptions = [];
foreach ($configs as $c) {
    $configItems[$c->id] = ucfirst($c->environment) . ' — ' . $c->server_url;
    $configOptions[$c->id] = [
        'data-environment' => $c->environment,
        'data-requires-approval' => $c->requires_approval ? 1 : 0,
    ];
}
?>
<div class="testing-page" style="max-width:860px">
  <?= $this->render('_header', [
      'title' => '<i class="fas fa-rocket" style="color:#C42828"></i> New Deployment',
      'subtitle' => Html::encode($project->name) . ' · plan a release, then follow the guided workflow',
      'breadcrumbs' => [['label' => 'New Deployment']],
      'actionsHtml' => '',
  ]) ?>

  <?php if (empty($configs)): ?>
    <div class="pf-card">
      <div class="empty-state">
        <i class="fas fa-server"></i>
        <p>No active environments. Configure one before planning a deployment.</p>
        <a href="<?= Url::to(['default/config-save']) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-plus"></i> Add Environment</a>
      </div>
    </div>
  <?php else: ?>
  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['class' => 'pf-form']]); ?>

      <?php if ($model->task_id): ?>
        <div class="pf-card mb-3" style="background:#f0f9ff;border:1px solid #b6d4fe">
          <div class="pf-card-body" style="padding:10px 14px;font-size:13px">
            <strong>Linked Task:</strong>
            <?php $task = \app\models\Task::findOne($model->task_id); ?>
            <?php if ($task): ?>
              <a href="<?= Url::to(['/task/view', 'id' => $task->id]) ?>" style="text-decoration:none"><?= Html::encode($task->title) ?></a>
            <?php endif; ?>
            <?= Html::activeHiddenInput($model, 'task_id') ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-md-4">
          <?= $form->field($model, 'version')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., 1.0.0, v2.1'])->label('Version <span class="required">*</span>') ?>
        </div>
        <div class="col-md-4">
          <?= $form->field($model, 'config_id')->dropDownList($configItems, [
              'class' => 'pf-select', 'prompt' => '-- Select Environment --', 'options' => $configOptions,
          ])->label('Environment / Config <span class="required">*</span>') ?>
        </div>
        <div class="col-md-4">
          <label class="pf-label">Target Environment</label>
          <div id="env-display" class="pf-input" style="background:var(--bg-main);color:var(--text-muted)">Select a configuration</div>
          <small class="text-muted">Derived from the selected configuration.</small>
        </div>
      </div>

      <div id="approval-hint" class="review-callout mb-3" style="display:none">
        <i class="fas fa-user-clock me-1"></i>
        This environment <strong>requires deployment approval</strong>. After saving, a manager must approve it before it can be dispatched.
      </div>

      <div class="row">
        <div class="col-md-6">
          <?= $form->field($model, 'branch_name')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., main, release/v1.0']) ?>
        </div>
        <div class="col-md-6">
          <?= $form->field($model, 'tag_name')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., v1.0.0']) ?>
        </div>
      </div>

      <?= $form->field($model, 'commit_hash')->textInput(['class' => 'pf-input', 'placeholder' => 'Full commit hash from VCS']) ?>

      <?= $form->field($model, 'release_notes')->textarea(['class' => 'pf-textarea', 'rows' => 4, 'placeholder' => 'Describe what changed in this release...']) ?>

      <?= $form->field($model, 'notes')->textarea(['class' => 'pf-textarea', 'rows' => 2, 'placeholder' => 'Internal notes (not visible in release notes)']) ?>

      <div class="pf-card-header mt-3">Deployment Checklist</div>
      <div class="pf-card-body" style="padding:12px 0" id="checklist-container">
        <?php
        $checklist = $model->getChecklistData();
        if (empty($checklist)) $checklist = [[]];
        ?>
        <?php foreach ($checklist as $i => $item): ?>
          <div class="checklist-item row g-2 align-items-center mb-2">
            <div class="col-auto">
              <input type="hidden" name="checklist[<?= $i ?>][done]" value="0">
              <input type="checkbox" name="checklist[<?= $i ?>][done]" value="1" class="form-check-input" <?= !empty($item['done']) ? 'checked' : '' ?>>
            </div>
            <div class="col">
              <input type="text" name="checklist[<?= $i ?>][label]" class="pf-input" value="<?= Html::encode($item['label'] ?? '') ?>" placeholder="Checklist item...">
            </div>
            <div class="col-auto">
              <button type="button" class="btn-pf btn-pf-danger btn-pf-sm" onclick="this.closest('.checklist-item').remove()"><i class="fas fa-times"></i></button>
            </div>
          </div>
        <?php endforeach; ?>
        <button type="button" class="btn-pf btn-pf-secondary btn-pf-sm" onclick="addChecklistItem()"><i class="fas fa-plus"></i> Add Item</button>
      </div>

      <div class="mt-3">
        <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Create Deployment Plan</button>
        <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function syncConfigDerived() {
  var sel = document.getElementById('<?= Html::getInputId($model, 'config_id') ?>');
  var opt = sel.options[sel.selectedIndex];
  var envDisplay = document.getElementById('env-display');
  var hint = document.getElementById('approval-hint');
  if (opt && opt.dataset.environment) {
    var env = opt.dataset.environment;
    envDisplay.textContent = env.charAt(0).toUpperCase() + env.slice(1);
    envDisplay.style.color = 'var(--text-primary)';
    hint.style.display = opt.dataset.requiresApproval === '1' ? '' : 'none';
  } else {
    envDisplay.textContent = 'Select a configuration';
    envDisplay.style.color = 'var(--text-muted)';
    hint.style.display = 'none';
  }
}
document.getElementById('<?= Html::getInputId($model, 'config_id') ?>').addEventListener('change', syncConfigDerived);
syncConfigDerived();

function addChecklistItem() {
  var container = document.getElementById('checklist-container');
  var items = container.querySelectorAll('.checklist-item');
  var i = items.length;
  var div = document.createElement('div');
  div.className = 'checklist-item row g-2 align-items-center mb-2';
  div.innerHTML = '<div class="col-auto"><input type="hidden" name="checklist['+i+'][done]" value="0"><input type="checkbox" name="checklist['+i+'][done]" value="1" class="form-check-input"></div><div class="col"><input type="text" name="checklist['+i+'][label]" class="pf-input" placeholder="Checklist item..."></div><div class="col-auto"><button type="button" class="btn-pf btn-pf-danger btn-pf-sm" onclick="this.closest(\'.checklist-item\').remove()"><i class="fas fa-times"></i></button></div>';
  container.insertBefore(div, container.lastElementChild);
}
</script>
