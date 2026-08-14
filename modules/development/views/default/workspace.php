<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $dev app\models\DevTask */
/* @var $gitConfigured bool */
/* @var $gitConfig app\models\GitConfig|null */
/* @var $gitAvailable bool */
/* @var $gitMessage string */
/* @var $canWork bool */

$devId = $dev->dev_id ?: $dev->getDevTaskId();
$this->title = 'Workspace - ' . $devId;
$this->params['breadcrumbs'] = [
    ['label' => 'Development', 'url' => ['default/index']],
    ['label' => $devId, 'url' => ['default/view', 'id' => $dev->id]],
    ['label' => 'Workspace'],
];
$ready = $gitConfigured && $gitAvailable;
?>
<style>
.ws-layout { display:flex; flex-direction:column; gap:12px; }
.ws-top { display:flex; align-items:center; gap:16px; flex-wrap:wrap; font-size:12px; }
.ws-top .ws-item { display:flex; align-items:center; gap:6px; }
.ws-main { display:flex; gap:12px; min-height:480px; }
.ws-tree { flex:0 0 240px; overflow:auto; max-height:600px; }
.ws-tree-item { padding:3px 8px; font-size:12px; cursor:pointer; border-radius:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ws-tree-item:hover { background:var(--bg-main); }
.ws-tree-item.active { background:var(--pf-primary); color:#fff; }
.ws-editor-wrap { flex:1; display:flex; flex-direction:column; min-width:0; }
#wsEditor { flex:1; min-height:420px; border:1px solid var(--card-border); border-radius:var(--radius-sm); }
#wsEditorFallback { width:100%; min-height:420px; font-family:monospace; font-size:12px; display:none; }
.ws-panel { font-size:12px; }
.ws-changes { max-height:180px; overflow:auto; }
.ws-diff { max-height:260px; overflow:auto; background:#0d1117; color:#c9d1d9; padding:10px; border-radius:var(--radius-sm); font-family:monospace; font-size:11px; line-height:1.5; white-space:pre-wrap; word-break:break-all; }
.ws-diff .d-add { color:#3fb950; }
.ws-diff .d-del { color:#f85149; }
.ws-diff .d-hunk { color:#79c0ff; }
.ws-status-line { font-size:12px; color:var(--text-muted); }
.ws-banner { padding:12px 14px; border-radius:var(--radius-sm); font-size:13px; margin-bottom:12px; }
.ws-banner-warn { background:rgba(232,168,0,0.1); }
.ws-banner-err { background:rgba(220,53,69,0.08); }
</style>

<div class="development-page">
  <?= $this->render('_header', [
      'title' => 'Development Workspace — ' . $devId,
      'subtitle' => Html::encode($dev->title),
      'breadcrumbs' => [['label' => $devId, 'url' => ['default/view', 'id' => $dev->id]], ['label' => 'Workspace']],
      'actionsHtml' => '<a href="' . Url::to(['default/view', 'id' => $dev->id]) . '" class="btn-pf btn-pf-secondary"><i class="fas fa-arrow-left"></i> Back to Task</a>',
  ]) ?>

  <?php if (!$gitConfigured): ?>
  <div class="ws-banner ws-banner-err">
    <i class="fas fa-exclamation-circle me-1"></i> <b>Repository Connection Failed ✕</b> — no Git repository is configured for this project.
    An administrator can add one under <b>Admin → Git Config</b> (server URL, repository name, access token).
  </div>
  <?php elseif (!$gitAvailable): ?>
  <div class="ws-banner ws-banner-err">
    <i class="fas fa-exclamation-circle me-1"></i> <b>Repository Connection Failed ✕</b> — <?= Html::encode($gitMessage) ?>
    <div style="font-size:11px;margin-top:4px">The ProFlow companion server (node-app) must be running: <code>cd node-app &amp;&amp; node server.js</code></div>
  </div>
  <?php endif; ?>

  <?php if ($ready): ?>
  <div class="pf-card mb-3">
    <div class="pf-card-body py-2">
      <div class="ws-top">
        <div class="ws-item"><i class="fas fa-tasks" style="color:var(--pf-primary)"></i> <b><?= Html::encode($devId) ?></b></div>
        <div class="ws-item"><i class="fas fa-database" style="color:var(--text-muted)"></i> <?= Html::encode(($gitConfig->group_namespace ? $gitConfig->group_namespace . '/' : '') . $gitConfig->repository_name) ?></div>
        <div class="ws-item"><i class="fas fa-code-branch" style="color:var(--text-muted)"></i> <span id="wsBranch"><?= Html::encode($dev->branch_name ?: '(no branch yet)') ?></span></div>
        <div class="ws-item" id="wsConnBadge"><span class="badge bg-secondary">Checking connection…</span></div>
        <div class="ms-auto d-flex gap-2">
          <button class="btn-pf btn-pf-secondary btn-pf-sm" id="btnSync" title="Get the latest code from the shared repository (clone on first use, then pull)"><i class="fas fa-sync-alt"></i> Sync</button>
          <?php if ($canWork): ?>
          <button class="btn-pf btn-pf-primary btn-pf-sm" id="btnBranch" title="Create a separate workspace (branch) for this task's changes"><i class="fas fa-code-branch"></i> Create Branch</button>
          <?php endif; ?>
        </div>
      </div>
      <div class="ws-status-line mt-1" id="wsStatusLine">Workspace not loaded yet — click <b>Sync</b> to prepare it.</div>
    </div>
  </div>

  <div class="ws-main">
    <!-- File tree -->
    <div class="pf-card ws-tree">
      <div class="pf-card-header" style="font-size:12px">Files</div>
      <div class="pf-card-body p-1" id="wsTree"><div style="padding:10px;font-size:12px;color:var(--text-muted)">Sync the workspace to browse files.</div></div>
    </div>

    <!-- Editor -->
    <div class="ws-editor-wrap">
      <div class="pf-card mb-2" style="flex:1;display:flex;flex-direction:column">
        <div class="pf-card-header d-flex justify-content-between align-items-center" style="font-size:12px">
          <span id="wsCurrentFile">No file open</span>
          <div class="d-flex gap-2">
            <?php if ($canWork): ?>
            <button class="btn-pf btn-pf-primary btn-pf-sm" id="btnSave" disabled title="Save the file in your workspace"><i class="fas fa-save"></i> Save</button>
            <?php endif; ?>
          </div>
        </div>
        <div id="wsEditor"></div>
        <textarea id="wsEditorFallback" class="pf-textarea" spellcheck="false"></textarea>
      </div>

      <!-- Git panel -->
      <div class="pf-card ws-panel">
        <div class="pf-card-header" style="font-size:12px">Changes &amp; Version History</div>
        <div class="pf-card-body">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="pf-label">Changed files <span style="font-weight:400;color:var(--text-muted)">(select what to save into history)</span></label>
              <div class="ws-changes" id="wsChanges"><span style="color:var(--text-muted)">No changes.</span></div>
              <div class="pf-form-group mt-2">
                <label class="pf-label">Commit message <span style="font-weight:400;color:var(--text-muted)">(describe what you changed)</span></label>
                <input type="text" id="wsCommitMsg" class="pf-input" placeholder="e.g. feat(login): add password validation">
              </div>
              <?php if ($canWork): ?>
              <div class="d-flex gap-2 flex-wrap">
                <button class="btn-pf btn-pf-primary btn-pf-sm" id="btnCommit" title="Save the selected changes to version history (commit)"><i class="fas fa-check"></i> Commit</button>
                <button class="btn-pf btn-pf-primary btn-pf-sm" id="btnPush" title="Share your saved changes with the team (push to the shared repository)"><i class="fas fa-upload"></i> Push</button>
                <button class="btn-pf btn-pf-secondary btn-pf-sm" id="btnPr" title="Ask the team to review and merge your changes (pull request)"><i class="fas fa-code-branch"></i> Create Pull Request</button>
              </div>
              <?php else: ?>
              <div style="font-size:11px;color:var(--text-muted)"><i class="fas fa-lock"></i> Read-only: this task is assigned to another developer.</div>
              <?php endif; ?>
            </div>
            <div class="col-md-7">
              <label class="pf-label">Review changes <span style="font-weight:400;color:var(--text-muted)">(what exactly changed, line by line)</span></label>
              <div class="ws-diff" id="wsDiff">Select a changed file to review its differences before committing.</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if ($ready): ?>
<script src="https://cdn.jsdelivr.net/npm/monaco-editor@0.45.0/min/vs/loader.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var taskId = <?= (int)$dev->id ?>;
  var canWork = <?= $canWork ? 'true' : 'false' ?>;
  var urls = {
    sync:   '<?= Url::to(['default/git-sync', 'id' => $dev->id]) ?>',
    status: '<?= Url::to(['default/git-status', 'id' => $dev->id]) ?>',
    tree:   '<?= Url::to(['default/git-tree', 'id' => $dev->id]) ?>',
    file:   '<?= Url::to(['default/git-file', 'id' => $dev->id]) ?>',
    diff:   '<?= Url::to(['default/git-diff', 'id' => $dev->id]) ?>',
    branch: '<?= Url::to(['default/git-branch', 'id' => $dev->id]) ?>',
    commit: '<?= Url::to(['default/git-commit', 'id' => $dev->id]) ?>',
    push:   '<?= Url::to(['default/git-push', 'id' => $dev->id]) ?>',
    verify: '<?= Url::to(['default/repo-verify']) ?>',
    createPr: '<?= Url::to(['default/create-pr', 'id' => $dev->id]) ?>'
  };
  var currentFile = null;
  var editor = null;
  var fallback = document.getElementById('wsEditorFallback');
  var editorDirty = false;

  var langMap = { php:'php', js:'javascript', ts:'typescript', py:'python', java:'java', c:'c', h:'c', cpp:'cpp', cs:'csharp', html:'html', css:'css', scss:'scss', json:'json', xml:'xml', yml:'yaml', yaml:'yaml', md:'markdown', sql:'sql', sh:'shell', rb:'ruby', go:'go', rs:'rust', vue:'html', jsx:'javascript', tsx:'typescript' };

  function setStatus(msg, isErr) {
    var el = document.getElementById('wsStatusLine');
    el.innerHTML = msg;
    el.style.color = isErr ? 'var(--pf-danger)' : 'var(--text-muted)';
  }
  function api(url, fd, cb) {
    setStatus('<i class="fas fa-spinner fa-spin"></i> Working…');
    fetch(url, { method: 'POST', body: fd || new FormData() })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data.success) { setStatus(data.message || 'Done.'); if (cb) cb(data); }
        else {
          if (data.not_cloned) setStatus(data.error, true);
          else setStatus('<i class="fas fa-exclamation-circle"></i> ' + (data.error || 'Error'), true);
          if (cb) cb(null, data);
        }
      })
      .catch(function() { setStatus('Request failed — is the companion server running?', true); });
  }

  // Connection verification (§17)
  api(urls.verify, null, function(data) {
    var badge = document.getElementById('wsConnBadge');
    if (data && data.success) {
      badge.innerHTML = '<span class="badge bg-success">Repository Connected ✓</span>';
    } else {
      badge.innerHTML = '<span class="badge bg-danger">Repository Connection Failed ✕</span>';
    }
  });

  // Monaco editor (CDN) with graceful <textarea> fallback when offline
  function getContent() { return editor ? editor.getValue() : fallback.value; }
  function setContent(v) { if (editor) editor.setValue(v); else fallback.value = v; editorDirty = false; document.getElementById('btnSave') && (document.getElementById('btnSave').disabled = !canWork ? true : false); }
  function initEditor() {
    if (window.require) {
      window.require.config({ paths: { vs: 'https://cdn.jsdelivr.net/npm/monaco-editor@0.45.0/min/vs' } });
      window.require(['vs/editor/editor.main'], function() {
        editor = monaco.editor.create(document.getElementById('wsEditor'), {
          value: '', language: 'plaintext', theme: 'vs', automaticLayout: true,
          readOnly: !canWork, minimap: { enabled: false }, fontSize: 12
        });
        editor.onDidChangeModelContent(function() { editorDirty = true; });
      }, function() { useFallback(); });
    } else { useFallback(); }
  }
  function useFallback() {
    document.getElementById('wsEditor').style.display = 'none';
    fallback.style.display = 'block';
    fallback.readOnly = !canWork;
    fallback.addEventListener('input', function() { editorDirty = true; });
    setStatus('Editor loaded in basic mode (Monaco CDN unreachable). All features still work.');
  }
  initEditor();

  // Tree + files
  function loadTree() {
    api(urls.tree, null, function(data) {
      if (!data) return;
      var box = document.getElementById('wsTree');
      if (!data.files.length) { box.innerHTML = '<div style="padding:10px;font-size:12px;color:var(--text-muted)">Empty repository.</div>'; return; }
      box.innerHTML = '';
      data.files.forEach(function(f) {
        var div = document.createElement('div');
        div.className = 'ws-tree-item';
        div.textContent = f;
        div.title = f;
        div.addEventListener('click', function() { openFile(f, div); });
        box.appendChild(div);
      });
    });
  }
  function openFile(f, el) {
    if (editorDirty && !confirm('Discard unsaved changes to ' + (currentFile || '') + '?')) return;
    var fd = new FormData(); fd.append('path', f);
    api(urls.file, fd, function(data) {
      if (!data) return;
      currentFile = f;
      document.getElementById('wsCurrentFile').textContent = f;
      document.querySelectorAll('.ws-tree-item.active').forEach(function(e) { e.classList.remove('active'); });
      if (el) el.classList.add('active');
      if (editor) {
        var ext = (f.split('.').pop() || '').toLowerCase();
        var model = editor.getModel();
        monaco.editor.setModelLanguage(model, langMap[ext] || 'plaintext');
      }
      setContent(data.content);
      var btn = document.getElementById('btnSave');
      if (btn) btn.disabled = !canWork;
    });
  }

  // Status + changes list
  function refreshStatus() {
    api(urls.status, null, function(data) {
      if (!data) return;
      var s = data.status;
      document.getElementById('wsBranch').textContent = s.branch || '(unknown)';
      var line = 'Branch <b>' + (s.branch || '?') + '</b> — ' +
        s.files.length + ' changed file(s), ' + s.ahead + ' commit(s) ahead, ' + s.behind + ' behind.';
      if (s.last_commit) line += ' Last commit: <code>' + s.last_commit.hash + '</code> ' + (s.last_commit.message || '').substring(0, 50);
      setStatus(line);
      var box = document.getElementById('wsChanges');
      if (!s.files.length) { box.innerHTML = '<span style="color:var(--text-muted)">No changes.</span>'; return; }
      box.innerHTML = '';
      s.files.forEach(function(f) {
        var row = document.createElement('div');
        row.style.cssText = 'display:flex;align-items:center;gap:6px;padding:2px 0';
        var cb = document.createElement('input');
        cb.type = 'checkbox'; cb.value = f.file; cb.checked = true; cb.className = 'ws-file-cb';
        var label = document.createElement('a');
        label.href = '#'; label.style.cssText = 'font-size:12px;text-decoration:none';
        label.textContent = f.file;
        var tag = document.createElement('span');
        tag.className = 'badge bg-' + (f.state === 'untracked' ? 'info' : f.state === 'deleted' ? 'danger' : f.state === 'added' ? 'success' : 'secondary');
        tag.style.fontSize = '9px'; tag.textContent = f.state;
        label.addEventListener('click', function(e) { e.preventDefault(); showDiff(f.file); });
        row.appendChild(cb); row.appendChild(label); row.appendChild(tag);
        box.appendChild(row);
      });
    });
  }
  function showDiff(file) {
    var fd = new FormData(); fd.append('file', file);
    api(urls.diff, fd, function(data) {
      var box = document.getElementById('wsDiff');
      if (!data || !data.diff) { box.textContent = 'No differences (file may be new/untracked).'; return; }
      box.innerHTML = data.diff.split('\n').map(function(l) {
        var cls = l.startsWith('+') && !l.startsWith('+++') ? 'd-add' : l.startsWith('-') && !l.startsWith('---') ? 'd-del' : l.startsWith('@@') ? 'd-hunk' : '';
        var esc = l.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        return cls ? '<span class="' + cls + '">' + esc + '</span>' : esc;
      }).join('\n');
    });
  }

  // Buttons
  document.getElementById('btnSync').addEventListener('click', function() {
    api(urls.sync, null, function(data) { if (data) { loadTree(); refreshStatus(); } });
  });
  var btnBranch = document.getElementById('btnBranch');
  if (btnBranch) btnBranch.addEventListener('click', function() {
    var name = prompt('Branch name (a separate workspace for this task). Leave empty for the suggested name:', '');
    var fd = new FormData(); if (name) fd.append('branch_name', name);
    api(urls.branch, fd, function(data) {
      if (!data) return;
      document.getElementById('wsBranch').textContent = data.branch;
      alert(data.message || ('Branch ready: ' + data.branch));
      loadTree(); refreshStatus();
    });
  });
  var btnSave = document.getElementById('btnSave');
  if (btnSave) btnSave.addEventListener('click', function() {
    if (!currentFile) return;
    var fd = new FormData(); fd.append('path', currentFile); fd.append('content', getContent());
    api(urls.file, fd, function(data) { if (data) { editorDirty = false; refreshStatus(); } });
  });
  var btnCommit = document.getElementById('btnCommit');
  if (btnCommit) btnCommit.addEventListener('click', function() {
    var msg = document.getElementById('wsCommitMsg').value.trim();
    var files = Array.prototype.map.call(document.querySelectorAll('.ws-file-cb:checked'), function(c) { return c.value; });
    if (!msg) { alert('Please describe your changes (commit message).'); return; }
    if (!files.length) { alert('Select at least one changed file.'); return; }
    if (editorDirty && currentFile) {
      if (!confirm('Save the open file first so its changes are included?')) return;
      var fdf = new FormData(); fdf.append('path', currentFile); fdf.append('content', getContent());
      api(urls.file, fdf, function(d) { if (d) doCommit(msg, files); });
    } else { doCommit(msg, files); }
  });
  function doCommit(msg, files) {
    var fd = new FormData(); fd.append('message', msg);
    files.forEach(function(f) { fd.append('files[]', f); });
    api(urls.commit, fd, function(data) {
      if (!data) return;
      alert('Saved to version history: ' + (data.commit_hash || '').substring(0, 8));
      document.getElementById('wsCommitMsg').value = '';
      editorDirty = false; refreshStatus();
    });
  }
  var btnPush = document.getElementById('btnPush');
  if (btnPush) btnPush.addEventListener('click', function() {
    api(urls.push, null, function(data) { if (data) { alert(data.message); refreshStatus(); } });
  });
  var btnPr = document.getElementById('btnPr');
  if (btnPr) btnPr.addEventListener('click', function() {
    if (!confirm('Create a pull request asking the team to review and merge this branch?')) return;
    api(urls.createPr, null, function(data) {
      if (data && data.success) { alert('Pull request created: ' + data.pr_url); }
    });
  });

  // Auto-prepare on load when a branch already exists
  <?php if ($dev->branch_name): ?>
  api(urls.sync, null, function(data) { if (data) { loadTree(); refreshStatus(); } });
  <?php endif; ?>
});
</script>
<?php endif; ?>
