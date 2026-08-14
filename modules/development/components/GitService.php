<?php
namespace app\modules\development\components;

use Yii;
use app\models\GitConfig;

/**
 * GitService — PHP client for the Node.js git workspace service (node-app/git).
 *
 * All real git operations (clone/fetch/pull/branch/commit/push/diff/log) run on
 * the Node companion server, which owns per-project workspaces and writes
 * dev_commits back to MySQL. PHP never executes git directly.
 * PR/MR creation and merge use the provider REST API (GitLab/GitHub) when
 * configured; otherwise the UI falls back to manual URL entry.
 */
class GitService
{
    /** @var GitConfig|null */
    public $config;

    /** @var int */
    public $projectId;

    public function __construct($projectId)
    {
        $this->projectId = (int)$projectId;
        $this->config = GitConfig::find()
            ->where(['project_id' => $this->projectId, 'is_active' => 1])
            ->orderBy(['id' => SORT_DESC])
            ->one();
    }

    public function isConfigured()
    {
        return $this->config && $this->config->server_url && $this->config->repository_name;
    }

    /**
     * Probe the node git service. Returns [bool $ok, string $message].
     */
    public function isAvailable()
    {
        list($ok, $result) = $this->rawRequest('GET', '/git/health');
        if (!$ok) return [false, 'Git service unreachable: ' . $result];
        $data = json_decode($result, true);
        if (!is_array($data) || empty($data['success'])) {
            if (strpos((string)$result, 'Cannot GET') !== false) {
                return [false, 'Git routes not registered on the Node.js server — restart node-app/server.js.'];
            }
            return [false, 'Unexpected response from git service.'];
        }
        return [true, 'Git service ready (git ' . ($data['git_version'] ?? 'unknown') . ').'];
    }

    /**
     * Verify remote repository connectivity (§17). Returns decoded node response.
     */
    public function verifyRemote()
    {
        return $this->request('POST', '/git/verify', ['repo' => $this->repoPayload()]);
    }

    /** Clone if missing, otherwise fetch + ff-only pull. */
    public function sync($devTaskId = null, $branch = null)
    {
        return $this->request('POST', '/git/sync', [
            'repo' => $this->repoPayload(),
            'dev_task_id' => $devTaskId,
            'branch' => $branch,
        ], 120);
    }

    public function status($branch = null)
    {
        return $this->request('POST', '/git/status', ['repo' => $this->repoPayload(), 'branch' => $branch]);
    }

    public function tree($branch = null)
    {
        return $this->request('POST', '/git/tree', ['repo' => $this->repoPayload(), 'branch' => $branch]);
    }

    public function readFile($path, $branch = null)
    {
        return $this->request('POST', '/git/file/read', ['repo' => $this->repoPayload(), 'path' => $path, 'branch' => $branch]);
    }

    public function writeFile($path, $content, $branch = null)
    {
        return $this->request('POST', '/git/file/write', ['repo' => $this->repoPayload(), 'path' => $path, 'content' => $content, 'branch' => $branch]);
    }

    public function diff($file = null, $staged = false, $branch = null)
    {
        return $this->request('POST', '/git/diff', ['repo' => $this->repoPayload(), 'file' => $file, 'staged' => $staged ? 1 : 0, 'branch' => $branch]);
    }

    public function createBranch($branch, $devTaskId = null)
    {
        return $this->request('POST', '/git/branch', ['repo' => $this->repoPayload(), 'branch' => $branch, 'dev_task_id' => $devTaskId], 60);
    }

    public function commit($devTaskId, $message, array $files, $authorName, $authorEmail, $branch = null, $userId = null)
    {
        return $this->request('POST', '/git/commit', [
            'repo' => $this->repoPayload(),
            'dev_task_id' => $devTaskId,
            'message' => $message,
            'files' => $files,
            'author_name' => $authorName,
            'author_email' => $authorEmail,
            'branch' => $branch,
            'user_id' => $userId,
        ], 60);
    }

    public function push($devTaskId = null, $branch = null)
    {
        return $this->request('POST', '/git/push', ['repo' => $this->repoPayload(), 'dev_task_id' => $devTaskId, 'branch' => $branch], 120);
    }

