<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $dev app\models\DevTask */
/* @var $git app\modules\development\components\GitService */
/* @var $openPr app\models\DevPullRequest|null */

$devId = $dev->dev_id ?: $dev->getDevTaskId();
$this->title = $devId . ' - ' . $dev->title;
$this->params['breadcrumbs'] = [['label' => 'Development', 'url' => ['default/index']], ['label' => $devId]];

$statusColors = ['open'=>'secondary','in_progress'=>'primary','code_review'=>'warning','changes_requested'=>'danger','approved'=>'success','merged'=>'dark','testing'=>'info','completed'=>'success','rejected'=>'danger'];
$typeList = ['feature'=>'Feature','bug_fix'=>'Bug Fix','enhancement'=>'Enhancement','refactor'=>'Refactor','config'=>'Configuration','documentation'=>'Documentation'];
$checklist = $dev->getChecklistData();

$user = Yii::$app->user->identity;
$role = $user->getRoleName();
$isReviewer = in_array($role, ['admin','pm','tl']);
$isWorker   = $isReviewer || $dev->assigned_to == $user->id;

$commits = $dev->commits;
$pullRequests = $dev->pullRequests;
$gitConfigured = $git->isConfigured();

// ---- Guided workflow stepper ------------------------------------------
$steps = ['Open', 'In Development', 'Code Review', 'Approved', 'Merged', 'Testing', 'Completed'];
$stepHints = [
    'Task is defined and ready to be picked up',
    'Developer writes code in the workspace',
    'Team lead / peers review the changes',
    'Technical lead approved the code',
    'Code is merged into the main line',
    'Testers validate the implementation',
    'Work is done',
];
$statusToStep = ['open'=>0,'in_progress'=>1,'changes_requested'=>1,'code_review'=>2,'approved'=>3,'merged'=>4,'testing'=>5,'completed'=>6,'rejected'=>0];
$currentStep = $statusToStep[$dev->status] ?? 0;
$stepStates = [];
if ($dev->status === 'changes_requested') $stepStates = [1 => 'attention', 2 => 'todo'];
if ($dev->status === 'rejected') $stepStates = [0 => 'attention'];

