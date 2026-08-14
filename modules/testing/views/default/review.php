<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Review Test Cases';

$myReviews = array_filter($review, function($tc) use ($user) {
    return $tc->reviewed_by == $user->id;
});
$otherReviews = array_filter($review, function($tc) use ($user) {
    return $tc->reviewed_by != $user->id;
});
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Review Test Cases',
      'subtitle' => 'Submit drafts for review and approve or return cases under review',
      'breadcrumbs' => [['label' => 'Review']],
  ]) ?>

  <div class="row">
    <div class="col-md-6">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Pending Submission (<?= count($pending) ?>)</div>
        <div class="pf-card-body">
          <?php if (count($pending) > 0): ?>
            <div class="pf-table-responsive">
              <table class="pf-table">
                <thead><tr><th style="width:40px"><input type="checkbox" id="select-all-pending"></th><th>TC ID</th><th>Title</th><th>Status</th><th>Priority</th><th>Created By</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($pending as $tc): ?>
                    <tr>
                      <td><input type="checkbox" class="pending-checkbox" value="<?= $tc->id ?>"></td>
                      <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                      <td><a href="<?= Url::to(['default/view', 'id' => $tc->id]) ?>" class="text-decoration-none"><?= Html::encode($tc->title) ?></a></td>
                      <td><?= $tc->getStatusBadge() ?></td>
                      <td><?= $tc->getPriorityBadge() ?></td>
                      <td><small><?= $tc->createdBy ? Html::encode($tc->createdBy->full_name) : '—' ?></small></td>
                      <td>
                        <form method="post" action="<?= Url::to(['default/approve-case', 'id' => $tc->id]) ?>" class="d-inline">
                          <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                          <input type="hidden" name="action" value="review">
                          <button type="submit" class="btn btn-sm btn-pf btn-pf-primary" title="<?= $tc->status === 'changes_requested' ? 'Resubmit for review' : 'Submit for review' ?>">
                            <i class="fas fa-paper-plane"></i> <?= $tc->status === 'changes_requested' ? 'Resubmit' : 'Submit' ?>
                          </button>
                        </form>
                      </td>
                    </tr>
                    <?php if ($tc->status === 'changes_requested' && $tc->review_comments): ?>
                      <tr>
                        <td></td>
                        <td colspan="6">
                          <div class="review-callout mb-0 py-2">
                            <small><strong>Changes requested:</strong> <?= Html::encode($tc->review_comments) ?></small>
                          </div>
                        </td>
                      </tr>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="mt-3 d-flex gap-2">
              <button type="button" class="btn btn-sm btn-pf btn-pf-outline" onclick="assignSelected()"><i class="fas fa-user-check"></i> Assign to Me</button>
            </div>
          <?php else: ?>
            <div class="empty-state py-4">
              <i class="fas fa-inbox"></i>
              <p class="mb-0">No draft or returned test cases pending submission.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="pf-card mb-3">
        <div class="pf-card-header">My Reviews (<?= count($myReviews) ?>)</div>
        <div class="pf-card-body">
          <?php if (count($myReviews) > 0): ?>
            <div class="pf-table-responsive">
              <table class="pf-table">
                <thead><tr><th>TC ID</th><th>Title</th><th>Type</th><th>Priority</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($myReviews as $tc): ?>
                    <tr>
                      <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                      <td><a href="<?= Url::to(['default/view', 'id' => $tc->id]) ?>" class="text-decoration-none"><?= Html::encode($tc->title) ?></a></td>
                      <td><span class="badge bg-secondary"><?= $tc->getTypeLabel() ?></span></td>
                      <td><?= $tc->getPriorityBadge() ?></td>
                      <td>
                        <div class="d-flex gap-1 flex-wrap">
                          <button type="button" class="btn btn-sm btn-pf btn-pf-success" onclick="approveCase(<?= $tc->id ?>)"><i class="fas fa-check"></i> Approve</button>
                          <button type="button" class="btn btn-sm btn-pf btn-pf-warning" onclick="requestChanges(<?= $tc->id ?>)"><i class="fas fa-undo"></i> Request Changes</button>
                          <button type="button" class="btn btn-sm btn-pf btn-pf-danger" onclick="rejectCase(<?= $tc->id ?>)"><i class="fas fa-times"></i> Reject</button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No test cases assigned to you for review.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="pf-card">
        <div class="pf-card-header">Under Review — Others (<?= count($otherReviews) ?>)</div>
        <div class="pf-card-body">
          <?php if (count($otherReviews) > 0): ?>
            <div class="pf-table-responsive">
              <table class="pf-table">
                <thead><tr><th>TC ID</th><th>Title</th><th>Reviewer</th></tr></thead>
                <tbody>
                  <?php foreach ($otherReviews as $tc): ?>
                    <tr>
                      <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                      <td><a href="<?= Url::to(['default/view', 'id' => $tc->id]) ?>" class="text-decoration-none"><?= Html::encode($tc->title) ?></a></td>
                      <td><small><?= $tc->reviewedBy ? Html::encode($tc->reviewedBy->full_name) : '—' ?></small></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No test cases under review by others.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Approve Test Case</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="post" id="approveForm">
      <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
      <input type="hidden" name="action" value="approve">
      <div class="modal-body">
        <p>Are you sure you want to approve this test case? It will be marked as <strong>Approved</strong> and available for execution.</p>
        <div class="mb-0">
          <label class="form-label fw-semibold">Comments <span class="text-muted">(optional)</span></label>
          <textarea name="comments" class="pf-textarea" rows="2" placeholder="Approval notes..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-pf btn-pf-success"><i class="fas fa-check"></i> Approve</button>
      </div>
    </form>
  </div></div>
