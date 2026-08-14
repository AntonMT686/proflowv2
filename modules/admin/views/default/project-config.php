<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Project Configuration';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Projects', 'url' => ['default/projects']], ['label' => $project->code]];
$roleLabels = ['pm'=>'PM','tl'=>'Team Lead','developer'=>'Developer','tester'=>'Tester','designer'=>'Designer','ba'=>'BA','guest'=>'Guest'];
$roleColors = ['pm'=>'danger','tl'=>'warning','developer'=>'primary','tester'=>'success','designer'=>'info','ba'=>'purple','guest'=>'secondary'];
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0"><?= Html::encode($project->name) ?></h4>
      <p class="page-subtitle"><?= Html::encode($project->code) ?> &middot; <?= $project->getStatusBadge() ?></p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['default/git-config', 'projectId' => $project->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">
        <i class="fas fa-code-branch"></i> Git Config
      </a>
      <a href="<?= Url::to(['default/projects']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">
        <i class="fas fa-arrow-left"></i> Back
      </a>
    </div>
  </div>

  <div class="row g-3">
    <!-- Project Details -->
    <div class="col-md-6 d-flex flex-column">
      <div class="pf-card flex-grow-1">
        <div class="pf-card-header">
          <span><i class="fas fa-info-circle me-1"></i> Project Details</span>
        </div>
        <div class="pf-card-body">
          <form method="post" action="<?= Url::to(['default/update-project', 'id' => $project->id]) ?>">
            <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
            <div class="pf-form-group">
              <label class="pf-label">Project Code</label>
              <input type="text" name="Project[code]" class="pf-input" value="<?= Html::encode($project->code) ?>">
            </div>
            <div class="pf-form-group">
              <label class="pf-label">Project Name</label>
              <input type="text" name="Project[name]" class="pf-input" value="<?= Html::encode($project->name) ?>">
            </div>
            <div class="pf-form-group">
              <label class="pf-label">Description</label>
              <textarea name="Project[description]" class="pf-textarea" rows="3"><?= Html::encode($project->description) ?></textarea>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">Start Date</label>
                  <input type="date" name="Project[start_date]" class="pf-input" value="<?= $project->start_date ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">End Date</label>
                  <input type="date" name="Project[end_date]" class="pf-input" value="<?= $project->end_date ?>">
                </div>
              </div>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">Status</label>
                  <select name="Project[status]" class="pf-select">
                    <?php foreach (\app\models\Project::getStatusList() as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $project->status === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">Priority</label>
                  <select name="Project[priority]" class="pf-select">
                    <?php foreach (\app\models\Project::getPriorityList() as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $project->priority === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>
            <div class="pf-form-group">
              <label class="pf-label">Progress</label>
              <div class="d-flex align-items-center gap-2">
                <input type="range" name="Project[progress]" min="0" max="100" value="<?= $project->progress ?>" class="flex-grow-1" oninput="this.nextElementSibling.textContent=this.value+'%'" style="accent-color:var(--pf-primary)">
                <span style="font-size:13px;font-weight:600;min-width:40px"><?= $project->progress ?>%</span>
              </div>
            </div>
            <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Update Details</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Project Members -->
    <div class="col-md-6 d-flex flex-column">
      <div class="pf-card flex-grow-1">
        <div class="pf-card-header">
          <span><i class="fas fa-users me-1"></i> Team Members</span>
          <button class="btn-pf btn-pf-primary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal">
            <i class="fas fa-plus"></i> Add
          </button>
        </div>
        <div class="pf-card-body p-0">
          <?php if (!empty($members)): ?>
          <table class="pf-table">
            <thead>
              <tr>
                <th>Member</th>
                <th>Role</th>
                <th>Joined</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($members as $m): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <span class="user-avatar" style="width:30px;height:30px;font-size:10px">
                      <?= $m->user ? $m->user->getInitials() : '?' ?>
                    </span>
                    <div>
                      <div style="font-size:13px;font-weight:600"><?= $m->user ? Html::encode($m->user->full_name) : '<span class="text-muted">Deleted User</span>' ?></div>
                      <?php if ($m->user): ?>
                      <div style="font-size:11px;color:var(--text-muted)"><?= Html::encode($m->user->email) ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="badge bg-<?= $roleColors[$m->role_in_project] ?? 'secondary' ?>">
                    <?= $roleLabels[$m->role_in_project] ?? ucfirst($m->role_in_project) ?>
                  </span>
                </td>
                <td style="font-size:12px;color:var(--text-muted)"><?= $m->joined_at ? Yii::$app->formatter->asDate($m->joined_at) : '-' ?></td>
                <td class="text-end">
                  <form method="post" action="<?= Url::to(['default/remove-member', 'projectId' => $project->id]) ?>" onsubmit="return confirm('Remove this member from the project?')">
                    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                    <input type="hidden" name="member_id" value="<?= $m->id ?>">
                    <button type="submit" class="btn-pf btn-pf-secondary btn-pf-sm" title="Remove">
                      <i class="fas fa-times" style="color:var(--pf-danger)"></i>
                    </button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state" style="padding:24px">
            <i class="fas fa-users" style="font-size:32px"></i>
            <p>No team members added yet.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Git Config Summary -->
      <div class="pf-card mt-3">
        <div class="pf-card-header">
          <span><i class="fas fa-code-branch me-1"></i> Git Configuration</span>
          <a href="<?= Url::to(['default/git-config', 'projectId' => $project->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">
            <i class="fas fa-cog"></i> Configure
          </a>
        </div>
        <div class="pf-card-body">
          <?php if ($gitConfig): ?>
          <div class="d-flex align-items-center gap-3">
            <div style="width:40px;height:40px;border-radius:var(--radius-sm);background:rgba(59,79,232,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="fab fa-<?= $gitConfig['provider'] === 'github' ? 'github' : ($gitConfig['provider'] === 'gitlab' ? 'gitlab' : 'git-alt') ?>" style="font-size:20px;color:var(--pf-primary)"></i>
            </div>
            <div class="flex-grow-1">
              <div style="font-size:13px;font-weight:600">
                <?= ucfirst($gitConfig['provider'] ?? 'Git') ?>
                <?php if (empty($gitConfig['is_active'])): ?>
                <span class="badge bg-secondary" style="font-size:10px">Inactive</span>
                <?php endif; ?>
              </div>
              <div style="font-size:11px;color:var(--text-muted)"><?= Html::encode($gitConfig['server_url']) ?></div>
              <div style="font-size:11px;color:var(--text-muted)"><?= Html::encode(trim(($gitConfig['group_namespace'] ?? '') . '/' . ($gitConfig['repository_name'] ?? ''), '/')) ?> &middot; <?= Html::encode($gitConfig['default_branch']) ?> &middot; prefix <code><?= Html::encode($gitConfig['branch_prefix'] ?? 'feature/') ?></code></div>
            </div>
          </div>
          <?php else: ?>
          <div class="d-flex align-items-center gap-2">
            <i class="fas fa-info-circle" style="color:var(--text-muted)"></i>
            <span style="font-size:13px;color:var(--text-muted)">No Git repository configured.</span>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Project Stats -->
  <div class="stats-grid mt-3">
    <?php $stats = $project->getTaskStats(); ?>
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-tasks"></i></div>
      <div>
        <div class="stat-value"><?= $stats['total'] ?></div>
        <div class="stat-label">Total Tasks</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange"><i class="fas fa-spinner"></i></div>
      <div>
        <div class="stat-value"><?= $stats['open'] ?></div>
        <div class="stat-label">Open Tasks</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
      <div>
        <div class="stat-value"><?= $stats['completed'] ?></div>
        <div class="stat-label">Completed</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
      <div>
        <div class="stat-value"><?= $stats['overdue'] ?></div>
        <div class="stat-label">Overdue</div>
      </div>
    </div>
  </div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Team Member</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="<?= Url::to(['default/add-member', 'projectId' => $project->id]) ?>">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
        <div class="modal-body">
          <div class="pf-form-group">
            <label class="pf-label">User</label>
            <select name="user_id" class="pf-select" required>
              <option value="">Select user...</option>
              <?php foreach ($allUsers as $u): ?>
              <option value="<?= $u->id ?>"><?= Html::encode($u->full_name) ?> (<?= Html::encode($u->email) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Role in Project</label>
            <select name="role_in_project" class="pf-select">
              <?php foreach ($roleLabels as $k => $v): ?>
              <option value="<?= $k ?>" <?= $k === 'developer' ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-plus"></i> Add Member</button>
        </div>
      </form>
    </div>
  </div>
</div>
