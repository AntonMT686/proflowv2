/**
 * Playwright adapter for the Proflow automation runner.
 *
 * Executes one Playwright invocation per mapped test case using the JSON
 * reporter, parses results, and exposes artifacts (screenshots/videos/traces)
 * for storage as Proflow test evidence.
 *
 * Playwright is an OPTIONAL dependency of node-app: when it is not installed,
 * probe() reports unavailable and jobs fail with a clear message — the rest of
 * the server (OnlyOffice bridge etc.) is unaffected.
 */
const { spawn } = require('child_process');
const fs = require('fs-extra');
const path = require('path');

const EVIDENCE_DIR = path.join(__dirname, '..', '..', 'web', 'uploads', 'test-evidence');

/**
 * Check whether Playwright can run in the configured repository.
 */
async function probe(config = {}) {
  return new Promise((resolve) => {
    const cwd = config.repoPath && fs.existsSync(config.repoPath) ? config.repoPath : __dirname;
    const proc = spawn('npx', ['--no-install', 'playwright', '--version'], {
      cwd,
      shell: true,
      timeout: 15000,
    });
    let out = '';
    proc.stdout.on('data', (d) => { out += d.toString(); });
    proc.on('error', () => resolve({ available: false, error: 'npx playwright not found' }));
    proc.on('close', (code) => {
      if (code === 0) resolve({ available: true, version: out.trim() });
      else resolve({ available: false, error: 'Playwright not installed (run: npm i -D playwright && npx playwright install)' });
    });
  });
}

/**
 * Execute a single mapped test case.
 *
 * @param {object} payload  Job payload (repoPath, testDir, baseUrl, browser, headed, extraArgs)
 * @param {object} testCase { tc_id, run_case_id, test_file, test_identifier, config }
 * @param {function} onProcess Called with the child process (for cancellation)
 * @returns {Promise<{status, duration_ms, error, artifacts}>}
 */
function executeCase(payload, testCase, onProcess) {
  return new Promise((resolve) => {
    const caseCfg = testCase.config || {};
    const repoPath = caseCfg.repoPath || payload.repoPath;
    if (!repoPath || !fs.existsSync(repoPath)) {
      return resolve({ status: 'failed', duration_ms: 0, error: `Repository path not found on runner: ${repoPath}`, artifacts: [] });
    }

    const browser = caseCfg.browser || payload.browser || 'chromium';
    const args = ['playwright', 'test'];

    // Target the mapped file and/or test title
    if (testCase.test_file) args.push(testCase.test_file);
    if (testCase.test_identifier) args.push('--grep', testCase.test_identifier);

    args.push('--project', browser);
    args.push('--reporter', 'json');
    if (payload.headed) args.push('--headed');
    if (payload.extraArgs) args.push(...String(payload.extraArgs).split(' ').filter(Boolean));

    const env = Object.assign({}, process.env, {
      BASE_URL: caseCfg.baseUrl || payload.baseUrl || process.env.BASE_URL || '',
      CI: '1',
    });

    const proc = spawn('npx', args, { cwd: repoPath, shell: true, env });
    if (onProcess) onProcess(proc);

    let stdout = '';
    let stderr = '';
    proc.stdout.on('data', (d) => { stdout += d.toString(); });
    proc.stderr.on('data', (d) => { stderr += d.toString(); });

    proc.on('error', (e) => resolve({ status: 'failed', duration_ms: 0, error: e.message, artifacts: [] }));

    proc.on('close', () => {
      let report = null;
      try {
        report = JSON.parse(stdout);
      } catch (_) {
        return resolve({
          status: 'failed',
          duration_ms: 0,
          error: 'Could not parse Playwright JSON report. ' + (stderr || stdout).substring(0, 1000),
          artifacts: [],
        });
      }
      resolve(parseReport(report));
    });
  });
}

/**
 * Flatten the Playwright JSON report into a single aggregate result.
 */
function parseReport(report) {
  const results = [];
  const artifacts = [];

  function walk(suite) {
    for (const spec of suite.specs || []) {
      for (const test of spec.tests || []) {
        for (const r of test.results || []) {
          results.push(r);
          for (const att of r.attachments || []) {
            if (att.path) artifacts.push(att);
          }
        }
      }
    }
    for (const child of suite.suites || []) walk(child);
  }
  for (const suite of report.suites || []) walk(suite);

  if (results.length === 0) {
    const expected = report.stats ? report.stats.expected : 0;
    if (expected === 0) {
      return { status: 'skipped', duration_ms: 0, error: 'No matching tests found (check test file / identifier mapping)', artifacts };
    }
  }

  const failed = results.find((r) => r.status === 'failed' || r.status === 'timedOut');
  const interrupted = results.find((r) => r.status === 'interrupted');
  const duration = results.reduce((sum, r) => sum + (r.duration || 0), 0);

  let status = 'passed';
  let error = null;
  if (failed) {
    status = failed.status;
    error = failed.error ? (failed.error.message || JSON.stringify(failed.error)) : 'Test failed';
  } else if (interrupted) {
    status = 'interrupted';
    error = 'Test interrupted';
  } else if (results.every((r) => r.status === 'skipped')) {
    status = 'skipped';
  }

  return { status, duration_ms: duration, error, artifacts };
}

/**
 * Copy a Playwright attachment into the Proflow evidence directory.
 * Returns evidence metadata or null when the artifact is unusable.
 */
async function storeArtifact(attachment, executionId) {
  try {
    if (!attachment.path || !(await fs.pathExists(attachment.path))) return null;

    await fs.ensureDir(EVIDENCE_DIR);

    const nameMap = { screenshot: 'screenshot', video: 'video', trace: 'trace' };
    let type = nameMap[attachment.name] || 'attachment';
    const mime = attachment.contentType || 'application/octet-stream';
    if (type === 'attachment' && mime.startsWith('image/')) type = 'screenshot';
    if (type === 'attachment' && mime.startsWith('video/')) type = 'video';
    if (type === 'attachment' && mime === 'application/zip') type = 'trace';

    const ext = path.extname(attachment.path) || '';
    const safeBase = path.basename(attachment.path, ext).replace(/[^A-Za-z0-9._-]/g, '_');
    const fileName = `evidence_${executionId}_${Date.now()}_${safeBase}${ext}`;
    const dest = path.join(EVIDENCE_DIR, fileName);

    await fs.copy(attachment.path, dest);
    const stat = await fs.stat(dest);

    return {
      type,
      path: '/uploads/test-evidence/' + fileName,
      name: attachment.name + ext,
      size: stat.size,
      mime,
      description: 'Playwright ' + (attachment.name || 'artifact'),
    };
  } catch (_) {
    return null;
  }
}

module.exports = { probe, executeCase, storeArtifact, parseReport };
