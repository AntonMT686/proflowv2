<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Create Dev Task';
$this->params['breadcrumbs'] = [['label' => 'Development', 'url' => ['default/index']], ['label' => 'Create']];

$devTypes = ['feature'=>'Feature','bug_fix'=>'Bug Fix','enhancement'=>'Enhancement','refactor'=>'Refactor','config'=>'Configuration','documentation'=>'Documentation'];
$priorityList = ['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'];
$taskList = \yii\helpers\ArrayHelper::map($tasks, 'id', function($t) { return $t->getTaskId() . ' - ' . mb_substr($t->title, 0, 50); });
?>
<div class="development-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Create Development Task</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
  </div>

  <div class="pf-card" style="max-width:800px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(); ?>
      <div class="pf-form-group">
        <?= $form->field($model, 'title')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. Implement User Login Module'])->label('Task Title <span class="required">*</span>') ?>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 4, 'placeholder' => 'Describe the task, acceptance criteria, technical notes...'])->label('Description') ?>
      </div>
      <div class="row g-2">
        <div class="col-4">
          <div class="pf-form-group">
            <?= $form->field($model, 'dev_type')->dropDownList($devTypes, ['class' => 'pf-select'])->label('Type <span class="required">*</span>') ?>
          </div>
        </div>
        <div class="col-4">
          <div class="pf-form-group">
            <?= $form->field($model, 'priority')->dropDownList($priorityList, ['class' => 'pf-select'])->label('Priority') ?>
          </div>
        </div>
        <div class="col-4">
          <div class="pf-form-group">
            <?= $form->field($model, 'assigned_to')->dropDownList(\yii\helpers\ArrayHelper::map($members, 'id', 'full_name'), ['class' => 'pf-select', 'prompt' => 'Select Developer'])->label('Assigned To') ?>
          </div>
        </div>
      </div>
      <div class="row g-2">
        <div class="col-4">
          <div class="pf-form-group">
            <?= $form->field($model, 'req_id')->dropDownList(\yii\helpers\ArrayHelper::map($requirements, 'id', function($r) { return $r->req_id . ' - ' . mb_substr($r->title, 0, 40); }), ['class' => 'pf-select', 'prompt' => 'None'])->label('Linked Requirement') ?>
          </div>
        </div>
        <div class="col-4">
          <div class="pf-form-group">
            <?= $form->field($model, 'design_id')->dropDownList(\yii\helpers\ArrayHelper::map($designs, 'id', function($d) { return $d->getDesignId() . ' - ' . mb_substr($d->page_name, 0, 40); }), ['class' => 'pf-select', 'prompt' => 'None'])->label('Linked Design') ?>
          </div>
        </div>
        <div class="col-4">
          <div class="pf-form-group">
            <?= $form->field($model, 'estimated_hours')->textInput(['class' => 'pf-input', 'type' => 'number', 'step' => '0.5', 'placeholder' => '0'])->label('Est. Hours') ?>
          </div>
        </div>
      </div>
      <div class="row g-2">
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'start_date')->input('date', ['class' => 'pf-input'])->label('Start Date') ?>
          </div>
        </div>
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'due_date')->input('date', ['class' => 'pf-input'])->label('Due Date') ?>
          </div>
        </div>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'jira_issue_key')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. PROJ-123'])->label('Jira Issue Key') ?>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'task_id')->dropDownList($taskList, ['class' => 'pf-select', 'prompt' => 'None'])->label('Linked Task') ?>
        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">Links to a parent task from the Task List for full traceability</div>
      </div>
      <div class="d-flex gap-2">
        <?= Html::submitButton('<i class="fas fa-save"></i> Create Task', ['class' => 'btn-pf btn-pf-primary']) ?>
        <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
