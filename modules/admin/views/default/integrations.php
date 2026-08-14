<?php
use yii\helpers\Html;
use yii\helpers\Url;
use app\models\ToolIntegration;

$this->title = 'Integrations';
$this->params['breadcrumbs'] = [['label' => 'Admin'], ['label' => 'Integrations']];

$toolDefs = ToolIntegration::getToolList();
$activeTools = [];
foreach ($tools as $t) { $activeTools[$t['tool_type']] = $t; }
?>
<div class="admin-page">
  <div class="page-header">
    <div>
      <h4 class="page-title mb-0">Integrations</h4>
      <p class="page-subtitle">Connect external tools and services</p>
    </div>
  </div>

  <div class="row g-3">
    <?php foreach ($toolDefs as $type => $def):
      $cfg = isset($activeTools[$type]) ? $activeTools[$type] : null;
      $isActive = $cfg && $cfg['is_active'];
      $configData = $cfg ? (function($raw) { $d = json_decode($raw, true); return is_array($d) ? $d : (is_string($d) ? json_decode($d, true) : []); })($cfg['config']) : [];
      $fields = ToolIntegration::getFieldDefinitions($type);
      $summaryKey = !empty($fields) ? $fields[0]['key'] : 'url';
    ?>
    <div class="col-md-6 col-lg-4">
      <div class="pf-card h-100">
        <div class="pf-card-body">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div style="width:48px;height:48px;border-radius:var(--radius-md);background:<?= $def['color'] ?>15;display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="<?= $def['icon'] ?>" style="font-size:22px;color:<?= $def['color'] ?>"></i>
            </div>
            <div class="flex-grow-1">
              <div class="fw-600" style="font-size:14px"><?= $def['label'] ?></div>
              <div style="font-size:11px;color:var(--text-muted)">
                <?php if ($isActive): ?>
                <span style="color:var(--pf-success)"><i class="fas fa-check-circle"></i> Connected</span>
                <?php else: ?>
                <span style="color:var(--text-muted)"><i class="fas fa-times-circle"></i> Not configured</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input integration-toggle" type="checkbox" data-tool="<?= $type ?>" <?= $isActive ? 'checked' : '' ?> style="cursor:pointer">
            </div>
          </div>

          <?php if ($cfg && !empty($configData[$summaryKey])): ?>
          <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;padding:8px 10px;background:var(--bg-main);border-radius:var(--radius-sm)">
            <div><strong><?= $fields[0]['label'] ?? 'URL' ?>:</strong> <?= Html::encode($configData[$summaryKey]) ?></div>
          </div>
          <?php endif; ?>

          <div class="d-flex gap-2">
            <button class="btn-pf btn-pf-secondary btn-pf-sm configure-tool" data-tool="<?= $type ?>" data-label="<?= $def['label'] ?>" data-config='<?php if ($cfg): $_raw = $cfg['config']; $_d = json_decode($_raw, true); if (!is_array($_d) && is_string($_d)) { $_d = json_decode($_d, true); } echo json_encode(array_merge(['id' => $cfg['id'], 'name' => $cfg['name'], 'is_active' => $cfg['is_active']], is_array($_d) ? $_d : []), JSON_HEX_APOS); else: echo '{}'; endif; ?>'>
              <i class="fas fa-cog"></i> Configure
            </button>
            <?php if ($isActive): ?>
            <button class="btn-pf btn-pf-secondary btn-pf-sm test-tool" data-tool="<?= $type ?>">
              <i class="fas fa-plug"></i> Test
            </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Configure Modal -->
