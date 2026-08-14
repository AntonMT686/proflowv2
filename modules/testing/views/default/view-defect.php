<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $defect->defect_id . ' - ' . $defect->title;

$statusFlow = ['open', 'in_progress', 'fixed', 'verified', 'closed'];
$currentIdx  = array_search($defect->status, $statusFlow);
$inMainFlow = $currentIdx !== false;
$stepLabels = array_map(function ($s) { return ucfirst(str_replace('_', ' ', $s)); }, $statusFlow);
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => Html::encode($defect->defect_id) . ': ' . Html::encode($defect->title),
      'subtitle' => $defect->getSeverityBadge() . ' ' . $defect->getStatusBadge(),
      'breadcrumbs' => [['label' => 'Defects', 'url' => ['default/defects']], ['label' => $defect->defect_id]],
      'actionsHtml' => Html::a('<i class="fas fa-edit"></i> Edit', ['default/update-defect', 'id' => $defect->id], ['class' => 'btn btn-pf btn-pf-outline']),
  ]) ?>

  <?php if ($inMainFlow): ?>
    <?= $this->render('_workflow-stepper', [
        'steps' => $stepLabels,
        'current' => $currentIdx,
    ]) ?>
  <?php else: ?>
    <div class="review-callout mb-3">
      <i class="fas fa-info-circle me-1"></i>This defect is <strong><?= Html::encode(ucfirst($defect->status)) ?></strong> and sits outside the main resolution flow.
    </div>
  <?php endif; ?>

  <?php if ($defect->status === 'fixed'): ?>
    <?= $this->render('_next-action', [
        'stateText' => 'Fixed — Ready for Retest',
        'actionText' => 'Retest Now',
        'description' => 'This defect is marked fixed. Re-execute the linked test case — if the retest passes, this defect is automatically verified.',
        'actionUrl' => $defect->tc_id ? ['default/execution', 'id' => $defect->tc_id] : ['default/execution'],
    ]) ?>
  <?php endif; ?>

  <div class="row">
    <div class="col-md-8">
      <!-- Status Workflow -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Resolution Actions</div>
        <div class="pf-card-body">
          <div class="d-flex gap-2 flex-wrap">
            <?php if ($defect->canTransitionTo('in_progress') && $defect->status === 'open'): ?>
              <button class="btn btn-sm btn-pf btn-pf-info" onclick="transitionDefect(<?= $defect->id ?>, 'in_progress')"><i class="fas fa-play"></i> Start Fix</button>
            <?php endif; ?>
            <?php if ($defect->canTransitionTo('fixed')): ?>
              <button class="btn btn-sm btn-pf btn-pf-primary" onclick="showFixModal(<?= $defect->id ?>)"><i class="fas fa-check"></i> Mark Fixed</button>
            <?php endif; ?>
            <?php if ($defect->canTransitionTo('verified')): ?>
              <button class="btn btn-sm btn-pf btn-pf-success" onclick="transitionDefect(<?= $defect->id ?>, 'verified')"><i class="fas fa-check-double"></i> Verify Fix</button>
            <?php endif; ?>
            <?php if ($defect->canTransitionTo('closed')): ?>
              <button class="btn btn-sm btn-pf btn-pf-secondary" onclick="transitionDefect(<?= $defect->id ?>, 'closed')"><i class="fas fa-check-circle"></i> Close</button>
            <?php endif; ?>
            <?php if ($defect->canTransitionTo('in_progress') && $defect->status !== 'open'): ?>
              <button class="btn btn-sm btn-pf btn-pf-warning" onclick="showReopenModal(<?= $defect->id ?>)"><i class="fas fa-undo"></i> Reopen</button>
            <?php endif; ?>
            <?php if ($defect->canTransitionTo('open') && $defect->status !== 'open'): ?>
              <button class="btn btn-sm btn-pf btn-pf-warning" onclick="transitionDefect(<?= $defect->id ?>, 'open')"><i class="fas fa-undo"></i> Reopen</button>
            <?php endif; ?>
            <?php if ($defect->canTransitionTo('rejected')): ?>
              <button class="btn btn-sm btn-pf btn-pf-warning" onclick="showRejectModal(<?= $defect->id ?>)"><i class="fas fa-ban"></i> Reject</button>
            <?php endif; ?>
            <?php if ($defect->canTransitionTo('deferred')): ?>
              <button class="btn btn-sm btn-pf btn-pf-dark" onclick="showDeferModal(<?= $defect->id ?>)"><i class="fas fa-clock"></i> Defer</button>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Description -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Description</div>
        <div class="pf-card-body">
          <p class="mb-0"><?= Html::encode($defect->description ?: 'No description provided.') ?></p>
        </div>
      </div>

      <!-- Steps to Reproduce -->
      <?php if ($defect->steps_to_reproduce): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Steps to Reproduce</div>
          <div class="pf-card-body"><pre class="mb-0" style="white-space:pre-wrap"><?= Html::encode($defect->steps_to_reproduce) ?></pre></div>
        </div>
      <?php endif; ?>

      <!-- Root Cause & Fix Notes -->
      <div class="row mb-3">
        <div class="col-md-6">
          <div class="pf-card h-100">
            <div class="pf-card-header">Root Cause Analysis</div>
            <div class="pf-card-body">
              <?php if ($defect->root_cause): ?>
                <p class="mb-0"><?= Html::encode($defect->root_cause) ?></p>
              <?php else: ?>
                <p class="text-muted mb-0">Not analyzed yet.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="pf-card h-100">
            <div class="pf-card-header">Fix Notes</div>
            <div class="pf-card-body">
              <?php if ($defect->fix_notes): ?>
                <p class="mb-0"><?= Html::encode($defect->fix_notes) ?></p>
              <?php else: ?>
                <p class="text-muted mb-0">No fix notes recorded.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Related Executions -->
      <?php if ($defect->tc_id && count($executions) > 0): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Test Execution History</div>
          <div class="pf-card-body">
            <table class="pf-table">
              <thead><tr><th>Cycle</th><th>Build</th><th>Environment</th><th>Result</th><th>Failure Cause</th><th>Tester</th><th>Date</th></tr></thead>
              <tbody>
                <?php foreach ($executions as $ex): ?>
                  <tr>
                    <td><span class="badge bg-secondary"><?= Html::encode($ex->execution_cycle) ?></span></td>
                    <td><?= Html::encode($ex->build_version) ?></td>
                    <td><?= Html::encode($ex->environment) ?></td>
                    <td><?= $ex->getResultBadge() ?></td>
                    <td><small><?= $ex->failure_cause ? Html::encode($ex->getFailureCauseLabel()) : '—' ?></small></td>
                    <td><small><?= $ex->executedBy ? Html::encode($ex->executedBy->full_name) : '—' ?></small></td>
                    <td><small><?= $ex->executed_at ? date('d M Y H:i', strtotime($ex->executed_at)) : '—' ?></small></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-md-4">
      <!-- Details -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">Status</td><td><?= $defect->getStatusBadge() ?></td></tr>
            <tr><td class="text-muted">Severity</td><td><?= $defect->getSeverityBadge() ?></td></tr>
            <tr><td class="text-muted">Priority</td><td><?= $defect->getPriorityBadge() ?></td></tr>
            <tr><td class="text-muted">Type</td><td><span class="badge bg-secondary"><?= ucfirst($defect->defect_type ?: 'functional') ?></span></td></tr>
            <tr><td class="text-muted">Environment</td><td><small><?= Html::encode($defect->environment ?: '—') ?></small></td></tr>
            <tr><td class="text-muted">Fix Version</td><td><small><?= Html::encode($defect->fix_version ?: '—') ?></small></td></tr>
            <tr><td class="text-muted">Jira Key</td><td>
              <?php if ($defect->jira_issue_key): ?>
                <code class="status-pill primary"><i class="fab fa-jira"></i> <?= Html::encode($defect->jira_issue_key) ?></code>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td></tr>
          </table>
        </div>
      </div>

      <!-- Linked Entities -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Linked To</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <?php if ($defect->tc): ?>
              <tr><td class="text-muted">Test Case</td><td><a href="<?= Url::to(['default/view', 'id' => $defect->tc->id]) ?>"><?= Html::encode($defect->tc->tc_id) ?></a></td></tr>
            <?php endif; ?>
            <?php if ($defect->tcExecution): ?>
              <tr><td class="text-muted">Execution</td><td><small>#<?= $defect->tcExecution->id ?> (<?= Html::encode($defect->tcExecution->execution_cycle) ?>)</small></td></tr>
            <?php endif; ?>
          </table>
        </div>
      </div>

      <!-- Assignee -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Assignment</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">Reported By</td><td><small><?= $defect->reportedBy ? Html::encode($defect->reportedBy->full_name) : '—' ?></small></td></tr>
            <tr><td class="text-muted">Assigned To</td><td><small><?= $defect->assignedTo ? Html::encode($defect->assignedTo->full_name) : 'Unassigned' ?></small></td></tr>
          </table>
        </div>
      </div>

      <!-- Audit -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Audit</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">Created</td><td><small><?= $defect->created_at ? date('d M Y H:i', strtotime($defect->created_at)) : '—' ?></small></td></tr>
            <tr><td class="text-muted">Updated</td><td><small><?= $defect->updated_at ? date('d M Y H:i', strtotime($defect->updated_at)) : '—' ?></small></td></tr>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Fix Modal -->
