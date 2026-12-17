# DEPLOYMENT.md

**Not deployed. Nothing is deployed or published without the owner's written approval.**

## Known requirements (to be completed in Phase 6)
- Domain: undecided. Set via `APP_URL` and `ASTREA_PUBLIC_DOMAIN` only.
- A separate origin (subdomain) for sandboxed custom business HTML.
- HTTPS required (NFC/QR links, secure cookies).
- Real mail transport for password reset (free SMTP option to be chosen with owner; locally `MAIL_MAILER=log`).
- Queue worker and scheduler (`php artisan schedule:run` every minute) for expiry warnings and backups.
- Automated, protected backups with retention.
- Production env: `APP_ENV=production`, `APP_DEBUG=false`, strong unique DB credentials, no default root user.
