<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $artifact->getArtifactId() . ' - ' . $artifact->artifact_name;
$this->params['breadcrumbs'] = [
    ['label' => 'Display Design', 'url' => ['default/index']],
    ['label' => $artifact->design->getDesignId(), 'url' => ['default/view', 'id' => $artifact->design_id]],
    ['label' => $artifact->artifact_name]
];

$user = Yii::$app->user->identity;
$canReview = $user->isTL() || $user->isPM() || $user->isAdmin();
?>
<div class="design-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0"><?= Html::encode($artifact->getArtifactId()) ?>: <?= Html::encode($artifact->artifact_name) ?></h4>
      <p class="page-subtitle">
        <?= Html::encode($artifact->design->getDesignId()) ?> - <?= Html::encode($artifact->design->page_name) ?>
        &middot; <?= Html::encode($artifact->getTypeLabel()) ?>
      </p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?php if ($artifact->canEdit()): ?>
      <a href="<?= Url::to(['default/artifact-editor', 'id' => $artifact->id]) ?>" class="btn-pf btn-pf-primary"><i class="fas fa-pen"></i> Edit Diagram</a>
      <?php endif; ?>
      <?php if ($artifact->canSubmit()): ?>
      <button class="btn-pf btn-pf-success submit-artifact" data-id="<?= $artifact->id ?>"><i class="fas fa-paper-plane"></i> Submit for Review</button>
      <?php endif; ?>
      <a href="<?= Url::to(['default/view', 'id' => $artifact->design_id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-8">
      <!-- Diagram Preview -->
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span><i class="fas <?= $artifact->getTypeIcon() ?>" style="margin-right:8px"></i> Design Diagram</span>
          <div class="d-flex gap-1">
            <?php if ($artifact->canEdit()): ?>
            <a href="<?= Url::to(['default/artifact-editor', 'id' => $artifact->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-pen"></i> Open Editor</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="pf-card-body">
          <?php if ($artifact->diagram_xml): ?>
          <!-- Diagram saved - show preview card -->
          <div style="text-align:center;padding:40px;background:linear-gradient(135deg,#f8f9fa 0%,#e9ecef 100%);border-radius:var(--radius-md);border:2px dashed var(--card-border)">
            <div style="width:80px;height:80px;margin:0 auto 20px;background:rgba(59,79,232,0.1);border-radius:50%;display:flex;align-items:center;justify-content:center">
              <i class="fas fa-check-circle" style="font-size:40px;color:#198754"></i>
            </div>
            <h5 style="margin-bottom:8px;color:#333">Design Saved Successfully</h5>
            <p style="color:#666;margin-bottom:20px;font-size:14px">
              Your diagram has been saved. Click the button below to view or edit it.
            </p>
            <a href="<?= Url::to(['default/artifact-editor', 'id' => $artifact->id]) ?>" class="btn-pf btn-pf-primary" style="padding:12px 30px;font-size:15px">
              <i class="fas fa-pen" style="margin-right:8px"></i> Open in Editor
            </a>
            <div style="margin-top:20px;font-size:12px;color:#888">
              <i class="fas fa-info-circle"></i> Design is stored as editable XML - you can modify it anytime
            </div>
          </div>
          <?php elseif ($artifact->file_path): ?>
          <div style="text-align:center;padding:40px;background:var(--bg-main);border-radius:var(--radius-md)">
            <i class="fas fa-file-image" style="font-size:60px;color:var(--pf-primary);margin-bottom:15px"></i>
            <h5 style="margin-bottom:10px">Uploaded Design File</h5>
            <a href="<?= Yii::getAlias('@web') . '/' . $artifact->file_path ?>" target="_blank" class="btn-pf btn-pf-primary">
              <i class="fas fa-external-link-alt" style="margin-right:8px"></i> Open File
            </a>
            <p style="margin-top:10px;font-size:12px;color:var(--text-muted)"><?= basename($artifact->file_path) ?></p>
          </div>
          <?php elseif ($artifact->external_url): ?>
          <div style="text-align:center;padding:40px;background:var(--bg-main);border-radius:var(--radius-md)">
            <i class="fas fa-external-link-alt" style="font-size:60px;color:var(--pf-primary);margin-bottom:15px"></i>
            <h5 style="margin-bottom:10px">External Design Link</h5>
            <a href="<?= Html::encode($artifact->external_url) ?>" target="_blank" class="btn-pf btn-pf-primary">
              <i class="fas fa-external-link-alt" style="margin-right:8px"></i> Open External Design
            </a>
          </div>
          <?php else: ?>
          <div style="text-align:center;padding:50px;background:var(--bg-main);border-radius:var(--radius-md)">
            <i class="fas fa-draw-polygon" style="font-size:60px;color:var(--text-muted);margin-bottom:15px"></i>
            <h5 style="margin-bottom:10px;color:#666">No Diagram Yet</h5>
            <p style="color:#888;margin-bottom:20px">Create your design using the integrated editor</p>
            <?php if ($artifact->canEdit()): ?>
            <a href="<?= Url::to(['default/artifact-editor', 'id' => $artifact->id]) ?>" class="btn-pf btn-pf-primary">
              <i class="fas fa-plus" style="margin-right:8px"></i> Create Design
            </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Linked Requirements -->
      <div class="pf-card mb-3">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span>Linked Requirements</span>
          <button class="btn-pf btn-pf-primary btn-pf-sm" data-bs-toggle="modal" data-bs-target="#linkReqModal"><i class="fas fa-link"></i> Link Requirement</button>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($artifact->requirementLinks)): ?>
          <div class="empty-state" style="padding:24px">
            <i class="fas fa-link"></i>
            <p>No requirements linked yet.</p>
          </div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="pf-table">
              <thead>
                <tr>
                  <th>Requirement ID</th>
                  <th>Title</th>
                  <th>Link Type</th>
                  <th style="width:60px"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($artifact->requirementLinks as $link): ?>
                <tr>
                  <td><span style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($link->requirement->req_id ?? '-') ?></span></td>
                  <td style="font-size:13px"><?= Html::encode($link->requirement->title ?? '-') ?></td>
                  <td style="font-size:12px"><?= ucfirst(str_replace('_', ' ', $link->link_type)) ?></td>
                  <td>
                    <button class="btn-pf btn-pf-secondary btn-pf-sm unlink-req" data-link-id="<?= $link->id ?>" title="Unlink"><i class="fas fa-times" style="color:var(--pf-danger)"></i></button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <!-- Artifact Details -->
      <div class="pf-card mb-3">
        <div class="pf-card-header">Artifact Details</div>
        <div class="pf-card-body">
          <div class="pf-form-group">
            <label class="pf-label">Artifact ID</label>
            <div style="font-weight:600;color:var(--pf-primary)"><?= Html::encode($artifact->getArtifactId()) ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Status</label>
            <div><?= $artifact->statusBadge ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Design Type</label>
            <div style="font-size:13px"><i class="fas <?= $artifact->getTypeIcon() ?>" style="margin-right:6px"></i><?= Html::encode($artifact->getTypeLabel()) ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Domain</label>
            <div style="font-size:13px"><?= ucfirst($artifact->design_domain) ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Version</label>
            <div style="font-size:13px"><?= Html::encode($artifact->version) ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Document Section</label>
            <div style="font-size:13px"><?= Html::encode($artifact->document_section ?: '-') ?></div>
          </div>
          <?php if ($artifact->description): ?>
          <div class="pf-form-group">
            <label class="pf-label">Description</label>
            <div style="font-size:13px;line-height:1.6"><?= nl2br(Html::encode($artifact->description)) ?></div>
          </div>
          <?php endif; ?>
          <div class="pf-form-group">
            <label class="pf-label">Created by</label>
            <div style="font-size:13px"><?= $artifact->createdBy ? Html::encode($artifact->createdBy->full_name) : '-' ?></div>
          </div>
          <div class="pf-form-group">
            <label class="pf-label">Last Updated</label>
            <div style="font-size:13px"><?= $artifact->updated_at ? date('d-m-Y H:i', strtotime($artifact->updated_at)) : '-' ?></div>
          </div>
          <?php if ($artifact->reviewedBy): ?>
          <div class="pf-form-group">
            <label class="pf-label">Reviewed by</label>
            <div style="font-size:13px"><?= Html::encode($artifact->reviewedBy->full_name) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($artifact->approvedBy): ?>
          <div class="pf-form-group">
            <label class="pf-label">Approved by</label>
            <div style="font-size:13px"><?= Html::encode($artifact->approvedBy->full_name) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($artifact->review_comments): ?>
          <div class="pf-form-group">
            <label class="pf-label">Review Comments</label>
            <div style="font-size:13px;background:var(--bg-main);padding:10px;border-radius:var(--radius-sm)"><?= Html::encode($artifact->review_comments) ?></div>
          </div>
          <?php endif; ?>

          <div class="d-flex flex-column gap-2 mt-3">
            <?php if ($artifact->canEdit()): ?>
            <a href="<?= Url::to(['default/artifact-edit', 'id' => $artifact->id]) ?>" class="btn-pf btn-pf-secondary" style="width:100%;justify-content:center"><i class="fas fa-edit"></i> Edit Details</a>
            <?php endif; ?>
            <?php if ($canReview && $artifact->status === 'submitted'): ?>
            <button class="btn-pf btn-pf-primary assign-review-btn" data-id="<?= $artifact->id ?>" style="width:100%;justify-content:center"><i class="fas fa-user-check"></i> Assign Reviewer</button>
            <?php endif; ?>
            <?php if ($canReview && $artifact->status === 'under_review'): ?>
            <button class="btn-pf btn-pf-success approve-artifact" data-id="<?= $artifact->id ?>" style="width:100%;justify-content:center"><i class="fas fa-check"></i> Approve</button>
            <button class="btn-pf btn-pf-danger reject-artifact" data-id="<?= $artifact->id ?>" style="width:100%;justify-content:center"><i class="fas fa-times"></i> Request Changes</button>
            <?php endif; ?>
            <?php if ($artifact->status === 'changes_requested'): ?>
            <a href="<?= Url::to(['default/artifact-editor', 'id' => $artifact->id]) ?>" class="btn-pf btn-pf-primary" style="width:100%;justify-content:center"><i class="fas fa-pen"></i> Edit & Re-submit</a>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Version History -->
      <div class="pf-card">
        <div class="pf-card-header d-flex align-items-center justify-content-between">
          <span>Version History</span>
          <?php if ($artifact->canEdit() && $artifact->diagram_xml): ?>
          <button class="btn-pf btn-pf-primary btn-pf-sm create-version" data-id="<?= $artifact->id ?>"><i class="fas fa-code-branch"></i> Create Version</button>
          <?php endif; ?>
        </div>
        <div class="pf-card-body p-0">
          <?php if (empty($versions)): ?>
          <div class="empty-state" style="padding:24px">
            <i class="fas fa-history"></i>
            <p>No version history yet.</p>
          </div>
          <?php else: ?>
          <div class="version-list">
            <?php foreach ($versions as $v): ?>
            <div class="version-item" style="padding:10px 14px;border-bottom:1px solid var(--card-border);display:flex;align-items:center;justify-content:space-between">
              <div>
                <div style="font-weight:500;font-size:13px">v<?= Html::encode($v->version) ?></div>
                <div style="font-size:11px;color:var(--text-muted)"><?= date('d-m-Y H:i', strtotime($v->created_at)) ?></div>
                <?php if ($v->change_notes): ?>
                <div style="font-size:11px;color:var(--text-muted);margin-top:2px"><?= Html::encode(mb_substr($v->change_notes, 0, 50)) ?></div>
                <?php endif; ?>
              </div>
              <div class="d-flex gap-1 align-items-center">
                <?= $v->statusBadge ?>
                <?php if ($artifact->canEdit()): ?>
                <button class="btn-pf btn-pf-secondary btn-pf-sm restore-version" data-id="<?= $v->id ?>" title="Restore this version"><i class="fas fa-undo"></i></button>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Link Requirement Modal -->
