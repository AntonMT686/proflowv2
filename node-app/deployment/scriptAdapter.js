/**
 * Script adapter for the Proflow deployment worker.
 *
 * Executes the deploy script (shell snippet from the job payload) for all
 * script-type tools (deploy_script, docker, kubernetes, ansible — the tool
 * type is passed through in the payload and only affects the script content).
 * Streams stdout/stderr lines to the job log and enforces a 15-minute timeout.
 * Secrets from the payload are masked to '***' in all logged/output text.
 */
const { spawn } = require('child_process');

const MAX_EXECUTION_MS = 15 * 60 * 1000; // 15 minutes

/**
 * Script execution only needs a shell — always available.
 */
async function probe() {
  return { available: true };
}

/**
 * Replace every non-empty secret string with '***'.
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

/**
 * Execute the deploy script.
 *
 * @param {object} payload { tool_type, environment, version, branch, script, work_dir, secrets }
 * @param {function} onProcess Called with the child process (for cancellation)
 * @param {function} log Called with each output line (masked)
 * @returns {Promise<{ok, output, error}>}
 */
function execute(payload, onProcess, log) {
  return new Promise((resolve) => {
    const secrets = payload.secrets || [];
    const script = payload.script;
    const emit = (line) => {
      if (log) {
        try { log(maskSecrets(line, secrets)); } catch (_) {}
      }
    };

    if (!script || !String(script).trim()) {
      return resolve({ ok: false, output: '', error: 'No deploy script configured' });
    }

    emit(`Running deploy script (tool: ${payload.tool_type || 'deploy_script'})`);

    const child = spawn(String(script), {
      shell: true,
      cwd: payload.work_dir || undefined,
      env: Object.assign({}, process.env, {
        DEPLOY_VERSION: payload.version || '',
        DEPLOY_BRANCH: payload.branch || '',
        DEPLOY_ENV: payload.environment || '',
      }),
    });
    if (onProcess) onProcess(child);

    let output = '';
    let settled = false;
    let timedOut = false;

    const timer = setTimeout(() => {
      timedOut = true;
      try { child.kill('SIGTERM'); } catch (_) {}
      // Hard kill if the process ignores SIGTERM
      setTimeout(() => { try { child.kill('SIGKILL'); } catch (_) {} }, 5000).unref();
    }, MAX_EXECUTION_MS);

    const handleChunk = (data) => {
      const text = data.toString();
      output += text;
      for (const line of text.split(/\r?\n/)) {
        if (line.length > 0) emit(line);
      }
    };
    child.stdout.on('data', handleChunk);
    child.stderr.on('data', handleChunk);

    const done = (result) => {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      resolve(result);
    };

    child.on('error', (e) => {
      done({ ok: false, output: maskSecrets(output, secrets), error: maskSecrets(e.message, secrets) });
    });

    child.on('close', (code) => {
      const maskedOutput = maskSecrets(output, secrets);
      if (timedOut) {
        return done({ ok: false, output: maskedOutput, error: 'Deployment timed out' });
      }
      if (code === 0) {
        done({ ok: true, output: maskedOutput, error: null });
      } else {
        done({ ok: false, output: maskedOutput, error: `Deploy script exited with code ${code}` });
      }
    });
  });
}

module.exports = { probe, execute, maskSecrets };
