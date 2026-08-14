<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Test Execution';

$results = ['pass' => 'Pass', 'fail' => 'Fail', 'blocked' => 'Blocked', 'skipped' => 'Skipped'];
$failureCauses = \app\models\TestExecution::getFailureCauseOptions();

$headerActions =
    Html::a('<i class="fas fa-file-alt"></i> STR Report', ['default/str-report'], ['class' => 'btn btn-pf btn-pf-outline']);
if ($run) {
    $headerActions = Html::a('<i class="fas fa-arrow-left"></i> Back to Run', ['default/run-view', 'id' => $run->id], ['class' => 'btn btn-pf btn-pf-outline']) . $headerActions;
}
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Test Execution',
      'subtitle' => 'Record execution results, failure analysis and evidence',
      'breadcrumbs' => [['label' => 'Execution']],
      'actionsHtml' => $headerActions,
  ]) ?>

  <?php if ($run): ?>
    <div class="run-context-banner">
      <div class="d-flex align-items-center gap-3 flex-wrap">
        <i class="fas fa-play-circle text-primary"></i>
        <div>
          <strong><?= Html::encode($run->run_id) ?>: <?= Html::encode($run->name) ?></strong>
          <div class="text-muted small">
            <?= $run->getExecutionTypeLabel() ?> · <?= Html::encode($run->environment ?: 'Unset environment') ?> · Build: <?= Html::encode($run->build_version ?: 'Unset') ?>
          </div>
        </div>
        <?= $run->getStatusBadge() ?>
      </div>
      <div class="d-flex align-items-center gap-2" style="min-width:200px">
        <div class="pf-progress flex-grow-1">
          <div class="pf-progress-bar success" style="width: <?= $run->getExecutionProgress() ?>%"></div>
        </div>
        <small class="text-muted"><?= $run->getExecutionProgress() ?>%</small>
      </div>
    </div>
  <?php endif; ?>

  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <div class="row align-items-end g-3">
        <div class="col-md-3">
          <label class="form-label fw-semibold small">Execution Cycle</label>
          <input type="text" id="exec-cycle" class="pf-input" value="Cycle 1" placeholder="e.g. Cycle 1" list="cycle-list">
          <datalist id="cycle-list">
            <?php foreach ($cycles as $c): ?>
              <option value="<?= Html::encode($c) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold small">Build Version</label>
          <input type="text" id="exec-build" class="pf-input" value="<?= $run ? Html::encode($run->build_version) : 'v1.0' ?>" placeholder="e.g. v1.0">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold small">Environment</label>
          <select id="exec-env" class="pf-select">
            <?php foreach (['Development', 'Staging', 'UAT', 'Production'] as $env): ?>
              <option value="<?= $env ?>" <?= ($run && $run->environment === $env) ? 'selected' : '' ?>><?= $env ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <button type="button" class="btn btn-pf btn-pf-primary w-100" onclick="applyFilters()"><i class="fas fa-filter"></i> Apply</button>
        </div>
      </div>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-header d-flex justify-content-between align-items-center">
      <span>Test Cases Ready for Execution (<?= count($testCases) ?>)</span>
      <span class="text-muted small"><?= $run ? 'Cases in ' . Html::encode($run->run_id) : 'Showing approved test cases' ?></span>
    </div>
    <div class="pf-card-body">
      <?php if (count($testCases) > 0): ?>
        <div class="pf-table-responsive">
          <table class="pf-table">
            <thead><tr><th>TC ID</th><th>Title</th><th>Requirement</th><th>Steps</th><th>Priority</th><th>Last Run</th><th>Status</th><th style="width:120px">Actions</th></tr></thead>
            <tbody>
              <?php foreach ($testCases as $tc): ?>
                <tr id="tc-row-<?= $tc->id ?>">
                  <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                  <td><a href="<?= Url::to(['default/view', 'id' => $tc->id]) ?>" class="text-decoration-none"><?= Html::encode($tc->title) ?></a></td>
                  <td><small><?= $tc->requirement ? Html::encode($tc->requirement->req_id) : '—' ?></small></td>
                  <td><span class="badge bg-info"><?= $tc->getStepCount() ?></span></td>
                  <td><?= $tc->getPriorityBadge() ?></td>
                  <td>
                    <?php
                    $lastEx = $tc->getLastExecution();
                    echo $lastEx ? '<small>' . date('d M Y', strtotime($lastEx->executed_at)) . '</small>' : '<span class="text-muted">—</span>';
                    ?>
                  </td>
                  <td><?= $tc->getStatusBadge() ?></td>
                  <td>
                    <button type="button" class="btn btn-sm btn-pf btn-pf-primary exec-btn"
                      data-id="<?= $tc->id ?>"
                      data-tcid="<?= Html::encode($tc->tc_id) ?>"
                      data-title="<?= Html::encode($tc->title) ?>"
                      onclick="executeCase(<?= $tc->id ?>, <?= json_encode($tc->tc_id) ?>, <?= json_encode($tc->title) ?>)">
                      <i class="fas fa-play"></i> Run
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <i class="fas fa-clipboard-check"></i>
          <h5>No test cases ready</h5>
          <p>No approved test cases available for execution. Approve test cases in the review queue first.</p>
          <?= Html::a('<i class="fas fa-check-double"></i> Go to Review', ['default/review'], ['class' => 'btn btn-pf btn-pf-primary']) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Toast container -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;" id="exec-toasts"></div>

