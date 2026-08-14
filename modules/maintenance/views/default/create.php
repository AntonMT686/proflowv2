<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Report Issue';
$this->params['breadcrumbs'][] = ['label' => 'Maintenance', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Report Issue';
?>
<div class="report-page" style="max-width:700px">
  <div class="page-header">
    <h4 class="page-title mb-0"><i class="fas fa-bug" style="color:#1A7A8A"></i> Report Issue</h4>
    <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['class' => 'pf-form']]); ?>
      <?php if ($model->task_id): ?>
      <div class="pf-card mb-3" style="background:#f0f9ff;border:1px solid #b6d4fe">
        <div class="pf-card-body" style="padding:10px 14px;font-size:13px">
          <strong>Linked Task:</strong>
          <?php $task = \app\models\Task::findOne($model->task_id); ?>
          <?php if ($task): ?>
          <a href="<?= \yii\helpers\Url::to(['/task/view', 'id' => $task->id]) ?>" style="text-decoration:none"><?= Html::encode($task->title) ?></a>
          <?php endif; ?>
          <?= Html::activeHiddenInput($model, 'task_id') ?>
        </div>
      </div>
      <?php endif; ?>
      <?= $form->field($model, 'title')->textInput(['class' => 'pf-input', 'placeholder' => 'Brief title describing the issue'])->label('Title <span class="required">*</span>') ?>

      <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 4, 'placeholder' => 'Detailed description of the issue, steps to reproduce if applicable'])->label('Description') ?>

      <div class="row">
        <div class="col-md-6">
          <?= $form->field($model, 'maintenance_type')->dropDownList([
            'bug_fix' => 'Bug Fix', 'update' => 'Update', 'performance' => 'Performance', 'adaptation' => 'Adaptation',
          ], ['class' => 'pf-select'])->label('Type <span class="required">*</span>') ?>
        </div>
        <div class="col-md-6">
          <?= $form->field($model, 'affected_module')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g., Login, Reports'])->label('Affected Module') ?>
        </div>
      </div>

      <div class="row">
        <div class="col-md-4">
          <?= $form->field($model, 'severity')->dropDownList([
            'minor' => 'Minor', 'major' => 'Major', 'critical' => 'Critical', 'blocker' => 'Blocker',
          ], ['class' => 'pf-select'])->label('Severity') ?>
        </div>
        <div class="col-md-4">
          <?= $form->field($model, 'priority')->dropDownList([
            'low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical',
          ], ['class' => 'pf-select'])->label('Priority') ?>
        </div>
        <div class="col-md-4">
          <?= $form->field($model, 'assigned_to')->dropDownList(
            \yii\helpers\ArrayHelper::map($members, 'id', function($m) { return $m['full_name'] . ' (' . $m['role_label'] . ')'; }),
            ['class' => 'pf-select', 'prompt' => '-- Select --']
          )->label('Assign To') ?>
        </div>
      </div>

      <div class="mt-3">
        <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Submit</button>
        <a href="<?= Url::to(['index']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
