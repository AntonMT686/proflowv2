<?php
namespace app\models;

use Yii;
use yii\base\Model;

class ChangePasswordForm extends Model
{
    public $current_password;
    public $new_password;
    public $confirm_password;

    public function rules()
    {
        return [
            [['current_password', 'new_password', 'confirm_password'], 'required'],
            ['current_password', 'validateCurrentPassword'],
            ['new_password', 'string', 'min' => 6],
            ['confirm_password', 'compare', 'compareAttribute' => 'new_password', 'message' => 'Passwords do not match.'],
        ];
    }

    public function validateCurrentPassword($attribute)
    {
        $user = Yii::$app->user->identity;
        if (!$user || !$user->validatePassword($this->current_password)) {
            $this->addError($attribute, 'Current password is incorrect.');
        }
    }

    public function attributeLabels()
    {
        return [
            'current_password' => 'Current Password',
            'new_password' => 'New Password',
            'confirm_password' => 'Confirm New Password',
        ];
    }

    public function changePassword()
    {
        $user = Yii::$app->user->identity;
        $user->setPassword($this->new_password);
        $user->generateAuthKey();
        return $user->save(false);
    }
}