<div class="modal fade" id="fixModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Mark as Fixed</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="fix-defect-id">
      <div class="mb-3">
        <label class="form-label fw-semibold">Root Cause</label>
        <textarea id="fix-root-cause" class="pf-textarea" rows="3" placeholder="Describe the root cause..."></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Fix Notes</label>
        <textarea id="fix-notes" class="pf-textarea" rows="3" placeholder="Describe how it was fixed..."></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" onclick="saveFix()"><i class="fas fa-check"></i> Mark Fixed</button>
    </div>
  </div></div>
</div>

<!-- Reject/Defer/Reopen Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="actionModalTitle">Action</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" id="action-defect-id">
      <input type="hidden" id="action-status">
      <div class="mb-3">
        <label class="form-label fw-semibold">Notes</label>
        <textarea id="action-notes" class="pf-textarea" rows="3" placeholder="Reason for this action..."></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" onclick="saveAction()"><i class="fas fa-check"></i> Confirm</button>
    </div>
  </div></div>
</div>

<script>
function transitionDefect(id, status) {
  if (!confirm('Change status to ' + status.replace('_', ' ') + '?')) return;
  const data = new URLSearchParams({id: id, status: status});
  fetch('<?= Url::to(['default/update-defect-status']) ?>', {
    method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: data
  }).then(r => r.json()).then(d => {
    if (d.success) {
      if (d.ready_for_retest) alert('Status saved. This defect is now ready for retest.');
      location.reload();
    } else {
      alert(d.error || 'Status change not allowed.');
    }
  });
}

