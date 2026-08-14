<?php
use yii\helpers\Html;
use yii\helpers\Url;
use app\models\UserManual;

$this->title = 'Upload User Manual';
$this->params['breadcrumbs'] = [
    ['label' => 'Admin', 'url' => ['default/index']],
    ['label' => 'User Manuals', 'url' => ['index']],
    ['label' => 'Upload'],
];
$moduleOptions = UserManual::getModuleOptions();
$projects = \app\models\Project::find()->where(['status' => ['planning','active']])->all();
?>
<div class="admin-page">
  <div class="page-header">
    <h4 class="page-title mb-0">Upload User Manual</h4>
    <p class="page-subtitle">Upload documentation for project users</p>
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

        <?php if ($user->isAdmin() && !$project): ?>
        <div class="pf-field-group mb-3">
          <label class="pf-label">Project <span class="text-danger">*</span></label>
          <select name="UserManual[project_id]" class="pf-select" required>
            <option value="">-- Select Project --</option>
            <?php foreach ($projects as $p): ?>
            <option value="<?= $p->id ?>" <?= $model->project_id == $p->id ? 'selected' : '' ?>>
              <?= Html::encode($p->name) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Title <span class="text-danger">*</span></label>
          <input type="text" name="UserManual[title]" class="pf-input" value="<?= Html::encode($model->title) ?>" required
                 placeholder="e.g. Getting Started Guide">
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
              <input type="text" name="UserManual[version]" class="pf-input" value="<?= Html::encode($model->version ?: '1.0') ?>"
                     placeholder="1.0">
            </div>
          </div>
        </div>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Description</label>
          <textarea name="UserManual[description]" class="pf-textarea" rows="3"
                    placeholder="Brief description of this manual"><?= Html::encode($model->description) ?></textarea>
        </div>

        <div class="pf-field-group mb-3">
          <label class="pf-label">File <span class="text-danger">*</span></label>
          <input type="file" name="UserManual[file_name]" class="pf-input" required accept=".pdf,.doc,.docx,.xls,.xlsx">
          <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
            Allowed formats: PDF, Word (.doc, .docx), Excel (.xls, .xlsx)
          </div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn-pf btn-pf-primary">
            <i class="fas fa-upload"></i> Upload
          </button>
          <a href="<?= Url::to(['index']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
