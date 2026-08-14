<?php
/** @var yii\web\View $this */
/** @var array $projects */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Select Project';
?>

<div class="auth-wrap">
  <div class="auth-card" style="max-width:560px">
    <div class="auth-logo">
      <div class="brand-icon-lg"><i class="fas fa-folder-open"></i></div>
      <div class="auth-title">Select Project</div>
      <div class="auth-sub">Welcome back! Choose a project to continue.</div>
    </div>

    <?php foreach ($projects as $project): ?>
    <?= Html::beginForm(['/site/select-project'], 'post') ?>
    <?= Html::hiddenInput('project_id', $project->id) ?>
    <button type="submit" style="width:100%;background:none;border:none;text-align:left;cursor:pointer;margin-bottom:10px">
      <div style="display:flex;align-items:center;gap:14px;padding:14px;border:1.5px solid var(--border);border-radius:10px;transition:border-color .15s;background:#fff" onmouseover="this.style.borderColor='#3B4FE8'" onmouseout="this.style.borderColor='var(--border)'">
        <div style="width:44px;height:44px;border-radius:8px;background:linear-gradient(135deg,#3B4FE8,#6C63FF);color:#fff;font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">
          <?= substr($project->code, -3) ?>
        </div>
        <div style="flex:1">
          <div style="font-weight:700;font-size:14px"><?= Html::encode($project->name) ?></div>
          <div style="font-size:12px;color:var(--muted)"><?= Html::encode($project->code) ?> · <?= Html::encode($project->client_name ?? '') ?></div>
          <div style="margin-top:6px">
            <div style="height:4px;background:#e9ecef;border-radius:2px;width:200px;overflow:hidden;display:inline-block">
              <div style="height:100%;width:<?= $project->progress ?>%;background:#3B4FE8;border-radius:2px"></div>
            </div>
            <span style="font-size:11px;color:var(--muted);margin-left:8px"><?= $project->progress ?>% complete</span>
          </div>
        </div>
        <?= $project->getStatusBadge() ?>
      </div>
    </button>
    <?= Html::endForm() ?>
    <?php endforeach; ?>

    <?php if (empty($projects)): ?>
    <div style="text-align:center;padding:32px 0;color:var(--muted)">
      <i class="fas fa-folder-open" style="font-size:40px;opacity:.3;margin-bottom:12px;display:block"></i>
      <p style="font-size:13px">No projects assigned yet.</p>
    </div>
    <?php endif; ?>

    <div style="margin-top:16px;text-align:center">
      <?= Html::a('<i class="fas fa-sign-out-alt me-1"></i>Logout', ['/site/logout'],
        ['data-method' => 'post', 'style' => 'font-size:12px;color:var(--muted);text-decoration:none']
      ) ?>
    </div>
  </div>
</div>
