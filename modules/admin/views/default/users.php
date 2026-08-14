<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = 'User Management';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Users']];
$user = Yii::$app->user->identity;
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">User Management</h4>
      <p class="page-subtitle">Manage all users, roles, and account status</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['default/create-user']) ?>" class="btn-pf btn-pf-primary">
        <i class="fas fa-plus"></i> Create User
      </a>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body p-0">
      <?php if ($dataProvider->totalCount > 0): ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th>User</th>
              <th>Username</th>
              <th>Role</th>
              <th>Status</th>
              <th>Projects</th>
              <th>Last Login</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataProvider->getModels() as $u): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="user-avatar" style="width:32px;height:32px;font-size:11px;background:<?= $u->status ? 'linear-gradient(135deg, var(--pf-primary), #6C63FF)' : '#aaa' ?>">
                    <?= $u->getInitials() ?>
                  </span>
                  <div>
                    <div class="fw-600" style="font-size:13px"><?= Html::encode($u->full_name) ?></div>
                    <div style="font-size:11px;color:var(--text-muted)"><?= Html::encode($u->email) ?></div>
                  </div>
                </div>
              </td>
              <td><?= Html::encode($u->username) ?></td>
              <td>
                <span class="badge bg-<?= $u->role_id == \app\models\User::ROLE_ADMIN ? 'danger' : ($u->role_id == \app\models\User::ROLE_PM ? 'primary' : ($u->role_id == \app\models\User::ROLE_TL ? 'warning' : 'secondary')) ?>">
                  <?= $u->getRoleName() ?>
                </span>
              </td>
              <td>
                <?php if ($u->status): ?>
                <span class="badge bg-success">Active</span>
                <?php else: ?>
                <span class="badge bg-secondary">Inactive</span>
                <?php endif; ?>
              </td>
              <td style="font-size:12px;color:var(--text-muted)">
                <?php $cnt = \app\models\ProjectMember::find()->where(['user_id' => $u->id, 'is_active' => 1])->count(); ?>
                <?= $cnt ?> project<?= $cnt !== 1 ? 's' : '' ?>
              </td>
              <td style="font-size:12px;color:var(--text-muted)">
                <?= $u->last_login ? Yii::$app->formatter->asRelativeTime($u->last_login) : 'Never' ?>
              </td>
              <td class="text-end">
                <div class="d-flex gap-1 justify-content-end">
                  <a href="<?= Url::to(['default/update-user', 'id' => $u->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm" title="Edit">
                    <i class="fas fa-edit"></i>
                  </a>
                  <a href="<?= Url::to(['default/toggle-user', 'id' => $u->id]) ?>" class="btn-pf btn-pf-sm <?= $u->status ? 'btn-pf-secondary' : 'btn-pf-success' ?>" title="<?= $u->status ? 'Deactivate' : 'Activate' ?>" data-confirm="Are you sure?">
                    <i class="fas <?= $u->status ? 'fa-ban' : 'fa-check' ?>"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-users"></i>
        <p>No users found. Create the first user to get started.</p>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($dataProvider->pagination->totalCount > $dataProvider->pagination->pageSize): ?>
    <div class="pf-card-body border-top pt-3 pb-3">
      <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination mb-0'], 'linkOptions' => ['class' => 'page-link'], 'activePageCssClass' => 'active', 'disabledPageCssClass' => 'disabled', 'prevPageLabel' => '&laquo;', 'nextPageLabel' => '&raquo;']) ?>
    </div>
    <?php endif; ?>
  </div>
</div>
