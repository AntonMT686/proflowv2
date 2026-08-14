<?php
/** @var \app\models\User $user */
$resetLink = Yii::$app->urlManager->createAbsoluteUrl(['site/reset-password', 'token' => $user->password_reset_token]);
?>
<div style="max-width:600px;margin:0 auto;font-family:Segoe UI,Arial,sans-serif">
  <div style="background:#0F6E56;padding:20px;text-align:center;border-radius:8px 8px 0 0">
    <h2 style="color:#fff;margin:0"><?= Yii::$app->name ?></h2>
  </div>
  <div style="background:#fff;padding:30px;border:1px solid #e0e0e0;border-top:0;border-radius:0 0 8px 8px">
    <p style="color:#333;font-size:15px">Hello <?= $user->full_name ?>,</p>
    <p style="color:#555;font-size:14px">You have requested a password reset for your account. Click the button below to set a new password:</p>
    <div style="text-align:center;margin:30px 0">
      <a href="<?= $resetLink ?>" style="display:inline-block;padding:12px 32px;background:#0F6E56;color:#fff;text-decoration:none;border-radius:6px;font-size:15px;font-weight:600">Reset Password</a>
    </div>
    <p style="color:#888;font-size:13px">Or copy and paste this link into your browser:</p>
    <p style="color:#0F6E56;font-size:13px;word-break:break-all"><?= $resetLink ?></p>
    <p style="color:#888;font-size:13px;margin-top:20px">This link will expire in 24 hours. If you did not request a password reset, please ignore this email.</p>
    <hr style="border:none;border-top:1px solid #eee;margin:20px 0">
    <p style="color:#aaa;font-size:12px;text-align:center">&copy; <?= date('Y') ?> <?= Yii::$app->name ?>. All rights reserved.</p>
  </div>
</div>
