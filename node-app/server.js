const express = require('express');
const mysql = require('mysql2/promise');
const cors = require('cors');
const fs = require('fs-extra');
const path = require('path');

const DB_CONFIG = {
  host: 'localhost',
  port: 3309,
  user: 'root',
  password: '',
  database: 'proflow_v2',
};

const PORT = process.env.PORT || 3010;
const HOST = process.env.HOST || '0.0.0.0';
const DOC_STORAGE = path.join(__dirname, '..', 'web', 'uploads', 'requirements');
const VERSIONS_DIR = path.join(DOC_STORAGE, '_versions');
const DESIGN_DOC_STORAGE = path.join(__dirname, '..', 'web', 'uploads', 'designs', 'documents');

const app = express();
app.use(cors());
app.use(express.json({ limit: '50mb' }));
app.use(express.urlencoded({ extended: true, limit: '50mb' }));

fs.ensureDirSync(DOC_STORAGE);
fs.ensureDirSync(VERSIONS_DIR);
fs.ensureDirSync(DESIGN_DOC_STORAGE);

let pool;
async function getDb() {
  if (!pool) {
    pool = mysql.createPool(DB_CONFIG);
  }
  return pool;
}

function getHost() {
  return process.env.PUBLIC_HOST || '172.22.21.172';
}

// ---- Resolve document ID from title (helper for plugin endpoints) ----
async function resolveDocumentId(db, docId, docTitle) {
  if (docId && docId !== '0') return docId;
  if (!docTitle) return null;
  const [rows] = await db.execute(
    'SELECT id FROM requirement_documents WHERE title = ? ORDER BY updated_at DESC LIMIT 1',
    [docTitle]
  );
  if (rows.length > 0) return rows[0].id;
  const [byFile] = await db.execute(
    'SELECT id FROM requirement_documents WHERE file_name LIKE ? ORDER BY updated_at DESC LIMIT 1',
    [`%${docTitle}%`]
  );
  return byFile.length > 0 ? byFile[0].id : null;
}

function reqProtocol() {
  return process.env.PROTOCOL || 'http';
}

// ---- Serve Plugin Files ----
const PLUGIN_DIR = path.join(__dirname, 'onlyOffice Plugins');
app.use('/plugins', express.static(PLUGIN_DIR, {
  setHeaders: (res, p) => {
    if (p.endsWith('.js')) res.set('Content-Type', 'application/javascript');
    if (p.endsWith('.css')) res.set('Content-Type', 'text/css');
    if (p.endsWith('.json')) res.set('Content-Type', 'application/json');
    if (p.endsWith('.png')) res.set('Content-Type', 'image/png');
    res.set('Access-Control-Allow-Origin', '*');
  }
}));

// ---- Health ----
app.get('/health', (req, res) => {
  res.json({ status: 'ok', timestamp: new Date().toISOString() });
});

// ---- Serve Documents ----
app.get('/files/:filename', async (req, res) => {
  const filename = req.params.filename;
  let filePath = path.join(DOC_STORAGE, filename);

  if (!fs.existsSync(filePath)) {
    try {
      const db = await getDb();
      const [rows] = await db.execute(
        'SELECT file_path, file_name FROM requirement_documents WHERE file_name = ? OR file_path LIKE ? LIMIT 1',
        [filename, `%${filename}%`]
      );
      if (rows.length > 0) {
        const candidates = [
          path.join(__dirname, '..', 'web', rows[0].file_path),
          path.join(DOC_STORAGE, path.basename(rows[0].file_path)),
          path.join(DOC_STORAGE, rows[0].file_name),
        ];
        for (const c of candidates) {
          if (fs.existsSync(c)) { filePath = c; break; }
        }
        if (!fs.existsSync(filePath)) {
          return res.status(404).json({ error: 'File not found' });
        }
      } else {
        return res.status(404).json({ error: 'File not found in DB' });
      }
    } catch (e) {
      return res.status(500).json({ error: e.message });
    }
  }

  const ext = path.extname(filePath).toLowerCase();
  const mimeMap = {
    '.docx': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    '.doc': 'application/msword',
    '.pdf': 'application/pdf',
    '.txt': 'text/plain',
    '.xlsx': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    '.pptx': 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
  };
  res.contentType(mimeMap[ext] || 'application/octet-stream');
  res.sendFile(filePath);
});

