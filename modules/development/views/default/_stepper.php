<?php
/**
 * Horizontal workflow step indicator (deployment module copy of testing's stepper).
 *
 * @var array $steps   Array of step label strings (required)
 * @var int   $current Index of the current step (0-based)
 * @var array $states  Optional per-step state overrides: 'done' | 'current' | 'todo' | 'attention'
 */
use yii\helpers\Html;

$steps = $steps ?? [];
$current = isset($current) ? (int)$current : 0;
$states = $states ?? [];
?>
<div class="pf-card mb-3">
  <div class="pf-card-body py-3">
    <div class="wf-stepper">
      <?php foreach ($steps as $i => $label): ?>
        <?php
        $state = $states[$i] ?? ($i < $current ? 'done' : ($i === $current ? 'current' : 'todo'));
        ?>
        <div class="wf-step <?= $state ?>">
          <div class="wf-step-dot">
            <?php if ($state === 'done'): ?>
              <i class="fas fa-check"></i>
            <?php else: ?>
              <?= $i + 1 ?>
            <?php endif; ?>
          </div>
          <div class="wf-step-label"><?= Html::encode($label) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
