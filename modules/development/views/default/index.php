<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Development Tasks';
$this->params['breadcrumbs'] = [['label' => 'Development']];

$statusColors = ['open'=>'secondary','in_progress'=>'primary','code_review'=>'warning','changes_requested'=>'danger','approved'=>'success','merged'=>'dark','testing'=>'info','completed'=>'success','rejected'=>'danger'];
$typeList = ['feature'=>'Feature','bug_fix'=>'Bug Fix','enhancement'=>'Enhancement','refactor'=>'Refactor','config'=>'Config','documentation'=>'Documentation'];
$priorityList = ['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'];
$filterStatus = Yii::$app->request->get('status');
$filterType   = Yii::$app->request->get('dev_type');
$filterPriority = Yii::$app->request->get('priority');
$filterAssigned = Yii::$app->request->get('assigned_to');
$filterSearch = Yii::$app->request->get('search');
$models = $dataProvider->getModels();
$totalEst = 0; $totalAct = 0;
foreach ($stats as $s) { $totalEst += $s['est']; $totalAct += $s['act']; }
?>
<div class="development-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Development Tasks</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= $dataProvider->totalCount ?> task(s)</p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= Url::to(['default/create']) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-plus"></i> New Task</a>
      <div class="btn-group">
        <a href="<?= Url::to(['default/index', 'view' => 'table']) ?>" class="btn-pf btn-pf-sm <?= $viewMode === 'table' ? 'btn-pf-primary' : 'btn-pf-secondary' ?>" title="Table View"><i class="fas fa-list"></i></a>
        <a href="<?= Url::to(['default/index', 'view' => 'kanban']) ?>" class="btn-pf btn-pf-sm <?= $viewMode === 'kanban' ? 'btn-pf-primary' : 'btn-pf-secondary' ?>" title="Kanban View"><i class="fas fa-columns"></i></a>
      </div>
      <a href="<?= Url::to(['default/report']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-chart-bar"></i> Report</a>
      <?php if ($user->isAdmin()): ?>
      <a href="<?= Url::to(['default/workflow-config']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-cog"></i> Workflow</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="stats-grid mb-3">
    <?php
    $statCards = [];
    foreach ($stats as $s) { $statCards[$s['status']] = $s; }
    ?>
    <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-tasks"></i></div><div><div class="stat-value"><?= $dataProvider->totalCount ?></div><div class="stat-label">Total Tasks</div></div></div>
    <div class="stat-card"><div class="stat-icon orange"><i class="fas fa-clock"></i></div><div><div class="stat-value"><?= $totalEst ?></div><div class="stat-label">Est. Hours</div></div></div>
    <div class="stat-card"><div class="stat-icon green"><i class="fas fa-check-circle"></i></div><div><div class="stat-value"><?= (int)($statCards['completed']['cnt'] ?? 0) ?></div><div class="stat-label">Completed</div></div></div>
    <div class="stat-card"><div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div><div><div class="stat-value"><?= (int)(($statCards['open']['cnt'] ?? 0) + ($statCards['in_progress']['cnt'] ?? 0)) ?></div><div class="stat-label">Active</div></div></div>
  </div>

  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="r" value="development/default/index">
        <input type="hidden" name="view" value="<?= $viewMode ?>">
        <div class="col-auto">
          <input type="text" name="search" class="pf-input" style="width:180px" placeholder="Search title..." value="<?= Html::encode($filterSearch ?: '') ?>">
        </div>
        <div class="col-auto">
          <select name="status" class="pf-select" style="width:130px" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach ($allStatuses as $st): ?>
            <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="dev_type" class="pf-select" style="width:120px" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach ($typeList as $k => $v): ?>
            <option value="<?= $k ?>" <?= $filterType === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="priority" class="pf-select" style="width:110px" onchange="this.form.submit()">
            <option value="">All Priority</option>
            <?php foreach ($priorityList as $k => $v): ?>
            <option value="<?= $k ?>" <?= $filterPriority === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <select name="assigned_to" class="pf-select" style="width:150px" onchange="this.form.submit()">
            <option value="">All Members</option>
            <?php foreach ($members as $m): ?>
            <option value="<?= $m['id'] ?>" <?= $filterAssigned == $m['id'] ? 'selected' : '' ?>><?= Html::encode($m['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <a href="<?= Url::to(['default/index', 'view' => $viewMode]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-times"></i> Clear</a>
        </div>
      </form>
    </div>
  </div>

  <?php if ($viewMode === 'kanban'): ?>
  <div id="kanbanContainer"><div class="empty-state" style="padding:24px"><i class="fas fa-spinner fa-spin"></i><p>Loading board…</p></div></div>
  <?php else: ?>
  <div class="pf-card">
    <div class="pf-card-body p-0">
      <?php if (empty($models)): ?>
      <div class="empty-state"><i class="fas fa-code"></i><p>No development tasks yet. Create a new task to get started.</p><a href="<?= Url::to(['default/create']) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-plus"></i> New Task</a></div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:80px"><?= $dataProvider->sort->link('dev_id') ?></th>
              <th><?= $dataProvider->sort->link('title') ?></th>
              <th style="width:90px"><?= $dataProvider->sort->link('dev_type', ['label' => 'Type']) ?></th>
              <th style="width:70px"><?= $dataProvider->sort->link('priority') ?></th>
              <th style="width:100px"><?= $dataProvider->sort->link('status') ?></th>
              <th style="width:120px"><?= $dataProvider->sort->link('assigned_to', ['label' => 'Assigned To']) ?></th>
              <th style="width:80px">Req</th>
              <th style="width:60px"><?= $dataProvider->sort->link('estimated_hours', ['label' => 'Est']) ?></th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($models as $dev): ?>
            <tr class="<?= $dev->isOverdue() ? 'table-danger' : '' ?>">
              <td><a href="<?= Url::to(['default/view', 'id' => $dev->id]) ?>" style="font-weight:600;color:var(--pf-primary);text-decoration:none"><?= Html::encode($dev->dev_id ?: $dev->getDevTaskId()) ?></a></td>
              <td>
                <div style="font-weight:500;font-size:13px"><?= Html::encode($dev->title) ?></div>
                <?php if ($dev->branch_name): ?><span style="font-size:10px;color:var(--text-muted)"><i class="fas fa-code-branch"></i> <?= Html::encode($dev->branch_name) ?></span><?php endif; ?>
              </td>
              <td style="font-size:11px"><?= $typeList[$dev->dev_type] ?? $dev->dev_type ?></td>
              <td><?= $dev->priorityBadge ?></td>
              <td>
                <span class="badge bg-<?= $statusColors[$dev->status] ?? 'secondary' ?>" style="font-size:10px"><?= ucwords(str_replace('_', ' ', $dev->status)) ?></span>
                <?php if ($dev->isOverdue()): ?><span class="badge bg-danger" style="font-size:9px">Overdue</span><?php endif; ?>
              </td>
              <td style="font-size:12px"><?= $dev->assignedTo ? Html::encode($dev->assignedTo->full_name) : '<span class="text-muted">-</span>' ?></td>
              <td style="font-size:11px"><?= $dev->requirement ? Html::encode($dev->requirement->req_id) : '-' ?></td>
              <td style="font-size:12px"><?= $dev->estimated_hours ?></td>
              <td>
                <div class="dropdown">
                  <button class="btn-pf btn-pf-secondary btn-pf-sm" data-bs-toggle="dropdown" title="Actions"><i class="fas fa-ellipsis-v"></i></button>
                  <ul class="dropdown-menu dropdown-menu-end" style="min-width:140px;font-size:13px">
                    <li><a class="dropdown-item" href="<?= Url::to(['default/view', 'id' => $dev->id]) ?>"><i class="fas fa-eye me-2"></i>View</a></li>
                    <li><a class="dropdown-item" href="<?= Url::to(['default/update', 'id' => $dev->id]) ?>"><i class="fas fa-edit me-2"></i>Edit</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <form method="post" action="<?= Url::to(['default/delete', 'id' => $dev->id]) ?>" onsubmit="return confirm('Delete this task?');" style="margin:0">
                        <button type="submit" class="dropdown-item" style="color:var(--pf-danger)"><i class="fas fa-trash me-2"></i>Delete</button>
                      </form>
                    </li>
                  </ul>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center p-3">
        <div style="font-size:12px;color:var(--text-muted)">Showing <?= $dataProvider->pagination->page * $dataProvider->pagination->pageSize + 1 ?> - <?= min(($dataProvider->pagination->page + 1) * $dataProvider->pagination->pageSize, $dataProvider->totalCount) ?> of <?= $dataProvider->totalCount ?></div>
        <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination pagination-sm mb-0'], 'linkOptions' => ['class' => 'page-link'], 'activePageCssClass' => 'active', 'disabledPageCssClass' => 'disabled', 'prevPageLabel' => '&laquo;', 'nextPageLabel' => '&raquo;']) ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  <?php if ($viewMode === 'kanban'): ?>
  fetch('<?= Url::to(['default/kanban']) ?>').then(function(r) { return r.text(); }).then(function(html) {
    document.getElementById('kanbanContainer').innerHTML = html;
  });
  <?php endif; ?>
});
</script>
