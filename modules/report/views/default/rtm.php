<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Requirements Traceability Matrix';
$this->params['breadcrumbs'] = [['label' => 'Report'], ['label' => 'RTM']];
$typeIcons = ['functional'=>'fa-code','non_functional'=>'fa-shield-alt','business'=>'fa-briefcase','technical'=>'fa-cogs','user_story'=>'fa-user'];
$typeColors = ['functional'=>'primary','non_functional'=>'info','business'=>'success','technical'=>'warning','user_story'=>'purple'];
?>
<div class="report-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Requirements Traceability Matrix</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <?= count($matrix) ?> requirements</p>
    </div>
    <button class="btn-pf btn-pf-secondary btn-pf-sm" onclick="window.print()">
      <i class="fas fa-print"></i> Print
    </button>
  </div>

  <div class="pf-card">
    <div class="pf-card-body p-0">
      <?php if (!empty($matrix)): ?>
      <div class="table-responsive">
        <table class="pf-table rtm-table" style="min-width:900px">
          <thead>
            <tr>
              <th style="width:100px">Req ID</th>
              <th>Title</th>
              <th style="width:70px">Type</th>
              <th style="width:70px">Priority</th>
              <th style="width:100px">Design</th>
              <th style="width:100px">Development</th>
              <th style="width:100px">Test Cases</th>
              <th style="width:100px">Defects</th>
              <th style="width:80px">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($matrix as $r):
              $designCount = $r['design_ids'] ? count(explode(', ', $r['design_ids'])) : 0;
              $devCount = $r['dev_ids'] ? count(explode(', ', $r['dev_ids'])) : 0;
              $tcCount = $r['tc_ids'] ? count(explode(', ', $r['tc_ids'])) : 0;
              $defectCount = $r['defect_ids'] ? count(explode(', ', $r['defect_ids'])) : 0;
            ?>
            <tr>
              <td class="req-cell"><?= Html::encode($r['req_id']) ?></td>
              <td>
                <div style="font-size:12px;font-weight:500;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= Html::encode($r['req_title']) ?>">
                  <?= Html::encode($r['req_title']) ?>
                </div>
              </td>
              <td>
                <span class="badge bg-<?= $typeColors[$r['req_type']] ?? 'secondary' ?>" style="font-size:10px">
                  <i class="fas <?= $typeIcons[$r['req_type']] ?? 'fa-file-alt' ?> me-1"></i><?= ucwords(str_replace('_', ' ', $r['req_type'])) ?>
                </span>
              </td>
              <td><?= $r['priority'] ? '<span class="badge bg-' . ($r['priority'] === 'critical' ? 'danger' : ($r['priority'] === 'high' ? 'warning' : ($r['priority'] === 'medium' ? 'info' : 'success'))) . '">' . ucfirst($r['priority']) . '</span>' : '-' ?></td>
              <td class="<?= $designCount > 0 ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>">
                <?php if ($designCount > 0): ?>
                <span style="font-weight:600;font-size:12px"><?= $designCount ?></span>
                <div style="font-size:10px;color:var(--text-muted)"><?= Html::encode($r['design_ids']) ?></div>
                <?php else: ?>
                <span style="font-size:11px">Not mapped</span>
                <?php endif; ?>
              </td>
              <td class="<?= $devCount > 0 ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>">
                <?php if ($devCount > 0): ?>
                <span style="font-weight:600;font-size:12px"><?= $devCount ?></span>
                <div style="font-size:10px;color:var(--text-muted)"><?= Html::encode($r['dev_ids']) ?></div>
                <?php else: ?>
                <span style="font-size:11px">Not mapped</span>
                <?php endif; ?>
              </td>
              <td class="<?= $tcCount > 0 ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>">
                <?php if ($tcCount > 0): ?>
                <span style="font-weight:600;font-size:12px"><?= $tcCount ?></span>
                <div style="font-size:10px;color:var(--text-muted)"><?= Html::encode($r['tc_ids']) ?></div>
                <?php else: ?>
                <span style="font-size:11px">Not mapped</span>
                <?php endif; ?>
              </td>
              <td class="<?= $defectCount > 0 ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>">
                <?php if ($defectCount > 0): ?>
                <span style="font-weight:600;font-size:12px"><?= $defectCount ?></span>
                <div style="font-size:10px;color:var(--text-muted)"><?= Html::encode($r['defect_ids']) ?></div>
                <?php else: ?>
                <span style="font-size:11px">None</span>
                <?php endif; ?>
              </td>
              <td>
                <?php
                $statusColors = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
                $sc = $statusColors[$r['req_status']] ?? 'secondary';
                ?>
                <span class="badge bg-<?= $sc ?>" style="font-size:10px"><?= ucwords(str_replace('_', ' ', $r['req_status'])) ?></span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-table"></i>
        <p>No requirements found for this project.</p>
        <a href="<?= Url::to(['/requirement/default/index']) ?>" class="btn-pf btn-pf-primary mt-3">
          <i class="fas fa-plus"></i> Add Requirements
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
