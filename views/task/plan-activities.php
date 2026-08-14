<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Project Plan';
$this->params['breadcrumbs'] = [['label' => 'Plan Activities']];

$statusBadges = ['not_started'=>'secondary','in_progress'=>'primary','completed'=>'success','on_hold'=>'warning','cancelled'=>'danger'];
$allMembers = $members;
$phaseColors = [];
foreach ($phases as $p) { $phaseColors[$p->id] = $p->color ?: '#6c757d'; }
?>
<div class="plan-activities">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Project Plan</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= count($plans) ?> plan(s)</p>
    </div>
    <button class="btn-pf btn-pf-primary" data-bs-toggle="modal" data-bs-target="#createPlanModal">
      <i class="fas fa-plus"></i> New Plan
    </button>
  </div>

  <?php if (empty($plans)): ?>
  <div class="pf-card">
    <div class="empty-state">
      <i class="fas fa-project-diagram"></i>
      <p>No plans created yet. Create your first project plan to get started.</p>
    </div>
  </div>
  <?php else: ?>
    <?php foreach ($plans as $plan):
      $planActivities = $plan->activities ?: [];
      $totalHrs = 0; $completedHrs = 0;
      foreach ($planActivities as $a) { $totalHrs += $a->estimated_hours; if ($a->status === 'completed') $completedHrs += $a->estimated_hours; }
      $planProgress = $totalHrs > 0 ? round(($completedHrs / $totalHrs) * 100) : 0;
    ?>
    <div class="pf-card mb-3">
      <div class="pf-card-header">
        <div class="d-flex align-items-center gap-3">
          <span class="fw-600"><?= Html::encode($plan->name) ?></span>
          <span class="badge bg-<?= $plan->status === 'active' ? 'success' : ($plan->status === 'archived' ? 'secondary' : 'warning') ?>"><?= ucfirst($plan->status) ?></span>
          <small style="color:var(--text-muted)">v<?= Html::encode($plan->version ?: '1.0') ?></small>
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="d-flex align-items-center gap-2" style="font-size:12px;color:var(--text-muted)">
            <i class="fas fa-clock"></i> <?= $totalHrs ?> hrs
            <i class="fas fa-tasks ms-2"></i> <?= count($planActivities) ?> activities
          </div>
          <div class="pf-progress" style="width:80px"><div class="pf-progress-bar <?= $planProgress >= 100 ? 'success' : '' ?>" style="width:<?= $planProgress ?>%"></div></div>
          <span style="font-size:11px;font-weight:600"><?= $planProgress ?>%</span>
          <button class="btn-pf btn-pf-primary btn-pf-sm add-activity-btn" data-plan="<?= $plan->id ?>" data-plan-name="<?= Html::encode($plan->name) ?>">
            <i class="fas fa-plus"></i> Activity
          </button>
          <div class="btn-group">
            <button class="btn-pf btn-pf-secondary btn-pf-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fas fa-download"></i> Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width:140px;font-size:13px">
              <li><a class="dropdown-item" href="<?= Url::to(['task/export-plan', 'id' => $plan->id]) ?>"><i class="fas fa-file-csv me-2" style="color:var(--pf-success)"></i>CSV</a></li>
              <li><a class="dropdown-item" href="<?= Url::to(['task/export-plan-xml', 'id' => $plan->id]) ?>"><i class="fas fa-file-code me-2" style="color:var(--pf-primary)"></i>MS Project XML</a></li>
            </ul>
          </div>
          <button class="btn-pf btn-pf-secondary btn-pf-sm import-plan-btn" data-plan="<?= $plan->id ?>" data-plan-name="<?= Html::encode($plan->name) ?>" title="Import">
            <i class="fas fa-upload"></i>
          </button>
          <?php if ($plan->mpp_file_path): ?>
          <a href="<?= Yii::getAlias('@web') . '/' . $plan->mpp_file_path ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="Download MPP" download>
            <i class="fas fa-file" style="color:var(--pf-info)"></i>
          </a>
          <?php endif; ?>
          <a href="<?= Url::to(['task/delete-plan', 'id' => $plan->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="Delete Plan" data-confirm="Delete this plan and all its activities?">
            <i class="fas fa-trash" style="color:var(--pf-danger)"></i>
          </a>
        </div>
      </div>
      <div class="pf-card-body p-0">
        <?php if (!empty($planActivities)): ?>
        <div class="table-responsive">
          <table class="pf-table">
            <thead>
              <tr>
                <th style="width:40px">#</th>
                <th>Activity</th>
                <th style="width:100px">Phase</th>
                <th style="width:120px">Assignee</th>
                <th style="width:90px">Start</th>
                <th style="width:90px">End</th>
                <th style="width:70px">Hours</th>
                <th style="width:90px">Status</th>
                <th style="width:100px">Progress</th>
                <th style="width:60px">Tasks</th>
                <th style="width:60px"></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($planActivities as $i => $a): ?>
              <tr>
                <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
                <td>
                  <div style="font-weight:500;font-size:13px"><?= Html::encode($a->title) ?></div>
                  <?php if ($a->description): ?>
                  <div style="font-size:11px;color:var(--text-muted);max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode($a->description) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?= $phaseColors[$a->phase_id] ?? '#6c757d' ?>;margin-right:4px"></span>
                  <?= $a->phase ? Html::encode($a->phase->name) : '-' ?>
                </td>
                <td style="font-size:12px"><?= $a->assignedTo ? Html::encode($a->assignedTo->full_name) : '<span class="text-muted">Unassigned</span>' ?></td>
                <td style="font-size:12px"><?= $a->start_date ? Yii::$app->formatter->asDate($a->start_date) : '-' ?></td>
                <td style="font-size:12px"><?= $a->end_date ? Yii::$app->formatter->asDate($a->end_date) : '-' ?></td>
                <td style="font-size:12px"><?= $a->estimated_hours ?></td>
                <td><span class="badge bg-<?= $statusBadges[$a->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $a->status)) ?></span></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="pf-progress" style="width:50px"><div class="pf-progress-bar <?= $a->progress >= 100 ? 'success' : '' ?>" style="width:<?= $a->progress ?>%"></div></div>
                    <span style="font-size:10px"><?= $a->progress ?>%</span>
                  </div>
                </td>
                <td>
                  <?php $taskCount = $a->tasks ? count($a->tasks) : 0; ?>
                  <?php if ($taskCount > 0): ?>
                  <a href="<?= Url::to(['task/index', 'TaskSearch' => ['plan_activity_id' => $a->id]]) ?>" class="text-decoration-none" style="font-size:12px">
                    <span class="badge bg-info"><?= $taskCount ?> task<?= $taskCount > 1 ? 's' : '' ?></span>
                  </a>
                  <?php else: ?>
                  <span style="font-size:11px;color:var(--text-muted)">0</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= Url::to(['task/create', 'plan_activity_id' => $a->id]) ?>" class="btn-pf btn-pf-sm btn-pf-primary" title="Create Task from Activity">
                      <i class="fas fa-plus"></i>
                    </a>
                    <button class="btn-pf btn-pf-secondary btn-pf-sm edit-activity-btn" title="Edit"
                      data-id="<?= $a->id ?>"
                      data-plan="<?= $a->plan_id ?>"
                      data-title="<?= Html::encode($a->title) ?>"
                      data-desc="<?= Html::encode($a->description) ?>"
                      data-phase="<?= $a->phase_id ?>"
                      data-assignee="<?= $a->assigned_to ?>"
                      data-start="<?= $a->start_date ?>"
                      data-end="<?= $a->end_date ?>"
                      data-hours="<?= $a->estimated_hours ?>"
                      data-priority="<?= $a->priority ?>"
                      data-status="<?= $a->status ?>"
                      data-progress="<?= $a->progress ?>">
                      <i class="fas fa-edit"></i>
                    </button>
                    <a href="<?= Url::to(['task/delete-activity', 'id' => $a->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="Delete" data-confirm="Delete this activity?">
                      <i class="fas fa-times" style="color:var(--pf-danger)"></i>
                    </a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
        <div class="empty-state" style="padding:20px">
          <i class="fas fa-list" style="font-size:28px"></i>
          <p style="font-size:12px">No activities in this plan. Click "Activity" to add one.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Analysis Section -->
  <?php if (!empty($plans)): ?>
  <div class="pf-card mt-3">
    <div class="pf-card-header">
      <span><i class="fas fa-chart-pie me-1"></i> Plan Analysis</span>
    </div>
    <div class="pf-card-body">
      <div class="row g-3">
        <!-- Phase Distribution -->
        <div class="col-md-4">
          <div class="fw-600 mb-2" style="font-size:13px">Phase Distribution</div>
          <?php
          $phaseData = [];
          foreach ($plans as $plan) {
            foreach ($plan->activities as $a) {
              $pn = $a->phase ? $a->phase->name : 'Unknown';
              if (!isset($phaseData[$pn])) $phaseData[$pn] = ['count' => 0, 'hours' => 0, 'color' => $phaseColors[$a->phase_id] ?? '#6c757d'];
              $phaseData[$pn]['count']++;
              $phaseData[$pn]['hours'] += $a->estimated_hours;
            }
          }
          $totalCount = array_sum(array_column($phaseData, 'count'));
          $totalHours = array_sum(array_column($phaseData, 'hours'));
          ?>
          <?php foreach ($phaseData as $pn => $pd): ?>
          <div class="mb-2">
            <div class="d-flex justify-content-between" style="font-size:12px">
              <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?= $pd['color'] ?>;margin-right:6px"></span><?= Html::encode($pn) ?></span>
              <span><?= $pd['count'] ?> act / <?= $pd['hours'] ?> hrs</span>
            </div>
            <div class="pf-progress mt-1">
              <div class="pf-progress-bar" style="width:<?= $totalCount > 0 ? round(($pd['count'] / $totalCount) * 100) : 0 ?>%;background:<?= $pd['color'] ?>"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Resource Workload -->
        <div class="col-md-4">
          <div class="fw-600 mb-2" style="font-size:13px">Resource Workload</div>
          <?php
          $resourceData = [];
          foreach ($plans as $plan) {
            foreach ($plan->activities as $a) {
              if (!$a->assignedTo) continue;
              $name = $a->assignedTo->full_name;
              if (!isset($resourceData[$name])) $resourceData[$name] = ['hours' => 0, 'count' => 0];
              $resourceData[$name]['hours'] += $a->estimated_hours;
              $resourceData[$name]['count']++;
            }
          }
          $maxHours = max(array_column($resourceData, 'hours')) ?: 1;
          ?>
          <?php if (!empty($resourceData)): ?>
          <?php foreach ($resourceData as $name => $rd): ?>
          <div class="mb-2">
            <div class="d-flex justify-content-between" style="font-size:12px">
              <span><?= Html::encode($name) ?></span>
              <span><?= $rd['hours'] ?> hrs (<?= $rd['count'] ?> tasks)</span>
            </div>
            <div class="pf-progress mt-1">
              <div class="pf-progress-bar" style="width:<?= round(($rd['hours'] / $maxHours) * 100) ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php else: ?>
          <p style="font-size:12px;color:var(--text-muted)">No assigned resources.</p>
          <?php endif; ?>
        </div>

        <!-- Timeline Overview -->
        <div class="col-md-4">
          <div class="fw-600 mb-2" style="font-size:13px">Timeline Overview</div>
          <?php
          $allDates = [];
          foreach ($plans as $plan) {
            foreach ($plan->activities as $a) {
              if ($a->start_date) $allDates[] = $a->start_date;
              if ($a->end_date) $allDates[] = $a->end_date;
            }
          }
          $minDate = !empty($allDates) ? min($allDates) : date('Y-m-d');
          $maxDate = !empty($allDates) ? max($allDates) : date('Y-m-d');
          $dayCount = max(1, (strtotime($maxDate) - strtotime($minDate)) / 86400 + 1);
          ?>
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px">
            <?= Yii::$app->formatter->asDate($minDate) ?> &rarr; <?= Yii::$app->formatter->asDate($maxDate) ?>
            <br><span class="fw-600"><?= $dayCount ?> days</span> total span
          </div>
          <div style="font-size:12px;color:var(--text-muted)">
            <i class="fas fa-calendar-check me-1"></i>
            <?php
            $totalActivities = 0;
            foreach ($plans as $plan) $totalActivities += count($plan->activities);
            echo $totalActivities . ' activities across ' . count($plans) . ' plan(s)';
            ?>
          </div>
          <?php
          $completedAct = 0;
          foreach ($plans as $plan) {
            foreach ($plan->activities as $a) { if ($a->status === 'completed') $completedAct++; }
          }
          ?>
          <div class="mt-2">
            <div class="d-flex justify-content-between" style="font-size:12px">
              <span>Completion</span>
              <span><?= $totalActivities > 0 ? round(($completedAct / $totalActivities) * 100) : 0 ?>%</span>
            </div>
            <div class="pf-progress mt-1">
              <div class="pf-progress-bar success" style="width:<?= $totalActivities > 0 ? round(($completedAct / $totalActivities) * 100) : 0 ?>%"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Gantt Chart -->
  <?php
  $allActivities = [];
  foreach ($plans as $plan) {
    foreach ($plan->activities as $a) {
      if ($a->start_date && $a->end_date) {
        $allActivities[] = $a;
      }
    }
  }
  if (!empty($allActivities)):
    $ganttStart = min(array_map(function($a) { return $a->start_date; }, $allActivities));
    $ganttEnd   = max(array_map(function($a) { return $a->end_date; }, $allActivities));
    $dayTotal   = max(1, (strtotime($ganttEnd) - strtotime($ganttStart)) / 86400 + 1);
    $weekLabels = [];
    for ($d = 0; $d < $dayTotal; $d++) {
      $ts = strtotime($ganttStart . ' +' . $d . ' days');
      if (date('N', $ts) == 1) { $weekLabels[] = ['day' => $d, 'label' => date('M d', $ts)]; }
    }
  ?>
  <div class="pf-card mt-3">
    <div class="pf-card-header">
      <span><i class="fas fa-chart-bar me-1"></i> Gantt Chart</span>
      <span style="font-size:12px;color:var(--text-muted)"><?= $ganttStart ?> &rarr; <?= $ganttEnd ?> (<?= $dayTotal ?> days)</span>
    </div>
    <div class="pf-card-body" style="overflow-x:auto;padding:0">
      <div style="min-width:<?= max(600, $dayTotal * 24) ?>px;position:relative">
        <!-- Timeline header -->
        <div style="position:sticky;top:0;background:var(--card-bg);z-index:2;border-bottom:1px solid var(--card-border)">
          <div style="margin-left:200px;position:relative;height:24px">
            <?php foreach ($weekLabels as $wl): ?>
            <div style="position:absolute;left:<?= $wl['day'] / $dayTotal * 100 ?>%;font-size:10px;color:var(--text-muted);padding:4px 0 4px 4px;border-left:1px solid var(--card-border);white-space:nowrap"><?= $wl['label'] ?></div>
            <?php endforeach; ?>
          </div>
        </div>
        <!-- Activity rows -->
        <?php foreach ($allActivities as $a):
          $aStart  = strtotime($a->start_date);
          $aEnd    = strtotime($a->end_date);
          $aDays   = max(1, ($aEnd - $aStart) / 86400 + 1);
          $aOff    = ($aStart - strtotime($ganttStart)) / 86400;
          $color   = $phaseColors[$a->phase_id] ?? '#6c757d';
          $opacity = $a->status === 'completed' ? '0.5' : ($a->status === 'cancelled' ? '0.3' : '1');
        ?>
        <div class="d-flex align-items-center" style="min-height:32px;border-bottom:1px solid var(--card-border);font-size:12px">
          <div style="width:200px;flex-shrink:0;padding:2px 8px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= Html::encode($a->title) ?>">
            <?= Html::encode($a->title) ?>
          </div>
          <div style="flex:1;position:relative;height:30px">
            <div style="position:absolute;left:<?= $aOff / $dayTotal * 100 ?>%;width:<?= $aDays / $dayTotal * 100 ?>%;height:22px;top:4px;border-radius:4px;background:<?= $color ?>;opacity:<?= $opacity ?>;display:flex;align-items:center;padding:0 6px;overflow:hidden;min-width:2px;box-shadow:0 1px 3px rgba(0,0,0,0.12)"
                 title="<?= Html::encode($a->title) ?>: <?= $a->start_date ?> to <?= $a->end_date ?>">
              <?php if ($aDays > 3): ?>
              <span style="font-size:10px;color:#fff;white-space:nowrap;font-weight:500"><?= Html::encode($a->title) ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div>

