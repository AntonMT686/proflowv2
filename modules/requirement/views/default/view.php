<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Requirement Detail';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => Html::encode($req->req_id)]];

$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
$typeList = ['functional'=>'Functional','non_functional'=>'Non-Functional','business'=>'Business','technical'=>'Technical','user_story'=>'User Story'];
$devStatusMap = ['open'=>'secondary','in_progress'=>'primary','code_review'=>'warning','testing'=>'info','completed'=>'success','rejected'=>'danger'];
$tcStatusMap = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','active'=>'primary','deprecated'=>'light'];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0"><?= Html::encode($req->req_id) ?>: <?= Html::encode($req->title) ?></h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?php if (!$req->document || !$req->document->is_baselined): ?>
      <a href="<?= Url::to(['default/update', 'id' => $req->id]) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-edit"></i> Edit</a>
      <?php endif; ?>
      <a href="<?= Url::to(['default/analyze', 'id' => $req->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-search"></i> Analyze</a>
      <a href="<?= Url::to(['default/index']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header">
          <span>Requirement Information</span>
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-<?= $statusMap[$req->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $req->status)) ?></span>
            <span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$req->priority] ?? 'secondary' ?>"><?= ucfirst($req->priority) ?></span>
          </div>
        </div>
        <div class="pf-card-body">
          <div class="pf-form-group">
            <label class="pf-label">Description</label>
            <p style="font-size:13px;line-height:1.7"><?= Html::encode($req->description ?: 'No description provided.') ?></p>
          </div>

          <?php if ($req->acceptance_criteria): ?>
          <div class="pf-form-group">
            <label class="pf-label">Acceptance Criteria</label>
            <p style="font-size:13px;line-height:1.7"><?= Html::encode($req->acceptance_criteria) ?></p>
          </div>
          <?php endif; ?>

          <?php if ($req->rationale): ?>
          <div class="pf-form-group">
            <label class="pf-label">Rationale</label>
            <p style="font-size:13px;line-height:1.7"><?= Html::encode($req->rationale) ?></p>
          </div>
          <?php endif; ?>

          <div class="row g-2">
            <div class="col-4">
              <label class="pf-label">Type</label>
              <div style="font-size:13px"><?= $typeList[$req->req_type] ?? '-' ?></div>
            </div>
            <div class="col-4">
              <label class="pf-label">Category</label>
              <div style="font-size:13px"><?= Html::encode($req->category ?: '-') ?></div>
            </div>
            <div class="col-4">
              <label class="pf-label">Source</label>
              <div style="font-size:13px"><?= Html::encode($req->source ?: '-') ?></div>
            </div>
          </div>

          <hr style="border-color:var(--card-border);margin:16px 0">

          <div class="row g-2">
            <div class="col-4">
              <label class="pf-label">Risk Level</label>
              <div><span class="badge bg-<?= ['low'=>'success','medium'=>'warning','high'=>'danger'][$req->risk_level] ?? 'secondary' ?>"><?= ucfirst($req->risk_level ?: 'N/A') ?></span></div>
            </div>
            <div class="col-4">
              <label class="pf-label">Complexity</label>
              <div style="font-size:13px"><?= ucfirst($req->complexity ?: '-') ?></div>
            </div>
            <div class="col-4">
              <label class="pf-label">Estimation</label>
              <div style="font-size:13px"><?= $req->estimation ? $req->estimation . ' hrs' : '-' ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Traceability Links -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">
          <span>Traceability Links <span class="badge bg-info ms-1"><?= count($traces) ?></span></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($traces)): ?>
          <div class="empty-state" style="padding:24px">
            <i class="fas fa-link"></i>
            <p>No traceability links.</p>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="pf-table">
              <thead>
                <tr>
                  <th>From</th>
                  <th>Link Type</th>
                  <th>To</th>
                  <th>Notes</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($traces as $t): ?>
                <tr>
                  <td><a href="<?= Url::to(['default/view', 'id' => $t->source_req_id]) ?>" style="color:var(--pf-primary);text-decoration:none"><?= Html::encode($t->sourceReq ? $t->sourceReq->req_id : '-') ?></a></td>
                  <td><span class="badge bg-<?= ['depends_on'=>'danger','related_to'=>'info','conflicts_with'=>'warning','implements'=>'success','derived_from'=>'primary'][$t->link_type] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $t->link_type)) ?></span></td>
                  <td><a href="<?= Url::to(['default/view', 'id' => $t->target_req_id]) ?>" style="color:var(--pf-primary);text-decoration:none"><?= Html::encode($t->targetReq ? $t->targetReq->req_id : '-') ?></a></td>
                  <td style="font-size:12px;color:var(--text-muted)"><?= Html::encode($t->notes ?: '-') ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Dev Tasks -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">
          <span>Development Tasks <span class="badge bg-primary ms-1"><?= count($devTasks) ?></span></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($devTasks)): ?>
          <div class="empty-state" style="padding:24px">
            <i class="fas fa-code"></i>
            <p>No development tasks linked.</p>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="pf-table">
              <thead>
                <tr>
                  <th>Task</th>
                  <th style="width:110px">Assigned To</th>
                  <th style="width:100px">Status</th>
                  <th style="width:80px">Progress</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($devTasks as $dt): ?>
                <tr>
                  <td style="font-size:13px"><?= Html::encode($dt->title) ?></td>
                  <td style="font-size:12px"><?= $dt->assignedTo ? Html::encode($dt->assignedTo->full_name) : '-' ?></td>
                  <td><span class="badge bg-<?= $devStatusMap[$dt->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $dt->status)) ?></span></td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <div class="pf-progress" style="width:40px"><div class="pf-progress-bar" style="width:0%"></div></div>
                      <span style="font-size:10px">-</span>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Test Cases -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">
          <span>Test Cases <span class="badge bg-purple ms-1" style="background:#6A3D9A"><?= count($testCases) ?></span></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($testCases)): ?>
          <div class="empty-state" style="padding:24px">
            <i class="fas fa-vial"></i>
            <p>No test cases linked.</p>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="pf-table">
              <thead>
                <tr>
                  <th>Title</th>
                  <th style="width:100px">Type</th>
                  <th style="width:80px">Priority</th>
                  <th style="width:90px">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($testCases as $tc): ?>
                <tr>
                  <td style="font-size:13px"><?= Html::encode($tc->title) ?></td>
                  <td style="font-size:12px"><?= ucfirst($tc->tc_type ?: '-') ?></td>
                  <td><span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$tc->priority] ?? 'secondary' ?>"><?= ucfirst($tc->priority) ?></span></td>
                  <td><span class="badge bg-<?= $tcStatusMap[$tc->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $tc->status)) ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <div class="pf-form-group">
            <label class="pf-label">Document</label>
            <div style="font-size:13px"><?= $req->document ? Html::encode($req->document->title ?: $req->document->file_name) : '<span class="text-muted">-</span>' ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Version</label>
            <div style="font-size:13px"><?= Html::encode($req->version ?: '1.0') ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Created by</label>
            <div style="font-size:13px"><?= $req->createdBy ? Html::encode($req->createdBy->full_name) : '-' ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Created at</label>
            <div style="font-size:13px"><?= date('d-m-Y H:i', strtotime($req->created_at)) ?></div>
          </div>
          <?php if ($req->reviewedBy): ?>
          <div class="pf-form-group">
            <label class="pf-label">Reviewed by</label>
            <div style="font-size:13px"><?= Html::encode($req->reviewedBy->full_name) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($req->approvedBy): ?>
          <div class="pf-form-group">
            <label class="pf-label">Approved by</label>
            <div style="font-size:13px"><?= Html::encode($req->approvedBy->full_name) ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Approved at</label>
            <div style="font-size:13px"><?= date('d-m-Y H:i', strtotime($req->approved_at)) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($req->review_comments): ?>
          <div class="pf-form-group">
            <label class="pf-label">Review Comments</label>
            <div style="font-size:13px;background:var(--bg-main);padding:10px;border-radius:var(--radius-sm)"><?= Html::encode($req->review_comments) ?></div>
          </div>
          <?php endif; ?>
          <?php if (!empty($baselines)): ?>
          <div class="pf-form-group">
            <label class="pf-label">Baseline Versions</label>
            <div style="font-size:12px">
              <?php foreach ($baselines as $b): ?>
              <div style="margin-bottom:4px">
                <a href="<?= Url::to(['default/baseline-report', 'id' => $b->id]) ?>" target="_blank" style="color:var(--pf-primary);text-decoration:none">
                  <i class="fas fa-bookmark" style="font-size:10px"></i> v<?= Html::encode($b->version) ?> — <?= Html::encode($b->baseline_name) ?>
                </a>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
          <?php if ($req->document && $req->document->is_baselined): ?>
          <div class="pf-form-group">
            <span class="badge bg-secondary"><i class="fas fa-lock"></i> Document Locked</span>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
