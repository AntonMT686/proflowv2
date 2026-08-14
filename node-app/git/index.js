/**
 * Git workspace service — development module.
 *
 * Proflow (PHP) never executes git itself. This service owns per-project
 * workspaces (clones) under node-app/workspaces/<project_id>/<repo>/ and
 * exposes safe JSON routes for verify/clone/pull/status/diff/branch/commit/
 * push/log. Commits are written back into `dev_commits` via direct MySQL
 * access (same pattern as the automation runner and deployment worker).
 *
 * Security notes:
 *  - Access tokens are embedded into remote URLs only in-memory and are
 *    masked in every response/error/log.
 *  - File read/write paths are resolved and must stay inside the workspace.
 *  - Git runs via execFile (no shell), with GIT_TERMINAL_PROMPT=0 so a bad
 *    credential fails fast instead of hanging.
 */
const { execFile } = require('child_process');
const fs = require('fs-extra');
const path = require('path');

const WORKSPACES = path.join(__dirname, '..', 'workspaces');
const MAX_FILE_BYTES = 2 * 1024 * 1024; // 2MB per file read/write
const GIT_TIMEOUT = 120000;

// Resolve the git binary once. Background/Windows service environments may
// have a stripped PATH, so fall back to well-known install locations.
const GIT_BIN = (() => {
  if (process.env.PROFLOW_GIT_BIN && fs.existsSync(process.env.PROFLOW_GIT_BIN)) {
    return process.env.PROFLOW_GIT_BIN;
  }
  if (process.platform === 'win32') {
    const candidates = [
      'C:\\Program Files\\Git\\cmd\\git.exe',
      'C:\\Program Files\\Git\\mingw64\\bin\\git.exe',
      'C:\\Program Files (x86)\\Git\\cmd\\git.exe',
    ];
    for (const c of candidates) if (fs.existsSync(c)) return c;
  }
  return 'git';
})();

fs.ensureDirSync(WORKSPACES);

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function mask(text, token) {
  if (!text) return text;
  let out = String(text);
  if (token) out = out.split(token).join('***');
  // Also mask anything that looks like an embedded credential
  out = out.replace(/(https?:\/\/)[^@\s]+@/g, '$1***@');
  return out;
}

function sanitizeName(name) {
  return String(name || 'repo').replace(/[^a-zA-Z0-9._-]/g, '-');
}

function workspaceDir(repo) {
  return path.join(WORKSPACES, String(repo.project_id), sanitizeName(repo.repository_name));
}

/** true when server_url points at a local path / file:// remote (no auth). */
function isLocalRemote(repo) {
  const s = String(repo.server_url || '');
  return /^file:\/\//i.test(s) || s.startsWith('/') || /^[a-zA-Z]:[\\/]/.test(s);
}

/**
 * Build the authenticated remote URL. Token lives only in this string and is
 * never returned to callers.
 */