</div>

<!-- Request Changes Modal -->
<div class="modal fade" id="changesModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Request Changes</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="post" id="changesForm">
      <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
      <input type="hidden" name="action" value="changes_requested">
      <div class="modal-body">
        <p>The test case will be returned to the author with status <strong>Changes Requested</strong>.</p>
        <div class="mb-0">
          <label class="form-label fw-semibold">Review Comments <span class="text-danger">*</span></label>
          <textarea name="comments" class="pf-textarea" rows="4" required placeholder="Describe what needs to change..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-pf btn-pf-warning"><i class="fas fa-undo"></i> Request Changes</button>
      </div>
    </form>
  </div></div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Reject Test Case</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="post" id="rejectForm">
      <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
      <input type="hidden" name="action" value="reject">
      <div class="modal-body">
        <div class="mb-0">
          <label class="form-label fw-semibold">Review Comments <span class="text-danger">*</span></label>
          <textarea name="comments" class="pf-textarea" rows="4" required placeholder="Explain why this test case needs rework..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-pf btn-pf-danger"><i class="fas fa-times"></i> Reject</button>
      </div>
    </form>
  </div></div>
</div>

<script>
document.getElementById('select-all-pending')?.addEventListener('change', function() {
  document.querySelectorAll('.pending-checkbox').forEach(cb => cb.checked = this.checked);
});

function assignSelected() {
  const selected = [];
  document.querySelectorAll('.pending-checkbox:checked').forEach(cb => selected.push(cb.value));
  if (selected.length === 0) { alert('Select test cases first.'); return; }
  if (!confirm('Assign ' + selected.length + ' test case(s) to yourself?')) return;
  selected.forEach(id => {
    const form = document.createElement('form');
    form.method = 'post';
    form.action = '<?= Url::to(['default/approve-case']) ?>?id=' + id;
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '<?= Yii::$app->request->csrfParam ?>';
    csrf.value = '<?= Yii::$app->request->csrfToken ?>';
    form.appendChild(csrf);
    const action = document.createElement('input');
    action.type = 'hidden';
    action.name = 'action';
    action.value = 'review';
    form.appendChild(action);
    document.body.appendChild(form);
    form.submit();
  });
}

function approveCase(id) {
  document.getElementById('approveForm').action = '<?= Url::to(['default/approve-case']) ?>?id=' + id;
  new bootstrap.Modal(document.getElementById('approveModal')).show();
}

function requestChanges(id) {
  document.getElementById('changesForm').action = '<?= Url::to(['default/approve-case']) ?>?id=' + id;
  new bootstrap.Modal(document.getElementById('changesModal')).show();
}

function rejectCase(id) {
  document.getElementById('rejectForm').action = '<?= Url::to(['default/approve-case']) ?>?id=' + id;
  new bootstrap.Modal(document.getElementById('rejectModal')).show();
}
</script>
