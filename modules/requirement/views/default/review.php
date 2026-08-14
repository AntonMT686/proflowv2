<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Review Requirements';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Review']];

$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
$enableAssign = $user->isTL() || $user->isPM() || $user->isAdmin();
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Review Requirements</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-list"></i> All Requirements</a>
  </div>

  <?php if ($enableAssign && !empty($pendingReview)): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-header">
      <span>Assign for Review</span>
      <span class="badge bg-info ms-1"><?= count($pendingReview) ?> pending</span>
    </div>
    <div class="pf-card-body">
      <form method="post" id="assignForm">
        <input type="hidden" name="r" value="requirement/default/review">
        <input type="hidden" name="action" value="assign">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
        <div class="table-responsive mb-3">
          <table class="pf-table">
            <thead>
              <tr>
                <th style="width:30px"><input type="checkbox" id="selectAllPending"></th>
                <th style="width:80px">Req ID</th>
                <th>Title</th>
                <th style="width:90px">Type</th>
                <th style="width:70px">Priority</th>
                <th style="width:100px">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pendingReview as $pr): ?>
              <tr>
                <td><input type="checkbox" name="req_ids[]" value="<?= $pr->id ?>" class="pending-check"></td>
                <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($pr->req_id) ?></span></td>
                <td style="font-size:13px"><?= Html::encode($pr->title) ?></td>
                <td style="font-size:12px"><?= ucfirst(str_replace('_', ' ', $pr->req_type)) ?></td>
                <td><span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$pr->priority] ?? 'secondary' ?>"><?= ucfirst($pr->priority) ?></span></td>
                <td><span class="badge bg-<?= $statusMap[$pr->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $pr->status)) ?></span></td>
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
              <th style="width:80px">Req ID</th>
              <th>Title</th>
              <th style="width:90px">Type</th>
              <th style="width:70px">Priority</th>
              <th style="width:100px">Status</th>
              <th style="width:80px">Document</th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($myReviews as $mr): ?>
            <tr>
              <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($mr->req_id) ?></span></td>
              <td style="font-size:13px;font-weight:500"><?= Html::encode($mr->title) ?></td>
              <td style="font-size:12px"><?= ucfirst(str_replace('_', ' ', $mr->req_type)) ?></td>
              <td><span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$mr->priority] ?? 'secondary' ?>"><?= ucfirst($mr->priority) ?></span></td>
              <td><span class="badge bg-<?= $statusMap[$mr->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $mr->status)) ?></span></td>
              <td style="font-size:11px"><?= $mr->document ? '<a href="' . Url::to(['default/view-document', 'id' => $mr->document->id]) . '" style="text-decoration:none;color:var(--pf-primary)"><i class="fas fa-file-alt"></i></a>' : '-' ?></td>
              <td>
                <div class="d-flex gap-1">
                  <form method="post" action="<?= Url::to(['default/approve', 'id' => $mr->id]) ?>" style="display:inline">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="comments" value="Approved">
                    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                    <button type="submit" class="btn-pf btn-pf-success btn-pf-sm" title="Approve"><i class="fas fa-check"></i></button>
                  </form>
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
        <p>No requirements are currently under review. Assign requirements from the analysis section.</p>
        <a href="<?= Url::to(['default/analysis']) ?>" class="btn-pf btn-pf-primary mt-2"><i class="fas fa-search"></i> Go to Analysis</a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th style="width:80px">Req ID</th>
              <th>Title</th>
              <th style="width:90px">Type</th>
              <th style="width:70px">Priority</th>
              <th style="width:100px">Status</th>
              <th style="width:120px">Reviewer</th>
              <th style="width:80px">Document</th>
              <th style="width:50px"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($underReview as $ur): ?>
            <tr>
              <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($ur->req_id) ?></span></td>
              <td style="font-size:13px;font-weight:500"><?= Html::encode($ur->title) ?></td>
              <td style="font-size:12px"><?= ucfirst(str_replace('_', ' ', $ur->req_type)) ?></td>
              <td><span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$ur->priority] ?? 'secondary' ?>"><?= ucfirst($ur->priority) ?></span></td>
              <td><span class="badge bg-<?= $statusMap[$ur->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $ur->status)) ?></span></td>
              <td style="font-size:12px"><?= $ur->reviewedBy ? Html::encode($ur->reviewedBy->full_name) : '-' ?></td>
              <td style="font-size:11px"><?= $ur->document ? '<a href="' . Url::to(['default/view-document', 'id' => $ur->document->id]) . '" style="text-decoration:none;color:var(--pf-primary)"><i class="fas fa-file-alt"></i> ' . Html::encode(mb_substr($ur->document->title ?: $ur->document->file_name, 0, 20)) . '</a>' : '-' ?></td>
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

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px">Reject Requirement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" id="rejectForm">
        <div class="modal-body" style="padding:20px">
          <input type="hidden" name="action" value="reject">
          <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
          <div class="pf-form-group">
            <label class="pf-label">Review Comments <span class="required">*</span></label>
            <textarea name="comments" class="pf-textarea" rows="4" placeholder="Provide reason for rejection and feedback for improvement" required></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-danger"><i class="fas fa-times"></i> Reject</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var selectAll = document.getElementById('selectAllPending');
  var pendingChecks = document.querySelectorAll('.pending-check');
  var assignBtn = document.querySelector('#assignForm button[type="submit"]');

  function toggleAssignBtn() {
    var anyChecked = Array.from(pendingChecks).some(function(cb) { return cb.checked; });
    assignBtn.disabled = !anyChecked;
    assignBtn.style.opacity = anyChecked ? '1' : '.5';
    assignBtn.style.cursor = anyChecked ? 'pointer' : 'not-allowed';
  }

  selectAll.addEventListener('change', function() {
    pendingChecks.forEach(function(cb) { cb.checked = this.checked; }.bind(this));
    toggleAssignBtn();
  });

  pendingChecks.forEach(function(cb) {
    cb.addEventListener('change', toggleAssignBtn);
  });

  toggleAssignBtn();

  var rejectModal = new bootstrap.Modal(document.getElementById('rejectModal'));
  var rejectForm = document.getElementById('rejectForm');
  document.querySelectorAll('.reject-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      rejectForm.action = '<?= Url::to(['default/approve', 'id' => 'REPLACE_ID']) ?>'.replace('REPLACE_ID', this.dataset.id);
      rejectModal.show();
    });
  });
});
</script>
