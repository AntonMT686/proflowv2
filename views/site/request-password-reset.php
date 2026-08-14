<?php
/** @var yii\web\View $this */
/** @var app\models\PasswordResetRequestForm $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Forgot Password';
$this->params['body_class'] = 'auth-body';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="brand-icon-lg"><i class="fas fa-lock"></i></div>
      <div class="auth-title">Forgot Password</div>
      <div class="auth-sub">Enter your email to reset your password</div>
    </div>

    <?php $form = ActiveForm::begin(['id' => 'request-password-reset-form']); ?>

    <div class="pf-fg">
      <?= $form->field($model, 'email', [
        'template' => '<label class="pf-lbl">Email</label>{input}{error}',
        'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Enter your registered email', 'autofocus' => true]
      ])->label(false) ?>
    </div>

    <div style="margin-top:20px">
      <?= Html::submitButton('<i class="fas fa-paper-plane me-2"></i>Send Reset Link', [
        'class' => 'btn-pf prim w-100 justify-content-center',
        'style' => 'padding:10px;font-size:14px'
      ]) ?>
    </div>

    <?php ActiveForm::end(); ?>

    <div style="text-align:center;margin-top:16px">
      <a href="<?= \yii\helpers\Url::to(['site/login']) ?>" style="font-size:13px;color:var(--pf-primary)">Back to Login</a>
    </div>
  </div>
</div>
