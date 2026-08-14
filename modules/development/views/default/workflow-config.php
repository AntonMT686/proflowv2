<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Workflow Configuration';
$this->params['breadcrumbs'] = [['label' => 'Development', 'url' => ['default/index']], ['label' => 'Workflow Config']];
?>
<div class="development-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Workflow Configuration</h4>
      <p class="page-subtitle">Define allowed status transitions and role-based access for development tasks</p>
    </div>
    <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
  </div>

  <div class="row g-3">
    <div class="col-md-5">
      <div class="pf-card">
        <div class="pf-card-header">Add Transition</div>
        <div class="pf-card-body">
          <form method="post">
            <input type="hidden" name="r" value="development/default/workflow-config">
            <input type="hidden" name="wf_action" value="save">
            <div class="pf-form-group">
              <label class="pf-label">From Status</label>
              <select name="from_status" class="pf-select" required>
                <option value="">Select</option>
                <?php foreach ($allStatuses as $st): ?>
                <option value="<?= $st ?>"><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="pf-form-group">
              <label class="pf-label">To Status</label>
              <select name="to_status" class="pf-select" required>
                <option value="">Select</option>
                <?php foreach ($allStatuses as $st): ?>
                <option value="<?= $st ?>"><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="pf-form-group">
              <label class="pf-label">Transition Label</label>
              <input type="text" name="transition_label" class="pf-input" placeholder="e.g. Start Working" required>
            </div>
            <div class="pf-form-group">
              <label class="pf-label">Allowed Roles</label>
              <div style="display:flex;flex-wrap:wrap;gap:8px">
                <?php foreach ($allRoles as $role): ?>
                <label style="font-size:13px;display:flex;align-items:center;gap:4px;cursor:pointer">
                  <input type="checkbox" name="roles[]" value="<?= $role ?>"> <?= ucfirst($role) ?>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="pf-form-group">
              <label class="pf-label">Completion %</label>
              <input type="number" name="completion" class="pf-input" value="0" min="0" max="100" placeholder="e.g. 20">
            </div>
            <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-plus"></i> Add Transition</button>
          </form>
        </div>
      </div>
    </div>
    <div class="col-md-7">
      <div class="pf-card">
        <div class="pf-card-header">
          <span>Current Transitions <span class="badge bg-info ms-1"><?= count($transitions) ?></span></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($transitions)): ?>
          <div class="empty-state" style="padding:32px">
            <i class="fas fa-random"></i>
            <p>No workflow transitions configured yet. Define transitions to control task state flow.</p>
          </div>
          <?php else: ?>
          <div style="padding:12px">
            <?php $statusColors = ['open'=>'secondary','in_progress'=>'primary','code_review'=>'warning','testing'=>'info','completed'=>'success','rejected'=>'danger']; ?>
            <?php foreach ($transitions as $t): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;border:1px solid var(--card-border);border-radius:var(--radius-sm);margin-bottom:8px">
              <div style="flex:1;display:flex;align-items:center;gap:8px">
                <span class="badge bg-<?= $statusColors[$t['from']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $t['from'])) ?></span>
                <i class="fas fa-arrow-right" style="color:var(--text-muted)"></i>
                <span class="badge bg-<?= $statusColors[$t['to']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $t['to'])) ?></span>
                <span style="font-weight:500;font-size:13px;margin-left:8px"><?= Html::encode($t['label'] ?? $t['_config_key']) ?></span>
              </div>
              <div style="font-size:11px;color:var(--text-muted)">
                Roles: <?= implode(', ', array_map('ucfirst', $t['roles'] ?? [])) ?>
                &middot; <?= (int)($t['completion'] ?? 0) ?>%
              </div>
              <form method="post" style="display:inline" onsubmit="return confirm('Delete this transition?')">
                <input type="hidden" name="r" value="development/default/workflow-config">
                <input type="hidden" name="wf_action" value="delete">
                <input type="hidden" name="id" value="<?= $t['_id'] ?>">
                <button type="submit" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-trash" style="color:var(--pf-danger)"></i></button>
              </form>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="pf-card mt-3">
    <div class="pf-card-header">Workflow Diagram</div>
    <div class="pf-card-body">
      <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center">
        <?php
        $drawn = [];
        foreach ($transitions as $t):
          $key = $t['from'] . '-' . $t['to'];
          if (isset($drawn[$key])) continue;
          $drawn[$key] = true;
        ?>
        <div style="display:flex;align-items:center;gap:6px;font-size:13px;padding:8px 16px;background:var(--bg-main);border-radius:var(--radius-sm)">
          <span class="badge bg-<?= $statusColors[$t['from']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $t['from'])) ?></span>
          <i class="fas fa-arrow-right" style="color:var(--pf-primary)"></i>
          <span class="badge bg-<?= $statusColors[$t['to']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $t['to'])) ?></span>
          <span style="font-size:10px;color:var(--text-muted)">(<?= implode(',', $t['roles'] ?? []) ?>)</span>
        </div>
        <?php endforeach; ?>
        <?php if (empty($transitions)): ?>
        <p style="font-size:13px;color:var(--text-muted)">No transitions to display</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