<!-- Create Plan Modal -->
<div class="modal fade" id="createPlanModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Create New Plan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="<?= Url::to(['task/plan-activities']) ?>">
        <input type="hidden" name="_csrf" value="<?= Yii::$app->request->csrfToken ?>">
        <input type="hidden" name="ProjectPlan[project_id]" value="<?= $project->id ?>">
        <div class="modal-body">
          <div class="pf-form-group">
            <label class="pf-label">Plan Name</label>
            <input type="text" name="ProjectPlan[name]" class="pf-input" required placeholder="e.g. Sprint 1">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Description</label>
            <textarea name="ProjectPlan[description]" class="pf-textarea" rows="3" placeholder="Plan description"></textarea>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Version</label>
            <input type="text" name="ProjectPlan[version]" class="pf-input" value="1.0">
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Status</label>
            <select name="ProjectPlan[status]" class="pf-select">
              <option value="draft">Draft</option>
              <option value="active">Active</option>
              <option value="archived">Archived</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Create</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Add/Edit Activity Modal -->
<div class="modal fade" id="activityModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="activityModalTitle">Add Activity</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="<?= Url::to(['task/save-activity']) ?>">
        <input type="hidden" name="_csrf" value="<?= Yii::$app->request->csrfToken ?>">
        <input type="hidden" name="id" id="actId">
        <input type="hidden" name="plan_id" id="actPlanId">
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-12">
              <div class="pf-form-group">
                <label class="pf-label">Title</label>
                <input type="text" name="title" id="actTitle" class="pf-input" required>
              </div>
            </div>
            <div class="col-12">
              <div class="pf-form-group">
                <label class="pf-label">Description</label>
                <textarea name="description" id="actDesc" class="pf-textarea" rows="2"></textarea>
              </div>
            </div>
            <div class="col-md-6">
              <div class="pf-form-group">
                <label class="pf-label">Phase</label>
                <select name="phase_id" id="actPhase" class="pf-select">
                  <?php foreach ($phases as $ph): ?>
                  <option value="<?= $ph->id ?>" style="border-left:3px solid <?= $ph->color ?>"><?= Html::encode($ph->name) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="pf-form-group">
                <label class="pf-label">Assignee</label>
                <select name="assigned_to" id="actAssignee" class="pf-select">
                  <option value="">-- Select --</option>
                  <?php foreach ($allMembers as $m): ?>
                  <option value="<?= $m['id'] ?>"><?= Html::encode($m['full_name']) ?> (<?= Html::encode($m['role_label']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="pf-form-group">
                <label class="pf-label">Start Date</label>
                <input type="date" name="start_date" id="actStart" class="pf-input">
              </div>
            </div>
            <div class="col-md-4">
              <div class="pf-form-group">
                <label class="pf-label">End Date</label>
                <input type="date" name="end_date" id="actEnd" class="pf-input">
              </div>
            </div>
            <div class="col-md-4">
              <div class="pf-form-group">
                <label class="pf-label">Est. Hours</label>
                <input type="number" name="estimated_hours" id="actHours" class="pf-input" min="0" step="0.5" value="0">
              </div>
            </div>
            <div class="col-md-4">
              <div class="pf-form-group">
                <label class="pf-label">Priority</label>
                <select name="priority" id="actPriority" class="pf-select">
                  <option value="low">Low</option>
                  <option value="medium" selected>Medium</option>
                  <option value="high">High</option>
                  <option value="critical">Critical</option>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="pf-form-group">
                <label class="pf-label">Status</label>
                <select name="status" id="actStatus" class="pf-select">
                  <option value="not_started">Not Started</option>
                  <option value="in_progress">In Progress</option>
                  <option value="completed">Completed</option>
                  <option value="on_hold">On Hold</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="pf-form-group">
                <label class="pf-label">Progress %</label>
                <input type="number" name="progress" id="actProgress" class="pf-input" min="0" max="100" value="0">
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save Activity</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Import Activities</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="<?= Url::to(['task/import-plan']) ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= Yii::$app->request->csrfToken ?>">
        <input type="hidden" name="plan_id" id="importPlanId">
        <div class="modal-body">
          <div class="pf-form-group">
            <label class="pf-label">Plan</label>
            <p style="font-size:13px;font-weight:600" id="importPlanName"></p>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">File (.xml or .mpp)</label>
            <input type="file" name="import_file" class="pf-input" accept=".xml,.mpp,.mpt" required>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
              <strong>XML</strong>: Activities will be auto-created from MS Project XML export.<br>
              <strong>MPP</strong>: File is stored for reference (manual activity entry required).
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-upload"></i> Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$js = <<<'JS'
(function() {
    document.querySelectorAll('.import-plan-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('importPlanId').value = this.dataset.plan;
            document.getElementById('importPlanName').textContent = this.dataset.planName;
            new bootstrap.Modal(document.getElementById('importModal')).show();
        });
    });
    document.querySelectorAll('.add-activity-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('activityModalTitle').textContent = 'Add Activity to ' + this.dataset.planName;
            document.getElementById('actId').value = '';
            document.getElementById('actPlanId').value = this.dataset.plan;
            document.getElementById('actTitle').value = '';
            document.getElementById('actDesc').value = '';
            document.getElementById('actPhase').value = '';
            document.getElementById('actAssignee').value = '';
            document.getElementById('actStart').value = '';
            document.getElementById('actEnd').value = '';
            document.getElementById('actHours').value = '0';
            document.getElementById('actPriority').value = 'medium';
            document.getElementById('actStatus').value = 'not_started';
            document.getElementById('actProgress').value = '0';
            new bootstrap.Modal(document.getElementById('activityModal')).show();
        });
    });
    document.querySelectorAll('.edit-activity-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('activityModalTitle').textContent = 'Edit Activity';
            document.getElementById('actId').value = this.dataset.id;
            document.getElementById('actPlanId').value = this.dataset.plan;
            document.getElementById('actTitle').value = this.dataset.title;
            document.getElementById('actDesc').value = this.dataset.desc;
            document.getElementById('actPhase').value = this.dataset.phase;
            document.getElementById('actAssignee').value = this.dataset.assignee || '';
            document.getElementById('actStart').value = this.dataset.start;
            document.getElementById('actEnd').value = this.dataset.end;
            document.getElementById('actHours').value = this.dataset.hours || '0';
            document.getElementById('actPriority').value = this.dataset.priority || 'medium';
            document.getElementById('actStatus').value = this.dataset.status || 'not_started';
            document.getElementById('actProgress').value = this.dataset.progress || '0';
            new bootstrap.Modal(document.getElementById('activityModal')).show();
        });
    });
})();
JS;
$this->registerJs($js);
?>
