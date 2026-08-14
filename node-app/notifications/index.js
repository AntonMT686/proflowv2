/**
 * Notification email worker — sends queued notification emails via SMTP.
 *
 * Proflow (PHP) NotificationService queues rows in `notification_emails`
 * (status='queued', body_html pre-rendered) and nudges POST /notifications/process.
 * This worker sends them asynchronously with nodemailer and writes the delivery
 * status back to MySQL (queued → sent / failed), following the same direct-DB
 * pattern as the automation runner and deployment worker.
 *
 * SMTP settings come from tool_integrations (tool_type='smtp', is_active=1) —
 * configured in Admin → Integrations. The SMTP password lives only in the DB
 * and is never logged.
 *
 * nodemailer is an optionalDependency: when it is missing, queued rows are
 * marked failed with a clear error instead of crashing the bridge server.
 */

let nodemailer = null;
try {
  nodemailer = require('nodemailer');
} catch (_) {
  // optional dependency not installed — health/test routes report it clearly
}

const POLL_INTERVAL_MS = 30000;
const BATCH_SIZE = 25;
let processing = false;
let getDbRef = null; // captured at register() so workers can notify() outside requests

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/** Read the active SMTP integration config (tolerates double-encoded JSON). */
async function getSmtpConfig(db) {
  const [rows] = await db.execute(
    "SELECT config FROM tool_integrations WHERE tool_type = 'smtp' AND is_active = 1 ORDER BY id DESC LIMIT 1"
  );
  if (rows.length === 0) return null;
  let cfg = rows[0].config;
  for (let i = 0; i < 3 && typeof cfg === 'string'; i++) {
    try { cfg = JSON.parse(cfg); } catch (_) { break; }
  }
  if (!cfg || !cfg.host || !cfg.fromEmail) return null;
  return cfg;
}

function buildTransport(smtp) {
  const encryption = String(smtp.encryption || 'tls').toLowerCase();
  const opts = {
    host: smtp.host,
    port: parseInt(smtp.port, 10) || (encryption === 'ssl' ? 465 : 587),
    secure: encryption === 'ssl',
    connectionTimeout: 10000,
    socketTimeout: 15000,
  };
  if (encryption === 'tls') opts.requireTLS = true;
  if (smtp.username) opts.auth = { user: smtp.username, pass: smtp.password || '' };
  return nodemailer.createTransport(opts);
}

function maskSecrets(text, secrets) {
  let out = String(text || '');
  for (const s of secrets) {
    if (s) out = out.split(s).join('***');
  }
  return out;
}

// ---------------------------------------------------------------------------
// In-app notification + email queue (node-side mirror of PHP NotificationService)
// Used by node workers (e.g. deployment) whose events complete outside PHP
// requests. Dedupe key scheme matches the PHP service exactly.
// ---------------------------------------------------------------------------

