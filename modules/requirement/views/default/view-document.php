<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'View Document: ' . ($doc->title ?: $doc->file_name);
$this->params['breadcrumbs'] = [
  ['label' => 'Requirements'],
  ['label' => 'Documents', 'url' => ['default/documents']],
  ['label' => Html::encode($doc->title ?: $doc->file_name)],
];

$statusMap = ['draft'=>'secondary','under_review'=>'warning','approved'=>'success','baselined'=>'primary','rejected'=>'danger'];
$isEditor = in_array(strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION)), ['docx','doc']);
?>
<style>
.doc-info-bar {
    display: grid;
    grid-template-columns: repeat(4, minmax(180px, 1fr));
    gap: 12px 18px;
    padding: 14px 18px;
    margin-bottom: 12px;

    background: #fff;
    border: 1px solid var(--pf-border, #e5e7eb);
    border-radius: 8px;
}

.doc-info-item {
    min-width: 0;
}

.doc-info-label {
    display: block;
    font-size: 11px;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .4px;
    margin-bottom: 3px;
}

.doc-info-value {
    font-size: 13px;
    font-weight: 600;
    color: var(--text-primary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.doc-info-action{
    display:flex;
    align-items:flex-end;
}
</style>
<div class="requirement-page">
  <div class="page-header">
    <div style="display:flex;align-items:center;gap:8px">
      <h4 class="page-title mb-0"><?= Html::encode($doc->title ?: $doc->file_name) ?></h4>
      <button type="button" id="toggleDocInfo" onclick="var e=document.getElementById('docInfoBar'),b=this.querySelector('i');e.style.display=e.style.display=='none'?'':'none';b.className=e.style.display=='none'?'fas fa-info-circle':'fas fa-times'" style="background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;font-size:15px;border-radius:4px;transition:color .15s" title="Toggle document details"><i class="fas fa-info-circle"></i></button>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?php if ($isBaselined): ?>
        <span class="badge bg-primary" style="font-size:13px;padding:6px 12px"><i class="fas fa-lock"></i> Baselined</span>
      <?php endif; ?>
      <a href="<?= Url::to(['default/tag-requirements', 'docId' => $doc->id]) ?>" class="btn-pf btn-pf-primary btn-pf-sm"><i class="fas fa-tag"></i> Requirements</a>
      <a href="<?= Url::to(['default/documents']) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
  </div>

  <!-- Document Info Bar (collapsible) -->
  <div id="docInfoBar" class="doc-info-bar" style="display:none">

    <div class="doc-info-item">
        <span class="doc-info-label">Status</span>
        <div class="doc-info-value">
            <span class="badge bg-<?= $statusMap[$doc->status] ?? 'secondary' ?>">
                <?= ucfirst(str_replace('_',' ',$doc->status)) ?>
            </span>
        </div>
    </div>

    <div class="doc-info-item">
        <span class="doc-info-label">Version</span>
        <div class="doc-info-value"><?= Html::encode($doc->version) ?></div>
    </div>

    <?php if($doc->file_size): ?>
    <div class="doc-info-item">
        <span class="doc-info-label">Size</span>
        <div class="doc-info-value"><?= round($doc->file_size/1024,1) ?> KB</div>
    </div>
    <?php endif; ?>

    <div class="doc-info-item">
        <span class="doc-info-label">Uploaded By</span>
        <div class="doc-info-value">
            <?= $doc->uploadedBy ? Html::encode($doc->uploadedBy->full_name) : '-' ?>
        </div>
    </div>

    <div class="doc-info-item">
        <span class="doc-info-label">Uploaded On</span>
        <div class="doc-info-value">
            <?= date('d-m-Y H:i', strtotime($doc->created_at)) ?>
        </div>
    </div>
	<?php $reqCount = $doc->getRequirements()->count(); ?>
    <div class="doc-info-item">
        <span class="doc-info-label">Requirements</span>
        <div class="doc-info-value">
            <?= $reqCount ?> Tagged
        </div>
    </div>

</div>

  <!-- Document Content Area -->
  <?php if ($isEditor): ?>
  <div class="pf-card">
    <div class="pf-card-header">
      <span><i class="fas fa-file-word"></i> Document Editor</span>
      <div style="display:flex;align-items:center;gap:8px">
        <select id="versionSelector" class="form-select" style="width:auto;font-size:12px;padding:2px 8px;height:auto" onchange="switchVersion(this.value)">
          <option value="">Current Version</option>
        </select>
        <a id="downloadVersionBtn" href="<?= rtrim($nodeServerUrl, '/') . '/files/' . rawurlencode(basename($doc->file_path)) ?>" download class="btn-pf btn-pf-secondary btn-pf-sm" style="font-size:12px;padding:2px 10px"><i class="fas fa-download"></i></a>
      </div>
      <?php if ($isBaselined): ?>
        <span class="badge bg-primary">Read-Only</span>
      <?php endif; ?>
    </div>
    <div id="onlyofficeEditor" style="width:100%;height:700px"></div>
    </div>

      <script src="<?= $onlyofficeDocApiUrl ?>"></script>
      <script>
      (function() {
        function fitEditor() {
          var iframe = document.querySelector('#onlyofficeEditor iframe');
          if (iframe) {
            var rect = iframe.getBoundingClientRect();
            iframe.style.height = Math.max(500, window.innerHeight - rect.top - 10) + 'px';
            return;
          }
          var el = document.getElementById('onlyofficeEditor');
          if (el) {
            var top = el.getBoundingClientRect().top;
            el.style.height = Math.max(500, window.innerHeight - top - 15) + 'px';
          }
        }
        fitEditor();
        window.addEventListener('resize', fitEditor);

        var ooBaseUrl = '<?= rtrim(preg_replace('#/web-apps/.*$#', '', $onlyofficeDocApiUrl), '/') ?>';
        var docKey = '<?= $docKey ?>';
        var fileUrl = '<?= $fileUrl ?>';
        var fileType = '<?= $fileType ?>';
        var title = '<?= Html::encode($doc->title ?: $doc->file_name) ?>';
        var docId = '<?= $doc->id ?>';
        var nodeServer = '<?= rtrim($nodeServerUrl, '/') ?>';
        var isBaselined = <?= $isBaselined ? 'true' : 'false' ?>;
        var userId = '<?= $user->id ?>';
        var userName = '<?= Html::encode($user->full_name ?: $user->username) ?>';
        var projectId = '<?= $project->id ?? '' ?>';
        console.log('DocIDDD: '+docId);
        // Load versions list
        fetch(nodeServer + '/versions/' + docId)
          .then(function(r) { return r.json(); })
          .then(function(versions) {
            var sel = document.getElementById('versionSelector');
            versions.forEach(function(v) {
              var opt = document.createElement('option');
              opt.value = v.version;
              opt.textContent = 'v' + v.version + ' (' + new Date(v.created_at).toLocaleDateString() + ')';
              opt.dataset.filePath = v.file_path;
              sel.appendChild(opt);
            });
          }).catch(function() {});

        function switchVersion(version) {
          var btn = document.getElementById('downloadVersionBtn');
          if (version) {
            var opt = document.querySelector('#versionSelector option[value="' + version + '"]');
            btn.href = nodeServer + '/files-version/' + docId + '/' + version + '/<?= rawurlencode(basename($doc->file_path)) ?>';
            if (docEditor && docEditor.destroy) docEditor.destroy();
            docKey = 'ver_' + version + '_<?= $docKey ?>';
            var versionUrl = nodeServer + '/files-version/' + docId + '/' + version + '/<?= rawurlencode(basename($doc->file_path)) ?>';
            docEditor = new DocsAPI.DocEditor('onlyofficeEditor', {
              document: {
                fileType: fileType, key: docKey, title: title + ' (v' + version + ')', url: versionUrl,
                permissions: { edit: false, download: true, print: true, fillForms: false, comment: false, review: false, chat: false }
              },
              documentType: 'word',
              editorConfig: { mode: 'view', lang: 'en', callbackUrl: '', user: { id: userId, name: userName },
                customization: { autosave: false, forcesave: false, plugins: false, hideRightMenu: false, zoom: 100 }
              },
              events: { onAppReady: function() { fitEditor(); }, onError: function(e) { console.error(e); } },
              height: '900px', width: '100%',
            });
          } else {
            btn.href = nodeServer + '/files/<?= rawurlencode(basename($doc->file_path)) ?>';
            if (docEditor && docEditor.destroy) docEditor.destroy();
            docKey = '<?= $docKey ?>';
            docEditor = new DocsAPI.DocEditor('onlyofficeEditor', {
              document: {
                fileType: fileType, key: docKey, title: title, url: fileUrl,
                permissions: {
                  edit: !isBaselined, download: true, print: true, fillForms: false,
                  comment: !isBaselined, review: !isBaselined, chat: false
                }
              },
              documentType: 'word',
              editorConfig: {
                mode: isBaselined ? 'view' : 'edit', lang: 'en',
                callbackUrl: nodeServer + '/callback?filename=' + encodeURIComponent('<?= basename($doc->file_path) ?>'),
                user: { id: userId, name: userName },
                plugins: {
              autostart: [],
                  pluginsData: [
                    window.location.origin + '/requirement/default/plugin-config?docId=' + encodeURIComponent(docId) + '&projectId=' + encodeURIComponent(projectId) + '&nodeServerUrl=' + encodeURIComponent(nodeServer)
                  ],
                  pluginData: {
                    "asc.{B7C9E1F2-PROF-5678-ABCD-123456789000}": {
                      docId: docId,
                      projectId: projectId,
                      nodeServerUrl: nodeServer
                    }
                  }
                },
                customization: { autosave: true, forcesave: false, plugins: true, hideRightMenu: false, zoom: 100 }
              },
              events: {
                onAppReady: function() {
                  fitEditor();
                  setTimeout(function() {
                    try {
                      if (docEditor && docEditor.plugins && typeof docEditor.plugins.sendCommand === 'function') {
                        docEditor.plugins.sendCommand('asc.{B7C9E1F2-PROF-5678-ABCD-123456789000}', {
                          data: { docId: docId, projectId: projectId, nodeServerUrl: nodeServer }
                        });
                      }
                    } catch(e) { console.error('Plugin sendCommand error:', e); }
                  }, 1500);
                },
                onDocumentStateChange: function(state) {
                  if (state) {
                    clearTimeout(window._autosaveTimer);
                    window._autosaveTimer = setTimeout(function() {
                      fetch(nodeServer + '/force-save', {
                        method: 'POST', headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({docKey: docKey, onlyofficeUrl: ooBaseUrl})
                      }).catch(function(e) {});
                    }, 5000);
                  }
                },
                onError: function(e) { console.error('OnlyOffice error:', e); }
              },
              height: '900px', width: '100%',
            });
          }
          fitEditor();
        }
        window.switchVersion = switchVersion;

        // Plugin config: served dynamically with docId embedded in plugin URL
        var pluginUrl = window.location.origin + '/requirement/default/plugin-config?docId=' + encodeURIComponent(docId) + '&projectId=' + encodeURIComponent(projectId) + '&nodeServerUrl=' + encodeURIComponent(nodeServer);

        var docEditor = new DocsAPI.DocEditor('onlyofficeEditor', {
          document: {
            fileType: fileType,
            key: docKey,
            title: title,
            url: fileUrl,
            permissions: {
              edit: !isBaselined,
              download: true,
              print: true,
              fillForms: false,
              comment: !isBaselined,
              review: !isBaselined,
              chat: false
            }
          },
          documentType: 'word',
            editorConfig: {
            mode: isBaselined ? 'view' : 'edit',
            lang: 'en',
            callbackUrl: nodeServer + '/callback?filename=' + encodeURIComponent('<?= basename($doc->file_path) ?>'),
            user: {
              id: userId,
              name: userName
            },
            plugins: {
              autostart: [],
              pluginsData: [pluginUrl],
              pluginData: {
                "asc.{B7C9E1F2-PROF-5678-ABCD-123456789000}": {
                  docId: docId,
                  projectId: projectId,
                  nodeServerUrl: nodeServer
                }
              }
            },
            customization: {
              autosave: true,
              forcesave: false,
              plugins: true,
              hideRightMenu: false,
              zoom: 100
            }
          },
          events: {
            onAppReady: function() {
              fitEditor();
              // Push docId/projectId to plugin via sendCommand (catches pre-installed plugins)
              setTimeout(function() {
                try {
                  if (docEditor && docEditor.plugins && typeof docEditor.plugins.sendCommand === 'function') {
                    docEditor.plugins.sendCommand('asc.{B7C9E1F2-PROF-5678-ABCD-123456789000}', {
                      data: { docId: docId, projectId: projectId, nodeServerUrl: nodeServer }
                    });
                  }
                } catch(e) { console.error('Plugin sendCommand error:', e); }
              }, 1500);
            },
            onDocumentStateChange: function(state) {
              if (state) {
                clearTimeout(window._autosaveTimer);
                window._autosaveTimer = setTimeout(function() {
                  fetch(nodeServer + '/force-save', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({docKey: docKey, onlyofficeUrl: ooBaseUrl})
                  }).catch(function(e) {});
                }, 5000);
              }
            },
            onError: function(err) {
              console.error('OnlyOffice error:', err);
            }
          },
          height: '900px',
          width: '100%',
        });

        fetch(nodeServer + '/register-file', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({key: docKey, filename: '<?= basename($doc->file_path) ?>', docId: docId})
        }).catch(function(e) {});
      })();
      </script>

      <?php elseif ($doc->file_path && in_array(strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION)), ['pdf','txt'])): ?>
      <div class="pf-card">
        <div class="pf-card-header"><span>Document Preview</span></div>
        <div class="pf-card-body p-0">
          <iframe src="<?= Yii::getAlias('@web') . '/' . $doc->file_path ?>" style="width:100%;height:700px !important;border:none"></iframe>
        </div>
      </div>
      <?php else: ?>
      <div class="pf-card">
        <div class="pf-card-header"><span>Document</span></div>
        <div class="pf-card-body">
          <div class="empty-state">
            <i class="fas fa-file-alt"></i>
            <p>Preview not available for this file type.</p>
            <a href="<?= Yii::getAlias('@web') . '/' . $doc->file_path ?>" class="btn-pf btn-pf-primary mt-2" download>
              <i class="fas fa-download"></i> Download
            </a>
          </div>
        </div>
      </div>
      <?php endif; ?>
</div>
