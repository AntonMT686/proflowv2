<?php
use yii\helpers\Html;
?>
<div style="padding:12px">
  <div class="d-flex justify-content-between mb-3">
    <div>
      <strong><?= Html::encode($f2->file_name) ?></strong>
      <span class="badge bg-secondary">v<?= $f1->version ?> → v<?= $f2->version ?></span>
    </div>
    <div>
      <span style="color:var(--pf-success)">+<?= (int)$f2->added_lines ?></span>
      <span style="color:var(--pf-danger)" class="ms-2">-<?= (int)$f2->deleted_lines ?></span>
      <?php if ($f2->commit_hash): ?><code class="ms-2" style="font-size:11px"><?= Html::encode(mb_substr($f2->commit_hash, 0, 8)) ?></code><?php endif; ?>
    </div>
  </div>

  <?php if ($f2->commit_message): ?>
  <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;padding:8px 12px;background:var(--bg-main);border-radius:var(--radius-sm)">
    <i class="fas fa-quote-left me-1"></i><?= Html::encode($f2->commit_message) ?>
  </div>
  <?php endif; ?>

  <?php if ($f2->content_diff): ?>
  <pre style="background:#1a1d2e;color:#e0e0e0;padding:16px;border-radius:var(--radius-sm);overflow-x:auto;font-size:11px;line-height:1.6"><?= Html::encode($f2->content_diff) ?></pre>
  <?php else: ?>
  <div style="text-align:center;padding:32px;color:var(--text-muted)">
    <i class="fas fa-file-code" style="font-size:32px;opacity:0.3;display:block;margin-bottom:8px"></i>
    <p>No diff content available for this version.</p>
  </div>
  <?php endif; ?>
</div>
