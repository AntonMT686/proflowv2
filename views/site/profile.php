<?php
/** @var yii\web\View $this */
/** @var app\models\User $user */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'My Profile';
$this->params['breadcrumbs'] = [['label' => 'Profile']];
?>
<div class="profile-page">
  <div class="page-header">
    <div>
      <h4 class="mb-1">My Profile</h4>
      <p class="text-muted mb-0">Manage your account information</p>
    </div>
  </div>

  <div class="d-flex gap-3 flex-wrap">
    <div class="pf-card" style="flex:1;min-width:280px">
      <div class="pf-card-header">Account Information</div>
      <div class="pf-card-body">
        <div class="d-flex align-items-center gap-3 mb-4">
          <div class="user-avatar-lg" style="width:64px;height:64px;font-size:24px"><?= $user->getInitials() ?></div>
          <div>
            <div style="font-size:16px;font-weight:600"><?= Html::encode($user->full_name) ?></div>
            <div style="font-size:13px;color:var(--text-muted)"><?= $user->getRoleName() ?></div>
          </div>
        </div>
        <div style="padding:12px 0;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Username</div>
          <div style="font-size:14px"><?= Html::encode($user->username) ?></div>
        </div>
        <div style="padding:12px 0;border-bottom:1px solid var(--card-border)">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Email</div>
          <div style="font-size:14px"><?= Html::encode($user->email) ?></div>
        </div>
        <div style="padding:12px 0">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">Member Since</div>
          <div style="font-size:14px"><?= Yii::$app->formatter->asDate($user->created_at) ?></div>
        </div>
      </div>
    </div>

    <div class="pf-card" style="flex:1;min-width:280px">
      <div class="pf-card-header">Security</div>
      <div class="pf-card-body">
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px">Manage your password and account security settings.</p>
        <?= Html::a('<i class="fas fa-key me-2"></i>Change Password', ['site/change-password'], [
          'class' => 'btn-pf prim',
          'style' => 'padding:10px 20px;font-size:13px'
        ]) ?>
      </div>
    </div>
  </div>
</div>
