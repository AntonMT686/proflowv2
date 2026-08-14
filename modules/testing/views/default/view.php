<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $tc->tc_id . ' - ' . $tc->title;

// ---- Workflow stepper state -------------------------------------------------
$steps = ['Draft', 'Under Review', 'Approved'];
$states = [];
if ($tc->status === 'changes_requested') {
    $steps[1] = 'Changes Requested';
    $current = 1;
    $states = ['done', 'attention', 'todo'];
} else {
    $flow = ['draft' => 0, 'under_review' => 1, 'approved' => 2, 'active' => 2, 'deprecated' => 2];
    $current = $flow[$tc->status] ?? 0;
}
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => Html::encode($tc->tc_id) . ': ' . Html::encode($tc->title),
      'subtitle' => $tc->getTypeLabel() . ' test case',
      'breadcrumbs' => [['label' => 'Test Cases', 'url' => ['default/test-cases']], ['label' => $tc->tc_id]],
      'actionsHtml' =>
          (in_array($tc->status, ['draft', 'changes_requested'])
              ? Html::a('<i class="fas fa-edit"></i> Edit', ['default/create', 'id' => $tc->id], ['class' => 'btn btn-pf btn-pf-primary'])
              : '') .
          Html::a('<i class="fas fa-check-double"></i> Review Queue', ['default/review'], ['class' => 'btn btn-pf btn-pf-outline']),
  ]) ?>

  <?= $this->render('_workflow-stepper', [
      'steps' => $steps,
      'current' => $current,
      'states' => $states,
  ]) ?>

  <?php if ($tc->status === 'changes_requested' && $tc->review_comments): ?>
    <div class="review-callout">
      <strong><i class="fas fa-comment-dots me-1"></i>Reviewer requested changes:</strong>
      <div class="mt-1"><?= nl2br(Html::encode($tc->review_comments)) ?></div>
    </div>
  <?php endif; ?>

  <?php
  if (in_array($tc->status, ['draft', 'changes_requested'])) {
      echo $this->render('_next-action', [
          'stateText' => $tc->status === 'draft' ? 'Draft' : 'Changes Requested',
          'actionText' => 'Submit for Review',
          'description' => $tc->status === 'draft'
              ? 'Submit this test case to a reviewer for approval.'
              : 'Address the review comments, then resubmit for review.',
          'actionHtml' =>
              '<form method="post" action="' . Url::to(['default/approve-case', 'id' => $tc->id]) . '" class="d-inline">'
              . '<input type="hidden" name="' . Yii::$app->request->csrfParam . '" value="' . Yii::$app->request->csrfToken . '">'
              . '<input type="hidden" name="action" value="review">'
              . '<button type="submit" class="btn btn-pf btn-pf-primary btn-lg"><i class="fas fa-paper-plane"></i> Submit for Review</button>'
              . '</form>',
      ]);
  } elseif (in_array($tc->status, ['approved', 'active'])) {
      echo $this->render('_next-action', [
          'stateText' => 'Approved',
          'actionText' => 'Execute',
          'description' => 'This test case is approved and ready for execution.',
          'actionUrl' => ['default/execution', 'id' => $tc->id],
      ]);
  }
  ?>

  <div class="row">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Description</div>
        <div class="pf-card-body">
          <p class="mb-0"><?= Html::encode($tc->description ?: 'No description provided.') ?></p>
        </div>
      </div>

      <?php if ($tc->preconditions): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Preconditions</div>
          <div class="pf-card-body"><?= Html::encode($tc->preconditions) ?></div>
        </div>
      <?php endif; ?>

      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex justify-content-between align-items-center">
          <span>Test Steps (<?= count($tc->getSteps()) ?>)</span>
        </div>
        <div class="pf-card-body">
          <?php if (count($tc->getSteps()) > 0): ?>
            <table class="pf-table">
              <thead><tr><th style="width:60px">Step</th><th>Action</th><th>Expected Result</th></tr></thead>
              <tbody>
                <?php foreach ($tc->getSteps() as $i => $step): ?>
                  <tr>
                    <td><span class="badge bg-secondary"><?= $i + 1 ?></span></td>
                    <td><?= Html::encode($step['action'] ?? '') ?></td>
                    <td><?= Html::encode($step['expected_result'] ?? '') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <p class="text-muted mb-0">No steps defined.</p>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($tc->expected_result): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Expected Result</div>
          <div class="pf-card-body"><?= Html::encode($tc->expected_result) ?></div>
        </div>
      <?php endif; ?>

      <div class="pf-card mb-3">
        <div class="pf-card-header">Execution History (<?= count($executions) ?>)</div>
        <div class="pf-card-body">
          <?php if (count($executions) > 0): ?>
            <div class="timeline">
              <?php foreach ($executions as $ex): ?>
                <div class="timeline-item result-<?= Html::encode($ex->result) ?>">
                  <div class="timeline-time">
                    <?= $ex->executed_at ? date('d M Y H:i', strtotime($ex->executed_at)) : '—' ?>
                    · <?= $ex->executedBy ? Html::encode($ex->executedBy->full_name) : '—' ?>
                  </div>
                  <div class="timeline-title d-flex align-items-center gap-2 flex-wrap">
                    <?= $ex->getResultBadge() ?>
                    <span class="badge bg-secondary"><?= Html::encode($ex->execution_cycle) ?></span>
                    <?php if ($ex->build_version): ?><span class="status-pill"><i class="fas fa-code-branch"></i><?= Html::encode($ex->build_version) ?></span><?php endif; ?>
                    <?php if ($ex->environment): ?><span class="status-pill info"><i class="fas fa-server"></i><?= Html::encode($ex->environment) ?></span><?php endif; ?>
                  </div>
                  <div class="timeline-body">
                    <?php if ($ex->actual_result): ?>
                      <div><?= Html::encode(mb_substr($ex->actual_result, 0, 200)) ?></div>
                    <?php endif; ?>
                    <?php if ($ex->failure_cause): ?>
                      <div class="mt-1"><span class="status-pill warning"><i class="fas fa-search"></i><?= Html::encode($ex->getFailureCauseLabel()) ?></span></div>
                    <?php endif; ?>
                    <?php if ($ex->getDefects()->count() > 0): ?>
                      <div class="mt-1">
                        <?php foreach ($ex->getDefects()->all() as $exDef): ?>
                          <a href="<?= Url::to(['default/view-defect', 'id' => $exDef->id]) ?>" class="status-pill danger text-decoration-none me-1">
                            <i class="fas fa-bug"></i><?= Html::encode($exDef->defect_id) ?>
                          </a>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                    <?php if (!empty($ex->evidence)): ?>
                      <div class="timeline-evidence">
                        <?php foreach ($ex->evidence as $ev): ?>
                          <div class="evidence-item">
                            <i class="<?= $ev->getTypeIcon() ?> evidence-icon"></i>
                            <span class="evidence-name" title="<?= Html::encode($ev->file_name) ?>"><?= Html::encode($ev->file_name) ?></span>
                            <?= $ev->getTypeBadge() ?>
                            <span class="evidence-size"><?= $ev->getFileSizeFormatted() ?></span>
                            <a href="<?= Url::to(['default/evidence-download', 'id' => $ev->id]) ?>" class="btn btn-pf btn-pf-sm btn-pf-outline ms-auto" title="Download">
                              <i class="fas fa-download"></i>
                            </a>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty-state py-4">
              <i class="fas fa-play-circle"></i>
              <p class="mb-0">No executions recorded yet.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if (count($defects) > 0): ?>
        <div class="pf-card mb-3">
          <div class="pf-card-header">Linked Defects (<?= count($defects) ?>)</div>
          <div class="pf-card-body">
            <table class="pf-table">
              <thead><tr><th>ID</th><th>Title</th><th>Severity</th><th>Status</th><th>Assigned To</th></tr></thead>
              <tbody>
                <?php foreach ($defects as $def): ?>
                  <tr>
                    <td><strong><?= Html::encode($def->defect_id) ?></strong></td>
                    <td>
                      <a href="<?= Url::to(['default/view-defect', 'id' => $def->id]) ?>" class="text-decoration-none"><?= Html::encode($def->title) ?></a>
                    </td>
                    <td><?= $def->getSeverityBadge() ?></td>
                    <td><?= $def->getStatusBadge() ?></td>
                    <td><small><?= $def->assignedTo ? Html::encode($def->assignedTo->full_name) : '—' ?></small></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">Status</td><td><?= $tc->getStatusBadge() ?></td></tr>
            <tr><td class="text-muted">Type</td><td><span class="badge bg-secondary"><?= $tc->getTypeLabel() ?></span></td></tr>
            <tr><td class="text-muted">Priority</td><td><?= $tc->getPriorityBadge() ?></td></tr>
            <tr><td class="text-muted">Steps</td><td><?= $tc->getStepCount() ?></td></tr>
            <tr><td class="text-muted">Test Data</td><td><small><?= Html::encode($tc->test_data ?: '—') ?></small></td></tr>
            <?php if ($tc->requirement): ?>
              <tr><td class="text-muted">Requirement</td><td><a href="<?= Url::to(['/requirement/default/view', 'id' => $tc->requirement->id]) ?>"><?= Html::encode($tc->requirement->req_id) ?></a></td></tr>
            <?php endif; ?>
          </table>
        </div>
      </div>

      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex justify-content-between align-items-center">
          <span>Automation</span>
          <?= Html::a('<i class="fas fa-cog"></i> Manage', ['default/automation'], ['class' => 'btn btn-pf btn-pf-sm btn-pf-outline']) ?>
        </div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-2">
            <tr><td class="text-muted">Execution Type</td><td><?= $tc->getExecutionTypeLabel() ?></td></tr>
            <tr><td class="text-muted">Automation</td><td><?= $tc->getAutomationStatusBadge() ?></td></tr>
          </table>
          <?php $mappings = $tc->getAutomationMappings()->all(); ?>
          <?php if (!empty($mappings)): ?>
            <?php foreach ($mappings as $m): ?>
              <div class="evidence-item mb-1">
                <?= $m->getToolBadge() ?>
                <span class="evidence-name"><code><?= Html::encode($m->test_file ?: '') ?></code><?= $m->test_identifier ? ' · ' . Html::encode($m->test_identifier) : '' ?></span>
                <?= $m->is_active ? '<span class="badge bg-success ms-auto">Active</span>' : '<span class="badge bg-secondary ms-auto">Inactive</span>' ?>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <small class="text-muted">No automation mapping. Map this case on the Automation page to run it via a tool.</small>
          <?php endif; ?>
        </div>
      </div>

      <div class="pf-card mb-3">
        <div class="pf-card-header">Audit</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">Created By</td><td><small><?= $tc->createdBy ? Html::encode($tc->createdBy->full_name) : '—' ?></small></td></tr>
            <tr><td class="text-muted">Created At</td><td><small><?= $tc->created_at ? date('d M Y H:i', strtotime($tc->created_at)) : '—' ?></small></td></tr>
            <tr><td class="text-muted">Updated At</td><td><small><?= $tc->updated_at ? date('d M Y H:i', strtotime($tc->updated_at)) : '—' ?></small></td></tr>
            <?php if ($tc->reviewed_by): ?>
              <tr><td class="text-muted">Reviewed By</td><td><small><?= $tc->reviewedBy ? Html::encode($tc->reviewedBy->full_name) : '—' ?></small></td></tr>
            <?php endif; ?>
            <?php if ($tc->approved_by): ?>
              <tr><td class="text-muted">Approved By</td><td><small><?= $tc->approvedBy ? Html::encode($tc->approvedBy->full_name) : '—' ?></small></td></tr>
            <?php endif; ?>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
