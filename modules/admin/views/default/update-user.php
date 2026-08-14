<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Update User';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Users', 'url' => ['default/users']], ['label' => 'Update']];
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Update User</h4>
      <p class="page-subtitle">Edit user account details: <?= Html::encode($user->full_name) ?></p>
    </div>
    <a href="<?= Url::to(['default/users']) ?>" class="btn-pf btn-pf-secondary">
      <i class="fas fa-arrow-left"></i> Back to Users
    </a>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['class' => 'row g-3']]); ?>

      <div class="col-md-6">
        <?= $form->field($user, 'full_name', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input'])->label('Full Name', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'username', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input'])->label('Username', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'email', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'type' => 'email'])->label('Email', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'role_id', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->dropDownList(\yii\helpers\ArrayHelper::map($roles, 'id', 'name'), ['class' => 'pf-select'])->label('Role', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'password', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->passwordInput(['class' => 'pf-input', 'placeholder' => 'Leave empty to keep current'])->label('New Password', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'confirm_password', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->passwordInput(['class' => 'pf-input', 'placeholder' => 'Confirm new password'])->label('Confirm Password', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'phone', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input'])->label('Phone', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'designation', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input'])->label('Designation', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($user, 'department', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input'])->label('Department', ['class' => 'pf-label']) ?>
      </div>

      <div class="col-12 mt-4">
        <button type="submit" class="btn-pf btn-pf-primary">
          <i class="fas fa-save"></i> Update User
        </button>
        <a href="<?= Url::to(['default/users']) ?>" class="btn-pf btn-pf-secondary ms-2">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
