<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = $model->getDesignId() . ' - ' . $model->page_name;
$this->params['breadcrumbs'] = [['label' => 'Display Design', 'url' => ['default/index']], ['label' => $model->getDesignId()]];

$statusMap = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','version_confirmed'=>'primary','rejected'=>'danger'];
$widgetTypes = ['text'=>'Text','number'=>'Number','date'=>'Date','dropdown'=>'Dropdown','checkbox'=>'Checkbox','radio'=>'Radio','button'=>'Button','table'=>'Table','chart'=>'Chart','image'=>'Image','modal'=>'Modal','tab'=>'Tab','accordion'=>'Accordion','card'=>'Card'];
$typeIcons = ['text'=>'fa-font','number'=>'fa-hashtag','date'=>'fa-calendar','dropdown'=>'fa-chevron-down','checkbox'=>'fa-check-square','radio'=>'fa-dot-circle','button'=>'fa-hand-pointer','table'=>'fa-table','chart'=>'fa-chart-bar','image'=>'fa-image','modal'=>'fa-window-maximize','tab'=>'fa-folder','accordion'=>'fa-chevron-circle-down','card'=>'fa-id-card'];
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0"><?= Html::encode($model->getDesignId()) ?>: <?= Html::encode($model->page_name) ?></h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= count($widgets) ?> widget(s)</p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?php if ($model->status !== 'approved' && $model->status !== 'version_confirmed'): ?>
      <a href="<?= Url::to(['default/update', 'id' => $model->id]) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-edit"></i> Edit</a>
      <?php endif; ?>
      <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span>Design Information</span>
          <?= $model->statusBadge ?>
        </div>
        <div class="pf-card-body">
          <div class="pf-form-group">
            <label class="pf-label">Description</label>
            <p style="font-size:13px;line-height:1.7"><?= Html::encode($model->description ?: 'No description provided.') ?></p>
          </div>
          <div class="row g-2">
            <div class="col-4">
              <label class="pf-label">Page Type</label>
              <div style="font-size:13px"><?= ucfirst($model->page_type) ?></div>
            </div>
            <div class="col-4">
              <label class="pf-label">Version</label>
              <div style="font-size:13px"><?= Html::encode($model->version ?: '1.0') ?></div>
            </div>
            <div class="col-4">
              <label class="pf-label">Requirement</label>
              <div style="font-size:13px"><?= $model->requirement ? Html::encode($model->requirement->req_id) : '<span class="text-muted">Standalone</span>' ?></div>
            </div>
          </div>
          <?php if ($model->prototype_url): ?>
          <div class="pf-form-group mt-2">
            <label class="pf-label">Prototype</label>
            <a href="<?= Html::encode($model->prototype_url) ?>" target="_blank" style="font-size:13px;color:var(--pf-primary)"><?= Html::encode($model->prototype_url) ?> <i class="fas fa-external-link-alt" style="font-size:10px"></i></a>
          </div>
          <?php endif; ?>
          <?php if ($model->wireframe_path): ?>
          <div class="pf-form-group mt-2">
            <label class="pf-label">Wireframe</label>
            <div>
              <a href="<?= Yii::getAlias('@web') . '/' . $model->wireframe_path ?>" target="_blank" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-eye"></i> View Wireframe</a>
              <span style="font-size:11px;color:var(--text-muted);margin-left:8px"><?= basename($model->wireframe_path) ?></span>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="pf-card">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span>Widgets <span class="badge bg-info ms-1"><?= count($widgets) ?></span></span>
          <button class="btn-pf btn-pf-primary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#widgetModal"><i class="fas fa-plus"></i> Add Widget</button>
        </div>
        <div class="pf-card-body" id="widgetContainer">
          <?php if (empty($widgets)): ?>
          <div class="empty-state" style="padding:32px">
            <i class="fas fa-puzzle-piece"></i>
            <p>No widgets defined yet. Add widgets to define the page layout and fields.</p>
          </div>
          <?php else: ?>
          <div id="widgetList" class="widget-list">
            <?php foreach ($widgets as $i => $w): ?>
            <div class="widget-item" data-id="<?= $w->id ?>" data-sort="<?= $w->sort_order ?>">
              <div class="widget-handle"><i class="fas fa-grip-vertical"></i></div>
              <div class="widget-icon"><i class="fas <?= $typeIcons[$w->widget_type] ?? 'fa-puzzle-piece' ?>"></i></div>
              <div class="widget-info">
                <div class="widget-name"><?= Html::encode($w->widget_name) ?></div>
                <div class="widget-meta">
                  <span class="badge bg-secondary" style="font-size:9px"><?= ucfirst($w->widget_type) ?></span>
                  <?php if ($w->label): ?><span style="margin-left:6px"><?= Html::encode($w->label) ?></span><?php endif; ?>
                  <?php if ($w->is_required): ?><span class="text-danger ms-1">*</span><?php endif; ?>
                </div>
              </div>
              <div class="widget-actions">
                <button class="btn-pf btn-pf-secondary btn-pf-sm edit-widget" data-id="<?= $w->id ?>" data-name="<?= Html::encode($w->widget_name) ?>" data-type="<?= $w->widget_type ?>" data-label="<?= Html::encode($w->label) ?>" data-field="<?= Html::encode($w->field_name) ?>" data-required="<?= $w->is_required ?>" data-validation="<?= Html::encode($w->validation_rules) ?>"><i class="fas fa-edit"></i></button>
                <button class="btn-pf btn-pf-secondary btn-pf-sm delete-widget" data-id="<?= $w->id ?>"><i class="fas fa-trash" style="color:var(--pf-danger)"></i></button>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <div class="pf-form-group">
            <label class="pf-label">Design ID</label>
            <div style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($model->getDesignId()) ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Status</label>
            <div><?= $model->statusBadge ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Created by</label>
            <div style="font-size:13px"><?= $model->createdBy ? Html::encode($model->createdBy->full_name) : '-' ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Created at</label>
            <div style="font-size:13px"><?= date('d-m-Y H:i', strtotime($model->created_at)) ?></div>
          </div>
          <?php if ($model->reviewedBy): ?>
          <div class="pf-form-group">
            <label class="pf-label">Reviewed by</label>
            <div style="font-size:13px"><?= Html::encode($model->reviewedBy->full_name) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($model->approvedBy): ?>
          <div class="pf-form-group">
            <label class="pf-label">Approved by</label>
            <div style="font-size:13px"><?= Html::encode($model->approvedBy->full_name) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($model->review_comments): ?>
          <div class="pf-form-group">
            <label class="pf-label">Review Comments</label>
            <div style="font-size:13px;background:var(--bg-main);padding:10px;border-radius:var(--radius-sm)"><?= Html::encode($model->review_comments) ?></div>
          </div>
          <?php endif; ?>
          <a href="<?= Url::to(['default/update', 'id' => $model->id]) ?>" class="btn-pf btn-pf-primary" style="width:100%;justify-content:center"><i class="fas fa-edit"></i> Edit Design</a>
        </div>
      </div>

      <div class="pf-card mb-3">
        <div class="pf-card-header">Quick Actions</div>
        <div class="pf-card-body">
          <div class="d-flex flex-column gap-2">
            <a href="<?= Url::to(['default/artifact-create', 'design_id' => $model->id]) ?>" class="btn-pf btn-pf-primary" style="width:100%;justify-content:center"><i class="fas fa-plus"></i> Create Design Artifact</a>
            <a href="<?= Url::to(['default/open-design-document', 'design_id' => $model->id]) ?>" class="btn-pf btn-pf-primary" style="width:100%;justify-content:center"><i class="fas fa-file-word"></i> Open Design Document</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Design Artifacts Section -->
  <div class="pf-card mt-3">
    <div class="pf-card-header d-flex align-items-center justify-content-between">
      <span>Design Artifacts <span class="badge bg-info ms-1"><?= count($artifacts) ?></span></span>
      <a href="<?= Url::to(['default/artifact-create', 'design_id' => $model->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-plus"></i> Add Artifact</a>
    </div>
    <div class="pf-card-body p-0">
      <?php if (empty($artifacts)): ?>
      <div class="empty-state" style="padding:32px">
        <i class="fas fa-draw-polygon"></i>
        <p>No design artifacts created yet. Create diagrams, flowcharts, and other design artifacts.</p>
        <a href="<?= Url::to(['default/artifact-create', 'design_id' => $model->id]) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-plus"></i> Create Artifact</a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:90px">ID</th>
              <th>Name</th>
              <th style="width:120px">Type</th>
              <th style="width:80px">Domain</th>
              <th style="width:60px">Ver</th>
              <th style="width:100px">Status</th>
              <th style="width:100px">Section</th>
              <th style="width:120px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($artifacts as $a): ?>
            <tr>
              <td><span style="font-weight:600;color:var(--pf-primary);font-size:12px"><?= Html::encode($a->getArtifactId()) ?></span></td>
              <td style="font-weight:500;font-size:13px">
                <i class="fas <?= $a->getTypeIcon() ?>" style="color:var(--pf-primary);margin-right:6px"></i>
                <?= Html::encode($a->artifact_name) ?>
              </td>
              <td style="font-size:12px"><?= Html::encode($a->getTypeLabel()) ?></td>
              <td style="font-size:12px"><?= ucfirst($a->design_domain) ?></td>
              <td style="font-size:12px"><?= Html::encode($a->version) ?></td>
              <td><?= $a->statusBadge ?></td>
              <td style="font-size:11px"><?= Html::encode($a->document_section ?: '-') ?></td>
              <td>
                <div class="d-flex gap-1">
                  <a href="<?= Url::to(['default/artifact-view', 'id' => $a->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="View"><i class="fas fa-eye"></i></a>
                  <?php if ($a->canEdit()): ?>
                  <a href="<?= Url::to(['default/artifact-editor', 'id' => $a->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm" title="Edit Diagram"><i class="fas fa-pen"></i></a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Widget Modal -->
