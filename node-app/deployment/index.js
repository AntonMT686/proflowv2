/**
 * Deployment worker — tool-agnostic adapter registry + job execution routes.
 *
 * Proflow (PHP) queues rows in `deployment_jobs` and POSTs /deployment/run.
 * Execution is asynchronous: this server runs the deploy (script or webhook),
 * then writes results straight into deployment_jobs / deployments.
 * Mirrors node-app/automation/index.js.
 */
const scriptAdapter = require('./scriptAdapter');
const webhookAdapter = require('./webhookAdapter');

const adapters = {
  deploy_script: scriptAdapter,
  docker: scriptAdapter,
  kubernetes: scriptAdapter,
  ansible: scriptAdapter,
  jenkins: webhookAdapter,
  github_actions: webhookAdapter,
  gitlab_ci: webhookAdapter,
};

// Running child processes by job id (for cancellation)
const running = new Map();

// Notification hook (deployment terminal states reach users via the central
// notification worker; guarded so a missing module never breaks deployments)
let notifier = null;
try { notifier = require('../notifications').notify; } catch (_) {}

/**
 * Notify requester + project PMs when a deployment reaches a terminal state.
 * Runs after the status is persisted, so notifications only represent
 * successful business events. Never throws.
 */
async function notifyDeployment(db, deploymentId, event) {
  if (!notifier || !deploymentId) return;
  try {
    const [rows] = await db.execute(
      'SELECT id, project_id, version, environment, requested_by FROM deployments WHERE id = ?',
      [deploymentId]
    );
    if (rows.length === 0) return;
    const d = rows[0];
    const [pms] = await db.execute(
      "SELECT user_id FROM project_members WHERE project_id = ? AND is_active = 1 AND role_in_project = 'pm'",
      [d.project_id]
    );
    const [proj] = await db.execute('SELECT pm_id FROM projects WHERE id = ?', [d.project_id]);
    const recipients = [d.requested_by, ...pms.map((r) => r.user_id)];
    if (proj.length && proj[0].pm_id) recipients.push(proj[0].pm_id);

    const deployed = event === 'deployed';
    await notifier(db, {
      module: 'deployment',
      event,
      entityType: 'deployment',
      entityId: String(d.id),
      projectId: d.project_id,
      recipients,
      title: deployed
        ? `Deployment v${d.version} deployed to ${d.environment}`
        : `Deployment v${d.version} failed to ${d.environment}`,
      message: deployed
        ? `Version ${d.version} was deployed to ${d.environment} successfully. Please verify the deployment.`
        : `Deployment of v${d.version} to ${d.environment} failed. Review the deployment log, then retry or roll back.`,
      actionUrl: `/deployment/default/view?id=${d.id}`,
      priority: deployed ? 'normal' : 'high',
      newStatus: event,
    });
  } catch (_) {}
}

