<?php
/** @var yii\web\View $this */
/** @var string $content */

use yii\helpers\Html;

$this->registerCssFile('https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css');
$this->registerCssFile('https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.0/css/all.min.css');
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
$this->registerCssFile(\yii\helpers\Url::base() . '/css/proflow.css');
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= Html::encode($this->title) ?> | ProFlow</title>
    <?php $this->head() ?>
    <style>
      :root{--pf-primary:#3B4FE8;--bg:#F4F6FB;--card:#fff;--border:#e8ecf0;--text:#1a1d2e;--muted:#6c757d;--font:'Inter',sans-serif;--r:10px;--r-sm:6px}
      body{font-family:var(--font);background:linear-gradient(135deg,#1A1D2E 0%,#252840 50%,#1a2a4a 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
      .auth-wrap{width:100%;display:flex;align-items:center;justify-content:center}
      .auth-card{background:#fff;border-radius:16px;padding:40px;width:100%;max-width:440px;box-shadow:0 20px 60px rgba(0,0,0,.3)}
      .auth-logo{text-align:center;margin-bottom:28px}
      .brand-icon-lg{width:56px;height:56px;background:var(--pf-primary);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:24px;margin:0 auto 12px}
      .auth-title{font-size:24px;font-weight:800;color:var(--text)}
      .auth-sub{color:var(--muted);font-size:13px;margin-top:4px}
      .pf-fg{margin-bottom:16px}
      .pf-lbl{display:block;font-size:11px;font-weight:700;color:var(--muted);margin-bottom:5px;text-transform:uppercase;letter-spacing:.04em}
      .pf-inp{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--r-sm);font-size:13px;font-family:var(--font);background:var(--card);color:var(--text);outline:none;transition:border-color .15s,box-shadow .15s}
      .pf-inp:focus{border-color:var(--pf-primary);box-shadow:0 0 0 3px rgba(59,79,232,.1)}
      .btn-pf{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:var(--r-sm);font-size:13px;font-weight:600;cursor:pointer;border:1.5px solid transparent;text-decoration:none;transition:all .15s;font-family:var(--font)}
      .btn-pf.prim{background:var(--pf-primary);color:#fff;border-color:var(--pf-primary)}
      .btn-pf.prim:hover{background:#2a3bc7}
      .w-100{width:100%}.justify-content-center{justify-content:center!important}
      .me-1{margin-right:4px}.me-2{margin-right:8px}
      .field-loginform-username .help-block,.field-loginform-password .help-block{color:#DC3545;font-size:11.5px;margin-top:3px}
    </style>
</head>
<body>
<?php $this->beginBody() ?>
<?= $content ?>
<?php $this->registerJsFile('https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js') ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
