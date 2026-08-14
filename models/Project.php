<?php
namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

class Project extends ActiveRecord
{
    const STATUS_PLANNING  = 'planning';
    const STATUS_ACTIVE    = 'active';
    const STATUS_ON_HOLD   = 'on_hold';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    public static function tableName() { return 'projects'; }

    public function behaviors()
    {
        return [[
            'class' => TimestampBehavior::class,
            'createdAtAttribute' => 'created_at',
            'updatedAtAttribute' => 'updated_at',
            'value' => new \yii\db\Expression('NOW()'),
        ]];
    }

    public function rules()
    {
        return [
            [['code','name'], 'required'],
            [['description','client_name','client_contact'], 'string'],
            [['start_date','end_date'], 'date', 'format' => 'php:Y-m-d'],
            ['status', 'in', 'range' => ['planning','active','on_hold','completed','cancelled']],
            ['priority', 'in', 'range' => ['low','medium','high','critical']],
            ['progress', 'number', 'min' => 0, 'max' => 100],
            ['budget', 'number', 'min' => 0],
            ['pm_id', 'integer'],
            ['code', 'unique'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'code' => 'Project Code',
            'name' => 'Project Name',
            'description' => 'Description',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'status' => 'Status',
            'priority' => 'Priority',
            'pm_id' => 'Project Manager',
            'client_name' => 'Client Name',
            'progress' => 'Progress (%)',
        ];
    }

    public function getPm()
    {
        return $this->hasOne(User::class, ['id' => 'pm_id']);
    }

    public function getMembers()
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])
            ->viaTable('project_members', ['project_id' => 'id']);
    }

    public function getProjectMembers()
    {
        return $this->hasMany(ProjectMember::class, ['project_id' => 'id']);
    }

    public function getRequirements()
    {
        return $this->hasMany(Requirement::class, ['project_id' => 'id']);
    }

    public function getTasks()
    {
        return $this->hasMany(Task::class, ['project_id' => 'id']);
    }

    public function getStatusBadge()
    {
        $badges = [
            'planning'  => '<span class="badge bg-secondary">Planning</span>',
            'active'    => '<span class="badge bg-success">Active</span>',
            'on_hold'   => '<span class="badge bg-warning text-dark">On Hold</span>',
            'completed' => '<span class="badge bg-primary">Completed</span>',
            'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
        ];
        return $badges[$this->status] ?? '<span class="badge bg-secondary">Unknown</span>';
    }

    public function getPriorityBadge()
    {
        $badges = [
            'low'      => '<span class="badge bg-success">Low</span>',
            'medium'   => '<span class="badge bg-info">Medium</span>',
            'high'     => '<span class="badge bg-warning text-dark">High</span>',
            'critical' => '<span class="badge bg-danger">Critical</span>',
        ];
        return $badges[$this->priority] ?? '';
    }

    public function getDaysLeft()
    {
        if (!$this->end_date) return null;
        $end = new \DateTime($this->end_date);
        $now = new \DateTime();
        $diff = $now->diff($end);
        return $diff->invert ? -$diff->days : $diff->days;
    }

    public static function getStatusList()
    {
        return [
            'planning'  => 'Planning',
            'active'    => 'Active',
            'on_hold'   => 'On Hold',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    }

    public static function getPriorityList()
    {
        return ['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'];
    }

    public function getTaskStats()
    {
        $tasks = Task::find()->where(['project_id' => $this->id])->all();
        $stats = ['total'=>0,'open'=>0,'in_progress'=>0,'completed'=>0,'overdue'=>0];
        $today = date('Y-m-d');
        foreach ($tasks as $t) {
            $stats['total']++;
            if ($t->status === 'completed') $stats['completed']++;
            elseif ($t->status === 'in_progress') $stats['in_progress']++;
            else $stats['open']++;
            if ($t->due_date && $t->due_date < $today && $t->status !== 'completed') $stats['overdue']++;
        }
        return $stats;
    }
}
