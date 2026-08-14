<?php
/** @var yii\web\View $this */
/** @var app\models\Task $model */
/** @var app\models\Task $parent */
/** @var array $members */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\ActiveForm;

$this->title = 'Create Sub-Task';
$this->params['breadcrumbs'] = [['label' => 'Tasks', 'url' => ['task/index']], ['label' => $parent->getTaskId(), 'url' => ['task/view', 'id' => $parent->id]], 'Create Sub-Task'];
?>
<div class="task-create-sub">
  <div class="page-header"><h4 class="mb-0">Create Sub-Task for: <?= Html::encode($parent->title) ?></h4></div>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['fieldConfig' => [
        'options' => ['class' => 'pf-form-group'],
        'labelOptions' => ['class' => 'pf-label'],
        'inputOptions' => ['class' => 'pf-input'],
        'errorOptions' => ['class' => 'invalid-feedback d-block', 'style' => ['font-size' => '12px']],
      ]]); ?>
      <?= $form->field($model, 'title')->textInput(['maxlength' => 255, 'class' => 'pf-input']) ?>
      <?= $form->field($model, 'description')->textarea(['rows' => 4, 'class' => 'pf-textarea']) ?>
      <?= $form->field($model, 'assigned_to')->dropDownList(\yii\helpers\ArrayHelper::map($members, 'id', 'full_name'), ['prompt' => 'Assign To', 'class' => 'pf-select']) ?>
      <?= $form->field($model, 'priority')->dropDownList(['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'], ['class' => 'pf-select']) ?>
      <div class="d-flex gap-3 flex-wrap">
        <div style="flex:1;min-width:180px"><?= $form->field($model, 'start_date')->input('date', ['class' => 'pf-input']) ?></div>
        <div style="flex:1;min-width:180px"><?= $form->field($model, 'due_date')->input('date', ['class' => 'pf-input']) ?></div>
      </div>
      <div class="d-flex gap-2 mt-4">
        <?= Html::submitButton('<i class="fas fa-save"></i>Create', ['class' => 'btn-pf btn-pf-primary']) ?>
        <?= Html::a('Cancel', ['task/view', 'id' => $parent->id], ['class' => 'btn-pf btn-pf-secondary']) ?>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
