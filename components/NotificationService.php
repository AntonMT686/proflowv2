<?php
namespace app\components;

use Yii;
use yii\helpers\Url;

/**
 * NotificationService — central notification orchestration.
 *
 * Every module reports workflow/business events here instead of inserting
 * notification rows itself. The service validates the event, resolves
 * recipients, creates the in-app notification (mandatory, deduplicated),
 * and queues an email per recipient when email notifications are enabled
 * (master_config notification.email_enabled) and an active SMTP integration
 * exists (tool_integrations tool_type='smtp'). The Node.js worker
 * (node-app/notifications) sends queued emails asynchronously and records
 * delivery status in notification_emails.
 *
 * Failure policy: notification/email problems are logged and swallowed —
 * they must never break the business workflow that triggered them.
 *
 * Usage:
 *   NotificationService::notify([
 *       'module'      => 'testing',
 *       'event'       => 'defect_created',
 *       'entityType'  => 'defect',
 *       'entityId'    => 'DEF-001',
 *       'projectId'   => $model->project_id,
 *       'actorId'     => Yii::$app->user->id,        // auto-excluded from recipients
 *       'recipients'  => ['users' => [4, 7]],        // or use the resolver helpers below
 *       'title'       => 'New defect DEF-001',
 *       'message'     => '...',
 *       'actionUrl'   => ['/testing/default/defect-view', 'id' => 12], // or a string URL
 *       'priority'    => 'high',                      // low|normal|high|critical
 *       'data'        => ['old_status' => 'open', 'new_status' => 'in_progress'],
 *   ]);
 */
class NotificationService
{
    const PRIORITY_LOW      = 'low';
    const PRIORITY_NORMAL   = 'normal';
    const PRIORITY_HIGH     = 'high';
    const PRIORITY_CRITICAL = 'critical';

    /**
     * Event catalog: default priority per module.event.
     * Events not listed here default to normal priority.
     */
    protected static $eventCatalog = [
        'tasks.task_assigned'                => ['priority' => 'normal'],
        'tasks.task_review'                  => ['priority' => 'normal'],
        'requirement.review_assigned'        => ['priority' => 'high'],
        'design.design_approved'             => ['priority' => 'normal'],
        'design.design_rejected'             => ['priority' => 'high'],
        'design.artifact_submitted'          => ['priority' => 'high'],
        'design.artifact_approved'           => ['priority' => 'normal'],
        'design.artifact_changes_requested'  => ['priority' => 'high'],
        'development.pr_created'             => ['priority' => 'high'],
        'development.changes_requested'      => ['priority' => 'high'],
        'development.approved'               => ['priority' => 'normal'],
        'development.merged'                 => ['priority' => 'normal'],
        'testing.case_changes_requested'     => ['priority' => 'normal'],
        'testing.case_approved'              => ['priority' => 'normal'],
        'testing.defect_created'             => ['priority' => 'high'],
        'testing.defect_fixed'               => ['priority' => 'normal'],
        'deployment.awaiting_approval'       => ['priority' => 'high'],
        'deployment.deployed'                => ['priority' => 'normal'],
        'deployment.failed'                  => ['priority' => 'high'],
        'site.login'                         => ['priority' => 'low'],
    ];

