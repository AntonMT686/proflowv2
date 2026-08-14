<?php
/** @var yii\web\View $this */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'No Project Selected';
$this->params['breadcrumbs'] = [['label' => 'Dashboard']];
?>
<div class="empty-state" style="min-height:50vh">
  <i class="fas fa-folder-open"></i>
  <h5 style="color:var(--text-primary);margin-bottom:8px">No Project Selected</h5>
  <p>Please select a project to continue.</p>
  <a href="<?= Url::to(['site/select-project']) ?>" class="btn-pf btn-pf-primary" style="margin-top:8px">
    <i class="fas fa-exchange-alt"></i>Select Project
  </a>
</div>
