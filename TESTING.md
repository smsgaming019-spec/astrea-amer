# TESTING.md

- Run: `php artisan test` (MySQL from XAMPP must be running).
- Tests use database `astrea_platform_test` (`phpunit.xml`, `.env.testing`). `pdo_sqlite` is not installed in XAMPP PHP, so SQLite is not used.
- Every test uses `RefreshDatabase`.

## Last run — 2026-12-17
**177 tests, all passed.**

| File | Covers |
|---|---|
| Auth/LoginTest | EN/AR login page + RTL, owner/staff/super admin role redirect, 2FA challenge (valid + wrong code), intended URL of another role ignored, wrong password, unknown email (same message), rate limit (429), remember-me cookie, logout, registration disabled |
| Auth/SuspendedAccountTest | suspended user blocked, status hidden on wrong password, suspended mid-session → logged out, suspended business blocks owner, business suspended mid-session logs staff out |
| Auth/SessionExpiryTest | guests redirected, invalidated session → login, session store discards sessions after lifetime, stale CSRF token → login with "session expired" |
| Auth/PasswordResetTest | link sent, unknown email neutral + no mail, reset with valid token, invalid token, weak password |
| Auth/InitialPasswordSetupTest | Super Admin command (no usable password, audited), duplicate/invalid email rejected, link works once, expired link, unknown token, tokens stored hashed |
| Auth/RoleAccessTest | owner/staff blocked from /admin, super admin blocked from /dashboard, 2FA required for super admin, super admin cannot disable 2FA, owner optional 2FA, security page needs password confirm, staff permissions, owner manages only own staff, only super admin creates/suspends businesses |
| Admin/AdminAccessTest | every admin route × every method: guest → login, owner 403, staff 403, Super Admin without 2FA → security page |
| Admin/AdminPagesTest | every admin screen renders in EN and AR (dir rtl/ltr) with data and empty states, nav counts, destructive actions carry confirm text |
| Admin/BusinessManagementTest | create (all features locked, slug lower-cased), reserved/duplicate/malformed slugs, validation, update with before/after audit, suspend (reason required, accounts blocked) / reactivate, archive keeps data, filters, 404 |
| Admin/AccountManagementTest | create owner (setup link once, no password, mail sent, audited), staff with ticked permissions only, role super_admin refused, duplicate email, edit permissions, business/role immutable, suspend kills sessions + rotates remember token, new setup link invalidates old, other Super Admins protected, filters |
| Admin/CatalogueTest | seeded bundles/features, bundle edit (core features excluded), names required, new features locked for existing businesses, feature edit, prices add/validate/end/history |
| Admin/ActivationAndSubscriptionTest | optional features locked by default, request notifies admin + duplicate refused, approve unlocks, end date = end of day in business timezone, double decision refused, reject needs reason, price of other bundle refused, price fills amount, validation, one open subscription per bundle, future start, 7-day/3-day warnings once each, grace then lock (data kept), zero grace, sweep command, renew, cancel, feature middleware 403 → 200, grace days default 3 and editable, base plan unlocks nothing, ended base plan suspends business after grace + renewal/new base plan reactivates, manual suspension never lifted automatically, bundle expiry never suspends, filters, tenant scope still fails closed |
| Admin/InvoiceTest | server-computed totals (client total ignored), at least one item, draft editable / issued frozen, sequential numbers, manual payment only when issued + validation, void needs reason, foreign subscription refused, overdue filter + overview |
| Admin/NotificationsActivitySearchTest | activation notification + mark read, mark all read, cannot read another user's notification, activity filters + bad date, audit log immutable, search businesses/people/invoices, short query hint, wildcard escaped |
| BrandingTest | official brand files served, SVGs contain no scripts/external links, sign-in and admin pages use the official logo + favicon, no placeholder left |
| RenewalOnlyAccessTest | plan-suspended owner signs in to renewal page only, every other page redirected (JSON 403), sign out works, renewal request once + Super Admin notified, approval reactivates business and dashboard, staff / manual suspension / suspended account stay blocked, active owner sent away, Arabic RTL |
| Dashboard/OwnerDashboardTest | every owner screen in EN + AR, onboarding progress, staff blocked from page/billing/profile/staff/requests without permission, Super Admin and guests kept out, profile cannot change address/timezone/currency, plan bar stages + hidden for staff without billing, bundle request once + owner notified of decision, foreign notifications untouchable, owner manages only own staff |
| Dashboard/PageEditorTest | draft saved but not public until published (audited), unreadable colours refused, links validated (javascript:/data: refused), ordered, empty rows skipped, max 12, hidden links not shown, images re-encoded to WebP + resized + private by random ID, SVG and fake images refused, restore copies into draft without going live, other business cannot restore versions, draft preview flagged |
| NfcQrTest | NFC tap 302 + no-store + no cookies + counted once (not again as direct), local date in business timezone, IP stored only as hash, printed card QR and stand-alone QR counted as QR, robots/WhatsApp preview/prefetch/empty agent not counted, destination change audited and used on next tap, bad/looping destinations refused, stock/lost/unknown cards neutral 404 and not counted, suspended business not counted, chip counter only moves forward, loyalty cards need unlocked feature, link clicks counted + draft links unreachable, owner sees/downloads only own cards and QR (PNG/SVG/EPS), owner cannot create or move cards, analytics by source + CSV + clamped dates, analytics never mix businesses + staff permission, admin screens EN/AR, batch (max 500, unique IDs), CSV export, assign/status/return to stock audited, QR create/download/deactivate, tracking paths reserved |
| PublicPageTest | public page sessionless (no cookies), EN/AR + RTL, unknown/unpublished/archived 404, suspended 503 neutral page, reserved paths unaffected, custom HTML only inside sandbox (CSP sandbox without same-origin, frame-ancestors), signed draft embed, Super Admin sets HTML + audited 30-minute preview with reason, owners blocked from admin page tools |
| Tenancy/TenantIsolationTest | scoped reads, fail-closed without tenant, platform mode, auto business_id, cannot write for other business, cannot write without tenant, cannot move row, bulk update scoped, HTTP 404 for other business (owner + staff), policy denies cross-business, staff needs billing permission, child rows (invoice items) isolated via parent |

## Honest limits
- Session expiry is tested at the session-store level (sessions older than `SESSION_LIFETIME` are discarded) and by invalidating the session; Laravel's test client cannot fully simulate a browser waiting 2 hours.
- Screens are tested for content and behaviour, not visual design.
