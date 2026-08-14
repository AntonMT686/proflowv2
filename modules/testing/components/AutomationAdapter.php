<?php
namespace app\modules\testing\components;

use Yii;
use app\models\AutomationJob;
use app\models\ToolIntegration;

/**
 * AutomationAdapter — tool-agnostic base for test automation tools (workflow §11).
 *
 * Concrete adapters (e.g. PlaywrightAdapter) map Proflow automation jobs to a
 * testing tool. Execution is always asynchronous: the adapter queues/dispatches
 * to the Node.js companion server, which runs the tool and writes results back
 * into the database. No automation runs inside a web request (§12).
 */
abstract class AutomationAdapter
{
    /** @var string Tool type key (tool_integrations.tool_type / automation_mappings.tool_type) */
    public $toolType;

    /**
     * Factory: get the adapter for a tool type.
     * @return static|null null when no adapter implementation exists yet
     */
    public static function for($toolType)
    {
        $map = [
            'playwright' => PlaywrightAdapter::class,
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
        return ['playwright'];
    }

    /**
     * Load the active tool configuration for a project (project-specific wins, then global).
     * @return ToolIntegration|null
     */
    public function getToolConfig($projectId)
    {
        return ToolIntegration::find()
            ->where(['tool_type' => $this->toolType, 'is_active' => 1])
            ->andWhere(['or', ['project_id' => $projectId], ['project_id' => null]])
            ->orderBy(['project_id' => SORT_DESC, 'id' => SORT_DESC])
            ->one();
    }

    /**
     * Validate the tool configuration. Returns [bool $ok, string $message].
     */
    public function validateConfiguration($projectId)
    {
        $config = $this->getToolConfig($projectId);
        if (!$config) {
            return [false, 'No active ' . $this->toolType . ' integration configured. Ask an admin to add one under Admin → Integrations.'];
        }
        return $this->validateConfigFields($config);
    }

    /**
     * Tool-specific required-field validation.
     * @return array [bool $ok, string $message]
     */
    abstract protected function validateConfigFields(ToolIntegration $config);

    /**
     * Build the job payload sent to the runner.
     */
    abstract public function buildPayload(AutomationJob $job, array $cases, ToolIntegration $config);

    /**
     * Dispatch a queued job to the automation runner (async).
     * @return array [bool $ok, string $message]
     */
    public function executeTestRun(AutomationJob $job)
    {
        return $this->httpRequest('POST', '/automation/run', ['job_id' => $job->id]);
    }

    /**
     * Get live status of a job from the runner.
     */
    public function getExecutionStatus(AutomationJob $job)
    {
        return $this->httpRequest('GET', '/automation/status/' . (int)$job->id);
    }

    /**
     * Cancel a queued/running job.
     */
    public function cancelExecution(AutomationJob $job)
    {
        return $this->httpRequest('POST', '/automation/cancel/' . (int)$job->id);
    }

    /**
     * Probe runner + tool availability. Returns [bool $ok, string $message].
     */
    public function isAvailable()
    {
        list($ok, $result) = $this->rawRequest('GET', '/automation/health');
        if (!$ok) {
            return [false, 'Automation runner unreachable: ' . $result];
        }
        $data = json_decode($result, true);
        if (!is_array($data)) {
            return [false, 'Unexpected response from automation runner.'];
        }
        $tools = $data['tools'] ?? [];
        if (!empty($tools[$this->toolType])) {
            return [true, $this->toolType . ' is available on the runner.'];
        }
        return [false, $this->toolType . ' is not installed on the runner (' . ($tools[$this->toolType . '_error'] ?? 'not found') . ').'];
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
