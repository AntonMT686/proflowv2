<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Upload Document';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Documents', 'url' => ['default/documents']], ['label' => 'Upload']];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Upload Document</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/documents']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back to Documents</a>
  </div>

  <div class="pf-card" style="max-width:640px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>
      <div class="pf-form-group">
        <?= $form->field($model, 'title')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. Business Requirement Document'])->label('Document Title') ?>
      </div>
      <div class="pf-form-group">
        <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 3, 'placeholder' => 'Optional description'])->label('Description') ?>
      </div>
      <div class="pf-form-group">
        <label class="pf-label">File <span class="required">*</span></label>
        <div style="border:2px dashed var(--card-border);border-radius:var(--radius-md);padding:32px;text-align:center" id="dropZone">
          <i class="fas fa-cloud-upload-alt" style="font-size:36px;color:var(--text-muted);opacity:0.4;margin-bottom:8px;display:block"></i>
          <p style="font-size:13px;color:var(--text-muted);margin-bottom:4px">Drag & drop your document here or <a href="#" id="browseLink" style="color:var(--pf-primary);text-decoration:none;font-weight:600">browse</a></p>
          <p style="font-size:11px;color:var(--text-muted)">Supported formats: DOC, DOCX, PDF, ODT, TXT (Max 25MB)</p>
          <input type="file" name="RequirementDocument[file_name]" id="fileInput" style="display:none" accept=".doc,.docx,.pdf,.odt,.txt">
        </div>
        <div id="fileInfo" style="display:none;margin-top:8px;font-size:12px;color:var(--pf-success)"><i class="fas fa-check-circle"></i> <span id="fileName"></span></div>
      </div>
      <div class="d-flex gap-2">
        <?= Html::submitButton('<i class="fas fa-upload"></i> Upload Document', ['class' => 'btn-pf btn-pf-primary']) ?>
        <a href="<?= Url::to(['default/documents']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const dropZone = document.getElementById('dropZone');
  const fileInput = document.getElementById('fileInput');
  const browseLink = document.getElementById('browseLink');
  const fileInfo = document.getElementById('fileInfo');
  const fileName = document.getElementById('fileName');

  browseLink.addEventListener('click', function(e) { e.preventDefault(); fileInput.click(); });
  fileInput.addEventListener('change', function() { if (this.files[0]) { fileName.textContent = this.files[0].name; fileInfo.style.display = 'block'; } });
  dropZone.addEventListener('dragover', function(e) { e.preventDefault(); this.style.borderColor = 'var(--pf-primary)'; this.style.background = 'rgba(59,79,232,0.03)'; });
  dropZone.addEventListener('dragleave', function() { this.style.borderColor = 'var(--card-border)'; this.style.background = 'transparent'; });
  dropZone.addEventListener('drop', function(e) { e.preventDefault(); this.style.borderColor = 'var(--card-border)'; this.style.background = 'transparent'; if (e.dataTransfer.files[0]) { fileInput.files = e.dataTransfer.files; fileName.textContent = e.dataTransfer.files[0].name; fileInfo.style.display = 'block'; } });
});
</script>
