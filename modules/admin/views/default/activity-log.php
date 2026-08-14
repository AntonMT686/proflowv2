<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Activity Log';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Activity Log']];

$actionIcons = [
    'create' => ['icon' => 'fa-plus-circle', 'color' => 'var(--pf-success)'],
    'update' => ['icon' => 'fa-edit', 'color' => 'var(--pf-primary)'],
    'delete' => ['icon' => 'fa-trash', 'color' => 'var(--pf-danger)'],
    'login'  => ['icon' => 'fa-sign-in-alt', 'color' => 'var(--pf-info)'],
    'approve' => ['icon' => 'fa-check-circle', 'color' => 'var(--pf-success)'],
    'reject' => ['icon' => 'fa-times-circle', 'color' => 'var(--pf-danger)'],
    'comment' => ['icon' => 'fa-comment', 'color' => 'var(--pf-warning)'],
    'upload' => ['icon' => 'fa-upload', 'color' => 'var(--pf-primary)'],
    'status_change' => ['icon' => 'fa-exchange-alt', 'color' => 'var(--pf-warning)'],
];
$groupedByDate = [];
foreach ($logs as $l) {
    $date = substr($l['created_at'], 0, 10);
    $groupedByDate[$date][] = $l;
}
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Activity Log</h4>
      <p class="page-subtitle">Track all system activities and changes</p>
    </div>
  </div>

  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <form id="activity-log-filters" class="row g-2 align-items-end">
        <div class="col-md-2">
          <label style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px;display:block">Module</label>
          <select name="module" class="form-select form-select-sm">
            <option value="">All Modules</option>
            <?php foreach ($modules as $mod): ?>
            <option value="<?= Html::encode($mod) ?>"><?= Html::encode(ucfirst($mod)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px;display:block">Action</label>
          <select name="action_type" class="form-select form-select-sm">
            <option value="">All Actions</option>
            <?php foreach ($actions as $act): ?>
            <option value="<?= Html::encode($act) ?>"><?= Html::encode(ucfirst($act)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px;display:block">User</label>
          <select name="user_id" class="form-select form-select-sm">
            <option value="">All Users</option>
            <?php foreach ($users as $u): ?>
            <option value="<?= Html::encode($u['id']) ?>"><?= Html::encode($u['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px;display:block">Date From</label>
          <input type="date" name="date_from" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
          <label style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px;display:block">Date To</label>
          <input type="date" name="date_to" class="form-control form-control-sm">
        </div>
        <div class="col-md-1 d-flex gap-1">
          <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-search me-1"></i>Filter</button>
          <button type="button" id="clear-filters" class="btn btn-secondary btn-sm" title="Clear"><i class="fas fa-times"></i></button>
        </div>
      </form>
    </div>
  </div>

  <?php if (!empty($groupedByDate)): ?>
  <div class="timeline" style="padding-left:0" id="timeline-container">
    <?php foreach ($groupedByDate as $date => $dayLogs): ?>
    <div style="margin-bottom:28px">
      <div style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:12px;text-transform:uppercase;letter-spacing:0.05em">
        <?= Yii::$app->formatter->asDate($date, 'long') ?>
      </div>
      <?php foreach ($dayLogs as $l):
        $act = $actionIcons[$l['action']] ?? ['icon' => 'fa-circle', 'color' => 'var(--text-muted)'];
        $moduleLabel = $l['module'] ? ucfirst($l['module']) : 'System';
      ?>
      <div class="pf-card mb-2" style="border-left:3px solid <?= $act['color'] ?>">
        <div class="pf-card-body" style="padding:12px 16px">
          <div class="d-flex align-items-start gap-3">
            <div style="width:32px;height:32px;border-radius:50%;background:<?= $act['color'] ?>15;display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="fas <?= $act['icon'] ?>" style="font-size:13px;color:<?= $act['color'] ?>"></i>
            </div>
            <div class="flex-grow-1">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="fw-600" style="font-size:13px">
                  <?php if ($l['full_name']): ?>
                  <?= Html::encode($l['full_name']) ?>
                  <?php else: ?>
                  <span class="text-muted">System</span>
                  <?php endif; ?>
                </span>
                <span class="badge bg-<?= $l['action'] === 'create' ? 'success' : ($l['action'] === 'delete' ? 'danger' : ($l['action'] === 'update' ? 'primary' : 'secondary')) ?>" style="font-size:10px">
                  <?= ucfirst($l['action']) ?>
                </span>
                <?php if ($l['module']): ?>
                <span style="font-size:11px;color:var(--text-muted)">in <?= Html::encode(ucfirst($l['module'])) ?></span>
                <?php endif; ?>
              </div>
              <div style="font-size:12px;color:var(--text-muted);margin-top:2px">
                <?= Html::encode($l['description']) ?>
              </div>
              <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
                <i class="far fa-clock me-1"></i><?= Yii::$app->formatter->asRelativeTime($l['created_at']) ?>
                <?php if ($l['ip_address']): ?>
                &middot; <i class="fas fa-network-wired me-1"></i><?= Html::encode($l['ip_address']) ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php if ($hasMore): ?>
    <div class="scroll-sentinel"></div>
    <?php endif; ?>
  </div>
  <?php else: ?>
  <div class="pf-card" id="timeline-container">
    <div class="empty-state">
      <i class="fas fa-history"></i>
      <p>No activity logs recorded yet.</p>
    </div>
  </div>
  <?php endif; ?>

  <div id="loading-indicator" style="display:none;text-align:center;padding:20px">
    <div class="spinner-border text-primary" role="status" style="width:1.5rem;height:1.5rem">
      <span class="visually-hidden">Loading...</span>
    </div>
  </div>
</div>

<?php
$url = Url::to(['default/activity-log-data']);
$this->registerJs("
(function() {
    let currentPage = 2;
    let isLoading = false;
    let hasMore = " . ($hasMore ? 'true' : 'false') . ";
    const baseUrl = '{$url}';
    const container = document.getElementById('timeline-container');
    const loading = document.getElementById('loading-indicator');
    const form = document.getElementById('activity-log-filters');

    function buildUrl(page) {
        const fd = new FormData(form);
        const params = new URLSearchParams();
        params.set('page', page);
        for (const [k, v] of fd.entries()) {
            if (v) params.set(k, v);
        }
        return baseUrl + '?' + params.toString();
    }

    function loadPage(page) {
        if (isLoading || !hasMore) return;
        isLoading = true;
        loading.style.display = 'block';

        fetch(buildUrl(page), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(html => {
                if (!html.trim()) {
                    hasMore = false;
                    loading.innerHTML = '<span style=\"font-size:13px;color:var(--text-muted)\">No more entries</span>';
                    return;
                }
                const tmp = document.createElement('div');
                tmp.innerHTML = html;
                const sentinel = container.querySelector('.scroll-sentinel');
                if (sentinel) sentinel.remove();
                while (tmp.firstChild) container.appendChild(tmp.firstChild);
                currentPage++;
                isLoading = false;
                loading.style.display = 'none';
                if (!container.querySelector('.scroll-sentinel')) {
                    hasMore = false;
                }
            })
            .catch(() => { isLoading = false; loading.style.display = 'none'; });
    }

    // IntersectionObserver
    const observer = new IntersectionObserver(entries => {
        entries.forEach(e => { if (e.isIntersecting) loadPage(currentPage); });
    }, { rootMargin: '200px' });

    function observeSentinel() {
        const s = container.querySelector('.scroll-sentinel');
        if (s) observer.observe(s);
    }
    observeSentinel();

    // Reset on filter submit
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        currentPage = 1;
        hasMore = true;
        loading.style.display = 'none';
        container.innerHTML = '';
        isLoading = false;

        fetch(buildUrl(1), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(html => {
                if (!html.trim()) {
                    container.innerHTML = '<div class=\"pf-card\"><div class=\"empty-state\"><i class=\"fas fa-history\"></i><p>No activity logs found.</p></div></div>';
                    hasMore = false;
                    return;
                }
                container.innerHTML = html;
                currentPage = 2;
                observeSentinel();
            });
    });

    document.getElementById('clear-filters').addEventListener('click', function() {
        form.reset();
        form.dispatchEvent(new Event('submit'));
    });
})();
", \yii\web\View::POS_END);
?>
