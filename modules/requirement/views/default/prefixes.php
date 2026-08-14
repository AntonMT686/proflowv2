<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Tag Prefixes';
$this->params['breadcrumbs'] = [['label' => 'Requirements'], ['label' => 'Tag Prefixes']];
?>
<div class="requirement-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Tag Prefixes</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> &middot; Configure auto-numbering prefixes for requirement tags</p>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-5">
      <div class="pf-card">
        <div class="pf-card-header"><span><?= Yii::$app->request->get('edit') ? 'Edit Prefix' : 'Add Prefix' ?></span></div>
        <div class="pf-card-body">
          <?php
          $editId = Yii::$app->request->get('edit');
          $editRow = null;
          if ($editId) {
            foreach ($prefixes as $p) { if ($p['id'] == $editId) { $editRow = $p; break; } }
          }
          ?>
          <form method="post">
            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
            <?php if ($editRow): ?>
            <?= Html::hiddenInput('id', $editRow['id']) ?>
            <?php endif; ?>
            <div class="mb-3">
              <label class="form-label">Prefix</label>
              <input type="text" name="prefix" class="form-control" value="<?= $editRow ? Html::encode($editRow['prefix']) : '' ?>" placeholder="e.g. DOCSRSREQ" required pattern="[A-Za-z][A-Za-z0-9]*" style="text-transform:uppercase">
              <div class="form-text">Uppercase letters and numbers only. Must start with a letter.</div>
            </div>
            <div class="mb-3">
              <label class="form-label">Description</label>
              <input type="text" name="description" class="form-control" value="<?= $editRow ? Html::encode($editRow['description']) : '' ?>" placeholder="e.g. Document Review System Requirement">
            </div>
            <div class="mb-3">
              <label class="checkbox-label">
                <input type="checkbox" name="is_default" value="1" <?= $editRow && $editRow['is_default'] ? 'checked' : '' ?>>
                Default prefix (auto-selected when tagging)
              </label>
            </div>
            <div class="mb-3">
              <label class="form-label">Next Number</label>
              <input type="number" name="next_number" class="form-control" value="<?= $editRow ? Html::encode($editRow['next_number']) : '1' ?>" min="1" disabled>
              <div class="form-text">Automatically incremented. Set initial value before first use.</div>
            </div>
            <div class="d-flex gap-2">
              <button type="submit" class="btn-pf btn-pf-primary"><?= $editRow ? 'Update' : 'Create' ?></button>
              <?php if ($editRow): ?>
              <a href="<?= Url::to(['prefixes']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-md-7">
      <div class="pf-card">
        <div class="pf-card-header"><span>Existing Prefixes</span></div>
        <div class="pf-card-body p-0">
          <?php if (empty($prefixes)): ?>
          <div class="empty-state">
            <i class="fas fa-tags"></i>
            <p>No prefixes defined yet. Add your first prefix to get started.</p>
          </div>
          <?php else: ?>
          <table class="table-pf">
            <thead>
              <tr><th>Prefix</th><th>Description</th><th>Next #</th><th>Default</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($prefixes as $p): ?>
              <tr>
                <td><strong><?= Html::encode($p['prefix']) ?></strong></td>
                <td><?= Html::encode($p['description'] ?: '-') ?></td>
                <td><?= $p['next_number'] ?></td>
                <td><?= $p['is_default'] ? '<span class="badge bg-primary">Default</span>' : '' ?></td>
                <td>
                  <a href="<?= Url::to(['prefixes', 'edit' => $p['id']]) ?>" class="btn-pf btn-pf-sm btn-pf-secondary"><i class="fas fa-pen"></i></a>
                  <form method="post" style="display:inline" onsubmit="return confirm('Delete prefix <?= Html::encode($p['prefix']) ?>?')">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <?= Html::hiddenInput('delete_id', $p['id']) ?>
                    <button type="submit" class="btn-pf btn-pf-sm btn-pf-danger"><i class="fas fa-trash"></i></button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>

      <div class="pf-card mt-3">
        <div class="pf-card-header"><span>How Prefixes Work</span></div>
        <div class="pf-card-body" style="font-size:13px;line-height:1.6">
          <p>Tag prefixes define the naming convention for auto-numbered requirement tags.</p>
          <ul>
            <li>Each prefix creates tags in the format <code>PREFIX-N</code> (e.g. <code>DOCSRSREQ-1</code>, <code>DOCSRSREQ-42</code>)</li>
            <li>The <strong>Next Number</strong> is automatically incremented each time a tag is created</li>
            <li>Set the <strong>Default</strong> prefix to auto-select it in the tagging plugin</li>
            <li>Initial <code>next_number</code> should be set before first use based on existing requirements</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>
