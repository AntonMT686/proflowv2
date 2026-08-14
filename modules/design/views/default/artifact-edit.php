<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

$this->title = 'Edit Artifact: ' . $model->artifact_name;
$this->params['breadcrumbs'] = [
    ['label' => 'Display Design', 'url' => ['default/index']],
    ['label' => $model->design->getDesignId(), 'url' => ['default/view', 'id' => $model->design_id]],
    ['label' => $model->artifact_name, 'url' => ['default/artifact-view', 'id' => $model->id]],
    ['label' => 'Edit']
];

$artifactTypes = \app\models\DesignArtifact::getAllTypes();
$domainOptions = \app\models\DesignArtifact::getDomainOptions();
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Edit: <?= Html::encode($model->getArtifactId()) ?></h4>
      <p class="page-subtitle"><?= Html::encode($model->design->getDesignId()) ?> - <?= Html::encode($model->design->page_name) ?></p>
    </div>
    <a href="<?= Url::to(['default/artifact-view', 'id' => $model->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-eye"></i> View</a>
  </div>

  <div class="pf-card" style="max-width:720px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
      
      <div class="pf-form-group">
        <?= $form->field($model, 'artifact_name')->textInput(['class' => 'pf-input'])->label('Artifact Name <span class="required">*</span>') ?>
      </div>

      <div class="row g-2">
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'artifact_type')->dropDownList($artifactTypes, ['class' => 'pf-select'])->label('Design Type <span class="required">*</span>') ?>
          </div>
        </div>
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($model, 'design_domain')->dropDownList($domainOptions, ['class' => 'pf-select'])->label('Design Domain') ?>
          </div>
        </div>
      </div>

      <div class="pf-form-group">
        <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 3])->label('Description') ?>
      </div>

      <div class="pf-form-group">
        <?= $form->field($model, 'source_type')->dropDownList([
            'integrated_tool' => 'Integrated Design Tool (draw.io)',
            'external_link' => 'External Design Link',
            'uploaded_file' => 'Upload Design File'
        ], ['class' => 'pf-select', 'id' => 'sourceType'])->label('Design Source') ?>
      </div>

      <div id="externalLinkField" class="pf-form-group" style="display:none">
        <?= $form->field($model, 'external_url')->textInput(['class' => 'pf-input'])->label('External Design URL') ?>
      </div>

      <div id="fileUploadField" class="pf-form-group" style="display:none">
        <label class="pf-label">Upload Design File</label>
        <input type="file" name="DesignArtifact[file]" class="pf-input" accept=".png,.jpg,.jpeg,.gif,.svg,.pdf,.drawio,.xml">
        <?php if ($model->file_path): ?>
        <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
          Current file: <?= basename($model->file_path) ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="pf-form-group">
        <?= $form->field($model, 'document_section')->textInput(['class' => 'pf-input', 'placeholder' => 'Auto-filled based on type'])->label('Document Section') ?>
      </div>

      <div class="d-flex gap-2">
        <?= Html::submitButton('<i class="fas fa-save"></i> Save Changes', ['class' => 'btn-pf btn-pf-primary']) ?>
        <a href="<?= Url::to(['default/artifact-view', 'id' => $model->id]) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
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