    public function log($devTaskId = null, $branch = null, $limit = 30)
    {
        return $this->request('POST', '/git/log', ['repo' => $this->repoPayload(), 'dev_task_id' => $devTaskId, 'branch' => $branch, 'limit' => $limit], 60);
    }

    /**
     * Repo descriptor passed to the node service. Token included — node masks
     * it in logs/responses; never rendered into views.
     */
    public function repoPayload()
    {
        $c = $this->config;
        return [
            'project_id'       => $this->projectId,
            'provider'         => $c->provider ?: 'gitlab',
            'server_url'       => $c->server_url,
            'access_token'     => $this->resolveToken(),
            'group_namespace'  => $c->group_namespace,
            'repository_name'  => $c->repository_name,
            'default_branch'   => $c->default_branch ?: 'main',
            'branch_prefix'    => isset($c->branch_prefix) ? ($c->branch_prefix ?: 'feature/') : 'feature/',
        ];
    }

    /**
     * Access token resolution: the project's git_config token wins; when it is
     * empty, fall back to the global provider integration (Admin → Integrations)
     * so the same GitHub/GitLab account token does not have to be repeated
     * per project.
     */
    public function resolveToken()
    {
        if ($this->config && !empty($this->config->access_token)) {
            return $this->config->access_token;
        }
        $provider = $this->config ? $this->config->provider : null;
        if (!in_array($provider, ['gitlab', 'github'], true)) {
            return null;
        }
        static $globalTokens = [];
        if (!array_key_exists($provider, $globalTokens)) {
            $raw = Yii::$app->db->createCommand(
                'SELECT config FROM tool_integrations WHERE tool_type = :t AND is_active = 1 ORDER BY id DESC LIMIT 1',
                [':t' => $provider]
            )->queryScalar();
            $cfg = $raw ? json_decode($raw, true) : null;
            if (is_string($cfg)) $cfg = json_decode($cfg, true); // legacy double-encoded rows
            $globalTokens[$provider] = (is_array($cfg) && !empty($cfg['token'])) ? $cfg['token'] : null;
        }
        return $globalTokens[$provider];
    }

    // ------------------------------------------------------------------
    // Provider REST API (PR/MR create + merge) — PHP side, not node.
    // ------------------------------------------------------------------

    /**
     * Create a pull/merge request via provider API.
     * @return array [bool $ok, string $message, array $prData] prData: pr_number, pr_url
     */
    public function createPullRequestApi($sourceBranch, $targetBranch, $title, $description = '')
    {
        $c = $this->config;
        $token = $this->resolveToken();
        if (!$c || !$token) {
            return [false, 'No access token configured (project Git Config or Admin → Integrations) — create the pull request on the provider and paste its URL instead.', []];
        }
        if ($c->provider === 'gitlab') {
            $base = rtrim($c->server_url, '/');
            $project = urlencode(trim($c->group_namespace . '/' . $c->repository_name, '/'));
            list($ok, $body, $code) = $this->apiRequest('POST',
                $base . '/api/v4/projects/' . $project . '/merge_requests',
                ['PRIVATE-TOKEN: ' . $token],
                ['source_branch' => $sourceBranch, 'target_branch' => $targetBranch, 'title' => $title, 'description' => $description]);
            if (!$ok) return [false, 'GitLab API request failed: ' . $body, []];
            $data = json_decode($body, true);
            if ($code >= 400 || empty($data['web_url'])) {
                return [false, 'GitLab rejected the request: ' . ($data['message'] ?? ('HTTP ' . $code)), []];
            }
            return [true, 'Merge request created.', ['pr_number' => (string)$data['iid'], 'pr_url' => $data['web_url']]];
        }
        if ($c->provider === 'github') {
            $base = rtrim($c->server_url, '/');
            $api = (strpos($base, 'github.com') !== false) ? 'https://api.github.com' : $base . '/api/v3';
            $repo = trim($c->group_namespace . '/' . $c->repository_name, '/');
            list($ok, $body, $code) = $this->apiRequest('POST',
                $api . '/repos/' . $repo . '/pulls',
                ['Authorization: token ' . $token, 'Accept: application/vnd.github+json'],
                ['head' => $sourceBranch, 'base' => $targetBranch, 'title' => $title, 'body' => $description]);
            if (!$ok) return [false, 'GitHub API request failed: ' . $body, []];
            $data = json_decode($body, true);
            if ($code >= 400 || empty($data['html_url'])) {
                return [false, 'GitHub rejected the request: ' . ($data['message'] ?? ('HTTP ' . $code)), []];
            }
            return [true, 'Pull request created.', ['pr_number' => (string)$data['number'], 'pr_url' => $data['html_url']]];
        }
        return [false, 'Automatic PR creation is not supported for provider "' . $c->provider . '" — create it on the provider and paste the URL.', []];
    }

