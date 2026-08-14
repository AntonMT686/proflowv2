<?php
use yii\helpers\Html;
use yii\helpers\Url;
use app\models\Deployment;

/* @var $model app\models\Deployment */
/* @var $config app\models\DeploymentConfig */
/* @var $validationReport array */
/* @var $jobs app\models\DeploymentJob[] */
/* @var $lastSuccessful app\models\Deployment|null */
/* @var $project app\models\Project */
/* @var $user app\models\User */

$this->title = 'DEP-' . $model->id . ' v' . $model->version;

$isTerminal = $model->isTerminal();
$isManager  = $user->isManagerOrAbove();

// ---- Stepper state -----------------------------------------------------------
$steps = ['Planned', 'Approval', 'Deploying', 'Deployed'];
$current = 0;
$states  = [1 => 'done']; // approval is an inline gate; mark done once past planned unless awaiting
switch ($model->status) {
    case Deployment::STATUS_PLANNED:
        $current = 0; $states = [];
        break;
    case Deployment::STATUS_AWAITING_APPROVAL:
        $current = 1; $states = [];
        break;
    case Deployment::STATUS_APPROVED:
        $current = 2;
        break;
    case Deployment::STATUS_DEPLOYING:
    case Deployment::STATUS_IN_PROGRESS:
        $current = 2;
        break;
    case Deployment::STATUS_DEPLOYED:
        $current = 3; $states = [1 => 'done', 3 => 'done'];
        break;
    case Deployment::STATUS_FAILED:
        $current = 2; $states = [1 => 'done', 2 => 'attention'];
        break;
}

// ---- Validation summary --------------------------------------------------------
$validationFailed = 0;
foreach ($validationReport as $check) { if (empty($check['passed'])) $validationFailed++; }
$showValidation = in_array($model->status, [
    Deployment::STATUS_PLANNED, Deployment::STATUS_AWAITING_APPROVAL,
    Deployment::STATUS_APPROVED, Deployment::STATUS_FAILED,
]);

// ---- Active job for live polling ------------------------------------------------
$activeJob = null;
foreach ($jobs as $j) {
    if (!$j->isFinished()) { $activeJob = $j; break; }
}

