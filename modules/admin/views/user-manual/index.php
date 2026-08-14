<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
use app\models\UserManual;

$this->title = 'User Manuals';
$this->params['breadcrumbs'] = [['label' => 'Admin', 'url' => ['default/index']], ['label' => 'User Manuals']];

$moduleOptions = UserManual::getModuleOptions();
$currentModule = Yii::$app->request->get('module');
$currentActive = Yii::$app->request->get('active', '');
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">User Manuals</h4>
      <p class="page-subtitle">Upload and manage project documentation</p>
    </div>
    <div>
      <a href="<?= Url::to(['create']) ?>" class="btn-pf btn-pf-primary">
        <i class="fas fa-upload"></i> Upload Manual
      </a>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <form method="get" class="row g-2 align-items-end mb-3">
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Search</label>
          <input type="text" name="search" class="pf-input" style="width:180px" value="<?= Html::encode(Yii::$app->request->get('search', '')) ?>" placeholder="Search...">
        </div>
        <div class="col-auto">
          <select name="module" class="pf-select" onchange="this.form.submit()">
            <option value="">All Modules</option>
            <?php foreach ($moduleOptions as $val => $label): ?>
            <option value="<?= $val ?>" <?= $currentModule === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="active" class="pf-select" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="1" <?= $currentActive === '1' ? 'selected' : '' ?>>Active</option>
            <option value="0" <?= $currentActive === '0' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <div class="col-auto">
          <a href="<?= Url::to(['index']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">Clear</a>
        </div>
      </form>

      <?php if ($dataProvider->totalCount > 0): ?>
      <div class="pf-table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th><?= $dataProvider->sort->link('title') ?></th>
              <th><?= $dataProvider->sort->link('module') ?></th>
              <th><?= $dataProvider->sort->link('file_name', ['label' => 'File']) ?></th>
              <th><?= $dataProvider->sort->link('version') ?></th>
              <th><?= $dataProvider->sort->link('file_size', ['label' => 'Size']) ?></th>
              <th><?= $dataProvider->sort->link('is_active', ['label' => 'Status']) ?></th>
              <th><?= $dataProvider->sort->link('allow_download', ['label' => 'Download']) ?></th>
              <th>Uploaded By</th>
              <th><?= $dataProvider->sort->link('created_at', ['label' => 'Date']) ?></th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->models as $m): ?>
            <tr>
              <td>
                <div class="fw-600"><?= Html::encode($m->title) ?></div>
                <?php if ($m->description): ?>
                <div style="font-size:11px;color:var(--text-muted);max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                  <?= Html::encode($m->description) ?>
                </div>
                <?php endif; ?>
              </td>
              <td><span class="badge bg-secondary"><?= $m->getModuleLabel() ?></span></td>
              <td>
                <div style="display:flex;align-items:center;gap:6px">
                  <i class="<?= $m->getFileIcon() ?>" style="color:<?= $m->getFileColor() ?>;font-size:16px"></i>
                  <span style="font-size:12px"><?= Html::encode($m->file_name) ?></span>
                </div>
              </td>
              <td><span class="badge bg-light text-dark">v<?= Html::encode($m->version) ?></span></td>
              <td style="font-size:12px"><?= $m->getFileSizeFormatted() ?></td>
              <td>
                <a href="<?= Url::to(['toggle', 'id' => $m->id]) ?>" class="text-decoration-none">
                  <?php if ($m->is_active): ?>
                  <span class="badge bg-success"><i class="fas fa-check"></i> Active</span>
                  <?php else: ?>
                  <span class="badge bg-secondary"><i class="fas fa-times"></i> Inactive</span>
                  <?php endif; ?>
                </a>
              </td>
              <td>
                <a href="<?= Url::to(['toggle-download', 'id' => $m->id]) ?>" class="text-decoration-none">
                  <?php if ($m->allow_download): ?>
                  <span class="badge bg-info"><i class="fas fa-download"></i> Allowed</span>
                  <?php else: ?>
                  <span class="badge bg-warning"><i class="fas fa-ban"></i> Restricted</span>
                  <?php endif; ?>
                </a>
              </td>
              <td style="font-size:12px"><?= Html::encode($m->uploadedBy ? $m->uploadedBy->full_name : '') ?></td>
              <td style="font-size:12px;white-space:nowrap"><?= Yii::$app->formatter->asDate($m->created_at) ?></td>
              <td>
                <div class="d-flex gap-1">
                  <a href="<?= Url::to(['download', 'id' => $m->id]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary" title="Download" target="_blank">
                    <i class="fas fa-download"></i>
                  </a>
                  <a href="<?= Url::to(['update', 'id' => $m->id]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary" title="Edit">
                    <i class="fas fa-edit"></i>
                  </a>
                  <a href="<?= Url::to(['delete', 'id' => $m->id]) ?>" class="btn-pf btn-pf-sm btn-pf-danger" title="Delete"
                     data-confirm="Delete this manual?" data-method="post">
                    <i class="fas fa-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center mt-3">
        <div style="font-size:12px;color:var(--text-muted)">
          Showing <?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + 1 ?>
          - <?= min(($dataProvider->pagination->page + 1) * $dataProvider->pagination->pageSize, $dataProvider->totalCount) ?>
          of <?= $dataProvider->totalCount ?>
        </div>
        <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination pagination-sm mb-0']]) ?>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-file-upload"></i>
        <p>No user manuals uploaded yet.</p>
        <a href="<?= Url::to(['create']) ?>" class="btn-pf btn-pf-primary btn-pf-sm">Upload First Manual</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