// ---- Next action guidance (§35/§36) ------------------------------------
$nextAction = ['state' => '', 'text' => '', 'desc' => '', 'url' => null, 'html' => null];
switch ($dev->status) {
    case 'open':
        $nextAction = ['state' => 'Task is open', 'text' => 'Start Development',
            'desc' => 'Move the task to In Development, then create a separate workspace (branch) for your code changes.'];
        break;
    case 'in_progress':
        if (!$dev->branch_name) {
            $nextAction = ['state' => 'Development started', 'text' => 'Create Development Branch',
                'desc' => 'A branch is a separate workspace for this task so your changes do not disturb the main code.',
                'url' => $gitConfigured ? ['default/workspace', 'id' => $dev->id] : null];
            if (!$gitConfigured) $nextAction['desc'] = 'No repository is configured for this project yet — ask an admin to add one under Admin → Git Config.';
        } else {
            $nextAction = ['state' => 'Branch: ' . $dev->branch_name, 'text' => 'Open Development Workspace',
                'desc' => 'Write code, review your changes, save them to version history (commit) and share them (push).',
                'url' => ['default/workspace', 'id' => $dev->id]];
        }
        break;
    case 'changes_requested':
        $nextAction = ['state' => 'Reviewer requested changes', 'text' => 'Resume Development',
            'desc' => 'Read the review comments in the state history, adjust the code in the workspace, commit and push again, then resume development.'];
        break;
    case 'code_review':
        $nextAction = ['state' => 'Waiting for code review', 'text' => $isReviewer ? 'Review the Changes' : 'Waiting for Reviewer',
            'desc' => $isReviewer
                ? 'Open the workspace or pull request to inspect the changes, then approve or request changes below.'
                : 'A team lead or manager will review the changes. You will see the result here.'];
        break;
    case 'approved':
        $nextAction = ['state' => 'Approved by technical lead', 'text' => $isReviewer ? 'Merge Pull Request' : 'Waiting for Merge',
            'desc' => 'Merging adds the changes to the main code line. After merge the task moves to testing.'];
        break;
    case 'merged':
        $nextAction = ['state' => 'Code merged', 'text' => 'Send to Testing',
            'desc' => 'The code is in the main line. Testers can now validate the implementation.'];
        break;
    case 'testing':
        $nextAction = ['state' => 'Being tested', 'text' => 'Complete Task',
            'desc' => 'Testers are validating this work. Once testing passes, mark the task completed.'];
        break;
    case 'completed':
        $nextAction = ['state' => 'Completed', 'text' => '', 'desc' => 'This task is done. Full history is preserved below.'];
        break;
    case 'rejected':
        $nextAction = ['state' => 'Rejected', 'text' => '', 'desc' => 'This task was rejected. See state history for details.'];
        break;
}
?>
<div class="development-page">
  <?= $this->render('_header', [
      'title' => $devId . ': ' . $dev->title,
      'subtitle' => Html::encode($project->name),
      'actionsHtml' =>
          ($gitConfigured ? '<a href="' . Url::to(['default/workspace', 'id' => $dev->id]) . '" class="btn-pf btn-pf-primary"><i class="fas fa-laptop-code"></i> Workspace</a>' : '') .
          '<a href="' . Url::to(['default/update', 'id' => $dev->id]) . '" class="btn-pf btn-pf-secondary"><i class="fas fa-edit"></i> Edit</a>' .
          '<a href="' . Url::to(['default/index']) . '" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>',
  ]) ?>

  <?= $this->render('_stepper', ['steps' => $steps, 'current' => $currentStep, 'states' => $stepStates]) ?>
  <div style="font-size:11px;color:var(--text-muted);margin:-8px 0 12px 4px">
    <i class="fas fa-info-circle"></i> <?= Html::encode($stepHints[$currentStep]) ?>
  </div>

  <?php if ($nextAction['text'] || $nextAction['state']): ?>
  <?= $this->render('_next-action', [
      'stateText' => $nextAction['state'],
      'actionText' => $nextAction['text'],
      'actionUrl' => $nextAction['url'] ?? null,
      'description' => $nextAction['desc'] ?? '',
  ]) ?>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span>Task Information</span>
          <div class="d-flex align-items-center gap-2">
            <?= $dev->statusBadge ?>
            <?= $dev->priorityBadge ?>
          </div>
        </div>
        <div class="pf-card-body">
          <div class="pf-form-group">
            <label class="pf-label">Description</label>
            <p style="font-size:13px;line-height:1.7"><?= Html::encode($dev->description ?: 'No description provided.') ?></p>
          </div>
          <div class="row g-2">
            <div class="col-3"><label class="pf-label">Type</label><div style="font-size:13px"><?= $typeList[$dev->dev_type] ?? $dev->dev_type ?></div></div>
            <div class="col-3"><label class="pf-label">Priority</label><div style="font-size:13px"><?= $dev->priorityBadge ?></div></div>
            <div class="col-3"><label class="pf-label">Status</label><div style="font-size:13px"><?= $dev->statusBadge ?></div></div>
            <div class="col-3"><label class="pf-label">Completion</label><div><span class="badge bg-<?= $completion >= 100 ? 'success' : 'primary' ?>"><?= $completion ?>%</span></div></div>
          </div>
          <hr style="border-color:var(--card-border);margin:16px 0">
          <div class="row g-2">
            <div class="col-3"><label class="pf-label">Est. Hours</label><div style="font-size:13px"><?= $dev->estimated_hours ?: '-' ?></div></div>
            <div class="col-3"><label class="pf-label">Actual Hours</label><div style="font-size:13px"><?= $dev->actual_hours ?: '-' ?></div></div>
            <div class="col-3"><label class="pf-label">Requirement</label><div style="font-size:13px"><?= $dev->requirement ? Html::encode($dev->requirement->req_id) : '-' ?></div></div>
            <div class="col-3"><label class="pf-label">Design</label><div style="font-size:13px"><?= $dev->design ? Html::encode($dev->design->getDesignId()) : '-' ?></div></div>
          </div>
        </div>
      </div>

      <!-- Workflow Transitions -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">
          <span>Status Transition</span>
          <span class="badge bg-info"><?= count($nextStates) ?> available</span>
        </div>
        <div class="pf-card-body">
          <?php if (empty($nextStates)): ?>
          <p style="font-size:13px;color:var(--text-muted)">No transitions available for your role from the current state.</p>
          <?php else: ?>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($nextStates as $ns): ?>
            <button class="btn-pf btn-pf-<?= $ns['to'] === 'completed' ? 'success' : (in_array($ns['to'], ['rejected','changes_requested']) ? 'danger' : 'primary') ?> transition-btn"
                    data-target="<?= $ns['to'] ?>"
                    data-label="<?= Html::encode($ns['label']) ?>"
                    data-require-notes="<?= $ns['to'] === 'changes_requested' ? '1' : '0' ?>"
                    data-completion="<?= (int)($ns['completion'] ?? 0) ?>">
              <i class="fas fa-arrow-right"></i> <?= Html::encode($ns['label']) ?>
            </button>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Version Control -->
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span>Version Control
            <span class="badge bg-<?= $dev->branch_name ? 'success' : 'secondary' ?> ms-1"><?= $dev->branch_name ? Html::encode($dev->branch_name) : 'No Branch' ?></span>
          </span>
          <div class="d-flex gap-2">
            <?php if ($gitConfigured): ?>
            <a href="<?= Url::to(['default/workspace', 'id' => $dev->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-laptop-code"></i> Open Workspace</a>
            <?php endif; ?>
            <button class="btn-pf btn-pf-secondary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#branchModal"><i class="fas fa-code-branch"></i> Set Branch</button>
          </div>
        </div>
        <div class="pf-card-body">
          <?php if (!$gitConfigured): ?>
          <div style="padding:10px;background:rgba(232,168,0,0.1);border-radius:var(--radius-sm);font-size:12px;margin-bottom:12px">
            <i class="fas fa-exclamation-triangle me-1" style="color:var(--pf-warning)"></i>
            No Git repository is configured for this project. An administrator can add one under <b>Admin → Git Config</b>. You can still record branch/commit information manually below.
          </div>
          <?php endif; ?>
          <div class="row g-2 mb-3">
            <div class="col-4"><label class="pf-label">Branch</label><div style="font-size:13px"><?= Html::encode($dev->branch_name ?: '-') ?></div></div>
            <div class="col-4"><label class="pf-label">Latest Commit</label><div style="font-size:13px;font-family:monospace"><?= Html::encode($dev->commit_hash ? mb_substr($dev->commit_hash, 0, 8) : '-') ?></div></div>
            <div class="col-4"><label class="pf-label">Pull Request</label><div style="font-size:13px"><?= $dev->pull_request_url ? Html::a('Open PR <i class="fas fa-external-link-alt"></i>', $dev->pull_request_url, ['target'=>'_blank', 'class'=>'text-decoration-none']) : '-' ?></div></div>
          </div>

          <!-- Commits -->
          <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="pf-label mb-0">Commits <span style="font-weight:400;color:var(--text-muted)">(saved points in version history)</span></label>
            <button class="btn-pf btn-pf-secondary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#commitModal"><i class="fas fa-plus"></i> Record Commit</button>
          </div>
          <?php if (empty($commits)): ?>
          <p style="font-size:12px;color:var(--text-muted)">No commits recorded yet. Commits made in the workspace appear here automatically.</p>
          <?php else: ?>
          <div style="font-size:12px;margin-bottom:16px">
            <?php foreach (array_slice($commits, 0, 10) as $c): ?>
            <div class="d-flex align-items-center justify-content-between" style="padding:5px 0;border-bottom:1px solid var(--card-border)">
              <div>
                <code style="font-size:11px"><?= Html::encode($c->getShortHash()) ?></code>
                <span><?= Html::encode(mb_substr($c->message ?: '', 0, 70)) ?></span>
              </div>
              <div style="font-size:10px;color:var(--text-muted);white-space:nowrap">
                <?= Html::encode($c->author_name ?: '-') ?> &middot; <?= $c->committed_at ? date('d-m-Y H:i', strtotime($c->committed_at)) : '-' ?>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if (count($commits) > 10): ?><div style="font-size:11px;color:var(--text-muted);padding-top:4px">+ <?= count($commits) - 10 ?> more commits</div><?php endif; ?>
          </div>
          <?php endif; ?>

          <!-- Pull Requests -->
          <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="pf-label mb-0">Pull Requests <span style="font-weight:400;color:var(--text-muted)">(requests to merge your changes into the main code)</span></label>
            <div class="d-flex gap-2">
              <?php if ($gitConfigured && $dev->branch_name && $isWorker && !$openPr): ?>
              <button class="btn-pf btn-pf-primary btn-pf-sm" id="createPrBtn" title="Create the pull request on the Git provider automatically"><i class="fas fa-code-branch"></i> Create PR</button>
              <?php endif; ?>
              <button class="btn-pf btn-pf-secondary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#prModal"><i class="fas fa-plus"></i> Add PR Link</button>
            </div>
          </div>
          <?php if (empty($pullRequests)): ?>
          <p style="font-size:12px;color:var(--text-muted)">No pull requests yet. Push your branch, then create a pull request for review.</p>
          <?php else: ?>
          <div style="font-size:12px">
            <?php foreach ($pullRequests as $pr): ?>
            <div class="d-flex align-items-center justify-content-between" style="padding:6px 0;border-bottom:1px solid var(--card-border)">
              <div>
                <?= $pr->statusBadge ?>
                <?php if ($pr->pr_url): ?><a href="<?= Html::encode($pr->pr_url) ?>" target="_blank" class="text-decoration-none"><?= Html::encode($pr->title ?: $pr->pr_url) ?></a>
                <?php else: ?><?= Html::encode($pr->title ?: 'PR #' . $pr->pr_number) ?><?php endif; ?>
                <span style="font-size:10px;color:var(--text-muted)"><?= Html::encode($pr->source_branch ?: '') ?> → <?= Html::encode($pr->target_branch ?: '') ?></span>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span style="font-size:10px;color:var(--text-muted)"><?= $pr->merged_at ? 'Merged ' . date('d-m-Y', strtotime($pr->merged_at)) : date('d-m-Y', strtotime($pr->created_at)) ?></span>
                <?php if ($pr->status === 'open' && $isReviewer && $dev->status === 'approved'): ?>
                <button class="btn-pf btn-pf-success btn-pf-sm merge-pr-btn" data-pr="<?= $pr->id ?>" title="Merge this pull request into the main code line"><i class="fas fa-code-merge"></i> Merge</button>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- File Versions (manual records) -->
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span>File Versions</span>
          <button class="btn-pf btn-pf-secondary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#fileVersionModal"><i class="fas fa-file-upload"></i> Add File Version</button>
        </div>
        <div class="pf-card-body">
          <div id="fileVersionsList">
            <?php $fvs = $dev->fileVersions; ?>
            <?php if (empty($fvs)): ?>
            <p style="font-size:12px;color:var(--text-muted)">No file versions recorded yet.</p>
            <?php else: ?>
            <div style="font-size:12px">
              <?php
              $grouped = [];
              foreach ($fvs as $fv) {
                $fn = $fv->file_name;
                if (!isset($grouped[$fn])) $grouped[$fn] = [];
                $grouped[$fn][] = $fv;
              }
              ?>
              <?php foreach ($grouped as $fname => $versions): ?>
              <div style="border:1px solid var(--card-border);border-radius:var(--radius-sm);margin-bottom:8px">
                <div style="padding:8px 12px;background:var(--bg-main);font-weight:500;font-size:12px;border-bottom:1px solid var(--card-border)"><i class="fas fa-file-code me-1"></i> <?= Html::encode($fname) ?></div>
                <div style="padding:6px 12px">
                  <?php foreach ($versions as $fv): ?>
                  <div class="d-flex align-items-center justify-content-between" style="padding:4px 0;border-bottom:1px solid var(--card-border);font-size:11px">
                    <div>
                      <span class="badge bg-secondary" style="font-size:9px">v<?= $fv->version ?></span>
                      <?php if ($fv->added_lines || $fv->deleted_lines): ?>
                      <span style="color:var(--pf-success)">+<?= $fv->added_lines ?></span>
                      <span style="color:var(--pf-danger)">-<?= $fv->deleted_lines ?></span>
                      <?php endif; ?>
                      <?php if ($fv->commit_hash): ?><code style="font-size:10px"><?= mb_substr($fv->commit_hash, 0, 7) ?></code><?php endif; ?>
                      <span style="color:var(--text-muted)"><?= Html::encode(mb_substr($fv->commit_message ?: '', 0, 60)) ?></span>
                    </div>
                    <div class="d-flex gap-1">
                      <?php if (count($versions) > 1 && $fv->version > 1): ?>
                      <a href="<?= Url::to(['default/file-diff', 'id' => $dev->id, 'v1' => $fv->version - 1, 'v2' => $fv->version]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm diff-btn" title="Diff with previous"><i class="fas fa-exchange-alt"></i></a>
                      <?php endif; ?>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Checklist -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">
          <span>Completion Checklist</span>
          <?php if ($checklist): ?><span class="badge bg-success">Completed</span><?php endif; ?>
        </div>
        <div class="pf-card-body">
          <form id="checklistForm">
            <div class="row g-2">
              <div class="col-4">
                <div class="pf-form-group">
                  <label class="pf-label">Functions Added</label>
                  <input type="number" name="checklist[functions_added]" class="pf-input" value="<?= $checklist['functions_added'] ?? '' ?>" placeholder="0">
                </div>
              </div>
              <div class="col-4">
                <div class="pf-form-group">
                  <label class="pf-label">Functions Modified</label>
                  <input type="number" name="checklist[functions_modified]" class="pf-input" value="<?= $checklist['functions_modified'] ?? '' ?>" placeholder="0">
                </div>
              </div>
              <div class="col-4">
                <div class="pf-form-group">
                  <label class="pf-label">Functions Deleted</label>
                  <input type="number" name="checklist[functions_deleted]" class="pf-input" value="<?= $checklist['functions_deleted'] ?? '' ?>" placeholder="0">
                </div>
              </div>
            </div>
            <div class="row g-2">
              <div class="col-4">
                <div class="pf-form-group">
                  <label class="pf-label">Lines Added</label>
                  <input type="number" name="checklist[lines_added]" class="pf-input" value="<?= $checklist['lines_added'] ?? '' ?>" placeholder="0">
                </div>
              </div>
              <div class="col-4">
                <div class="pf-form-group">
                  <label class="pf-label">Lines Deleted</label>
                  <input type="number" name="checklist[lines_deleted]" class="pf-input" value="<?= $checklist['lines_deleted'] ?? '' ?>" placeholder="0">
                </div>
              </div>
              <div class="col-4">
                <div class="pf-form-group">
                  <label class="pf-label">Files Affected</label>
                  <input type="number" name="checklist[files_affected]" class="pf-input" value="<?= $checklist['files_affected'] ?? '' ?>" placeholder="0">
                </div>
              </div>
            </div>
            <div class="pf-form-group">
              <label class="pf-label">Review Notes / Comments</label>
              <textarea name="checklist[review_notes]" class="pf-textarea" rows="2" placeholder="Additional notes about the implementation..."><?= Html::encode($checklist['review_notes'] ?? '') ?></textarea>
            </div>
            <button type="button" class="btn-pf btn-pf-primary" id="saveChecklistBtn"><i class="fas fa-save"></i> Save Checklist</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <div class="pf-form-group"><label class="pf-label">Dev ID</label><div style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($devId) ?></div></div>
          <div class="pf-form-group"><label class="pf-label">Status</label><div><?= $dev->statusBadge ?></div></div>
          <div class="pf-form-group"><label class="pf-label">Completion</label><div class="pf-progress" style="width:100%"><div class="pf-progress-bar <?= $completion >= 100 ? 'success' : '' ?>" style="width:<?= $completion ?>%"></div></div><span style="font-size:11px"><?= $completion ?>%</span></div>
          <div class="pf-form-group"><label class="pf-label">Assigned To</label><div style="font-size:13px"><?= $dev->assignedTo ? Html::encode($dev->assignedTo->full_name) : '-' ?></div></div>
          <div class="pf-form-group"><label class="pf-label">Created by</label><div style="font-size:13px"><?= $dev->createdBy ? Html::encode($dev->createdBy->full_name) : '-' ?></div></div>
          <div class="pf-form-group"><label class="pf-label">Dates</label><div style="font-size:12px"><?= $dev->start_date ? Yii::$app->formatter->asDate($dev->start_date) : '-' ?> → <?= $dev->due_date ? Yii::$app->formatter->asDate($dev->due_date) : '-' ?></div></div>
          <div class="pf-form-group"><label class="pf-label">Jira</label><div style="font-size:13px"><?= Html::encode($dev->jira_issue_key ?: '-') ?></div></div>
          <?php if ($dev->task): ?>
          <div class="pf-form-group">
            <label class="pf-label">Linked Task</label>
            <div style="font-size:13px">
              <a href="<?= Url::to(['/task/view', 'id' => $dev->task->id]) ?>" class="text-decoration-none">
                <i class="fas fa-tasks"></i> <?= Html::encode($dev->task->getTaskId()) ?>
              </a>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if (in_array($dev->status, ['merged', 'testing', 'completed'])): ?>
      <!-- Testing handoff (§32) -->
      <div class="pf-card mb-3">
        <div class="pf-card-header"><span><i class="fas fa-vial me-1"></i> Testing</span></div>
        <div class="pf-card-body">
          <p style="font-size:12px;color:var(--text-muted)">This work is <?= $dev->status === 'merged' ? 'merged and ready for testing' : 'linked to the testing module' ?>. Test cases and runs are managed in the Testing module.</p>
          <a href="<?= Url::to(['/testing/default/test-cases', 'dev_task_id' => $dev->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-vial"></i> View Linked Test Cases</a>
        </div>
      </div>
      <?php endif; ?>

      <!-- State History -->
      <div class="pf-card">
        <div class="pf-card-header">
          <span>State History</span>
          <span class="badge bg-secondary"><?= count($history) ?></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($history)): ?>
          <div class="empty-state" style="padding:16px"><i class="fas fa-history"></i><p>No history</p></div>
          <?php else: ?>
          <div style="padding:12px">
            <?php foreach ($history as $h): ?>
            <div class="d-flex align-items-start gap-2" style="margin-bottom:10px;font-size:12px">
              <div style="width:24px;height:24px;border-radius:50%;background:<?= $h['to_status'] === 'completed' ? 'var(--pf-success)' : 'var(--bg-main)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:10px;color:<?= $h['to_status'] === 'completed' ? '#fff' : 'var(--text-muted)' ?>">
                <i class="fas fa-<?= $h['to_status'] === 'completed' ? 'check' : 'arrow-right' ?>"></i>
              </div>
              <div>
                <div><span class="badge bg-<?= $statusColors[$h['to_status']] ?? 'secondary' ?>" style="font-size:9px"><?= ucwords(str_replace('_', ' ', $h['to_status'])) ?></span> <?= $h['comments'] ? ' - ' . Html::encode($h['comments']) : '' ?></div>
                <div style="font-size:10px;color:var(--text-muted)"><?= Html::encode($h['full_name'] ?? '-') ?> &middot; <?= date('d-m-Y H:i', strtotime($h['changed_at'])) ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Transition Confirm Modal -->
