<?php
/** @var yii\web\View $this */
/** @var array $stats */
/** @var array $recentUsers */
/** @var array $activeProjects */
/** @var array $activityLogs */
/** @var array $projectChartData */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Admin Dashboard';
$this->params['breadcrumbs'] = [['label' => 'Dashboard']];
?>
<div class="dashboard-admin">
  <div class="page-header">
    <div>
      <h4 class="mb-1">Administrator Dashboard</h4>
      <p class="text-muted mb-0">System overview and monitoring</p>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-users"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['total_users'] ?></div><div class="stat-label">Active Users</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-folder-open"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['total_projects'] ?></div><div class="stat-label">Active Projects</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange"><i class="fas fa-tasks"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['active_tasks'] ?></div><div class="stat-label">Active Tasks</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i class="fas fa-bug"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['open_defects'] ?></div><div class="stat-label">Open Defects</div></div>
    </div>
  </div>

  <div class="d-flex gap-3 mb-4 flex-wrap">
    <div class="pf-card flex-fill" style="min-width:0">
      <div class="pf-card-header">Active Projects</div>
      <div class="pf-card-body p-0">
        <?php if (empty($activeProjects)): ?>
          <div class="p-3 text-muted">No active projects.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="pf-table">
            <thead><tr><th>Project</th><th>Progress</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($activeProjects as $p): ?>
              <tr>
                <td><strong><?= Html::encode($p->name) ?></strong><br><small class="text-muted"><?= Html::encode($p->code) ?></small></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="pf-progress" style="width:80px"><div class="pf-progress-bar" style="width:<?= $p->progress ?>%"></div></div>
                    <span style="font-size:11px"><?= $p->progress ?>%</span>
                  </div>
                </td>
                <td><a href="#" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-eye"></i>View</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="pf-card flex-fill" style="min-width:0">
      <div class="pf-card-header">Recent Activity</div>
      <div class="pf-card-body p-0">
        <?php if (empty($activityLogs)): ?>
          <div class="p-3 text-muted">No activity recorded yet.</div>
        <?php else: ?>
          <?php foreach ($activityLogs as $log): ?>
          <div class="d-flex gap-2 px-3 py-2" style="border-bottom:1px solid var(--card-border)">
            <div style="font-size:12px"><?= Html::encode($log['description'] ?? '-') ?></div>
            <div style="font-size:10px;color:#999;margin-top:2px">
              <?= Html::encode($log['full_name'] ?? 'System') ?> &middot; <?= $log['created_at'] ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-header">Recent Users</div>
    <div class="pf-card-body p-0">
      <?php if (empty($recentUsers)): ?>
        <div class="p-3 text-muted">No users.</div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead><tr><th>Name</th><th>Role</th><th>Joined</th></tr></thead>
          <tbody>
            <?php foreach ($recentUsers as $u): ?>
            <tr>
              <td><strong><?= Html::encode($u->full_name) ?></strong></td>
              <td><?= $u->getRoleName() ?></td>
              <td><?= Yii::$app->formatter->asDate($u->created_at) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
