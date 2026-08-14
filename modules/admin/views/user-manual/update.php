<?php
use yii\helpers\Html;
use yii\helpers\Url;
use app\models\UserManual;

$this->title = 'Update User Manual';
$this->params['breadcrumbs'] = [
    ['label' => 'Admin', 'url' => ['default/index']],
    ['label' => 'User Manuals', 'url' => ['index']],
    ['label' => 'Update'],
];
$moduleOptions = UserManual::getModuleOptions();
?>
<div class="admin-page">
  <div class="page-header">
    <h4 class="page-title mb-0">Update User Manual</h4>
    <p class="page-subtitle">Edit manual details or replace the file</p>
  </div>

  <div class="pf-card" style="max-width:700px">
    <div class="pf-card-body">
      <?php foreach (Yii::$app->session->getAllFlashes() as $type => $msg): ?>
      <div class="alert alert-<?= $type === 'error' ? 'danger' : $type ?> alert-dismissible fade show" style="font-size:13px">
        <?= $msg ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endforeach; ?>

      <form method="post" enctype="multipart/form-data">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Title <span class="text-danger">*</span></label>
          <input type="text" name="UserManual[title]" class="pf-input" value="<?= Html::encode($model->title) ?>" required>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <div class="pf-field-group">
              <label class="pf-label">Module</label>
              <select name="UserManual[module]" class="pf-select">
                <?php foreach ($moduleOptions as $val => $label): ?>
                <option value="<?= $val ?>" <?= $model->module === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="pf-field-group">
              <label class="pf-label">Version</label>
              <input type="text" name="UserManual[version]" class="pf-input" value="<?= Html::encode($model->version) ?>">
            </div>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <div class="pf-field-group">
              <label class="pf-label">Active</label>
              <select name="UserManual[is_active]" class="pf-select">
                <option value="1" <?= $model->is_active ? 'selected' : '' ?>>Yes</option>
                <option value="0" <?= !$model->is_active ? 'selected' : '' ?>>No</option>
              </select>
            </div>
          </div>
          <div class="col-md-6">
            <div class="pf-field-group">
              <label class="pf-label">Allow Download</label>
              <select name="UserManual[allow_download]" class="pf-select">
                <option value="1" <?= $model->allow_download ? 'selected' : '' ?>>Yes</option>
                <option value="0" <?= !$model->allow_download ? 'selected' : '' ?>>No</option>
              </select>
            </div>
          </div>
        </div>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Description</label>
          <textarea name="UserManual[description]" class="pf-textarea" rows="3"><?= Html::encode($model->description) ?></textarea>
        </div>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Current File</label>
          <div style="display:flex;align-items:center;gap:8px;padding:8px 12px;background:var(--bg-main);border-radius:var(--radius-md)">
            <i class="<?= $model->getFileIcon() ?>" style="color:<?= $model->getFileColor() ?>;font-size:20px"></i>
            <div>
              <div style="font-size:13px"><?= Html::encode($model->file_name) ?></div>
              <div style="font-size:11px;color:var(--text-muted)"><?= $model->getFileSizeFormatted() ?> | v<?= Html::encode($model->version) ?></div>
            </div>
          </div>
        </div>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Replace File (optional)</label>
          <input type="file" name="UserManual[file_name]" class="pf-input" accept=".pdf,.doc,.docx,.xls,.xlsx">
          <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
            Leave empty to keep the current file. Allowed: PDF, Word, Excel
          </div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn-pf btn-pf-primary">
            <i class="fas fa-save"></i> Save Changes
          </button>
          <a href="<?= Url::to(['index']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
