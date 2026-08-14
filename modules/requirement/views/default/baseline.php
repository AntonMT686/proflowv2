<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Baseline Management';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Baseline']];

$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
$isPM = $user->isPM() || $user->isAdmin();
$docStatusMap = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger'];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Baseline Management</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= count($baselines) ?> baseline snapshots</p>
      <p style="font-size:12px;color:var(--text-muted);margin:2px 0 0">
        <i class="fas fa-info-circle"></i> Baselines create a snapshot. Documents stay active — new requirements can be added.
      </p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['default/rtm']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-table"></i> RTM</a>
    </div>
  </div>

  <!-- Stage 1: Create Baseline Snapshot -->
  <?php if ($isPM && !empty($approvedReqs)): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-header">
      <span><i class="fas fa-camera" style="color:var(--pf-primary)"></i> Create Baseline Snapshot</span>
      <span class="badge bg-success ms-1"><?= count($approvedReqs) ?> approved</span>
    </div>
    <div class="pf-card-body">
      <form method="post" action="<?= Url::to(['default/create-baseline']) ?>" id="baselineForm">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
        <div class="row g-2 mb-3">
          <div class="col-md-4">
            <div class="pf-form-group">
              <label class="pf-label">Baseline Name <span class="required">*</span></label>
              <input type="text" name="baseline_name" class="pf-input" placeholder="e.g. Phase 1 Baseline" required>
            </div>
          </div>
          <div class="col-md-4">
            <div class="pf-form-group">
              <label class="pf-label">Document <span class="required">*</span></label>
              <select name="document_id" class="pf-select" required>
                <option value="">Select Document</option>
                <?php foreach ($documents as $d): ?>
                <option value="<?= $d->id ?>"><?= Html::encode($d->title ?: $d->file_name) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="pf-form-group">
              <label class="pf-label">Version (auto)</label>
              <div style="padding:8px 0;font-size:13px;color:var(--text-muted)">
                Auto-incremented based on prior baselines
              </div>
            </div>
          </div>
        </div>
        <div class="table-responsive mb-3">
          <table class="pf-table">
            <thead>
              <tr>
                <th style="width:30px"><input type="checkbox" id="selectAllBaseline"></th>
                <th style="width:80px">Req ID</th>
                <th>Title</th>
                <th style="width:90px">Type</th>
                <th style="width:70px">Priority</th>
                <th style="width:100px">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($approvedReqs as $ar): ?>
              <tr>
                <td><input type="checkbox" name="req_ids[]" value="<?= $ar->id ?>" class="baseline-check"></td>
                <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($ar->req_id) ?></span></td>
                <td style="font-size:13px"><?= Html::encode($ar->title) ?></td>
                <td style="font-size:12px"><?= ucfirst(str_replace('_', ' ', $ar->req_type)) ?></td>
                <td><span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$ar->priority] ?? 'secondary' ?>"><?= ucfirst($ar->priority) ?></span></td>
                <td><span class="badge bg-<?= $statusMap[$ar->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $ar->status)) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span style="font-size:13px;color:var(--text-muted)"><span id="selectedCount">0</span> requirements selected</span>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-camera"></i> Create Snapshot</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Stage 2: Lock Document (Optional) -->
  <?php if ($isPM): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-header">
      <span><i class="fas fa-file-lock" style="color:var(--pf-warning)"></i> Lock Document (Optional)</span>
      <span class="badge bg-warning ms-1">Makes the document read-only</span>
    </div>
    <div class="pf-card-body p-0">
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th>Document</th>
              <th style="width:80px">Version</th>
              <th style="width:100px">Status</th>
              <th style="width:60px">Reqs</th>
              <th style="width:200px"></th>
            </tr>
          </thead>
          <tbody>
            <?php
            $allDocs = \app\models\RequirementDocument::find()
              ->where(['project_id' => $project->id])->orderBy(['is_baselined' => SORT_ASC, 'title' => SORT_ASC])->all();
            ?>
            <?php foreach ($allDocs as $d):
              $reqCount = $d->getRequirements()->count();
              $baselineCount = $d->getRequirements()->where(['status' => 'approved'])->count();
            ?>
            <tr>
              <td style="font-size:13px;font-weight:500"><?= Html::encode($d->title ?: $d->file_name) ?></td>
              <td style="font-size:12px">v<?= $d->version ?></td>
              <td><span class="badge bg-<?= $docStatusMap[$d->status] ?? 'secondary' ?>"><?= ucfirst(str_replace('_', ' ', $d->status)) ?></span></td>
              <td><span class="badge bg-info"><?= $reqCount ?> total</span></td>
              <td>
                <div class="d-flex gap-1">
                  <a href="<?= Url::to(['default/view-document', 'id' => $d->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-eye"></i></a>
                  <?php if (!$d->is_baselined): ?>
                  <a href="<?= Url::to(['default/baseline-document', 'id' => $d->id]) ?>" class="btn-pf btn-pf-warning btn-pf-sm" onclick="return confirm('Lock this document? After locking it becomes read-only.')">
                    <i class="fas fa-lock"></i> Lock Document
                  </a>
                  <?php else: ?>
                  <span class="badge bg-secondary" style="font-size:12px;padding:6px 10px"><i class="fas fa-lock"></i> Locked</span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Baselines List -->
  <div class="pf-card">
    <div class="pf-card-header">
      <span>Baselines History</span>
    </div>
    <div class="pf-card-body p-0">
      <?php if (empty($baselines)): ?>
      <div class="empty-state" style="padding:32px">
        <i class="fas fa-bookmark"></i>
        <p>No baselines created yet.</p>
        <?php if ($isPM): ?>
        <a href="<?= Url::to(['default/review']) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-check-circle"></i> Review & Approve First</a>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th>Baseline Name</th>
              <th style="width:80px">Version</th>
              <th style="width:140px">Document</th>
              <th style="width:60px">Reqs</th>
              <th style="width:120px">Baselined by</th>
              <th style="width:120px">Date</th>
              <th style="width:80px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($baselines as $b): ?>
            <tr>
              <td style="font-weight:600;font-size:13px"><?= Html::encode($b->baseline_name) ?></td>
              <td style="font-size:12px">v<?= Html::encode($b->version ?: '1.0') ?></td>
              <td style="font-size:12px"><?= $b->document ? Html::encode($b->document->title ?: $b->document->file_name) : '-' ?></td>
              <td><span class="badge bg-primary"><?= (int)$b->total_requirements ?></span></td>
              <td style="font-size:12px"><?= $b->baselinedBy ? Html::encode($b->baselinedBy->full_name) : '-' ?></td>
              <td style="font-size:12px"><?= date('d-m-Y H:i', strtotime($b->baselined_at)) ?></td>
              <td>
                <a href="<?= Url::to(['default/baseline-report', 'id' => $b->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" target="_blank">
                  <i class="fas fa-file-alt"></i> Report
                </a>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
  var selectAll = document.getElementById('selectAllBaseline');
  if (selectAll) {
    selectAll.addEventListener('change', function() {
      document.querySelectorAll('.baseline-check').forEach(function(cb) { cb.checked = this.checked; }.bind(this));
      updateCount();
    });
    document.querySelectorAll('.baseline-check').forEach(function(cb) {
      cb.addEventListener('change', updateCount);
    });
  }
  function updateCount() {
    var count = document.querySelectorAll('.baseline-check:checked').length;
    document.getElementById('selectedCount').textContent = count;
  }
});
</script>
