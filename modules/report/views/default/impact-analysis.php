<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Impact Analysis';
$this->params['breadcrumbs'] = [['label' => 'Report'], ['label' => 'Impact Analysis']];

$severityColors = ['blocker'=>'danger','critical'=>'danger','major'=>'warning','minor'=>'info','trivial'=>'secondary'];
$statusColors = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','active'=>'primary','deprecated'=>'light','open'=>'secondary','in_progress'=>'primary','fixed'=>'success','verified'=>'info','closed'=>'success','rejected'=>'danger','deferred'=>'light','code_review'=>'warning','testing'=>'info','completed'=>'success'];
$traceLinkIcons = ['depends_on'=>'fa-arrow-right','related_to'=>'fa-link','conflicts_with'=>'fa-times-circle','implements'=>'fa-check-circle','derived_from'=>'fa-sitemap'];
$traceLinkColors = ['depends_on'=>'warning','related_to'=>'info','conflicts_with'=>'danger','implements'=>'success','derived_from'=>'primary'];
$devStatusColors = ['open'=>'secondary','in_progress'=>'primary','code_review'=>'warning','testing'=>'info','completed'=>'success','rejected'=>'danger'];
$defStatusColors = ['open'=>'secondary','in_progress'=>'primary','fixed'=>'success','verified'=>'info','closed'=>'success','rejected'=>'danger','deferred'=>'light'];
?>
<div class="report-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Impact Analysis</h4>
      <p class="page-subtitle">Analyze the impact of requirement changes across the project lifecycle</p>
    </div>
  </div>

  <div class="pf-card mb-4">
    <div class="pf-card-body">
      <form method="get" class="row g-3 align-items-end">
        <div class="col-md-6">
          <label class="pf-label">Select Requirement</label>
          <select name="req_id" class="pf-select" onchange="this.form.submit()">
            <option value="">-- Choose a requirement --</option>
            <?php foreach ($requirements as $r): ?>
            <option value="<?= $r->id ?>" <?= $reqId == $r->id ? 'selected' : '' ?>>
              <?= Html::encode($r->req_id) ?> &mdash; <?= Html::encode(substr($r->title, 0, 80)) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($reqId): ?>
        <div class="col-md-3">
          <div style="font-size:12px;color:var(--text-muted)">
            <i class="fas fa-file-alt me-1"></i> <?= count($impact['designs']) ?> designs &middot;
            <i class="fas fa-code me-1"></i> <?= count($impact['devTasks']) ?> tasks &middot;
            <i class="fas fa-vial me-1"></i> <?= count($impact['testCases']) ?> tests &middot;
            <i class="fas fa-bug me-1"></i> <?= count($impact['defects']) ?> defects
          </div>
        </div>
        <div class="col-md-3 text-end">
          <a href="<?= Url::to(['/report/default/impact-analysis']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">
            <i class="fas fa-times"></i> Clear
          </a>
        </div>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <?php if ($impact): ?>
  <!-- Requirement Details -->
  <div class="pf-card mb-3">
    <div class="pf-card-header">
      <span><i class="fas fa-file-alt me-1" style="color:var(--pf-primary)"></i> Requirement: <?= Html::encode($impact['req']->req_id) ?></span>
      <div>
        <?= $impact['req']->getStatusBadge() ?>
      </div>
    </div>
    <div class="pf-card-body">
      <div class="row g-3">
        <div class="col-md-8">
          <h5 style="font-size:15px;font-weight:600;margin-bottom:8px"><?= Html::encode($impact['req']->title) ?></h5>
          <p style="font-size:13px;color:var(--text-muted)"><?= nl2br(Html::encode($impact['req']->description ?: 'No description')) ?></p>
          <?php if ($impact['req']->acceptance_criteria): ?>
          <div style="margin-top:12px">
            <strong style="font-size:12px">Acceptance Criteria:</strong>
            <p style="font-size:12px;color:var(--text-muted);margin-top:4px"><?= nl2br(Html::encode($impact['req']->acceptance_criteria)) ?></p>
          </div>
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <div style="background:var(--bg-main);border-radius:var(--radius-sm);padding:12px 16px">
            <div class="d-flex justify-content-between mb-1" style="font-size:12px">
              <span style="color:var(--text-muted)">Type</span>
              <span class="fw-600"><?= ucwords(str_replace('_', ' ', $impact['req']->req_type)) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-1" style="font-size:12px">
              <span style="color:var(--text-muted)">Priority</span>
              <span><?= $impact['req']->priority ? '<span class="badge bg-' . ($impact['req']->priority === 'critical' ? 'danger' : ($impact['req']->priority === 'high' ? 'warning' : ($impact['req']->priority === 'medium' ? 'info' : 'success'))) . '">' . ucfirst($impact['req']->priority) . '</span>' : '-' ?></span>
            </div>
            <div class="d-flex justify-content-between mb-1" style="font-size:12px">
              <span style="color:var(--text-muted)">Risk</span>
              <span class="fw-600"><?= ucfirst($impact['req']->risk_level ?: 'N/A') ?></span>
            </div>
            <div class="d-flex justify-content-between mb-1" style="font-size:12px">
              <span style="color:var(--text-muted)">Complexity</span>
              <span class="fw-600"><?= ucfirst($impact['req']->complexity ?: 'N/A') ?></span>
            </div>
            <div class="d-flex justify-content-between" style="font-size:12px">
              <span style="color:var(--text-muted)">Estimation</span>
              <span class="fw-600"><?= $impact['req']->estimation ? $impact['req']->estimation . ' hrs' : 'N/A' ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <!-- Designs -->
    <div class="col-md-6">
      <div class="pf-card h-100">
        <div class="pf-card-header">
          <span><i class="fas fa-paint-brush me-1" style="color:var(--pf-primary)"></i> Designs</span>
          <span class="badge bg-primary"><?= count($impact['designs']) ?></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (!empty($impact['designs'])): ?>
          <table class="pf-table">
            <thead>
              <tr><th>Design ID</th><th>Page Name</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($impact['designs'] as $d): ?>
              <tr>
                <td style="font-weight:600"><?= Html::encode($d['design_id'] ?: 'D-' . $d['id']) ?></td>
                <td><?= Html::encode($d['page_name']) ?></td>
                <td><span class="badge bg-<?= $statusColors[$d['status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $d['status'])) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state" style="padding:20px">
            <i class="fas fa-paint-brush" style="font-size:24px"></i>
            <p style="font-size:12px">No designs linked.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Dev Tasks -->
    <div class="col-md-6">
      <div class="pf-card h-100">
        <div class="pf-card-header">
          <span><i class="fas fa-code me-1" style="color:var(--pf-warning)"></i> Development Tasks</span>
          <span class="badge bg-warning"><?= count($impact['devTasks']) ?></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (!empty($impact['devTasks'])): ?>
          <table class="pf-table">
            <thead>
              <tr><th>Dev ID</th><th>Title</th><th>Assigned To</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($impact['devTasks'] as $dt): ?>
              <tr>
                <td style="font-weight:600"><?= Html::encode($dt['dev_id'] ?: 'DEV-' . $dt['id']) ?></td>
                <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode($dt['title']) ?></td>
                <td><?= $dt['full_name'] ? Html::encode($dt['full_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                <td><span class="badge bg-<?= $devStatusColors[$dt['status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $dt['status'])) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state" style="padding:20px">
            <i class="fas fa-code" style="font-size:24px"></i>
            <p style="font-size:12px">No dev tasks linked.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Test Cases -->
    <div class="col-md-6">
      <div class="pf-card h-100">
        <div class="pf-card-header">
          <span><i class="fas fa-vial me-1" style="color:var(--pf-success)"></i> Test Cases</span>
          <span class="badge bg-success"><?= count($impact['testCases']) ?></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (!empty($impact['testCases'])): ?>
          <table class="pf-table">
            <thead>
              <tr><th>TC ID</th><th>Title</th><th>Type</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($impact['testCases'] as $tc): ?>
              <tr>
                <td style="font-weight:600"><?= Html::encode($tc['tc_id'] ?: 'TC-' . $tc['id']) ?></td>
                <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode($tc['title']) ?></td>
                <td><span class="badge bg-info" style="font-size:10px"><?= ucfirst($tc['tc_type']) ?></span></td>
                <td><span class="badge bg-<?= $statusColors[$tc['status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $tc['status'])) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state" style="padding:20px">
            <i class="fas fa-vial" style="font-size:24px"></i>
            <p style="font-size:12px">No test cases linked.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Defects -->
    <div class="col-md-6">
      <div class="pf-card h-100">
        <div class="pf-card-header">
          <span><i class="fas fa-bug me-1" style="color:var(--pf-danger)"></i> Defects</span>
          <span class="badge bg-danger"><?= count($impact['defects']) ?></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (!empty($impact['defects'])): ?>
          <table class="pf-table">
            <thead>
              <tr><th>Defect ID</th><th>Title</th><th>Severity</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($impact['defects'] as $d): ?>
              <tr>
                <td style="font-weight:600"><?= Html::encode($d['defect_id'] ?: 'DEF-' . $d['id']) ?></td>
                <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode($d['title']) ?></td>
                <td><span class="badge bg-<?= $severityColors[$d['severity']] ?? 'secondary' ?>"><?= ucfirst($d['severity']) ?></span></td>
                <td><span class="badge bg-<?= $defStatusColors[$d['status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $d['status'])) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state" style="padding:20px">
            <i class="fas fa-bug" style="font-size:24px"></i>
            <p style="font-size:12px">No defects reported.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Requirement Traceability Links -->
    <div class="col-12">
      <div class="pf-card">
        <div class="pf-card-header">
          <span><i class="fas fa-project-diagram me-1" style="color:var(--pf-info)"></i> Requirement Traceability</span>
          <span class="badge bg-info"><?= count($impact['traces']) ?> links</span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (!empty($impact['traces'])): ?>
          <table class="pf-table">
            <thead>
              <tr><th>Source</th><th>Link Type</th><th>Target</th><th>Notes</th></tr>
            </thead>
            <tbody>
              <?php foreach ($impact['traces'] as $t): ?>
              <tr>
                <td>
                  <div style="font-weight:600;font-size:12px"><?= Html::encode($t['src_id']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode($t['src_title']) ?></div>
                </td>
                <td>
                  <span class="badge bg-<?= $traceLinkColors[$t['link_type']] ?? 'secondary' ?>" style="font-size:10px">
                    <i class="fas <?= $traceLinkIcons[$t['link_type']] ?? 'fa-link' ?> me-1"></i>
                    <?= ucwords(str_replace('_', ' ', $t['link_type'])) ?>
                  </span>
                </td>
                <td>
                  <div style="font-weight:600;font-size:12px"><?= Html::encode($t['tgt_id']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= Html::encode($t['tgt_title']) ?></div>
                </td>
                <td style="font-size:12px;color:var(--text-muted)"><?= Html::encode($t['notes'] ?: '-') ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state" style="padding:20px">
            <i class="fas fa-project-diagram" style="font-size:24px"></i>
            <p style="font-size:12px">No traceability links defined for this requirement.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php elseif (!$reqId): ?>
  <div class="pf-card">
    <div class="empty-state" style="padding:48px">
      <i class="fas fa-project-diagram" style="font-size:56px;opacity:0.2"></i>
      <p style="font-size:14px;margin-top:12px">Select a requirement above to analyze its impact across designs, development, testing, and defects.</p>
    </div>
  </div>
  <?php endif; ?>
</div>
