<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Analyze Requirement';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Analysis', 'url' => ['default/analysis']], ['label' => $req->req_id]];

$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
$typeList = ['functional'=>'Functional','non_functional'=>'Non-Functional','business'=>'Business','technical'=>'Technical','user_story'=>'User Story'];
$priorityList = ['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'];
$riskList = ['low'=>'Low','medium'=>'Medium','high'=>'High'];
$complexityList = ['simple'=>'Simple','medium'=>'Medium','complex'=>'Complex'];
$linkTypeList = ['depends_on'=>'Depends On','related_to'=>'Related To','conflicts_with'=>'Conflicts With','implements'=>'Implements','derived_from'=>'Derived From'];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Analyze: <?= Html::encode($req->req_id) ?></h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= Url::to(['default/view', 'id' => $req->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-eye"></i> View</a>
      <a href="<?= Url::to(['default/analysis']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header">
          <span>Requirement Details</span>
          <span class="badge bg-<?= $statusMap[$req->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $req->status)) ?></span>
        </div>
        <div class="pf-card-body">
          <?php $form = ActiveForm::begin(['action' => Url::to(['default/analyze', 'id' => $req->id])]); ?>
          <div class="pf-form-group">
            <?= $form->field($req, 'title')->textInput(['class' => 'pf-input'])->label('Title') ?>
          </div>
          <div class="pf-form-group">
            <?= $form->field($req, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 4])->label('Description') ?>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <div class="pf-form-group">
                <?= $form->field($req, 'req_type')->dropDownList($typeList, ['class' => 'pf-select', 'prompt' => 'Select Type'])->label('Type') ?>
              </div>
            </div>
            <div class="col-6">
              <div class="pf-form-group">
                <?= $form->field($req, 'priority')->dropDownList($priorityList, ['class' => 'pf-select', 'prompt' => 'Select Priority'])->label('Priority') ?>
              </div>
            </div>
          </div>
          <div class="row g-2">
            <div class="col-4">
              <div class="pf-form-group">
                <?= $form->field($req, 'risk_level')->dropDownList($riskList, ['class' => 'pf-select', 'prompt' => 'Select Risk'])->label('Risk Level') ?>
              </div>
            </div>
            <div class="col-4">
              <div class="pf-form-group">
                <?= $form->field($req, 'complexity')->dropDownList($complexityList, ['class' => 'pf-select', 'prompt' => 'Select Complexity'])->label('Complexity') ?>
              </div>
            </div>
            <div class="col-4">
              <div class="pf-form-group">
                <?= $form->field($req, 'estimation')->textInput(['class' => 'pf-input', 'type' => 'number', 'step' => '0.5'])->label('Estimation (hrs)') ?>
              </div>
            </div>
          </div>
          <div class="pf-form-group">
            <?= $form->field($req, 'acceptance_criteria')->textarea(['class' => 'pf-textarea', 'rows' => 3, 'placeholder' => 'Acceptance criteria for this requirement'])->label('Acceptance Criteria') ?>
          </div>
          <div class="pf-form-group">
            <?= $form->field($req, 'rationale')->textarea(['class' => 'pf-textarea', 'rows' => 2, 'placeholder' => 'Rationale / justification'])->label('Rationale') ?>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <div class="pf-form-group">
                <?= $form->field($req, 'category')->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. Security, Performance'])->label('Category') ?>
              </div>
            </div>
            <div class="col-6">
              <div class="pf-form-group">
                <?= $form->field($req, 'source')->textInput(['class' => 'pf-input', 'placeholder' => 'Source document/section'])->label('Source') ?>
              </div>
            </div>
          </div>
          <div class="d-flex gap-2">
            <?= Html::submitButton('<i class="fas fa-save"></i> Save Analysis', ['class' => 'btn-pf btn-pf-primary']) ?>
            <a href="<?= Url::to(['default/analysis']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
          </div>
          <?php ActiveForm::end(); ?>
        </div>
      </div>

      <div class="pf-card">
        <div class="pf-card-header">
          <span>Traceability Links <span class="badge bg-info ms-1"><?= count($traces) ?></span></span>
          <button class="btn-pf btn-pf-primary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#addTraceModal"><i class="fas fa-link"></i> Add Link</button>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($traces)): ?>
          <div class="empty-state" style="padding:32px">
            <i class="fas fa-link"></i>
            <p>No traceability links yet. Link this requirement to others.</p>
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
                  <td><a href="<?= Url::to(['default/view', 'id' => $t->source_req_id]) ?>" style="color:var(--pf-primary);text-decoration:none;font-weight:500"><?= Html::encode($t->sourceReq ? $t->sourceReq->req_id : '-') ?></a></td>
                  <td><span class="badge bg-<?= ['depends_on'=>'danger','related_to'=>'info','conflicts_with'=>'warning','implements'=>'success','derived_from'=>'primary'][$t->link_type] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $t->link_type)) ?></span></td>
                  <td><a href="<?= Url::to(['default/view', 'id' => $t->target_req_id]) ?>" style="color:var(--pf-primary);text-decoration:none;font-weight:500"><?= Html::encode($t->targetReq ? $t->targetReq->req_id : '-') ?></a></td>
                  <td style="font-size:12px;color:var(--text-muted)"><?= Html::encode($t->notes ?: '-') ?></td>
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
        <div class="pf-card-header">Quick Info</div>
        <div class="pf-card-body">
          <div class="pf-form-group">
            <label class="pf-label">Requirement ID</label>
            <div style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($req->req_id) ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Status</label>
            <div><span class="badge bg-<?= $statusMap[$req->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $req->status)) ?></span></div>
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
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Trace Link Modal -->
<div class="modal fade" id="addTraceModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px">Add Traceability Link</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addTraceForm">
        <div class="modal-body" style="padding:20px">
          <input type="hidden" name="source_req_id" value="<?= $req->id ?>">
          <div class="pf-form-group">
            <label class="pf-label">Target Requirement <span class="required">*</span></label>
            <select name="target_req_id" class="pf-select" required>
              <option value="">Select requirement</option>
              <?php foreach ($allReqs as $ar): ?>
              <option value="<?= $ar->id ?>"><?= Html::encode($ar->req_id . ' - ' . mb_substr($ar->title, 0, 60)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Link Type</label>
            <select name="link_type" class="pf-select">
              <?php foreach ($linkTypeList as $k => $v): ?>
              <option value="<?= $k ?>"><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Notes</label>
            <textarea name="notes" class="pf-textarea" rows="2" placeholder="Optional notes about this link"></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-link"></i> Add Link</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  var csrfParam = '<?= Yii::$app->request->csrfParam ?>';
  var form = document.getElementById('addTraceForm');
  if (!form) return;
  form.addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    fd.append(csrfParam, csrfToken);
    fetch('<?= Url::to(['default/add-trace']) ?>', { method: 'POST', body: fd })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) {
          location.reload();
        } else {
          alert('Error: ' + JSON.stringify(data.errors));
        }
      });
  });
});
</script>
