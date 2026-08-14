<?php
/**
 * Consistent development-module page header (registers the shared workflow stylesheet).
 *
 * @var string $title         Page title (required)
 * @var string $subtitle      Optional subtitle
 * @var array  $breadcrumbs   Array of ['label' => ..., 'url' => ...] — last item should have no url.
 *                            A "Development" crumb linking to default/index is prepended automatically.
 * @var string $actionsHtml   Optional raw HTML with contextual action buttons
 */
use yii\helpers\Html;
use yii\helpers\Url;

// Register the workflow stylesheet once (Yii dedupes by URL, so this is harmless on repeat).
Yii::$app->view->registerCssFile('@web/css/testing-workflow.css', ['depends' => []]);

$crumbs = [['label' => 'Development', 'url' => ['default/index']]];
if (!empty($breadcrumbs)) {
    foreach ($breadcrumbs as $bc) {
        $crumbs[] = $bc;
    }
}
?>
<div class="page-header d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <nav class="wf-breadcrumb" aria-label="breadcrumb">
      <?php foreach ($crumbs as $i => $crumb): ?>
        <?php if ($i > 0): ?><i class="fas fa-chevron-right wf-crumb-sep"></i><?php endif; ?>
        <?php if (!empty($crumb['url']) && $i < count($crumbs) - 1): ?>
          <a href="<?= Url::to($crumb['url']) ?>"><?= Html::encode($crumb['label']) ?></a>
        <?php else: ?>
          <span class="wf-crumb-current"><?= Html::encode($crumb['label']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <h4 class="page-title mb-0"><?= Html::encode($title) ?></h4>
    <?php if (!empty($subtitle)): ?>
      <p class="page-subtitle mb-0"><?= $subtitle ?></p>
    <?php endif; ?>
  </div>
  <?php if (!empty($actionsHtml)): ?>
    <div class="d-flex align-items-center gap-2 flex-wrap"><?= $actionsHtml ?></div>
  <?php endif; ?>
</div>
