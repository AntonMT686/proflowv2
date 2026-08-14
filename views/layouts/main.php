
<?php
/** @var yii\web\View $this */
/** @var string $content */

use yii\helpers\Html;
use yii\helpers\Url;
use app\models\User;
use app\models\Notification;
use app\models\Project;

$user    = Yii::$app->user->identity;
$project = User::getCurrentProject();
$notifCount = $user ? Notification::getUnreadCount($user->id) : 0;
$notifications = $user ? Notification::getRecent($user->id, 5) : [];

$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css');
$this->registerCssFile('https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css');
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
$this->registerCssFile(Url::base() . '/css/proflow.css');
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Yii::$app->request->csrfToken ?>">
    <title><?= Html::encode($this->title) ?> | ProFlow</title>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar">
    <div class="sidebar-brand">
        <a href="<?= Url::to(['/dashboard/index']) ?>" class="brand-link">
            <div class="brand-icon"><i class="fas fa-project-diagram"></i></div>
            <span class="brand-name">ProFlow</span>
        </a>
        <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
    </div>

    <!-- Project Switcher -->
    <?php if ($project): ?>
    <div class="project-switcher">
        <div class="project-badge">
            <div class="project-icon"><?= strtoupper(substr($project->name, 0, 2)) ?></div>
            <div class="project-info">
                <div class="project-name"><?= Html::encode($project->name) ?></div>
                <div class="project-code"><?= Html::encode($project->code) ?></div>
            </div>
            <a href="<?= Url::to(['/site/select-project']) ?>" class="project-switch-btn" title="Switch Project">
                <i class="fas fa-exchange-alt"></i>
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-label">MAIN</span>
            <a href="<?= Url::to(['/dashboard/index']) ?>" class="nav-item <?= Yii::$app->controller->id === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i><span>Dashboard</span>
            </a>
        </div>

        <?php if ($user && !$user->isGuest()): ?>
        <div class="nav-section">
            <span class="nav-section-label">WORK</span>
            <a href="<?= Url::to(['/task/index']) ?>" class="nav-item <?= Yii::$app->controller->id === 'task' ? 'active' : '' ?>">
                <i class="fas fa-tasks"></i><span>Task List</span>
            </a>
            <?php if ($user->isPM() || $user->isAdmin()): ?>
            <a href="<?= Url::to(['/task/plan-activities']) ?>" class="nav-item <?= Yii::$app->request->url === Url::to(['/task/plan-activities']) ? 'active' : '' ?>">
                <i class="fas fa-project-diagram"></i><span>Project Plan</span>
            </a>
            <?php endif; ?>
        </div>

        <?php
        $enabledModules = [];
        if ($user && $project) {
            if ($user->isManagerOrAbove()) {
                $enabledModules = ['REQUIREMENT','DESIGN','DEVELOPMENT','TESTING','DEPLOYMENT','MAINTENANCE'];
            } else {
                $enabledModules = \app\models\Task::getEnabledModules($project->id, $user->id);
            }
        }
        $moduleNavs = [
            'REQUIREMENT' => ['url' => '/requirement/default/index', 'icon' => 'fa-file-alt', 'color' => '#185FA5', 'label' => 'Requirements', 'badge' => ['text' => 'REQ', 'class' => 'nav-badge-blue'], 'moduleId' => 'requirement'],
            'DESIGN'      => ['url' => '/design/default/index',      'icon' => 'fa-paint-brush', 'color' => '#854F0B', 'label' => 'Display Design',  'badge' => ['text' => 'DD', 'class' => 'nav-badge-orange'], 'moduleId' => 'design'],
            'DEVELOPMENT' => ['url' => '/development/default/index',  'icon' => 'fa-code',       'color' => '#0F6E56', 'label' => 'Development',     'badge' => ['text' => 'DEV', 'class' => 'nav-badge-green'], 'moduleId' => 'development'],
            'TESTING'     => ['url' => '/testing/default/index',      'icon' => 'fa-vial',       'color' => '#6A3D9A', 'label' => 'Testing',         'badge' => ['text' => 'QA', 'class' => 'nav-badge-purple'], 'moduleId' => 'testing'],
            'DEPLOYMENT'  => ['url' => '/deployment/default/index',   'icon' => 'fa-rocket',     'color' => '#C42828', 'label' => 'Deployment',      'badge' => null, 'moduleId' => 'deployment'],
            'MAINTENANCE' => ['url' => '/maintenance/default/index',    'icon' => 'fa-tools',      'color' => '#1A7A8A', 'label' => 'Maintenance',     'badge' => null, 'moduleId' => 'maintenance'],
        ];
        $visibleModules = array_intersect_key($moduleNavs, array_flip($enabledModules));
        ?>
        <?php if (!empty($visibleModules)): ?>
        <div class="nav-section">
            <span class="nav-section-label">SDLC MODULES</span>
            <?php foreach ($visibleModules as $nav): ?>
            <a href="<?= Url::to([$nav['url']]) ?>" class="nav-item <?= (Yii::$app->controller->module && Yii::$app->controller->module->id === $nav['moduleId']) ? 'active' : '' ?>">
                <i class="fas <?= $nav['icon'] ?>" style="color:<?= $nav['color'] ?>"></i><span><?= $nav['label'] ?></span>
                <?php if ($nav['badge']): ?>
                <span class="nav-badge <?= $nav['badge']['class'] ?>"><?= $nav['badge']['text'] ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($user->isManagerOrAbove()): ?>
        <div class="nav-section">
            <span class="nav-section-label">ANALYSIS</span>
            <a href="<?= Url::to(['/report/default/rtm']) ?>" class="nav-item">
                <i class="fas fa-table"></i><span>Traceability Matrix</span>
            </a>
            <a href="<?= Url::to(['/report/default/impact-analysis']) ?>" class="nav-item">
                <i class="fas fa-project-diagram"></i><span>Impact Analysis</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-label">REPORTS</span>
            <a href="<?= Url::to(['/report/default/progress']) ?>" class="nav-item">
                <i class="fas fa-chart-bar"></i><span>Progress Report</span>
            </a>
            <a href="<?= Url::to(['/report/default/plan-report']) ?>" class="nav-item">
                <i class="fas fa-calendar-alt"></i><span>Plan Report</span>
            </a>
            <a href="<?= Url::to(['/testing/default/str-report']) ?>" class="nav-item">
                <i class="fas fa-clipboard-list"></i><span>STR Report</span>
            </a>
            <a href="<?= Url::to(['/report/default/baseline-report']) ?>" class="nav-item">
                <i class="fas fa-lock"></i><span>Baseline Report</span>
            </a>
            <a href="<?= Url::to(['/report/default/audit-log']) ?>" class="nav-item <?= Yii::$app->controller->action->id === 'audit-log' ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list"></i><span>Audit Log</span>
            </a>
        </div>
        <?php endif; ?>

        <?php if ($user->isAdmin() || $user->isPM() || $user->isTL()): ?>
        <div class="nav-section">
            <span class="nav-section-label">CONFIGURATION</span>
            <?php if ($user->isAdmin() || $user->isPM()): ?>
            <a href="<?= Url::to(['/admin/default/users']) ?>" class="nav-item">
                <i class="fas fa-users-cog"></i><span>User Management</span>
            </a>
            <a href="<?= Url::to(['/admin/default/projects']) ?>" class="nav-item">
                <i class="fas fa-folder-open"></i><span>Projects</span>
            </a>
            <?php endif; ?>
            <a href="<?= Url::to(['/admin/default/integrations']) ?>" class="nav-item">
                <i class="fas fa-plug"></i><span>Integrations</span>
            </a>
            <?php if ($user->isAdmin()): ?>
            <a href="<?= Url::to(['/admin/default/master-data']) ?>" class="nav-item">
                <i class="fas fa-sliders-h"></i><span>Master Data</span>
            </a>
            <a href="<?= Url::to(['/admin/default/access-requests']) ?>" class="nav-item">
                <i class="fas fa-user-check"></i><span>Access Requests</span>
            </a>
            <a href="<?= Url::to(['/admin/default/activity-log']) ?>" class="nav-item">
                <i class="fas fa-history"></i><span>Activity Log</span>
            </a>
            <?php endif; ?>
            <?php if ($user->isAdmin() || $user->isPM()): ?>
            <a href="<?= Url::to(['/admin/user-manual/index']) ?>" class="nav-item <?= (Yii::$app->controller->id === 'user-manual') ? 'active' : '' ?>">
                <i class="fas fa-book"></i><span>User Manuals</span>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <div class="nav-section">
            <span class="nav-section-label">HELP</span>
            <a href="<?= Url::to(['/site/manual']) ?>" class="nav-item">
                <i class="fas fa-book"></i><span>User Manual</span>
            </a>
        </div>
    </nav>
