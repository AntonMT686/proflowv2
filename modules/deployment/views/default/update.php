<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/* @var $model app\models\Deployment */
/* @var $configs app\models\DeploymentConfig[] */
/* @var $gitConfig array|false */
/* @var $project app\models\Project */

$this->title = 'Update DEP-' . $model->id . ' v' . $model->version;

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
      'title' => '<i class="fas fa-edit" style="color:#C42828"></i> Edit DEP-' . $model->id,
      'subtitle' => 'v' . Html::encode($model->version) . ' · ' . $model->getStatusBadge(),
      'breadcrumbs' => [['label' => 'DEP-' . $model->id, 'url' => ['default/view', 'id' => $model->id]], ['label' => 'Edit']],
      'actionsHtml' => '',
  ]) ?>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['class' => 'pf-form']]); ?>

      <div class="row">
        <div class="col-md-4">
          <?= $form->field($model, 'version')->textInput(['class' => 'pf-input'])->label('Version <span class="required">*</span>') ?>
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
        This environment <strong>requires deployment approval</strong>. A manager must approve it before it can be dispatched.
      </div>

      <div class="row">
        <div class="col-md-6">
          <?= $form->field($model, 'branch_name')->textInput(['class' => 'pf-input']) ?>
        </div>
        <div class="col-md-6">
          <?= $form->field($model, 'tag_name')->textInput(['class' => 'pf-input']) ?>
        </div>
      </div>

      <?= $form->field($model, 'commit_hash')->textInput(['class' => 'pf-input']) ?>
      <?= $form->field($model, 'release_notes')->textarea(['class' => 'pf-textarea', 'rows' => 4]) ?>
      <?= $form->field($model, 'notes')->textarea(['class' => 'pf-textarea', 'rows' => 2]) ?>

      <div class="mt-3">
        <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save</button>
        <a href="<?= Url::to(['default/view', 'id' => $model->id]) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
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
</script>
