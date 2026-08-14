<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Edit Diagram: ' . $artifact->artifact_name;
$this->params['breadcrumbs'] = [
    ['label' => 'Display Design', 'url' => ['default/index']],
    ['label' => $artifact->design->getDesignId(), 'url' => ['default/view', 'id' => $artifact->design_id]],
    ['label' => $artifact->artifact_name, 'url' => ['default/artifact-view', 'id' => $artifact->id]],
    ['label' => 'Editor']
];
?>
<div class="design-page" style="height:100vh;display:flex;flex-direction:column">
  <div class="page-header" style="flex-shrink:0">
    <div>
      <h4 class="page-title mb-0">
        <i class="fas <?= $artifact->getTypeIcon() ?>" style="margin-right:8px"></i>
        <?= Html::encode($artifact->artifact_name) ?>
      </h4>
      <p class="page-subtitle">
        <?= Html::encode($artifact->getArtifactId()) ?> &middot; <?= Html::encode($artifact->getTypeLabel()) ?> &middot; v<?= Html::encode($artifact->version) ?>
      </p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span id="saveStatus" style="font-size:12px;color:var(--text-muted)"></span>
      <button class="btn-pf btn-pf-secondary" id="btnSave"><i class="fas fa-save"></i> Save</button>
      <button class="btn-pf btn-pf-success" id="btnSubmit"><i class="fas fa-paper-plane"></i> Submit</button>
      <a href="<?= Url::to(['default/artifact-view', 'id' => $artifact->id]) ?>" class="btn-pf btn-pf-secondary"><i class="fas fa-times"></i> Close</a>
    </div>
  </div>

  <div style="flex:1;overflow:hidden;border:1px solid var(--card-border);border-radius:var(--radius-md)">
    <iframe id="drawioFrame" style="width:100%;height:100%;border:none" src=""></iframe>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var iframe = document.getElementById('drawioFrame');
  var artifactId = <?= $artifact->id ?>;
  var diagramXml = <?= json_encode($artifact->diagram_xml ?: '') ?>;
  var saveStatus = document.getElementById('saveStatus');
  var btnSave = document.getElementById('btnSave');
  var btnSubmit = document.getElementById('btnSubmit');
  var currentXml = diagramXml || '';
  var pendingAction = null;
  var isReady = false;
  var drawioKey = null;

  function initDrawIO() {
    var baseEmbedUrl = '<?= $drawioEmbedUrl ?>';
    iframe.src = baseEmbedUrl + '?embed=1&ui=atlas&spin=1&proto=json&configure=1&ready=message';
  }

  function requestXmlExport() {
    if (!iframe || !iframe.contentWindow) return;
    var exportMsg = { action: 'export', format: 'xml', spinKey: 'saving' };
    if (drawioKey) exportMsg.key = drawioKey;
    iframe.contentWindow.postMessage(JSON.stringify(exportMsg), '*');
  }

  function pollForXml() {
    if (!isReady || !iframe || !iframe.contentWindow) return;
    var exportMsg = { action: 'export', format: 'xml', spinKey: 'poll' };
    if (drawioKey) exportMsg.key = drawioKey;
    iframe.contentWindow.postMessage(JSON.stringify(exportMsg), '*');
  }

  window.addEventListener('message', function(evt) {
    if (evt.data && evt.data.length > 0) {
      try {
        var msg = JSON.parse(evt.data);
        console.log('[Design Editor] RAW event:', msg.event || 'no-event', '| keys:', Object.keys(msg).join(','));
        handleDrawIOMessage(msg);
      } catch(e) {}
    }
  });

  function handleDrawIOMessage(msg) {
    if (msg.event === 'configure') {
      iframe.contentWindow.postMessage(JSON.stringify({
        action: 'configure',
        config: {
          events: ['change', 'save', 'export']
        }
      }), '*');
    }
    else if (msg.event === 'init') {
      isReady = true;
      drawioKey = msg.key || null;
      if (diagramXml) {
        var loadMsg = { action: 'load', xml: diagramXml };
        if (drawioKey) loadMsg.key = drawioKey;
        iframe.contentWindow.postMessage(JSON.stringify(loadMsg), '*');
      } else {
        var emptyXml = '<mxGraphModel><root><mxCell id="0"/><mxCell id="1" parent="0"/></root></mxGraphModel>';
        var loadMsg = { action: 'load', xml: emptyXml };
        if (drawioKey) loadMsg.key = drawioKey;
        iframe.contentWindow.postMessage(JSON.stringify(loadMsg), '*');
      }
    }
    else if (msg.event === 'load') {
      console.log('[Design Editor] Diagram loaded');
      requestXmlExport();
    }
    else if (msg.event === 'change') {
      console.log('[Design Editor] Change detected, msg.data length:', msg.data ? msg.data.length : 0);
      if (msg.data && msg.data.length > 10) {
        currentXml = msg.data;
      }
    }
    else if (msg.event === 'export') {
      console.log('[Design Editor] Export event:', msg);
      var xmlData = msg.data || msg.xml || msg.value || '';
      if (xmlData && xmlData.length > 0) {
        currentXml = xmlData;
        console.log('[Design Editor] Got XML, length:', currentXml.length);
        if (pendingAction === 'save') {
          doSave(false);
        } else if (pendingAction === 'submit') {
          doSave(true);
        }
        pendingAction = null;
      } else {
        console.warn('[Design Editor] Export event but no data in msg');
      }
    }
    else if (msg.event === 'action') {
      console.log('[Design Editor] Action event:', msg.action);
    }
  }

  function saveDiagram(submitAfterSave) {
    if (!isReady) {
      saveStatus.textContent = 'Editor not ready yet...';
      saveStatus.style.color = '#dc3545';
      return;
    }

    saveStatus.textContent = 'Saving...';
    saveStatus.style.color = '#ffc107';
    btnSave.disabled = true;
    btnSubmit.disabled = true;
    pendingAction = submitAfterSave ? 'submit' : 'save';

    console.log('[Save] currentXml length:', currentXml.length);

    if (currentXml.length > 0) {
      doSave(submitAfterSave);
    } else {
      console.log('[Save] No XML yet, requesting export...');
      requestXmlExport();
      setTimeout(function() {
        if (pendingAction) {
          console.log('[Save] After export attempt, xml length:', currentXml.length);
          doSave(submitAfterSave);
        }
      }, 3000);
    }
  }

  function doSave(submitAfterSave) {
    console.log('[Design Editor] doSave called, xml length:', currentXml.length);
    var fd = new FormData();
    fd.append('id', artifactId);
    fd.append('xml', currentXml);
    fd.append('svg', '');

    fetch('<?= Url::to(["default/artifact-save"]) ?>', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
    .then(function(r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    })
    .then(function(data) {
      console.log('[Design Editor] Save response:', data);
      btnSave.disabled = false;
      btnSubmit.disabled = false;
      if (data.success) {
        saveStatus.textContent = 'Saved at ' + new Date().toLocaleTimeString();
        saveStatus.style.color = '#198754';
        if (submitAfterSave) {
          submitArtifact();
        }
      } else {
        saveStatus.textContent = 'Save failed: ' + (data.error || 'Unknown');
        saveStatus.style.color = '#dc3545';
      }
    })
    .catch(function(err) {
      console.error('[Design Editor] Save error:', err);
      btnSave.disabled = false;
      btnSubmit.disabled = false;
      saveStatus.textContent = 'Error: ' + err.message;
      saveStatus.style.color = '#dc3545';
    });
  }

  function submitArtifact() {
    saveStatus.textContent = 'Submitting...';
    saveStatus.style.color = '#ffc107';

    fetch('<?= Url::to(["default/artifact-submit"]) ?>?id=' + artifactId, {
      method: 'POST',
      credentials: 'same-origin'
    })
    .then(function(r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    })
    .then(function(data) {
      if (data.success) {
        window.location.href = '<?= Url::to(["default/artifact-view", "id" => $artifact->id]) ?>';
      } else {
        saveStatus.textContent = 'Submit failed: ' + (data.error || 'Unknown');
        saveStatus.style.color = '#dc3545';
      }
    })
    .catch(function(err) {
      saveStatus.textContent = 'Submit error: ' + err.message;
      saveStatus.style.color = '#dc3545';
    });
  }

  btnSave.addEventListener('click', function() { saveDiagram(false); });
  btnSubmit.addEventListener('click', function() {
    if (confirm('Save and submit this artifact for review?')) {
      saveDiagram(true);
    }
  });

  document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
      e.preventDefault();
      saveDiagram(false);
    }
  });

  initDrawIO();
});
</script>

<style>
.design-page .page-header {
  padding: 12px 20px;
  background: var(--card-bg);
  border-bottom: 1px solid var(--card-border);
}
</style>
