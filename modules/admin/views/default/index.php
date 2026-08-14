<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Admin Dashboard';
$this->params['breadcrumbs'] = [['label' => 'Admin']];

$userCount = \app\models\User::find()->count();
$activeProjectCount = \app\models\Project::find()->where(['status' => 'active'])->count();
$pendingAccessCount = Yii::$app->db->createCommand("SELECT COUNT(*) FROM access_requests WHERE status='pending'")->queryScalar();
$recentLogs = Yii::$app->db->createCommand('SELECT COUNT(*) FROM activity_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)')->queryScalar();
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Admin Dashboard</h4>
      <p class="page-subtitle">System overview and management at a glance</p>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-users"></i></div>
      <div>
        <div class="stat-value"><?= $userCount ?></div>
        <div class="stat-label">Total Users</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-folder-open"></i></div>
      <div>
        <div class="stat-value"><?= $activeProjectCount ?></div>
        <div class="stat-label">Active Projects</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange"><i class="fas fa-user-check"></i></div>
      <div>
        <div class="stat-value"><?= $pendingAccessCount ?></div>
        <div class="stat-label">Pending Access Requests</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon purple"><i class="fas fa-history"></i></div>
      <div>
        <div class="stat-value"><?= $recentLogs ?></div>
        <div class="stat-label">Activities (24h)</div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">
          <span>Quick Actions</span>
        </div>
        <div class="pf-card-body">
          <div class="d-flex flex-column gap-2">
            <a href="<?= Url::to(['default/users']) ?>" class="btn-pf btn-pf-secondary">
              <i class="fas fa-users-cog"></i> Manage Users
            </a>
            <a href="<?= Url::to(['default/create-user']) ?>" class="btn-pf btn-pf-secondary">
              <i class="fas fa-user-plus"></i> Create New User
            </a>
            <a href="<?= Url::to(['default/projects']) ?>" class="btn-pf btn-pf-secondary">
              <i class="fas fa-folder-open"></i> Manage Projects
            </a>
            <a href="<?= Url::to(['default/create-project']) ?>" class="btn-pf btn-pf-secondary">
              <i class="fas fa-plus-circle"></i> Create New Project
            </a>
            <a href="<?= Url::to(['default/access-requests']) ?>" class="btn-pf btn-pf-secondary">
              <i class="fas fa-user-check"></i> Review Access Requests
              <?php if ($pendingAccessCount > 0): ?>
              <span class="badge bg-warning ms-auto"><?= $pendingAccessCount ?> pending</span>
              <?php endif; ?>
            </a>
            <a href="<?= Url::to(['user-manual/index']) ?>" class="btn-pf btn-pf-secondary">
              <i class="fas fa-book"></i> User Manuals
            </a>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="pf-card">
        <div class="pf-card-header">
          <span>Recent Activity</span>
        </div>
        <div class="pf-card-body p-0">
          <?php
          $recentActivities = Yii::$app->db->createCommand('
            SELECT al.*, u.full_name FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            ORDER BY al.created_at DESC LIMIT 8
          ')->queryAll();
          ?>
          <?php if (!empty($recentActivities)): ?>
          <div style="padding:12px 16px">
            <?php foreach ($recentActivities as $act): ?>
            <div class="d-flex align-items-start gap-2 mb-2" style="font-size:12px">
              <span style="width:24px;height:24px;border-radius:50%;background:var(--bg-main);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:10px;color:var(--text-muted)">
                <i class="fas fa-circle"></i>
              </span>
              <div>
                <span class="fw-600"><?= Html::encode($act['full_name'] ?: 'System') ?></span>
                <span style="color:var(--text-muted)"><?= Html::encode($act['description']) ?></span>
                <div style="font-size:10px;color:var(--text-muted);margin-top:1px">
                  <?= Yii::$app->formatter->asRelativeTime($act['created_at']) ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="empty-state" style="padding:24px">
            <i class="fas fa-history" style="font-size:32px"></i>
            <p>No recent activity</p>
          </div>
          <?php endif; ?>
        </div>
        <div class="pf-card-body border-top pt-2 pb-2 text-center">
          <a href="<?= Url::to(['default/activity-log']) ?>" style="font-size:12px;color:var(--pf-primary);text-decoration:none">
            View All Activity <i class="fas fa-arrow-right ms-1"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
