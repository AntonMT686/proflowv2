<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
$this->title = 'Create User';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Users', 'url' => ['default/users']], ['label' => 'Create']];
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Create User</h4>
      <p class="page-subtitle">Add a new user account to the system</p>
    </div>
    <a href="<?= Url::to(['default/users']) ?>" class="btn-pf btn-pf-secondary">
      <i class="fas fa-arrow-left"></i> Back to Users
    </a>
  </div>

  <?php if ($model->hasErrors()): ?>
  <div class="alert alert-danger">
    <strong><i class="fas fa-exclamation-triangle"></i> Please fix the following errors:</strong>
    <ul class="mb-0 mt-1" style="padding-left:20px">
      <?php foreach ($model->getErrors() as $attr => $errs): ?>
        <?php foreach ($errs as $e): ?>
          <li><?= Html::encode($e) ?></li>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="pf-card">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['options' => ['class' => 'row g-3']]); ?>

      <div class="col-md-6">
        <?= $form->field($model, 'full_name', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'John Doe'])->label('Full Name', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'username', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'jdoe'])->label('Username', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'email', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'john@example.com', 'type' => 'email'])->label('Email', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'role_id', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->dropDownList(\yii\helpers\ArrayHelper::map($roles, 'id', 'name'), ['class' => 'pf-select', 'prompt' => 'Select Role'])->label('Role', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'password', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->passwordInput(['class' => 'pf-input', 'placeholder' => 'Min 6 characters'])->label('Password', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'confirm_password', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->passwordInput(['class' => 'pf-input', 'placeholder' => 'Confirm password'])->label('Confirm Password', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'phone', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => '+1234567890'])->label('Phone', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'designation', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. Senior Developer'])->label('Designation', ['class' => 'pf-label']) ?>
      </div>
      <div class="col-md-6">
        <?= $form->field($model, 'department', ['options' => ['class' => 'pf-form-group'], 'template' => "{label}\n{input}\n{hint}\n{error}"])
          ->textInput(['class' => 'pf-input', 'placeholder' => 'e.g. Engineering'])->label('Department', ['class' => 'pf-label']) ?>
      </div>

      <div class="col-12 mt-4">
        <button type="submit" class="btn-pf btn-pf-primary">
          <i class="fas fa-save"></i> Create User
        </button>
        <a href="<?= Url::to(['default/users']) ?>" class="btn-pf btn-pf-secondary ms-2">Cancel</a>
      </div>
      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
