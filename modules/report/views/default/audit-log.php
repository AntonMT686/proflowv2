<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Audit Log Report';
$this->params['breadcrumbs'] = [['label' => 'Reports'], ['label' => 'Audit Log']];

$actionIcons = [
    'create' => ['icon' => 'fa-plus-circle', 'color' => '#198754'],
    'update' => ['icon' => 'fa-edit', 'color' => '#0d6efd'],
    'delete' => ['icon' => 'fa-trash', 'color' => '#dc3545'],
    'login'  => ['icon' => 'fa-sign-in-alt', 'color' => '#0dcaf0'],
    'logout' => ['icon' => 'fa-sign-out-alt', 'color' => '#6c757d'],
    'approve' => ['icon' => 'fa-check-circle', 'color' => '#198754'],
    'reject' => ['icon' => 'fa-times-circle', 'color' => '#dc3545'],
    'comment' => ['icon' => 'fa-comment', 'color' => '#ffc107'],
    'upload' => ['icon' => 'fa-upload', 'color' => '#0d6efd'],
    'status_change' => ['icon' => 'fa-exchange-alt', 'color' => '#ffc107'],
];
?>
<div class="report-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Audit Log Report</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; <span id="entry-count"><?= count($logs) ?></span> entries loaded</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['download-audit-log-csv', 'module' => $module, 'action_type' => $action, 'user_id' => $userId, 'date_from' => $dateFrom, 'date_to' => $dateTo]) ?>" class="btn-pf btn-pf-primary btn-pf-sm">
        <i class="fas fa-download"></i> Export CSV
      </a>
    </div>
  </div>

  <!-- Filters -->
  <div class="pf-card mb-3">
    <div class="pf-card-body">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Module</label>
          <select name="module" class="pf-select" style="width:140px">
            <option value="">All</option>
            <?php foreach ($modules as $m): ?>
            <option value="<?= $m ?>" <?= $module === $m ? 'selected' : '' ?>><?= Html::encode(ucfirst($m)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">Action</label>
          <select name="action_type" class="pf-select" style="width:130px">
            <option value="">All</option>
            <?php foreach ($actions as $a): ?>
            <option value="<?= $a ?>" <?= $action === $a ? 'selected' : '' ?>><?= Html::encode(ucfirst($a)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">User</label>
          <select name="user_id" class="pf-select" style="width:150px">
            <option value="">All</option>
            <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= $userId == $u['id'] ? 'selected' : '' ?>><?= Html::encode($u['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">From</label>
          <input type="date" name="date_from" class="pf-input" style="width:140px" value="<?= $dateFrom ?>">
        </div>
        <div class="col-auto">
          <label class="pf-label" style="font-size:11px">To</label>
          <input type="date" name="date_to" class="pf-input" style="width:140px" value="<?= $dateTo ?>">
        </div>
        <div class="col-auto">
          <button type="submit" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-filter"></i> Filter</button>
          <a href="<?= Url::to(['audit-log']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">Clear</a>
        </div>
      </form>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-9">
      <?php if (!empty($logs)): ?>
      <div class="pf-card">
        <div class="pf-card-body p-0">
          <div class="pf-table-responsive">
            <table class="pf-table">
              <thead>
                <tr>
                  <th style="width:150px">Timestamp</th>
                  <th style="width:140px">User</th>
                  <th style="width:80px">Module</th>
                  <th style="width:80px">Action</th>
                  <th>Description</th>
                  <th style="width:50px">Entity</th>
                  <th style="width:50px">ID</th>
                  <th style="width:110px">IP Address</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($logs as $l):
                  $icon = $actionIcons[$l['action']] ?? ['icon' => 'fa-circle', 'color' => '#6c757d'];
                ?>
                <tr>
                  <td style="font-size:11px;white-space:nowrap"><?= $l['created_at'] ?></td>
                  <td style="font-size:12px"><?= Html::encode($l['full_name'] ?: 'System') ?></td>
                  <td>
                    <span class="badge bg-secondary" style="font-size:10px"><?= Html::encode(ucfirst($l['module'] ?: '-')) ?></span>
                  </td>
                  <td>
                    <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px">
                      <i class="fas <?= $icon['icon'] ?>" style="color:<?= $icon['color'] ?>"></i>
                      <?= Html::encode(ucfirst($l['action'])) ?>
                    </span>
                  </td>
                  <td style="font-size:12px;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                    <?= Html::encode($l['description']) ?>
                  </td>
                  <td style="font-size:11px"><?= Html::encode($l['entity_type'] ?: '-') ?></td>
                  <td style="font-size:11px"><?= $l['entity_id'] ?: '-' ?></td>
                  <td style="font-size:11px;font-family:monospace"><?= Html::encode($l['ip_address'] ?: '-') ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="padding:10px 16px;border-top:1px solid var(--card-border);font-size:12px;color:var(--text-muted)">
            <span id="log-footer-text">Showing <?= count($logs) ?> of <?= $totalCount ?> entries</span>
            <span id="log-loading" style="display:none;margin-left:8px"><i class="fas fa-spinner fa-spin"></i> Loading more...</span>
          </div>
          <div id="log-scroll-sentinel" style="height:1px"></div>
        </div>
      </div>
      <?php else: ?>
      <div class="pf-card">
        <div class="empty-state">
          <i class="fas fa-history"></i>
          <p>No activity logs found for the selected filters.</p>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Stats sidebar -->
    <div class="col-md-3">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Activity Summary</div>
        <div class="pf-card-body">
          <?php if (!empty($stats)): ?>
          <?php foreach ($stats as $s): ?>
          <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:12px">
            <span>
              <span class="badge bg-secondary" style="font-size:9px"><?= Html::encode(ucfirst($s['module'] ?: '-')) ?></span>
              <?= Html::encode(ucfirst($s['action'])) ?>
            </span>
            <span class="badge bg-primary" style="font-size:10px"><?= $s['cnt'] ?></span>
          </div>
          <?php endforeach; ?>
          <?php else: ?>
          <p style="font-size:12px;color:var(--text-muted)">No data yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($logs)): ?>
<script>
(function() {
  let currentPage = 2;
  let loading = false;
  let finished = false;
  const perPage = 50;
  const totalCount = <?= (int)$totalCount ?>;
  const tbody = document.querySelector('.pf-table tbody');
  const footerText = document.getElementById('log-footer-text');
  const loadingEl = document.getElementById('log-loading');
  const entryCount = document.getElementById('entry-count');
  const sentinel = document.getElementById('log-scroll-sentinel');

  const filterParams = new URLSearchParams({
    module: <?= json_encode($module ?? '') ?>,
    action_type: <?= json_encode($action ?? '') ?>,
    user_id: <?= json_encode($userId ?? '') ?>,
    date_from: <?= json_encode($dateFrom ?? '') ?>,
    date_to: <?= json_encode($dateTo ?? '') ?>
  });

  function loadMore() {
    if (loading || finished) return;
    loading = true;
    loadingEl.style.display = 'inline';
    filterParams.set('page', currentPage);
    fetch('<?= Url::to(['audit-log-data']) ?>?' + filterParams.toString())
      .then(r => r.text())
      .then(html => {
        if (!html.trim()) {
          finished = true;
          loadingEl.innerHTML = '<i class="fas fa-check"></i> All entries loaded';
          return;
        }
        tbody.insertAdjacentHTML('beforeend', html);
        const rowsAdded = tbody.querySelectorAll('tr').length;
        entryCount.textContent = rowsAdded;
        footerText.textContent = 'Showing ' + rowsAdded + ' of ' + totalCount + ' entries';
        currentPage++;
        if (rowsAdded >= totalCount) {
          finished = true;
          loadingEl.innerHTML = '<i class="fas fa-check"></i> All entries loaded';
        }
        loading = false;
        loadingEl.style.display = finished ? 'inline' : 'none';
      })
      .catch(() => {
        loading = false;
        loadingEl.style.display = 'none';
      });
  }

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      if (entries[0].isIntersecting) loadMore();
    }, { rootMargin: '200px' });
    observer.observe(sentinel);
  } else {
    window.addEventListener('scroll', function() {
      if (sentinel.getBoundingClientRect().top < window.innerHeight + 200) loadMore();
    });
  }
})();
</script>
<?php endif; ?>
