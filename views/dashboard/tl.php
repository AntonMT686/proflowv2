<?php
/** @var yii\web\View $this */
/** @var app\models\Project $project */
/** @var array $stats */
/** @var array $myTasks */
/** @var array $teamTasks */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Team Lead Dashboard';
$this->params['breadcrumbs'] = [['label' => 'Dashboard']];
?>
<div class="dashboard-tl">
  <div class="page-header">
    <div>
      <h4 class="mb-1">Team Lead Dashboard</h4>
      <p class="text-muted mb-0"><?= Html::encode($project->name) ?></p>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-tasks"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['my_tasks'] ?></div><div class="stat-label">My Tasks</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-users"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['team_tasks'] ?></div><div class="stat-label">Team Tasks</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange"><i class="fas fa-search"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['pending_review'] ?></div><div class="stat-label">Pending Review</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i class="fas fa-bug"></i></div>
      <div class="stat-body"><div class="stat-value"><?= $stats['open_defects'] ?></div><div class="stat-label">Open Defects</div></div>
    </div>
  </div>

  <div class="d-flex gap-3 flex-wrap">
    <div class="pf-card flex-fill" style="min-width:0">
      <div class="pf-card-header">My Tasks</div>
      <div class="pf-card-body">
        <?php if (empty($myTasks)): ?>
          <div class="p-3 text-muted">No tasks assigned.</div>
        <?php else: ?>
          <?php foreach ($myTasks as $t): ?>
          <a href="<?= Url::to(['task/view','id'=>$t->id]) ?>"
             style="display:block;padding:10px 0;border-bottom:1px solid var(--card-border);text-decoration:none;color:inherit">
            <div style="font-size:13px;font-weight:500;color:var(--text-primary)"><?= Html::encode($t->title) ?></div>
            <div class="d-flex align-items-center gap-2 mt-1"><?= $t->statusBadge ?><?= $t->priorityBadge ?></div>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="pf-card flex-fill" style="min-width:0">
      <div class="pf-card-header">Team Tasks (by Due Date)</div>
      <div class="pf-card-body p-0">
        <?php if (empty($teamTasks)): ?>
          <div class="p-3 text-muted">No team tasks.</div>
        <?php else: ?>
          <?php foreach ($teamTasks as $t): ?>
          <div style="padding:10px 14px;border-bottom:1px solid var(--card-border)">
            <div class="d-flex justify-content-between">
              <div style="font-size:13px;font-weight:500"><?= Html::encode($t->title) ?></div>
              <small class="<?= $t->isOverdue() ? 'text-danger' : 'text-muted' ?>">
                <?= Yii::$app->formatter->asDate($t->due_date) ?>
              </small>
            </div>
            <div class="d-flex gap-2 mt-1 align-items-center">
              <?= $t->statusBadge ?>
              <small class="text-muted"><?= $t->assignedTo ? Html::encode($t->assignedTo->full_name) : 'Unassigned' ?></small>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
