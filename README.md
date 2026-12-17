# ASTREA

Multi-tenant SaaS connecting physical businesses to a branded digital page via NFC cards and QR codes.

Rules: [CLAUDE.md](CLAUDE.md) · Spec: [REQUIREMENTS.md](REQUIREMENTS.md) · Plan: [ROADMAP.md](ROADMAP.md) · Status: [PROGRESS.md](PROGRESS.md)

## Stack
Laravel 13.48 · PHP 8.3 · MariaDB 10.4 (XAMPP) · Blade + Livewire + Alpine + Tailwind · Vite · Node 24

## Local setup (Windows + XAMPP)
1. Start MySQL in the XAMPP Control Panel.
2. `composer install` and `npm install`
3. Copy `.env.example` to `.env`, set `DB_*` (database `astrea_platform`, user `astrea_app`), run `php artisan key:generate`.
4. `php artisan migrate --seed` (seeds permissions and bundle catalogue only; no users)
5. Create the Super Admin: `php artisan astrea:create-super-admin` → open the printed one-time link, set the password, sign in, turn on two-step verification.
6. `php artisan serve` → http://localhost:8000
7. Backups: set `ASTREA_MYSQLDUMP_PATH` / `ASTREA_MYSQL_PATH` (XAMPP: `C:/xampp/mysql/bin/mysqldump.exe`, `mysql.exe`). `php artisan astrea:backup database|files`, restore with `php artisan astrea:backup:restore <n>`. Launch steps: DEPLOYMENT.md.

Tests: see [TESTING.md](TESTING.md). Deployment: see [DEPLOYMENT.md](DEPLOYMENT.md) (not deployed; needs owner approval).