function register(app, getDb) {

  // ---- Availability probe -------------------------------------------------
  app.get('/deployment/health', async (req, res) => {
    const tools = {};
    for (const [type, adapter] of Object.entries(adapters)) {
      try {
        const probe = await adapter.probe();
        tools[type] = probe.available;
        if (!probe.available) tools[type + '_error'] = probe.error || 'not available';
      } catch (e) {
        tools[type] = false;
        tools[type + '_error'] = e.message;
      }
    }
    res.json({ success: true, tools });
  });

  // ---- Dispatch a queued job (async execution) -----------------------------
  app.post('/deployment/run', async (req, res) => {
    const jobId = parseInt(req.body.job_id, 10);
    if (!jobId) return res.status(400).json({ success: false, error: 'job_id required' });

    const db = await getDb();
    const [rows] = await db.execute('SELECT * FROM deployment_jobs WHERE id = ?', [jobId]);
    if (rows.length === 0) return res.status(404).json({ success: false, error: 'Job not found' });

    const job = rows[0];
    if (job.status !== 'queued') {
      return res.json({ success: false, error: `Job is ${job.status}, not queued` });
    }

    const adapter = adapters[job.tool_type];
    if (!adapter) {
      await db.execute(
        "UPDATE deployment_jobs SET status = 'failed', error = ?, finished_at = NOW() WHERE id = ?",
        [`No adapter for tool '${job.tool_type}'`, jobId]
      );
      return res.json({ success: false, error: 'No adapter for tool ' + job.tool_type });
    }

    // Respond immediately — execution continues in the background
    res.status(202).json({ success: true, message: 'Job accepted', job_id: jobId });

    executeJob(db, job, adapter).catch(async (e) => {
      try {
        const payload = parsePayload(job);
        await db.execute(
          "UPDATE deployment_jobs SET status = 'failed', error = ?, finished_at = NOW() WHERE id = ? AND status IN ('queued','running')",
          [maskSecrets(String(e.message || e), payload ? payload.secrets : []), jobId]
        );
      } catch (_) {}
    });
  });

  // ---- Job status ----------------------------------------------------------
  app.get('/deployment/status/:jobId', async (req, res) => {
    const db = await getDb();
    const [rows] = await db.execute(
      'SELECT id, status, error, started_at, finished_at FROM deployment_jobs WHERE id = ?',
      [parseInt(req.params.jobId, 10)]
    );
    if (rows.length === 0) return res.status(404).json({ success: false, error: 'Job not found' });
    res.json({ success: true, job: rows[0] });
  });

  // ---- Cancel a running/queued job -----------------------------------------
  app.post('/deployment/cancel/:jobId', async (req, res) => {
    const jobId = parseInt(req.params.jobId, 10);
    const db = await getDb();

    const [rows] = await db.execute('SELECT status FROM deployment_jobs WHERE id = ?', [jobId]);
    if (rows.length === 0) return res.status(404).json({ success: false, error: 'Job not found' });
    const wasRunning = rows[0].status === 'running';

    const proc = running.get(jobId);
    if (proc) {
      try { proc.kill('SIGTERM'); } catch (_) {}
      running.delete(jobId);
    }

    await db.execute(
      "UPDATE deployment_jobs SET status = 'cancelled', finished_at = NOW() WHERE id = ? AND status IN ('queued','running')",
      [jobId]
    );

    if (wasRunning) {
      // The deployment was mid-flight: mark it failed — the cancel interrupted it
      await db.execute(
        "UPDATE deployments SET status = 'failed', failure_reason = 'Cancelled by user', completed_at = NOW() WHERE job_id = ? AND status IN ('deploying','in_progress')",
        [jobId]
      );
    } else {
      // Queued cancel: PHP owns deployment status for queued cancels, but if it
      // is still flagged 'deploying' against this job, bring it back to cancelled
      await db.execute(
        "UPDATE deployments SET status = 'cancelled' WHERE job_id = ? AND status = 'deploying'",
        [jobId]
      );
    }

    res.json({ success: true, message: 'Job cancelled' });
  });
}

// ============================================================================
// Job execution
// ============================================================================
function parsePayload(job) {
  try {
    return typeof job.payload === 'string' ? JSON.parse(job.payload) : job.payload;
  } catch (_) {
    return null;
  }
}

/**
 * Replace every non-empty secret string with '***' before persisting anything.
 */
function maskSecrets(text, secrets) {
  if (!text) return text;
  let masked = String(text);
  for (const secret of secrets || []) {
    if (typeof secret === 'string' && secret.length > 0) {
      masked = masked.split(secret).join('***');
    }
  }
  return masked;
}

