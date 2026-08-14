<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

$this->title = 'Create Design Artifact';
$this->params['breadcrumbs'] = [
    ['label' => 'Display Design', 'url' => ['default/index']],
    ['label' => $design->getDesignId(), 'url' => ['default/view', 'id' => $design->id]],
    ['label' => 'New Artifact']
];

$artifactTypes = \app\models\DesignArtifact::getAllTypes();
$domainOptions = \app\models\DesignArtifact::getDomainOptions();
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Create Design Artifact</h4>
      <p class="page-subtitle"><?= Html::encode($design->getDesignId()) ?> - <?= Html::encode($design->page_name) ?></p>
    </div>
    <a href="<?= Url::to(['default/view', 'id' => $design->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
  </div>

  <div class="pf-card" style="max-width:720px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
      
      <div class="pf-form-group">
        <?= $form->field($model, 'artifact_name')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. System Architecture Diagram'])->label('Artifact Name <span class="required">*</span>') ?>
      </div>

      <div class="row g-2">
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'artifact_type')->dropDownList($artifactTypes, ['class' => 'pf-select', 'prompt' => 'Select Type'])->label('Design Type <span class="required">*</span>') ?>
          </div>
        </div>
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'design_domain')->dropDownList($domainOptions, ['class' => 'pf-select'])->label('Design Domain') ?>
          </div>
        </div>
      </div>

      <div class="pf-form-group">
        <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 3, 'placeholder' => 'Describe the purpose and scope of this design artifact'])->label('Description') ?>
      </div>

      <div class="pf-form-group">
        <?= $form->field($model, 'source_type')->dropDownList([
            'integrated_tool' => 'Integrated Design Tool (draw.io)',
            'external_link' => 'External Design Link',
            'uploaded_file' => 'Upload Design File'
        ], ['class' => 'pf-select', 'id' => 'sourceType'])->label('Design Source <span class="required">*</span>') ?>
      </div>

      <div id="externalLinkField" class="pf-form-group" style="display:none">
        <?= $form->field($model, 'external_url')->textInput(['class' => 'pf-input', 'placeholder' => 'https://figma.com/... or https://miro.com/...'])->label('External Design URL') ?>
      </div>

      <div id="fileUploadField" class="pf-form-group" style="display:none">
        <label class="pf-label">Upload Design File</label>
        <input type="file" name="DesignArtifact[file]" class="pf-input" accept=".png,.jpg,.jpeg,.gif,.svg,.pdf,.drawio,.xml">
        <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Supported formats: PNG, JPG, SVG, PDF, DrawIO XML</div>
      </div>

      <div class="pf-form-group">
        <?= $form->field($model, 'req_id')->dropDownList(
            \yii\helpers\ArrayHelper::map($requirements ?? [], 'id', function($r) { return $r->req_id . ' - ' . mb_substr($r->title, 0, 50); }),
            ['class' => 'pf-select', 'prompt' => 'None']
        )->label('Linked Requirement') ?>
      </div>

      <div class="d-flex gap-2">
        <?= Html::submitButton('<i class="fas fa-save"></i> Create & Open Editor', ['class' => 'btn-pf btn-pf-primary']) ?>
        <?= Html::submitButton('<i class="fas fa-save"></i> Create Only', ['class' => 'btn-pf btn-pf-secondary', 'name' => 'create_only', 'value' => '1']) ?>
        <a href="<?= Url::to(['default/view', 'id' => $design->id]) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var sourceType = document.getElementById('sourcetype');
  var externalField = document.getElementById('externalLinkField');
  var fileField = document.getElementById('fileUploadField');

  function toggleFields() {
    var val = sourceType.value;
    externalField.style.display = val === 'external_link' ? 'block' : 'none';
    fileField.style.display = val === 'uploaded_file' ? 'block' : 'none';
  }

  sourceType.addEventListener('change', toggleFields);
  toggleFields();
});
</script>