<div class="modal fade" id="transitionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" id="transitionModalTitle" style="font-size:15px">Transition</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px">
        <input type="hidden" id="transitionTarget">
        <div class="pf-form-group">
          <label class="pf-label">Notes <span id="notesRequired" class="required" style="display:none">*</span></label>
          <textarea id="transitionNotes" class="pf-textarea" rows="3" placeholder="Optional notes about this transition..."></textarea>
          <div id="notesHint" style="display:none;font-size:11px;color:var(--pf-danger);margin-top:4px">Review comments are required when requesting changes — explain what must be fixed.</div>
        </div>
        <?php if ($completion < 100): ?>
        <div class="pf-form-group" id="checklistPrompt" style="display:<?= $checklist ? 'none' : 'block' ?>">
          <div style="padding:10px;background:rgba(232,168,0,0.1);border-radius:var(--radius-sm);font-size:12px">
            <i class="fas fa-info-circle me-1" style="color:var(--pf-warning)"></i>
            Consider filling the completion checklist before transitioning.
          </div>
        </div>
        <?php endif; ?>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
        <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn-pf btn-pf-primary" id="transitionSubmitBtn">Confirm</button>
      </div>
    </div>
  </div>
</div>

<!-- Branch Modal -->
<div class="modal fade" id="branchModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="padding:16px 20px;border-bottom:1px solid var(--card-border)"><h5 class="modal-title" style="font-size:15px">Branch Info</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="branchForm">
        <div class="modal-body" style="padding:20px">
          <div class="pf-form-group">
            <label class="pf-label">Branch Name</label>
            <input type="text" name="branch_name" class="pf-input" value="<?= Html::encode($dev->branch_name) ?>" placeholder="<?= Html::encode($dev->getSuggestedBranch()) ?>">
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px">A branch is a separate workspace for this task's code changes.</div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Commit Hash</label>
            <input type="text" name="commit_hash" class="pf-input" value="<?= Html::encode($dev->commit_hash) ?>" placeholder="a1b2c3d4...">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Pull Request URL</label>
            <input type="url" name="pull_request_url" class="pf-input" value="<?= Html::encode($dev->pull_request_url) ?>" placeholder="https://github.com/.../pull/1">
          </div>
        </div>
        <div class="modal-footer" style="padding:12px 20px;border-top:1px solid var(--card-border)">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Record Commit Modal -->
