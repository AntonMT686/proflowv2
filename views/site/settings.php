<?php
/** @var yii\web\View $this */
/** @var app\models\User $user */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Settings';
$this->params['breadcrumbs'] = [['label' => 'Settings']];
?>
<div class="settings-page">
  <div class="page-header">
    <div>
      <h4 class="mb-1">Settings</h4>
      <p class="text-muted mb-0">Application preferences and configurations</p>
    </div>
  </div>

  <div class="d-flex gap-3 flex-wrap">
    <div class="pf-card" style="flex:1;min-width:280px">
      <div class="pf-card-header">Preferences</div>
      <div class="pf-card-body">
        <p style="color:var(--text-muted);font-size:13px">Settings page is under development. Check back soon for notification preferences, theme options, and more.</p>
      </div>
    </div>

    <div class="pf-card" style="flex:1;min-width:280px">
      <div class="pf-card-header">Security</div>
      <div class="pf-card-body">
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px">Update your password regularly to keep your account secure.</p>
        <?= Html::a('<i class="fas fa-key me-2"></i>Change Password', ['site/change-password'], [
          'class' => 'btn-pf prim',
          'style' => 'padding:10px 20px;font-size:13px'
        ]) ?>
      </div>
    </div>
  </div>
</div>
