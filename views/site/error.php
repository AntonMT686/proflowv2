<?php
/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */
/** @var \Exception $exception */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $name;
?>
<div class="site-error" style="min-height:50vh;display:flex;align-items:center;justify-content:center">
  <div class="empty-state">
    <i class="fas fa-exclamation-triangle" style="color:var(--pf-danger)"></i>
    <h5 style="color:var(--text-primary);margin-bottom:8px"><?= Html::encode($name) ?></h5>
    <p><?= nl2br(Html::encode($message)) ?></p>
    <p style="font-size:12px;color:var(--text-muted);margin-top:16px">The above error occurred while the Web server was processing your request. Please contact us if you think this is a server error.</p>
    <a href="<?= Url::to(['/dashboard/index']) ?>" class="btn-pf btn-pf-primary" style="margin-top:8px"><i class="fas fa-home"></i>Go to Dashboard</a>
  </div>
</div>