<div class="modal fade" id="commitModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="padding:16px 20px;border-bottom:1px solid var(--card-border)"><h5 class="modal-title" style="font-size:15px">Record Commit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="commitForm">
        <div class="modal-body" style="padding:20px">
          <input type="hidden" name="dev_task_id" value="<?= $dev->id ?>">
          <div class="pf-form-group">
            <label class="pf-label">Commit Hash <span class="required">*</span></label>
            <input type="text" name="commit_hash" class="pf-input" placeholder="a1b2c3d4..." required>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Commit Message</label>
            <input type="text" name="message" class="pf-input" placeholder="feat(auth): implement login validation">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Branch</label>
            <input type="text" name="branch" class="pf-input" value="<?= Html::encode($dev->branch_name) ?>" placeholder="<?= Html::encode($dev->branch_name ?: 'feature/...') ?>">
          </div>
        </div>
        <div class="modal-footer" style="padding:12px 20px;border-top:1px solid var(--card-border)">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Add PR Modal -->
<div class="modal fade" id="prModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="padding:16px 20px;border-bottom:1px solid var(--card-border)"><h5 class="modal-title" style="font-size:15px">Add Pull Request Link</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="prForm">
        <div class="modal-body" style="padding:20px">
          <input type="hidden" name="dev_task_id" value="<?= $dev->id ?>">
          <div class="pf-form-group">
            <label class="pf-label">Pull Request URL <span class="required">*</span></label>
            <input type="url" name="pr_url" class="pf-input" placeholder="https://github.com/.../pull/1" required>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Create the pull request on your Git provider, then paste its link here.</div>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <div class="pf-form-group">
                <label class="pf-label">Source Branch</label>
                <input type="text" name="source_branch" class="pf-input" value="<?= Html::encode($dev->branch_name) ?>">
              </div>
            </div>
            <div class="col-6">
              <div class="pf-form-group">
                <label class="pf-label">Target Branch</label>
                <input type="text" name="target_branch" class="pf-input" value="<?= Html::encode($git->config->default_branch ?? 'main') ?>">
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="padding:12px 20px;border-top:1px solid var(--card-border)">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- File Version Modal -->
<div class="modal fade" id="fileVersionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="padding:16px 20px;border-bottom:1px solid var(--card-border)"><h5 class="modal-title" style="font-size:15px">Add File Version</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="fileVersionForm">
        <div class="modal-body" style="padding:20px">
          <input type="hidden" name="dev_task_id" value="<?= $dev->id ?>">
          <div class="row g-2">
            <div class="col-8">
              <div class="pf-form-group">
                <label class="pf-label">File Name <span class="required">*</span></label>
                <input type="text" name="file_name" class="pf-input" placeholder="src/controllers/AuthController.php" required>
              </div>
            </div>
            <div class="col-4">
              <div class="pf-form-group">
                <label class="pf-label">File Path</label>
                <input type="text" name="file_path" class="pf-input" placeholder="auto-fills from name">
              </div>
            </div>
          </div>
          <div class="row g-2">
            <div class="col-4">
              <div class="pf-form-group">
                <label class="pf-label">Lines Added</label>
                <input type="number" name="added_lines" class="pf-input" value="0" min="0">
              </div>
            </div>
            <div class="col-4">
              <div class="pf-form-group">
                <label class="pf-label">Lines Deleted</label>
                <input type="number" name="deleted_lines" class="pf-input" value="0" min="0">
              </div>
            </div>
            <div class="col-4">
              <div class="pf-form-group">
                <label class="pf-label">Commit Hash</label>
                <input type="text" name="commit_hash" class="pf-input" placeholder="a1b2c3d4">
              </div>
            </div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Commit Message</label>
            <textarea name="commit_message" class="pf-textarea" rows="2" placeholder="Brief commit message..."></textarea>
          </div>
        </div>
        <div class="modal-footer" style="padding:12px 20px;border-top:1px solid var(--card-border)">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save Version</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Diff Modal -->