    /**
     * Create in-app notifications (always) + queue emails (when enabled).
     * Returns the number of in-app notifications created.
     */
    public static function notify(array $event)
    {
        try {
            $module     = $event['module'] ?? null;
            $eventType  = $event['event'] ?? null;
            $title      = trim($event['title'] ?? '');
            if (!$module || !$eventType || $title === '') {
                Yii::error('NotificationService: invalid event (module/event/title required)');
                return 0;
            }

            // Explicit null actorId = system event (e.g. login greeting notifies the actor themself)
            $actorId    = array_key_exists('actorId', $event) ? ($event['actorId'] !== null ? (int)$event['actorId'] : null)
                          : (Yii::$app->user->isGuest ? null : (int)Yii::$app->user->id);
            $projectId  = isset($event['projectId']) ? (int)$event['projectId'] : null;
            $entityType = $event['entityType'] ?? null;
            $entityId   = isset($event['entityId']) ? (string)$event['entityId'] : null;
            $message    = $event['message'] ?? '';
            $data       = isset($event['data']) && is_array($event['data']) ? $event['data'] : [];
            $priority   = $event['priority'] ?? (self::$eventCatalog[$module . '.' . $eventType]['priority'] ?? self::PRIORITY_NORMAL);
            if (!in_array($priority, [self::PRIORITY_LOW, self::PRIORITY_NORMAL, self::PRIORITY_HIGH, self::PRIORITY_CRITICAL], true)) {
                $priority = self::PRIORITY_NORMAL;
            }

            // Action URL: accept a Yii route array or a plain string
            $actionUrl = null;
            if (!empty($event['actionUrl'])) {
                $actionUrl = is_array($event['actionUrl']) ? Url::to($event['actionUrl']) : (string)$event['actionUrl'];
            }

            $recipientIds = self::resolveRecipients($event['recipients'] ?? [], $actorId);
            if (empty($recipientIds)) {
                return 0;
            }

            $newStatus = $data['new_status'] ?? '';
            $created = 0;
            $emailRows = [];

            foreach ($recipientIds as $userId) {
                // Idempotency for entity-bound events: same event + entity +
                // recipient + target state = same key. Entity-less events
                // (e.g. login greeting) legitimately repeat → no dedupe key.
                $dedupeKey = ($entityId !== null && $entityId !== '')
                    ? sha1(implode('|', [$module, $eventType, $entityType, $entityId, $userId, $newStatus]))
                    : null;

                try {
                    Yii::$app->db->createCommand()->insert('notifications', [
                        'user_id'     => $userId,
                        'type'        => substr($eventType, 0, 50), // legacy column kept in sync
                        'module'      => $module,
                        'event'       => $eventType,
                        'entity_type' => $entityType,
                        'entity_id'   => $entityId,
                        'actor_id'    => $actorId,
                        'project_id'  => $projectId,
                        'priority'    => $priority,
                        'action_url'  => $actionUrl,
                        'dedupe_key'  => $dedupeKey,
                        'title'       => $title,
                        'message'     => $message,
                        'data'        => $data ? json_encode($data) : null,
                        'is_read'     => 0,
                        'created_at'  => new \yii\db\Expression('NOW()'),
                    ])->execute();
                    $created++;
                    $emailRows[] = ['notification_id' => (int)Yii::$app->db->getLastInsertID(), 'user_id' => $userId];
                } catch (\yii\db\IntegrityException $e) {
                    // Duplicate event delivery — intentionally skipped (spec §20)
                }
            }

            if (!empty($emailRows)) {
                self::queueEmails($emailRows, $title, $message, $module, $entityType, $entityId, $actionUrl, $data, $projectId);
            }

            return $created;
        } catch (\Exception $e) {
            Yii::error('NotificationService::notify failed: ' . $e->getMessage());
            return 0;
        }
    }

    // ------------------------------------------------------------------
    // Recipient resolution (reuses project_members + users, no parallel RBAC)
    // ------------------------------------------------------------------

    /**
     * Resolve the recipients spec to a unique list of active user IDs.
     * Spec form: ['users' => [id, ...]] — further keys can be added by callers
     * via the resolver helpers below. The actor is always excluded.
     */
    protected static function resolveRecipients($spec, $actorId)
    {
        $ids = [];
        if (!empty($spec['users']) && is_array($spec['users'])) {
            $ids = array_map('intval', $spec['users']);
        }
        $ids = array_unique(array_filter($ids, function ($id) use ($actorId) {
            return $id > 0 && $id !== (int)$actorId;
        }));
        if (empty($ids)) {
            return [];
        }
        // Only active users
        return Yii::$app->db->createCommand(
            'SELECT id FROM users WHERE id IN (' . implode(',', $ids) . ') AND status = 1'
        )->queryColumn();
    }

