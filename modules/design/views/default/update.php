<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Edit Design';
$this->params['breadcrumbs'] = [['label' => 'Display Design', 'url' => ['default/index']], ['label' => $model->getDesignId(), 'url' => ['default/view', 'id' => $model->id]], ['label' => 'Edit']];

$pageTypes = ['list'=>'List','form'=>'Form','detail'=>'Detail','dashboard'=>'Dashboard','report'=>'Report','popup'=>'Popup','wizard'=>'Wizard'];
$statusList = ['draft'=>'Draft','under_review'=>'Under Review','approved'=>'Approved','version_confirmed'=>'Version Confirmed','rejected'=>'Rejected'];
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Edit: <?= Html::encode($model->getDesignId()) ?></h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/view', 'id' => $model->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-eye"></i> View</a>
  </div>

  <div class="pf-card" style="max-width:720px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
      <div class="pf-form-group">
        <?= $form->field($model, 'page_name')->textInput(['class' => 'pf-input'])->label('Page Name <span class="required">*</span>') ?>
      </div>
      <div class="row g-2">
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'page_type')->dropDownList($pageTypes, ['class' => 'pf-select', 'prompt' => 'Select Type'])->label('Page Type <span class="required">*</span>') ?>
          </div>
        </div>
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'req_id')->dropDownList(\yii\helpers\ArrayHelper::map($requirements, 'id', function($r) { return $r->req_id . ' - ' . mb_substr($r->title, 0, 50); }), ['class' => 'pf-select', 'prompt' => 'None (Standalone)'])->label('Linked Requirement') ?>
          </div>
        </div>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 4])->label('Description') ?>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'prototype_url')->textInput(['class' => 'pf-input'])->label('Prototype URL') ?>
      </div>
      <div class="pf-form-group">
        <label class="pf-label">Wireframe / Mockup Image</label>
        <?php if ($model->wireframe_path): ?>
        <div class="d-flex align-items-center gap-2 mb-2">
          <a href="<?= Yii::getAlias('@web') . '/' . $model->wireframe_path ?>" target="_blank" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-eye"></i> View Current</a>
          <span style="font-size:11px;color:var(--text-muted)"><?= basename($model->wireframe_path) ?></span>
        </div>
        <?php endif; ?>
        <input type="file" name="DisplayDesign[wireframe_path]" class="pf-input" accept="image/*,.pdf">
        <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Leave empty to keep current file</div>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'status')->dropDownList($statusList, ['class' => 'pf-select'])->label('Status') ?>
      </div>
      <div class="d-flex gap-2">
        <?= Html::submitButton('<i class="fas fa-save"></i> Save Changes', ['class' => 'btn-pf btn-pf-primary']) ?>
        <a href="<?= Url::to(['default/view', 'id' => $model->id]) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