    /**
     * Merge a pull/merge request via provider API.
     * @return array [bool $ok, string $message]
     */
    public function mergePullRequestApi($prNumber)
    {
        $c = $this->config;
        $token = $this->resolveToken();
        if (!$c || !$token) {
            return [false, 'No access token configured (project Git Config or Admin → Integrations) — merge on the provider, then use "Mark Merged".'];
        }
        if ($c->provider === 'gitlab') {
            $base = rtrim($c->server_url, '/');
            $project = urlencode(trim($c->group_namespace . '/' . $c->repository_name, '/'));
            list($ok, $body, $code) = $this->apiRequest('PUT',
                $base . '/api/v4/projects/' . $project . '/merge_requests/' . urlencode($prNumber) . '/merge',
                ['PRIVATE-TOKEN: ' . $token], []);
            if (!$ok) return [false, 'GitLab API request failed: ' . $body];
            $data = json_decode($body, true);
            if ($code >= 400) return [false, 'GitLab rejected the merge: ' . ($data['message'] ?? ('HTTP ' . $code))];
            return [true, 'Merge request merged.'];
        }
        if ($c->provider === 'github') {
            $base = rtrim($c->server_url, '/');
            $api = (strpos($base, 'github.com') !== false) ? 'https://api.github.com' : $base . '/api/v3';
            $repo = trim($c->group_namespace . '/' . $c->repository_name, '/');
            list($ok, $body, $code) = $this->apiRequest('PUT',
                $api . '/repos/' . $repo . '/pulls/' . urlencode($prNumber) . '/merge',
                ['Authorization: token ' . $token, 'Accept: application/vnd.github+json'], []);
            if (!$ok) return [false, 'GitHub API request failed: ' . $body];
            $data = json_decode($body, true);
            if ($code >= 400) return [false, 'GitHub rejected the merge: ' . ($data['message'] ?? ('HTTP ' . $code))];
            return [true, 'Pull request merged.'];
        }
        return [false, 'Automatic merge is not supported for provider "' . $c->provider . '".'];
    }

    // ------------------------------------------------------------------

    /**
     * Call node git service; returns decoded JSON array (with 'success' key)
     * or ['success' => false, 'error' => ...].
     */
    protected function request($method, $path, $data = null, $timeout = 30)
    {
        list($ok, $result) = $this->rawRequest($method, $path, $data, $timeout);
        if (!$ok) return ['success' => false, 'error' => $result];
        $decoded = json_decode($result, true);
        if (!is_array($decoded)) return ['success' => false, 'error' => 'Unexpected response from git service.'];
        return $decoded;
    }

    protected function rawRequest($method, $path, $data = null, $timeout = 30)
    {
        $base = rtrim(Yii::$app->params['nodeServerUrl'] ?? '', '/');
        if (!$base) return [false, 'nodeServerUrl is not configured.'];

        $ch = curl_init($base . $path);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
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

        if ($errno) return [false, 'Git service connection failed: ' . $error];
        return [true, $body];
    }

    /**
     * @return array [bool $ok, string $bodyOrError, int $httpCode]
     */
    protected function apiRequest($method, $url, array $headers, array $data)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_USERAGENT, 'ProFlow-Development/2.0');
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge(['Content-Type: application/json'], $headers));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($errno) return [false, $error, 0];
        return [true, $body, $code];
    }
}