    /**
     * User IDs of active project members with the given project roles
     * (falls back to global role when the member has no project role).
     */
    public static function usersWithProjectRole($projectId, array $roles)
    {
        if (!$projectId || empty($roles)) return [];
        $marks = implode(',', array_map(function ($r) { return Yii::$app->db->quoteValue($r); }, $roles));
        return Yii::$app->db->createCommand("
            SELECT u.id FROM users u
            JOIN project_members pm ON pm.user_id = u.id AND pm.project_id = :pid AND pm.is_active = 1
            JOIN roles r ON r.id = u.role_id
            WHERE u.status = 1 AND (pm.role_in_project IN ($marks) OR (pm.role_in_project IS NULL AND r.code IN ($marks)))
        ", [':pid' => $projectId])->queryColumn();
    }

    /** User IDs of the project's PMs (project member role or projects.pm_id). */
    public static function projectManagers($projectId)
    {
        if (!$projectId) return [];
        $ids = self::usersWithProjectRole($projectId, ['pm']);
        $pmId = Yii::$app->db->createCommand('SELECT pm_id FROM projects WHERE id = :pid', [':pid' => $projectId])->queryScalar();
        if ($pmId) $ids[] = (int)$pmId;
        return array_values(array_unique(array_map('intval', $ids)));
    }

    // ------------------------------------------------------------------
    // Email (configurable channel — in-app is always on)
    // ------------------------------------------------------------------

    /** Master switch from master_config (notification.email_enabled). */
    public static function isEmailEnabled()
    {
        static $enabled = null;
        if ($enabled === null) {
            $enabled = (bool)Yii::$app->db->createCommand(
                "SELECT config_value FROM master_config WHERE config_group = 'notification' AND config_key = 'email_enabled' AND is_active = 1"
            )->queryScalar();
        }
        return $enabled;
    }

    /** Active SMTP integration config (tool_integrations, double-decode tolerant). */
    public static function getSmtpConfig()
    {
        static $config = null;
        if ($config === null) {
            $config = false;
            $raw = Yii::$app->db->createCommand(
                "SELECT config FROM tool_integrations WHERE tool_type = 'smtp' AND is_active = 1 ORDER BY id DESC LIMIT 1"
            )->queryScalar();
            if ($raw) {
                $cfg = json_decode($raw, true);
                for ($i = 0; $i < 3 && is_string($cfg); $i++) { $cfg = json_decode($cfg, true); }
                if (is_array($cfg) && !empty($cfg['host']) && !empty($cfg['fromEmail'])) {
                    $config = $cfg;
                }
            }
        }
        return $config ?: null;
    }

    /**
     * Queue one email per created notification (or record why it was skipped).
     * Delivery status is tracked in notification_emails (spec §15/§19).
     */
    protected static function queueEmails(array $emailRows, $title, $message, $module, $entityType, $entityId, $actionUrl, array $data, $projectId)
    {
        $enabled = self::isEmailEnabled();
        $smtp = $enabled ? self::getSmtpConfig() : null;
        $status = !$enabled ? 'skipped_disabled' : (!$smtp ? 'skipped_no_config' : 'queued');

        $projectName = $projectId
            ? Yii::$app->db->createCommand('SELECT name FROM projects WHERE id = :pid', [':pid' => $projectId])->queryScalar()
            : null;

        foreach ($emailRows as $row) {
            try {
                $user = \app\models\User::findOne($row['user_id']);
                if (!$user || !$user->email) continue;

                $bodyHtml = null;
                if ($status === 'queued') {
                    // Render once at queue time; the node worker only transmits
                    $bodyHtml = Yii::$app->view->render('@app/mail/notification-html', [
                        'user'        => $user,
                        'title'       => $title,
                        'message'     => $message,
                        'module'      => $module,
                        'entityType'  => $entityType,
                        'entityId'    => $entityId,
                        'projectName' => $projectName,
                        'actionUrl'   => $actionUrl,
                        'data'        => $data,
                    ]);
                }

                Yii::$app->db->createCommand()->insert('notification_emails', [
                    'notification_id' => $row['notification_id'],
                    'user_id'         => $row['user_id'],
                    'to_email'        => $user->email,
                    'subject'         => '[ProFlow] ' . $title,
                    'body_html'       => $bodyHtml,
                    'status'          => $status,
                    'attempts'        => 0,
                    'created_at'      => new \yii\db\Expression('NOW()'),
                ])->execute();
            } catch (\Exception $e) {
                Yii::error('NotificationService: email queue failed for user #' . $row['user_id'] . ': ' . $e->getMessage());
            }
        }

        if ($status === 'queued') {
            self::triggerEmailWorker();
        }
    }

    /**
     * Fire-and-forget nudge to the node email worker so queued emails are sent
     * immediately; the worker's own poller is the fallback if this fails.
     */
    protected static function triggerEmailWorker()
    {
        $base = rtrim(Yii::$app->params['nodeServerUrl'] ?? '', '/');
        if (!$base) return;
        $ch = curl_init($base . '/notifications/process');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT_MS => 800,       // never block the web request
            CURLOPT_NOSIGNAL => 1,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
}
