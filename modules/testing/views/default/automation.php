<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Automation';

$toolOptions = \app\models\AutomationMapping::getAutomationToolOptions();
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => 'Automation',
      'subtitle' => 'Tool registry, test case mappings and execution jobs',
      'breadcrumbs' => [['label' => 'Automation']],
      'actionsHtml' => '<button type="button" class="btn btn-pf btn-pf-primary" onclick="openMappingModal()"><i class="fas fa-link"></i> Map Test Case</button>',
  ]) ?>

  <!-- ===================== TOOLS ===================== -->
  <div class="pf-card mb-3">
    <div class="pf-card-header d-flex justify-content-between align-items-center">
      <span><i class="fas fa-robot me-1"></i> Automation Tools</span>
      <?= Html::a('<i class="fas fa-cog"></i> Configure in Admin → Integrations', ['/admin/default/integrations'], ['class' => 'btn btn-pf btn-pf-sm btn-pf-outline']) ?>
    </div>
    <div class="pf-card-body">
      <?php if (empty($tools)): ?>
        <div class="empty-state">
          <i class="fas fa-robot"></i>
          <p>No automation tools configured yet.</p>
          <small>Ask an admin to add a Playwright (or other tool) integration under Admin → Integrations, then map test cases here.</small>
        </div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($tools as $tool): ?>
            <?php
              $avail = $availability[$tool->tool_type] ?? null;
              $hasAdapter = array_key_exists($tool->tool_type, $availability);
            ?>
            <div class="col-md-4">
              <div class="pf-card h-100 mb-0">
                <div class="pf-card-body">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                    <strong><?= Html::encode($toolOptions[$tool->tool_type] ?? ucfirst($tool->tool_type)) ?></strong>
                    <?php if ($hasAdapter): ?>
                      <?php if ($avail[0]): ?>
                        <span class="badge bg-success">Runner Ready</span>
                      <?php else: ?>
                        <span class="badge bg-danger">Runner Not Ready</span>
                      <?php endif; ?>
                    <?php else: ?>
                      <span class="badge bg-secondary">Adapter Planned</span>
                    <?php endif; ?>
                  </div>
                  <div class="text-muted small mb-1"><?= Html::encode($tool->name) ?><?= $tool->project_id ? '' : ' (global)' ?></div>
                  <?php if ($tool->getConfigValue('baseUrl')): ?>
                    <div class="small"><i class="fas fa-globe me-1 text-muted"></i><?= Html::encode($tool->getConfigValue('baseUrl')) ?></div>
                  <?php endif; ?>
                  <?php if ($tool->getConfigValue('repoPath')): ?>
                    <div class="small text-truncate"><i class="fas fa-folder me-1 text-muted"></i><?= Html::encode($tool->getConfigValue('repoPath')) ?></div>
                  <?php endif; ?>
                  <?php if ($hasAdapter && !$avail[0]): ?>
                    <div class="small text-danger mt-2"><i class="fas fa-exclamation-triangle me-1"></i><?= Html::encode($avail[1]) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ===================== MAPPINGS ===================== -->
  <div class="pf-card mb-3">
    <div class="pf-card-header"><i class="fas fa-link me-1"></i> Test Case Mappings</div>
    <div class="pf-card-body pf-table-responsive">
      <?php if (empty($mappings)): ?>
        <div class="empty-state">
          <i class="fas fa-link"></i>
          <p>No automation mappings yet.</p>
          <small>Map a test case to an automated test (file + identifier) so it can run inside a test run.</small>
        </div>
      <?php else: ?>
        <table class="pf-table">
          <thead>
            <tr>
              <th>Test Case</th>
              <th>Tool</th>
              <th>Test File</th>
              <th>Identifier</th>
              <th>Status</th>
              <th style="width:110px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($mappings as $m): ?>
              <tr>
                <td>
                  <?= Html::a(Html::encode($m->testCase ? $m->testCase->tc_id : '?'), ['default/view', 'id' => $m->tc_id]) ?>
                  <div class="text-muted small"><?= Html::encode($m->testCase ? $m->testCase->title : '') ?></div>
                </td>
                <td><?= $m->getToolBadge() ?></td>
                <td><code><?= Html::encode($m->test_file ?: '—') ?></code></td>
                <td><code><?= Html::encode($m->test_identifier ?: '—') ?></code></td>
                <td><?= $m->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                <td>
                  <button type="button" class="btn btn-pf btn-pf-sm btn-pf-outline" title="Edit"
                    onclick='openMappingModal(<?= json_encode([
                        'id' => $m->id,
                        'tc_id' => $m->tc_id,
                        'tool_type' => $m->tool_type,
                        'test_file' => $m->test_file,
                        'test_identifier' => $m->test_identifier,
                        'config' => $m->config,
                        'is_active' => (int)$m->is_active,
                    ]) ?>)'><i class="fas fa-edit"></i></button>
                  <button type="button" class="btn btn-pf btn-pf-sm btn-pf-outline text-danger" title="Delete"
                    onclick="deleteMapping(<?= $m->id ?>)"><i class="fas fa-trash"></i></button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- ===================== JOBS ===================== -->
  <div class="pf-card mb-3">
    <div class="pf-card-header"><i class="fas fa-tasks me-1"></i> Automation Jobs</div>
    <div class="pf-card-body pf-table-responsive">
      <?php if (empty($jobs)): ?>
        <div class="empty-state">
          <i class="fas fa-tasks"></i>
          <p>No automation jobs yet.</p>
          <small>Start automated execution from a Test Run page (Run Automated Tests).</small>
        </div>
      <?php else: ?>
        <table class="pf-table">
          <thead>
            <tr>
              <th>Job</th>
              <th>Run</th>
              <th>Tool</th>
              <th>Status</th>
              <th>Progress</th>
              <th>Queued By</th>
              <th>Duration</th>
              <th style="width:90px">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($jobs as $job): ?>
              <tr>
                <td><strong><?= $job->getJobId() ?></strong></td>
                <td>
                  <?php if ($job->run): ?>
                    <?= Html::a(Html::encode($job->run->run_id), ['default/run-view', 'id' => $job->test_run_id]) ?>
                  <?php else: ?>—<?php endif; ?>
                </td>
                <td><span class="badge bg-secondary"><?= Html::encode($toolOptions[$job->tool_type] ?? ucfirst($job->tool_type)) ?></span></td>
                <td><?= $job->getStatusBadge() ?></td>
                <td style="min-width:140px">
                  <div class="pf-progress"><div class="pf-progress-bar bg-success" style="width: <?= $job->getProgress() ?>%"></div></div>
                  <small class="text-muted"><?= $job->passed ?>/<?= $job->total ?> passed<?= $job->failed ? ' · ' . $job->failed . ' failed' : '' ?></small>
                </td>
                <td><?= Html::encode($job->queuedBy ? $job->queuedBy->full_name : '—') ?></td>
                <td><?= $job->getDuration() ?: '—' ?></td>
                <td>
                  <?php if (!$job->isFinished()): ?>
                    <button type="button" class="btn btn-pf btn-pf-sm btn-pf-outline text-danger" onclick="cancelJob(<?= $job->id ?>)"><i class="fas fa-stop"></i></button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php if ($job->error): ?>
                <tr><td colspan="8" class="text-danger small"><i class="fas fa-exclamation-circle me-1"></i><?= Html::encode($job->error) ?></td></tr>
              <?php endif; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Mapping modal -->