</aside>

<!-- Main Content -->
<div class="main-wrapper" id="mainWrapper">
    <!-- Top Header -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="topbar-toggle" id="topbarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <!-- Breadcrumb -->
            <?php if (!empty($this->params['breadcrumbs'])): ?>
            <nav aria-label="breadcrumb" class="d-none d-md-flex">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= Url::to(['/dashboard/index']) ?>"><i class="fas fa-home"></i></a></li>
                    <?php foreach ($this->params['breadcrumbs'] as $bc): ?>
                        <?php if (is_string($bc)): ?>
                            <li class="breadcrumb-item active"><?= Html::encode($bc) ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item <?= !isset($bc['url']) ? 'active' : '' ?>">
                                <?php if (isset($bc['url'])): ?>
                                    <a href="<?= Url::to($bc['url']) ?>"><?= Html::encode($bc['label']) ?></a>
                                <?php else: ?>
                                    <?= Html::encode($bc['label']) ?>
                                <?php endif; ?>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>
            <?php endif; ?>
        </div>

        <div class="topbar-right">
            <!-- Search -->
            <div class="topbar-search d-none d-md-flex">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search..." id="globalSearch">
            </div>

            <!-- Notifications -->
            <div class="dropdown">
                <button class="topbar-btn" data-bs-toggle="dropdown">
                    <i class="fas fa-bell"></i>
                    <?php if ($notifCount > 0): ?>
                    <span class="badge-dot"><?= $notifCount ?></span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                    <div class="notif-header">
                        <span>Notifications</span>
                        <a href="#" id="markAllRead" style="font-size:12px;color:var(--pf-primary);text-decoration:none">Mark all read</a>
                    </div>
                    <?php if (empty($notifications)): ?>
                    <div class="notif-empty">No new notifications</div>
                    <?php else: ?>
                    <?php foreach ($notifications as $n):
                        $notifPm = $n->getPriorityMeta();
                    ?>
                    <a href="<?= $n->action_url ? Html::encode($n->action_url) : Url::to(['/notification/index']) ?>" class="notif-item <?= !$n->is_read ? 'unread' : '' ?>" data-notif-id="<?= $n->id ?>">
                        <div class="notif-icon"><i class="<?= Notification::getModuleIcon($n->module) ?>"></i></div>
                        <div class="notif-body">
                            <div class="notif-title">
                                <?= Html::encode($n->title) ?>
                                <?php if (in_array($n->priority, ['high', 'critical'], true)): ?>
                                <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:<?= $notifPm['color'] ?>;margin-left:4px" title="<?= $notifPm['label'] ?> priority"></span>
                                <?php endif; ?>
                            </div>
                            <div class="notif-message" style="font-size:11px;color:var(--text-muted);margin-top:1px"><?= Html::encode($n->message) ?></div>
                            <div class="notif-time"><?= Yii::$app->formatter->asRelativeTime($n->created_at) ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <div style="border-top:1px solid var(--border-color);padding:8px 16px;text-align:center">
                        <a href="<?= Url::to(['/notification/index']) ?>" style="font-size:12px;color:var(--pf-primary);text-decoration:none">View all notifications</a>
                    </div>
                </div>
            </div>

            <!-- User Menu -->
            <div class="dropdown">
                <button class="user-menu-btn" data-bs-toggle="dropdown">
                    <div class="user-avatar"><?= $user ? $user->getInitials() : 'U' ?></div>
                    <div class="user-info d-none d-md-block">
                        <div class="user-name"><?= $user ? Html::encode($user->full_name) : 'User' ?></div>
                        <div class="user-role"><?= $user ? $user->getRoleName() : '' ?></div>
                    </div>
                    <i class="fas fa-chevron-down ms-2"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end user-dropdown" style="font-family:var(--font-sans)">
                    <div class="user-dropdown-header">
                        <div class="user-avatar-lg"><?= $user ? $user->getInitials() : 'U' ?></div>
                        <div>
                            <div style="font-weight:600;font-size:14px"><?= $user ? Html::encode($user->full_name) : '' ?></div>
                            <div style="color:var(--text-muted);font-size:12px"><?= $user ? Html::encode($user->email) : '' ?></div>
                        </div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="<?= Url::to(['/site/profile']) ?>" style="display:flex;align-items:center;gap:8px;padding:8px 16px;color:var(--text-primary);text-decoration:none;font-size:13px;transition:background var(--transition)" onmouseover="this.style.background='var(--bg-main)'" onmouseout="this.style.background=''"><i class="fas fa-user" style="width:16px;color:var(--text-muted)"></i>Profile</a>
                    <a href="<?= Url::to(['/site/settings']) ?>" style="display:flex;align-items:center;gap:8px;padding:8px 16px;color:var(--text-primary);text-decoration:none;font-size:13px;transition:background var(--transition)" onmouseover="this.style.background='var(--bg-main)'" onmouseout="this.style.background=''"><i class="fas fa-cog" style="width:16px;color:var(--text-muted)"></i>Settings</a>
                    <div class="dropdown-divider"></div>
                    <?= Html::beginForm(['/site/logout'], 'post', ['style' => 'padding:4px 8px']) ?>
                    <?= Html::submitButton('<i class="fas fa-sign-out-alt"></i> Logout', ['style' => 'display:flex;align-items:center;gap:8px;width:100%;padding:8px 8px;border:none;background:none;color:var(--pf-danger);font-size:13px;font-family:var(--font-sans);cursor:pointer;border-radius:var(--radius-sm);transition:background var(--transition)', 'onmouseover' => 'this.style.background="var(--bg-main)"', 'onmouseout' => 'this.style.background=""']) ?>
                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Flash Messages -->
    <div class="flash-container">
        <?php foreach (Yii::$app->session->getAllFlashes() as $type => $messages): ?>
            <?php $bsType = ['success'=>'success','error'=>'danger','warning'=>'warning','info'=>'info'][$type] ?? 'info'; ?>
            <?php foreach ((array)$messages as $msg): ?>
            <div class="alert alert-<?= $bsType ?> alert-dismissible fade show flash-alert" role="alert">
                <i class="fas fa-<?= ['success'=>'check-circle','danger'=>'exclamation-triangle','warning'=>'exclamation-circle','info'=>'info-circle'][$bsType] ?? 'info-circle' ?> me-2"></i>
                <?= Html::encode($msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>

    <!-- Page Content -->
    <main class="page-content">
        <?= $content ?>
    </main>

    <footer class="page-footer">
        <div>© <?= date('Y') ?> ProFlow v2.0 — SDLC Project Management System</div>
        <?php if ($project): ?>
        <div class="footer-project">
            <i class="fas fa-folder me-1"></i><?= Html::encode($project->name) ?>
            <span class="badge bg-<?= ['active'=>'success','planning'=>'secondary','on_hold'=>'warning'][$project->status] ?? 'secondary' ?> ms-1">
                <?= ucfirst(str_replace('_',' ',$project->status)) ?>
            </span>
        </div>
        <?php endif; ?>
    </footer>
</div>

<?php
$this->registerJsFile('https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js');
$this->registerJsFile(Url::base() . '/js/proflow.js');
?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
