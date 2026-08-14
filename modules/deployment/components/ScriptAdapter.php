<?php
namespace app\modules\deployment\components;

use app\models\Deployment;
use app\models\DeploymentConfig;
use app\models\DeploymentJob;

/**
 * ScriptAdapter — runs deployments as a script/command on the Node.js
 * companion server (deploy_script, docker, kubernetes, ansible).
 *
 * The deploy script/command lives on the environment configuration
 * (DeploymentConfig::deploy_script); the tool integration only supplies an
 * optional working directory and secrets to mask in logs.
 */
class ScriptAdapter extends DeploymentAdapter
{
    public function validateConfiguration(DeploymentConfig $config)
    {
        list($ok, $message) = parent::validateConfiguration($config);
        if (!$ok) return [$ok, $message];

        if (!trim((string)$config->deploy_script)) {
            return [false, 'Set a deploy script/command on the environment configuration.'];
        }
        return [true, 'OK'];
    }

    public function buildPayload(Deployment $deployment, DeploymentJob $job)
    {
        $config      = $deployment->config;
        $integration = $this->getToolIntegration($deployment->project_id, $this->toolType);

        $workDir = $config && $config->deploy_path
            ? $config->deploy_path
            : ($integration ? $integration->getConfigValue('workDir') : null);

        // Secrets are only used for log masking on the runner — never executed.
        $secrets = [];
        if ($integration) {
            foreach (explode(',', (string)$integration->getConfigValue('secrets', '')) as $secret) {
                $secret = trim($secret);
                if ($secret !== '') $secrets[] = $secret;
            }
        }

        $payload = $this->basePayload($deployment, $job);
        $payload['script']   = $config ? $config->deploy_script : null;
        $payload['work_dir'] = $workDir;
        $payload['secrets']  = $secrets;
        return $payload;
    }
}
