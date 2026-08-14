<?php
/** @var \app\models\User $user */
$resetLink = Yii::$app->urlManager->createAbsoluteUrl(['site/reset-password', 'token' => $user->password_reset_token]);
?>
Hello <?= $user->full_name ?>,

You have requested a password reset for your account. Use the link below to set a new password:

<?= $resetLink ?>

This link will expire in 24 hours. If you did not request a password reset, please ignore this email.

&copy; <?= date('Y') ?> <?= Yii::$app->name ?>. All rights reserved.
