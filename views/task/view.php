<?php
/** @var yii\web\View $this */
/** @var app\models\Task $task */
/** @var array $subTasks */
/** @var array $comments */
/** @var app\models\User $user */
/** @var app\models\Project $project */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $task->getTaskId() . ' - ' . $task->title;
$this->params['breadcrumbs'] = [['label' => 'Tasks', 'url' => ['task/index']], $task->getTaskId()];

$phaseUrl   = $task->getPhaseUrl();
$phaseLabel = $task->getPhaseLabel();
$phaseIcon  = $task->getPhaseIcon();
$modUrl     = $task->getModuleUrl();
$modLabel   = $task->getModuleLabel();
?>
<div class="task-view">
  <div class="page-header">
    <div>
      <h4 class="mb-1"><?= Html::encode($task->title) ?></h4>
      <p class="text-muted mb-0" style="font-size:12px"><?= $task->getTaskId() ?> &middot; <?= Html::encode($project->name ?? '') ?></p>
    </div>
    <div class="d-flex gap-2">
      <?= $task->statusBadge ?> <?= $task->priorityBadge ?>
      <?php if ($user->isManagerOrAbove() || ($task && $task->assigned_to == $user->id)): ?>
        <a href="<?= Url::to(['task/update', 'id' => $task->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-edit"></i>Edit</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($phaseUrl && $phaseLabel): ?>
  <div class="d-flex gap-2 flex-wrap mb-3">
    <a href="<?= Url::to($phaseUrl) ?>" class="btn btn-sm btn-pf btn-pf-outline">
      <i class="fas <?= $phaseIcon ?>"></i> Go to <?= $phaseLabel ?>
    </a>
    <?php if ($modUrl && $modLabel): ?>
    <a href="<?= Url::to($modUrl) ?>" class="btn btn-sm btn-pf btn-pf-primary">
      <i class="fas fa-external-link-alt"></i> Open Linked <?= $modLabel ?>
    </a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="d-flex gap-3 flex-wrap">
    <div style="flex:1;min-width:0">
      <div class="pf-card">
        <div class="pf-card-header">Description</div>
        <div class="pf-card-body">
          <p style="font-size:14px;line-height:1.7"><?= Html::encode($task->description ?: 'No description') ?></p>
        </div>
      </div>

      <?php if (!empty($subTasks)): ?>
      <div class="pf-card mt-3">
        <div class="pf-card-header">Sub-Tasks</div>
        <div class="pf-card-body p-0">
          <?php foreach ($subTasks as $st): ?>
          <a href="<?= Url::to(['task/view','id'=>$st->id]) ?>" class="task-card priority-<?= $st->priority ?>">
            <div class="d-flex justify-content-between">
              <div class="task-title mb-0"><?= Html::encode($st->title) ?></div>
              <?= $st->statusBadge ?>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="pf-card mt-3">
        <div class="pf-card-header">Comments</div>
        <div class="pf-card-body">
          <?php if (empty($comments)): ?>
            <p class="text-muted">No comments yet.</p>
          <?php else: ?>
            <?php foreach ($comments as $c): ?>
            <div class="d-flex gap-2 mb-3">
              <div class="user-avatar" style="width:32px;height:32px;font-size:11px"><?= $c->user ? $c->user->getInitials() : '?' ?></div>
              <div style="flex:1">
                <div style="font-size:12px;font-weight:600"><?= Html::encode($c->user->full_name ?? 'Unknown') ?></div>
                <div style="font-size:13px"><?= Html::encode($c->comment) ?></div>
                <div style="font-size:10px;color:var(--text-muted);margin-top:2px"><?= Yii::$app->formatter->asRelativeTime($c->created_at) ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
          <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--card-border)">
            <?= Html::beginForm(['task/add-comment', 'id' => $task->id], 'post', ['id' => 'commentForm', 'data-ajax-form' => '1']) ?>
            <div class="d-flex gap-2">
              <textarea name="comment" rows="2" class="pf-input" placeholder="Add a comment..." required style="resize:none;font-size:13px"></textarea>
              <button type="submit" class="btn-pf btn-pf-primary btn-pf-sm" style="align-self:flex-end"><i class="fas fa-paper-plane"></i></button>
            </div>
            <?= Html::endForm() ?>
          </div>
        </div>
      </div>
    </div>

    <div class="pf-card" style="width:300px;flex-shrink:0;align-self:flex-start">
      <div class="pf-card-header">Details</div>
      <div class="pf-card-body p-0">
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Task ID</div>
          <div style="font-size:13px;font-weight:600;color:var(--pf-primary)"><?= $task->getTaskId() ?></div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Project</div>
          <div style="font-size:13px;font-weight:500"><?= Html::encode($project->name ?? '-') ?></div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Phase</div>
          <div style="font-size:13px;font-weight:500">
            <?php if ($phaseUrl): ?>
              <a href="<?= Url::to($phaseUrl) ?>" class="text-decoration-none"><i class="fas <?= $phaseIcon ?>"></i> <?= Html::encode($task->phase->name) ?></a>
            <?php else: ?>
              <?= Html::encode($task->phase->name ?? '-') ?>
            <?php endif; ?>
          </div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Assignee</div>
          <div style="font-size:13px;font-weight:500"><?= $task->assignedTo ? Html::encode($task->assignedTo->full_name) : '-' ?></div>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Assigned By</div>
          <div style="font-size:13px;font-weight:500"><?= $task->assignedBy ? Html::encode($task->assignedBy->full_name) : '-' ?></div>
        </div>
        <?php if ($modUrl && $modLabel): ?>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Linked <?= $modLabel ?></div>
          <div style="font-size:13px;font-weight:500">
            <a href="<?= Url::to($modUrl) ?>" class="btn-pf btn-pf-sm btn-pf-outline" style="font-size:12px">
              <i class="fas fa-external-link-alt"></i> Open <?= $modLabel ?>
            </a>
          </div>
        </div>
        <?php endif; ?>
        <?php $planAct = $task->planActivity; ?>
        <?php if ($planAct): ?>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Plan Activity</div>
          <div style="font-size:13px;font-weight:500">
            <a href="<?= Url::to(['task/plan-activities']) ?>" class="text-decoration-none">
              <?= Html::encode($planAct->plan ? $planAct->plan->name . ' &raquo; ' : '') . Html::encode($planAct->title) ?>
            </a>
          </div>
          <?php if ($planAct->start_date || $planAct->end_date): ?>
          <div style="font-size:11px;color:var(--text-muted);margin-top:2px">
            <?= $planAct->start_date ? Yii::$app->formatter->asDate($planAct->start_date) : '?' ?> &rarr; <?= $planAct->end_date ? Yii::$app->formatter->asDate($planAct->end_date) : '?' ?>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php $devTasks = $task->devTasks; ?>
        <?php if (!empty($devTasks)): ?>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Dev Tasks (<?= count($devTasks) ?>)</div>
          <div style="font-size:12px">
            <?php foreach ($devTasks as $dt): ?>
            <div class="mb-1">
              <a href="<?= Url::to(['/development/default/view', 'id' => $dt->id]) ?>" class="text-decoration-none">
                <?= Html::encode($dt->getDevTaskId()) ?>
              </a>
              <?= $dt->statusBadge ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php $maintenanceRecords = $task->maintenanceRecords; ?>
        <?php if (!empty($maintenanceRecords)): ?>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Maintenance (<?= count($maintenanceRecords) ?>)</div>
          <div style="font-size:12px">
            <?php foreach ($maintenanceRecords as $mr): ?>
            <div class="mb-1">
              <a href="<?= Url::to(['/maintenance/default/view', 'id' => $mr->id]) ?>" class="text-decoration-none">
                <i class="fas fa-tools" style="color:#1A7A8A;font-size:10px"></i>
                <?= Html::encode($mr->title) ?>
              </a>
              <?= $mr->statusBadge ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php $deployments = $task->deployments; ?>
        <?php if (!empty($deployments)): ?>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Deployments (<?= count($deployments) ?>)</div>
          <div style="font-size:12px">
            <?php foreach ($deployments as $dep): ?>
            <div class="mb-1">
              <a href="<?= Url::to(['/deployment/default/view', 'id' => $dep->id]) ?>" class="text-decoration-none">
                <i class="fas fa-rocket" style="color:#C42828;font-size:10px"></i>
                v<?= Html::encode($dep->version) ?>
              </a>
              <?= $dep->statusBadge ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <a href="<?= Url::to(['/maintenance/default/create', 'task_id' => $task->id]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary" style="width:100%">
            <i class="fas fa-tools" style="color:#1A7A8A"></i> Create Maintenance
          </a>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <a href="<?= Url::to(['/deployment/default/create', 'task_id' => $task->id]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary" style="width:100%">
            <i class="fas fa-rocket" style="color:#C42828"></i> Create Deployment
          </a>
        </div>
        <div style="padding:12px 16px">
          <a href="<?= Url::to(['/development/default/create', 'task_id' => $task->id]) ?>" class="btn-pf btn-pf-sm btn-pf-primary" style="width:100%">
            <i class="fas fa-code"></i> Create Dev Task
          </a>
        </div>
        <div style="padding:12px 16px;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Due Date</div>
          <div style="font-size:13px;font-weight:500"><?= Yii::$app->formatter->asDate($task->due_date) ?></div>
        </div>
        <div style="padding:12px 16px">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px">Progress</div>
          <div class="d-flex align-items-center gap-2">
            <div class="pf-progress" style="flex:1"><div class="pf-progress-bar <?= $task->progress >= 100 ? 'success' : '' ?>" style="width:<?= $task->progress ?>%"></div></div>
            <span style="font-size:12px;font-weight:600"><?= $task->progress ?>%</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