<div class="modal fade" id="mappingModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title" id="mapping-modal-title">Map Test Case</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="map-id">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Test Case <span class="text-danger">*</span></label>
          <select id="map-tc-id" class="pf-select">
            <option value="">Select test case...</option>
            <?php foreach ($testCases as $tc): ?>
              <option value="<?= $tc->id ?>"><?= Html::encode($tc->tc_id . ' — ' . $tc->title) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Automation Tool <span class="text-danger">*</span></label>
          <select id="map-tool-type" class="pf-select">
            <?php foreach ($toolOptions as $key => $label): ?>
              <option value="<?= $key ?>"><?= Html::encode($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Test File</label>
          <input type="text" id="map-test-file" class="pf-input" placeholder="tests/login.spec.js">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Test Identifier</label>
          <input type="text" id="map-test-identifier" class="pf-input" placeholder="Test title or grep pattern">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Tool Config Overrides (JSON, optional)</label>
          <textarea id="map-config" class="pf-textarea" rows="2" placeholder='{"browser": "firefox"}'></textarea>
        </div>
        <div class="col-12">
          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="map-is-active" checked>
            <label class="form-check-label" for="map-is-active">Active</label>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" onclick="saveMapping()"><i class="fas fa-save"></i> Save Mapping</button>
    </div>
  </div></div>
</div>

<script>
function openMappingModal(mapping) {
  document.getElementById('map-id').value = mapping ? mapping.id : '';
  document.getElementById('map-tc-id').value = mapping ? mapping.tc_id : '';
  document.getElementById('map-tool-type').value = mapping ? mapping.tool_type : 'playwright';
  document.getElementById('map-test-file').value = mapping ? (mapping.test_file || '') : '';
  document.getElementById('map-test-identifier').value = mapping ? (mapping.test_identifier || '') : '';
  document.getElementById('map-config').value = mapping ? (mapping.config || '') : '';
  document.getElementById('map-is-active').checked = mapping ? !!mapping.is_active : true;
  document.getElementById('map-tc-id').disabled = !!(mapping && mapping.id);
  document.getElementById('map-tool-type').disabled = !!(mapping && mapping.id);
  document.getElementById('mapping-modal-title').textContent = mapping ? 'Edit Mapping' : 'Map Test Case';
  new bootstrap.Modal(document.getElementById('mappingModal')).show();
}

function saveMapping() {
  const params = {
    tc_id: document.getElementById('map-tc-id').value,
    tool_type: document.getElementById('map-tool-type').value,
    test_file: document.getElementById('map-test-file').value,
    test_identifier: document.getElementById('map-test-identifier').value,
    config: document.getElementById('map-config').value,
    is_active: document.getElementById('map-is-active').checked ? 1 : 0,
  };
  const id = document.getElementById('map-id').value;
  if (id) params.id = id;
  if (!params.tc_id) { alert('Please select a test case.'); return; }

  fetch('<?= Url::to(['default/mapping-save']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams(params)
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Failed to save mapping.');
  }).catch(() => alert('Failed to save mapping.'));
}

function deleteMapping(id) {
  if (!confirm('Remove this automation mapping? The test case stays untouched.')) return;
  fetch('<?= Url::to(['default/mapping-delete']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({id: id})
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Failed to delete mapping.');
  });
}

function cancelJob(id) {
  if (!confirm('Cancel this automation job?')) return;
  fetch('<?= Url::to(['default/job-cancel']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({id: id})
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Failed to cancel job.');
  });
}
</script>
