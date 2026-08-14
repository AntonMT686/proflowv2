<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Requirement Documents';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Documents']];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Requirement Documents</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= count($documents) ?> document(s)</p>
    </div>
    <a href="<?= Url::to(['default/upload-document']) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-upload"></i> Upload Document</a>
  </div>

  <?php if (empty($documents)): ?>
  <div class="pf-card">
    <div class="empty-state">
      <i class="fas fa-file-alt"></i>
      <p>No documents uploaded yet. Upload a requirement document to get started.</p>
      <a href="<?= Url::to(['default/upload-document']) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-upload"></i> Upload Document</a>
    </div>
  </div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($documents as $doc): ?>
    <div class="col-md-6 col-lg-4">
      <div class="pf-card h-100">
        <div class="pf-card-body">
          <div class="d-flex align-items-start gap-3 mb-3">
            <div style="width:44px;height:44px;border-radius:var(--radius-sm);background:rgba(59,79,232,0.1);display:flex;align-items:center;justify-content:center;color:var(--pf-primary);font-size:20px;flex-shrink:0">
              <i class="fas fa-file-alt"></i>
            </div>
            <div style="flex:1;min-width:0">
              <div style="font-weight:600;font-size:13px"><?= Html::encode($doc->title ?: $doc->file_name) ?></div>
              <?php if ($doc->description): ?>
              <div style="font-size:11px;color:var(--text-muted);margin-top:2px"><?= Html::encode($doc->description) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <div style="font-size:11px;color:var(--text-muted)">
            <div class="d-flex justify-content-between mb-1">
              <span>Status</span>
              <?php $dMap = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger']; ?>
              <span class="badge bg-<?= $dMap[$doc->status] ?? 'secondary' ?>"><?= ucfirst(str_replace('_', ' ', $doc->status)) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span>Version</span>
              <span><?= Html::encode($doc->version ?: '1.0') ?></span>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span>File</span>
              <span><?= Html::encode($doc->file_name) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span>Size</span>
              <span><?= $doc->file_size ? round($doc->file_size / 1024, 1) . ' KB' : '-' ?></span>
            </div>
            <div class="d-flex justify-content-between">
              <span>Uploaded by</span>
              <span><?= $doc->uploadedBy ? Html::encode($doc->uploadedBy->full_name) : '-' ?></span>
            </div>
          </div>
        </div>
        <div class="d-flex border-top" style="font-size:12px">
          <a href="<?= Url::to(['default/view-document', 'id' => $doc->id]) ?>" class="btn-pf btn-pf-secondary flex-fill" style="border-radius:0;border:none;justify-content:center"><i class="fas fa-eye"></i> View</a>
          <a href="<?= Url::to(['default/tag-requirements', 'docId' => $doc->id]) ?>" class="btn-pf btn-pf-secondary flex-fill" style="border-radius:0;border:none;border-left:1px solid var(--card-border);justify-content:center"><i class="fas fa-tag"></i> Tag Reqs</a>
          <?php if ($doc->file_path): ?>
          <a href="<?= Yii::getAlias('@web') . '/' . $doc->file_path ?>" class="btn-pf btn-pf-secondary flex-fill" style="border-radius:0;border:none;border-left:1px solid var(--card-border);justify-content:center" download title="Download"><i class="fas fa-download"></i></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
