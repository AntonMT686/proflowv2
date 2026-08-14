<?php
/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var array $projects */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Request Access';
$this->params['breadcrumbs'][] = ['label' => 'Dashboard', 'url' => ['dashboard/guest']];
$this->params['breadcrumbs'][] = 'Request Access';

$selectedProjectId = Yii::$app->request->get('project_id');
?>
<div class="request-access-page">
  <div class="page-header">
    <h4 class="mb-1">Request Project Access</h4>
    <p class="text-muted mb-0">Submit a request to join a project.</p>
  </div>

  <div class="pf-card" style="max-width:600px">
    <div class="pf-card-body">
      <form method="post" action="<?= Url::to(['site/request-access']) ?>">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Project <span class="text-danger">*</span></label>
          <select name="project_id" class="pf-select" required>
            <option value="">-- Select Project --</option>
            <?php foreach ($projects as $p): ?>
            <option value="<?= $p->id ?>" <?= $selectedProjectId == $p->id ? 'selected' : '' ?>>
              <?= Html::encode($p->name) ?> (<?= Html::encode($p->code) ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Requested Role</label>
          <select name="requested_role" class="pf-select">
            <option value="developer">Developer</option>
            <option value="tester">Tester</option>
            <option value="designer">Designer</option>
            <option value="ba">Business Analyst</option>
          </select>
        </div>

        <div class="pf-field-group mb-3">
          <label class="pf-label">Message (optional)</label>
          <textarea name="message" class="pf-textarea" rows="3" placeholder="Why do you need access?"></textarea>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn-pf btn-pf-primary">
            <i class="fas fa-paper-plane"></i> Submit Request
          </button>
          <a href="<?= Url::to(['dashboard/guest']) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
