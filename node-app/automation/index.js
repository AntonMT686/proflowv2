/**
 * Automation runner — tool-agnostic adapter registry + job execution routes.
 *
 * Proflow (PHP) queues rows in `automation_jobs` and POSTs /automation/run.
 * Execution is asynchronous: this server runs the tool, then writes results
 * straight into test_executions / test_run_cases / test_evidence and updates
 * the job + run counters. Mirrors the direct-DB pattern used by the tagging API.
 */
const playwrightAdapter = require('./playwrightAdapter');

const adapters = {
  playwright: playwrightAdapter,
  // selenium / cypress / ... register here when implemented
};

// Running child processes by job id (for cancellation)
const running = new Map();

function register(app, getDb) {

  // ---- Availability probe -------------------------------------------------
  app.get('/automation/health', async (req, res) => {
    const tools = {};
    for (const [type, adapter] of Object.entries(adapters)) {
      try {
        const probe = await adapter.probe();
        tools[type] = probe.available;
        if (!probe.available) tools[type + '_error'] = probe.error || 'not installed';
        else tools[type + '_version'] = probe.version || null;
      } catch (e) {
        tools[type] = false;
        tools[type + '_error'] = e.message;
      }
    }
    res.json({ success: true, tools });
  });

  // ---- Dispatch a queued job (async execution) -----------------------------
  app.post('/automation/run', async (req, res) => {
    const jobId = parseInt(req.body.job_id, 10);
    if (!jobId) return res.status(400).json({ success: false, error: 'job_id required' });

    const db = await getDb();
    const [rows] = await db.execute('SELECT * FROM automation_jobs WHERE id = ?', [jobId]);
    if (rows.length === 0) return res.status(404).json({ success: false, error: 'Job not found' });

    const job = rows[0];
    if (job.status !== 'queued') {
      return res.json({ success: false, error: `Job is ${job.status}, not queued` });
    }

    const adapter = adapters[job.tool_type];
    if (!adapter) {
      await db.execute(
        "UPDATE automation_jobs SET status = 'failed', error = ?, finished_at = NOW() WHERE id = ?",
        [`No adapter for tool '${job.tool_type}'`, jobId]
      );
      return res.json({ success: false, error: 'No adapter for tool ' + job.tool_type });
    }

    // Respond immediately — execution continues in the background (§12)
    res.status(202).json({ success: true, message: 'Job accepted', job_id: jobId });

    executeJob(db, job, adapter).catch(async (e) => {
      try {
        await db.execute(
          "UPDATE automation_jobs SET status = 'failed', error = ?, finished_at = NOW() WHERE id = ? AND status IN ('queued','running')",
          [String(e.message || e), jobId]
        );
      } catch (_) {}
    });
  });

  // ---- Job status ----------------------------------------------------------
  app.get('/automation/status/:jobId', async (req, res) => {
    const db = await getDb();
    const [rows] = await db.execute(
      'SELECT id, status, total, passed, failed, skipped, error, started_at, finished_at FROM automation_jobs WHERE id = ?',
      [parseInt(req.params.jobId, 10)]
    );
    if (rows.length === 0) return res.status(404).json({ success: false, error: 'Job not found' });
    res.json({ success: true, job: rows[0] });
  });

  // ---- Cancel a running/queued job -----------------------------------------
  app.post('/automation/cancel/:jobId', async (req, res) => {
    const jobId = parseInt(req.params.jobId, 10);
    const db = await getDb();

    const proc = running.get(jobId);
    if (proc) {
      try { proc.kill('SIGTERM'); } catch (_) {}
      running.delete(jobId);
    }
    await db.execute(
      "UPDATE automation_jobs SET status = 'cancelled', finished_at = NOW() WHERE id = ? AND status IN ('queued','running')",
      [jobId]
    );
    res.json({ success: true, message: 'Job cancelled' });
  });
}

