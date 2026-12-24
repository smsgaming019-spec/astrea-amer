# DEPLOYMENT.md

**Online at https://astrea-x.com (Hostinger Premium, since 2026-12-24). Nothing is published without the owner's approval.** The site folder is a Git clone of `main`; `public/build` is built locally and uploaded; then `php artisan optimize`. Hostinger blocks `proc_open`: scheduled jobs run in-process, but the database backup (mysqldump) cannot run there yet.
This is the checklist to follow once the owner approves a launch. No paid service is required; any paid option below is marked and needs approval first.

## 0. Decide before anything is produced
- **Final domain.** Every NFC card and QR code stores a fixed ASTREA address (`https://<domain>/c/<code>`, `/q/<code>`, `/l/<code>`). Chips cannot be rewritten remotely, so the domain must be final **before** cards are programmed or QR codes printed. Changing it later means reprogramming every card.
- **Sandbox subdomain** for custom HTML pages, e.g. `sandbox.<domain>` (same server is fine).
- **Email sender** for password-setup and reset links (free SMTP; owner decision pending — see §6).

## 1. Server requirements
| Item | Requirement |
|---|---|
| PHP | 8.3 with `pdo_mysql`, `mbstring`, `openssl`, `gd`, `zip`, `zlib`, `fileinfo`, `ctype`, `tokenizer`, `xml`. **OPcache on** (without it every request spends ~0.3 s just starting PHP — measured locally). `intl` optional. |
| Database | MariaDB 10.4+ or MySQL 8, `utf8mb4`. Recommended: `explicit_defaults_for_timestamp=ON`. The app's migrations already neutralise the old auto-update behaviour, but the setting prevents it for good. |
| Tools | `mysqldump` and `mysql` client on the server (backups and restore). |
| Web server | Apache or Nginx, document root = `public/`. HTTPS only (free Let's Encrypt certificate). HTTP → HTTPS redirect. |
| Node | Only to build assets (`npm ci && npm run build`); can be done before upload. |
| Disk | Keep at least 20% free; System health warns below 20% and fails below 10%. |

## 2. Environment (`.env`, never committed)
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<domain>
APP_KEY=                       # php artisan key:generate (once; keep it safe — it decrypts 2FA secrets)
ASTREA_PUBLIC_DOMAIN=<domain>
ASTREA_SANDBOX_URL=https://sandbox.<domain>
ASTREA_CONTACT_EMAIL= / ASTREA_CONTACT_PHONE=   # shown on the website contact page

DB_CONNECTION=mysql            # DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD
                               # a dedicated user with rights on this database only — never root
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CACHE_STORE=file               # faster than database for rate limiting; redis if available (free)
QUEUE_CONNECTION=database      # nothing is queued today; kept for later
LOG_LEVEL=warning

MAIL_MAILER=smtp               # MAIL_HOST / MAIL_PORT / MAIL_USERNAME / MAIL_PASSWORD / MAIL_FROM_ADDRESS
                               # (locally MAIL_MAILER=log)

ASTREA_MYSQLDUMP_PATH=mysqldump
ASTREA_MYSQL_PATH=mysql
ASTREA_BACKUP_PATH=/var/astrea-backups   # outside the web root, not readable by the web
ASTREA_BACKUP_KEEP_DAYS=14
```

## 3. First installation
1. Upload the code (without `.env`, `node_modules`, `storage/*` contents, `vendor`).
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build` (or upload `public/build` built locally).
4. Create `.env` from `.env.example` (§2). `php artisan key:generate`
5. `php artisan migrate --force`
6. `php artisan db:seed --force` — seeds only the catalogue: permissions, features, the three bundles, themes. **No users, no businesses, no passwords.**
7. `php artisan astrea:create-super-admin` — interactive; then sign in and set up two-step verification (required).
8. Permissions: `storage/` and `bootstrap/cache/` writable by the web user; backup folder writable by the same user only.
   Then, before step 9, `php artisan astrea:push:keys` once per server (customer notifications). Never replace these keys later: every customer would have to agree again. Notifications need HTTPS.
9. Caches: `php artisan optimize` (config, routes, views, events). Run again after every update.
10. Scheduler — **required** (subscription warnings, grace and locking, nightly backups, heartbeat, timed customer notifications):
    - Linux cron: `* * * * * cd /path/to/astrea && php artisan schedule:run >> /dev/null 2>&1`
    - Windows: Task Scheduler, every minute, `php artisan schedule:run` in the project folder.
11. Open Super Admin → **System health**: every line should be OK. Expect “Latest database backup” to warn until the first nightly backup, or press *Back up database now*.

## 4. Updating
1. Super Admin → Backups → *Back up database now* (and files if uploads changed).
2. `php artisan down --render="errors::503"` (optional for short updates)
3. Upload new code → `composer install --no-dev -o` → `npm run build`
4. `php artisan migrate --force` → `php artisan optimize`
5. `php artisan up` → check System health.
Rollback: restore the previous code, then `php artisan astrea:backup:restore <number>` with the backup from step 1.

## 5. Backups
- Automatic: database nightly 03:00, uploaded files Sunday 03:30 (server time). Old backups deleted after `ASTREA_BACKUP_KEEP_DAYS`, the newest three of each type always kept. Each file is checksummed (sha256).
- Stored on the server outside the web root (an `.htaccess` deny file is added as a second guard). **A backup on the same server does not survive losing the server**: download a copy regularly from Super Admin → Backups (each download is logged), or copy the folder off the server with a free tool (e.g. `rsync`/`rclone` to storage you already own). Off-site paid storage needs approval.
- Restore (console only, never from the web): `php artisan astrea:backup:restore <number>`. It verifies the checksum, asks you to type `RESTORE`, takes a safety backup, then restores. Database restore replaces all data after that backup's time.
- Test a restore on a copy of the server at least once before launch.

## 6. Email
- Used only for one-time password-setup links and password resets. No marketing email, no SMS, no WhatsApp.
- Free options (owner decision pending): the hosting provider's own SMTP mailbox, or a free tier of a transactional email service. Whichever is chosen: SPF and DKIM records on the domain so emails are not marked as spam.

## 7. Security checklist (before going live)
- [ ] `APP_DEBUG=false`, `APP_ENV=production` (System health checks both).
- [ ] HTTPS everywhere, `SESSION_SECURE_COOKIE=true`.
- [ ] Database user limited to the ASTREA database; no remote root login.
- [ ] Sandbox subdomain set (`ASTREA_SANDBOX_URL`) so custom HTML runs on a separate origin.
- [ ] Super Admin has two-step verification; recovery codes stored offline.
- [ ] Backups run and one restore was tested.
- [ ] Server firewall: only 80/443 (and SSH with keys) open.
- [ ] `storage/`, `.env`, backup folder not reachable from the web (try opening them in a browser: must fail).
- [x] Data retention decided (2026-12-24): all records are kept, nothing is deleted automatically.

## 8. Performance budget (measured 2026-12-17, local)
| Page | Budget | Measured |
|---|---|---|
| Business page (what customers open after a tap), phone | ≤ 150 KB, ≤ 30 queries | ~110 KB (CSS 13 KB, JS 1.5 KB, two font files ~91 KB), 28 queries |
| Website, phone | ≤ 450 KB, no 3D | ~390 KB, no 3D library loaded |
| Website, desktop | 3D loaded only on capable devices, after first paint | 3D bundle ~145 KB gzipped, lazy |
| Server time per page | ≤ 200 ms with OPcache | ~25–180 ms in-app; locally +0.3 s PHP start-up because XAMPP has OPcache off |
Fonts are split by alphabet, so a page downloads only the scripts it shows.

## 9. Known hardware limits (repeat to customers)
Ordinary NTAG213/215 chips cannot report taps or prove presence or a purchase; temporary loyalty links reduce fraud but cannot prevent it. See REQUIREMENTS.md and the website's NFC technology page.
