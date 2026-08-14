<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Review Designs';
$this->params['breadcrumbs'] = [['label' => 'Display Design', 'url' => ['default/index']], ['label' => 'Review']];

$statusMap = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','version_confirmed'=>'primary','rejected'=>'danger'];
$enableAssign = $user->isTL() || $user->isPM() || $user->isAdmin();
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Review Display Designs</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-list"></i> All Designs</a>
  </div>

  <?php if ($enableAssign && !empty($pendingReview)): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-header">
      <span>Assign for Review</span>
      <span class="badge bg-info ms-1"><?= count($pendingReview) ?> pending</span>
    </div>
    <div class="pf-card-body">
      <form method="post" id="assignForm">
        <input type="hidden" name="r" value="design/default/review">
        <input type="hidden" name="action" value="assign">
        <div class="table-responsive mb-3">
          <table class="pf-table">
            <thead>
              <tr>
                <th style="width:30px"><input type="checkbox" id="selectAllPending"></th>
                <th style="width:80px">Design ID</th>
                <th>Page Name</th>
                <th style="width:90px">Type</th>
                <th style="width:110px">Requirement</th>
                <th style="width:100px">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pendingReview as $dd): ?>
              <tr>
                <td><input type="checkbox" name="dd_ids[]" value="<?= $dd->id ?>" class="pending-check"></td>
                <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($dd->getDesignId()) ?></span></td>
                <td style="font-size:13px"><?= Html::encode($dd->page_name) ?></td>
                <td style="font-size:12px"><?= ucfirst($dd->page_type) ?></td>
                <td style="font-size:12px"><?= $dd->requirement ? Html::encode($dd->requirement->req_id) : '-' ?></td>
                <td><span class="badge bg-<?= $statusMap[$dd->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $dd->status)) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-flex align-items-center gap-2">
          <select name="reviewer_id" class="pf-select" style="width:200px">
            <option value="">Select Reviewer</option>
            <?php foreach ($members as $m): ?>
            <option value="<?= $m['id'] ?>"><?= Html::encode($m['full_name']) ?> (<?= strtoupper($m['role_in_project']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-user-check"></i> Assign for Review</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($myReviews)): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-header">
      <span>My Review Assignments</span>
      <span class="badge bg-warning ms-1"><?= count($myReviews) ?></span>
    </div>
    <div class="pf-card-body p-0">
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:80px">Design ID</th>
              <th>Page Name</th>
              <th style="width:90px">Type</th>
              <th style="width:110px">Requirement</th>
              <th style="width:100px">Status</th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myReviews as $mr): ?>
            <tr>
              <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($mr->getDesignId()) ?></span></td>
              <td style="font-size:13px;font-weight:500"><?= Html::encode($mr->page_name) ?></td>
              <td style="font-size:12px"><?= ucfirst($mr->page_type) ?></td>
              <td style="font-size:12px"><?= $mr->requirement ? Html::encode($mr->requirement->req_id) : '-' ?></td>
              <td><span class="badge bg-<?= $statusMap[$mr->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $mr->status)) ?></span></td>
              <td>
                <div class="d-flex gap-1">
                  <button class="btn-pf btn-pf-success btn-pf-sm approve-btn" data-id="<?= $mr->id ?>" title="Approve"><i class="fas fa-check"></i></button>
                  <button class="btn-pf btn-pf-danger btn-pf-sm reject-btn" data-id="<?= $mr->id ?>" title="Reject"><i class="fas fa-times"></i></button>
                  <a href="<?= Url::to(['default/view', 'id' => $mr->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="View"><i class="fas fa-eye"></i></a>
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

  <div class="pf-card">
    <div class="pf-card-header">
      <span>Under Review <span class="badge bg-warning ms-1"><?= count($underReview) ?></span></span>
    </div>
    <div class="pf-card-body p-0">
      <?php if (empty($underReview)): ?>
      <div class="empty-state" style="padding:32px">
        <i class="fas fa-check-circle"></i>
        <p>No designs are currently under review. Assign designs from the design listing.</p>
        <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-list"></i> All Designs</a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:80px">Design ID</th>
              <th>Page Name</th>
              <th style="width:90px">Type</th>
              <th style="width:110px">Requirement</th>
              <th style="width:100px">Status</th>
              <th style="width:120px">Reviewer</th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($underReview as $ur): ?>
            <tr>
              <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($ur->getDesignId()) ?></span></td>
              <td style="font-size:13px;font-weight:500"><?= Html::encode($ur->page_name) ?></td>
              <td style="font-size:12px"><?= ucfirst($ur->page_type) ?></td>
              <td style="font-size:12px"><?= $ur->requirement ? Html::encode($ur->requirement->req_id) : '-' ?></td>
              <td><span class="badge bg-<?= $statusMap[$ur->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $ur->status)) ?></span></td>
              <td style="font-size:12px"><?= $ur->reviewedBy ? Html::encode($ur->reviewedBy->full_name) : '-' ?></td>
              <td><a href="<?= Url::to(['default/view', 'id' => $ur->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="View"><i class="fas fa-eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Comment Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px" id="actionModalTitle">Review Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px">
        <input type="hidden" id="actionDesignId" value="">
        <input type="hidden" id="actionType" value="">
        <div class="pf-form-group">
          <label class="pf-label">Comments <span class="required">*</span></label>
          <textarea id="actionComments" class="pf-textarea" rows="4" placeholder="Provide review comments..."></textarea>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
        <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn-pf" id="actionSubmitBtn">Submit</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('selectAllPending').addEventListener('change', function() {
    document.querySelectorAll('.pending-check').forEach(function(cb) { cb.checked = this.checked; }.bind(this));
  });

  var actionModal = new bootstrap.Modal(document.getElementById('actionModal'));
  var actionDesignId = document.getElementById('actionDesignId');
  var actionType = document.getElementById('actionType');
  var actionComments = document.getElementById('actionComments');
  var actionModalTitle = document.getElementById('actionModalTitle');
  var actionSubmitBtn = document.getElementById('actionSubmitBtn');

  document.querySelectorAll('.approve-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      actionDesignId.value = this.dataset.id;
      actionType.value = 'approve';
      actionModalTitle.textContent = 'Approve Design';
      actionSubmitBtn.className = 'btn-pf btn-pf-success';
      actionSubmitBtn.innerHTML = '<i class="fas fa-check"></i> Approve';
      actionComments.value = '';
      actionModal.show();
    });
  });

  document.querySelectorAll('.reject-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      actionDesignId.value = this.dataset.id;
      actionType.value = 'reject';
      actionModalTitle.textContent = 'Reject Design';
      actionSubmitBtn.className = 'btn-pf btn-pf-danger';
      actionSubmitBtn.innerHTML = '<i class="fas fa-times"></i> Reject';
      actionComments.value = '';
      actionModal.show();
    });
  });

  actionSubmitBtn.addEventListener('click', function() {
    var id = actionDesignId.value;
    var action = actionType.value;
    var comments = actionComments.value;
    if (!comments && action === 'reject') { alert('Please provide comments for rejection.'); return; }

    var fd = new FormData();
    fd.append('action', action);
    fd.append('comments', comments);

    fetch('<?= Url::to(['default/approve']) ?>?id=' + id, { method: 'POST', body: fd })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) { location.reload(); }
        else { alert('Error processing request.'); }
      });
  });
});
</script>
