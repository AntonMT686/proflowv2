<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'New Display Design';
$this->params['breadcrumbs'] = [['label' => 'Display Design', 'url' => ['default/index']], ['label' => 'New']];

$pageTypes = ['list'=>'List','form'=>'Form','detail'=>'Detail','dashboard'=>'Dashboard','report'=>'Report','popup'=>'Popup','wizard'=>'Wizard'];
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">New Display Design</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
  </div>

  <div class="pf-card" style="max-width:720px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
      <div class="pf-form-group">
        <?= $form->field($model, 'page_name')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. User Login Page'])->label('Page Name <span class="required">*</span>') ?>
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
        <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 4, 'placeholder' => 'Describe the page purpose, layout, and key elements'])->label('Description') ?>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'prototype_url')->textInput(['class' => 'pf-input', 'placeholder' => 'https://figma.com/... or https://marvelapp.com/...'])->label('Prototype URL') ?>
      </div>
      <div class="pf-form-group">
        <label class="pf-label">Wireframe / Mockup Image</label>
        <input type="file" name="DisplayDesign[wireframe_path]" class="pf-input" accept="image/*,.pdf">
        <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Upload wireframe image or PDF (max 10MB)</div>
      </div>
      <div class="d-flex gap-2">
        <?= Html::submitButton('<i class="fas fa-save"></i> Create Design', ['class' => 'btn-pf btn-pf-primary']) ?>
        <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
