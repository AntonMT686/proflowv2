<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Requirements';
$this->params['breadcrumbs'] = [['label' => 'Requirements']];

$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
$typeMap = ['functional'=>'#185FA5','non_functional'=>'#854F0B','business'=>'#0F6E56','technical'=>'#6A3D9A','user_story'=>'#C42828'];
$currentType = Yii::$app->request->get('req_type');
$currentStatus = Yii::$app->request->get('status');
$currentDoc = Yii::$app->request->get('document_id');
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Requirements</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= Url::to(['default/documents']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-file-upload"></i> Documents</a>
      <a href="<?= Url::to(['default/analysis']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-search"></i> Analysis</a>
      <a href="<?= Url::to(['default/review']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-check-circle"></i> Review</a>
      <a href="<?= Url::to(['default/baseline']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-bookmark"></i> Baseline</a>
      <a href="<?= Url::to(['default/rtm']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-table"></i> RTM</a>
      <a href="<?= Url::to(['default/prefixes']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="Tag Prefixes"><i class="fas fa-tags"></i></a>
    </div>
  </div>

  <!-- Workflow Summary -->
  <?php
  $statusCounts = Yii::$app->db->createCommand(
    'SELECT status, COUNT(*) as cnt FROM requirements WHERE project_id = :pid GROUP BY status',
    [':pid' => $project->id]
  )->queryAll();
  $counts = array_column($statusCounts, 'cnt', 'status');
  $docCount = Yii::$app->db->createCommand(
    'SELECT COUNT(*) FROM requirement_documents WHERE project_id = :pid',
    [':pid' => $project->id]
  )->queryScalar();
  ?>
  <div class="row g-2 mb-3">
    <div class="col">
      <div class="pf-card text-center" style="padding:12px">
        <div style="font-size:22px;font-weight:700;color:var(--pf-primary)"><?= (int)$docCount ?></div>
        <div style="font-size:11px;color:var(--text-muted)">Documents</div>
      </div>
    </div>
    <div class="col">
      <div class="pf-card text-center" style="padding:12px">
        <div style="font-size:22px;font-weight:700;color:#6c757d"><?= (int)($counts['draft'] ?? 0) ?></div>
        <div style="font-size:11px;color:var(--text-muted)">Draft</div>
      </div>
    </div>
    <div class="col">
      <div class="pf-card text-center" style="padding:12px">
        <div style="font-size:22px;font-weight:700;color:#0dcaf0"><?= (int)($counts['under_analysis'] ?? 0) ?></div>
        <div style="font-size:11px;color:var(--text-muted)">Analysis</div>
      </div>
    </div>
    <div class="col">
      <div class="pf-card text-center" style="padding:12px">
        <div style="font-size:22px;font-weight:700;color:#ffc107"><?= (int)($counts['under_review'] ?? 0) ?></div>
        <div style="font-size:11px;color:var(--text-muted)">Review</div>
      </div>
    </div>
    <div class="col">
      <div class="pf-card text-center" style="padding:12px">
        <div style="font-size:22px;font-weight:700;color:#198754"><?= (int)($counts['approved'] ?? 0) ?></div>
        <div style="font-size:11px;color:var(--text-muted)">Approved</div>
      </div>
    </div>
    <div class="col">
      <div class="pf-card text-center" style="padding:12px">
        <div style="font-size:22px;font-weight:700;color:#0d6efd"><?= (int)($counts['baselined'] ?? 0) ?></div>
        <div style="font-size:11px;color:var(--text-muted)">Baselined</div>
      </div>
    </div>
    <div class="col">
      <div class="pf-card text-center" style="padding:12px">
        <div style="font-size:22px;font-weight:700;color:#dc3545"><?= (int)($counts['rejected'] ?? 0) ?></div>
        <div style="font-size:11px;color:var(--text-muted)">Rejected</div>
      </div>
    </div>
    <!-- AI placeholder -->
    <div class="col">
      <div class="pf-card text-center" style="padding:12px;border:1px dashed #6f42c1">
        <div style="font-size:22px;font-weight:700;color:#6f42c1"><i class="fas fa-robot"></i></div>
        <div style="font-size:11px;color:#6f42c1">AI Analyze</div>
      </div>
    </div>
  </div>

  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="r" value="requirement/default/index">
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Search</label>
          <input type="text" name="search" class="pf-input" style="width:180px" value="<?= Html::encode(Yii::$app->request->get('search', '')) ?>" placeholder="Search...">
        </div>
        <div class="col-auto">
          <select name="req_type" class="pf-select" style="width:150px" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach (['functional'=>'Functional','non_functional'=>'Non-Functional','business'=>'Business','technical'=>'Technical','user_story'=>'User Story'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $currentType === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="status" class="pf-select" style="width:150px" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['draft'=>'Draft','under_analysis'=>'Under Analysis','under_review'=>'Under Review','approved'=>'Approved','baselined'=>'Baselined','rejected'=>'Rejected','deferred'=>'Deferred'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $currentStatus === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="document_id" class="pf-select" style="width:200px" onchange="this.form.submit()">
            <option value="">All Documents</option>
            <?php foreach ($documents as $d): ?>
            <option value="<?= $d->id ?>" <?= $currentDoc == $d->id ? 'selected' : '' ?>><?= Html::encode($d->title ?: $d->file_name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-times"></i> Clear</a>
        </div>
      </form>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body p-0">
      <?php $models = $dataProvider->getModels(); ?>
      <?php if (empty($models)): ?>
      <div class="empty-state">
        <i class="fas fa-file-alt"></i>
        <p>No requirements found. Upload a document and tag requirements to get started.</p>
        <a href="<?= Url::to(['default/documents']) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-file-upload"></i> Upload Document</a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:90px"><?= $dataProvider->sort->link('req_id') ?></th>
              <th><?= $dataProvider->sort->link('title') ?></th>
              <th style="width:110px"><?= $dataProvider->sort->link('req_type', ['label' => 'Type']) ?></th>
              <th style="width:80px"><?= $dataProvider->sort->link('priority') ?></th>
              <th style="width:100px"><?= $dataProvider->sort->link('status') ?></th>
              <th style="width:60px"><?= $dataProvider->sort->link('version', ['label' => 'Ver']) ?></th>
              <th style="width:120px">Document</th>
              <th style="width:120px"><?= $dataProvider->sort->link('created_at', ['label' => 'Created']) ?></th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($models as $req): ?>
            <tr>
              <td><a href="<?= Url::to(['default/view', 'id' => $req->id]) ?>" style="font-weight:600;color:var(--pf-primary);text-decoration:none"><?= Html::encode($req->req_id) ?></a></td>
              <td>
                <div style="font-weight:500;font-size:13px"><?= Html::encode($req->title) ?></div>
                <?php if ($req->description): ?>
                <div style="font-size:11px;color:var(--text-muted);max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode(mb_substr($req->description, 0, 120)) ?></div>
                <?php endif; ?>
              </td>
              <td><span style="color:<?= $typeMap[$req->req_type] ?? '#6c757d' ?>;font-size:12px"><?= ucfirst(str_replace('_', ' ', $req->req_type)) ?></span></td>
              <td>
                <?php $pMap = ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger']; ?>
                <span class="badge bg-<?= $pMap[$req->priority] ?? 'secondary' ?>"><?= ucfirst($req->priority) ?></span>
              </td>
              <td><span class="badge bg-<?= $statusMap[$req->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $req->status)) ?></span></td>
              <td style="font-size:12px"><?= Html::encode($req->version ?: '1.0') ?></td>
              <td style="font-size:12px"><?= $req->document ? Html::encode($req->document->title ?: $req->document->file_name) : '<span class="text-muted">-</span>' ?></td>
              <td style="font-size:11px">
                <div><?= $req->createdBy ? Html::encode($req->createdBy->full_name) : '-' ?></div>
                <div style="color:var(--text-muted)"><?= date('d-m-Y', strtotime($req->created_at)) ?></div>
              </td>
              <td>
                <a href="<?= Url::to(['default/view', 'id' => $req->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="View"><i class="fas fa-eye"></i></a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center p-3">
        <div style="font-size:12px;color:var(--text-muted)">
          Showing <?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + 1 ?> - <?= min(($dataProvider->pagination->page + 1) * $dataProvider->pagination->pageSize, $dataProvider->totalCount) ?> of <?= $dataProvider->totalCount ?>
        </div>
        <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination pagination-sm mb-0'], 'linkOptions' => ['class' => 'page-link'], 'activePageCssClass' => 'active', 'disabledPageCssClass' => 'disabled', 'prevPageLabel' => '&laquo;', 'nextPageLabel' => '&raquo;']) ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