// ---- Next action per status ------------------------------------------------------
$nextActionCfg = null;
switch ($model->status) {
    case Deployment::STATUS_PLANNED:
        $nextActionCfg = [
            'stateText' => 'Planned',
            'actionText' => 'Deploy Now',
            'description' => 'This environment does not require approval. Review the validation checks, then dispatch the deployment.',
            'actionHtml' =>
                ($canDeploy ? '<button type="button" class="btn btn-pf btn-pf-primary btn-lg" onclick="deployNow()"><i class="fas fa-rocket"></i> Deploy</button>' : '')
                . ($canCancel ? '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="cancelDeployment()"><i class="fas fa-times"></i> Cancel</button>' : ''),
        ];
        break;
    case Deployment::STATUS_AWAITING_APPROVAL:
        $nextActionCfg = [
            'stateText' => 'Awaiting Approval',
            'actionText' => 'Approve or Reject',
            'description' => 'This environment requires manager approval before the deployment can be dispatched.',
            'actionHtml' =>
                ($canApprove ? '<button type="button" class="btn btn-pf btn-pf-success btn-lg" onclick="approveDeployment()"><i class="fas fa-check"></i> Approve</button>' : '')
                . ($canReject ? '<button type="button" class="btn btn-pf btn-pf-danger btn-lg" onclick="showRejectModal()"><i class="fas fa-ban"></i> Reject</button>' : '')
                . ($canCancel ? '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="cancelDeployment()"><i class="fas fa-times"></i> Cancel</button>' : ''),
        ];
        break;
    case Deployment::STATUS_APPROVED:
        $nextActionCfg = [
            'stateText' => 'Approved',
            'actionText' => 'Deploy Now',
            'description' => 'Approval granted' . ($model->approvedBy ? ' by ' . $model->approvedBy->full_name : '') . '. Dispatch when ready.',
            'actionHtml' =>
                ($canDeploy ? '<button type="button" class="btn btn-pf btn-pf-primary btn-lg" onclick="deployNow()"><i class="fas fa-rocket"></i> Deploy</button>' : '')
                . ($canCancel ? '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="cancelDeployment()"><i class="fas fa-times"></i> Cancel</button>' : ''),
        ];
        break;
    case Deployment::STATUS_DEPLOYING:
    case Deployment::STATUS_IN_PROGRESS:
        $nextActionCfg = [
            'stateText' => 'Deploying',
            'actionText' => 'Deployment in progress',
            'description' => 'The deployment worker is executing this release. Live output appears below and the page refreshes when the job finishes.',
            'actionHtml' =>
                ($canCancel ? '<button type="button" class="btn btn-pf btn-pf-outline btn-lg" onclick="cancelDeployment()"><i class="fas fa-times"></i> Cancel Deployment</button>' : ''),
        ];
        break;
    case Deployment::STATUS_FAILED:
        $rollbackHint = $lastSuccessful ? ' Rollback target: v' . $lastSuccessful->version . '.' : '';
        $nextActionCfg = [
            'stateText' => 'Failed',
            'actionText' => 'Investigate, then Retry or Rollback',
            'description' => 'Inspect the job logs for the failure cause, then retry the deployment or roll back to the last good version.' . $rollbackHint,
            'actionHtml' =>
                '<a href="#deployment-jobs" class="btn btn-pf btn-pf-dark btn-lg"><i class="fas fa-terminal"></i> View Logs</a>'
                . ($canRetry ? Html::beginForm(['default/retry', 'id' => $model->id], 'post', ['style' => 'display:inline'])
                    . '<button type="submit" class="btn btn-pf btn-pf-primary btn-lg" onclick="return confirm(\'Retry this deployment? A new job will be dispatched.\')"><i class="fas fa-redo"></i> Retry</button>'
                    . Html::endForm() : '')
                . ($canRollback && $lastSuccessful ? '<button type="button" class="btn btn-pf btn-pf-warning btn-lg" data-bs-toggle="modal" data-bs-target="#rollbackModal"><i class="fas fa-undo"></i> Rollback</button>' : ''),
        ];
        break;
    case Deployment::STATUS_DEPLOYED:
        $nextActionCfg = [
            'stateText' => 'Deployed',
            'actionText' => 'Release is live',
            'description' => 'v' . $model->version . ' is live on ' . ucfirst($model->environment)
                . ($model->getDuration() ? ' (took ' . $model->getDuration() . ')' : '') . '.'
                . ($lastSuccessful ? ' Rollback target if needed: v' . $lastSuccessful->version . '.' : ''),
            'actionHtml' =>
                ($canRollback && $lastSuccessful ? '<button type="button" class="btn btn-pf btn-pf-warning btn-lg" data-bs-toggle="modal" data-bs-target="#rollbackModal"><i class="fas fa-undo"></i> Rollback</button>' : ''),
        ];
        break;
}
?>
<div class="testing-page">
  <?= $this->render('_header', [
      'title' => 'DEP-' . $model->id . ': v' . Html::encode($model->version),
      'subtitle' => $model->getEnvironmentBadge() . ' ' . $model->getStatusBadge(),
      'breadcrumbs' => [['label' => 'DEP-' . $model->id]],
      'actionsHtml' =>
          ($canEdit ? Html::a('<i class="fas fa-edit"></i> Edit', ['default/update', 'id' => $model->id], ['class' => 'btn btn-pf btn-pf-outline']) : '')
          . ($isManager && !$model->isActive()
              ? Html::a('<i class="fas fa-trash"></i>', ['default/delete', 'id' => $model->id], [
                    'class' => 'btn btn-pf btn-pf-danger', 'title' => 'Delete',
                    'data' => ['confirm' => 'Delete this deployment?', 'method' => 'post'],
                ])
              : ''),
  ]) ?>

  <?php if (!$isTerminal): ?>
    <?= $this->render('_stepper', ['steps' => $steps, 'current' => $current, 'states' => $states]) ?>
  <?php else: ?>
    <?php
    $terminalMsg = 'This deployment is <strong>' . Html::encode(str_replace('_', ' ', $model->status)) . '</strong>.';
    if ($model->status === Deployment::STATUS_REJECTED && $model->rejection_reason) {
        $terminalMsg .= ' Reason: ' . Html::encode($model->rejection_reason);
    }
    if ($model->status === Deployment::STATUS_REJECTED && $canEdit) {
        $terminalMsg .= ' You can edit it and re-plan.';
    }
    ?>
    <div class="review-callout mb-3"><i class="fas fa-ban me-1"></i><?= $terminalMsg ?></div>
  <?php endif; ?>

  <?php if ($nextActionCfg): ?>
    <?= $this->render('_next-action', $nextActionCfg) ?>
  <?php endif; ?>

  <?php if ($model->status === Deployment::STATUS_FAILED && $model->failure_reason): ?>
    <div class="review-callout mb-3" style="border-color:rgba(220,53,69,0.4)">
      <i class="fas fa-times-circle me-1" style="color:var(--pf-danger)"></i>
      <strong>Failure reason:</strong> <?= Html::encode($model->failure_reason) ?>
    </div>
  <?php endif; ?>

  <?php if ($model->status === Deployment::STATUS_DEPLOYED): ?>
    <div class="review-callout mb-3" style="border-color:rgba(24,165,88,0.4)">
      <i class="fas fa-check-circle me-1" style="color:var(--pf-success)"></i>
      <strong>Deployed successfully.</strong>
      v<?= Html::encode($model->version) ?> is live on <?= ucfirst(Html::encode($model->environment)) ?>
      <?php if ($model->getDuration()): ?> in <?= $model->getDuration() ?><?php endif; ?>.
    </div>
  <?php endif; ?>

  <!-- Live deployment log (while deploying) -->
  <?php if ($model->isActive()): ?>
    <div class="pf-card mb-3" id="live-deploy-card">
      <div class="pf-card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-spinner fa-spin me-1"></i> Live Deployment Output<?= $activeJob ? ' · ' . $activeJob->getJobId() : '' ?></span>
        <span class="status-pill info"><i class="fas fa-bolt"></i> polling every 5s</span>
      </div>
      <div class="pf-card-body">
        <pre id="deploy-log" style="max-height:320px;overflow:auto;background:#0f172a;color:#d1e7dd;padding:12px;border-radius:6px;font-size:12px;margin:0"><?= $activeJob && $activeJob->log ? Html::encode(substr($activeJob->log, -4000)) : 'Waiting for worker output...' ?></pre>
      </div>
    </div>
  <?php endif; ?>

  <!-- Pre-deployment validation -->
  <?php if ($showValidation && !empty($validationReport)): ?>
    <div class="pf-card mb-3">
      <div class="pf-card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-clipboard-check text-primary me-2"></i>Pre-Deployment Validation</span>
        <span class="status-pill <?= $validationFailed === 0 ? 'success' : 'danger' ?>">
          <i class="fas <?= $validationFailed === 0 ? 'fa-check' : 'fa-times' ?>"></i>
          <?= $validationFailed === 0 ? 'All checks passed' : $validationFailed . ' check(s) failing' ?>
        </span>
      </div>
      <div class="pf-card-body">
        <?php foreach ($validationReport as $check): ?>
          <div class="exit-check <?= !empty($check['passed']) ? 'pass' : 'fail' ?>">
            <i class="fas <?= !empty($check['passed']) ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
            <?= Html::encode($check['label']) ?>
            <span class="text-muted" style="font-size:11px">— <?= Html::encode($check['detail']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-md-8">
      <!-- Jobs -->
      <div class="pf-card mb-3" id="deployment-jobs">
        <div class="pf-card-header"><i class="fas fa-tasks me-1"></i> Deployment Jobs (<?= count($jobs) ?>)</div>
        <div class="pf-card-body pf-table-responsive">
          <?php if (!empty($jobs)): ?>
            <table class="pf-table">
              <thead><tr><th>Job</th><th>Tool</th><th>Status</th><th>Queued By</th><th>Queued At</th><th>Duration</th><th>Log</th></tr></thead>
              <tbody>
                <?php foreach ($jobs as $job): ?>
                  <?php
                  $jobDuration = '-';
                  if ($job->started_at) {
                      $end = $job->finished_at ?: date('Y-m-d H:i:s');
                      $secs = strtotime($end) - strtotime($job->started_at);
                      $jobDuration = $secs >= 3600 ? floor($secs / 3600) . 'h ' . floor(($secs % 3600) / 60) . 'm' : floor($secs / 60) . 'm ' . ($secs % 60) . 's';
                  }
                  ?>
                  <tr>
                    <td><strong><?= $job->getJobId() ?></strong></td>
                    <td><span class="badge bg-secondary"><?= Html::encode(ucfirst(str_replace('_', ' ', $job->tool_type ?: 'deploy_script'))) ?></span></td>
                    <td><?= $job->getStatusBadge() ?></td>
                    <td style="font-size:12px"><?= $job->queuedBy ? Html::encode($job->queuedBy->full_name) : '-' ?></td>
                    <td style="font-size:11px;white-space:nowrap"><?= $job->queued_at ? date('d-m-Y H:i', strtotime($job->queued_at)) : '-' ?></td>
                    <td style="font-size:12px"><?= $jobDuration ?></td>
                    <td>
                      <?php if ($job->log || $job->error): ?>
                        <details>
                          <summary style="cursor:pointer;font-size:12px"><i class="fas fa-terminal"></i> View</summary>
                          <?php if ($job->error): ?>
                            <div class="text-danger mt-1" style="font-size:12px"><i class="fas fa-exclamation-triangle"></i> <?= Html::encode($job->error) ?></div>
                          <?php endif; ?>
                          <?php if ($job->log): ?>
                            <pre style="max-height:260px;overflow:auto;background:#0f172a;color:#d1e7dd;padding:10px;border-radius:6px;font-size:11px;margin-top:6px;min-width:320px"><?= Html::encode($job->log) ?></pre>
                          <?php endif; ?>
                        </details>
                      <?php else: ?>
                        <span class="text-muted" style="font-size:12px">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div class="empty-state py-4">
              <i class="fas fa-tasks"></i>
              <p class="mb-0">No jobs dispatched yet.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Release Notes -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Release Notes</div>
        <div class="pf-card-body">
          <?= $model->release_notes ? nl2br(Html::encode($model->release_notes)) : '<p class="text-muted" style="font-size:13px">No release notes provided.</p>' ?>
        </div>
      </div>

      <!-- Notes -->
      <?php if ($model->notes): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Internal Notes</div>
          <div class="pf-card-body"><?= nl2br(Html::encode($model->notes)) ?></div>
        </div>
      <?php endif; ?>

      <!-- Checklist -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Deployment Checklist</div>
        <div class="pf-card-body">
          <?php $checklist = $model->getChecklistData(); ?>
          <?php if (!empty($checklist)): ?>
            <div style="font-size:13px">
              <?php foreach ($checklist as $item): ?>
                <div class="mb-1">
                  <i class="fas <?= !empty($item['done']) ? 'fa-check-circle text-success' : 'fa-circle text-muted' ?>" style="width:16px"></i>
                  <?= Html::encode($item['label'] ?? '') ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="text-muted" style="font-size:13px;margin:0">No checklist items.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <!-- Details -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0" style="font-size:13px">
            <tr><td class="text-muted">Version</td><td><strong>v<?= Html::encode($model->version) ?></strong></td></tr>
            <tr><td class="text-muted">Status</td><td><?= $model->getStatusBadge() ?></td></tr>
            <tr><td class="text-muted">Environment</td><td><?= $model->getEnvironmentBadge() ?></td></tr>
            <tr><td class="text-muted">Branch</td><td><code><?= Html::encode($model->branch_name ?: '-') ?></code></td></tr>
            <tr><td class="text-muted">Tag</td><td><code><?= Html::encode($model->tag_name ?: '-') ?></code></td></tr>
            <tr><td class="text-muted">Commit</td><td><code style="font-size:11px"><?= Html::encode($model->commit_hash ? substr($model->commit_hash, 0, 12) : '-') ?></code></td></tr>
            <tr><td class="text-muted">Server</td><td style="font-size:12px"><?= $config ? Html::encode($config->server_url) : '<span class="text-muted">No configuration</span>' ?></td></tr>
            <?php if ($config): ?>
              <tr><td class="text-muted">Tool</td><td style="font-size:12px"><?= Html::encode($config->getToolLabel()) ?></td></tr>
              <tr><td class="text-muted">Health Check</td><td style="font-size:12px"><?= $config->health_check_url ? Html::encode($config->health_check_url) : '-' ?></td></tr>
            <?php endif; ?>
            <tr><td class="text-muted">Requested By</td><td><?= $model->requestedBy ? Html::encode($model->requestedBy->full_name) : '-' ?><br><small class="text-muted"><?= $model->created_at ? date('d M Y H:i', strtotime($model->created_at)) : '' ?></small></td></tr>
            <tr><td class="text-muted">Approved By</td><td><?= $model->approvedBy ? Html::encode($model->approvedBy->full_name) : '-' ?><?= $model->approved_at ? '<br><small class="text-muted">' . date('d M Y H:i', strtotime($model->approved_at)) . '</small>' : '' ?></td></tr>
            <tr><td class="text-muted">Deployed By</td><td><?= $model->deployedBy ? Html::encode($model->deployedBy->full_name) : '-' ?><?= $model->deployed_at ? '<br><small class="text-muted">' . date('d M Y H:i', strtotime($model->deployed_at)) . '</small>' : '' ?></td></tr>
            <tr><td class="text-muted">Duration</td><td><?= $model->getDuration() ?: '-' ?></td></tr>
            <?php if ($model->rollbackOf): ?>
              <tr><td class="text-muted">Rollback Of</td><td><a href="<?= Url::to(['default/view', 'id' => $model->rollbackOf->id]) ?>">DEP-<?= $model->rollbackOf->id ?> v<?= Html::encode($model->rollbackOf->version) ?></a></td></tr>
            <?php endif; ?>
            <?php if ($model->retryOf): ?>
              <tr><td class="text-muted">Retry Of</td><td><a href="<?= Url::to(['default/view', 'id' => $model->retryOf->id]) ?>">DEP-<?= $model->retryOf->id ?> v<?= Html::encode($model->retryOf->version) ?></a></td></tr>
            <?php endif; ?>
          </table>
        </div>
      </div>

      <?php if ($model->task): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Linked Task</div>
          <div class="pf-card-body" style="font-size:13px">
            <a href="<?= Url::to(['/task/view', 'id' => $model->task->id]) ?>" style="text-decoration:none;font-weight:500">
              <i class="fas fa-tasks" style="color:#0f6e56"></i> <?= Html::encode($model->task->title) ?>
            </a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-ban text-danger"></i> Reject Deployment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p style="font-size:13px">Rejecting sends this deployment back to the requester. A reason is required.</p>
      <label class="form-label fw-semibold">Rejection Reason</label>
      <textarea id="reject-reason" class="pf-textarea" rows="3" placeholder="Why is this deployment rejected?"></textarea>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-danger" onclick="rejectDeployment()"><i class="fas fa-ban"></i> Reject</button>
    </div>
  </div></div>
</div>

<!-- Rollback Modal -->
<?php if ($canRollback && $lastSuccessful): ?>
<div class="modal fade" id="rollbackModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" action="<?= Url::to(['default/rollback', 'id' => $model->id]) ?>" class="modal-content">
      <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
      <div class="modal-header"><h5 class="modal-title"><i class="fas fa-undo text-warning"></i> Rollback Deployment</h5></div>
      <div class="modal-body">
        <p style="font-size:13px">
          This plans a <strong>new deployment</strong> of the last successful version
          <strong>v<?= Html::encode($lastSuccessful->version) ?></strong> to <?= ucfirst(Html::encode($model->environment)) ?>,
          replacing v<?= Html::encode($model->version) ?>.
        </p>
        <p class="text-muted" style="font-size:12px;margin:0">The rollback deployment follows the normal workflow (approval gate included).</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn-pf btn-pf-warning"><i class="fas fa-undo"></i> Plan Rollback</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
function postAction(url, params, onDone) {
  fetch(url, {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams(params)
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.error || 'Action failed.');
  }).catch(() => alert('Action failed.'));
}

