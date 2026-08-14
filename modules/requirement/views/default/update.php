<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Update Requirement';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => Html::encode($req->req_id), 'url' => ['default/view', 'id' => $req->id]], ['label' => 'Update']];

$typeList = ['functional'=>'Functional','non_functional'=>'Non-Functional','business'=>'Business','technical'=>'Technical','user_story'=>'User Story'];
$priorityList = ['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'];
$riskList = ['low'=>'Low','medium'=>'Medium','high'=>'High'];
$complexityList = ['simple'=>'Simple','medium'=>'Medium','complex'=>'Complex'];
$statusList = ['draft'=>'Draft','under_analysis'=>'Under Analysis','under_review'=>'Under Review','approved'=>'Approved','baselined'=>'Baselined','rejected'=>'Rejected','deferred'=>'Deferred'];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Update: <?= Html::encode($req->req_id) ?></h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?></p>
    </div>
    <a href="<?= Url::to(['default/view', 'id' => $req->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-eye"></i> View</a>
  </div>

  <div class="pf-card" style="max-width:720px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(); ?>
      <div class="pf-form-group">
        <?= $form->field($req, 'req_id')->textInput(['class' => 'pf-input', 'readonly' => true])->label('Requirement ID') ?>
      </div>
      <div class="pf-form-group">
        <?= $form->field($req, 'title')->textInput(['class' => 'pf-input'])->label('Title <span class="required">*</span>') ?>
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
        <?= $form->field($req, 'acceptance_criteria')->textarea(['class' => 'pf-textarea', 'rows' => 3])->label('Acceptance Criteria') ?>
      </div>
      <div class="pf-form-group">
        <?= $form->field($req, 'rationale')->textarea(['class' => 'pf-textarea', 'rows' => 2])->label('Rationale') ?>
      </div>
      <div class="row g-2">
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($req, 'category')->textInput(['class' => 'pf-input'])->label('Category') ?>
          </div>
        </div>
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($req, 'source')->textInput(['class' => 'pf-input'])->label('Source') ?>
          </div>
        </div>
      </div>
      <div class="row g-2">
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($req, 'stakeholder')->textInput(['class' => 'pf-input'])->label('Stakeholder') ?>
          </div>
        </div>
        <div class="col-6">
          <div class="pf-form-group">
            <?= $form->field($req, 'author')->textInput(['class' => 'pf-input'])->label('Author') ?>
          </div>
        </div>
      </div>
      <?php if ($user->isPM() || $user->isTL() || $user->isAdmin()): ?>
      <div class="pf-form-group">
        <?= $form->field($req, 'status')->dropDownList($statusList, ['class' => 'pf-select'])->label('Status') ?>
      </div>
      <?php endif; ?>
      <div class="d-flex gap-2">
        <?= Html::submitButton('<i class="fas fa-save"></i> Save Changes', ['class' => 'btn-pf btn-pf-primary']) ?>
        <a href="<?= Url::to(['default/view', 'id' => $req->id]) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
