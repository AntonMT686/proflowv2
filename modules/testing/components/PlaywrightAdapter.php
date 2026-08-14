<?php
namespace app\modules\testing\components;

use app\models\AutomationJob;
use app\models\ToolIntegration;

/**
 * PlaywrightAdapter — first automation tool implementation.
 *
 * Maps Proflow automation jobs to a Playwright test repository executed by the
 * Node.js companion server. Playwright-specific settings stay in the tool
 * integration config / mapping config — never on the core TestCase model (§8).
 */
class PlaywrightAdapter extends AutomationAdapter
{
    protected function validateConfigFields(ToolIntegration $config)
    {
        if (!$config->getConfigValue('repoPath')) {
            return [false, 'Playwright integration is missing the Automation Repository Path.'];
        }
        if (!$config->getConfigValue('baseUrl')) {
            return [false, 'Playwright integration is missing the Application Base URL.'];
        }
        return [true, 'OK'];
    }

    public function buildPayload(AutomationJob $job, array $cases, ToolIntegration $config)
    {
        return [
            'job_id'    => $job->id,
            'tool'      => 'playwright',
            'repoPath'  => $config->getConfigValue('repoPath'),
            'testDir'   => $config->getConfigValue('testDir', 'tests'),
            'baseUrl'   => $config->getConfigValue('baseUrl'),
            'browser'   => $config->getConfigValue('browser', 'chromium'),
            'headed'    => filter_var($config->getConfigValue('headed', false), FILTER_VALIDATE_BOOLEAN),
            'extraArgs' => $config->getConfigValue('extraArgs', ''),
            'cases'     => array_values(array_map(function ($c) {
                return [
                    'tc_id'           => $c['tc_id'],
                    'run_case_id'     => $c['run_case_id'],
                    'test_file'       => $c['test_file'],
                    'test_identifier' => $c['test_identifier'],
                    'config'          => $c['config'] ?? [],
                ];
            }, $cases)),
        ];
    }
}
