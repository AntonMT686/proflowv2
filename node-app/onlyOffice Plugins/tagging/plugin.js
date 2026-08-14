(function() {
    var nodeServerUrl = document.getElementById('nodeServerUrl').value || 'http://172.22.21.172:3010';

    function cleanSelectedText(text) {
        if (!text || typeof text !== 'string') return '';
        return text
            .replace(/\r/g, '')
            .split('\n')
            .map(function(line) {
                line = line.replace(/^[ \t]*[\u2022\u00b7\u25cf\u2023\u2043\u27bf\uf0b7\u25aa\u25e6\u25b8\u2192\u27a2\-–—\*\+][ \t]*/, '');
                line = line.replace(/^[ \t]*[\d]+(?:\.[\d]+)*[\.\)][ \t]*/, '');
                line = line.replace(/^[ \t]*[a-zA-Z][\.\)][ \t]*/, '');
                line = line.replace(/^[ \t]*\((?:[\d]+|[ivxlcdm]+|[a-zA-Z])\)[ \t]*/i, '');
                line = line.replace(/^[ \t]*o[ \t]+/, '');
                return line;
            })
            .join('\n')
            .replace(/^[ \t]+|[ \t]+$/g, '')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
    }
                } while (line !== prev);
                return line;
            })
            .join('\n')
            .replace(/^[ \t]+|[ \t]+$/g, '')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
    }

    var TAG_RE = /([A-Z][A-Z0-9]*-\d+(?:\.\d+)?):\s*\[/i;

    function getReqId(text) {
        var m = text.match(TAG_RE);
        return m ? m[1] : null;
    }

    function getCleanText(text) {
        return text.replace(/^[A-Z][A-Z0-9]*-\d+(?:\.\d+)?:\s*\[([^\]]*)\]/, '$1').trim();
    }

    function loadPrefixes() {
        var pid = document.getElementById('projectId').value;
        var docId = document.getElementById('docId').value;

        function doLoad(p) {
            if (!p) {
                $('#tagPrefix').html('<option value="REQ">REQ (Default)</option>');
                return;
            }
            $.ajax({
                url: nodeServerUrl + '/prefixes/' + p,
                method: 'GET',
                success: function(prefixes) {
                    var html = '';
                    if (prefixes && prefixes.length > 0) {
                        prefixes.forEach(function(px) {
                            var sel = px.is_default ? ' selected' : '';
                            html += '<option value="' + px.prefix + '"' + sel + '>' + px.prefix + ' \u2014 ' + (px.description || '') + '</option>';
                        });
                    } else {
                        html = '<option value="REQ">REQ (Default)</option>';
                    }
                    $('#tagPrefix').html(html);
                },
                error: function() {
                    $('#tagPrefix').html('<option value="REQ">REQ (Default)</option>');
                }
            });
        }

        if (!pid && docId) {
            $.getJSON(nodeServerUrl + '/document-meta/' + docId, function(meta) {
                if (meta && meta.project_id) {
                    document.getElementById('projectId').value = meta.project_id;
                    doLoad(meta.project_id);
                } else {
                    doLoad(null);
                }
            }).fail(function() { doLoad(null); });
            return;
        }
        doLoad(pid || null);
    }
    window.loadPrefixes = loadPrefixes;

    function loadParentRequirements() {
        var docId = document.getElementById('docId').value;
        if (!docId) return;
        $.ajax({
            url: nodeServerUrl + '/parent-requirements/' + docId,
            method: 'GET',
            success: function(reqs) {
                var html = '<option value="">-- Select Parent --</option>';
                if (reqs && reqs.length > 0) {
                    reqs.forEach(function(r) {
                        html += '<option value="' + r.req_id + '">' + r.req_id + ' \u2014 ' + (r.title || '').substring(0, 60) + '</option>';
                    });
                } else {
                    html = '<option value="">No parent requirements available</option>';
                }
                $('#parentRequirement').html(html);
            },
            error: function() {
                $('#parentRequirement').html('<option value="">Error loading parents</option>');
            }
        });
    }

    window.toggleChildOptions = function() {
        if ($('#isChildReq').is(':checked')) {
            $('#childOptions').slideDown();
            loadParentRequirements();
        } else {
            $('#childOptions').slideUp();
        }
    };

    function getDocTitle() {
        var info = (typeof Asc !== 'undefined' && Asc.plugin && Asc.plugin.info) ? Asc.plugin.info : null;
        return info ? (info.documentTitle || info.title || '') : '';
    }

    window.tagRequirement = function() {
        var content = $('#selectedContent').val() || '';
        var docId = $('#docId').val();
        var prefix = $('#tagPrefix').val() || 'REQ';
        var tagType = $('#tagType').val() || 'functional';
        var parentId = $('#isChildReq').is(':checked') ? $('#parentRequirement').val() : '';
        var docTitle = getDocTitle();

        if (!content.trim()) {
            showError('No content to tag. Please select text in the document.');
            return;
        }
        if ($('#isChildReq').is(':checked') && !parentId) {
            showError('Please select a parent requirement for the child tag.');
            return;
        }

        $.ajax({
            url: nodeServerUrl + '/tag-requirement',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                selectedContent: content.trim(),
                docId: docId,
                docTitle: docTitle,
                tagType: tagType,
                parentId: parentId,
                prefix: prefix
            }),
            success: function(resp) {
                if (resp.success) {
                    var displayContent = content.trim();
                    var formattedHtml = document.getElementById('selectedContentHtml').value || displayContent;
                    var tagHtml = '<span style="background-color: transparent;">' + resp.reqId + ':[' + formattedHtml + ']</span>';
                    Asc.plugin.executeMethod('PasteHtml', [tagHtml], function() {
                        setTimeout(function() {
                            Api.Save();
                        }, 500);
                    });
                } else {
                    showError('Failed to tag: ' + (resp.error || 'Unknown error'));
                }
            },
            error: function(xhr) {
                var msg = 'Connection error: ' + xhr.statusText;
                try { var r = JSON.parse(xhr.responseText); if (r.error) msg = r.error; } catch(e) {}
                showError(msg);
            }
        });
    };

    window.untagRequirement = function() {
        var reqId = $('#untagReqId').val();
        if (!reqId) return showError('No requirement ID found.');
        if (!confirm('Untag ' + reqId + '?')) return;

        $.ajax({
            url: nodeServerUrl + '/untag-requirement',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ reqId: reqId, docId: $('#docId').val(), docTitle: getDocTitle() }),
            success: function(resp) {
                if (resp.success) {
                    removeTagFromDocument(reqId, $('#untagContentPreview').text(), function() {
                        if (resp.renumbered && resp.renumbered.length > 0) {
                            updateRenumberedTags(resp.renumbered, function() {
                                setTimeout(function() {
                                    Api.Save();
                                    showSuccess('Untagged ' + reqId + ' and renumbered.');
                                    setTimeout(function() { Asc.plugin.executeCommand('close', ''); }, 1000);
                                }, 500);
                            });
                        } else {
                            setTimeout(function() {
                                Api.Save();
                                showSuccess('Untagged ' + reqId + '.');
                                setTimeout(function() { Asc.plugin.executeCommand('close', ''); }, 1000);
                            }, 500);
                        }
                    });
                } else {
                    showError('Failed to untag: ' + (resp.error || 'Unknown error'));
                }
            },
            error: function(xhr) {
                var msg = 'Connection error: ' + xhr.statusText;
                try { var r = JSON.parse(xhr.responseText); if (r.error) msg = r.error; } catch(e) {}
                showError(msg);
            }
        });
    };

    window.deleteRequirement = function() {
        var reqId = $('#untagReqId').val() || $('#deleteReqIdDisplay').text();
        if (!reqId) return showError('No requirement ID found.');
        if (!confirm('Delete ' + reqId + '?')) return;

        $.ajax({
            url: nodeServerUrl + '/delete-requirement',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ reqId: reqId, docId: $('#docId').val(), docTitle: getDocTitle() }),
            success: function(resp) {
                if (resp.success) {
                    removeTagFromDocument(reqId, $('#deleteContentPreview').text() || $('#untagContentPreview').text(), function() {
                        setTimeout(function() {
                            Api.Save();
                            setTimeout(function() { Asc.plugin.executeCommand('close', ''); }, 500);
                        }, 500);
                    });
                } else {
                    showError('Failed to delete: ' + (resp.error || 'Unknown error'));
                }
            },
            error: function(xhr) {
                var msg = 'Connection error: ' + xhr.statusText;
                try { var r = JSON.parse(xhr.responseText); if (r.error) msg = r.error; } catch(e) {}
                showError(msg);
            }
        });
    };

    window.editRequirement = function() {
        var reqId = $('#editReqIdDisplay').text() || $('#untagReqId').val();
        var newContent = $('#editContent').val() || '';
        var reqType = $('#editTagType').val() || '';

        if (!reqId) return showError('No requirement ID found.');
        if (!newContent.trim()) return showError('Description cannot be empty.');

        var cleanContent = newContent.replace(TAG_RE, '').trim();

        $.ajax({
            url: nodeServerUrl + '/edit-tag',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                reqId: reqId, docId: $('#docId').val(), docTitle: getDocTitle(),
                newContent: cleanContent, field: 'description', reqType: reqType
            }),
            success: function(resp) {
                if (resp.success) {
                    var tagHtml = '<span style="background-color: transparent;">' + reqId + ':[' + cleanContent + ']</span>';
                    Asc.plugin.executeMethod('PasteHtml', [tagHtml], function() {
                        setTimeout(function() {
                            Api.Save();
                        }, 500);
                    });
                } else {
                    showError('Failed to edit: ' + (resp.error || 'Unknown error'));
                }
            },
            error: function(xhr) {
                showError('Connection error: ' + xhr.statusText);
            }
        });
    };

    function removeTagFromDocument(reqId, content, callback) {
        if (typeof content === 'function') { callback = content; content = ''; }
        var actualContent = content || (reqId + ':[]');
        var replaceWith = '';
        if (content) {
            var m = content.match(/:\[([\s\S]*)\]$/);
            if (m) replaceWith = m[1];
        }
        if (!replaceWith && content) {
            replaceWith = content.replace(/^[A-Z][A-Z0-9]*-\d+(?:\.\d+)?:\[([\s\S]*)\]$/, '$1');
        }
        Asc.plugin.executeMethod('SearchAndReplace', [{
            searchString: actualContent,
            replaceString: replaceWith || ''
        }], function() {
            if (callback) callback();
        });
    }

    function updateRenumberedTags(renumbered, callback) {
        var count = 0;
        var total = renumbered.length;
        if (total === 0) { if (callback) callback(); return; }
        renumbered.forEach(function(item) {
            var oldPattern = item.oldId + ':[';
            var newPattern = item.newId + ':[';
            Asc.plugin.executeMethod('SearchAndReplace', [{
                searchString: oldPattern,
                replaceString: newPattern
            }], function() {
                count++;
                if (count >= total && callback) callback();
            });
        });
    }

    // ===================================================================
    //  FALLBACK — resolve docId from document key when URL params / scope not set
    // ===================================================================
    function resolveDocIdFromKey(callback) {
        if (typeof Asc === 'undefined' || !Asc.plugin || typeof Asc.plugin.executeMethod !== 'function') {
            if (callback) callback();
            return;
        }
        var nodeUrl = document.getElementById('nodeServerUrl').value || 'http://172.22.21.172:3010';
        Asc.plugin.executeMethod('GetDocumentInfo', [], function(info) {
            if (info && info.key) {
                $.ajax({
                    url: nodeUrl + '/resolve-document',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ key: info.key }),
                    success: function(resp) {
                        if (resp.docId) {
                            document.getElementById('docId').value = resp.docId;
                            if (resp.projectId) document.getElementById('projectId').value = resp.projectId;
                        }
                        if (callback) callback();
                    },
                    error: function() { if (callback) callback(); }
                });
            } else {
                if (callback) callback();
            }
        });
    }

    // ===================================================================
    //  FALLBACK — resolve docId from document title (Asc.plugin.info.documentTitle)
    // ===================================================================
    function resolveDocIdFromTitle(callback) {
        var nodeUrl = document.getElementById('nodeServerUrl').value || 'http://172.22.21.172:3010';
        var info = (typeof Asc !== 'undefined' && Asc.plugin && Asc.plugin.info) ? Asc.plugin.info : null;
        var title = info ? (info.documentTitle || info.title || '') : '';
        if (!title) {
            // Try GetDocumentInfo as fallback
            if (typeof Asc !== 'undefined' && Asc.plugin && typeof Asc.plugin.executeMethod === 'function') {
                Asc.plugin.executeMethod('GetDocumentInfo', [], function(docInfo) {
                    var t = docInfo ? (docInfo.title || '') : '';
                    if (!t) { if (callback) callback(); return; }
                    $.ajax({
                        url: nodeUrl + '/resolve-document-by-title',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ title: t }),
                        success: function(resp) {
                            if (resp.docId) {
                                document.getElementById('docId').value = resp.docId;
                                if (resp.projectId) document.getElementById('projectId').value = resp.projectId;
                            }
                            if (callback) callback();
                        },
                        error: function() { if (callback) callback(); }
                    });
                });
            } else {
                if (callback) callback();
            }
            return;
        }
        $.ajax({
            url: nodeUrl + '/resolve-document-by-title',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ title: title }),
            success: function(resp) {
                if (resp.docId) {
                    document.getElementById('docId').value = resp.docId;
                    if (resp.projectId) document.getElementById('projectId').value = resp.projectId;
                }
                if (callback) callback();
            },
            error: function() { if (callback) callback(); }
        });
    }

    // ===================================================================
    //  INIT — receives selected text from document
    // ===================================================================
    function processSelectedText(text) {
        if (text && typeof text === 'string') {
            var cleanText = cleanSelectedText(text);
            if (cleanText) {
                var reqId = getReqId(cleanText);
                document.getElementById('selectedContent').value = cleanText;
                $('#tagNoSelectionMsg').hide();
                $('#tagRequirementBtn').prop('disabled', false);

                // Capture formatted HTML to preserve original font/style on tag
                if (typeof Asc !== 'undefined' && Asc.plugin && typeof Asc.plugin.executeMethod === 'function') {
                    Asc.plugin.executeMethod('GetSelectedContent', [], function(htmlContent) {
                        if (htmlContent) {
                            document.getElementById('selectedContentHtml').value = htmlContent;
                        }
                    });
                }

                if (reqId) {
                    var desc = getCleanText(cleanText);
                    document.getElementById('untagReqId').value = reqId;
                    document.getElementById('untagReqIdDisplay').textContent = reqId;
                    document.getElementById('untagContentPreview').textContent = cleanText;
                    document.getElementById('deleteReqIdDisplay').textContent = reqId;
                    document.getElementById('deleteContentPreview').textContent = cleanText;
                    document.getElementById('editReqIdDisplay').textContent = reqId;
                    document.getElementById('editContentPreview').textContent = cleanText;
                    document.getElementById('editContent').value = desc;
                    switchTab('untag');
                } else {
                    document.getElementById('tagContentPreview').textContent = cleanText;
                    switchTab('tag');
                }
                loadPrefixes();
                return true;
            }
        }
        return false;
    }

    function doInit(text) {
        console.log('plugin DOCID: '+Asc.scope.docId);
        if (Asc.scope && Asc.scope.docId) document.getElementById('docId').value = Asc.scope.docId;
        if (Asc.scope && Asc.scope.projectId) document.getElementById('projectId').value = Asc.scope.projectId;
        if (Asc.scope && Asc.scope.nodeServerUrl) document.getElementById('nodeServerUrl').value = Asc.scope.nodeServerUrl;
        // Fallback: read from URL params (set by dynamic config.json)
        if (!document.getElementById('docId').value) {
            try {
                var p = new URLSearchParams(window.location.search);
                if (p.get('docId')) document.getElementById('docId').value = p.get('docId');
                if (p.get('projectId')) document.getElementById('projectId').value = p.get('projectId');
            } catch(e) {}
        }

        Asc.plugin.currentContent = '';

        var debugEl = document.getElementById('debugInfo');
        if (debugEl) debugEl.textContent = 'init(' + (typeof text) + ') len=' + (text ? text.length : 0);

        if (processSelectedText(text)) {
            // Still try to resolve docId from title in background (needed for tagging)
            if (!document.getElementById('docId').value) {
                resolveDocIdFromTitle(function() {
                    if (document.getElementById('docId').value) loadPrefixes();
                });
            }
            return;
        }

        // Resolve docId — try title first (most reliable for pre-installed plugins)
        if (!document.getElementById('docId').value) {
            resolveDocIdFromTitle(function() {
                if (document.getElementById('docId').value) {
                    loadPrefixes();
                } else {
                    resolveDocIdFromKey(function() {});
                }
            });
        }

        // Fallback: try Asc.scope.inputText
        if (Asc.scope && Asc.scope.inputText) {
            if (debugEl) debugEl.textContent += ' | scope.inputText len=' + Asc.scope.inputText.length;
            if (processSelectedText(Asc.scope.inputText)) return;
        }

        // Fallback: try GetSelectedText method via plugin API after a short delay
        if (typeof Asc !== 'undefined' && Asc.plugin && typeof Asc.plugin.executeMethod === 'function') {
            var retryEl = debugEl;
            if (retryEl) retryEl.textContent += ' | retrying GetSelectedText...';
            Asc.plugin.executeMethod('GetSelectedText', [], function(result) {
                if (result && typeof result === 'string') {
                    if (retryEl) retryEl.textContent += ' | got=' + result.length + ' chars';
                    if (processSelectedText(result)) return;
                }
                // Still no text — show empty state
                $('#tagNoSelectionMsg').show();
                $('#tagRequirementBtn').prop('disabled', true);
                document.getElementById('tagContentPreview').textContent = '';
                document.getElementById('selectedContent').value = '';
                loadPrefixes();
                switchTab('tag');
            });
            return;
        }

        // No text at all
        $('#tagNoSelectionMsg').show();
        $('#tagRequirementBtn').prop('disabled', true);
        document.getElementById('tagContentPreview').textContent = '';
        document.getElementById('selectedContent').value = '';
        loadPrefixes();
        switchTab('tag');
    }

    if (typeof Asc !== 'undefined') {
        Asc.plugin.init = function(selectedText) { doInit(selectedText); };

        // Also watch for inputText on scope in case parent sets it after init
        if (Asc.scope && Asc.scope.inputText) {
            setTimeout(function() { doInit(Asc.scope.inputText); }, 100);
        }
    }

})();