<div class="modal fade" id="widgetModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px" id="widgetModalTitle">Add Widget</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="widgetForm">
        <div class="modal-body" style="padding:20px">
          <input type="hidden" name="id" id="widgetId" value="">
          <input type="hidden" name="design_id" value="<?= $model->id ?>">
          <div class="pf-form-group">
            <label class="pf-label">Widget Name <span class="required">*</span></label>
            <input type="text" name="widget_name" id="widgetName" class="pf-input" placeholder="e.g. Username Input" required>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Widget Type <span class="required">*</span></label>
            <select name="widget_type" id="widgetType" class="pf-select" required>
              <option value="">Select Type</option>
              <?php foreach ($widgetTypes as $k => $v): ?>
              <option value="<?= $k ?>"><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Display Label</label>
            <input type="text" name="label" id="widgetLabel" class="pf-input" placeholder="e.g. Username">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Field Name</label>
            <input type="text" name="field_name" id="widgetField" class="pf-input" placeholder="e.g. username">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">
              <input type="checkbox" name="is_required" id="widgetRequired" value="1"> Is Required
            </label>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Validation Rules</label>
            <textarea name="validation_rules" id="widgetValidation" class="pf-textarea" rows="2" placeholder="e.g. min:3, max:100, pattern:/^[a-z]+$/"></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save Widget</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var widgetModal = new bootstrap.Modal(document.getElementById('widgetModal'));
  var widgetForm = document.getElementById('widgetForm');
  var modalTitle = document.getElementById('widgetModalTitle');

  // New widget
  document.querySelector('[data-bs-target="#widgetModal"]').addEventListener('click', function() {
    modalTitle.textContent = 'Add Widget';
    widgetForm.reset();
    document.getElementById('widgetId').value = '';
  });

  // Edit widget
  document.querySelectorAll('.edit-widget').forEach(function(btn) {
    btn.addEventListener('click', function() {
      modalTitle.textContent = 'Edit Widget';
      document.getElementById('widgetId').value = this.dataset.id;
      document.getElementById('widgetName').value = this.dataset.name;
      document.getElementById('widgetType').value = this.dataset.type;
      document.getElementById('widgetLabel').value = this.dataset.label;
      document.getElementById('widgetField').value = this.dataset.field;
      document.getElementById('widgetRequired').checked = this.dataset.required === '1';
      document.getElementById('widgetValidation').value = this.dataset.validation;
      widgetModal.show();
    });
  });

  // Save widget
  widgetForm.addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    fetch('<?= Url::to(['default/widget-save']) ?>', { method: 'POST', body: fd })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) { location.reload(); }
        else { alert('Error saving widget.'); }
      });
  });

  // Delete widget
  document.querySelectorAll('.delete-widget').forEach(function(btn) {
    btn.addEventListener('click', function() {
      if (!confirm('Delete this widget?')) return;
      fetch('<?= Url::to(['default/widget-delete']) ?>?id=' + this.dataset.id, { method: 'POST' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data.success) { location.reload(); }
          else { alert('Error deleting widget.'); }
        });
    });
  });

  // Sortable
  var widgetList = document.getElementById('widgetList');
  if (widgetList) {
    var items = Array.from(widgetList.querySelectorAll('.widget-item'));
    var dragSrc = null;
    items.forEach(function(item) {
      item.setAttribute('draggable', true);
      item.addEventListener('dragstart', function() { dragSrc = this; this.style.opacity = '0.5'; });
      item.addEventListener('dragend', function() { this.style.opacity = '1'; });
      item.addEventListener('dragover', function(e) { e.preventDefault(); });
      item.addEventListener('drop', function(e) {
        e.preventDefault();
        if (dragSrc && dragSrc !== this) {
          var parent = this.parentNode;
          var itemsArr = Array.from(parent.querySelectorAll('.widget-item'));
          var fromIdx = itemsArr.indexOf(dragSrc);
          var toIdx = itemsArr.indexOf(this);
          if (fromIdx < toIdx) { parent.insertBefore(dragSrc, this.nextSibling); }
          else { parent.insertBefore(dragSrc, this); }
          saveOrder();
        }
      });
    });
  }

  function saveOrder() {
    var items = document.querySelectorAll('.widget-item');
    var order = [];
    items.forEach(function(item, idx) {
      order.push({ id: item.dataset.id, sort_order: idx });
    });
    fetch('<?= Url::to(['default/widget-reorder']) ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ order: order })
    }).then(function(r) { return r.json(); });
  }
});
</script>

<style>
.widget-list { display:flex;flex-direction:column;gap:6px; }
.widget-item {
  display:flex;align-items:center;gap:12px;
  padding:10px 14px;
  background:var(--card-bg);
  border:1px solid var(--card-border);
  border-radius:var(--radius-sm);
  cursor:default;
  transition:box-shadow var(--transition),border-color var(--transition);
}
.widget-item:hover { border-color:var(--pf-primary);box-shadow:var(--shadow-sm); }
.widget-item[draggable=true] { cursor:grab; }
.widget-item[draggable=true]:active { cursor:grabbing; }
.widget-handle { color:var(--text-muted);cursor:grab;font-size:14px;opacity:0.4; }
.widget-icon {
  width:36px;height:36px;border-radius:var(--radius-sm);
  background:rgba(59,79,232,0.1);color:var(--pf-primary);
  display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;
}
.widget-info { flex:1;min-width:0; }
.widget-name { font-weight:500;font-size:13px; }
.widget-meta { font-size:11px;color:var(--text-muted);margin-top:2px; }
.widget-actions { display:flex;gap:4px;flex-shrink:0; }
</style>
