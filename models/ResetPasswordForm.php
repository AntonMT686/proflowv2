<?php
namespace app\models;

use Yii;
use yii\base\InvalidArgumentException;
use yii\base\Model;

class ResetPasswordForm extends Model
{
    public $password;
    public $confirm_password;

    private $_token;

    public function __construct($token, $config = [])
    {
        if (empty($token) || !is_string($token)) {
            throw new InvalidArgumentException('Password reset token cannot be blank.');
        }
        $this->_token = $token;
        if (!User::isPasswordResetTokenValid($token)) {
            throw new InvalidArgumentException('Wrong or expired password reset token.');
        }
        parent::__construct($config);
    }

    public function rules()
    {
        return [
            ['password', 'required'],
            ['password', 'string', 'min' => 6],
            ['confirm_password', 'required'],
            ['confirm_password', 'compare', 'compareAttribute' => 'password', 'message' => 'Passwords do not match.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'password' => 'New Password',
            'confirm_password' => 'Confirm New Password',
        ];
    }

    public function resetPassword()
    {
        $user = User::findByPasswordResetToken($this->_token);
        if (!$user) {
            throw new InvalidArgumentException('Wrong or expired password reset token.');
        }

        $user->setPassword($this->password);
        $user->removePasswordResetToken();
        $user->generateAuthKey();

        return $user->save(false);
    }
}
