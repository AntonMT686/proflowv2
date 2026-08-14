<?php
/** @var yii\web\View $this */
/** @var app\models\Project $project */
/** @var array $stats */
/** @var array $recentTasks */
/** @var array $tasksByPhase */
/** @var array $taskProgress */
/** @var array $teamWorkload */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'PM Dashboard';
$this->params['breadcrumbs'] = [['label' => 'Dashboard']];
?>
<div class="dashboard-pm">
  <div class="page-header">
    <div>
      <h4 class="mb-1">Project Manager Dashboard</h4>
      <p class="text-muted mb-0"><?= Html::encode($project->name) ?> (<?= Html::encode($project->code) ?>)</p>
    </div>
    <div class="d-flex gap-2">
      <span class="badge bg-<?= $project->status === 'active' ? 'success' : 'secondary' ?>" style="font-size:12px;padding:6px 14px">
        <?= ucfirst($project->status) ?>
      </span>
      <span class="badge bg-info" style="font-size:12px;padding:6px 14px">
        <?= $project->progress ?>% Complete
      </span>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-tasks"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['total_tasks'] ?></div><div class="stat-label">Total Tasks</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['completed_tasks'] ?></div><div class="stat-label">Completed</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange"><i class="fas fa-spinner"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['in_progress_tasks'] ?></div><div class="stat-label">In Progress</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-folder-open"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['open_tasks'] ?></div><div class="stat-label">Open</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['overdue_tasks'] ?></div><div class="stat-label">Overdue</div></div>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-file-alt"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['total_req'] ?></div><div class="stat-label">Requirements</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-bug"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['total_defects'] ?></div><div class="stat-label">Defects</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon purple"><i class="fas fa-users"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['team_members'] ?></div><div class="stat-label">Team Members</div></div>
    </div>
  </div>

  <div class="d-flex gap-3 mb-4 flex-wrap">
    <div class="pf-card flex-fill" style="min-width:0">
      <div class="pf-card-header">Recent Tasks</div>
      <div class="pf-card-body p-0">
        <?php if (empty($recentTasks)): ?>
          <div class="p-3 text-muted">No tasks yet.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="pf-table">
            <thead><tr><th>Task</th><th>Status</th><th>Assignee</th></tr></thead>
            <tbody>
              <?php foreach ($recentTasks as $t): ?>
              <tr>
                <td><a href="<?= Url::to(['task/view','id'=>$t->id]) ?>" style="color:var(--pf-primary);text-decoration:none;font-weight:500"><?= Html::encode($t->title) ?></a></td>
                <td><?= $t->statusBadge ?></td>
                <td><?= $t->assignedTo ? Html::encode($t->assignedTo->full_name) : '-' ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="pf-card flex-fill" style="min-width:0">
      <div class="pf-card-header">Team Workload</div>
      <div class="pf-card-body p-0">
        <?php if (empty($teamWorkload)): ?>
          <div class="p-3 text-muted">No team data.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="pf-table">
            <thead><tr><th>Member</th><th>Total</th><th>Active</th><th>Done</th></tr></thead>
            <tbody>
              <?php foreach ($teamWorkload as $w): ?>
              <tr>
                <td><strong><?= Html::encode($w['full_name']) ?></strong></td>
                <td><?= $w['total_tasks'] ?></td>
                <td><?= $w['in_progress'] ?></td>
                <td><?= $w['completed'] ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if (!empty($moduleProgress)): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-header d-flex justify-content-between align-items-center">
      <span>Project Progress</span>
      <a href="<?= Url::to(['/report/default/progress']) ?>" class="btn-pf btn-pf-sm btn-pf-outline"><i class="fas fa-external-link-alt"></i> Full Report</a>
    </div>
    <div class="pf-card-body">
      <div class="d-flex gap-3 flex-wrap">
        <?php foreach ($moduleProgress as $m): ?>
        <?php $pct = $m['total_tasks'] > 0 ? round(($m['completed_tasks'] / $m['total_tasks']) * 100) : 0; ?>
        <div class="d-flex align-items-center gap-3 p-3 rounded" style="background:#f8f9fa;flex:1;min-width:200px">
          <div style="width:42px;height:42px;border-radius:10px;background:<?= $m['color'] ?? '#6c757d' ?>20;display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="fas <?= $m['icon'] ?? 'fa-tasks' ?>" style="color:<?= $m['color'] ?? '#6c757d' ?>;font-size:18px"></i>
          </div>
          <div style="flex:1;min-width:0">
            <div style="font-size:13px;font-weight:600;margin-bottom:2px"><?= Html::encode($m['name']) ?></div>
            <div class="d-flex align-items-center gap-2" style="font-size:11px;color:#666">
              <div class="pf-progress" style="flex:1;height:6px">
                <div class="pf-progress-bar" style="width:<?= $pct ?>%"></div>
              </div>
              <span style="font-weight:600;font-size:12px"><?= $pct ?>%</span>
            </div>
            <div style="font-size:10px;color:#999;margin-top:2px"><?= $m['completed_tasks'] ?>/<?= $m['total_tasks'] ?> tasks</div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($tasksByPhase)): ?>
  <div class="pf-card">
    <div class="pf-card-header">Tasks by Phase</div>
    <div class="pf-card-body">
      <div class="d-flex gap-3 flex-wrap">
        <?php foreach ($tasksByPhase as $p): ?>
        <div class="d-flex align-items-center gap-2 p-2 rounded" style="background:#f8f9fa;flex:1;min-width:150px">
          <div style="width:4px;height:32px;border-radius:2px;background:<?= $p['color'] ?? '#6c757d' ?>"></div>
          <div>
            <div style="font-size:12px;font-weight:600"><?= Html::encode($p['name']) ?></div>
            <div style="font-size:11px;color:#666">
              <?= $p['completed'] ?>/<?= $p['total'] ?> done
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
