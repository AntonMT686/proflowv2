<?php
/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var app\models\Project $project */
/** @var array $phases */
/** @var app\models\User $user */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

$this->title = 'Task List';
$this->params['breadcrumbs'] = [['label' => 'Tasks']];
$tasks = $dataProvider->getModels();
$pagination = $dataProvider->getPagination();
?>
<div class="task-index">
  <div class="page-header">
    <div>
      <h4 class="mb-1">Task List</h4>
      <p class="text-muted mb-0"><?= Html::encode($project->name) ?> &middot; <?= $dataProvider->getTotalCount() ?> tasks</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
      <?php if ($user->isManagerOrAbove()): ?>
        <div class="dropdown">
          <button class="btn-pf btn-pf-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="jiraDropdown">
            <i class="fab fa-jira"></i> Jira <i class="fas fa-caret-down ms-1"></i>
          </button>
          <ul class="dropdown-menu" aria-labelledby="jiraDropdown">
            <li><a class="dropdown-item" href="#" onclick="jiraPull(); return false;"><i class="fas fa-cloud-download-alt me-2"></i>Pull from Jira</a></li>
            <li><a class="dropdown-item" href="#" onclick="jiraSyncAll(); return false;"><i class="fas fa-sync-alt me-2"></i>Sync All to Jira</a></li>
          </ul>
        </div>
        <a href="<?= Url::to(['task/create']) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-plus"></i>New Task</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <form method="get" class="row g-2 align-items-end">
        <input type="hidden" name="r" value="task/index">
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Search</label>
          <input type="text" name="search" class="pf-input" style="width:180px" value="<?= Html::encode(Yii::$app->request->get('search', '')) ?>" placeholder="Search...">
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Status</label>
          <select name="status" class="pf-select" style="width:130px" onchange="this.form.submit()">
            <option value="">All Status</option>
            <?php foreach (['open'=>'Open','in_progress'=>'In Progress','review'=>'Review','completed'=>'Completed','on_hold'=>'On Hold','cancelled'=>'Cancelled'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= Yii::$app->request->get('status') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Priority</label>
          <select name="priority" class="pf-select" style="width:120px" onchange="this.form.submit()">
            <option value="">All Priority</option>
            <?php foreach (['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= Yii::$app->request->get('priority') === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Phase</label>
          <select name="phase_id" class="pf-select" style="width:150px" onchange="this.form.submit()">
            <option value="">All Phases</option>
            <?php foreach ($phases as $p): ?>
            <option value="<?= $p->id ?>" <?= Yii::$app->request->get('phase_id') == $p->id ? 'selected' : '' ?>><?= Html::encode($p->name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto" style="padding-top:18px">
          <a href="<?= Url::to(['task/index']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-times"></i> Clear</a>
        </div>
      </form>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body p-0">
      <?php if (empty($tasks)): ?>
        <div class="empty-state"><i class="fas fa-tasks"></i><p>No tasks found.</p></div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead><tr>
            <th><?= $dataProvider->sort->link('id') ?></th>
            <th><?= $dataProvider->sort->link('title') ?></th>
            <th><?= $dataProvider->sort->link('phase_id', ['label' => 'Phase']) ?></th>
            <th><?= $dataProvider->sort->link('assigned_to', ['label' => 'Assignee']) ?></th>
            <th><?= $dataProvider->sort->link('status') ?></th>
            <th><?= $dataProvider->sort->link('priority') ?></th>
            <th><?= $dataProvider->sort->link('due_date', ['label' => 'Due']) ?></th>
            <th>Jira</th>
            <th style="width:60px"></th>
          </tr></thead>
          <tbody>
            <?php foreach ($tasks as $m): ?>
            <tr>
              <td style="font-size:11px;color:var(--text-muted);font-weight:600"><?= $m->getTaskId() ?></td>
              <td><a href="<?= Url::to(['task/view', 'id' => $m->id]) ?>" style="color:var(--pf-primary);text-decoration:none;font-weight:500"><?= Html::encode($m->title) ?></a></td>
              <td><?= $m->phase ? Html::encode($m->phase->name) : '-' ?></td>
              <td><?= $m->assignedTo ? Html::encode($m->assignedTo->full_name) : '-' ?></td>
              <td><?= $m->statusBadge ?></td>
              <td><?= $m->priorityBadge ?></td>
              <td style="font-size:12px"><?= Yii::$app->formatter->asDate($m->due_date) ?></td>
              <td>
                <?php if ($m->jira_issue_key): ?>
                  <span class="badge" style="background:#0052CC;font-size:10px"><i class="fab fa-jira"></i> <?= Html::encode($m->jira_issue_key) ?></span>
                <?php else: ?>
                  <span class="text-muted" style="font-size:10px">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($user->isManagerOrAbove()): ?>
                  <div class="d-flex gap-1">
                    <?php if (!$m->jira_issue_key): ?>
                      <button class="btn btn-sm btn-outline-primary" style="padding:2px 6px;font-size:10px" title="Push to Jira" onclick="jiraPush(<?= $m->id ?>)"><i class="fab fa-jira"></i></button>
                    <?php else: ?>
                      <button class="btn btn-sm btn-outline-secondary" style="padding:2px 6px;font-size:10px" title="Sync from Jira" onclick="jiraUpdate(<?= $m->id ?>)"><i class="fas fa-sync-alt"></i></button>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center px-3 py-2" style="border-top:1px solid var(--card-border);font-size:12px">
        <div class="text-muted">Page <?= $pagination->getPage() + 1 ?> of <?= $pagination->getPageCount() ?></div>
        <?= LinkPager::widget(['pagination' => $pagination, 'options' => ['class' => 'pagination pagination-sm mb-0'], 'linkOptions' => ['class' => 'page-link'], 'activePageCssClass' => 'active', 'disabledPageCssClass' => 'disabled', 'prevPageLabel' => '&laquo;', 'nextPageLabel' => '&raquo;']) ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Jira Task Selection Modal -->
<div class="modal fade" id="jiraTaskModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:var(--radius-md);border:1px solid var(--card-border)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:16px;font-weight:600"><i class="fab fa-jira" style="color:#0052CC"></i> Pull Tasks from Jira</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px">
        <div id="jiraTaskList" style="max-height:400px;overflow-y:auto">
          <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i><p class="text-muted mt-2">Loading tasks from Jira...</p></div>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
        <div class="d-flex justify-content-between align-items-center w-100">
          <div style="font-size:12px;color:var(--text-muted)">
            <span id="jiraSelectedCount">0</span> selected
            <span id="jiraAlreadyImported" class="ms-2" style="color:var(--pf-warning)"></span>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn-pf btn-pf-primary" id="jiraSaveSelected" disabled><i class="fas fa-download me-1"></i>Import Selected</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
async function jiraPull() {
  const modal = new bootstrap.Modal(document.getElementById('jiraTaskModal'));
  const listEl = document.getElementById('jiraTaskList');
  listEl.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i><p class="text-muted mt-2">Loading tasks from Jira...</p></div>';
  document.getElementById('jiraSelectedCount').textContent = '0';
  document.getElementById('jiraAlreadyImported').textContent = '';
  document.getElementById('jiraSaveSelected').disabled = true;
  modal.show();

  try {
    const r = await pfFetch('<?= Url::to(['task/jira-fetch']) ?>', 'POST');
    if (!r.success) {
      listEl.innerHTML = '<div class="text-center py-4"><i class="fas fa-exclamation-triangle fa-2x text-danger"></i><p class="text-danger mt-2">' + (r.error || 'Failed to load tasks.') + '</p></div>';
      return;
    }

    const tasks = r.tasks || [];
    if (tasks.length === 0) {
      listEl.innerHTML = '<div class="text-center py-4"><i class="fas fa-inbox fa-2x text-muted"></i><p class="text-muted mt-2">No tasks found in Jira project.</p></div>';
      return;
    }

    const alreadyImported = tasks.filter(t => t.already_imported).length;
    if (alreadyImported > 0) {
      document.getElementById('jiraAlreadyImported').textContent = '(' + alreadyImported + ' already imported)';
    }

    let html = '<table class="pf-table"><thead><tr>';
    html += '<th style="width:40px"><input type="checkbox" id="jiraSelectAll"></th>';
    html += '<th>Key</th><th>Summary</th><th>Status</th><th>Priority</th><th>Type</th>';
    html += '</tr></thead><tbody>';

    tasks.forEach(function(t) {
      const disabled = t.already_imported ? 'disabled' : '';
      const rowStyle = t.already_imported ? 'opacity:0.5' : '';
      html += '<tr style="' + rowStyle + '">';
      html += '<td><input type="checkbox" class="jira-checkbox" value="' + t.key + '" ' + disabled + '></td>';
      html += '<td><span class="badge" style="background:#0052CC;font-size:10px">' + t.key + '</span></td>';
      html += '<td style="max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + t.summary.replace(/"/g, '&quot;') + '">' + t.summary + '</td>';
      html += '<td>' + t.status + '</td>';
      html += '<td>' + t.priority + '</td>';
      html += '<td>' + t.type + '</td>';
      html += '</tr>';
    });

    html += '</tbody></table>';
    listEl.innerHTML = html;

    document.getElementById('jiraSelectAll').addEventListener('change', function() {
      document.querySelectorAll('.jira-checkbox:not(:disabled)').forEach(function(cb) {
        cb.checked = document.getElementById('jiraSelectAll').checked;
      });
      updateJiraSelectedCount();
    });

    document.querySelectorAll('.jira-checkbox').forEach(function(cb) {
      cb.addEventListener('change', updateJiraSelectedCount);
    });

  } catch(e) {
    listEl.innerHTML = '<div class="text-center py-4"><i class="fas fa-exclamation-triangle fa-2x text-danger"></i><p class="text-danger mt-2">Request failed. Check Jira configuration.</p></div>';
  }
}

function updateJiraSelectedCount() {
  const count = document.querySelectorAll('.jira-checkbox:checked').length;
  document.getElementById('jiraSelectedCount').textContent = count;
  document.getElementById('jiraSaveSelected').disabled = count === 0;
}

document.getElementById('jiraSaveSelected').addEventListener('click', async function() {
  const selected = [];
  document.querySelectorAll('.jira-checkbox:checked').forEach(function(cb) {
    selected.push(cb.value);
  });
  if (!selected.length) {
    alert('Please select at least one task.');
    return;
  }

  this.disabled = true;
  this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Importing...';

  try {
    const r = await pfFetch('<?= Url::to(['task/jira-save-selected']) ?>', 'POST', { keys: selected });
    if (r.success) {
      let msg = 'Imported ' + r.imported + ' tasks from Jira.';
      if (r.skipped > 0) msg += '\nSkipped ' + r.skipped + ' already synced.';
      if (r.errors && r.errors.length > 0) msg += '\nErrors:\n' + r.errors.join('\n');
      alert(msg);
      bootstrap.Modal.getInstance(document.getElementById('jiraTaskModal')).hide();
      location.reload();
    } else {
      alert('Error: ' + (r.error || 'Unknown error'));
    }
  } catch(e) {
    alert('Request failed.');
  }

  this.disabled = false;
  this.innerHTML = '<i class="fas fa-download me-1"></i>Import Selected';
});

async function jiraPush(id) {
  if (!confirm('Push this task to Jira?')) return;
  try {
    const r = await pfFetch('<?= Url::to(['task/jira-push']) ?>', 'POST', {id: id});
    if (r.success) {
      alert('Task pushed to Jira as ' + r.issue_key);
      location.reload();
    } else {
      alert('Error: ' + r.error);
    }
  } catch(e) { alert('Request failed.'); }
}

async function jiraUpdate(id) {
  if (!confirm('Sync this task to update the linked Jira issue?')) return;
  try {
    const r = await pfFetch('<?= Url::to(['task/jira-update']) ?>', 'POST', {id: id});
    if (r.success) {
      alert('Jira issue updated.');
    } else {
      alert('Error: ' + r.error);
    }
  } catch(e) { alert('Request failed.'); }
}

async function jiraSyncAll() {
  if (!confirm('Sync all linked tasks to Jira? This will update all issues with current ProFlow data.')) return;
  try {
    const r = await pfFetch('<?= Url::to(['task/jira-sync-all']) ?>', 'POST');
    if (r.success) {
      alert('Synced ' + r.synced + ' tasks to Jira.' + (r.errors.length ? '\nErrors: ' + r.errors.join('; ') : ''));
      location.reload();
    } else {
      alert('Error: ' + r.error);
    }
  } catch(e) { alert('Request failed.'); }
}
</script>
