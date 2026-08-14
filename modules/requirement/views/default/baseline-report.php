<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Baseline Report - <?= Html::encode($baseline->baseline_name) ?></title>
  <style>
    @page { margin: 20mm 15mm; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #222; line-height: 1.5; }
    .header { text-align: center; padding: 30px 0 20px; border-bottom: 3px solid #185FA5; margin-bottom: 25px; }
    .header h1 { font-size: 24px; color: #185FA5; margin-bottom: 5px; }
    .header p { font-size: 14px; color: #666; }
    .meta { display: flex; gap: 40px; margin-bottom: 25px; }
    .meta-item { font-size: 13px; }
    .meta-item strong { display: block; font-size: 11px; color: #888; text-transform: uppercase; letter-spacing: 0.5px; }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th { background: #185FA5; color: #fff; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; padding: 8px 10px; text-align: left; }
    td { padding: 7px 10px; border-bottom: 1px solid #e0e0e0; font-size: 12px; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 11px; font-weight: 600; }
    .badge-functional { background: #e3f2fd; color: #1565c0; }
    .badge-non_functional { background: #fce4ec; color: #c62828; }
    .badge-business { background: #e8f5e9; color: #2e7d32; }
    .badge-technical { background: #f3e5f5; color: #6a1b9a; }
    .summary { display: flex; gap: 20px; margin: 20px 0; }
    .summary-card { flex: 1; padding: 15px; border: 1px solid #e0e0e0; border-radius: 6px; text-align: center; }
    .summary-card .num { font-size: 28px; font-weight: 700; color: #185FA5; }
    .summary-card .label { font-size: 11px; color: #888; text-transform: uppercase; }
    .footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 11px; color: #999; text-align: center; }
    @media print {
      .no-print { display: none; }
      body { font-size: 12px; }
    }
  </style>
</head>
<body>

<div class="no-print" style="text-align:right;margin-bottom:15px">
  <button onclick="window.print()" style="padding:8px 20px;background:#185FA5;color:#fff;border:none;border-radius:4px;cursor:pointer">Print / PDF</button>
</div>

<div class="header">
  <h1>Baseline Summary Report</h1>
  <p><?= Html::encode($project->name) ?></p>
</div>

<div class="meta">
  <div class="meta-item">
    <strong>Baseline Name</strong>
    <?= Html::encode($baseline->baseline_name) ?>
  </div>
  <div class="meta-item">
    <strong>Version</strong>
    v<?= Html::encode($baseline->version) ?>
  </div>
  <div class="meta-item">
    <strong>Date</strong>
    <?= date('d-m-Y', strtotime($baseline->baselined_at)) ?>
  </div>
  <div class="meta-item">
    <strong>Type</strong>
    Historical Snapshot
  </div>
  <div class="meta-item">
    <strong>Total Requirements</strong>
    <?= count($items) ?>
  </div>
</div>

<div class="summary">
  <?php
    $total = count($items);
    $func = count(array_filter($items, fn($i) => $i->req_type === 'functional'));
    $highP = count(array_filter($items, fn($i) => $i->priority === 'high' || $i->priority === 'critical'));
  ?>
  <div class="summary-card">
    <div class="num"><?= $total ?></div>
    <div class="label">Total Requirements</div>
  </div>
  <div class="summary-card">
    <div class="num"><?= $func ?></div>
    <div class="label">Functional</div>
  </div>
  <div class="summary-card">
    <div class="num"><?= $total - $func ?></div>
    <div class="label">Non-Functional</div>
  </div>
  <div class="summary-card">
    <div class="num"><?= $highP ?></div>
    <div class="label">High Priority</div>
  </div>
</div>

<?php if ($items): ?>
<table>
  <thead>
    <tr>
      <th style="width:80px">Req ID</th>
      <th>Title</th>
      <th style="width:100px">Type</th>
      <th style="width:70px">Priority</th>
      <th style="width:80px">Risk</th>
      <th style="width:80px">Complexity</th>
      <th style="width:60px">Est.</th>
    </tr>
  </thead>
  <tbody>
    <?php $totalEst = 0; ?>
    <?php foreach ($items as $i): ?>
    <?php $totalEst += (float)$i->estimation; ?>
    <tr>
      <td style="font-weight:600"><?= Html::encode($i->req_id) ?></td>
      <td><?= Html::encode($i->title) ?></td>
      <td><span class="badge badge-<?= $i->req_type ?>"><?= ucfirst(str_replace('_', ' ', $i->req_type)) ?></span></td>
      <td><span class="badge" style="background:<?= ['low'=>'#28a745','medium'=>'#17a2b8','high'=>'#ffc107','critical'=>'#dc3545'][$i->priority] ?? '#6c757d' ?>;color:#fff"><?= ucfirst($i->priority) ?></span></td>
      <td><?= ucfirst($i->risk_level ?: 'N/A') ?></td>
      <td><?= ucfirst($i->complexity ?: 'N/A') ?></td>
      <td style="text-align:right"><?= $i->estimation ? number_format($i->estimation, 1) : '-' ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr style="font-weight:700">
      <td colspan="6" style="text-align:right">Total Estimated Hours:</td>
      <td style="text-align:right"><?= number_format($totalEst, 1) ?></td>
    </tr>
  </tfoot>
</table>
<?php else: ?>
<p style="text-align:center;padding:40px;color:#999">No requirements in this baseline.</p>
<?php endif; ?>

<div class="footer">
  Generated on <?= date('d-m-Y H:i') ?> &middot; ProFlow Requirements Module
</div>

</body>
</html>
