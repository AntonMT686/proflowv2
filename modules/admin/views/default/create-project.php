<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Create Project';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Projects', 'url' => ['default/projects']], ['label' => 'Create']];
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Create Project</h4>
      <p class="page-subtitle">Set up a new project in the system</p>
    </div>
    <a href="<?= Url::to(['default/projects']) ?>" class="btn-pf btn-pf-secondary">
      <i class="fas fa-arrow-left"></i> Back to Projects
    </a>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['class' => 'row g-3']]); ?>

      <div class="col-md-6">
        <?= $form->field($model, 'code', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'PRJ-001 (auto if empty)'])->label('Project Code', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'name', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'My Awesome Project'])->label('Project Name', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-12">
        <?= $form->field($model, 'description', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textarea(['class' => 'pf-textarea', 'rows' => 3, 'placeholder' => 'Brief description of the project'])->label('Description', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-4">
        <?= $form->field($model, 'pm_id', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->dropDownList(\yii\helpers\ArrayHelper::map($pms, 'id', 'full_name'), ['class' => 'pf-select', 'prompt' => 'Select PM'])->label('Project Manager', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-4">
        <?= $form->field($model, 'priority', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->dropDownList(\app\models\Project::getPriorityList(), ['class' => 'pf-select'])->label('Priority', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-4">
        <?= $form->field($model, 'status', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->dropDownList(\app\models\Project::getStatusList(), ['class' => 'pf-select'])->label('Status', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-4">
        <?= $form->field($model, 'start_date', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'type' => 'date'])->label('Start Date', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-4">
        <?= $form->field($model, 'end_date', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'type' => 'date'])->label('End Date', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-4">
        <?= $form->field($model, 'budget', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'type' => 'number', 'step' => '0.01', 'placeholder' => '0.00'])->label('Budget', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'client_name', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'Client name'])->label('Client Name', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'client_contact', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'Client email or phone'])->label('Client Contact', ['class' => 'pf-label']) ?>
      </div>

      <div class="col-12 mt-4">
        <button type="submit" class="btn-pf btn-pf-primary">
          <i class="fas fa-save"></i> Create Project
        </button>
        <a href="<?= Url::to(['default/projects']) ?>" class="btn-pf btn-pf-secondary ms-2">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
