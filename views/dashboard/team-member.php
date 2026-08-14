<?php
/** @var yii\web\View $this */
/** @var app\models\Project $project */
/** @var array $stats */
/** @var array $myTasks */
/** @var array $completedTasks */
/** @var app\models\User $user */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Dashboard';
$this->params['breadcrumbs'] = [['label' => 'Dashboard']];
?>
<div class="dashboard-team-member">
  <div class="page-header">
    <div>
      <h4 class="mb-1">My Dashboard</h4>
      <p class="text-muted mb-0"><?= Html::encode($project->name) ?></p>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-tasks"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['my_tasks'] ?></div><div class="stat-label">My Tasks</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-spinner"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['in_progress'] ?></div><div class="stat-label">In Progress</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-check-circle"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['completed_today'] ?></div><div class="stat-label">Completed Today</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i class="fas fa-clock"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['overdue'] ?></div><div class="stat-label">Overdue</div></div>
    </div>
  </div>

  <div class="d-flex gap-3 flex-wrap">
    <div class="pf-card flex-fill" style="min-width:0;flex:1.4">
      <div class="pf-card-header">Active Tasks</div>
      <div class="pf-card-body">
        <?php if (empty($myTasks)): ?>
          <div class="p-3 text-muted">No active tasks.</div>
        <?php else: ?>
          <?php foreach ($myTasks as $t): ?>
          <a href="<?= Url::to(['task/view','id'=>$t->id]) ?>"
             style="display:block;padding:12px 0;border-bottom:1px solid var(--card-border);text-decoration:none;color:inherit">
            <div style="font-size:13px;font-weight:500;color:var(--text-primary)"><?= Html::encode($t->title) ?></div>
            <div class="d-flex align-items-center gap-2 mt-1">
              <?= $t->statusBadge ?><?= $t->priorityBadge ?>
              <small class="<?= $t->isOverdue() ? 'text-danger' : 'text-muted' ?>" style="margin-left:auto">
                <?= Yii::$app->formatter->asDate($t->due_date) ?>
              </small>
            </div>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="pf-card flex-fill" style="min-width:0">
      <div class="pf-card-header">Recently Completed</div>
      <div class="pf-card-body p-0">
        <?php if (empty($completedTasks)): ?>
          <div class="p-3 text-muted">No completed tasks.</div>
        <?php else: ?>
          <?php foreach ($completedTasks as $t): ?>
          <div style="padding:10px 14px;border-bottom:1px solid var(--card-border)">
            <div style="font-size:13px;font-weight:500"><?= Html::encode($t->title) ?></div>
            <small class="text-muted">Completed <?= Yii::$app->formatter->asRelativeTime($t->updated_at) ?></small>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
