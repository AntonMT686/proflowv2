<?php
namespace app\models;

use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * User model - ProFlow
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $password_hash
 * @property string $auth_key
 * @property int $role_id
 * @property string $full_name
 * @property int $status
 * @property string|null $password_reset_token
 */
class User extends ActiveRecord implements IdentityInterface
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 1;

    const ROLE_ADMIN     = 1;
    const ROLE_PM        = 2;
    const ROLE_TL        = 3;
    const ROLE_DEVELOPER = 4;
    const ROLE_TESTER    = 5;
    const ROLE_BA        = 6;
    const ROLE_DESIGNER  = 7;
    const ROLE_GUEST     = 8;

    public $password;
    public $confirm_password;

    public static function tableName()
    {
        return 'users';
    }

    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => new \yii\db\Expression('NOW()'),
            ],
        ];
    }

    public function rules()
    {
        return [
            ['status', 'default', 'value' => self::STATUS_ACTIVE],
            ['status', 'in', 'range' => [self::STATUS_INACTIVE, self::STATUS_ACTIVE]],
            [['username','email','full_name','role_id'], 'required'],
            ['email', 'email'],
            ['username', 'unique'],
            ['email', 'unique'],
            [['phone','designation','department','avatar'], 'string', 'max' => 255],
            ['password_reset_token', 'safe'],
            ['role_id', 'integer'],
            [['password', 'confirm_password'], 'safe'],
            ['confirm_password', 'compare', 'compareAttribute' => 'password', 'message' => 'Passwords do not match.'],
        ];
    }

    // IdentityInterface methods
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return static::findOne(['access_token' => $token]);
    }

    public function getId() { return $this->getPrimaryKey(); }
    public function getAuthKey() { return $this->auth_key; }
    public function validateAuthKey($authKey) { return $this->getAuthKey() === $authKey; }

    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    public static function findByEmail($email)
    {
        return static::findOne(['email' => $email, 'status' => self::STATUS_ACTIVE]);
    }

    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }

    public function generateAccessToken()
    {
        $this->access_token = Yii::$app->security->generateRandomString(40);
    }

    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }
        return static::findOne(['password_reset_token' => $token, 'status' => self::STATUS_ACTIVE]);
    }

    public static function isPasswordResetTokenValid($token)
    {
        if (empty($token)) {
            return false;
        }
        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        $expire = Yii::$app->params['passwordResetTokenExpire'] ?? 86400;
        return $timestamp + $expire >= time();
    }

    // Project-level role helpers
    public function getProjectRoleCode()
    {
        $projectId = Yii::$app->session->get('current_project_id');
        if (!$projectId) return null;

        $member = ProjectMember::findOne(['project_id' => $projectId, 'user_id' => $this->id, 'is_active' => 1]);
        return $member ? $member->role_in_project : null;
    }

    public function getEffectiveRoleId()
    {
        if ($this->isAdmin()) return self::ROLE_ADMIN;
        $role = $this->getProjectRoleCode();
        $map = [
            'pm' => self::ROLE_PM,
            'tl' => self::ROLE_TL,
            'developer' => self::ROLE_DEVELOPER,
            'tester' => self::ROLE_TESTER,
            'ba' => self::ROLE_BA,
            'designer' => self::ROLE_DESIGNER,
            'guest' => self::ROLE_GUEST,
        ];
        return $map[$role] ?? $this->role_id;
    }

    // Role checks — consider both global and project-level roles
    public function isAdmin()     { return $this->role_id == self::ROLE_ADMIN; }
    public function isPM()        { return $this->isAdmin() || $this->getEffectiveRoleId() == self::ROLE_PM; }
    public function isTL()        { return $this->isAdmin() || $this->getEffectiveRoleId() == self::ROLE_TL; }
    public function isDeveloper() { return $this->getEffectiveRoleId() == self::ROLE_DEVELOPER; }
    public function isTester()    { return $this->getEffectiveRoleId() == self::ROLE_TESTER; }
    public function isBA()        { return $this->getEffectiveRoleId() == self::ROLE_BA; }
    public function isDesigner()  { return $this->getEffectiveRoleId() == self::ROLE_DESIGNER; }
    public function isGuest()     { return $this->getEffectiveRoleId() == self::ROLE_GUEST; }

    public function isManagerOrAbove()
    {
        if ($this->isAdmin()) return true;
        $eid = $this->getEffectiveRoleId();
        return in_array($eid, [self::ROLE_PM, self::ROLE_TL]);
    }

    public function getRoleName()
    {
        $roles = [
            self::ROLE_ADMIN     => 'Administrator',
            self::ROLE_PM        => 'Project Manager',
            self::ROLE_TL        => 'Team Lead',
            self::ROLE_DEVELOPER => 'Developer',
            self::ROLE_TESTER    => 'Tester',
            self::ROLE_BA        => 'Business Analyst',
            self::ROLE_DESIGNER  => 'Designer',
            self::ROLE_GUEST     => 'Guest',
        ];
        $eid = $this->getEffectiveRoleId();
        return $roles[$eid] ?? 'Unknown';
    }

    public function getRoleCode()
    {
        $roles = [
            self::ROLE_ADMIN     => 'admin',
            self::ROLE_PM        => 'pm',
            self::ROLE_TL        => 'tl',
            self::ROLE_DEVELOPER => 'developer',
            self::ROLE_TESTER    => 'tester',
            self::ROLE_BA        => 'ba',
            self::ROLE_DESIGNER  => 'designer',
            self::ROLE_GUEST     => 'guest',
        ];
        $eid = $this->getEffectiveRoleId();
        return $roles[$eid] ?? 'guest';
    }

    // Projects this user belongs to
    public function getProjects()
    {
        if ($this->isAdmin()) {
            return Project::find()->where(['status' => ['planning','active','on_hold']])->all();
        }
        return Project::find()
            ->innerJoin('project_members pm', 'pm.project_id = projects.id')
            ->where(['pm.user_id' => $this->id, 'pm.is_active' => 1])
            ->andWhere(['projects.status' => ['planning','active','on_hold']])
            ->all();
    }

    // Current selected project from session
    public static function getCurrentProject()
    {
        $projectId = Yii::$app->session->get('current_project_id');
        if ($projectId) {
            return Project::findOne($projectId);
        }
        return null;
    }

    public function getRole()
    {
        return $this->hasOne(Role::class, ['id' => 'role_id']);
    }

    public function getAvatarUrl()
    {
        if ($this->avatar) {
            return Yii::getAlias('@web/uploads/avatars/' . $this->avatar);
        }
        return Yii::getAlias('@web/assets/images/default-avatar.png');
    }

    public function getInitials()
    {
        $parts = explode(' ', $this->full_name);
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $initials .= strtoupper(substr($p, 0, 1));
        }
        return $initials ?: 'U';
    }
}