<!-- Execute Modal -->
<div class="modal fade" id="executeModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">Execute: <span id="exec-tc-id"></span></h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <p class="text-muted" id="exec-tc-title"></p>
      <input type="hidden" id="exec-tc-hidden">
      <input type="hidden" id="exec-run-id" value="<?= $run ? $run->id : '' ?>">
      <div class="mb-3">
        <label class="form-label fw-semibold">Result <span class="text-danger">*</span></label>
        <select id="exec-result" class="pf-select" onchange="toggleFailureAnalysis()">
          <?php foreach ($results as $k => $v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Failure analysis (only when result = fail) -->
      <div class="mb-3" id="failure-analysis" style="display:none">
        <div class="border rounded p-3" style="border-color: rgba(220,53,69,0.3)!important; background: rgba(220,53,69,0.03);">
          <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Failure Cause</label>
          <select id="exec-failure-cause" class="pf-select">
            <option value="">Select a cause...</option>
            <?php foreach ($failureCauses as $k => $v): ?>
              <option value="<?= $k ?>"><?= Html::encode($v) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted d-block mt-1">
            <i class="fas fa-info-circle me-1"></i>Selecting <strong>Application Defect</strong> will create a defect (or link an existing open defect for this case).
          </small>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Actual Result</label>
        <textarea id="exec-actual" class="pf-textarea" rows="3" placeholder="Describe what actually happened..."></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Notes</label>
        <textarea id="exec-notes" class="pf-textarea" rows="2" placeholder="Any additional notes..."></textarea>
      </div>

      <!-- Evidence Upload Section -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Evidence Attachments</label>
        <div class="border rounded p-3">
          <div class="row g-2 mb-2">
            <div class="col-md-8">
              <input type="file" id="evidence-files" name="evidence_file" class="form-control form-control-sm" multiple accept="image/*,.pdf,.zip,.doc,.docx,.xls,.xlsx,.mp4,.webm,.log,.txt,.csv,.json,.xml,.har" onchange="previewEvidence()">
            </div>
            <div class="col-md-4">
              <select id="evidence-type" class="pf-select">
                <option value="screenshot">Screenshot</option>
                <option value="log">Log</option>
                <option value="video">Video</option>
                <option value="attachment" selected>Attachment</option>
                <option value="report">Report</option>
                <option value="api_response">API Response</option>
                <option value="console_output">Console Output</option>
              </select>
            </div>
          </div>
          <div id="evidence-preview" class="d-flex flex-wrap gap-2"></div>
          <small class="text-muted">Upload screenshots, logs, or other evidence. Max 20MB per file.</small>
          <div id="uploaded-evidence" class="timeline-evidence mt-2"></div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" id="exec-save-btn" onclick="saveExecution()"><i class="fas fa-save"></i> Save Result</button>
    </div>
  </div></div>
</div>

<script>
function showToast(message, type) {
  const container = document.getElementById('exec-toasts');
  const el = document.createElement('div');
  el.className = 'toast align-items-center border-0 text-bg-' + type;
  el.setAttribute('role', 'alert');
  el.innerHTML = '<div class="d-flex"><div class="toast-body">' + message + '</div>' +
    '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
  container.appendChild(el);
  const toast = new bootstrap.Toast(el, {delay: 6000});
  toast.show();
}

function applyFilters() {
  sessionStorage.setItem('exec_cycle', document.getElementById('exec-cycle').value);
  sessionStorage.setItem('exec_build', document.getElementById('exec-build').value);
  sessionStorage.setItem('exec_env', document.getElementById('exec-env').value);
}

function toggleFailureAnalysis() {
  const isFail = document.getElementById('exec-result').value === 'fail';
  document.getElementById('failure-analysis').style.display = isFail ? '' : 'none';
  if (!isFail) document.getElementById('exec-failure-cause').value = '';
}

function executeCase(id, tcId, title) {
  document.getElementById('exec-tc-id').textContent = tcId;
  document.getElementById('exec-tc-title').textContent = title;
  document.getElementById('exec-tc-hidden').value = id;
  document.getElementById('exec-result').value = 'pass';
  document.getElementById('exec-actual').value = '';
  document.getElementById('exec-notes').value = '';
  document.getElementById('exec-failure-cause').value = '';
  document.getElementById('failure-analysis').style.display = 'none';
  document.getElementById('evidence-files').value = '';
  document.getElementById('evidence-preview').innerHTML = '';
  document.getElementById('uploaded-evidence').innerHTML = '';
  document.getElementById('exec-save-btn').disabled = false;
  new bootstrap.Modal(document.getElementById('executeModal')).show();
}

function previewEvidence() {
  const preview = document.getElementById('evidence-preview');
  preview.innerHTML = '';
  const files = document.getElementById('evidence-files').files;
  Array.from(files).forEach(file => {
    const div = document.createElement('div');
    div.className = 'position-relative';
    div.style.cssText = 'width:80px;height:80px;';
    if (file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = function(e) {
        div.innerHTML = `<img src="${e.target.result}" style="width:80px;height:80px;object-fit:cover;border-radius:4px;" title="${file.name}">`;
      };
      reader.readAsDataURL(file);
    } else {
      div.innerHTML = `<div class="d-flex align-items-center justify-content-center h-100 bg-light rounded" style="width:80px;height:80px;"><i class="fas fa-file text-muted"></i></div><small class="text-muted d-block text-truncate" style="max-width:80px;">${file.name}</small>`;
    }
    preview.appendChild(div);
  });
}

function saveExecution() {
  const id = document.getElementById('exec-tc-hidden').value;
  const runId = document.getElementById('exec-run-id').value;
  const cycle = sessionStorage.getItem('exec_cycle') || document.getElementById('exec-cycle').value;
  const build = sessionStorage.getItem('exec_build') || document.getElementById('exec-build').value;
  const env = sessionStorage.getItem('exec_env') || document.getElementById('exec-env').value;
  const result = document.getElementById('exec-result').value;
  const actual = document.getElementById('exec-actual').value;
  const notes = document.getElementById('exec-notes').value;
  const failureCause = result === 'fail' ? document.getElementById('exec-failure-cause').value : '';
  const files = document.getElementById('evidence-files').files;

  if (result === 'fail' && !failureCause) {
    alert('Please select a failure cause for the failed execution.');
    return;
  }

  document.getElementById('exec-save-btn').disabled = true;

  const params = {
    tc_id: id,
    execution_cycle: cycle,
    build_version: build,
    environment: env,
    result: result,
    actual_result: actual,
    notes: notes
  };
  if (runId) params.test_run_id = runId;
  if (failureCause) params.failure_cause = failureCause;

  fetch('<?= Url::to(['default/execute-case']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams(params)
  }).then(r => r.json()).then(d => {
    if (!d.success) {
      alert('Failed to save execution result: ' + (d.error || 'unknown error'));
      document.getElementById('exec-save-btn').disabled = false;
      return;
    }

    // Failure analysis outcome
    if (d.defect_id) {
      showToast(d.defect_linked
        ? '<i class="fas fa-link me-1"></i>Failed execution linked to the existing open defect for this case.'
        : '<i class="fas fa-bug me-1"></i>Defect created from this failed execution.', 'warning');
    }
    if (d.verified_defects && d.verified_defects.length > 0) {
      showToast('<i class="fas fa-check-double me-1"></i>Retest passed — defect(s) ' + d.verified_defects.join(', ') + ' verified.', 'success');
    }

    if (files.length > 0 && d.execution_id) {
      uploadEvidence(d.execution_id, files, 0);
    } else {
      finishExecution();
    }
  }).catch(() => {
    alert('Failed to save execution result.');
    document.getElementById('exec-save-btn').disabled = false;
  });
}

