<?php
namespace app\modules\deployment\components;

use Yii;
use app\models\Deployment;
use app\models\DeploymentConfig;
use app\models\DeploymentJob;
use app\models\ToolIntegration;

/**
 * DeploymentAdapter — tool-agnostic base for deployment tools.
 *
 * Mirrors the testing module's AutomationAdapter: concrete adapters
 * (ScriptAdapter, WebhookAdapter) map Proflow deployment jobs to a deployment
 * tool. Execution is always asynchronous: the adapter dispatches to the
 * Node.js companion server, which runs the tool and writes results back into
 * the database. No deployment runs inside a web request.
 *
 * The environment configuration (DeploymentConfig) is the primary config
 * source; a ToolIntegration row is optional extra config (workDir, secrets,
 * webhook credentials).
 */
abstract class DeploymentAdapter
{
    /** @var string Tool type key (deployment_configs.tool_type / tool_integrations.tool_type) */
    public $toolType;

    /**
     * Factory: get the adapter for a tool type.
     * Webhook-capable CI tools use WebhookAdapter; everything runnable as a
     * script/command uses ScriptAdapter.
     * @return static|null null when no adapter implementation exists
     */
    public static function for($toolType)
    {
        $map = [
            'deploy_script'  => ScriptAdapter::class,
            'docker'         => ScriptAdapter::class,
            'kubernetes'     => ScriptAdapter::class,
            'ansible'        => ScriptAdapter::class,
            'jenkins'        => WebhookAdapter::class,
            'github_actions' => WebhookAdapter::class,
            'gitlab_ci'      => WebhookAdapter::class,
        ];
        if (!isset($map[$toolType])) return null;
        $class = $map[$toolType];
        $adapter = new $class();
        $adapter->toolType = $toolType;
        return $adapter;
    }

    /**
     * Tool types that have a runnable adapter implementation.
     */
    public static function getSupportedTools()
    {
        return ['deploy_script', 'jenkins', 'github_actions', 'gitlab_ci', 'docker', 'kubernetes', 'ansible'];
    }

    /**
     * Optional extra tool configuration (project-specific wins, then global).
     * The DeploymentConfig is the primary config source — this may be null.
     * @return ToolIntegration|null
     */
    public function getToolIntegration($projectId, $toolType)
    {
        return ToolIntegration::find()
            ->where(['tool_type' => $toolType, 'is_active' => 1])
            ->andWhere(['or', ['project_id' => $projectId], ['project_id' => null]])
            ->orderBy(['project_id' => SORT_DESC, 'id' => SORT_DESC])
            ->one();
    }

    /**
     * Validate the environment configuration. Concrete adapters extend this
     * with tool-specific checks. Returns [bool $ok, string $message].
     */
    public function validateConfiguration(DeploymentConfig $config)
    {
        if (!$config->is_active) {
            return [false, 'The environment configuration (' . $config->environment . ') is inactive.'];
        }
        return [true, 'OK'];
    }

    /**
     * Build the job payload sent to the deployment runner.
     */
    abstract public function buildPayload(Deployment $deployment, DeploymentJob $job);

    /**
     * Base payload fields shared by all adapters.
     */
    protected function basePayload(Deployment $deployment, DeploymentJob $job)
    {
        $config = $deployment->config;
        return [
            'job_id'           => $job->id,
            'deployment_id'    => $deployment->id,
            'tool_type'        => $this->toolType,
            'environment'      => $deployment->environment,
            'version'          => $deployment->version,
            'branch'           => $deployment->branch_name,
            'commit'           => $deployment->commit_hash,
            'tag'              => $deployment->tag_name,
            'server_url'       => $config ? $config->server_url : null,
            'health_check_url' => $config ? $config->health_check_url : null,
            'is_rollback'      => (bool)$deployment->rollback_of,
        ];
    }

    /**
     * Dispatch a queued job to the deployment runner (async).
     * @return array [bool $ok, string $message]
     */
    public function executeDeployment(DeploymentJob $job)
    {
        return $this->httpRequest('POST', '/deployment/run', ['job_id' => $job->id]);
    }

    /**
     * Get live status of a job from the runner.
     */
    public function getExecutionStatus(DeploymentJob $job)
    {
        return $this->httpRequest('GET', '/deployment/status/' . (int)$job->id);
    }

    /**
     * Cancel a queued/running job.
     */
    public function cancelExecution(DeploymentJob $job)
    {
        return $this->httpRequest('POST', '/deployment/cancel/' . (int)$job->id);
    }

    /**
     * Probe runner availability. Returns [bool $ok, string $message].
     */
    public function isAvailable()
    {
        list($ok, $result) = $this->rawRequest('GET', '/deployment/health');
        if (!$ok) {
            return [false, 'Deployment runner unreachable: ' . $result];
        }
        $data = json_decode($result, true);
        if (!is_array($data)) {
            return [false, 'Unexpected response from deployment runner.'];
        }
        return [true, 'Deployment runner is reachable.'];
    }

    /**
     * @return array [bool $ok, string $message]
     */
    protected function httpRequest($method, $path, $data = null)
    {
        list($ok, $result) = $this->rawRequest($method, $path, $data);
        if (!$ok) return [false, $result];
        $decoded = json_decode($result, true);
        if (is_array($decoded) && isset($decoded['success'])) {
            return [$decoded['success'], $decoded['message'] ?? $decoded['error'] ?? ($decoded['success'] ? 'OK' : 'Request failed.')];
        }
        return [true, $result];
    }

    /**
     * @return array [bool $ok, string $rawBodyOrError]
     */
    protected function rawRequest($method, $path, $data = null)
    {
        $base = rtrim(Yii::$app->params['nodeServerUrl'] ?? '', '/');
        if (!$base) return [false, 'nodeServerUrl is not configured.'];

        $ch = curl_init($base . $path);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($errno) return [false, 'Runner connection failed: ' . $error];
        return [true, $body];
    }
}
