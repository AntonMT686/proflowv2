<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Requirement Analysis';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Analysis']];

$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
$typeList = ['functional'=>'#185FA5','non_functional'=>'#854F0B','business'=>'#0F6E56','technical'=>'#6A3D9A','user_story'=>'#C42828'];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Requirement Analysis</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= count($requirements) ?> pending analysis</p>
    </div>
    <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-list"></i> All Requirements</a>
  </div>

  <?php if (empty($requirements)): ?>
  <div class="pf-card">
    <div class="empty-state">
      <i class="fas fa-check-circle"></i>
      <p>All requirements have been analyzed. Proceed to review or start from documents.</p>
      <div class="d-flex gap-2 justify-content-center mt-2">
        <a href="<?= Url::to(['default/review']) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-user-check"></i> Proceed to Review</a>
        <a href="<?= Url::to(['default/documents']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-file-upload"></i> Upload Document</a>
      </div>
    </div>
  </div>
  <?php else: ?>
  <div class="pf-card">
    <div class="pf-card-header">
      <span>Requirements Pending Analysis <span class="badge bg-warning ms-1"><?= count($requirements) ?></span></span>
    </div>
    <div class="pf-card-body p-0">
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:80px">Req ID</th>
              <th>Title</th>
              <th style="width:100px">Type</th>
              <th style="width:70px">Priority</th>
              <th style="width:90px">Status</th>
              <th style="width:120px">Document</th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($requirements as $req): ?>
            <tr>
              <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($req->req_id) ?></span></td>
              <td>
                <div style="font-weight:500;font-size:13px"><?= Html::encode($req->title) ?></div>
                <?php if ($req->description): ?>
                <div style="font-size:11px;color:var(--text-muted);max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode(mb_substr($req->description, 0, 100)) ?></div>
                <?php endif; ?>
              </td>
              <td><span style="color:<?= $typeList[$req->req_type] ?? '#6c757d' ?>;font-size:12px"><?= ucfirst(str_replace('_', ' ', $req->req_type)) ?></span></td>
              <td><span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$req->priority] ?? 'secondary' ?>"><?= ucfirst($req->priority) ?></span></td>
              <td><span class="badge bg-<?= $statusMap[$req->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $req->status)) ?></span></td>
              <td style="font-size:12px"><?= $req->document ? Html::encode($req->document->title ?: $req->document->file_name) : '-' ?></td>
              <td>
                <a href="<?= Url::to(['default/analyze', 'id' => $req->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-search"></i> Analyze</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
