<?php
/** @var yii\web\View $this */
/** @var app\models\ChangePasswordForm $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Change Password';
$this->params['breadcrumbs'] = [['label' => 'Change Password']];
?>
<div class="change-password-page">
  <div class="page-header">
    <div>
      <h4 class="mb-1">Change Password</h4>
      <p class="text-muted mb-0">Update your account password</p>
    </div>
  </div>

  <div class="pf-card" style="max-width:500px">
    <div class="pf-card-body">
      <?php $form = ActiveForm::begin(['id' => 'change-password-form']); ?>

      <div class="pf-fg">
        <?= $form->field($model, 'current_password', [
          'template' => '<label class="pf-lbl">Current Password</label>{input}{error}',
          'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Enter current password', 'autofocus' => true]
        ])->passwordInput()->label(false) ?>
      </div>

      <div class="pf-fg">
        <?= $form->field($model, 'new_password', [
          'template' => '<label class="pf-lbl">New Password</label>{input}{error}',
          'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Enter new password (min 6 characters)']
        ])->passwordInput()->label(false) ?>
      </div>

      <div class="pf-fg">
        <?= $form->field($model, 'confirm_password', [
          'template' => '<label class="pf-lbl">Confirm New Password</label>{input}{error}',
          'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Re-enter new password']
        ])->passwordInput()->label(false) ?>
      </div>

      <div style="margin-top:20px">
        <?= Html::submitButton('<i class="fas fa-key me-2"></i>Change Password', [
          'class' => 'btn-pf prim',
          'style' => 'padding:10px 24px;font-size:14px'
        ]) ?>
        <?= Html::a('Cancel', ['site/profile'], ['class' => 'btn-pf sec', 'style' => 'padding:10px 24px;font-size:14px']) ?>
      </div>

      <?php ActiveForm::end(); ?>
    </div>
  </div>
</div>
