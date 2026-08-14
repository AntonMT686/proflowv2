<?php
/** @var yii\web\View $this */
/** @var app\models\ResetPasswordForm $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Reset Password';
$this->params['body_class'] = 'auth-body';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="brand-icon-lg"><i class="fas fa-key"></i></div>
      <div class="auth-title">Reset Password</div>
      <div class="auth-sub">Enter your new password</div>
    </div>

    <?php $form = ActiveForm::begin(['id' => 'reset-password-form']); ?>

    <div class="pf-fg">
      <?= $form->field($model, 'password', [
        'template' => '<label class="pf-lbl">New Password</label>{input}{error}',
        'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Enter new password', 'autofocus' => true]
      ])->passwordInput()->label(false) ?>
    </div>

    <div class="pf-fg">
      <?= $form->field($model, 'confirm_password', [
        'template' => '<label class="pf-lbl">Confirm New Password</label>{input}{error}',
        'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Re-enter new password']
      ])->passwordInput()->label(false) ?>
    </div>

    <div style="margin-top:20px">
      <?= Html::submitButton('<i class="fas fa-save me-2"></i>Save New Password', [
        'class' => 'btn-pf prim w-100 justify-content-center',
        'style' => 'padding:10px;font-size:14px'
      ]) ?>
    </div>

    <?php ActiveForm::end(); ?>
  </div>
</div>
