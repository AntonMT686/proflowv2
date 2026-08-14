<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Display Design';
$this->params['breadcrumbs'] = [['label' => 'Display Design']];

$statusMap = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','version_confirmed'=>'primary','rejected'=>'danger'];
$pageTypes = ['list'=>'#185FA5','form'=>'#854F0B','detail'=>'#0F6E56','dashboard'=>'#6A3D9A','report'=>'#C42828','popup'=>'#1A7A8A','wizard'=>'#E8A800'];
$currentStatus = Yii::$app->request->get('status');
$currentType   = Yii::$app->request->get('page_type');
$currentReq    = Yii::$app->request->get('req_id');
$models = $dataProvider->getModels();
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Display Design</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= $dataProvider->totalCount ?> design(s)</p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= Url::to(['default/create']) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-plus"></i> New Design</a>
      <a href="<?= Url::to(['default/review']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-check-circle"></i> Review</a>
    </div>
  </div>

  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="r" value="design/default/index">
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Search</label>
          <input type="text" name="search" class="pf-input" style="width:180px" value="<?= Html::encode(Yii::$app->request->get('search', '')) ?>" placeholder="Search...">
        </div>
        <div class="col-auto">
          <select name="status" class="pf-select" style="width:150px" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['draft'=>'Draft','under_review'=>'Under Review','approved'=>'Approved','version_confirmed'=>'Version Confirmed','rejected'=>'Rejected'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $currentStatus === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="page_type" class="pf-select" style="width:140px" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach (['list'=>'List','form'=>'Form','detail'=>'Detail','dashboard'=>'Dashboard','report'=>'Report','popup'=>'Popup','wizard'=>'Wizard'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $currentType === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="req_id" class="pf-select" style="width:200px" onchange="this.form.submit()">
            <option value="">All Requirements</option>
            <?php foreach ($requirements as $r): ?>
            <option value="<?= $r->id ?>" <?= $currentReq == $r->id ? 'selected' : '' ?>><?= Html::encode($r->req_id . ' - ' . mb_substr($r->title, 0, 40)) ?></option>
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
      <?php if (empty($models)): ?>
      <div class="empty-state">
        <i class="fas fa-paint-brush"></i>
        <p>No display designs created yet. Create a new design linked to a requirement.</p>
        <a href="<?= Url::to(['default/create']) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-plus"></i> New Design</a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:80px"><?= $dataProvider->sort->link('id', ['label' => 'Design ID']) ?></th>
              <th><?= $dataProvider->sort->link('page_name', ['label' => 'Page Name']) ?></th>
              <th style="width:100px"><?= $dataProvider->sort->link('page_type', ['label' => 'Page Type']) ?></th>
              <th style="width:60px"><?= $dataProvider->sort->link('version', ['label' => 'Ver']) ?></th>
              <th style="width:100px"><?= $dataProvider->sort->link('status') ?></th>
              <th style="width:130px">Requirement</th>
              <th style="width:90px">Widgets</th>
              <th style="width:90px">Artifacts</th>
              <th style="width:120px"><?= $dataProvider->sort->link('created_at', ['label' => 'Created']) ?></th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($models as $dd): ?>
            <?php $wc = $dd->getWidgets()->count(); ?>
            <?php $ac = $dd->getArtifactsCount(); ?>
            <tr>
              <td><a href="<?= Url::to(['default/view', 'id' => $dd->id]) ?>" style="font-weight:600;color:var(--pf-primary);text-decoration:none"><?= Html::encode($dd->getDesignId()) ?></a></td>
              <td style="font-weight:500;font-size:13px"><?= Html::encode($dd->page_name) ?></td>
              <td><span style="color:<?= $pageTypes[$dd->page_type] ?? '#6c757d' ?>;font-size:12px"><?= ucfirst($dd->page_type) ?></span></td>
              <td style="font-size:12px"><?= Html::encode($dd->version ?: '1.0') ?></td>
              <td><?= $dd->statusBadge ?></td>
              <td style="font-size:12px"><?= $dd->requirement ? Html::encode($dd->requirement->req_id) : '<span class="text-muted">-</span>' ?></td>
              <td><span class="badge bg-info"><?= $wc ?></span></td>
              <td><span class="badge bg-primary"><?= $ac ?></span></td>
              <td style="font-size:11px">
                <div><?= $dd->createdBy ? Html::encode($dd->createdBy->full_name) : '-' ?></div>
                <div style="color:var(--text-muted)"><?= date('d-m-Y', strtotime($dd->created_at)) ?></div>
              </td>
              <td>
                <a href="<?= Url::to(['default/view', 'id' => $dd->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="View"><i class="fas fa-eye"></i></a>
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
