<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use app\models\DeploymentConfig;

/* @var $model app\models\DeploymentConfig */
/* @var $project app\models\Project */

$isNew = $model->isNewRecord;
$this->title = ($isNew ? 'Add Environment' : 'Edit Environment') . ' - Deployment';
?>
<div class="testing-page" style="max-width:860px">
  <?= $this->render('_header', [
      'title' => '<i class="fas fa-server" style="color:#C42828"></i> ' . ($isNew ? 'Add Environment' : 'Edit Environment: ' . Html::encode(ucfirst($model->environment ?: ''))),
      'subtitle' => Html::encode($project->name) . ' · deployment target configuration',
      'breadcrumbs' => [['label' => 'Environments', 'url' => ['default/config-index']], ['label' => $isNew ? 'Add' : 'Edit']],
      'actionsHtml' => '',
  ]) ?>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['class' => 'pf-form']]); ?>

      <div class="row">
        <div class="col-md-4">
          <?= $form->field($model, 'environment')->dropDownList([
              'development' => 'Development', 'staging' => 'Staging', 'uat' => 'UAT', 'production' => 'Production',
          ], ['class' => 'pf-select', 'prompt' => '-- Select --'])->label('Environment <span class="required">*</span>') ?>
        </div>
        <div class="col-md-4">
          <?= $form->field($model, 'server_url')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., https://staging.example.com'])->label('Server URL <span class="required">*</span>') ?>
        </div>
        <div class="col-md-4">
          <?= $form->field($model, 'branch_name')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., main']) ?>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6">
          <?= $form->field($model, 'deploy_path')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., /var/www/app']) ?>
        </div>
        <div class="col-md-6">
          <?= $form->field($model, 'health_check_url')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., https://staging.example.com/health']) ?>
        </div>
      </div>

      <?= $form->field($model, 'deploy_script')->textarea([
          'class' => 'pf-textarea', 'rows' => 4,
          'style' => 'font-family:monospace;font-size:12px',
          'placeholder' => "ssh deploy@server 'cd /var/www/app && git pull && ./deploy.sh'",
      ])->hint('Command/script executed by the deployment worker — e.g. ssh, docker, kubectl commands') ?>

      <div class="row">
        <div class="col-md-6">
          <?= $form->field($model, 'tool_type')->dropDownList(DeploymentConfig::getDeployToolOptions(), ['class' => 'pf-select']) ?>
        </div>
        <div class="col-md-6">
          <?= $form->field($model, 'tool_config')->textarea([
              'class' => 'pf-textarea', 'rows' => 3,
              'style' => 'font-family:monospace;font-size:12px',
              'placeholder' => '{"key": "value"}',
          ])->hint('Optional JSON configuration passed to the deployment tool adapter') ?>
        </div>
      </div>

      <div class="row mt-2">
        <div class="col-md-4">
          <?= $form->field($model, 'is_active')->checkbox(['class' => 'form-check-input'])->hint('Inactive environments cannot be deployed to') ?>
        </div>
        <div class="col-md-4">
          <?= $form->field($model, 'requires_approval')->checkbox(['class' => 'form-check-input', 'id' => 'requires-approval-cb'])->hint('Deployments to this environment need a manager approval first') ?>
        </div>
        <div class="col-md-4">
          <?= $form->field($model, 'require_testing_gate')->checkbox(['class' => 'form-check-input'])->hint('Requires a completed/closed test run with no failures or critical defects') ?>
        </div>
      </div>

      <div class="mt-3">
        <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save Environment</button>
        <a href="<?= Url::to(['default/config-index']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>

<script>
// uat/production default to requiring approval
(function () {
  var envSel = document.getElementById('<?= Html::getInputId($model, 'environment') ?>');
  var approvalCb = document.getElementById('requires-approval-cb');
  envSel.addEventListener('change', function () {
    if (envSel.value === 'uat' || envSel.value === 'production') {
      approvalCb.checked = true;
    }
  });
})();
</script>
