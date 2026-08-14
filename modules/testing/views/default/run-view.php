<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $run->run_id . ' - ' . $run->name;

// ---- Workflow stepper state -------------------------------------------------
$runFlow = ['draft' => 0, 'planned' => 1, 'in_progress' => 2, 'completed' => 3, 'closed' => 4];
$isCancelled = $run->status === 'cancelled';
$currentStep = $runFlow[$run->status] ?? 0;
$progress = $run->getProgress();

// ---- Automation: mapped pending cases + jobs for this run --------------------
$runTcIds = $run->getRunCases()->select('tc_id')->column();
$mappedCount = 0;
$automationJobs = [];
if (!empty($runTcIds)) {
    $mappedCount = \app\models\AutomationMapping::find()
        ->where(['project_id' => $project->id, 'is_active' => 1, 'tc_id' => $runTcIds])
        ->count();
    $automationJobs = \app\models\AutomationJob::find()
        ->where(['test_run_id' => $run->id])
        ->orderBy(['id' => SORT_DESC])
        ->limit(5)
        ->all();
}
$canAutomate = $mappedCount > 0 && in_array($run->status, ['planned', 'in_progress']);

// ---- Next action per status ---------------------------------------------------
$nextActionCfg = null;
switch ($run->status) {
    case 'draft':
        $nextActionCfg = [
            'stateText' => 'Draft',
            'actionText' => 'Add test cases, then start the run',
            'description' => 'Add test cases to this run, then start execution when ready.',
            'actionHtml' =>
                '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="showAddCasesModal()"><i class="fas fa-plus"></i> Add Test Cases</button>'
                . ($run->canTransitionTo('in_progress') ? '<button type="button" class="btn btn-pf btn-pf-primary btn-lg" onclick="startRun()"><i class="fas fa-play"></i> Start Run</button>' : ''),
        ];
        break;
    case 'planned':
        $nextActionCfg = [
            'stateText' => 'Planned',
            'actionText' => 'Start Run',
            'description' => 'Start this run to begin executing its test cases.',
            'actionHtml' => $run->canTransitionTo('in_progress')
                ? '<button type="button" class="btn btn-pf btn-pf-primary btn-lg" onclick="startRun()"><i class="fas fa-play"></i> Start Run</button>'
                : '',
        ];
        break;
    case 'in_progress':
        $nextActionCfg = [
            'stateText' => 'In Progress',
            'actionText' => 'Execute Cases',
            'description' => 'Execute the test cases in this run and record results.'
                . ($canAutomate ? ' ' . $mappedCount . ' case(s) have automation mappings and can run automatically.' : ''),
            'actionHtml' =>
                Html::a('<i class="fas fa-play-circle"></i> Execute Cases', ['default/execution', 'run_id' => $run->id], ['class' => 'btn btn-pf btn-pf-primary btn-lg'])
                . ($canAutomate ? '<button type="button" class="btn btn-pf btn-pf-info btn-lg" onclick="runAutomate()"><i class="fas fa-robot"></i> Run Automated (' . $mappedCount . ')</button>' : '')
                . ($run->canTransitionTo('completed') ? '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="updateRunStatus(\'completed\')"><i class="fas fa-flag-checkered"></i> Mark Completed</button>' : ''),
        ];
        break;
    case 'closed':
        $nextActionCfg = [
            'stateText' => 'Closed',
            'actionText' => 'Run Closed',
            'description' => 'This run is closed and read-only.',
        ];
        break;
    case 'cancelled':
        $nextActionCfg = [
            'stateText' => 'Cancelled',
            'actionText' => 'Reopen as Draft',
            'description' => 'This run was cancelled. You can reopen it as a draft.',
            'actionHtml' => $run->canTransitionTo('draft')
                ? '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="updateRunStatus(\'draft\')"><i class="fas fa-undo"></i> Reopen as Draft</button>'
                : '',
        ];
        break;
}
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => Html::encode($run->run_id) . ': ' . Html::encode($run->name),
      'subtitle' => $run->getExecutionTypeLabel() . ' · ' . Html::encode($run->environment ?: 'Unset environment'),
      'breadcrumbs' => [['label' => 'Test Runs', 'url' => ['default/run-index']], ['label' => $run->run_id]],
      'actionsHtml' =>
          (!in_array($run->status, ['closed', 'cancelled'])
              ? Html::a('<i class="fas fa-edit"></i> Edit', ['default/run-edit', 'id' => $run->id], ['class' => 'btn btn-pf btn-pf-outline'])
              : ''),
  ]) ?>

  <?php if (!$isCancelled): ?>
    <?= $this->render('_workflow-stepper', [
        'steps' => ['Draft', 'Planned', 'In Progress', 'Completed', 'Closed'],
        'current' => $currentStep,
    ]) ?>
  <?php else: ?>
    <div class="review-callout mb-3"><i class="fas fa-ban me-1"></i>This run is <strong>cancelled</strong>.</div>
  <?php endif; ?>

  <?php if ($nextActionCfg): ?>
    <?= $this->render('_next-action', $nextActionCfg) ?>
  <?php endif; ?>

  <?php if (!empty($automationJobs)): ?>
    <div class="pf-card mb-3" id="automation-jobs-card">
      <div class="pf-card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-robot me-1"></i> Automation Jobs</span>
        <?= Html::a('<i class="fas fa-arrow-right"></i> All Jobs', ['default/automation'], ['class' => 'btn btn-pf btn-pf-sm btn-pf-outline']) ?>
      </div>
      <div class="pf-card-body pf-table-responsive">
        <table class="pf-table">
          <thead><tr><th>Job</th><th>Tool</th><th>Status</th><th>Progress</th><th>Queued</th></tr></thead>
          <tbody>
            <?php foreach ($automationJobs as $job): ?>
              <tr data-job-id="<?= $job->id ?>" data-job-finished="<?= $job->isFinished() ? 1 : 0 ?>">
                <td><strong><?= $job->getJobId() ?></strong></td>
                <td><span class="badge bg-secondary"><?= Html::encode(ucfirst($job->tool_type)) ?></span></td>
                <td class="job-status-cell"><?= $job->getStatusBadge() ?></td>
                <td style="min-width:160px">
                  <div class="pf-progress"><div class="pf-progress-bar bg-success job-progress-bar" style="width: <?= $job->getProgress() ?>%"></div></div>
                  <small class="text-muted job-progress-text"><?= $job->passed ?>/<?= $job->total ?> passed<?= $job->failed ? ' · ' . $job->failed . ' failed' : '' ?></small>
                </td>
                <td><small class="text-muted"><?= Html::encode($job->queued_at) ?></small></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($run->status === 'completed'): ?>
    <?php $eval = $run->getExitEvaluation(); ?>
    <div class="pf-card mb-3">
      <div class="pf-card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-clipboard-check text-primary me-2"></i>Exit Evaluation</span>
        <span class="status-pill <?= $eval['ready_for_closure'] ? 'success' : 'warning' ?>">
          <i class="fas <?= $eval['ready_for_closure'] ? 'fa-check' : 'fa-exclamation-triangle' ?>"></i>
          <?= $eval['ready_for_closure'] ? 'Ready for closure' : 'Not ready for closure' ?>
        </span>
      </div>
      <div class="pf-card-body">
        <div class="row">
          <div class="col-md-6">
            <div class="exit-check <?= $eval['checks']['all_executed'] ? 'pass' : 'fail' ?>">
              <i class="fas <?= $eval['checks']['all_executed'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
              All cases executed (<?= $eval['total'] - $eval['not_run'] ?>/<?= $eval['total'] ?> executed)
            </div>
            <div class="exit-check <?= $eval['checks']['no_failures'] ? 'pass' : 'fail' ?>">
              <i class="fas <?= $eval['checks']['no_failures'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
              No failed cases (<?= $eval['failed'] ?> failed)
            </div>
            <div class="exit-check <?= $eval['checks']['no_critical_defects'] ? 'pass' : 'fail' ?>">
              <i class="fas <?= $eval['checks']['no_critical_defects'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
              No critical open defects (<?= $eval['critical_open_defects'] ?> critical/blocker open)
            </div>
            <div class="exit-check <?= $eval['checks']['no_open_defects'] ? 'pass' : 'fail' ?>">
              <i class="fas <?= $eval['checks']['no_open_defects'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
              No open defects (<?= $eval['open_defects'] ?> open)
            </div>
          </div>
          <div class="col-md-6">
            <table class="table table-sm table-borderless mb-3">
              <tr><td class="text-muted">Pass Rate</td><td><strong><?= $eval['pass_rate'] ?>%</strong></td></tr>
              <tr><td class="text-muted">Progress</td><td><strong><?= $eval['progress'] ?>%</strong></td></tr>
              <tr><td class="text-muted">Passed / Failed</td><td><span class="text-success fw-semibold"><?= $eval['passed'] ?></span> / <span class="text-danger fw-semibold"><?= $eval['failed'] ?></span></td></tr>
              <tr><td class="text-muted">Blocked / Skipped</td><td><?= $eval['blocked'] ?> / <?= $eval['skipped'] ?></td></tr>
            </table>
            <?php if ($run->canTransitionTo('closed')): ?>
              <button type="button" class="btn btn-pf btn-pf-primary" onclick="showCloseModal()"><i class="fas fa-lock"></i> Close Run</button>
            <?php endif; ?>
            <?php if ($run->canTransitionTo('in_progress')): ?>
              <button type="button" class="btn btn-pf btn-pf-outline" onclick="updateRunStatus('in_progress')"><i class="fas fa-undo"></i> Reopen Execution</button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="stats-grid mb-4">
    <div class="stat-card"><div class="stat-value"><?= $run->getTestCasesCount() ?></div><div class="stat-label">Test Cases</div></div>
    <div class="stat-card"><div class="stat-value text-info"><?= $progress['pending'] ?? 0 ?></div><div class="stat-label">Pending</div></div>
    <div class="stat-card"><div class="stat-value text-success"><?= $progress['passed'] ?? 0 ?></div><div class="stat-label">Passed</div></div>
    <div class="stat-card"><div class="stat-value text-danger"><?= $progress['failed'] ?? 0 ?></div><div class="stat-label">Failed</div></div>
  </div>

  <div class="row">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex justify-content-between align-items-center">
          <span>Run Cases (<?= $run->getTestCasesCount() ?>)</span>
          <?php if (in_array($run->status, ['draft', 'planned'])): ?>
            <button type="button" class="btn btn-sm btn-pf btn-pf-primary" onclick="showAddCasesModal()"><i class="fas fa-plus"></i> Add Cases</button>
          <?php endif; ?>
        </div>
        <div class="pf-card-body">
          <?php if ($run->getTestCasesCount() > 0): ?>
            <div class="pf-table-responsive">
              <table class="pf-table">
                <thead><tr><th style="width:40px">#</th><th>TC ID</th><th>Title</th><th>Priority</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($run->getRunCases()->with('testCase')->all() as $i => $rc): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><strong><?= Html::encode($rc->testCase->tc_id) ?></strong></td>
                      <td><?= Html::encode($rc->testCase->title) ?></td>
                      <td><?= $rc->testCase->getPriorityBadge() ?></td>
                      <td><?= $rc->getStatusBadge() ?></td>
                      <td>
                        <div class="d-flex gap-1">
                          <a href="<?= Url::to(['default/execution', 'id' => $rc->testCase->id, 'run_id' => $run->id]) ?>" class="btn btn-sm btn-pf btn-pf-outline" title="Execute">
                            <i class="fas fa-play-circle"></i>
                          </a>
                          <button type="button" class="btn btn-sm btn-pf btn-pf-outline" onclick="updateCaseStatus(<?= $rc->id ?>, this)" title="Cycle Status"><i class="fas fa-sync-alt"></i></button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state py-4">
              <i class="fas fa-file-alt"></i>
              <p class="mb-2">No test cases in this run yet.</p>
              <button type="button" class="btn btn-pf btn-pf-primary btn-pf-sm" onclick="showAddCasesModal()"><i class="fas fa-plus"></i> Add Cases</button>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">Run ID</td><td><strong><?= Html::encode($run->run_id) ?></strong></td></tr>
            <tr><td class="text-muted">Plan</td><td><?= $run->plan ? Html::a($run->plan->getPlanId(), ['default/plan-view', 'id' => $run->plan->id], ['class' => 'text-decoration-none']) : '—' ?></td></tr>
            <tr><td class="text-muted">Type</td><td><?= $run->getExecutionTypeBadge() ?></td></tr>
            <tr><td class="text-muted">Status</td><td><?= $run->getStatusBadge() ?></td></tr>
            <tr><td class="text-muted">Progress</td><td><strong><?= $run->getExecutionProgress() ?>%</strong></td></tr>
            <tr><td class="text-muted">Pass Rate</td><td><strong><?= $run->getPassRate() ?>%</strong></td></tr>
            <tr><td class="text-muted">Environment</td><td><?= Html::encode($run->environment ?: '—') ?></td></tr>
            <tr><td class="text-muted">Build</td><td><?= Html::encode($run->build_version ?: '—') ?></td></tr>
            <tr><td class="text-muted">Browser</td><td><?= Html::encode($run->browser ?: '—') ?></td></tr>
            <tr><td class="text-muted">Created By</td><td><?= $run->createdBy ? Html::encode($run->createdBy->full_name) : '—' ?></td></tr>
            <tr><td class="text-muted">Created At</td><td><?= $run->created_at ? date('d M Y H:i', strtotime($run->created_at)) : '—' ?></td></tr>
          </table>
        </div>
      </div>

      <div class="pf-card">
        <div class="pf-card-header">Description</div>
        <div class="pf-card-body">
          <?= $run->description ? nl2br(Html::encode($run->description)) : '<span class="text-muted">No description.</span>' ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Cases Modal -->