function esc(s) {
  return String(s == null ? '' : s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function buildEmailHtml({ title, message, module, entityType, entityId, projectName, actionUrl, newStatus, oldStatus }) {
  const rows = [];
  if (projectName) rows.push(['Project', projectName]);
  if (module) rows.push(['Module', module.charAt(0).toUpperCase() + module.slice(1)]);
  if (entityId) rows.push(['Record', (entityType ? entityType.replace(/_/g, ' ') + ' ' : '') + entityId]);
  if (oldStatus || newStatus) rows.push(['Status Change', (oldStatus || '—') + ' → ' + (newStatus || '—')]);
  const context = rows.map(([k, v]) =>
    `<tr><td style="padding:6px 10px;color:#999;width:130px;border-bottom:1px solid #eee">${esc(k)}</td>` +
    `<td style="padding:6px 10px;color:#333;border-bottom:1px solid #eee">${esc(v)}</td></tr>`).join('');
  return `<div style="max-width:600px;margin:40px auto;font-family:Arial,sans-serif;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.1)">
  <div style="background:#185FA5;padding:24px 32px;text-align:center"><h2 style="color:#fff;margin:0;font-size:20px">${esc(title)}</h2></div>
  <div style="padding:32px">
    <p style="font-size:15px;color:#333;margin:0 0 16px">Hi,</p>
    <p style="font-size:14px;color:#555;margin:0 0 20px;line-height:1.6">${esc(message)}</p>
    ${context ? `<table style="width:100%;border-collapse:collapse;margin:0 0 20px;font-size:13px">${context}</table>` : ''}
    <hr style="border:none;border-top:1px solid #eee;margin:24px 0">
    <p style="font-size:12px;color:#999;margin:0">This is an automated notification from ProFlow. Please do not reply to this email.</p>
  </div>
</div>`;
}

async function isEmailEnabled(db) {
  const [rows] = await db.execute(
    "SELECT config_value FROM master_config WHERE config_group = 'notification' AND config_key = 'email_enabled' AND is_active = 1"
  );
  return rows.length > 0 && String(rows[0].config_value) === '1';
}

/**
 * Create in-app notifications (mandatory) + queue emails (when enabled).
 * recipients: array of user IDs. Never throws.
 */
async function notify(db, ev) {
  try {
    const recipients = [...new Set((ev.recipients || []).map(Number))]
      .filter((id) => id > 0 && id !== Number(ev.actorId || 0));
    if (recipients.length === 0) return 0;

    const [users] = await db.execute(
      'SELECT id, email FROM users WHERE id IN (' + recipients.join(',') + ') AND status = 1'
    );
    const newStatus = ev.newStatus || '';
    let created = 0;
    const emailRows = [];

    for (const u of users) {
      const dedupeKey = require('crypto').createHash('sha1')
        .update([ev.module, ev.event, ev.entityType || '', ev.entityId || '', u.id, newStatus].join('|'))
        .digest('hex');
      try {
        const [r] = await db.execute(
          `INSERT INTO notifications
             (user_id, type, module, event, entity_type, entity_id, actor_id, project_id,
              priority, action_url, dedupe_key, title, message, data, is_read, created_at)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,NOW())`,
          [u.id, String(ev.event).substring(0, 50), ev.module, ev.event, ev.entityType || null,
           ev.entityId != null ? String(ev.entityId) : null, ev.actorId || null, ev.projectId || null,
           ev.priority || 'normal', ev.actionUrl || null, dedupeKey, ev.title, ev.message || '',
           ev.data ? JSON.stringify(ev.data) : null]
        );
        created++;
        emailRows.push({ notificationId: r.insertId, user: u });
      } catch (e) {
        if (e.code !== 'ER_DUP_ENTRY') throw e; // duplicate delivery — skip silently
      }
    }

    if (emailRows.length > 0) {
      const enabled = await isEmailEnabled(db);
      const smtp = enabled ? await getSmtpConfig(db) : null;
      const status = !enabled ? 'skipped_disabled' : (!smtp ? 'skipped_no_config' : 'queued');
      let projectName = null;
      if (ev.projectId) {
        const [p] = await db.execute('SELECT name FROM projects WHERE id = ?', [ev.projectId]);
        projectName = p.length ? p[0].name : null;
      }
      for (const row of emailRows) {
        if (!row.user.email) continue;
        const body = status === 'queued' ? buildEmailHtml({
          title: ev.title, message: ev.message, module: ev.module, entityType: ev.entityType,
          entityId: ev.entityId, projectName, newStatus, oldStatus: ev.oldStatus,
        }) : null;
        await db.execute(
          'INSERT INTO notification_emails (notification_id, user_id, to_email, subject, body_html, status, attempts, created_at) VALUES (?,?,?,?,?,?,0,NOW())',
          [row.notificationId, row.user.id, row.user.email, '[ProFlow] ' + ev.title, body, status]
        );
      }
      if (status === 'queued') processQueueGuarded(getDbRef).catch(() => {});
    }

    return created;
  } catch (e) {
    console.error('Notification notify() failed:', e.message);
    return 0;
  }
}

/** Send every queued row; records per-row delivery status. */
async function processQueue(db) {
  if (!nodemailer) return { processed: 0, error: 'nodemailer is not installed on the Node server (npm install nodemailer)' };

  const smtp = await getSmtpConfig(db);
  if (!smtp) return { processed: 0, error: 'SMTP integration not configured or inactive' };

  const [rows] = await db.execute(
    "SELECT * FROM notification_emails WHERE status = 'queued' ORDER BY id LIMIT ?",
    [BATCH_SIZE]
  );
  if (rows.length === 0) return { processed: 0 };

  const transport = buildTransport(smtp);
  const secrets = [smtp.password, smtp.username];
  let sent = 0, failed = 0;

  for (const row of rows) {
    try {
      await transport.sendMail({
        from: smtp.fromName ? `"${String(smtp.fromName).replace(/"/g, '')}" <${smtp.fromEmail}>` : smtp.fromEmail,
        to: row.to_email,
        subject: row.subject,
        html: row.body_html || undefined,
        text: row.body_html ? undefined : row.subject,
      });
      await db.execute(
        "UPDATE notification_emails SET status = 'sent', attempts = attempts + 1, sent_at = NOW(), error = NULL WHERE id = ?",
        [row.id]
      );
      sent++;
    } catch (e) {
      await db.execute(
        "UPDATE notification_emails SET status = 'failed', attempts = attempts + 1, error = ? WHERE id = ?",
        [maskSecrets(e.message || e, secrets), row.id]
      );
      failed++;
    }
  }

  return { processed: rows.length, sent, failed };
}

async function processQueueGuarded(getDb) {
  if (processing) return { processed: 0, busy: true };
  processing = true;
  try {
    const db = await getDb();
    return await processQueue(db);
  } catch (e) {
    return { processed: 0, error: String(e.message || e) };
  } finally {
    processing = false;
  }
}

// ---------------------------------------------------------------------------
// Routes
// ---------------------------------------------------------------------------

function register(app, getDb) {
  getDbRef = getDb;

  // Health / availability probe
  app.get('/notifications/health', async (req, res) => {
    const db = await getDb();
    const smtp = await getSmtpConfig(db);
    res.json({
      success: true,
      nodemailer: !!nodemailer,
      smtp_configured: !!smtp,
      poll_interval_ms: POLL_INTERVAL_MS,
    });
  });

  // Process the queue now (triggered by PHP after queueing; async response)
  app.post('/notifications/process', async (req, res) => {
    res.status(202).json({ success: true, message: 'Email queue processing started' });
    processQueueGuarded(getDb).catch(() => {});
  });

  // SMTP connectivity + credential verification (used by Admin → Integrations test)
  app.post('/notifications/test-smtp', async (req, res) => {
    if (!nodemailer) {
      return res.json({ success: false, message: 'nodemailer is not installed on the Node server (cd node-app && npm install)' });
    }
    const cfg = req.body && req.body.config ? req.body.config : {};
    if (!cfg.host) return res.json({ success: false, message: 'SMTP Host is required.' });
    try {
      const transport = buildTransport(cfg);
      await transport.verify();
      res.json({ success: true, message: 'SMTP connection successful.' });
    } catch (e) {
      res.json({ success: false, message: 'SMTP connection failed: ' + maskSecrets(e.message || e, [cfg.password, cfg.username]) });
    }
  });

  // Backup poller — picks up rows whose trigger nudge was lost
  setInterval(() => { processQueueGuarded(getDb).catch(() => {}); }, POLL_INTERVAL_MS);
}

module.exports = { register, notify };
