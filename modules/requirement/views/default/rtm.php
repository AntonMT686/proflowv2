<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Traceability Matrix';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'RTM']];

$severityMap = ['blocker'=>'danger','critical'=>'danger','major'=>'warning','minor'=>'info','trivial'=>'secondary'];
$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];

// Build stats
$totalReqs = count($rtm);
$mappedDesign = 0; $mappedDev = 0; $mappedTC = 0; $mappedDefect = 0;
$designReqs = []; $devReqs = []; $tcReqs = []; $defectReqs = [];
foreach ($rtm as $r) {
  if ($r['design_id']) { $mappedDesign++; $designReqs[$r['req_id']] = true; }
  if ($r['dev_id']) { $mappedDev++; $devReqs[$r['req_id']] = true; }
  if ($r['tc_id']) { $mappedTC++; $tcReqs[$r['req_id']] = true; }
  if ($r['defect_id']) { $mappedDefect++; $defectReqs[$r['req_id']] = true; }
}
$reqWithDesign = count($designReqs);
$reqWithDev = count($devReqs);
$reqWithTC = count($tcReqs);
$reqWithDefect = count($defectReqs);
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Traceability Matrix</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <button class="btn-pf btn-pf-secondary" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
      <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="stats-grid mb-3">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-file-alt"></i></div>
      <div>
        <div class="stat-value"><?= $totalReqs ?></div>
        <div class="stat-label">Total Requirements</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange"><i class="fas fa-paint-brush"></i></div>
      <div>
        <div class="stat-value"><?= $reqWithDesign ?></div>
        <div class="stat-label">With Design</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-code"></i></div>
      <div>
        <div class="stat-value"><?= $reqWithDev ?></div>
        <div class="stat-label">With Dev Tasks</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon purple"><i class="fas fa-vial"></i></div>
      <div>
        <div class="stat-value"><?= $reqWithTC ?></div>
        <div class="stat-label">With Test Cases</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon red"><i class="fas fa-bug"></i></div>
      <div>
        <div class="stat-value"><?= $reqWithDefect ?></div>
        <div class="stat-label">With Defects</div>
      </div>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-header">
      <span>Requirement Traceability Matrix</span>
    </div>
    <div class="pf-card-body p-0" style="overflow-x:auto">
      <?php if (empty($rtm)): ?>
      <div class="empty-state" style="padding:32px">
        <i class="fas fa-table"></i>
        <p>No requirements found. Tag requirements from documents to populate the RTM.</p>
      </div>
      <?php else: ?>
      <table class="pf-table rtm-table" style="min-width:900px">
        <thead>
          <tr>
            <th style="width:80px">Req ID</th>
            <th style="min-width:180px">Title</th>
            <th style="width:70px">Type</th>
            <th style="width:80px">Status</th>
            <th style="width:60px;text-align:center" title="Display Design">Design</th>
            <th style="width:60px;text-align:center" title="Dev Tasks">Dev</th>
            <th style="width:60px;text-align:center" title="Test Cases">TC</th>
            <th style="width:60px;text-align:center" title="Defects">Defect</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rtm as $row): ?>
          <tr>
            <td class="req-cell"><?= Html::encode($row['req_id']) ?></td>
            <td style="font-size:12px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode($row['req_title']) ?></td>
            <td style="font-size:11px"><?= Html::encode(ucfirst(str_replace('_', ' ', $row['req_type'] ?: '-'))) ?></td>
            <td><span class="badge bg-<?= $statusMap[$row['req_status']] ?? 'secondary' ?>" style="font-size:10px"><?= Html::encode(ucwords(str_replace('_', ' ', $row['req_status'] ?: '-'))) ?></span></td>
            <td class="<?= $row['design_id'] ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>" style="text-align:center;font-size:11px">
              <?php if ($row['design_id']): ?>
              <span title="<?= Html::encode($row['design_title']) ?>"><i class="fas fa-check-circle" style="color:var(--pf-success)"></i></span>
              <?php else: ?>
              <span style="color:var(--text-muted)">-</span>
              <?php endif; ?>
            </td>
            <td class="<?= $row['dev_id'] ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>" style="text-align:center;font-size:11px">
              <?php if ($row['dev_id']): ?>
              <span title="<?= Html::encode($row['dev_title']) ?> (<?= ucwords(str_replace('_', ' ', $row['dev_status'] ?: '')) ?>)"><i class="fas fa-check-circle" style="color:var(--pf-success)"></i></span>
              <?php else: ?>
              <span style="color:var(--text-muted)">-</span>
              <?php endif; ?>
            </td>
            <td class="<?= $row['tc_id'] ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>" style="text-align:center;font-size:11px">
              <?php if ($row['tc_id']): ?>
              <span title="<?= Html::encode($row['tc_title']) ?> (<?= ucwords(str_replace('_', ' ', $row['tc_status'] ?: '')) ?>)"><i class="fas fa-check-circle" style="color:var(--pf-success)"></i></span>
              <?php else: ?>
              <span style="color:var(--text-muted)">-</span>
              <?php endif; ?>
            </td>
            <td class="<?= $row['defect_id'] ? 'rtm-cell-mapped' : 'rtm-cell-empty' ?>" style="text-align:center;font-size:11px">
              <?php if ($row['defect_id']): ?>
              <span title="<?= Html::encode($row['defect_title']) ?> (<?= Html::encode(ucfirst($row['severity'] ?: '')) ?>)"><i class="fas fa-check-circle" style="color:var(--pf-danger)"></i></span>
              <?php else: ?>
              <span style="color:var(--text-muted)">-</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
@media print {
  .sidebar, .topbar, .page-header .btn-pf, .stats-grid { display: none !important; }
  .main-wrapper { margin-left: 0 !important; }
  .page-content { padding: 0 !important; }
  .pf-card { box-shadow: none !important; border: 1px solid #ddd !important; }
  .rtm-table th, .rtm-table td { font-size: 9px !important; padding: 4px 6px !important; }
}
</style>