<div class="modal fade" id="addCasesModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Add Test Cases to Run</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3">
        <input type="text" id="case-search-run" class="pf-input" placeholder="Search test cases..." oninput="filterCasesRun()">
      </div>
      <div style="max-height:400px;overflow-y:auto">
        <table class="pf-table table-sm">
          <thead><tr><th style="width:40px"><input type="checkbox" id="select-all-run-cases" onchange="toggleAllRunCases()"></th><th>TC ID</th><th>Title</th><th>Priority</th></tr></thead>
          <tbody id="run-cases-body">
            <?php foreach ($allCases as $tc): ?>
              <?php if (!in_array($tc->id, $linkedCaseIds)): ?>
                <tr class="run-case-row" data-search="<?= strtolower(Html::encode($tc->tc_id . ' ' . $tc->title)) ?>">
                  <td><input type="checkbox" class="run-case-checkbox" value="<?= $tc->id ?>"></td>
                  <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                  <td><?= Html::encode($tc->title) ?></td>
                  <td><?= $tc->getPriorityBadge() ?></td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" onclick="addSelectedRunCases()"><i class="fas fa-plus"></i> Add Selected</button>
    </div>
  </div></div>
</div>

<!-- Close Run Modal -->
<div class="modal fade" id="closeRunModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Close Run</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p>Closing the run makes it read-only. Add review notes summarizing the outcome.</p>
      <div class="mb-0">
        <label class="form-label fw-semibold">Review Notes</label>
        <textarea id="close-review-notes" class="pf-textarea" rows="4" placeholder="Summary of run results, remaining risks, sign-off notes..."></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" onclick="closeRun()"><i class="fas fa-lock"></i> Close Run</button>
    </div>
  </div></div>
