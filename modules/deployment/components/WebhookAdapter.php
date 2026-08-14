<?php
namespace app\modules\deployment\components;

use app\models\Deployment;
use app\models\DeploymentConfig;
use app\models\DeploymentJob;

/**
 * WebhookAdapter — triggers deployments on webhook-capable CI tools
 * (jenkins, github_actions, gitlab_ci). The runner calls the resolved
 * trigger URL, then verifies via the environment's health_check_url.
 *
 * Credentials come from a matching active ToolIntegration; the environment's
 * tool_config (JSON) carries per-environment identifiers (job_name,
 * project_id) and may override the trigger URL entirely via 'webhook_url'.
 */
class WebhookAdapter extends DeploymentAdapter
{
    public function validateConfiguration(DeploymentConfig $config)
    {
        list($ok, $message) = parent::validateConfiguration($config);
        if (!$ok) return [$ok, $message];

        $toolConfig = $config->getToolConfigArray();
        if (!empty($toolConfig['webhook_url'])) {
            // Explicit trigger URL override — no integration lookup needed.
            return [true, 'OK'];
        }

        $integration = $this->getToolIntegration($config->project_id, $this->toolType);
        if (!$integration) {
            return [false, 'No active ' . $this->toolType . ' integration configured. Ask an admin to add one under Admin → Integrations.'];
        }

        switch ($this->toolType) {
            case 'jenkins':
                if (!$integration->getConfigValue('url')) {
                    return [false, 'Jenkins integration is missing the Base URL.'];
                }
                if (empty($toolConfig['job_name'])) {
                    return [false, 'Set the Jenkins job name in the environment tool config (job_name).'];
                }
                break;
            case 'github_actions':
                if (!$integration->getConfigValue('token') || !$integration->getConfigValue('repository')) {
                    return [false, 'GitHub Actions integration requires a Personal Access Token and Repository (owner/repo).'];
                }
                break;
            case 'gitlab_ci':
                if (!$integration->getConfigValue('url')) {
                    return [false, 'GitLab CI integration is missing the GitLab URL.'];
                }
                if (!$integration->getConfigValue('token')) {
                    return [false, 'GitLab CI integration is missing the pipeline trigger token.'];
                }
                if (empty($toolConfig['project_id'])) {
                    return [false, 'Set the GitLab project ID in the environment tool config (project_id).'];
                }
                break;
        }
        return [true, 'OK'];
    }

    public function buildPayload(Deployment $deployment, DeploymentJob $job)
    {
        $config = $deployment->config;
        $payload = $this->basePayload($deployment, $job); // includes health_check_url
        $payload['webhook'] = $this->resolveWebhook($config);
        return $payload;
    }

    /**
     * Resolve the trigger URL + token from the tool integration and the
     * environment's tool_config.
     * @return array ['url' => string|null, 'token' => string|null]
     */
    private function resolveWebhook(DeploymentConfig $config)
    {
        $toolConfig  = $config->getToolConfigArray();
        $integration = $this->getToolIntegration($config->project_id, $this->toolType);
        $token       = $integration ? $integration->getConfigValue('token') : null;

        if (!empty($toolConfig['webhook_url'])) {
            return [
                'url'   => $toolConfig['webhook_url'],
                'token' => $toolConfig['webhook_token'] ?? $token,
            ];
        }

        $url = null;
        if ($integration) {
            switch ($this->toolType) {
                case 'jenkins':
                    $base    = rtrim($integration->getConfigValue('url'), '/');
                    $jobName = $toolConfig['job_name'] ?? '';
                    $url     = $base . '/job/' . rawurlencode($jobName) . '/build'
                             . ($token ? '?token=' . rawurlencode($token) : '');
                    break;
                case 'github_actions':
                    $url = 'https://api.github.com/repos/' . $integration->getConfigValue('repository') . '/dispatches';
                    break;
                case 'gitlab_ci':
                    $base      = rtrim($integration->getConfigValue('url'), '/');
                    $projectId = $toolConfig['project_id'] ?? '';
                    $url       = $base . '/api/v4/projects/' . rawurlencode($projectId) . '/trigger/pipeline';
                    break;
            }
        }
        return ['url' => $url, 'token' => $token];
    }
}