async function executeJob(db, job, adapter) {
  const jobId = job.id;

  try {
    const payload = parsePayload(job) || {};
    const secrets = payload.secrets || [];
    const deploymentId = payload.deployment_id || job.deployment_id;

    // 1. Mark job running
    await db.execute("UPDATE deployment_jobs SET status = 'running', started_at = NOW() WHERE id = ?", [jobId]);
    await log(db, jobId, `Deployment job started — tool: ${job.tool_type}, version: ${payload.version || 'n/a'}, env: ${payload.environment || 'n/a'}`);

    // 2. Flip the parent deployment to 'deploying'
    if (deploymentId) {
      await db.execute(
        "UPDATE deployments SET status = 'deploying', started_at = NOW() WHERE id = ? AND status IN ('approved','planned','failed','deploying','in_progress')",
        [deploymentId]
      );
    }

    // 3. Execute via the resolved adapter (log lines are masked before persisting)
    const result = await adapter.execute(
      payload,
      (proc) => running.set(jobId, proc),
      (line) => log(db, jobId, maskSecrets(line, secrets))
    );
    running.delete(jobId);

    let ok = !!(result && result.ok);
    let error = result && result.error ? maskSecrets(result.error, secrets) : null;

    // 4. Optional post-deploy health check (up to 5 attempts, 5s apart)
    if (ok && payload.health_check_url) {
      const health = await runHealthCheck(payload.health_check_url, (line) => log(db, jobId, maskSecrets(line, secrets)));
      if (!health.ok) {
        ok = false;
        error = maskSecrets('Health check failed: ' + health.error, secrets);
      }
    }

    // 5. Final state — only when the job is still 'running' (a cancel may have raced)
    const [statusRows] = await db.execute('SELECT status FROM deployment_jobs WHERE id = ?', [jobId]);
    if (statusRows.length === 0 || statusRows[0].status !== 'running') {
      await log(db, jobId, 'Job no longer running (cancelled?) — skipping final status update.');
      return;
    }

    if (ok) {
      await db.execute(
        "UPDATE deployment_jobs SET status = 'completed', finished_at = NOW() WHERE id = ?",
        [jobId]
      );
      if (deploymentId) {
        await db.execute(
          "UPDATE deployments SET status = 'deployed', completed_at = NOW(), deployed_at = NOW(), failure_reason = NULL WHERE id = ?",
          [deploymentId]
        );
        // Rollback bookkeeping: when a rollback deployment succeeds, mark the
        // original (failed/bad) deployment as rolled_back (§23 history)
        await db.execute(
          "UPDATE deployments orig JOIN deployments rb ON rb.rollback_of = orig.id SET orig.status = 'rolled_back', orig.rollback_version = rb.version WHERE rb.id = ? AND orig.status IN ('deployed','failed')",
          [deploymentId]
        );
      }
      await log(db, jobId, 'Deployment completed successfully.');
      await notifyDeployment(db, deploymentId, 'deployed');
    } else {
      const failMsg = (error || 'Deployment failed').substring(0, 2000);
      await db.execute(
        "UPDATE deployment_jobs SET status = 'failed', error = ?, finished_at = NOW() WHERE id = ?",
        [failMsg, jobId]
      );
      if (deploymentId) {
        await db.execute(
          "UPDATE deployments SET status = 'failed', completed_at = NOW(), failure_reason = ? WHERE id = ?",
          [failMsg, deploymentId]
        );
      }
      await log(db, jobId, 'Deployment failed: ' + failMsg);
      await notifyDeployment(db, deploymentId, 'failed');
    }
  } catch (e) {
    running.delete(jobId);
    const payload = parsePayload(job) || {};
    const deploymentId = payload.deployment_id || job.deployment_id;
    const failMsg = maskSecrets(String(e.message || e), payload.secrets || []).substring(0, 2000);
    try {
      await db.execute(
        "UPDATE deployment_jobs SET status = 'failed', error = ?, finished_at = NOW() WHERE id = ? AND status IN ('queued','running')",
        [failMsg, jobId]
      );
      if (deploymentId) {
        await db.execute(
          "UPDATE deployments SET status = 'failed', completed_at = NOW(), failure_reason = ? WHERE id = ? AND status IN ('approved','planned','failed','deploying','in_progress')",
          [failMsg, deploymentId]
        );
      }
      await log(db, jobId, 'Deployment error: ' + failMsg);
      await notifyDeployment(db, deploymentId, 'failed');
    } catch (_) {}
  }
}

/**
 * GET the health check URL; pass on HTTP 200-399. Retries up to 5 times with 5s delay.
 */
async function runHealthCheck(url, logFn) {
  const attempts = 5;
  let lastError = 'no response';
  for (let i = 1; i <= attempts; i++) {
    try {
      const controller = new AbortController();
      const timer = setTimeout(() => controller.abort(), 10000);
      const res = await fetch(url, { signal: controller.signal, redirect: 'follow' });
      clearTimeout(timer);
      if (res.status >= 200 && res.status < 400) {
        if (logFn) logFn(`Health check passed (HTTP ${res.status}) on attempt ${i}`);
        return { ok: true };
      }
      lastError = `HTTP ${res.status}`;
    } catch (e) {
      lastError = e.name === 'AbortError' ? 'timeout after 10s' : String(e.message || e);
    }
    if (logFn) logFn(`Health check attempt ${i}/${attempts} failed: ${lastError}`);
    if (i < attempts) await new Promise((r) => setTimeout(r, 5000));
  }
  return { ok: false, error: lastError };
}

async function log(db, jobId, line) {
  try {
    await db.execute(
      "UPDATE deployment_jobs SET log = CONCAT(COALESCE(log, ''), ?, '\n') WHERE id = ?",
      [`[${new Date().toISOString()}] ${line}`, jobId]
    );
  } catch (_) {}
}

module.exports = { register };