</div>

<script>
function startRun() {
  if (!confirm('Start this test run?')) return;
  fetch('<?= Url::to(['default/run-start']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({id: <?= $run->id ?>})
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Failed to start run.');
  });
}

function runAutomate() {
  if (!confirm('Dispatch automated execution for the mapped cases in this run?')) return;
  fetch('<?= Url::to(['default/run-automate']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({id: <?= $run->id ?>})
  }).then(r => r.json()).then(d => {
    if (d.success) {
      let msg = 'Automation job(s) dispatched.';
      if (d.unmapped_cases) msg += ' ' + d.unmapped_cases + ' case(s) have no mapping and stay manual.';
      if (d.warnings && d.warnings.length) msg += '\n' + d.warnings.join('\n');
      alert(msg);
      location.reload();
    } else {
      alert(d.error || 'Failed to dispatch automation.');
    }
  }).catch(() => alert('Failed to dispatch automation.'));
}

// Poll active automation jobs until finished, then reload to refresh stats
(function pollAutomationJobs() {
  const rows = document.querySelectorAll('#automation-jobs-card tr[data-job-id]');
  const active = [];
  rows.forEach(row => { if (row.dataset.jobFinished !== '1') active.push(row.dataset.jobId); });
  if (!active.length) return;

  let pending = active.length;
  let anyFinished = false;
  active.forEach(jobId => {
    fetch('<?= Url::to(['default/job-status', 'id' => '__JOB__']) ?>'.replace('__JOB__', jobId))
      .then(r => r.json())
      .then(d => {
        if (d.success && d.finished) anyFinished = true;
      })
      .catch(() => {})
      .finally(() => {
        if (--pending === 0) {
          if (anyFinished) location.reload();
          else setTimeout(pollAutomationJobs, 5000);
        }
      });
  });
})();