<div class="modal fade" id="diffModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="padding:12px 20px;border-bottom:1px solid var(--card-border)">
        <h5 class="modal-title" style="font-size:15px">File Diff</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0" id="diffContent" style="max-height:500px;overflow:auto;font-family:monospace;font-size:12px;line-height:1.5;padding:16px">
        Loading...
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  function post(url, fd, onOk) {
    fetch(url, { method: 'POST', body: fd })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) { if (onOk) onOk(data); else location.reload(); }
        else { alert(data.error || 'Error'); }
      })
      .catch(function() { alert('Request failed.'); });
  }

  // Workflow Transitions
  var transitionModal = new bootstrap.Modal(document.getElementById('transitionModal'));
  var transitionTarget = document.getElementById('transitionTarget');
  var transitionNotes = document.getElementById('transitionNotes');
  var transitionSubmitBtn = document.getElementById('transitionSubmitBtn');
  var transitionModalTitle = document.getElementById('transitionModalTitle');
  var requireNotes = false;

  document.querySelectorAll('.transition-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      transitionTarget.value = this.dataset.target;
      transitionModalTitle.textContent = this.dataset.label;
      transitionNotes.value = '';
      requireNotes = this.dataset.requireNotes === '1';
      document.getElementById('notesRequired').style.display = requireNotes ? 'inline' : 'none';
      document.getElementById('notesHint').style.display = requireNotes ? 'block' : 'none';
      transitionNotes.placeholder = requireNotes ? 'Explain what must be changed (required)...' : 'Optional notes about this transition...';
      transitionSubmitBtn.className = this.dataset.target === 'completed' ? 'btn-pf btn-pf-success' : (this.dataset.target === 'rejected' || this.dataset.target === 'changes_requested') ? 'btn-pf btn-pf-danger' : 'btn-pf btn-pf-primary';
      transitionSubmitBtn.innerHTML = '<i class="fas fa-arrow-right"></i> ' + this.dataset.label;
      transitionModal.show();
    });
  });

  transitionSubmitBtn.addEventListener('click', function() {
    if (requireNotes && !transitionNotes.value.trim()) {
      alert('Review comments are required when requesting changes.');
      return;
    }
    var fd = new FormData();
    fd.append('status', transitionTarget.value);
    fd.append('notes', transitionNotes.value);
    post('<?= Url::to(['default/update-status', 'id' => $dev->id]) ?>', fd);
  });

  // Branch Form
  document.getElementById('branchForm').addEventListener('submit', function(e) {
    e.preventDefault();
    post('<?= Url::to(['default/branch', 'id' => $dev->id]) ?>', new FormData(this));
  });

  // Record Commit Form
  document.getElementById('commitForm').addEventListener('submit', function(e) {
    e.preventDefault();
    post('<?= Url::to(['default/add-commit']) ?>', new FormData(this));
  });

  // Add PR Form
  document.getElementById('prForm').addEventListener('submit', function(e) {
    e.preventDefault();
    post('<?= Url::to(['default/add-pr']) ?>', new FormData(this));
  });

  // Create PR via provider API
  var createPrBtn = document.getElementById('createPrBtn');
  if (createPrBtn) {
    createPrBtn.addEventListener('click', function() {
      if (!confirm('Create a pull request on the Git provider for branch "<?= Html::encode($dev->branch_name) ?>"?')) return;
      createPrBtn.disabled = true;
      post('<?= Url::to(['default/create-pr', 'id' => $dev->id]) ?>', new FormData(), function() { location.reload(); });
    });
  }

  // Merge PR
  document.querySelectorAll('.merge-pr-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      if (!confirm('Merge this pull request into the main code line? This cannot be undone easily.')) return;
      post('<?= Url::to(['default/merge-pr', 'id' => $dev->id]) ?>', new FormData());
    });
  });

  // File Version Form
  document.getElementById('fileVersionForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    if (!fd.get('file_path')) { fd.set('file_path', fd.get('file_name')); }
    post('<?= Url::to(['default/save-file-version']) ?>', fd);
  });

  // Save Checklist
  document.getElementById('saveChecklistBtn').addEventListener('click', function() {
    var fd = new FormData(document.getElementById('checklistForm'));
    fd.append('status', '<?= $dev->status ?>');
    fd.append('notes', 'Checklist updated');
    post('<?= Url::to(['default/update-status', 'id' => $dev->id]) ?>', fd, function() { alert('Checklist saved.'); location.reload(); });
  });

  // Diff viewer
  document.querySelectorAll('.diff-btn').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      var diffModal = new bootstrap.Modal(document.getElementById('diffModal'));
      document.getElementById('diffContent').innerHTML = 'Loading...';
      diffModal.show();
      fetch(this.href).then(function(r) { return r.text(); }).then(function(html) {
        document.getElementById('diffContent').innerHTML = html;
      });
    });
  });
});
</script>