// ---- Serve Versioned Files ----
app.get('/files-version/:docId/:version/:filename', async (req, res) => {
  const { docId, version, filename } = req.params;
  const filePath = path.join(VERSIONS_DIR, `doc_${docId}_v${version}_${filename}`);
  if (!fs.existsSync(filePath)) {
    return res.status(404).json({ error: 'Version file not found' });
  }
  const ext = path.extname(filename).toLowerCase();
  const mimeMap = {
    '.docx': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    '.doc': 'application/msword', '.pdf': 'application/pdf', '.txt': 'text/plain',
  };
  res.contentType(mimeMap[ext] || 'application/octet-stream');
  res.sendFile(filePath);
});

// ---- List Versions ----
app.get('/versions/:docId', async (req, res) => {
  try {
    const db = await getDb();
    const [rows] = await db.execute(
      'SELECT id, version, file_path, file_size, created_at, notes FROM document_versions WHERE document_id = ? ORDER BY id DESC',
      [req.params.docId]
    );
    res.json(rows);
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- Document Meta (for plugin) ----
app.get('/document-meta/:docId', async (req, res) => {
  try {
    const db = await getDb();
    const [rows] = await db.execute(
      'SELECT id, project_id, title, file_name, status FROM requirement_documents WHERE id = ?',
      [req.params.docId]
    );
    if (rows.length === 0) return res.status(404).json({ error: 'Document not found' });
    res.json(rows[0]);
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- Register File ----
app.post('/register-file', async (req, res) => {
  const { key, filename, docId } = req.body;
  if (!key || !filename) {
    return res.status(400).json({ error: 'Missing required fields' });
  }
  try {
    const db = await getDb();
    // Check if docId is numeric (requirement doc) or design doc
    const isDesignDoc = typeof docId === 'string' && docId.startsWith('design_');
    if (isDesignDoc) {
      // For design docs, just log and return success (no DB insert needed)
      console.log(`Design file registered: key=${key}, filename=${filename}, docId=${docId}`);
      return res.json({ success: true });
    }
    await db.execute(
      `INSERT INTO editor_sessions (doc_key, filename, doc_id, created_at)
       VALUES (?, ?, ?, NOW())
       ON DUPLICATE KEY UPDATE filename = VALUES(filename), updated_at = NOW()`,
      [key, filename, docId]
    );
    res.json({ success: true });
  } catch (e) {
    console.error('register-file error:', e.message);
    res.status(500).json({ error: e.message });
  }
});

// ---- OnlyOffice Save Callback ----
app.post('/callback', async (req, res) => {
  try {
    const body = req.body;
    const status = body.status;
    const docKey = body.key;
    const downloadUrl = body.url;
    const filename = req.query.filename || body.filename;

    console.log(`Callback: status=${status}, key=${docKey}, filename=${filename}`);

    if (status === 2 || status === 6) {
      if (!downloadUrl) {
        return res.json({ error: 1, message: 'No download URL' });
      }
      const response = await fetch(downloadUrl);
      if (!response.ok) {
        throw new Error(`Download failed: ${response.status}`);
      }
      const buffer = Buffer.from(await response.arrayBuffer());

      let targetFilename = filename;
      if (!targetFilename) {
        const [rows] = await pool.execute(
          'SELECT filename FROM editor_sessions WHERE doc_key = ? LIMIT 1',
          [docKey]
        );
        targetFilename = rows.length > 0 ? rows[0].filename : `doc_${Date.now()}.docx`;
      }

      const filePath = path.join(DOC_STORAGE, targetFilename);
      await fs.writeFile(filePath, buffer);

      try {
        const db = await getDb();
        await db.execute(
          'UPDATE requirement_documents SET updated_at = NOW() WHERE file_path LIKE ?',
          [`%${targetFilename}%`]
        );
      } catch (dbErr) {
        console.error('DB update error:', dbErr);
      }

      console.log(`Saved: ${targetFilename} (${buffer.length} bytes)`);
      return res.json({ error: 0 });
    }

    if (status === 3) {
      console.error('Save error reported by OnlyOffice');
      return res.json({ error: 1, message: 'Save error' });
    }

    res.json({ error: 0 });
  } catch (e) {
    console.error('Callback error:', e);
    res.json({ error: 1, message: e.message });
  }
});

// ---- Serve Design Documents ----
app.get('/design-files/:filename', async (req, res) => {
  const filename = req.params.filename;
  let filePath = path.join(DESIGN_DOC_STORAGE, filename);

  if (!fs.existsSync(filePath)) {
    return res.status(404).json({ error: 'Design document not found' });
  }

  const stat = fs.statSync(filePath);
  res.writeHead(200, {
    'Content-Type': 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'Content-Length': stat.size,
    'Content-Disposition': 'inline; filename="' + filename + '"',
    'Access-Control-Allow-Origin': '*'
  });
  fs.createReadStream(filePath).pipe(res);
});

// ---- Design Document Callback (OnlyOffice saves here) ----
app.post('/design-callback', async (req, res) => {
  try {
    const body = req.body;
    const status = body.status;
    const docKey = body.key;
    const downloadUrl = body.url;
    const filename = req.query.filename || body.filename;

    console.log(`Design Callback: status=${status}, key=${docKey}, filename=${filename}`);

    if (status === 2 || status === 6) {
      if (!downloadUrl) {
        return res.json({ error: 1, message: 'No download URL' });
      }
      const response = await fetch(downloadUrl);
      if (!response.ok) {
        throw new Error(`Download failed: ${response.status}`);
      }
      const buffer = Buffer.from(await response.arrayBuffer());

      let targetFilename = filename;
      if (!targetFilename) {
        const [rows] = await pool.execute(
          'SELECT filename FROM editor_sessions WHERE doc_key = ? LIMIT 1',
          [docKey]
        );
        targetFilename = rows.length > 0 ? rows[0].filename : `design_doc_${Date.now()}.docx`;
      }

      const filePath = path.join(DESIGN_DOC_STORAGE, targetFilename);
      await fs.writeFile(filePath, buffer);

      console.log(`Design document saved: ${targetFilename} (${buffer.length} bytes)`);
      return res.json({ error: 0 });
    }

    if (status === 3) {
      console.error('Design document save error reported by OnlyOffice');
      return res.json({ error: 1, message: 'Save error' });
    }

    res.json({ error: 0 });
  } catch (e) {
    console.error('Design callback error:', e);
    res.json({ error: 1, message: e.message });
  }
});

// ---- Force Save ----
app.post('/force-save', async (req, res) => {
  const { docKey } = req.body;
  if (!docKey) return res.status(400).json({ error: 'Missing docKey' });
  try {
    const onlyofficeUrl = req.body.onlyofficeUrl || 'https://172.22.21.1:9443';
    const cmdResponse = await fetch(`${onlyofficeUrl}/coauthoring/CommandService.ashx`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ c: 'forcesave', key: docKey }),
    });
    const result = await cmdResponse.json();
    res.json(result);
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- List Tag Prefixes ----
app.get('/prefixes/:projectId', async (req, res) => {
  try {
    const db = await getDb();
    const [rows] = await db.execute(
      'SELECT id, prefix, description, is_default, next_number FROM tag_prefixes WHERE project_id = ? ORDER BY is_default DESC, prefix ASC',
      [req.params.projectId]
    );
    res.json(rows);
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- Tag Requirement (supports parent-child hierarchy) ----
app.post('/tag-requirement', async (req, res) => {
  try {
    const { selectedContent, docId, tagType, parentId, prefix, docTitle } = req.body;
    if (!selectedContent) {
      return res.status(400).json({ error: 'Missing required fields' });
    }

    const db = await getDb();
    const usePrefix = prefix || 'REQ';

    const resolvedDocId = await resolveDocumentId(db, docId, docTitle);
    if (!resolvedDocId) {
      return res.status(400).json({ error: 'Document not found. Provide docId or docTitle.' });
    }

    var effectiveDocId = resolvedDocId;
    // Get project_id from document
    const [doc] = await db.execute(
      'SELECT project_id FROM requirement_documents WHERE id = ?',
      [effectiveDocId]
    );
    if (doc.length === 0) return res.status(404).json({ error: 'Document not found' });
    const projectId = doc[0].project_id;

    let reqId;
    const reqType = tagType || 'functional';

    if (parentId) {
      // Child requirement: PREFIX-PARENT_NUM.CHILD_NUM
      // Extract parent number & prefix
      const parentMatch = parentId.match(/^([A-Z][A-Z0-9]*)-(\d+)$/);
      if (!parentMatch) {
        return res.status(400).json({ error: 'Invalid parent requirement ID format' });
      }
      const parentPrefix = parentMatch[1];
      const parentNum = parseInt(parentMatch[2]);

      // Look up parent's database id (use for parent_req_id)
      const [parentRows] = await db.execute(
        'SELECT id FROM requirements WHERE req_id = ? AND document_id = ? LIMIT 1',
        [parentId, effectiveDocId]
      );
      if (parentRows.length === 0) {
        return res.status(404).json({ error: 'Parent requirement not found' });
      }
      const parentDbId = parentRows[0].id;

      // Find next child number for this parent
      const [childRows] = await db.execute(
        `SELECT req_id FROM requirements WHERE document_id = ? AND parent_req_id = ? AND is_deleted = 0 ORDER BY req_id DESC LIMIT 1`,
        [effectiveDocId, parentDbId]
      );
      let childNum = 1;
      if (childRows.length > 0) {
        const lastChildMatch = childRows[0].req_id.match(/\.(\d+)$/);
        if (lastChildMatch) childNum = parseInt(lastChildMatch[1]) + 1;
      }
      reqId = `${parentPrefix}-${parentNum}.${childNum}`;

      await db.execute(
        `INSERT INTO requirements (project_id, document_id, req_id, parent_req_id, title, description, source, req_type, status, version, created_by, created_at)
         VALUES (?, ?, ?, ?, LEFT(?, 255), ?, 'document_tagging', ?, 'draft', '1.0', 1, NOW())`,
        [projectId, effectiveDocId, reqId, parentDbId, selectedContent, selectedContent, reqType]
      );
    } else {
      // Root requirement: use prefix next_number
      await db.execute(
        'UPDATE tag_prefixes SET next_number = LAST_INSERT_ID(next_number + 1) WHERE project_id = ? AND prefix = ?',
        [projectId, usePrefix]
      );
      const [numResult] = await db.execute('SELECT LAST_INSERT_ID() as n');
      const nextNum = numResult[0].n || 1;
      reqId = `${usePrefix}-${nextNum}`;

      await db.execute(
        `INSERT INTO requirements (project_id, document_id, req_id, title, description, source, req_type, status, version, created_by, created_at)
         VALUES (?, ?, ?, LEFT(?, 255), ?, 'document_tagging', ?, 'draft', '1.0', 1, NOW())`,
        [projectId, effectiveDocId, reqId, selectedContent, selectedContent, reqType]
      );
    }

    console.log(`Tagged: ${reqId} (${reqType})${parentId ? ' child of ' + parentId : ''}`);
    res.json({ success: true, reqId });
  } catch (e) {
    console.error('Tag error:', e);
    res.status(500).json({ error: e.message });
  }
});

// ---- List Parent Requirements (for child tagging) ----
app.get('/parent-requirements/:docId', async (req, res) => {
  try {
    const db = await getDb();
    const [rows] = await db.execute(
      `SELECT id, req_id, title, LEFT(description, 100) as description
       FROM requirements WHERE document_id = ? AND is_deleted = 0 AND parent_req_id IS NULL
       ORDER BY req_id ASC`,
      [req.params.docId]
    );
    res.json(rows);
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- Untag Requirement (removes tag + renumbers to fill gaps) ----
app.post('/untag-requirement', async (req, res) => {
  try {
    const { reqId, docId, docTitle } = req.body;
    if (!reqId) return res.status(400).json({ error: 'Missing reqId' });

    const db = await getDb();
    const effectiveDocId = await resolveDocumentId(db, docId, docTitle);
    if (!effectiveDocId) {
      return res.status(400).json({ error: 'Document not found. Provide docId or docTitle.' });
    }

    // Check if baselined
    const [existing] = await db.execute(
      'SELECT id, is_baselined FROM requirements WHERE req_id = ? AND document_id = ? LIMIT 1',
      [reqId, effectiveDocId]
    );
    if (existing.length > 0 && existing[0].is_baselined) {
      return res.status(400).json({ error: 'Cannot untag a baselined requirement' });
    }

    // Check if requirement has children (prevent orphaned children)
    if (existing.length > 0) {
      const [childCheck] = await db.execute(
        'SELECT COUNT(*) as cnt FROM requirements WHERE parent_req_id = ? AND is_deleted = 0',
        [existing[0].id]
      );
      if (childCheck[0].cnt > 0) {
        return res.status(400).json({ error: `Cannot untag requirement ${reqId}: it has ${childCheck[0].cnt} child requirement(s). Remove children first.` });
      }
    }

    // Delete the requirement
    await db.execute(
      'DELETE FROM requirements WHERE req_id = ? AND document_id = ?',
      [reqId, effectiveDocId]
    );

    // Renumber remaining root requirements (skip gaps from deleted numbers)
    const [remaining] = await db.execute(
      `SELECT id, req_id FROM requirements WHERE document_id = ? AND is_deleted = 0 AND parent_req_id IS NULL ORDER BY id ASC`,
      [effectiveDocId]
    );

    // Collect all existing req_ids (including deleted) so we don't reuse deleted numbers
    const prefix = reqId.includes('-') ? reqId.split('-')[0] : 'REQ';
    const [allExisting] = await db.execute(
      `SELECT DISTINCT req_id FROM requirements WHERE document_id = ? AND req_id LIKE ?`,
      [effectiveDocId, prefix + '-%']
    );
    const usedIds = new Set(allExisting.map(r => r.req_id));

    const renumbered = [];
    let nextNum = 1;
    for (let i = 0; i < remaining.length; i++) {
      const oldId = remaining[i].req_id;
      usedIds.delete(oldId); // Remove old id (we're about to rename it)

      // Find next available number that isn't taken (including deleted reqs)
      let candidate;
      do {
        candidate = `${prefix}-${nextNum++}`;
      } while (usedIds.has(candidate));

      const newId = candidate;
      usedIds.add(newId); // Reserve this number

      if (oldId !== newId) {
        await db.execute('UPDATE requirements SET req_id = ? WHERE id = ?', [newId, remaining[i].id]);
        renumbered.push({ oldId, newId });

        // Also update children of this requirement
        const parentDbId = remaining[i].id;
        const [children] = await db.execute(
          `SELECT id, req_id FROM requirements WHERE document_id = ? AND parent_req_id = ? AND is_deleted = 0`,
          [effectiveDocId, parentDbId]
        );
        const newParentDbId = remaining[i].id;
        for (const child of children) {
          const childNewId = child.req_id.replace(oldId, newId);
          if (childNewId !== child.req_id) {
            await db.execute(
              'UPDATE requirements SET req_id = ?, parent_req_id = ? WHERE id = ?',
              [childNewId, newParentDbId, child.id]
            );
            renumbered.push({ oldId: child.req_id, newId: childNewId });
          }
        }
      }
    }

    // Sync next_number in tag_prefixes
    const [doc] = await db.execute(
      'SELECT project_id FROM requirement_documents WHERE id = ?',
      [effectiveDocId]
    );
    if (doc.length > 0) {
      const projectId = doc[0].project_id;
      const [maxRow] = await db.execute(
        `SELECT MAX(CAST(SUBSTRING_INDEX(req_id, '-', -1) AS UNSIGNED)) as max_num FROM requirements WHERE document_id = ? AND req_id LIKE ? AND is_deleted = 0`,
        [effectiveDocId, prefix + '-%']
      );
      const nextNumber = (maxRow[0].max_num || 0) + 1;
      await db.execute(
        'UPDATE tag_prefixes SET next_number = ? WHERE project_id = ? AND prefix = ?',
        [nextNumber, projectId, prefix]
      );
    }

    console.log(`Untagged+Renumbered: ${reqId} -> ${renumbered.length} renumbered`);
    res.json({ success: true, renumbered });
  } catch (e) {
    console.error('Untag error:', e);
    res.status(500).json({ error: e.message });
  }
});

// ---- Delete Requirement (removes tag, marks is_deleted, leaves gap for baseline tracking) ----
app.post('/delete-requirement', async (req, res) => {
  try {
    const { reqId, docId, docTitle } = req.body;
    if (!reqId) return res.status(400).json({ error: 'Missing reqId' });

    const db = await getDb();
    const effectiveDocId = await resolveDocumentId(db, docId, docTitle);
    if (!effectiveDocId) {
      return res.status(400).json({ error: 'Document not found. Provide docId or docTitle.' });
    }

    // Check if baselined
    const [existing] = await db.execute(
      'SELECT id, is_baselined FROM requirements WHERE req_id = ? AND document_id = ? LIMIT 1',
      [reqId, effectiveDocId]
    );
    if (existing.length === 0) return res.status(404).json({ error: 'Requirement not found' });
    if (existing[0].is_baselined) {
      return res.status(400).json({ error: 'Cannot delete a baselined requirement' });
    }

    // Check if requirement has children (prevent orphaned children)
    const [childCheck] = await db.execute(
      'SELECT COUNT(*) as cnt FROM requirements WHERE parent_req_id = ? AND is_deleted = 0',
      [existing[0].id]
    );
    if (childCheck[0].cnt > 0) {
      return res.status(400).json({ error: `Cannot delete requirement ${reqId}: it has ${childCheck[0].cnt} child requirement(s). Remove children first.` });
    }

    // Mark as deleted (keep record for baseline gap tracking)
    await db.execute(
      'UPDATE requirements SET is_deleted = 1, title = CONCAT(title, \' [DELETED]\') WHERE id = ?',
      [existing[0].id]
    );

    console.log(`Deleted: ${reqId}`);
    res.json({ success: true });
  } catch (e) {
    console.error('Delete error:', e);
    res.status(500).json({ error: e.message });
  }
});

// ---- Edit Requirement ----
app.post('/edit-tag', async (req, res) => {
  try {
    const { reqId, docId, newContent, field, reqType, docTitle } = req.body;
    if (!reqId) return res.status(400).json({ error: 'Missing reqId' });

    const db = await getDb();
    const effectiveDocId = await resolveDocumentId(db, docId, docTitle);
    if (!effectiveDocId) {
      return res.status(400).json({ error: 'Document not found. Provide docId or docTitle.' });
    }

    const updates = [];
    const params = [];

    if (field === 'title') {
      updates.push('title = LEFT(?, 255)');
      params.push(newContent);
    } else {
      // Always update both title and description when content changes
      updates.push('title = LEFT(?, 255)', 'description = ?');
      params.push(newContent, newContent);
    }
    if (reqType) {
      updates.push('req_type = ?');
      params.push(reqType);
    }
    updates.push('updated_at = NOW()');
    params.push(reqId, effectiveDocId);

    await db.execute(
      `UPDATE requirements SET ${updates.join(', ')} WHERE req_id = ? AND document_id = ?`,
      params
    );

    console.log(`Edited: ${reqId}`);
    res.json({ success: true });
  } catch (e) {
    console.error('Edit error:', e);
    res.status(500).json({ error: e.message });
  }
});

// ---- Renumber Requirements ----
app.post('/renumber', async (req, res) => {
  try {
    const { docId } = req.body;
    if (!docId) return res.status(400).json({ error: 'Missing docId' });

    const db = await getDb();

    // Get all requirements for this document, ordered by id
    const [reqs] = await db.execute(
      'SELECT id, req_id FROM requirements WHERE document_id = ? ORDER BY id ASC',
      [docId]
    );

    const updates = [];
    for (let i = 0; i < reqs.length; i++) {
      const oldId = reqs[i].req_id;
      const prefix = oldId.includes('-') ? oldId.split('-')[0] : 'REQ';
      const newId = `${prefix}-${i + 1}`;
      if (oldId !== newId) {
        updates.push({ id: reqs[i].id, oldId, newId });
      }
    }

    for (const u of updates) {
      await db.execute(
        'UPDATE requirements SET req_id = ? WHERE id = ?',
        [u.newId, u.id]
      );
      // Also update the document content in editor_sessions (if needed)
    }

    console.log(`Renumbered ${updates.length} requirements in doc ${docId}`);
    res.json({ success: true, renumbered: updates.length });
  } catch (e) {
    console.error('Renumber error:', e);
    res.status(500).json({ error: e.message });
  }
});

// ---- Fetch Requirements (exclude deleted) ----
app.get('/requirements/:docId', async (req, res) => {
  try {
    const db = await getDb();
    const [rows] = await db.execute(
      `SELECT id, req_id, parent_req_id, title, description, status, req_type, priority, is_deleted
       FROM requirements WHERE document_id = ? AND is_deleted = 0 ORDER BY req_id ASC`,
      [req.params.docId]
    );
    res.json(rows);
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- Create Version Snapshot ----
app.post('/create-version', async (req, res) => {
  try {
    const { docId, filename, version, notes } = req.body;
    if (!docId || !filename || !version) {
      return res.status(400).json({ error: 'Missing required fields' });
    }

    const srcPath = path.join(DOC_STORAGE, filename);
    if (!fs.existsSync(srcPath)) {
      return res.status(404).json({ error: 'Source file not found' });
    }

    const destName = `doc_${docId}_v${version}_${filename}`;
    const destPath = path.join(VERSIONS_DIR, destName);
    await fs.copyFile(srcPath, destPath);

    const stats = fs.statSync(destPath);

    const db = await getDb();
    await db.execute(
      `INSERT INTO document_versions (document_id, version, file_path, file_size, created_by, notes)
       VALUES (?, ?, ?, ?, ?, ?)`,
      [docId, version, destName, stats.size, 1, notes || '']
    );

    console.log(`Version ${version} created for doc ${docId}`);
    res.json({ success: true, filePath: destName });
  } catch (e) {
    console.error('Create version error:', e);
    res.status(500).json({ error: e.message });
  }
});

// ---- Resolve docId from document key (fallback for plugin) ----
app.post('/resolve-document', async (req, res) => {
  try {
    const { key } = req.body;
    if (!key) return res.status(400).json({ error: 'Missing key' });

    const db = await getDb();
    const [rows] = await db.execute(
      'SELECT doc_id FROM editor_sessions WHERE doc_key = ? LIMIT 1',
      [key]
    );
    if (rows.length === 0) return res.status(404).json({ error: 'Session not found' });

    const docId = rows[0].doc_id;

    // Also get project_id from the document
    const [doc] = await db.execute(
      'SELECT project_id FROM requirement_documents WHERE id = ?',
      [docId]
    );
    const projectId = doc.length > 0 ? doc[0].project_id : null;

    res.json({ docId, projectId });
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- Resolve docId from document title (fallback when Asc.scope / sendCommand not available) ----
app.post('/resolve-document-by-title', async (req, res) => {
  try {
    const { title } = req.body;
    if (!title) return res.status(400).json({ error: 'Missing title' });

    const db = await getDb();
    const [rows] = await db.execute(
      'SELECT id, project_id FROM requirement_documents WHERE title = ? ORDER BY updated_at DESC LIMIT 1',
      [title]
    );
    if (rows.length === 0) {
      // Try by file_name as fallback
      const [byFile] = await db.execute(
        'SELECT id, project_id FROM requirement_documents WHERE file_name LIKE ? ORDER BY updated_at DESC LIMIT 1',
        [`%${title}%`]
      );
      if (byFile.length === 0) return res.status(404).json({ error: 'Document not found' });
      return res.json({ docId: byFile[0].id, projectId: byFile[0].project_id });
    }
    res.json({ docId: rows[0].id, projectId: rows[0].project_id });
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

// ---- Automation runner (testing module, Phase 2) ----
// Guarded: a missing/broken automation module must never take down the bridge.
try {
  const automation = require('./automation');
  automation.register(app, getDb);
  console.log('Automation runner routes registered');
} catch (e) {
  console.error('Automation module not loaded:', e.message);
}

// ---- Deployment worker (deployments module) ----
// Guarded: a missing/broken deployment module must never take down the bridge.
try {
  const deployment = require('./deployment');
  deployment.register(app, getDb);
  console.log('Deployment worker routes registered');
} catch (e) {
  console.error('Deployment module not loaded:', e.message);
}

// ---- Git workspace service (development module) ----
// Guarded: a missing/broken git module must never take down the bridge.
try {
  const gitService = require('./git');
  gitService.register(app, getDb);
  console.log('Git workspace routes registered');
} catch (e) {
  console.error('Git module not loaded:', e.message);
}

// ---- Notification email worker (notification module) ----
// Guarded: a missing/broken notifications module must never take down the bridge.
try {
  const notifications = require('./notifications');
  notifications.register(app, getDb);
  console.log('Notification email worker routes registered');
} catch (e) {
  console.error('Notifications module not loaded:', e.message);
}

// ---- Start Server ----
async function start() {
  app.listen(PORT, HOST, () => {
    console.log(`ProFlow server on http://${getHost()}:${PORT}`);
  });
  try {
    const db = await getDb();
    await db.execute('SELECT 1');
    console.log('Database connected');
  } catch (e) {
    console.error('DB connection failed:', e.message);
  }
}

start();
