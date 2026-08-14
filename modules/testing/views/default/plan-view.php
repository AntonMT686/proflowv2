<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $plan->getPlanId() . ' - ' . $plan->name;

// ---- Workflow stepper state -------------------------------------------------
$planFlow = ['draft' => 0, 'approved' => 1, 'active' => 2, 'completed' => 3];
$currentStep = $planFlow[$plan->status] ?? 0;

// ---- Next action per status ---------------------------------------------------
$nextActionCfg = null;
switch ($plan->status) {
    case 'draft':
        $nextActionCfg = [
            'stateText' => 'Draft',
            'actionText' => 'Submit for Approval',
            'description' => 'Review the plan details, then submit it for approval.',
            'actionHtml' => '<button type="button" class="btn btn-pf btn-pf-primary btn-lg" onclick="transitionPlan(\'approved\')"><i class="fas fa-check"></i> Submit for Approval</button>',
        ];
        break;
    case 'approved':
        $nextActionCfg = [
            'stateText' => 'Approved',
            'actionText' => 'Activate Plan',
            'description' => 'Activate this plan to start creating test runs against it.',
            'actionHtml' => '<button type="button" class="btn btn-pf btn-pf-primary btn-lg" onclick="transitionPlan(\'active\')"><i class="fas fa-play"></i> Activate Plan</button>',
        ];
        break;
    case 'active':
        $nextActionCfg = [
            'stateText' => 'Active',
            'actionText' => 'Create Test Run',
            'description' => 'Create a test run from this plan to begin execution. Mark the plan completed when testing is done.',
            'actionHtml' =>
                Html::a('<i class="fas fa-play-circle"></i> Create Test Run', ['default/run-create', 'plan_id' => $plan->id], ['class' => 'btn btn-pf btn-pf-primary btn-lg'])
                . '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="transitionPlan(\'completed\')"><i class="fas fa-flag-checkered"></i> Mark Completed</button>',
        ];
        break;
    case 'completed':
        $nextActionCfg = [
            'stateText' => 'Completed',
            'actionText' => 'Plan Completed',
            'description' => 'This plan is complete. You can archive it to keep the list tidy.',
            'actionHtml' => '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="transitionPlan(\'archived\')"><i class="fas fa-archive"></i> Archive Plan</button>',
        ];
        break;
}
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => Html::encode($plan->getPlanId()) . ': ' . Html::encode($plan->name),
      'subtitle' => 'Version ' . Html::encode($plan->version) . ' · ' . $plan->getStatusBadge(),
      'breadcrumbs' => [['label' => 'Test Plans', 'url' => ['default/plan-index']], ['label' => $plan->getPlanId()]],
      'actionsHtml' =>
          Html::a('<i class="fas fa-edit"></i> Edit', ['default/plan-edit', 'id' => $plan->id], ['class' => 'btn btn-pf btn-pf-outline'])
          . ($plan->status === 'active' ? Html::a('<i class="fas fa-play"></i> Create Run', ['default/run-create', 'plan_id' => $plan->id], ['class' => 'btn btn-pf btn-pf-primary']) : ''),
  ]) ?>

  <?php if ($plan->status !== 'archived'): ?>
    <?= $this->render('_workflow-stepper', [
        'steps' => ['Draft', 'Approved', 'Active', 'Completed'],
        'current' => $currentStep,
    ]) ?>
  <?php else: ?>
    <div class="review-callout mb-3"><i class="fas fa-archive me-1"></i>This plan is <strong>archived</strong> and read-only.</div>
  <?php endif; ?>

  <?php if ($nextActionCfg): ?>
    <?= $this->render('_next-action', $nextActionCfg) ?>
  <?php endif; ?>

  <div class="row">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <div class="row">
            <div class="col-md-6">
              <table class="table table-sm table-borderless mb-0">
                <tr><td class="text-muted" style="width:120px">Status</td><td><?= $plan->getStatusBadge() ?></td></tr>
                <tr><td class="text-muted">Owner</td><td><?= $plan->owner ? Html::encode($plan->owner->full_name) : '—' ?></td></tr>
                <tr><td class="text-muted">Environment</td><td><?= Html::encode($plan->environment ?: '—') ?></td></tr>
                <tr><td class="text-muted">Start Date</td><td><?= $plan->start_date ? date('d M Y', strtotime($plan->start_date)) : '—' ?></td></tr>
                <tr><td class="text-muted">End Date</td><td><?= $plan->end_date ? date('d M Y', strtotime($plan->end_date)) : '—' ?></td></tr>
              </table>
            </div>
            <div class="col-md-6">
              <table class="table table-sm table-borderless mb-0">
                <tr><td class="text-muted" style="width:120px">Suites</td><td><span class="badge bg-info"><?= $plan->getSuites()->count() ?></span></td></tr>
                <tr><td class="text-muted">Test Cases</td><td><span class="badge bg-info"><?= $plan->getTestCasesCount() ?></span></td></tr>
                <tr><td class="text-muted">Runs</td><td><span class="badge bg-info"><?= $plan->getRuns()->count() ?></span></td></tr>
                <tr><td class="text-muted">Created By</td><td><?= $plan->createdBy ? Html::encode($plan->createdBy->full_name) : '—' ?></td></tr>
                <tr><td class="text-muted">Created At</td><td><?= $plan->created_at ? date('d M Y H:i', strtotime($plan->created_at)) : '—' ?></td></tr>
              </table>
            </div>
          </div>
        </div>
      </div>

      <?php if ($plan->objective): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Objective</div>
          <div class="pf-card-body"><?= nl2br(Html::encode($plan->objective)) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($plan->scope): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Scope</div>
          <div class="pf-card-body"><?= nl2br(Html::encode($plan->scope)) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($plan->test_strategy): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Test Strategy</div>
          <div class="pf-card-body"><?= nl2br(Html::encode($plan->test_strategy)) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($plan->entry_criteria || $plan->exit_criteria): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Criteria</div>
          <div class="pf-card-body">
            <div class="row">
              <?php if ($plan->entry_criteria): ?>
                <div class="col-md-6">
                  <h6 class="fw-semibold">Entry Criteria</h6>
                  <p><?= nl2br(Html::encode($plan->entry_criteria)) ?></p>
                </div>
              <?php endif; ?>
              <?php if ($plan->exit_criteria): ?>
                <div class="col-md-6">
                  <h6 class="fw-semibold">Exit Criteria</h6>
                  <p><?= nl2br(Html::encode($plan->exit_criteria)) ?></p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex justify-content-between align-items-center">
          <span>Linked Suites (<?= $plan->getSuites()->count() ?>)</span>
          <button type="button" class="btn btn-sm btn-pf btn-pf-primary" onclick="showAddSuiteModal()"><i class="fas fa-plus"></i> Add Suite</button>
        </div>
        <div class="pf-card-body">
          <?php if ($plan->getSuites()->count() > 0): ?>
            <div class="pf-table-responsive">
              <table class="pf-table">
                <thead><tr><th>Suite ID</th><th>Name</th><th>Type</th><th>Test Cases</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($plan->getSuites()->all() as $suite): ?>
                    <tr id="suite-row-<?= $suite->id ?>">
                      <td><strong><?= Html::encode($suite->suite_id) ?></strong></td>
                      <td><a href="<?= Url::to(['default/suite-view', 'id' => $suite->id]) ?>" class="text-decoration-none"><?= Html::encode($suite->name) ?></a></td>
                      <td><?= $suite->getTypeBadge() ?></td>
                      <td><span class="badge bg-info"><?= $suite->getTestCasesCount() ?></span></td>
                      <td>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeSuite(<?= $suite->id ?>)" title="Remove"><i class="fas fa-times"></i></button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state py-4">
              <i class="fas fa-th-large"></i>
              <p class="mb-2">No suites linked yet. Add test suites to organize your test cases.</p>
              <button type="button" class="btn btn-pf btn-pf-primary btn-pf-sm" onclick="showAddSuiteModal()"><i class="fas fa-plus"></i> Add Suite</button>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($plan->getRuns()->count() > 0): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Test Runs (<?= $plan->getRuns()->count() ?>)</div>
          <div class="pf-card-body">
            <div class="pf-table-responsive">
              <table class="pf-table">
                <thead><tr><th>Run ID</th><th>Name</th><th>Status</th><th>Pass Rate</th><th>Created</th></tr></thead>
                <tbody>
                  <?php foreach ($plan->getRuns()->orderBy(['created_at' => SORT_DESC])->all() as $run): ?>
                    <tr>
                      <td><a href="<?= Url::to(['default/run-view', 'id' => $run->id]) ?>" class="text-decoration-none"><strong><?= Html::encode($run->run_id) ?></strong></a></td>
                      <td><?= Html::encode($run->name) ?></td>
                      <td><?= $run->getStatusBadge() ?></td>
                      <td><strong><?= $run->getPassRate() ?>%</strong></td>
                      <td><small><?= $run->created_at ? date('d M Y', strtotime($run->created_at)) : '—' ?></small></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Description</div>
        <div class="pf-card-body">
          <?= $plan->description ? nl2br(Html::encode($plan->description)) : '<span class="text-muted">No description provided.</span>' ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Suite Modal -->