function uploadEvidence(executionId, files, index) {
  if (index >= files.length) {
    finishExecution();
    return;
  }
  const file = files[index];
  const formData = new FormData();
  formData.append('execution_id', executionId);
  formData.append('evidence_type', document.getElementById('evidence-type').value);
  formData.append('evidence_file', file);

  fetch('<?= Url::to(['default/evidence-upload']) ?>', {
    method: 'POST',
    body: formData
  }).then(r => r.json()).then(d => {
    if (d.success && d.evidence_id) {
      const list = document.getElementById('uploaded-evidence');
      const item = document.createElement('div');
      item.className = 'evidence-item';
      const nameSpan = document.createElement('span');
      nameSpan.className = 'evidence-name';
      nameSpan.textContent = file.name;
      const link = document.createElement('a');
      link.href = '<?= Url::to(['default/evidence-download', 'id' => '__EVID__']) ?>'.replace('__EVID__', d.evidence_id);
      link.className = 'btn btn-pf btn-pf-sm btn-pf-outline ms-auto';
      link.innerHTML = '<i class="fas fa-download"></i>';
      const icon = document.createElement('i');
      icon.className = 'fas fa-paperclip evidence-icon';
      item.appendChild(icon);
      item.appendChild(nameSpan);
      item.appendChild(link);
      list.appendChild(item);
    } else {
      showToast('Evidence upload failed: ' + file.name, 'danger');
    }
    uploadEvidence(executionId, files, index + 1);
  }).catch(() => {
    uploadEvidence(executionId, files, index + 1);
  });
}

function finishExecution() {
  bootstrap.Modal.getInstance(document.getElementById('executeModal')).hide();
  setTimeout(() => location.reload(), 1500);
}

// Restore filter values on load + preselect a case when requested
document.addEventListener('DOMContentLoaded', function() {
  const cycle = sessionStorage.getItem('exec_cycle');
  const build = sessionStorage.getItem('exec_build');
  const env = sessionStorage.getItem('exec_env');
  if (cycle) document.getElementById('exec-cycle').value = cycle;
  if (build) document.getElementById('exec-build').value = build;
  if (env) document.getElementById('exec-env').value = env;

  <?php if ($preselectTcId): ?>
    const row = document.getElementById('tc-row-<?= (int)$preselectTcId ?>');
    if (row) {
      row.classList.add('table-warning');
      row.scrollIntoView({behavior: 'smooth', block: 'center'});
      const btn = row.querySelector('.exec-btn');
      if (btn) {
        executeCase(parseInt(btn.dataset.id, 10), btn.dataset.tcid, btn.dataset.title);
      }
    }
  <?php endif; ?>
});
</script>
