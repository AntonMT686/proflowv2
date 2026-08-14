<?php
use yii\helpers\Html;
use yii\helpers\Url;
$statusColors = ['open'=>'secondary','in_progress'=>'primary','code_review'=>'warning','changes_requested'=>'danger','approved'=>'success','merged'=>'dark','testing'=>'info','completed'=>'success','rejected'=>'danger'];
$statusLabels = ['open'=>'Open','in_progress'=>'In Progress','code_review'=>'Code Review','changes_requested'=>'Changes Requested','approved'=>'Approved','merged'=>'Merged','testing'=>'Testing','completed'=>'Completed','rejected'=>'Rejected'];
$columns = ['open','in_progress','code_review','changes_requested','approved','merged','testing','completed','rejected'];
?>
<style>
.kanban-board { display:flex;gap:12px;overflow-x:auto;padding-bottom:12px;min-height:500px; }
.kanban-col { flex:0 0 260px;min-width:240px;background:var(--bg-main);border-radius:var(--radius-md);display:flex;flex-direction:column; }
.kanban-col-header { padding:12px 14px;font-weight:600;font-size:12px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--card-border); }
.kanban-col-body { flex:1;padding:8px;overflow-y:auto; }
.kanban-card {
  background:var(--card-bg);border:1px solid var(--card-border);border-radius:var(--radius-sm);
  padding:12px;margin-bottom:8px;cursor:pointer;
  transition:box-shadow var(--transition);
  border-left:3px solid transparent;
}
.kanban-card:hover { box-shadow:var(--shadow-md); }
.kanban-card.priority-critical { border-left-color:#DC3545; }
.kanban-card.priority-high { border-left-color:#fd7e14; }
.kanban-card.priority-medium { border-left-color:#ffc107; }
.kanban-card.priority-low { border-left-color:#20c997; }
.kanban-card-title { font-size:12px;font-weight:500;margin-bottom:4px; }
.kanban-card-meta { font-size:10px;color:var(--text-muted); }
.kanban-card-footer { display:flex;align-items:center;justify-content:space-between;margin-top:8px;padding-top:6px;border-top:1px solid var(--card-border);font-size:10px; }
</style>
<div class="kanban-board">
  <?php foreach ($columns as $col): $tasks = $grouped[$col] ?? []; ?>
  <div class="kanban-col">
    <div class="kanban-col-header">
      <span><span class="badge bg-<?= $statusColors[$col] ?>"><?= count($tasks) ?></span> <?= $statusLabels[$col] ?></span>
    </div>
    <div class="kanban-col-body">
      <?php if (empty($tasks)): ?>
      <div style="text-align:center;padding:16px;font-size:11px;color:var(--text-muted)">No tasks</div>
      <?php else: ?>
        <?php foreach ($tasks as $t): ?>
        <div class="kanban-card priority-<?= $t->priority ?>" onclick="location.href='<?= Url::to(['default/view', 'id' => $t->id]) ?>'">
          <div style="font-size:10px;color:var(--pf-primary);font-weight:600;margin-bottom:2px"><?= Html::encode($t->dev_id ?: $t->getDevTaskId()) ?></div>
          <div class="kanban-card-title"><?= Html::encode(mb_substr($t->title, 0, 60)) ?></div>
          <div class="kanban-card-meta">
            <?= $t->assignedTo ? Html::encode($t->assignedTo->full_name) : 'Unassigned' ?>
            <?php if ($t->estimated_hours): ?> &middot; <?= $t->estimated_hours ?>h<?php endif; ?>
          </div>
          <?php if ($t->branch_name): ?>
          <div class="kanban-card-footer">
            <span><i class="fas fa-code-branch"></i> <?= Html::encode(mb_substr($t->branch_name, 0, 20)) ?></span>
            <?php if ($t->requirement): ?><span><?= Html::encode($t->requirement->req_id) ?></span><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
