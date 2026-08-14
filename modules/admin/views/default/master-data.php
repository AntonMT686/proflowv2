<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Master Data';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Master Data']];

$groupLabels = [
    'priority'    => 'Priority Levels',
    'task_status' => 'Task Statuses',
    'project_status' => 'Project Statuses',
    'severity'    => 'Defect Severity',
    'req_type'    => 'Requirement Types',
    'phase'       => 'SDLC Phases',
];

$groupIcons = [
    'priority'    => 'fa-flag',
    'task_status' => 'fa-tasks',
    'project_status' => 'fa-folder',
    'severity'    => 'fa-bug',
    'req_type'    => 'fa-file-alt',
    'phase'       => 'fa-layer-group',
];

$grouped = [];
foreach ($configs as $c) { $grouped[$c['config_group']][] = $c; }
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Master Data Configuration</h4>
      <p class="page-subtitle">Manage system-wide lookup values and option lists</p>
    </div>
  </div>

  <ul class="nav nav-tabs pf-tabs mb-4" id="masterTabs" role="tablist" style="border-bottom:1px solid var(--card-border);gap:0">
    <?php $first = true; foreach ($groups as $g): ?>
    <li class="nav-item" role="presentation">
      <button class="nav-link <?= $first ? 'active' : '' ?>" id="tab-<?= $g ?>" data-bs-toggle="tab" data-bs-target="#panel-<?= $g ?>" type="button" role="tab" style="border:none;background:none;padding:10px 18px;font-size:13px;font-weight:500;color:var(--text-muted);border-bottom:2px solid transparent;transition:all var(--transition)">
        <i class="fas <?= $groupIcons[$g] ?? 'fa-cog' ?> me-1"></i> <?= $groupLabels[$g] ?? ucwords(str_replace('_', ' ', $g)) ?>
      </button>
    </li>
    <?php $first = false; endforeach; ?>
  </ul>

  <div class="tab-content">
    <?php $first = true; foreach ($groups as $g): ?>
    <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="panel-<?= $g ?>" role="tabpanel">
      <div class="pf-card">
        <div class="pf-card-header">
          <span><?= $groupLabels[$g] ?? ucwords(str_replace('_', ' ', $g)) ?></span>
          <button class="btn-pf btn-pf-primary btn-pf-sm add-config-item" data-group="<?= $g ?>">
            <i class="fas fa-plus"></i> Add
          </button>
        </div>
        <div class="pf-card-body p-0">
          <?php $items = $grouped[$g] ?? []; ?>
          <?php if (!empty($items)): ?>
          <table class="pf-table">
            <thead>
              <tr>
                <th style="width:40px">#</th>
                <th>Key</th>
                <th>Label</th>
                <th>Value</th>
                <th style="width:80px">Order</th>
                <th style="width:80px">Status</th>
                <th style="width:100px">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $idx => $item): ?>
              <tr data-id="<?= $item['id'] ?>">
                <td style="color:var(--text-muted)"><?= $idx + 1 ?></td>
                <td><code><?= Html::encode($item['config_key']) ?></code></td>
                <td><?= Html::encode($item['label'] ?: $item['config_key']) ?></td>
                <td style="font-size:12px;color:var(--text-muted);max-width:200px;overflow:hidden;text-overflow:ellipsis"><?= Html::encode($item['config_value']) ?></td>
                <td><?= $item['sort_order'] ?></td>
                <td>
                  <?php if ($item['is_active']): ?>
                  <span class="badge bg-success">Active</span>
                  <?php else: ?>
                  <span class="badge bg-secondary">Inactive</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn-pf btn-pf-secondary btn-pf-sm edit-config-item" data-id="<?= $item['id'] ?>" data-group="<?= $g ?>" data-key="<?= Html::encode($item['config_key']) ?>" data-label="<?= Html::encode($item['label']) ?>" data-value="<?= Html::encode($item['config_value']) ?>" data-order="<?= $item['sort_order'] ?>" data-active="<?= $item['is_active'] ?>" title="Edit">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-pf btn-pf-secondary btn-pf-sm toggle-config-item" data-id="<?= $item['id'] ?>" data-active="<?= $item['is_active'] ?>" title="<?= $item['is_active'] ? 'Deactivate' : 'Activate' ?>">
                      <i class="fas <?= $item['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-cog"></i>
            <p>No items configured in this group.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php $first = false; endforeach; ?>
  </div>
</div>

<!-- Edit Config Modal -->
<div class="modal fade" id="configItemModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Config Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="<?= Url::to(['default/save-master-config']) ?>" data-ajax-form>
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
        <input type="hidden" name="id" id="cfgId">
        <input type="hidden" name="config_group" id="cfgGroup">
        <div class="modal-body">
          <div class="pf-form-group">
            <label class="pf-label">Config Key</label>
            <input type="text" name="config_key" id="cfgKey" class="pf-input" required>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Label</label>
            <input type="text" name="label" id="cfgLabel" class="pf-input">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Value</label>
            <input type="text" name="config_value" id="cfgValue" class="pf-input">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Sort Order</label>
            <input type="number" name="sort_order" id="cfgOrder" class="pf-input" min="0">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">
              <input type="checkbox" name="is_active" value="1" id="cfgActive" checked>
              Active
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$js = <<<'JS'
(function() {
    document.querySelectorAll('.add-config-item').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('cfgId').value = '';
            document.getElementById('cfgGroup').value = this.dataset.group;
            document.getElementById('cfgKey').value = '';
            document.getElementById('cfgLabel').value = '';
            document.getElementById('cfgValue').value = '';
            document.getElementById('cfgOrder').value = '0';
            document.getElementById('cfgActive').checked = true;
            new bootstrap.Modal(document.getElementById('configItemModal')).show();
        });
    });
    document.querySelectorAll('.edit-config-item').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('cfgId').value = this.dataset.id;
            document.getElementById('cfgGroup').value = this.dataset.group;
            document.getElementById('cfgKey').value = this.dataset.key;
            document.getElementById('cfgLabel').value = this.dataset.label;
            document.getElementById('cfgValue').value = this.dataset.value;
            document.getElementById('cfgOrder').value = this.dataset.order;
            document.getElementById('cfgActive').checked = this.dataset.active == '1';
            new bootstrap.Modal(document.getElementById('configItemModal')).show();
        });
    });
    document.querySelectorAll('.toggle-config-item').forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            const active = this.dataset.active == '1' ? 0 : 1;
            const res = await fetch('/admin/default/toggle-master-config', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({id, is_active: active})
            });
            const data = await res.json();
            if (data.success) location.reload();
            else showToast('Error updating item', 'danger');
        });
    });
    // Tab styling
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', function() {
            document.querySelectorAll('[data-bs-toggle="tab"]').forEach(b => {
                b.style.borderBottomColor = 'transparent';
                b.style.color = 'var(--text-muted)';
            });
            this.style.borderBottomColor = 'var(--pf-primary)';
            this.style.color = 'var(--pf-primary)';
        });
        // Set initial active
        if (btn.classList.contains('active')) {
            btn.style.borderBottomColor = 'var(--pf-primary)';
            btn.style.color = 'var(--pf-primary)';
        }
    });
})();
JS;
$this->registerJs($js);
?>
