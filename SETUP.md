# SETUP.md — Installation & Development Guide

> Step-by-step setup for new developers.
> Last updated: 2026-08-04

---

## Prerequisites

| Software | Version | Notes |
|----------|---------|-------|
| PHP | >= 7.4 | With extensions: pdo_mysql, mbstring, openssl, intl, gd, fileinfo |
| MySQL | 5.7+ / 8.0+ | Non-standard port 3309 used in this project |
| Composer | 2.x | PHP dependency manager |
| Node.js | 16+ | For companion server (Express 5.x) |
| npm | 8+ | Node.js package manager |
| Apache/Nginx | Any | With mod_rewrite / rewrite rules |
| Git | Any | Version control |

### Optional

| Software | Purpose |
|----------|---------|
| OnlyOffice Document Server | In-document requirement tagging |
| draw.io Desktop | Offline diagram editing |

---

## Clone Repository

```bash
git clone <repository-url> proflow
cd proflow
```

---

## Install PHP Dependencies

```bash
composer install
```

This installs:
- Yii 2.0.55 framework
- PHPWord (DOCX generation)
- mPDF (PDF generation)
- PhpSpreadsheet (Excel export)
- Kartik widgets (enhanced forms)
- Other Yii2 ecosystem packages

---

## Install Node.js Dependencies

```bash
cd node-app
npm install
cd ..
```

This installs:
- Express 5.x (HTTP server)
- mysql2 (database driver)
- mammoth (DOCX parsing)
- multer (file uploads)
- fs-extra (file operations)
- cors (cross-origin support)

---

## Environment Configuration

### Database Configuration

Edit `config/db.php`:

```php
return [
    'dsn'           => 'mysql:host=localhost;port=3309;dbname=proflow_v2',
    'username'      => 'root',
    'password'      => '',      // Set your MySQL password
    'charset'       => 'utf8mb4',
    // ... other settings
];
```

**Required changes:**
- `port` — Your MySQL port (default is 3306, project uses 3309)
- `username` — Your MySQL username
- `password` — Your MySQL password

### Application Configuration

Edit `config/params.php` for:
- Admin email address
- OnlyOffice URLs (if using OnlyOffice)
- Node.js server URL
- GitLab/Jira URLs

### No `.env` File

This project does not use `.env` files. All configuration is in PHP files under `config/`.

---

## Database Setup

### 1. Create Database

```sql
CREATE DATABASE proflow_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Import Schema

```bash
# Option A: Command line
mysql -u root -p proflow_v2 < sql/schema.sql

# Option B: phpMyAdmin
# Import sql/schema.sql via Import tab
```

### 3. Import Design Enhancement Migration

```bash
# Option A: Command line
mysql -u root -p proflow_v2 < sql/design_enhancement_migration.sql

# Option B: phpMyAdmin
# Import sql/design_enhancement_migration.sql via Import tab
```

### Seed Data Included

The schema includes:
- 8 user roles with JSON permissions
- 8 demo users (admin, pm_john, tl_sarah, dev_mike, dev_sara, tester_lisa, ba_anna, designer_kate)
- 2 demo projects (E-Commerce Platform, HR Management System)
- 7 SDLC phases
- Master configuration (priorities, statuses, etc.)
- Sample tasks, requirements, test cases, and defects

### Default Login Credentials

| User | Password | Role |
|------|----------|------|
| admin | Admin@123 | Administrator |
| pm_john | Pass@1234 | Project Manager |
| tl_sarah | Pass@1234 | Team Lead |
| dev_mike | Pass@1234 | Developer |
| dev_sara | Pass@1234 | Developer |
| tester_lisa | Pass@1234 | Tester |
| ba_anna | Pass@1234 | Business Analyst |
| designer_kate | Pass@1234 | Designer |

---

## External Services

### OnlyOffice Document Server (Optional)

Required for: In-document requirement tagging

1. Install OnlyOffice Document Server
2. Configure URL in `config/params.php`:
   ```php
   'onlyofficeUrl'     => 'http://localhost:8888',
   'onlyofficeDocApiUrl' => 'http://<your-server>:9091/web-apps/apps/api/documents/api.js',
   'onlyofficePluginUrl' => 'http://<your-server>:9091/web-apps/apps/api/documents/plugin.js',
   ```
3. Configure Node.js server URL in `config/params.php`:
   ```php
   'nodeServerUrl'     => 'http://localhost:3010',
   ```

### draw.io (Required for Design Artifacts)

The draw.io editor is loaded from `https://embed.diagrams.net/` via iframe. No local installation needed, but requires internet access.

