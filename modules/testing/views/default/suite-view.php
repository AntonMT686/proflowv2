<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
$this->title = $suite->suite_id . ' - ' . $suite->name;
?>
<div class="testing-page">
  <?= $this->render('_workflow-header', [
      'title' => Html::encode($suite->suite_id) . ': ' . Html::encode($suite->name),
      'subtitle' => $suite->getTypeLabel(),
      'breadcrumbs' => [['label' => 'Test Suites', 'url' => ['default/suite-index']], ['label' => $suite->suite_id]],
      'actionsHtml' =>
          Html::a('<i class="fas fa-edit"></i> Edit', ['default/suite-edit', 'id' => $suite->id], ['class' => 'btn btn-pf btn-pf-outline'])
          . '<button type="button" class="btn btn-pf btn-pf-primary" onclick="showAddCaseModal()"><i class="fas fa-plus"></i> Add Test Case</button>',
  ]) ?>

  <div class="row">
    <div class="col-md-8">
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex justify-content-between align-items-center">
          <span>Test Cases (<?= $suite->getTestCasesCount() ?>)</span>
          <button type="button" class="btn btn-sm btn-pf btn-pf-primary" onclick="showAddCaseModal()"><i class="fas fa-plus"></i> Add Test Case</button>
        </div>
        <div class="pf-card-body">
          <?php if ($suite->getTestCasesCount() > 0): ?>
            <div class="pf-table-responsive">
              <table class="pf-table">
                <thead><tr><th>TC ID</th><th>Title</th><th>Type</th><th>Priority</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($suite->getTestCases()->all() as $tc): ?>
                    <tr id="tc-row-<?= $tc->id ?>">
                      <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                      <td><a href="<?= Url::to(['/testing/default/view', 'id' => $tc->id]) ?>" class="text-decoration-none"><?= Html::encode($tc->title) ?></a></td>
                      <td><span class="badge bg-secondary"><?= $tc->getTypeLabel() ?></span></td>
                      <td><?= $tc->getPriorityBadge() ?></td>
                      <td><?= $tc->getStatusBadge() ?></td>
                      <td>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCase(<?= $tc->id ?>)" title="Remove"><i class="fas fa-times"></i></button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted mb-0">No test cases in this suite yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="pf-card mb-3">
        <div class="pf-card-header">Details</div>
        <div class="pf-card-body">
          <table class="table table-sm table-borderless mb-0">
            <tr><td class="text-muted">Type</td><td><?= $suite->getTypeBadge() ?></td></tr>
            <tr><td class="text-muted">Parent</td><td><?= $suite->parent ? Html::encode($suite->parent->name) : '—' ?></td></tr>
            <tr><td class="text-muted">Created By</td><td><?= $suite->createdBy ? Html::encode($suite->createdBy->full_name) : '—' ?></td></tr>
            <tr><td class="text-muted">Created At</td><td><?= $suite->created_at ? date('d M Y H:i', strtotime($suite->created_at)) : '—' ?></td></tr>
          </table>
        </div>
      </div>

      <div class="pf-card mb-3">
        <div class="pf-card-header">Description</div>
        <div class="pf-card-body">
          <?= $suite->description ? nl2br(Html::encode($suite->description)) : '<span class="text-muted">No description.</span>' ?>
        </div>
      </div>

      <?php if ($suite->getPlans()->count() > 0): ?>
        <div class="pf-card">
          <div class="pf-card-header">Linked Plans (<?= $suite->getPlans()->count() ?>)</div>
          <div class="pf-card-body">
            <?php foreach ($suite->getPlans()->all() as $plan): ?>
              <div class="mb-1">
                <a href="<?= Url::to(['/testing/default/plan-view', 'id' => $plan->id]) ?>" class="text-decoration-none small"><?= Html::encode($plan->getPlanId()) ?> - <?= Html::encode($plan->name) ?></a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Add Case Modal -->
<div class="modal fade" id="addCaseModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Add Test Case to Suite</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-3">
        <input type="text" id="case-search" class="pf-input" placeholder="Search test cases..." oninput="filterCases()">
      </div>
      <div style="max-height:400px;overflow-y:auto">
        <table class="pf-table table-sm">
          <thead><tr><th style="width:40px"><input type="checkbox" id="select-all-cases" onchange="toggleAllCases()"></th><th>TC ID</th><th>Title</th><th>Type</th><th>Priority</th></tr></thead>
          <tbody id="cases-body">
            <?php foreach ($allCases as $tc): ?>
              <?php if (!in_array($tc->id, $linkedCaseIds)): ?>
                <tr class="case-row" data-search="<?= strtolower(Html::encode($tc->tc_id . ' ' . $tc->title)) ?>">
                  <td><input type="checkbox" class="case-checkbox" value="<?= $tc->id ?>"></td>
                  <td><strong><?= Html::encode($tc->tc_id) ?></strong></td>
                  <td><?= Html::encode($tc->title) ?></td>
                  <td><span class="badge bg-secondary"><?= $tc->getTypeLabel() ?></span></td>
                  <td><?= $tc->getPriorityBadge() ?></td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-pf btn-pf-outline" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-pf btn-pf-primary" onclick="addSelectedCases()"><i class="fas fa-plus"></i> Add Selected</button>
    </div>
  </div></div>
</div>

<script>
function showAddCaseModal() {
  new bootstrap.Modal(document.getElementById('addCaseModal')).show();
}

function filterCases() {
  const search = document.getElementById('case-search').value.toLowerCase();
  document.querySelectorAll('.case-row').forEach(row => {
    row.style.display = row.dataset.search.includes(search) ? '' : 'none';
  });
}

function toggleAllCases() {
  const checked = document.getElementById('select-all-cases').checked;
  document.querySelectorAll('.case-checkbox').forEach(cb => {
    if (cb.closest('.case-row').style.display !== 'none') {
      cb.checked = checked;
    }
  });
}

function addSelectedCases() {
  const selected = [];
  document.querySelectorAll('.case-checkbox:checked').forEach(cb => selected.push(cb.value));
  if (selected.length === 0) { alert('Select test cases first.'); return; }

  let added = 0;
  selected.forEach(tcId => {
    fetch('<?= Url::to(['default/suite-save-case']) ?>', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: new URLSearchParams({
        '<?= Yii::$app->request->csrfParam ?>': '<?= Yii::$app->request->csrfToken ?>',
        suite_id: <?= $suite->id ?>,
        tc_id: tcId
      })
    }).then(r => r.json()).then(d => {
      added++;
      if (added === selected.length) location.reload();
    });
  });
}

function removeCase(tcId) {
  if (!confirm('Remove this test case from the suite?')) return;

  fetch('<?= Url::to(['default/suite-remove-case']) ?>', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: new URLSearchParams({
      '<?= Yii::$app->request->csrfParam ?>': '<?= Yii::$app->request->csrfToken ?>',
      suite_id: <?= $suite->id ?>,
      tc_id: tcId
    })
  }).then(r => r.json()).then(d => {
    if (d.success) {
      document.getElementById('tc-row-' + tcId)?.remove();
    } else {
      alert(d.error || 'Failed to remove case.');
    }
  });
}
</script>
