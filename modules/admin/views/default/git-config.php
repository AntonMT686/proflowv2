<?php
use yii\helpers\Html;
use yii\helpers\Url;
use app\models\GitConfig;

$this->title = 'Git Configuration';
$this->params['breadcrumbs'] = [
    ['label' => 'Admin'],
    ['label' => 'Projects', 'url' => ['default/projects']],
    ['label' => $project->code, 'url' => ['default/project-config', 'id' => $project->id]],
    ['label' => 'Git Config'],
];

$providerOptions = GitConfig::getProviderOptions();
$provider = $model ? $model['provider'] : 'gitlab';
$providerIcons = ['gitlab' => 'fab fa-gitlab', 'github' => 'fab fa-github', 'bitbucket' => 'fab fa-bitbucket', 'azure' => 'fab fa-microsoft'];
$providerPlaceholders = [
    'gitlab'    => 'https://gitlab.com or https://gitlab.example.com',
    'github'    => 'https://github.com or https://github.example.com',
    'bitbucket' => 'https://bitbucket.org',
    'azure'     => 'https://dev.azure.com',
];
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Git Configuration</h4>
      <p class="page-subtitle"><?= Html::encode($project->name) ?> (<?= Html::encode($project->code) ?>)</p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= Url::to(['default/project-config', 'id' => $project->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm">
        <i class="fas fa-arrow-left"></i> Back to Project
      </a>
    </div>
  </div>

  <div class="row g-3">
    <!-- Config Form -->
    <div class="col-md-7">
      <div class="pf-card">
        <div class="pf-card-header">
          <span><i class="fas fa-code-branch me-1"></i> Repository Settings</span>
          <?php if ($model): ?>
          <span class="badge bg-<?= $model['is_active'] ? 'success' : 'secondary' ?>"><?= $model['is_active'] ? 'Active' : 'Inactive' ?></span>
          <?php endif; ?>
        </div>
        <div class="pf-card-body">
          <form method="post" action="<?= Url::to(['default/git-config', 'projectId' => $project->id]) ?>" id="gitConfigForm">
            <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">

            <div class="pf-form-group">
              <label class="pf-label">Git Provider <span style="color:var(--pf-danger)">*</span></label>
              <select name="provider" id="gitProvider" class="pf-select">
                <?php foreach ($providerOptions as $k => $v): ?>
                <option value="<?= $k ?>" <?= $provider === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="pf-form-group">
              <label class="pf-label">Server URL <span style="color:var(--pf-danger)">*</span></label>
              <input type="text" name="server_url" id="gitServerUrl" class="pf-input" required
                     value="<?= Html::encode($model['server_url'] ?? '') ?>"
                     placeholder="<?= Html::encode($providerPlaceholders[$provider]) ?>">
              <small style="color:var(--text-muted);font-size:11px">Base URL of the git server. A local path or <code>file://</code> URL also works for testing.</small>
            </div>

            <div class="pf-form-group">
              <label class="pf-label">Access Token</label>
              <input type="password" name="access_token" id="gitAccessToken" class="pf-input" autocomplete="off"
                     placeholder="<?= !empty($model['access_token']) ? 'Token saved — enter a new one to change it' : 'Personal access token (PAT)' ?>">
              <small style="color:var(--text-muted);font-size:11px">
                Required for private repositories and provider-API pull requests (GitLab/GitHub).
                <?php if (!empty($model['access_token'])): ?>Leave blank to keep the current token.<?php endif; ?>
                If left empty, the token from <strong>Admin &rarr; Integrations</strong> (GitLab/GitHub) is used automatically.
              </small>
            </div>

            <div class="row g-2">
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">Group / Namespace</label>
                  <input type="text" name="group_namespace" class="pf-input"
                         value="<?= Html::encode($model['group_namespace'] ?? '') ?>"
                         placeholder="e.g. my-team">
                </div>
              </div>
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">Repository Name <span style="color:var(--pf-danger)">*</span></label>
                  <input type="text" name="repository_name" class="pf-input" required
                         value="<?= Html::encode($model['repository_name'] ?? '') ?>"
                         placeholder="e.g. my-app">
                </div>
              </div>
            </div>

            <div class="row g-2">
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">Default Branch</label>
                  <input type="text" name="default_branch" class="pf-input"
                         value="<?= Html::encode($model['default_branch'] ?? 'main') ?>"
                         placeholder="main">
                </div>
              </div>
              <div class="col-md-6">
                <div class="pf-form-group">
                  <label class="pf-label">Branch Prefix</label>
                  <input type="text" name="branch_prefix" class="pf-input"
                         value="<?= Html::encode($model['branch_prefix'] ?? 'feature/') ?>"
                         placeholder="feature/">
                  <small style="color:var(--text-muted);font-size:11px">New dev-task branches are named <code>&lt;prefix&gt;DEV-NNN-slug</code>.</small>
                </div>
              </div>
            </div>

            <div class="pf-form-group">
              <label class="pf-label">Webhook URL <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
              <input type="text" name="webhook_url" class="pf-input"
                     value="<?= Html::encode($model['webhook_url'] ?? '') ?>"
                     placeholder="https://...">
            </div>

            <div class="pf-form-group">
              <label class="pf-label" style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="is_active" value="1" <?= (!$model || $model['is_active']) ? 'checked' : '' ?>>
                Active (used by the Development module)
              </label>
            </div>

            <div class="d-flex gap-2 flex-wrap">
              <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save Configuration</button>
              <button type="button" id="testGitConfigBtn" class="btn-pf btn-pf-secondary"><i class="fas fa-plug"></i> Test Connection</button>
            </div>
          </form>

          <?php if ($model): ?>
          <form method="post" action="<?= Url::to(['default/git-config-remove', 'projectId' => $project->id]) ?>" class="mt-3"
                onsubmit="return confirm('Remove the Git configuration for this project? Development workspace features will stop working.');">
            <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
            <button type="submit" class="btn-pf btn-pf-secondary btn-pf-sm">
              <i class="fas fa-trash" style="color:var(--pf-danger)"></i> Remove Configuration
            </button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Info / Status -->
    <div class="col-md-5">
      <div class="pf-card">
        <div class="pf-card-header">
          <span><i class="fas fa-circle-info me-1"></i> How This Is Used</span>
        </div>
        <div class="pf-card-body" style="font-size:13px;color:var(--text-muted)">
          <p>The Development module uses this configuration for its Git workflow:</p>
          <ul class="mb-3" style="padding-left:18px">
            <li>Clone / pull / branch / commit / push from the browser workspace</li>
            <li>Suggested branch names from the branch prefix</li>
            <li>Merge/pull request creation and merge via the provider API (GitLab and GitHub)</li>
          </ul>
          <p class="mb-2"><i class="fas fa-server me-1"></i> The Node.js companion server (port 3010) must be running — it owns the git workspaces and performs all git operations.</p>
          <p class="mb-0"><i class="fas fa-key me-1"></i> The access token is stored server-side only and never rendered into pages; it is masked in service logs.</p>
        </div>
      </div>

      <?php if ($model): ?>
      <div class="pf-card mt-3">
        <div class="pf-card-header">
          <span><i class="fas fa-link me-1"></i> Current Configuration</span>
        </div>
        <div class="pf-card-body">
          <div class="d-flex align-items-center gap-3">
            <div style="width:40px;height:40px;border-radius:var(--radius-sm);background:rgba(59,79,232,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="<?= $providerIcons[$provider] ?? 'fas fa-git-alt' ?>" style="font-size:20px;color:var(--pf-primary)"></i>
            </div>
            <div class="flex-grow-1">
              <div style="font-size:13px;font-weight:600"><?= Html::encode($providerOptions[$provider] ?? ucfirst($provider)) ?></div>
              <div style="font-size:11px;color:var(--text-muted)"><?= Html::encode($model['server_url']) ?></div>
              <div style="font-size:11px;color:var(--text-muted)">
                <?= Html::encode(trim(($model['group_namespace'] ?? '') . '/' . ($model['repository_name'] ?? ''), '/')) ?>
                &middot; <?= Html::encode($model['default_branch']) ?>
                &middot; prefix <code><?= Html::encode($model['branch_prefix'] ?? 'feature/') ?></code>
              </div>
              <div style="font-size:11px;color:var(--text-muted)">
                Token: <?= !empty($model['access_token'])
                    ? '<span style="color:var(--pf-success)">configured for this project</span>'
                    : (!empty($globalTokenAvailable)
                        ? '<span style="color:var(--pf-success)">using global token from Admin &rarr; Integrations</span>'
                        : 'not set') ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
$testUrl = Url::to(['default/git-config-test', 'projectId' => $project->id]);
$placeholdersJson = json_encode($providerPlaceholders);
$js = <<<JS
(function() {
    var providerPlaceholders = {$placeholdersJson};

    document.getElementById('gitProvider').addEventListener('change', function() {
        var input = document.getElementById('gitServerUrl');
        input.placeholder = providerPlaceholders[this.value] || '';
    });

    document.getElementById('testGitConfigBtn').addEventListener('click', async function() {
        var btn = this;
        var form = document.getElementById('gitConfigForm');
        if (!form.reportValidity()) return;

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
        try {
            var res = await fetch('{$testUrl}', {
                method: 'POST',
                headers: {'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
                body: new FormData(form)
            });
            var data = await res.json();
            showToast(data.message || 'Test completed', data.success ? 'success' : 'danger');
        } catch (e) {
            showToast('Connection test failed: ' + e.message, 'danger');
        }
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-plug"></i> Test Connection';
    });
})();
JS;
$this->registerJs($js);
?>