function buildRemoteUrl(repo) {
  const server = String(repo.server_url || '').replace(/\/+$/, '');
  let repoPath = [repo.group_namespace, repo.repository_name]
    .filter(Boolean).join('/').replace(/^\/+|\/+$/g, '');
  if (isLocalRemote(repo)) {
    return repoPath ? server + '/' + repoPath : server;
  }
  if (repoPath && !/\.git$/i.test(repoPath)) repoPath += '.git';
  const token = repo.access_token;
  if (!token) return server + '/' + repoPath;
  const host = server.replace(/^https?:\/\//i, '');
  const enc = encodeURIComponent(token);
  let user = 'oauth2';
  if (repo.provider === 'github') user = 'x-access-token';
  if (repo.provider === 'bitbucket') user = 'x-token-auth';
  if (repo.provider === 'azure') user = 'pat';
  return `https://${user}:${enc}@${host}/${repoPath}`;
}

function git(args, cwd, token) {
  return new Promise((resolve) => {
    execFile(GIT_BIN, args, {
      cwd,
      timeout: GIT_TIMEOUT,
      maxBuffer: 20 * 1024 * 1024,
      env: { ...process.env, GIT_TERMINAL_PROMPT: '0', GCM_INTERACTIVE: 'never' },
    }, (err, stdout, stderr) => {
      if (err) {
        const msg = mask(stderr || err.message, token);
        resolve({ ok: false, error: msg.trim(), code: err.code });
      } else {
        resolve({ ok: true, stdout: String(stdout) });
      }
    });
  });
}

async function workspaceExists(dir) {
  return fs.pathExists(path.join(dir, '.git'));
}

/** Resolve a user-supplied relative path inside the workspace, or null. */
function safeJoin(dir, rel) {
  if (!rel || typeof rel !== 'string') return null;
  if (rel.includes('\0')) return null;
  const resolved = path.resolve(dir, rel);
  const root = path.resolve(dir);
  if (resolved !== root && !resolved.startsWith(root + path.sep)) return null;
  const parts = path.relative(root, resolved).split(path.sep);
  if (parts[0] === '.git') return null;
  return resolved;
}

/** Parse `git status --porcelain=v1 -b` output. */
function parseStatus(text) {
  const lines = text.split('\n').filter((l) => l.length > 0);
  const out = { branch: null, ahead: 0, behind: 0, files: [] };
  for (const line of lines) {
    if (line.startsWith('## ')) {
      const head = line.slice(3);
      out.branch = head.split('...')[0].trim();
      const m = head.match(/\[ahead (\d+)(?:, behind (\d+))?\]|\[behind (\d+)\]/);
      if (m) {
        out.ahead = parseInt(m[1] || '0', 10);
        out.behind = parseInt(m[3] || m[2] || '0', 10);
      }
      continue;
    }
    const x = line[0];
    const y = line[1];
    const file = line.slice(3).replace(/^"(.*)"$/, '$1');
    let state = 'modified';
    if (x === '?' ) state = 'untracked';
    else if (x === 'A' ) state = 'added';
    else if (x === 'D' || y === 'D') state = 'deleted';
    else if (x !== ' ' && x !== '?') state = 'staged';
    out.files.push({ file, x, y, state });
  }
  return out;
}

/** Insert commits into dev_commits, deduped by hash per task. */
async function syncCommitsToDb(db, repo, devTaskId, branch, commits, userId) {
  if (!db || !devTaskId || !commits.length) return 0;
  const [rows] = await db.query(
    'SELECT commit_hash FROM dev_commits WHERE dev_task_id = ?', [devTaskId]);
  const known = new Set(rows.map((r) => r.commit_hash));
  let inserted = 0;
  for (const c of commits) {
    if (known.has(c.hash)) continue;
    await db.query(
      `INSERT INTO dev_commits (project_id, dev_task_id, commit_hash, message, author_name, author_email, branch, committed_at, created_by)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [repo.project_id, devTaskId, c.hash, (c.message || '').slice(0, 500),
       c.author_name || null, c.author_email || null, branch || null,
       c.date || null, userId || null]);
    inserted++;
  }
  return inserted;
}

async function readLog(dir, branch, limit, token) {
  const args = ['log', '--pretty=format:%H%x1f%an%x1f%ae%x1f%aI%x1f%s', '-n', String(limit || 30)];
  if (branch) args.push(branch);
  const r = await git(args, dir, token);
  if (!r.ok) return { ok: false, error: r.error };
  const commits = r.stdout.split('\n').filter(Boolean).map((line) => {
    const [hash, author_name, author_email, date, message] = line.split('\x1f');
    return { hash, author_name, author_email, date, message };
  });
  return { ok: true, commits };
}

function badRequest(res, msg) {
  return res.status(400).json({ success: false, error: msg });
}

// ---------------------------------------------------------------------------
// Routes
// ---------------------------------------------------------------------------

function register(app, getDb) {

  app.get('/git/health', async (req, res) => {
    const r = await git(['--version'], __dirname);
    res.json({
      success: r.ok,
      git_version: r.ok ? r.stdout.replace('git version', '').trim() : null,
      workspaces: WORKSPACES,
    });
  });

  // Verify remote connectivity (§17)
  app.post('/git/verify', async (req, res) => {
    const repo = req.body.repo;
    if (!repo || !repo.server_url) return badRequest(res, 'Missing repository configuration.');
    const remote = buildRemoteUrl(repo);
    const r = await git(['ls-remote', '--heads', remote], WORKSPACES, repo.access_token);
    if (!r.ok) {
      return res.json({ success: false, connected: false,
        error: 'Repository connection failed: ' + r.error });
    }
    const branches = r.stdout.split('\n').filter(Boolean)
      .map((l) => l.split('refs/heads/')[1]).filter(Boolean);
    const hasDefault = branches.includes(repo.default_branch || 'main');
    res.json({ success: true, connected: true,
      message: 'Repository connected. ' + branches.length + ' branch(es) visible.',
      default_branch_exists: hasDefault,
      default_branch: repo.default_branch || 'main',
      branches: branches.slice(0, 50) });
  });

  // Clone if missing, otherwise fetch + ff-only pull (§15/§24)
  app.post('/git/sync', async (req, res) => {
    const { repo, branch } = req.body;
    if (!repo || !repo.project_id || !repo.repository_name) return badRequest(res, 'Missing repository configuration.');
    const dir = workspaceDir(repo);
    const remote = buildRemoteUrl(repo);
    const token = repo.access_token;

    await fs.ensureDir(path.dirname(dir));
    let cloned = false;
    if (!(await workspaceExists(dir))) {
      const r = await git(['clone', remote, dir], path.dirname(dir), token);
      if (!r.ok) {
        await fs.remove(dir);
        return res.json({ success: false, error: 'Clone failed: ' + r.error });
      }
      cloned = true;
    } else {
      const f = await git(['fetch', 'origin', '--prune'], dir, token);
      if (!f.ok) return res.json({ success: false, error: 'Fetch failed: ' + f.error });
    }

    // Checkout the task branch (or default), then ff-only pull
    const target = branch || repo.default_branch || 'main';
    let co = await git(['checkout', target], dir, token);
    if (!co.ok) {
      // Branch may exist only on the remote
      co = await git(['checkout', '-b', target, 'origin/' + target], dir, token);
      if (!co.ok) return res.json({ success: false, error: 'Checkout failed: ' + co.error });
    }
    const pull = await git(['pull', '--ff-only', 'origin', target], dir, token);
    if (!pull.ok && !cloned) {
      const diverged = /diverg|non-fast-forward|not possible to fast-forward/i.test(pull.error);
      return res.json({ success: false, conflict: diverged,
        error: diverged
          ? 'The shared repository has changes that conflict with your local workspace. Pull the latest code and resolve the conflicts before continuing — your local changes were NOT discarded.'
          : 'Pull failed: ' + pull.error });
    }
    res.json({ success: true, cloned, branch: target,
      message: cloned ? 'Repository cloned to workspace.' : 'Workspace is up to date.' });
  });

  // Status snapshot (§20)
  app.post('/git/status', async (req, res) => {
    const { repo, branch } = req.body;
    if (!repo) return badRequest(res, 'Missing repository configuration.');
    const dir = workspaceDir(repo);
    if (!(await workspaceExists(dir))) {
      return res.json({ success: false, not_cloned: true, error: 'Workspace not synced yet — use Sync first.' });
    }
    if (branch) await git(['checkout', branch], dir, repo.access_token);
    const r = await git(['status', '--porcelain=v1', '-b'], dir, repo.access_token);
    if (!r.ok) return res.json({ success: false, error: r.error });
    const status = parseStatus(r.stdout);
    const last = await git(['log', '-1', '--pretty=format:%h%x1f%an%x1f%aI%x1f%s'], dir, repo.access_token);
    if (last.ok && last.stdout) {
      const [hash, author, date, message] = last.stdout.split('\x1f');
      status.last_commit = { hash, author, date, message };
    }
    res.json({ success: true, status });
  });

  // File tree (tracked files)
  app.post('/git/tree', async (req, res) => {
    const { repo, branch } = req.body;
    if (!repo) return badRequest(res, 'Missing repository configuration.');
    const dir = workspaceDir(repo);
    if (!(await workspaceExists(dir))) return res.json({ success: false, not_cloned: true, error: 'Workspace not synced yet.' });
    if (branch) await git(['checkout', branch], dir, repo.access_token);
    const r = await git(['ls-files'], dir, repo.access_token);
    if (!r.ok) return res.json({ success: false, error: r.error });
    res.json({ success: true, files: r.stdout.split('\n').filter(Boolean) });
  });

  // Read file
  app.post('/git/file/read', async (req, res) => {
    const { repo, path: rel } = req.body;
    if (!repo) return badRequest(res, 'Missing repository configuration.');
    const dir = workspaceDir(repo);
    const abs = safeJoin(dir, rel);
    if (!abs) return badRequest(res, 'Invalid file path.');
    try {
      const stat = await fs.stat(abs);
      if (stat.size > MAX_FILE_BYTES) return res.json({ success: false, error: 'File is too large to edit in the browser (> 2MB).' });
      const content = await fs.readFile(abs, 'utf8');
      res.json({ success: true, path: rel, content });
    } catch (e) {
      res.json({ success: false, error: 'Cannot read file: ' + e.code });
    }
  });

  // Write file
  app.post('/git/file/write', async (req, res) => {
    const { repo, path: rel, content } = req.body;
    if (!repo) return badRequest(res, 'Missing repository configuration.');
    if (typeof content !== 'string') return badRequest(res, 'Missing content.');
    if (Buffer.byteLength(content) > MAX_FILE_BYTES) return res.json({ success: false, error: 'Content exceeds 2MB limit.' });
    const dir = workspaceDir(repo);
    const abs = safeJoin(dir, rel);
    if (!abs) return badRequest(res, 'Invalid file path.');
    try {
      await fs.ensureDir(path.dirname(abs));
      await fs.writeFile(abs, content, 'utf8');
      res.json({ success: true, message: 'File saved in workspace.' });
    } catch (e) {
      res.json({ success: false, error: 'Cannot write file: ' + e.message });
    }
  });

  // Unified diff (§21)
  app.post('/git/diff', async (req, res) => {
    const { repo, file, staged, branch } = req.body;
    if (!repo) return badRequest(res, 'Missing repository configuration.');
    const dir = workspaceDir(repo);
    if (!(await workspaceExists(dir))) return res.json({ success: false, not_cloned: true, error: 'Workspace not synced yet.' });
    if (branch) await git(['checkout', branch], dir, repo.access_token);
    const args = ['diff', staged ? '--cached' : null, '--', file || null].filter(Boolean);
    const r = await git(args, dir, repo.access_token);
    if (!r.ok) return res.json({ success: false, error: r.error });
    res.json({ success: true, diff: r.stdout });
  });

  // Create + checkout branch from the remote default branch (§19)
  app.post('/git/branch', async (req, res) => {
    const { repo, branch } = req.body;
    if (!repo || !branch) return badRequest(res, 'Missing repository configuration or branch name.');
    if (!/^[a-zA-Z0-9._\/-]+$/.test(branch)) return badRequest(res, 'Invalid branch name.');
    const dir = workspaceDir(repo);
    if (!(await workspaceExists(dir))) return res.json({ success: false, not_cloned: true, error: 'Workspace not synced yet — use Sync first.' });
    const token = repo.access_token;
    await git(['fetch', 'origin', '--prune'], dir, token);

    // Already exists (local or remote)? Check it out instead of duplicating.
    const local = await git(['rev-parse', '--verify', 'refs/heads/' + branch], dir, token);
    if (local.ok) {
      const co = await git(['checkout', branch], dir, token);
      if (!co.ok) return res.json({ success: false, error: co.error });
      return res.json({ success: true, existed: true, branch, message: 'Branch already exists — switched to it.' });
    }
    const remoteHas = await git(['rev-parse', '--verify', 'refs/remotes/origin/' + branch], dir, token);
    if (remoteHas.ok) {
      const co = await git(['checkout', '-b', branch, 'origin/' + branch], dir, token);
      if (!co.ok) return res.json({ success: false, error: co.error });
      return res.json({ success: true, existed: true, branch, message: 'Branch exists on the remote — checked it out.' });
    }
    const base = 'origin/' + (repo.default_branch || 'main');
    const r = await git(['checkout', '-b', branch, base], dir, token);
    if (!r.ok) return res.json({ success: false, error: 'Branch creation failed: ' + r.error });
    res.json({ success: true, existed: false, branch, message: 'Branch created from ' + (repo.default_branch || 'main') + '.' });
  });

  // Stage + commit (§22); records into dev_commits
  app.post('/git/commit', async (req, res) => {
    const { repo, dev_task_id, message, files, author_name, author_email, branch, user_id } = req.body;
    if (!repo || !message) return badRequest(res, 'Missing repository configuration or commit message.');
    if (!Array.isArray(files) || !files.length) return badRequest(res, 'No files selected.');
    const dir = workspaceDir(repo);
    if (!(await workspaceExists(dir))) return res.json({ success: false, not_cloned: true, error: 'Workspace not synced yet.' });
    const token = repo.access_token;

    if (branch) {
      const co = await git(['checkout', branch], dir, token);
      if (!co.ok) return res.json({ success: false, error: 'Checkout failed: ' + co.error });
    }
    for (const f of files) {
      if (!safeJoin(dir, f)) return badRequest(res, 'Invalid file path: ' + f);
    }
    const add = await git(['add', '--', ...files], dir, token);
    if (!add.ok) return res.json({ success: false, error: 'Staging failed: ' + add.error });

    const commit = await git([
      '-c', 'user.name=' + (author_name || 'ProFlow User'),
      '-c', 'user.email=' + (author_email || 'proflow@localhost'),
      'commit', '-m', message,
    ], dir, token);
    if (!commit.ok) {
      if (/nothing to commit/i.test(commit.error)) {
        return res.json({ success: false, error: 'Nothing to commit — the selected files have no changes.' });
      }
      return res.json({ success: false, error: 'Commit failed: ' + commit.error });
    }
    const rev = await git(['rev-parse', 'HEAD'], dir, token);
    const hash = rev.ok ? rev.stdout.trim() : null;

    if (hash && dev_task_id) {
      try {
        const db = await getDb();
        await syncCommitsToDb(db, repo, dev_task_id, branch, [{
          hash, message, author_name, author_email, date: new Date(),
        }], user_id);
      } catch (e) {
        console.error('dev_commits insert failed:', mask(e.message, token));
      }
    }
    res.json({ success: true, commit_hash: hash, message: 'Changes saved to version history.' });
  });

  // Push (§23)
  app.post('/git/push', async (req, res) => {
    const { repo, dev_task_id, branch } = req.body;
    if (!repo) return badRequest(res, 'Missing repository configuration.');
    const dir = workspaceDir(repo);
    if (!(await workspaceExists(dir))) return res.json({ success: false, not_cloned: true, error: 'Workspace not synced yet.' });
    const token = repo.access_token;
    const target = branch || repo.default_branch || 'main';

    const r = await git(['push', '-u', 'origin', target], dir, token);
    if (!r.ok) {
      const rejected = /non-fast-forward|fetch first|rejected/i.test(r.error);
      return res.json({ success: false, conflict: rejected,
        error: rejected
          ? 'Push rejected — the remote has newer changes. Use Sync to get the latest code, review, then push again.'
          : 'Push failed: ' + r.error });
    }
    // Sync the branch log into dev_commits so history is complete
    if (dev_task_id) {
      try {
        const log = await readLog(dir, target, 30, token);
        if (log.ok) {
          const db = await getDb();
          await syncCommitsToDb(db, repo, dev_task_id, target, log.commits, null);
        }
      } catch (e) {
        console.error('dev_commits sync failed:', mask(e.message, token));
      }
    }
    res.json({ success: true, branch: target, message: 'Changes pushed to the shared repository.' });
  });

  // Log + sync into dev_commits
  app.post('/git/log', async (req, res) => {
    const { repo, dev_task_id, branch, limit } = req.body;
    if (!repo) return badRequest(res, 'Missing repository configuration.');
    const dir = workspaceDir(repo);
    if (!(await workspaceExists(dir))) return res.json({ success: false, not_cloned: true, error: 'Workspace not synced yet.' });
    const log = await readLog(dir, branch, limit, repo.access_token);
    if (!log.ok) return res.json({ success: false, error: log.error });
    let synced = 0;
    if (dev_task_id) {
      try {
        const db = await getDb();
        synced = await syncCommitsToDb(db, repo, dev_task_id, branch, log.commits, null);
      } catch (e) {
        console.error('dev_commits sync failed:', mask(e.message, repo.access_token));
      }
    }
    res.json({ success: true, commits: log.commits, synced });
  });
}

module.exports = { register };
