<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Tag Requirements';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Documents', 'url' => ['default/documents']], ['label' => 'Tag Requirements']];

$statusMap = ['draft'=>'secondary','under_analysis'=>'info','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger','deferred'=>'light'];
$typeList = ['functional'=>'Functional','non_functional'=>'Non-Functional','business'=>'Business','technical'=>'Technical','user_story'=>'User Story'];
$priorityList = ['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Tag Requirements</h4>
      <p class="page-subtitle"><?= Html::encode($doc->title ?: $doc->file_name) ?> &middot; <?= count($requirements) ?> tagged</p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= Url::to(['default/view-document', 'id' => $doc->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-eye"></i> View Document</a>
      <a href="<?= Url::to(['default/documents']) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-5">
      <div class="pf-card">
        <div class="pf-card-header">Tag New Requirement</div>
        <div class="pf-card-body">
          <?php $form = ActiveForm::begin(['action' => Url::to(['default/tag-requirements', 'docId' => $doc->id])]); ?>
          <div class="pf-form-group">
            <label class="pf-label">Requirement ID</label>
            <div style="font-size:13px;font-weight:600;color:var(--pf-primary)"><?= Html::encode($model->req_id) ?></div>
          </div>
          <div class="pf-form-group">
            <?= $form->field($model, 'title')->textInput(['class' => 'pf-input', 'placeholder' => 'Requirement title'])->label('Title <span class="required">*</span>') ?>
          </div>
          <div class="pf-form-group">
            <?= $form->field($model, 'description')->textarea(['class' => 'pf-textarea', 'rows' => 3, 'placeholder' => 'Requirement description'])->label('Description') ?>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <div class="pf-form-group">
                <?= $form->field($model, 'req_type')->dropDownList($typeList, ['class' => 'pf-select', 'prompt' => 'Select Type'])->label('Type <span class="required">*</span>') ?>
              </div>
            </div>
            <div class="col-6">
              <div class="pf-form-group">
                <?= $form->field($model, 'priority')->dropDownList($priorityList, ['class' => 'pf-select', 'prompt' => 'Select Priority'])->label('Priority') ?>
              </div>
            </div>
          </div>
          <?= $form->field($model, 'source')->textInput(['class' => 'pf-input', 'placeholder' => 'Source document/section'])->label('Source') ?>
          <?= $form->field($model, 'stakeholder')->textInput(['class' => 'pf-input', 'placeholder' => 'Stakeholder name'])->label('Stakeholder') ?>
          <div class="d-flex gap-2">
            <?= Html::submitButton('<i class="fas fa-tag"></i> Tag Requirement', ['class' => 'btn-pf btn-pf-primary']) ?>
          </div>
          <?php ActiveForm::end(); ?>
        </div>
      </div>
    </div>
    <div class="col-md-7">
      <div class="pf-card">
        <div class="pf-card-header">
          <span>Tagged Requirements <span class="badge bg-primary ms-1"><?= count($requirements) ?></span></span>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($requirements)): ?>
          <div class="empty-state" style="padding:32px">
            <i class="fas fa-tag"></i>
            <p>No requirements tagged yet. Use the form to tag requirements from this document.</p>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="pf-table">
              <thead>
                <tr>
                  <th style="width:80px">Req ID</th>
                  <th>Title</th>
                  <th style="width:90px">Type</th>
                  <th style="width:70px">Priority</th>
                  <th style="width:80px">Status</th>
                  <th style="width:50px"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($requirements as $r): ?>
                <tr>
                  <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($r->req_id) ?></span></td>
                  <td style="font-size:13px;font-weight:500"><?= Html::encode($r->title) ?></td>
                  <td style="font-size:12px"><?= ucfirst(str_replace('_', ' ', $r->req_type)) ?></td>
                  <td><span class="badge bg-<?= ['low'=>'success','medium'=>'info','high'=>'warning','critical'=>'danger'][$r->priority] ?? 'secondary' ?>"><?= ucfirst($r->priority) ?></span></td>
                  <td><span class="badge bg-<?= $statusMap[$r->status] ?? 'secondary' ?>"><?= ucwords(str_replace('_', ' ', $r->status)) ?></span></td>
                  <td><a href="<?= Url::to(['default/view', 'id' => $r->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="View"><i class="fas fa-eye"></i></a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
