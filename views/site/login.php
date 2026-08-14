<?php
/** @var yii\web\View $this */
/** @var app\models\LoginForm $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Login';
$this->params['body_class'] = 'auth-body';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="brand-icon-lg"><i class="fas fa-project-diagram"></i></div>
      <div class="auth-title">ProFlow</div>
      <div class="auth-sub">SDLC Project Management System v2.0</div>
    </div>

    <?php $form = ActiveForm::begin(['id' => 'login-form', 'options' => ['class' => 'login-form']]); ?>

    <div class="pf-fg">
      <?= $form->field($model, 'username', [
        'template' => '<label class="pf-lbl">Username</label>{input}{error}',
        'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Enter username', 'autofocus' => true]
      ])->label(false) ?>
    </div>

    <div class="pf-fg">
      <?= $form->field($model, 'password', [
        'template' => '<label class="pf-lbl">Password</label>{input}{error}',
        'inputOptions' => ['class' => 'pf-inp', 'placeholder' => 'Enter password']
      ])->passwordInput()->label(false) ?>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px">
      <?= $form->field($model, 'rememberMe')->checkbox(['label' => 'Remember Me', 'class' => ''])->label(false) ?>
      <a href="<?= \yii\helpers\Url::to(['site/forgot-password']) ?>" style="font-size:12px;color:var(--pf-primary)">Forgot password?</a>
    </div>

    <div>
      <?= Html::submitButton('<i class="fas fa-sign-in-alt me-2"></i>Login', [
        'class' => 'btn-pf prim w-100 justify-content-center',
        'style' => 'padding:10px;font-size:14px'
      ]) ?>
    </div>

    <?php ActiveForm::end(); ?>

    <div class="demo-users" style="margin-top:20px;background:#f8f9fa;border-radius:8px;padding:14px">
      <h6 style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:10px">Demo Users</h6>
      <?php
      $demoUsers = [
        ['admin', 'System Administrator', 'Administrator', '#DC3545', 'Admin@123'],
        ['pm_john', 'John Anderson', 'Project Manager', '#3B4FE8', 'Pass@1234'],
        ['tl_sarah', 'Sarah Chen', 'Team Lead', '#0F6E56', 'Pass@1234'],
        ['dev_mike', 'Mike Johnson', 'Developer', '#854F0B', 'Pass@1234'],
        ['qa_alex', 'Alex Turner', 'QA Tester', '#6A3D9A', 'Pass@1234'],
        ['guest_user', 'Guest User', 'Guest', '#6c757d', 'Pass@1234'],
      ];
      foreach ($demoUsers as [$uname, $fname, $role, $color, $pass]):
        $initials = strtoupper(substr($fname, 0, 1)) . strtoupper(substr(strstr($fname, ' '), 1, 1));
      ?>
      <div class="demo-user-row" data-username="<?= $uname ?>" data-password="<?= $pass ?>">
        <div style="width:28px;height:28px;border-radius:50%;background:<?= $color ?>;color:#fff;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center"><?= $initials ?></div>
        <div><div style="font-weight:600;font-size:12px"><?= $fname ?></div><div style="font-size:10px;color:var(--muted)"><?= $role ?></div></div>
        <span style="font-size:9px;font-weight:700;padding:2px 6px;border-radius:10px;background:<?= $color ?>20;color:<?= $color ?>"><?= $role ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.demo-user-row').forEach(row => {
  row.style.cssText = 'display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:6px;cursor:pointer;transition:background .15s;margin-bottom:2px';
  row.addEventListener('mouseover', () => row.style.background = '#e9ecef');
  row.addEventListener('mouseout', () => row.style.background = '');
  row.addEventListener('click', () => {
    document.getElementById('loginform-username').value = row.dataset.username;
    document.getElementById('loginform-password').value = row.dataset.password;
  });
});
</script>
