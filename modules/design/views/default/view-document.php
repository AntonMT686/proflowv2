<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Design Document - ' . Html::encode($design->page_name);
$this->params['breadcrumbs'] = [
    ['label' => 'Designs', 'url' => ['index']],
    ['label' => Html::encode($design->page_name), 'url' => ['view', 'id' => $design->id]],
    ['label' => 'Document'],
];

$statusLabels = [
    'draft' => 'secondary', 'in_progress' => 'warning', 'submitted' => 'info',
    'under_review' => 'warning', 'approved' => 'success', 'rejected' => 'danger',
    'baselined' => 'primary',
];
?>
<style>
.design-doc-info-bar {
    display: grid;
    grid-template-columns: repeat(4, minmax(180px, 1fr));
    gap: 12px 18px;
    padding: 14px 18px;
    margin-bottom: 12px;
    background: #fff;
    border: 1px solid var(--pf-border, #e5e7eb);
    border-radius: 8px;
}
.doc-info-item { min-width: 0; }
.doc-info-label {
    display: block; font-size: 11px; color: var(--text-muted);
    text-transform: uppercase; letter-spacing: .4px; margin-bottom: 3px;
}
.doc-info-value {
    font-size: 13px; font-weight: 600; color: var(--text-primary);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
</style>

<div class="requirement-page">
    <div class="page-header">
        <div style="display:flex;align-items:center;gap:8px">
            <h4 class="page-title mb-0"><i class="fas fa-file-word"></i> <?= Html::encode($design->page_name) ?> - Design Document</h4>
            <button type="button" id="toggleDocInfo" onclick="var e=document.getElementById('docInfoBar'),b=this.querySelector('i');e.style.display=e.style.display=='none'?'':'none';b.className=e.style.display=='none'?'fas fa-info-circle':'fas fa-times'" style="background:none;border:none;color:var(--text-muted);cursor:pointer;padding:4px;font-size:15px;border-radius:4px;transition:color .15s" title="Toggle document details"><i class="fas fa-info-circle"></i></button>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= Url::to(['view', 'id' => $design->id]) ?>" class="btn-pf btn-pf-secondary btn-pf-sm"><i class="fas fa-arrow-left"></i> Back to Design</a>
        </div>
    </div>

    <!-- Document Info Bar (collapsible) -->
    <div id="docInfoBar" class="design-doc-info-bar" style="display:none">
        <div class="doc-info-item">
            <span class="doc-info-label">Design ID</span>
            <div class="doc-info-value"><?= Html::encode($design->getDesignId()) ?></div>
        </div>
        <div class="doc-info-item">
            <span class="doc-info-label">Status</span>
            <div class="doc-info-value">
                <span class="badge bg-<?= $statusLabels[$design->status] ?? 'secondary' ?>">
                    <?= ucfirst(str_replace('_', ' ', $design->status)) ?>
                </span>
            </div>
        </div>
        <div class="doc-info-item">
            <span class="doc-info-label">Version</span>
            <div class="doc-info-value"><?= Html::encode($design->version ?: '1.0') ?></div>
        </div>
        <div class="doc-info-item">
            <span class="doc-info-label">Project</span>
            <div class="doc-info-value"><?= Html::encode($project->name ?? '') ?></div>
        </div>
        <div class="doc-info-item">
            <span class="doc-info-label">Created</span>
            <div class="doc-info-value"><?= $design->created_at ? date('d-m-Y', strtotime($design->created_at)) : '-' ?></div>
        </div>
        <div class="doc-info-item">
            <span class="doc-info-label">Artifacts</span>
            <div class="doc-info-value"><?= count($artifacts) ?> Total</div>
        </div>
    </div>

    <!-- OnlyOffice Document Editor -->
    <div class="pf-card">
        <div class="pf-card-header">
            <span><i class="fas fa-file-word"></i> Design Document Editor</span>
            <div style="display:flex;align-items:center;gap:8px">
                <small style="color:var(--text-muted)">Changes are saved automatically</small>
            </div>
        </div>
        <div id="onlyofficeEditor" style="width:100%;height:700px"></div>
    </div>

    <script src="<?= $onlyofficeDocApiUrl ?>"></script>
    <script>
    (function() {
        function fitEditor() {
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
        var title = '<?= addslashes($design->page_name) ?> - Design Document';
        var designId = '<?= $design->id ?>';
        var nodeServer = '<?= rtrim($nodeServerUrl, '/') ?>';

        // Debug: log all config
        console.log('=== OnlyOffice Debug ===');
        console.log('fileUrl:', fileUrl);
        console.log('nodeServer:', nodeServer);
        console.log('docKey:', docKey);
        console.log('ooBaseUrl:', ooBaseUrl);
        console.log('onlyofficeDocApiUrl:', '<?= $onlyofficeDocApiUrl ?>');
        var isReadonly = <?= $isReadonly ? 'true' : 'false' ?>;
        var userId = '<?= $user->id ?>';
        var userName = '<?= addslashes($user->full_name ?? $user->username) ?>';
        var projectId = '<?= $project->id ?? '' ?>';

        var docEditor = new DocsAPI.DocEditor('onlyofficeEditor', {
            document: {
                fileType: fileType,
                key: docKey,
                title: title,
                url: fileUrl,
                permissions: {
                    edit: !isReadonly,
                    download: true,
                    print: true,
                    fillForms: false,
                    comment: !isReadonly,
                    review: !isReadonly,
                    chat: false
                }
            },
            documentType: 'word',
            editorConfig: {
                mode: isReadonly ? 'view' : 'edit',
                lang: 'en',
                callbackUrl: nodeServer + '/design-callback?filename=' + encodeURIComponent('<?= $filename ?>'),
                user: {
                    id: userId,
                    name: userName
                },
                plugins: {
                    autostart: [],
                    pluginsData: []
                },
                customization: {
                    autosave: true,
                    forcesave: false,
                    plugins: false,
                    hideRightMenu: false,
                    zoom: 100
                }
            },
            events: {
                onAppReady: function() { fitEditor(); },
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
                    console.error('OnlyOffice error:', JSON.stringify(err.data || err));
                }
            },
            height: '900px',
            width: '100%'
        });

        fetch(nodeServer + '/register-file', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({key: docKey, filename: '<?= $filename ?>', docId: 'design_' + designId})
        }).catch(function(e) {});
    })();
    </script>
</div>
