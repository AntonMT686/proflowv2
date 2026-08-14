<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
use app\models\Notification;

$this->title = 'Notifications';
$priorityMap = Notification::getPriorityMap();
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Notifications</h4>
      <p class="page-subtitle"><?= $dataProvider->getTotalCount() ?> notification(s)</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['notification/index']) ?>" class="btn-pf <?= !$filter ? 'btn-pf-primary' : 'btn-pf-secondary' ?> btn-pf-sm">All</a>
      <a href="<?= Url::to(['notification/index', 'filter' => 'unread']) ?>" class="btn-pf <?= $filter === 'unread' ? 'btn-pf-primary' : 'btn-pf-secondary' ?> btn-pf-sm">Unread</a>
      <a href="<?= Url::to(['notification/index', 'filter' => 'read']) ?>" class="btn-pf <?= $filter === 'read' ? 'btn-pf-primary' : 'btn-pf-secondary' ?> btn-pf-sm">Read</a>
      <button id="markAllReadPage" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-check-double"></i> Mark All Read</button>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-body p-0">
      <?php $models = $dataProvider->getModels(); ?>
      <?php if (empty($models)): ?>
      <div class="empty-state" style="padding:40px">
        <i class="fas fa-bell-slash" style="font-size:32px"></i>
        <p>No notifications<?= $filter ? ' in this view' : '' ?>.</p>
      </div>
      <?php else: ?>
        <?php foreach ($models as $n):
          $pm = $n->getPriorityMeta();
        ?>
        <div class="notif-page-item <?= !$n->is_read ? 'unread' : '' ?>" data-notif-id="<?= $n->id ?>"
             style="display:flex;gap:14px;padding:14px 20px;border-bottom:1px solid var(--border-color);<?= !$n->is_read ? 'background:rgba(59,79,232,0.04);' : '' ?>">
          <div style="width:38px;height:38px;border-radius:var(--radius-sm);background:var(--bg-main);display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="<?= Notification::getModuleIcon($n->module) ?>" style="color:var(--pf-primary)"></i>
          </div>
          <div class="flex-grow-1" style="min-width:0">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span style="font-size:13px;font-weight:<?= !$n->is_read ? '700' : '500' ?>"><?= Html::encode($n->title) ?></span>
              <span class="badge" style="background:<?= $pm['color'] ?>1A;color:<?= $pm['color'] ?>;font-size:10px"><?= $pm['label'] ?></span>
              <?php if ($n->module): ?>
              <span class="badge bg-secondary" style="font-size:10px"><?= Html::encode(ucfirst($n->module)) ?></span>
              <?php endif; ?>
            </div>
            <?php if ($n->message): ?>
            <div style="font-size:12px;color:var(--text-muted);margin-top:2px"><?= Html::encode($n->message) ?></div>
            <?php endif; ?>
            <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
              <?= Yii::$app->formatter->asRelativeTime($n->created_at) ?>
              <?php if ($n->actor): ?> &middot; by <?= Html::encode($n->actor->full_name) ?><?php endif; ?>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <?php if ($n->action_url): ?>
            <button class="btn-pf btn-pf-primary btn-pf-sm notif-open" data-notif-id="<?= $n->id ?>">
              <i class="fas fa-arrow-right"></i> Open
            </button>
            <?php endif; ?>
            <button class="btn-pf btn-pf-secondary btn-pf-sm notif-toggle-read" data-notif-id="<?= $n->id ?>" data-read="<?= $n->is_read ? 1 : 0 ?>"
                    title="<?= $n->is_read ? 'Mark as unread' : 'Mark as read' ?>">
              <i class="fas <?= $n->is_read ? 'fa-rotate-left' : 'fa-check' ?>"></i>
            </button>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <?php if ($dataProvider->pagination->pageCount > 1): ?>
    <div class="pf-card-body">
      <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination mb-0']]) ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php
$js = <<<JS
(function() {
    // Open: mark read + navigate to the record that needs attention
    document.querySelectorAll('.notif-open').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            var id = this.dataset.notifId;
            try {
                var data = await pfFetch('/notification/read/' + id, 'POST');
                if (data && data.action_url) { window.location.href = data.action_url; return; }
            } catch (e) {}
            window.location.href = '/notification/index';
        });
    });

    // Toggle read/unread in place
    document.querySelectorAll('.notif-toggle-read').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            var id = this.dataset.notifId;
            var isRead = this.dataset.read === '1';
            await pfFetch('/notification/' + (isRead ? 'unread' : 'read') + '/' + id, 'POST');
            location.reload();
        });
    });

    var markAll = document.getElementById('markAllReadPage');
    if (markAll) {
        markAll.addEventListener('click', async function() {
            await pfFetch('/notification/mark-all-read', 'POST');
            showToast('All notifications marked as read', 'success');
            location.reload();
        });
    }
})();
JS;
$this->registerJs($js);
?>
