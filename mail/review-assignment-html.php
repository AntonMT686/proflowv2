<?php
/** @var \app\models\User $user */
/** @var string $title */
/** @var string $message */
?><div style="max-width:600px;margin:40px auto;font-family:Arial,sans-serif;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.1)">
  <div style="background:#185FA5;padding:24px 32px;text-align:center">
    <h2 style="color:#fff;margin:0;font-size:20px"><?= \yii\helpers\Html::encode($title) ?></h2>
  </div>
  <div style="padding:32px">
    <p style="font-size:15px;color:#333;margin:0 0 16px">Hi <strong><?= \yii\helpers\Html::encode($user->full_name) ?></strong>,</p>
    <p style="font-size:14px;color:#555;margin:0 0 20px;line-height:1.6"><?= \yii\helpers\Html::encode($message) ?></p>
    <a href="<?= \yii\helpers\Url::to(['/requirement/default/review'], true) ?>" style="display:inline-block;background:#185FA5;color:#fff;padding:10px 24px;border-radius:6px;text-decoration:none;font-size:14px">View in ProFlow</a>
    <hr style="border:none;border-top:1px solid #eee;margin:24px 0">
    <p style="font-size:12px;color:#999;margin:0">This is an automated notification from ProFlow. Please do not reply to this email.</p>
  </div>
</div>
