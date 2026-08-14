<?php
/**
 * Highlighted "current state → next action" guidance card (deployment module copy).
 *
 * @var string $stateText   Short label for the current state (e.g. "Plan is a draft")
 * @var string $actionText  Next action headline / CTA label
 * @var string|array $actionUrl Optional url for the CTA link
 * @var string $actionHtml  Optional raw HTML replacing the CTA link
 * @var string $description Optional explanatory text
 */
use yii\helpers\Html;
use yii\helpers\Url;
?>
<div class="next-action-card">
  <div>
    <?php if (!empty($stateText)): ?>
      <div class="next-action-state"><i class="fas fa-map-marker-alt me-1"></i>Current State: <?= Html::encode($stateText) ?></div>
    <?php endif; ?>
    <?php if (!empty($actionText)): ?>
      <div class="next-action-text">Next: <?= Html::encode($actionText) ?></div>
    <?php endif; ?>
    <?php if (!empty($description)): ?>
      <div class="next-action-desc"><?= Html::encode($description) ?></div>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if (!empty($actionHtml)): ?>
      <?= $actionHtml ?>
    <?php elseif (!empty($actionUrl) && !empty($actionText)): ?>
      <a href="<?= Url::to($actionUrl) ?>" class="btn btn-pf btn-pf-primary btn-lg">
        <i class="fas fa-arrow-right"></i> <?= Html::encode($actionText) ?>
      </a>
    <?php endif; ?>
  </div>
</div>