<div class="modal fade" id="configModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Configure <span id="modalToolLabel"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" action="<?= Url::to(['default/save-integration']) ?>">
        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
        <input type="hidden" name="tool_type" id="modalToolType">
        <div class="modal-body" id="modalFields">
          <div class="pf-form-group">
            <label class="pf-label">Name</label>
            <input type="text" name="name" id="modalToolName" class="pf-input" required>
          </div>
          <div id="toolSpecificFields"></div>
          <div class="pf-form-group">
            <label class="pf-label">
              <input type="checkbox" name="is_active" value="1" checked id="modalToolActive">
              Active
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-pf btn-pf-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-pf btn-pf-primary"><i class="fas fa-save"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$js = <<<JS
(function() {

    function getFieldDefs(type) {
        const defs = {
            'jira': [{"key":"baseUrl","label":"Jira Base URL","type":"url","required":true,"placeholder":"https://your-domain.atlassian.net"},{"key":"username","label":"Username","type":"text","required":true,"placeholder":"user@example.com"},{"key":"password","label":"API Token","type":"password","required":true,"placeholder":"Jira API token"},{"key":"projectKey","label":"Project Key","type":"text","required":true,"placeholder":"e.g. PROJ"}],
            'gitlab': [{"key":"url","label":"GitLab Server URL","type":"url","required":true,"placeholder":"https://gitlab.example.com"},{"key":"token","label":"Personal Access Token","type":"password","required":true,"placeholder":"GitLab PAT"}],
            'github': [{"key":"url","label":"GitHub API URL","type":"url","required":true,"placeholder":"https://api.github.com"},{"key":"token","label":"Personal Access Token","type":"password","required":true,"placeholder":"GitHub PAT"}],
            'onlyoffice': [{"key":"onlyOfficeUrl","label":"Document API URL","type":"url","required":true,"placeholder":"https://server:9443/web-apps/apps/api/documents/api.js"},{"key":"onlyOfficePluginUrl","label":"Plugins API URL","type":"url","required":false,"placeholder":"https://server:9443/web-apps/apps/api/documents/plugin.js"},{"key":"nodeServerUrl","label":"Node Server URL","type":"url","required":false,"placeholder":"https://node-server:3010"}],
            'drawio': [{"key":"embedUrl","label":"Embed Editor URL","type":"url","required":true,"placeholder":"https://embed.diagrams.net"},{"key":"exportUrl","label":"Export Service URL","type":"url","required":false,"placeholder":"https://convert.diagrams.net/node/export"},{"key":"saveUrl","label":"Save Service URL","type":"url","required":false,"placeholder":"https://convert.diagrams.net/node/save"}],
            'ldap': [{"key":"host","label":"LDAP Host","type":"text","required":true,"placeholder":"ldap://ldap.example.com"},{"key":"port","label":"Port","type":"number","required":true,"placeholder":"389"},{"key":"baseDn","label":"Base DN","type":"text","required":true,"placeholder":"dc=example,dc=com"},{"key":"userDn","label":"User DN","type":"text","required":true,"placeholder":"ou=people,dc=example,dc=com"},{"key":"bindDn","label":"Bind DN","type":"text","required":false,"placeholder":"cn=admin,dc=example,dc=com"},{"key":"bindPassword","label":"Bind Password","type":"password","required":false,"placeholder":"Bind DN password"}],
            'mpp': [{"key":"url","label":"Server URL","type":"url","required":true,"placeholder":"https://mpp-server"},{"key":"token","label":"API Key","type":"password","required":false,"placeholder":"Optional API key"}],
            'slack': [{"key":"url","label":"Webhook URL","type":"url","required":true,"placeholder":"https://hooks.slack.com/services/..."},{"key":"token","label":"Bot Token","type":"password","required":false,"placeholder":"xoxb-..."}],
            'teams': [{"key":"url","label":"Webhook URL","type":"url","required":true,"placeholder":"https://outlook.office.com/webhook/..."},{"key":"token","label":"Access Token","type":"password","required":false,"placeholder":"Optional token"}],
            'smtp': [{"key":"host","label":"SMTP Host","type":"text","required":true,"placeholder":"smtp.example.com"},{"key":"port","label":"SMTP Port","type":"number","required":true,"placeholder":"587"},{"key":"encryption","label":"Encryption (none/tls/ssl)","type":"text","required":false,"placeholder":"tls"},{"key":"username","label":"SMTP Username","type":"text","required":false,"placeholder":"user@example.com"},{"key":"password","label":"SMTP Password","type":"password","required":false,"placeholder":"SMTP password or app password"},{"key":"fromEmail","label":"From Email","type":"text","required":true,"placeholder":"noreply@example.com"},{"key":"fromName","label":"From Name","type":"text","required":false,"placeholder":"ProFlow Notifications"}]
        };
        return defs[type] || [];
    }

    function renderFields(type, config) {
        const container = document.getElementById('toolSpecificFields');
        const fields = getFieldDefs(type);
        config = config || {};
        let html = '';
        fields.forEach(function(f) {
            var rawVal = config[f.key];
            var val = (rawVal !== undefined && rawVal !== null) ? String(rawVal).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;') : '';
            var required = f.required ? 'required' : '';
            var inputId = 'field-' + f.key;
            var inputHtml = '';
            if (f.type === 'password') {
                var hasValue = (rawVal !== undefined && rawVal !== null && String(rawVal).trim() !== '');
                var placeholder = hasValue ? 'Enter new token to change' : (f.placeholder || '');
                inputHtml = '<input type="password" name="' + f.key + '" id="' + inputId + '" class="pf-input" placeholder="' + placeholder + '" ' + required + ' autocomplete="off">';
                if (hasValue) {
                    inputHtml += '<input type="hidden" name="_existing_' + f.key + '" value="' + val + '">';
                }
            } else if (f.type === 'number') {
                inputHtml = '<input type="number" name="' + f.key + '" id="' + inputId + '" class="pf-input" value="' + val + '" placeholder="' + (f.placeholder || '') + '" ' + required + '>';
            } else {
                inputHtml = '<input type="' + (f.type || 'text') + '" name="' + f.key + '" id="' + inputId + '" class="pf-input" value="' + val + '" placeholder="' + (f.placeholder || '') + '" ' + required + '>';
            }
            html += '<div class="pf-form-group"><label class="pf-label">' + f.label + (f.required ? ' <span style="color:var(--pf-danger)">*</span>' : '') + '</label>' + inputHtml + '</div>';
        });
        container.innerHTML = html;
    }

    document.querySelectorAll('.configure-tool').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var type = this.dataset.tool;
            var label = this.dataset.label;
            var config = {};
            try {
                config = JSON.parse(this.dataset.config) || {};
            } catch(e) {}
            document.getElementById('modalToolLabel').textContent = label;
            document.getElementById('modalToolType').value = type;
            document.getElementById('modalToolName').value = config.name || config.id ? (config.name || label) : label;
            document.getElementById('modalToolActive').checked = config.is_active != 0;
            renderFields(type, config);
            new bootstrap.Modal(document.getElementById('configModal')).show();
        });
    });

    document.querySelectorAll('.test-tool').forEach(btn => {
        btn.addEventListener('click', async function() {
            const type = this.dataset.tool;
            const cfgBtn = this.parentElement.querySelector('.configure-tool');
            let cfg = {};
            if (cfgBtn) {
                try { cfg = JSON.parse(cfgBtn.dataset.config) || {}; } catch(e) {}
            }
            // If config is empty or missing required fields, send without config to let backend read from DB
            const sendConfig = (cfg.baseUrl || cfg.url) ? cfg : {};
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
            try {
                const res = await fetch('/admin/default/test-integration', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
                    body: JSON.stringify({tool_type: type, config: sendConfig})
                });
                const data = await res.json();
                showToast(data.message || 'Test completed', data.success ? 'success' : 'danger');
            } catch(e) {
                showToast('Connection failed', 'danger');
            }
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-plug"></i> Test';
        });
    });

    document.querySelectorAll('.integration-toggle').forEach(cb => {
        cb.addEventListener('change', async function() {
            await fetch('/admin/default/save-integration', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({tool_type: this.dataset.tool, is_active: this.checked ? 1 : 0})
            });
            showToast('Integration ' + (this.checked ? 'enabled' : 'disabled'), 'success');
        });
    });
})();
JS;
$this->registerJs($js);
?>