function showFixModal(id) {
  document.getElementById('fix-defect-id').value = id;
  document.getElementById('fix-root-cause').value = '';
  document.getElementById('fix-notes').value = '';
  new bootstrap.Modal(document.getElementById('fixModal')).show();
}

function saveFix() {
  const id = document.getElementById('fix-defect-id').value;
  const data = new URLSearchParams({
    id: id, status: 'fixed',
    root_cause: document.getElementById('fix-root-cause').value,
    fix_notes: document.getElementById('fix-notes').value
  });
  fetch('<?= Url::to(['default/update-defect-status']) ?>', {
    method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: data
  }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}

function showReopenModal(id) {
  document.getElementById('action-defect-id').value = id;
  document.getElementById('action-status').value = 'in_progress';
  document.getElementById('actionModalTitle').textContent = 'Reopen Defect';
  new bootstrap.Modal(document.getElementById('actionModal')).show();
}

function showRejectModal(id) {
  document.getElementById('action-defect-id').value = id;
  document.getElementById('action-status').value = 'rejected';
  document.getElementById('actionModalTitle').textContent = 'Reject Defect';
  new bootstrap.Modal(document.getElementById('actionModal')).show();
}

function showDeferModal(id) {
  document.getElementById('action-defect-id').value = id;
  document.getElementById('action-status').value = 'deferred';
  document.getElementById('actionModalTitle').textContent = 'Defer Defect';
  new bootstrap.Modal(document.getElementById('actionModal')).show();
}

function saveAction() {
  const id = document.getElementById('action-defect-id').value;
  const status = document.getElementById('action-status').value;
  const notes = document.getElementById('action-notes').value;
  const data = new URLSearchParams({id: id, status: status, fix_notes: notes});
  fetch('<?= Url::to(['default/update-defect-status']) ?>', {
    method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: data
  }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}
</script>