function updateRunStatus(status) {
  if (!confirm('Change run status to "' + status.replace('_', ' ') + '"?')) return;
  fetch('<?= Url::to(['default/run-update-status']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({id: <?= $run->id ?>, status: status})
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Status change not allowed.');
  });
}

function showCloseModal() {
  new bootstrap.Modal(document.getElementById('closeRunModal')).show();
}

function closeRun() {
  fetch('<?= Url::to(['default/run-update-status']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({
      id: <?= $run->id ?>,
      status: 'closed',
      review_notes: document.getElementById('close-review-notes').value
    })
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Failed to close run.');
  });
}

function showAddCasesModal() {
  new bootstrap.Modal(document.getElementById('addCasesModal')).show();
}

function filterCasesRun() {
  const search = document.getElementById('case-search-run').value.toLowerCase();
  document.querySelectorAll('.run-case-row').forEach(row => {
    row.style.display = row.dataset.search.includes(search) ? '' : 'none';
  });
}

function toggleAllRunCases() {
  const checked = document.getElementById('select-all-run-cases').checked;
  document.querySelectorAll('.run-case-checkbox').forEach(cb => {
    if (cb.closest('.run-case-row').style.display !== 'none') {
      cb.checked = checked;
    }
  });
}

function addSelectedRunCases() {
  const selected = [];
  document.querySelectorAll('.run-case-checkbox:checked').forEach(cb => selected.push(cb.value));
  if (selected.length === 0) { alert('Select test cases first.'); return; }

  let added = 0;
  selected.forEach(tcId => {
    fetch('<?= Url::to(['default/run-save-case']) ?>', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: new URLSearchParams({
        run_id: <?= $run->id ?>,
        tc_id: tcId
      })
    }).then(r => r.json()).then(d => {
      added++;
      if (added === selected.length) location.reload();
    });
  });
}

function updateCaseStatus(rcId, btn) {
  const statuses = ['not_run', 'in_progress', 'pass', 'fail', 'blocked', 'skipped'];
  const labelMap = {
    'not run': 'not_run',
    'in progress': 'in_progress',
    'pass': 'pass',
    'fail': 'fail',
    'blocked': 'blocked',
    'skipped': 'skipped'
  };
  const currentLabel = btn.closest('tr').querySelector('.badge').textContent.trim().toLowerCase();
  const currentStatus = labelMap[currentLabel] || 'not_run';
  const nextStatus = statuses[(statuses.indexOf(currentStatus) + 1) % statuses.length];

  fetch('<?= Url::to(['default/run-update-case-status']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({
      rc_id: rcId,
      status: nextStatus
    })
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
  });
}
</script>
