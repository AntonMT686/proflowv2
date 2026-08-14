/**
 * Webhook adapter for the Proflow deployment worker.
 *
 * Triggers CI/CD tools (jenkins, github_actions, gitlab_ci) by POSTing the
 * configured webhook URL. Uses the global fetch (Node 18+); no child process
 * is spawned, so cancellation only applies before the request completes.
 * Tokens are never logged — the trigger URL is logged with any token query
 * parameter masked to '***'.
 */

/**
 * Webhook triggering only needs HTTP — always available.
 */
async function probe() {
  return { available: true };
}

/**
 * Mask any token-looking query parameter value in a URL for safe logging.
 */
function maskUrl(url) {
  try {
    const u = new URL(url);
    for (const key of u.searchParams.keys()) {
      if (/token|secret|key|password|auth/i.test(key)) {
        u.searchParams.set(key, '***');
      }
    }
    return u.toString();
  } catch (_) {
    return String(url).replace(/([?&][^=]*?(?:token|secret|key|password|auth)[^=]*=)[^&]*/gi, '$1***');
  }
}

/**
 * Trigger the deployment webhook.
 *
 * @param {object} payload { tool_type, version, branch, webhook: { url, token, method } }
 * @param {function} onProcess Unused (no child process) — kept for interface parity
 * @param {function} log Called with progress lines
 * @returns {Promise<{ok, output, error}>}
 */
async function execute(payload, onProcess, log) {
  const webhook = payload.webhook || {};
  const emit = (line) => {
    if (log) {
      try { log(line); } catch (_) {}
    }
  };

  if (!webhook.url) {
    return { ok: false, output: '', error: 'No webhook URL configured' };
  }

  const method = (webhook.method || 'POST').toUpperCase();
  const headers = { 'Content-Type': 'application/json' };
  if (webhook.token) {
    headers.Authorization = payload.tool_type === 'github_actions'
      ? `Bearer ${webhook.token}`
      : String(webhook.token);
  }

  const body = JSON.stringify({
    ref: payload.branch || 'main',
    variables: { VERSION: payload.version || '' },
  });

  const safeUrl = maskUrl(webhook.url);
  emit(`Triggering ${payload.tool_type || 'webhook'} deployment: ${method} ${safeUrl}`);

  try {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 30000);
    const res = await fetch(webhook.url, { method, headers, body, signal: controller.signal });
    clearTimeout(timer);

    const text = await res.text();
    emit(`Trigger response: HTTP ${res.status}${text ? ' — ' + text.substring(0, 500) : ''}`);

    if (res.status >= 200 && res.status < 300) {
      return { ok: true, output: `Triggered via webhook (HTTP ${res.status})`, error: null };
    }
    return { ok: false, output: text.substring(0, 2000), error: `Webhook trigger failed: HTTP ${res.status}` };
  } catch (e) {
    const msg = e.name === 'AbortError' ? 'Webhook request timed out after 30s' : String(e.message || e);
    emit('Trigger error: ' + msg);
    return { ok: false, output: '', error: msg };
  }
}

module.exports = { probe, execute, maskUrl };