<div class="modal fade" id="linkReqModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px">Link Requirement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px">
        <div class="pf-form-group">
          <label class="pf-label">Requirement</label>
          <select id="linkReqSelect" class="pf-select">
            <option value="">Select Requirement</option>
            <?php foreach ($linkedReqs as $r): ?>
            <option value="<?= $r->id ?>"><?= Html::encode($r->req_id . ' - ' . mb_substr($r->title, 0, 50)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="pf-form-group">
          <label class="pf-label">Link Type</label>
          <select id="linkTypeSelect" class="pf-select">
            <option value="implements">Implements</option>
            <option value="derived_from">Derived From</option>
            <option value="related_to">Related To</option>
          </select>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
        <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn-pf btn-pf-primary" id="linkReqBtn"><i class="fas fa-link"></i> Link</button>
      </div>
    </div>
  </div>
</div>

<!-- Review Action Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px" id="reviewModalTitle">Review Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px">
        <input type="hidden" id="reviewArtifactId" value="">
        <input type="hidden" id="reviewAction" value="">
        <div class="pf-form-group">
          <label class="pf-label">Comments <span class="required">*</span></label>
          <textarea id="reviewComments" class="pf-textarea" rows="4" placeholder="Provide review comments..."></textarea>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
        <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn-pf" id="reviewSubmitBtn">Submit</button>
      </div>
    </div>
  </div>
</div>

<!-- Assign Reviewer Modal -->
<div class="modal fade" id="assignReviewModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px">Assign Reviewer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px">
        <input type="hidden" id="assignArtifactId" value="">
        <div class="pf-form-group">
          <label class="pf-label">Select Reviewer <span class="required">*</span></label>
          <select id="reviewerSelect" class="pf-select">
            <option value="">Select Reviewer</option>
            <?php foreach ($members as $m): ?>
            <option value="<?= $m['id'] ?>"><?= Html::encode($m['full_name']) ?> (<?= strtoupper($m['role_in_project']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
        <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn-pf btn-pf-primary" id="assignReviewBtn"><i class="fas fa-user-check"></i> Assign</button>
      </div>
    </div>
  </div>
</div>

<!-- Version Create Modal -->
<div class="modal fade" id="versionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius-md)">
      <div class="modal-header" style="border-bottom:1px solid var(--card-border);padding:16px 20px">
        <h5 class="modal-title" style="font-size:15px">Create New Version</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px">
        <input type="hidden" id="versionArtifactId" value="">
        <div class="pf-form-group">
          <label class="pf-label">Change Notes</label>
          <textarea id="versionNotes" class="pf-textarea" rows="3" placeholder="Describe what changed in this version..."></textarea>
        </div>
      </div>
      <div class="modal-footer" style="border-top:1px solid var(--card-border);padding:12px 20px">
        <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn-pf btn-pf-primary" id="versionSubmitBtn"><i class="fas fa-code-branch"></i> Create Version</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Submit for review
  document.querySelectorAll('.submit-artifact').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var id = this.dataset.id;
      fetch('<?= Url::to(["default/artifact-submit"]) ?>?id=' + id, { method: 'POST', credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data.success) { location.reload(); }
          else { alert(data.error || 'Error submitting artifact.'); }
        });
    });
  });

  // Assign reviewer button
  document.querySelectorAll('.assign-review-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.getElementById('assignArtifactId').value = this.dataset.id;
      document.getElementById('reviewerSelect').value = '';
      new bootstrap.Modal(document.getElementById('assignReviewModal')).show();
    });
  });

  // Assign review submit
  document.getElementById('assignReviewBtn').addEventListener('click', function() {
    var artifactId = document.getElementById('assignArtifactId').value;
    var reviewerId = document.getElementById('reviewerSelect').value;
    if (!reviewerId) { alert('Please select a reviewer.'); return; }

    var fd = new FormData();
    fd.append('artifact_id', artifactId);
    fd.append('reviewer_id', reviewerId);

    fetch('<?= Url::to(["default/artifact-assign-review"]) ?>', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (data.success) { location.reload(); }
      else { alert(data.error || 'Error assigning reviewer.'); }
    });
  });

  // Approve artifact
  document.querySelectorAll('.approve-artifact').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.getElementById('reviewArtifactId').value = this.dataset.id;
      document.getElementById('reviewAction').value = 'approve';
      document.getElementById('reviewModalTitle').textContent = 'Approve Artifact';
      document.getElementById('reviewSubmitBtn').className = 'btn-pf btn-pf-success';
      document.getElementById('reviewComments').value = '';
      new bootstrap.Modal(document.getElementById('reviewModal')).show();
    });
  });

  // Reject artifact
  document.querySelectorAll('.reject-artifact').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.getElementById('reviewArtifactId').value = this.dataset.id;
      document.getElementById('reviewAction').value = 'reject';
      document.getElementById('reviewModalTitle').textContent = 'Request Changes';
      document.getElementById('reviewSubmitBtn').className = 'btn-pf btn-pf-danger';
      document.getElementById('reviewComments').value = '';
      new bootstrap.Modal(document.getElementById('reviewModal')).show();
    });
  });

  // Review submit
  document.getElementById('reviewSubmitBtn').addEventListener('click', function() {
    var id = document.getElementById('reviewArtifactId').value;
    var action = document.getElementById('reviewAction').value;
    var comments = document.getElementById('reviewComments').value;
    if (!comments) { alert('Please provide comments.'); return; }

    var fd = new FormData();
    fd.append('artifact_id', id);
    fd.append('action', action);
    fd.append('comments', comments);

    fetch('<?= Url::to(['default/artifact-review-action']) ?>', { method: 'POST', body: fd })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) { location.reload(); }
        else { alert(data.error || 'Error processing review.'); }
      });
  });

  // Link requirement
  document.getElementById('linkReqBtn').addEventListener('click', function() {
    var reqId = document.getElementById('linkReqSelect').value;
    var linkType = document.getElementById('linkTypeSelect').value;
    if (!reqId) { alert('Please select a requirement.'); return; }

    var fd = new FormData();
    fd.append('artifact_id', '<?= $artifact->id ?>');
    fd.append('req_id', reqId);
    fd.append('link_type', linkType);

    fetch('<?= Url::to(['default/artifact-link-requirement']) ?>', { method: 'POST', body: fd })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) { location.reload(); }
        else { alert(data.error || 'Error linking requirement.'); }
      });
  });

  // Unlink requirement
  document.querySelectorAll('.unlink-req').forEach(function(btn) {
    btn.addEventListener('click', function() {
      if (!confirm('Unlink this requirement?')) return;
      var fd = new FormData();
      fd.append('link_id', this.dataset.linkId);

      fetch('<?= Url::to(['default/artifact-unlink-requirement']) ?>', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data.success) { location.reload(); }
          else { alert(data.error || 'Error unlinking requirement.'); }
        });
    });
  });

  // Create version
  document.querySelectorAll('.create-version').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.getElementById('versionArtifactId').value = this.dataset.id;
      document.getElementById('versionNotes').value = '';
      new bootstrap.Modal(document.getElementById('versionModal')).show();
    });
  });

  document.getElementById('versionSubmitBtn').addEventListener('click', function() {
    var fd = new FormData();
    fd.append('artifact_id', document.getElementById('versionArtifactId').value);
    fd.append('change_notes', document.getElementById('versionNotes').value);

    fetch('<?= Url::to(['default/artifact-version-create']) ?>', { method: 'POST', body: fd })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) { location.reload(); }
        else { alert(data.error || 'Error creating version.'); }
      });
  });

  // Restore version
  document.querySelectorAll('.restore-version').forEach(function(btn) {
    btn.addEventListener('click', function() {
      if (!confirm('Restore this version? Current changes will be overwritten.')) return;
      fetch('<?= Url::to(['default/artifact-version-restore']) ?>?id=' + this.dataset.id, { method: 'POST' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data.success) { location.reload(); }
          else { alert(data.error || 'Error restoring version.'); }
        });
    });
  });
});
</script>