<div class="modal fade" id="addSuiteModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Add Suite to Plan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3">
        <label class="form-label fw-semibold">Select Suite</label>
        <select id="add-suite-select" class="pf-select">
          <option value="">-- Select Suite --</option>
          <?php foreach ($suites as $suite): ?>
            <?php if (!in_array($suite->id, $linkedSuiteIds)): ?>
              <option value="<?= $suite->id ?>"><?= Html::encode($suite->suite_id . ' - ' . $suite->name) ?></option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" onclick="addSuite()"><i class="fas fa-plus"></i> Add</button>
    </div>
  </div></div>
</div>

<script>
function transitionPlan(status) {
  if (!confirm('Change plan status to "' + status.replace('_', ' ') + '"?')) return;
  fetch('<?= Url::to(['default/plan-update-status']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({id: <?= $plan->id ?>, status: status})
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Status change not allowed.');
  });
}

function showAddSuiteModal() {
  new bootstrap.Modal(document.getElementById('addSuiteModal')).show();
}

function addSuite() {
  const suiteId = document.getElementById('add-suite-select').value;
  if (!suiteId) { alert('Please select a suite.'); return; }

  fetch('<?= Url::to(['default/plan-save-suite']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({
      plan_id: <?= $plan->id ?>,
      suite_id: suiteId
    })
  }).then(r => r.json()).then(d => {
    if (d.success) {
      location.reload();
    } else {
      alert(d.error || 'Failed to add suite.');
    }
  });
}

function removeSuite(suiteId) {
  if (!confirm('Remove this suite from the plan?')) return;

  fetch('<?= Url::to(['default/plan-remove-suite']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({
      plan_id: <?= $plan->id ?>,
      suite_id: suiteId
    })
  }).then(r => r.json()).then(d => {
    if (d.success) {
      document.getElementById('suite-row-' + suiteId)?.remove();
    } else {
      alert(d.error || 'Failed to remove suite.');
    }
  });
}
</script>
