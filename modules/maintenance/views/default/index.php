<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'Maintenance';
$this->params['breadcrumbs'][] = 'Maintenance';

$typeLabels = ['bug_fix' => 'Bug Fix', 'update' => 'Update', 'performance' => 'Performance', 'adaptation' => 'Adaptation'];
$typeColors = ['bug_fix' => '#dc3545', 'update' => '#0d6efd', 'performance' => '#198754', 'adaptation' => '#ffc107'];
$severityColors = ['minor' => '#6c757d', 'major' => '#fd7e14', 'critical' => '#dc3545', 'blocker' => '#dc3545'];
$statusColors = [
    'reported' => '#6c757d', 'under_investigation' => '#0d6efd',
    'in_progress' => '#ffc107', 'testing' => '#0dcaf0',
    'resolved' => '#198754', 'verified' => '#0d6efd', 'closed' => '#6c757d',
];
?>
<div class="report-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0"><i class="fas fa-tools" style="color:#1A7A8A"></i> Maintenance</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['report']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-chart-bar"></i> Report</a>
      <a href="<?= Url::to(['create']) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-plus"></i> Report Issue</a>
    </div>
  </div>

  <div class="stats-grid mb-3">
    <div class="stat-card"><div class="stat-value"><?= (int)$stats['total'] ?></div><div class="stat-label">Total</div></div>
    <div class="stat-card"><div class="stat-value"><?= (int)$stats['active'] ?></div><div class="stat-label">Active</div></div>
    <div class="stat-card"><div class="stat-value"><?= (int)$stats['resolved'] ?></div><div class="stat-label">Resolved</div></div>
    <div class="stat-card"><div class="stat-value" style="color:#dc3545"><?= (int)$stats['critical_count'] ?></div><div class="stat-label">Critical</div></div>
  </div>

  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Status</label>
          <select name="status" class="pf-select" style="width:130px" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach (['reported','under_investigation','in_progress','testing','resolved','verified','closed'] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Type</label>
          <select name="type" class="pf-select" style="width:120px" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach ($typeLabels as $k => $v): ?>
            <option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Severity</label>
          <select name="severity" class="pf-select" style="width:110px" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach (['minor','major','critical','blocker'] as $s): ?>
            <option value="<?= $s ?>" <?= $severity === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Priority</label>
          <select name="priority" class="pf-select" style="width:110px" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach (['low','medium','high','critical'] as $p): ?>
            <option value="<?= $p ?>" <?= $priority === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Search</label>
          <input type="text" name="search" class="pf-input" style="width:180px" value="<?= Html::encode($search) ?>" placeholder="Search title/description...">
        </div>
        <div class="col-auto">
          <button type="submit" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-search"></i></button>
          <a href="<?= Url::to(['index']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">Clear</a>
        </div>
      </form>
    </div>
  </div>

  <?php if ($dataProvider->totalCount > 0): ?>
  <div class="pf-card">
    <div class="pf-table-responsive">
      <table class="pf-table">
        <thead>
          <tr>
            <th style="width:50px">ID</th>
            <th>Title</th>
            <th style="width:80px">Type</th>
            <th style="width:70px">Severity</th>
            <th style="width:70px">Priority</th>
            <th style="width:100px">Status</th>
            <th style="width:80px">Linked Task</th>
            <th style="width:120px">Assigned To</th>
            <th style="width:90px">Reported</th>
            <th style="width:60px"></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dataProvider->getModels() as $m): ?>
          <tr class="<?= in_array($m->severity, ['critical','blocker']) && !in_array($m->status, ['resolved','verified','closed']) ? 'table-danger' : '' ?>">
            <td style="font-size:11px">#<?= $m->id ?></td>
            <td>
              <a href="<?= Url::to(['view', 'id' => $m->id]) ?>" style="font-weight:500;color:var(--text);text-decoration:none">
                <?= Html::encode($m->title) ?>
              </a>
            </td>
            <td>
              <span class="badge" style="background:<?= $typeColors[$m->maintenance_type] ?? '#6c757d' ?>;font-size:10px">
                <i class="fas <?= $m->maintenance_type === 'bug_fix' ? 'fa-bug' : ($m->maintenance_type === 'update' ? 'fa-sync' : ($m->maintenance_type === 'performance' ? 'fa-tachometer-alt' : 'fa-arrows-alt')) ?>"></i>
                <?= $typeLabels[$m->maintenance_type] ?? $m->maintenance_type ?>
              </span>
            </td>
            <td style="font-size:12px;color:<?= $severityColors[$m->severity] ?? '#6c757d' ?>;font-weight:500"><?= ucfirst($m->severity) ?></td>
            <td><?= $m->getPriorityBadge() ?></td>
            <td><span class="badge" style="background:<?= $statusColors[$m->status] ?? '#6c757d' ?>;font-size:10px"><?= ucwords(str_replace('_', ' ', $m->status)) ?></span></td>
            <td style="font-size:11px"><?= $m->task ? Html::a(Html::encode($m->task->title), ['/task/view', 'id' => $m->task->id], ['style' => 'text-decoration:none']) : '-' ?></td>
            <td style="font-size:12px"><?= $m->assignedTo ? Html::encode($m->assignedTo->full_name) : '<span class="text-muted">Unassigned</span>' ?></td>
            <td style="font-size:11px;white-space:nowrap"><?= $m->reportedBy ? Html::encode($m->reportedBy->full_name) : '-' ?></td>
            <td>
              <a href="<?= Url::to(['view', 'id' => $m->id]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary" style="padding:2px 8px" title="View"><i class="fas fa-eye"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($dataProvider->pagination->pageCount > 1): ?>
    <div style="padding:10px 16px;border-top:1px solid var(--card-border)">
      <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'maxButtonCount' => 5]) ?>
    </div>
    <?php endif; ?>
  </div>
  <?php else: ?>
  <div class="pf-card">
    <div class="empty-state">
      <i class="fas fa-tools"></i>
      <p>No maintenance records found.</p>
      <a href="<?= Url::to(['create']) ?>" class="btn-pf btn-pf-primary btn-pf-sm">Report Issue</a>
    </div>
  </div>
  <?php endif; ?>
</div>
