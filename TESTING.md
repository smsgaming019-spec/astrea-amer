# TESTING.md

- Framework: PHPUnit via `php artisan test`.
- Tests run against MySQL database `astrea_platform_test` (configured in `phpunit.xml` and `.env.testing`). `pdo_sqlite` is not installed in XAMPP PHP, so SQLite is not used.
- MySQL (XAMPP) must be running.
- Each test uses `RefreshDatabase`.

## Required coverage (Phase 1)
Successful login, wrong credentials, expired session, suspended account, password reset, unauthorized access, role restrictions, tenant isolation.

## Status
No project tests written yet. Results will be recorded here honestly after each run.
