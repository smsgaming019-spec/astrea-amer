# PROGRESS.md

_Last updated: 2026-12-17_

## Current phase
Phase 1 — Foundation: **complete, waiting for owner review.** Phase 2 not started (needs permission).

## Done
- Environment: PHP 8.3.37, Composer 2.11.4, Node 24.16 / npm 11.13, Git 2.55, MariaDB 10.4.32 (XAMPP). Laravel 13.48.0 + Laravel Fortify 1.45 (official, free).
- Previous ASTREA projects located, not opened, not changed (see CLAUDE.md §2).
- New DBs `astrea_platform` / `astrea_platform_test`, dedicated user `astrea_app` (password only in git-ignored `.env` / `.env.testing`).
- Docs: CLAUDE.md, AGENTS.md, REQUIREMENTS.md, ROADMAP.md, README.md, DATABASE.md (approved), TESTING.md, DEPLOYMENT.md, PROGRESS.md.
- Phase 1 migrations (accounts, businesses, permissions, catalogue, billing, audit, settings, system). Seeders: staff permissions, real bundle catalogue (no prices, no users).
- Auth: login, logout, remember me, password reset, rate limiting (5/min per email+IP, 20/min per IP, 30/min on auth pages), suspended accounts and suspended businesses blocked (also mid-session), role-based redirect, one-time initial password links (hashed, single use, expiring), 2FA via free authenticator app — required for Super Admin (cannot be turned off), optional for others. Expired session/CSRF → back to sign in with message.
- Super Admin created only via `php artisan astrea:create-super-admin` (no credentials in code).
- Tenant isolation: `BelongsToBusiness` global scope (fail closed when no tenant), write guards (cannot create for / move to another business), policies as second layer, tenant set before route-model binding.
- Audit log (append-only): login, failed login, logout, blocked suspended login, forced logout, password reset, initial password set, 2FA on/off, Super Admin creation.
- Arabic/English with RTL on all Phase 1 screens. Security headers. Built-in public storage route disabled.

## Verified
- 55 automated tests, 184 assertions, all passing (see TESTING.md).
- Real server smoke test: login page 200, Arabic switch → RTL, guest redirect to login, security headers present.

## Not done / pending
- Phase 2–6.
- Screens are plain functional pages; real design system starts in Phase 2/3.
- No Super Admin account created yet on the real DB (owner runs the command).

## Blocked
- Official logo files not supplied (text placeholder clearly marked on every screen).

## Notes
- Start MySQL from the XAMPP Control Panel before working.
- Password reset emails go to `storage/logs/laravel.log` locally (`MAIL_MAILER=log`).
- Fortify passkeys, public registration and profile-update routes were disabled (not requested).