// ============================================================================
// Job execution
// ============================================================================
async function executeJob(db, job, adapter) {
  const jobId = job.id;
  const payload = typeof job.payload === 'string' ? JSON.parse(job.payload) : job.payload;

  await db.execute("UPDATE automation_jobs SET status = 'running', started_at = NOW() WHERE id = ?", [jobId]);
  await log(db, jobId, `Job started — tool: ${job.tool_type}, cases: ${(payload.cases || []).length}`);

  // Load run context for environment/build metadata
  let run = null;
  if (job.test_run_id) {
    const [runRows] = await db.execute('SELECT * FROM test_runs WHERE id = ?', [job.test_run_id]);
    run = runRows[0] || null;
  }

  const counters = { passed: 0, failed: 0, skipped: 0 };

  for (const testCase of payload.cases || []) {
    // Stop between cases if cancelled externally
    const [statusRows] = await db.execute('SELECT status FROM automation_jobs WHERE id = ?', [jobId]);
    if (statusRows.length && statusRows[0].status === 'cancelled') {
      await log(db, jobId, 'Job cancelled by user.');
      return;
    }

    await db.execute("UPDATE test_run_cases SET status = 'in_progress' WHERE id = ?", [testCase.run_case_id]);

    let result;
    try {
      result = await adapter.executeCase(payload, testCase, (proc) => running.set(jobId, proc));
    } catch (e) {
      result = { status: 'fail', duration_ms: 0, error: String(e.message || e), artifacts: [] };
    }
    running.delete(jobId);

    // Map tool result → Proflow result vocabulary
    const resultMap = { passed: 'pass', failed: 'fail', timedOut: 'fail', interrupted: 'blocked', skipped: 'skipped' };
    const mapped = resultMap[result.status] || 'fail';

    // Insert execution record (append-only history, §13)
    const [execResult] = await db.execute(
      `INSERT INTO test_executions
        (project_id, tc_id, test_run_id, automation_job_id, execution_cycle, build_version, environment,
         executed_by, result, actual_result, duration_ms, execution_time, notes, executed_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())`,
      [
        job.project_id,
        testCase.tc_id,
        job.test_run_id || null,
        jobId,
        'automation',
        run ? run.build_version : null,
        run ? run.environment : null,
        job.queued_by,
        mapped,
        result.error ? String(result.error).substring(0, 5000) : (mapped === 'pass' ? 'Automated execution passed' : null),
        result.duration_ms || 0,
        Math.round((result.duration_ms || 0) / 1000),
        `${job.tool_type}: ${testCase.test_file || ''} ${testCase.test_identifier || ''}`.trim(),
      ]
    );
    const executionId = execResult.insertId;

    // Collect artifacts as evidence (§14)
    let evidenceCount = 0;
    for (const artifact of result.artifacts || []) {
      const stored = await adapter.storeArtifact(artifact, executionId);
      if (stored) {
        await db.execute(
          `INSERT INTO test_evidence (execution_id, evidence_type, file_path, file_name, file_size, mime_type, description, created_by)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)`,
          [executionId, stored.type, stored.path, stored.name, stored.size, stored.mime, stored.description || null, job.queued_by]
        );
        evidenceCount++;
      }
    }
    if (evidenceCount > 0) {
      await db.execute('UPDATE test_executions SET evidence_count = ? WHERE id = ?', [evidenceCount, executionId]);
    }

    // Update run case + job counters
    await db.execute('UPDATE test_run_cases SET status = ?, execution_id = ? WHERE id = ?', [mapped, executionId, testCase.run_case_id]);
    if (mapped === 'pass') counters.passed++;
    else if (mapped === 'fail') counters.failed++;
    else counters.skipped++;

    await db.execute(
      'UPDATE automation_jobs SET passed = ?, failed = ?, skipped = ? WHERE id = ?',
      [counters.passed, counters.failed, counters.skipped, jobId]
    );
    await log(db, jobId, `${testCase.test_identifier || testCase.test_file || testCase.tc_id}: ${mapped} (${result.duration_ms || 0}ms)`);
  }

  // Recompute run counters (same buckets as TestRun::updateStats)
  if (job.test_run_id) {
    await db.execute(
      `UPDATE test_runs r SET
         r.total_cases = (SELECT COUNT(*) FROM test_run_cases WHERE run_id = r.id),
         r.passed  = (SELECT COUNT(*) FROM test_run_cases WHERE run_id = r.id AND status = 'pass'),
         r.failed  = (SELECT COUNT(*) FROM test_run_cases WHERE run_id = r.id AND status = 'fail'),
         r.blocked = (SELECT COUNT(*) FROM test_run_cases WHERE run_id = r.id AND status = 'blocked'),
         r.skipped = (SELECT COUNT(*) FROM test_run_cases WHERE run_id = r.id AND status = 'skipped'),
         r.not_run = (SELECT COUNT(*) FROM test_run_cases WHERE run_id = r.id AND status IN ('not_run','in_progress'))
       WHERE r.id = ?`,
      [job.test_run_id]
    );
  }

  const summary = `Completed: ${counters.passed} passed, ${counters.failed} failed, ${counters.skipped} skipped of ${payload.cases.length}`;
  await db.execute(
    "UPDATE automation_jobs SET status = 'completed', result_summary = ?, finished_at = NOW() WHERE id = ? AND status = 'running'",
    [summary, jobId]
  );
  await log(db, jobId, summary);
}

async function log(db, jobId, line) {
  try {
    await db.execute(
      "UPDATE automation_jobs SET log = CONCAT(COALESCE(log, ''), ?, '\n') WHERE id = ?",
      [`[${new Date().toISOString()}] ${line}`, jobId]
    );
  } catch (_) {}
}

module.exports = { register };