### Playwright (Optional — Test Automation)

Required for: automated test execution from the Testing module.

```bash
cd node-app
npm install                 # installs playwright (optionalDependency)
npx playwright install      # downloads browser binaries
```

Then configure the tool in the app: **Admin → Integrations → Playwright**:
- `Automation Repository Path` — absolute path of the Playwright test repo **on the Node.js server host**
- `Application Base URL` — the app under test
- `Browser` — chromium / firefox / webkit

Map test cases under **Testing → Automation**, then use **Run Automated** on a test run. If Playwright is not installed, the Automation page shows "Runner Not Ready" and everything else keeps working.

### Database migrations (Testing module)

```bash
mysql -u root -P 3309 proflow_v2 < sql/testing_enhancement_migration.sql
mysql -u root -P 3309 proflow_v2 < sql/automation_migration.sql
```

Both are idempotent. Newer columns/tables also self-apply via the testing module's `Module::init()` DDL when the base tables already exist.

### Deployment module setup

```bash
mysql -u root -P 3309 proflow_v2 < sql/deployment_enhancement_migration.sql
```

Then configure environments in the app: **Deployment → Environments → Add Environment**:
- `Server URL` — target server/endpoint
- `Deploy Script / Command` — executed by the Node.js worker (e.g. `ssh user@host "cd /app && git pull && systemctl restart app"`, `docker compose up -d`, `kubectl rollout restart ...`)
- `Health Check URL` — HTTP endpoint the worker polls after deployment (200–399 = healthy)
- `Requires Approval` — auto-suggested for UAT/Production
- `Require Testing Gate` — blocks deployment unless a completed/closed test run has no failures and no critical open defects

For CI/CD (Jenkins/GitHub Actions/GitLab CI), add the tool under **Admin → Integrations** and select the webhook tool type on the environment. The Node.js server (port 3010) must be running for all executions.

---

## Development Server

### PHP Application (Apache/Nginx)

**Apache:**
```bash
# Ensure mod_rewrite is enabled
# Point DocumentRoot to the project's web/ directory
# Ensure .htaccess is allowed (AllowOverride All)
```

**PHP Built-in Server (Development Only):**
```bash
cd web
php -S localhost:8050
```

Access at: `http://localhost:8050`

### Node.js Companion Server

```bash
cd node-app
node server.js
# Or with environment variables:
PORT=3010 HOST=0.0.0.0 node server.js
```

The Node.js server runs on port 3010 and provides:
- OnlyOffice document callback handling
- Document file serving
- Requirement tagging API
- Document versioning

### Running Both Services

For full functionality, run both:
1. PHP application on port 8050 (Apache or PHP built-in server)
2. Node.js server on port 3010

---

## Production Build

### PHP

- Set `YII_DEBUG` to `false` in `web/index.php`
- Set `YII_ENV` to `prod` in `web/index.php`
- Configure proper SMTP in `config/web.php` mailer component
- Set secure cookie validation key
- Enable schema caching in `config/db.php`

### Frontend

- Bootstrap 5.3 and FontAwesome 6 are loaded from CDN
- Custom CSS/JS in `web/css/proflow.css` and `web/js/proflow.js`
- No build step required

---

## Troubleshooting

### MySQL Connection Refused

- Verify MySQL is running on the configured port (default 3306, this project uses 3309)
- Check `config/db.php` for correct port and credentials
- Test: `mysql -u root -P 3309 -e "SELECT 1"`

### Blank Page / 500 Error

- Check `runtime/logs/app.log` for errors
- Ensure `runtime/` directory is writable
- Verify all Composer dependencies are installed: `composer install`

### CSRF Token Mismatch

- For AJAX endpoints, CSRF is already bypassed in the design module
- For other modules, ensure CSRF token is included in requests
- Check `web/js/proflow.js` for CSRF token setup

### draw.io Editor Not Loading

- Requires internet access to load `https://embed.diagrams.net/`
- Check browser console for cross-origin errors
- Verify the iframe src URL is accessible

### OnlyOffice Not Working

- Ensure OnlyOffice Document Server is running
- Check URLs in `config/params.php`
- Verify Node.js server is running on port 3010
- Check Node.js server logs

### Assets Not Loading

- Verify `web/assets/` directory is writable
- Clear browser cache
- Run `composer install` to rebuild asset bundles

### Non-Standard MySQL Port

This project uses port 3309 instead of default 3306. If you get connection errors:
- Check your MySQL configuration for the correct port
- Update `config/db.php` accordingly
- If using XAMPP, the port may be configurable in `my.ini`
