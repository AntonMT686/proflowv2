<?php
/** @var \app\models\User $user */
/** @var string $title */
/** @var string $message */
/** @var string|null $module */
/** @var string|null $entityType */
/** @var string|null $entityId */
/** @var string|null $projectName */
/** @var string|null $actionUrl */
/** @var array $data */
use yii\helpers\Html;
use yii\helpers\Url;

$absoluteUrl = null;
if ($actionUrl) {
    $absoluteUrl = strpos($actionUrl, 'http') === 0 ? $actionUrl : Url::to($actionUrl, true);
}
$hasContext = $module || $entityId || $projectName || !empty($data['old_status']) || !empty($data['new_status']);
?><div style="max-width:600px;margin:40px auto;font-family:Arial,sans-serif;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.1)">
  <div style="background:#185FA5;padding:24px 32px;text-align:center">
    <h2 style="color:#fff;margin:0;font-size:20px"><?= Html::encode($title) ?></h2>
  </div>
  <div style="padding:32px">
    <p style="font-size:15px;color:#333;margin:0 0 16px">Hi <strong><?= Html::encode($user->full_name) ?></strong>,</p>
    <p style="font-size:14px;color:#555;margin:0 0 20px;line-height:1.6"><?= Html::encode(strip_tags($message)) ?></p>

    <?php if ($hasContext): ?>
    <table style="width:100%;border-collapse:collapse;margin:0 0 20px;font-size:13px">
      <?php if ($projectName): ?>
      <tr><td style="padding:6px 10px;color:#999;width:130px;border-bottom:1px solid #eee">Project</td>
          <td style="padding:6px 10px;color:#333;border-bottom:1px solid #eee"><?= Html::encode($projectName) ?></td></tr>
      <?php endif; ?>
      <?php if ($module): ?>
      <tr><td style="padding:6px 10px;color:#999;border-bottom:1px solid #eee">Module</td>
          <td style="padding:6px 10px;color:#333;border-bottom:1px solid #eee"><?= Html::encode(ucfirst($module)) ?></td></tr>
      <?php endif; ?>
      <?php if ($entityId): ?>
      <tr><td style="padding:6px 10px;color:#999;border-bottom:1px solid #eee">Record</td>
          <td style="padding:6px 10px;color:#333;border-bottom:1px solid #eee"><?= Html::encode(($entityType ? ucwords(str_replace('_', ' ', $entityType)) . ' ' : '') . $entityId) ?></td></tr>
      <?php endif; ?>
      <?php if (!empty($data['old_status']) || !empty($data['new_status'])): ?>
      <tr><td style="padding:6px 10px;color:#999;border-bottom:1px solid #eee">Status Change</td>
          <td style="padding:6px 10px;color:#333;border-bottom:1px solid #eee">
            <?= Html::encode(ucwords(str_replace('_', ' ', $data['old_status'] ?? '—'))) ?>
            &rarr; <strong><?= Html::encode(ucwords(str_replace('_', ' ', $data['new_status'] ?? '—'))) ?></strong>
          </td></tr>
      <?php endif; ?>
    </table>
    <?php endif; ?>

    <?php if ($absoluteUrl): ?>
    <a href="<?= Html::encode($absoluteUrl) ?>" style="display:inline-block;background:#185FA5;color:#fff;padding:10px 24px;border-radius:6px;text-decoration:none;font-size:14px">View in ProFlow</a>
    <?php endif; ?>

    <hr style="border:none;border-top:1px solid #eee;margin:24px 0">
    <p style="font-size:12px;color:#999;margin:0">This is an automated notification from ProFlow. Please do not reply to this email.</p>
  </div>
</div>
