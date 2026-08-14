<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Access Requests';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Access Requests']];
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Access Requests</h4>
      <p class="page-subtitle">Review and manage pending project access requests</p>
    </div>
  </div>

  <div class="pf-card">
    <div class="pf-card-header">
      <span>Pending Requests</span>
      <span class="badge bg-warning" style="font-size:12px"><?= count($requests) ?> pending</span>
    </div>
    <div class="pf-card-body p-0">
      <?php if (!empty($requests)): ?>
      <div class="table-responsive">
        <table class="pf-table">
          <thead>
            <tr>
              <th>Requester</th>
              <th>Project</th>
              <th>Requested Role</th>
              <th>Message</th>
              <th>Requested</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($requests as $r): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="user-avatar" style="width:32px;height:32px;font-size:11px">
                    <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                  </span>
                  <div>
                    <div class="fw-600" style="font-size:13px"><?= Html::encode($r['full_name']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted)"><?= Html::encode($r['email']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <span class="fw-600" style="font-size:13px"><?= Html::encode($r['project_name']) ?></span>
              </td>
              <td>
                <span class="badge bg-info"><?= ucfirst($r['requested_role']) ?></span>
              </td>
              <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:var(--text-muted)">
                <?= $r['message'] ? Html::encode($r['message']) : '<span class="text-muted">No message</span>' ?>
              </td>
              <td style="font-size:12px;color:var(--text-muted)">
                <?= Yii::$app->formatter->asRelativeTime($r['created_at']) ?>
              </td>
              <td class="text-end">
                <div class="d-flex gap-1 justify-content-end">
                  <form method="post" action="<?= Url::to(['default/handle-access-request', 'id' => $r['id']]) ?>" style="display:inline">
                    <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn-pf btn-pf-success btn-pf-sm" title="Approve" onclick="return confirm('Approve this access request?')">
                      <i class="fas fa-check"></i> Approve
                    </button>
                  </form>
                  <button class="btn-pf btn-pf-danger btn-pf-sm reject-request" data-id="<?= $r['id'] ?>" data-name="<?= Html::encode($r['full_name']) ?>" title="Reject">
                    <i class="fas fa-times"></i> Reject
                  </button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-user-check"></i>
        <p>No pending access requests. All caught up!</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Reject Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" id="rejectForm">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
        <input type="hidden" name="action" value="reject">
        <div class="modal-body">
          <p style="font-size:13px;color:var(--text-muted)">Reject access request from <strong id="rejectUserName"></strong>?</p>
          <div class="pf-form-group">
            <label class="pf-label">Reason (optional)</label>
            <textarea name="notes" class="pf-textarea" rows="3" placeholder="Provide a reason for rejection"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-danger"><i class="fas fa-times"></i> Reject</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$this->registerJs('
document.querySelectorAll(".reject-request").forEach(btn => {
    btn.addEventListener("click", function() {
        document.getElementById("rejectUserName").textContent = this.dataset.name;
        document.getElementById("rejectForm").action = "/admin/default/handle-access-request/" + this.dataset.id;
        new bootstrap.Modal(document.getElementById("rejectModal")).show();
    });
});
');
?>
