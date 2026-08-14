<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Resolve Issue';
$this->params['breadcrumbs'][] = ['label' => 'Maintenance', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Resolve';
?>
<div class="report-page" style="max-width:700px">
  <div class="page-header">
    <h4 class="page-title mb-0"><i class="fas fa-check-circle" style="color:#198754"></i> Resolve Issue</h4>
    <p class="page-subtitle">#<?= $model->id ?> &middot; <?= Html::encode($model->title) ?></p>
  </div>

  <div class="pf-card">
    <div class="pf-card-body">
      <form method="post">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

        <div class="pf-form-group">
          <label class="pf-label">Root Cause <span class="required">*</span></label>
          <textarea name="root_cause" class="pf-textarea" rows="3" placeholder="Describe the root cause of the issue..."><?= Html::encode($model->root_cause) ?></textarea>
        </div>

        <div class="pf-form-group">
          <label class="pf-label">Resolution <span class="required">*</span></label>
          <textarea name="resolution" class="pf-textarea" rows="4" placeholder="Describe the resolution applied..."><?= Html::encode($model->resolution) ?></textarea>
        </div>

        <div class="mt-3">
          <button type="submit" class="btn-pf btn-pf-success"><i class="fas fa-check"></i> Mark Resolved</button>
          <a href="<?= Url::to(['view', 'id' => $model->id]) ?>" class="btn-pf btn-pf-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