function approveDeployment() {
  if (!confirm('Approve this deployment for <?= Html::encode(ucfirst($model->environment)) ?>?')) return;
  postAction('<?= Url::to(['default/approve']) ?>', {id: <?= $model->id ?>});
}

function showRejectModal() {
  new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

function rejectDeployment() {
  var reason = document.getElementById('reject-reason').value.trim();
  if (!reason) { alert('A rejection reason is required.'); return; }
  postAction('<?= Url::to(['default/reject']) ?>', {id: <?= $model->id ?>, reason: reason});
}

function deployNow() {
  if (!confirm('Dispatch deployment of v<?= Html::encode($model->version) ?> to <?= Html::encode(ucfirst($model->environment)) ?>?')) return;
  postAction('<?= Url::to(['default/deploy']) ?>', {id: <?= $model->id ?>});
}

function cancelDeployment() {
  if (!confirm('Cancel this deployment?')) return;
  postAction('<?= Url::to(['default/cancel']) ?>', {id: <?= $model->id ?>});
}

<?php if ($model->isActive() && $activeJob): ?>
// Poll the running job until finished, then reload to show the outcome
(function pollDeployJob() {
  var logEl = document.getElementById('deploy-log');
  fetch('<?= Url::to(['default/job-status', 'id' => $activeJob->id]) ?>')
    .then(r => r.json())
    .then(d => {
      if (!d.success) return;
      if (logEl && d.log_tail) {
        logEl.textContent = d.log_tail;
        logEl.scrollTop = logEl.scrollHeight;
      }
      if (d.finished) { location.reload(); return; }
      setTimeout(pollDeployJob, 5000);
    })
    .catch(() => setTimeout(pollDeployJob, 5000));
})();
<?php endif; ?>
</script>
