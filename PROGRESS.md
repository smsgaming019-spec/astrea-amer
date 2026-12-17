# PROGRESS.md

_Last updated: 2026-12-17_

## Current phase
Phase 3 — Business owner dashboard and public page: **complete, waiting for owner review.** Phase 4 not started (needs permission).

## Done — Phase 1 (approved)
- Environment: PHP 8.3.37, Composer 2.11.4, Node 24.16 / npm 11.13, Git 2.55, MariaDB 10.4.32 (XAMPP). Laravel 13.48.0 + Laravel Fortify 1.45.
- New DBs `astrea_platform` / `astrea_platform_test`, user `astrea_app` (password only in git-ignored `.env` / `.env.testing`). Previous ASTREA projects untouched.
- Auth (login, reset, remember me, rate limits, 2FA required for Super Admin), suspended accounts/businesses blocked mid-session, one-time setup links, `astrea:create-super-admin` command, tenant isolation (fail closed), append-only audit log, EN/AR with RTL, security headers.

## Done — Phase 2
All under `/admin`, Super Admin only, 2FA required, rate-limited (300/min). Every screen: title, one-line purpose, empty/error/success states, loading state on submit, confirm dialog before destructive actions, EN/AR + RTL.
- **Overview:** real counts only (active businesses, waiting requests, ending in 7 days, in grace), unpaid/overdue invoices, waiting requests, ending soon, recent activity.
- **Businesses:** list (search, status filter), create (reserved/duplicate address blocked, all bundles start locked), edit, suspend (reason required, signs owner and staff out), reactivate, archive (data kept). Detail page: bundles with lock status, accounts, subscriptions, invoices, requests, activity.
- **Accounts:** list (search, role, status), create owner/staff (no password; one-time setup link emailed and shown once), edit, staff permissions, suspend (reason, sessions killed, remember-me rotated), reactivate, new setup link (old one stops working). Super Admin accounts cannot be changed here.
- **Feature store:** 3 bundles + core feature, edit names/descriptions/contents, offer on/off. Features edited separately. Core features can never be put in a bundle. New features start locked for every business.
- **Prices:** add, end (history kept, never edited in place). No prices are seeded — owner sets them.
- **Activation requests:** list (status filter), detail, approve (records a subscription + unlocks), reject (reason). Double decisions refused (row lock).
- **Subscriptions:** list (status, ending in 7 days), record manually (dates in the business's timezone), renew, cancel (reason, locks bundle). One open subscription per business+bundle. Hourly `astrea:subscriptions:sweep`: scheduled → active → warning 7 days → warning 3 days → grace → expired + locked. Owner and Super Admins notified at each stage. Data never deleted.
- **Invoices:** draft (totals computed on server), edit draft, issue (`INV-YYYY-0001`, sequential, row-locked), confirm manual payment (method, reference, date), void (reason). No payment gateway.
- **Notifications:** list (all/unread), mark read, mark all read.
- **Activity log:** filter by action, business, date range; before/after shown; IPs only as protected fingerprints.
- **Global search:** businesses (name, address, phone), accounts (name, email), invoices (number). Wildcards escaped.
- Server-side feature gate middleware `feature:<key>` ready for Phase 3/5 routes.
- Design: Swiss grid, black/white + one red accent, self-hosted fonts (Inter, IBM Plex Sans Arabic), one motion idea (`.rise`), reduced-motion respected.

## Done — Branding (2026-12-17)
- Official ASTREA artwork from the owner's brand ZIP: logo (SVG + transparent PNG), emblem, favicon (ICO/SVG/PNG). Artwork unchanged; emblem SVGs only had unused glyph data removed.
- Shared components `<x-brand.logo>` and `<x-brand.head>` used on sign-in pages and the Super Admin dashboard. Temporary text logo removed.
- Logo is transparent with no box (owner request): shown directly on a black sign-in band and a black admin sidebar. Checked on desktop, phone width and Arabic.
- Loading animation: the logo breathes softly while a form is sending (only its wrapper; off when reduced motion is on).
- Favicon keeps the supplied dark square: a white transparent icon would be invisible in light browser tabs.
- **Renewal-only page:** owner of a business suspended because its base plan ended can sign in to `/renewal` only and send a renewal request; Super Admin approves it in Activation requests → business reactivated. Staff and manual suspensions stay blocked.
- Marketing website and owner dashboard will use the same component when built (Phase 3/6).

## Done — Phase 3
Owner dashboard at `/dashboard` (owner + staff; staff see only ticked permissions, enforced on the server). Black header with the ASTREA emblem, EN/AR + RTL, mobile first.
- **Home:** onboarding checklist (password, contact, logo, links, publish; 2FA optional) with progress bar and a Continue button that resumes at the next open step. Page status + public address. Latest notifications.
- **Plan bar (permanent):** every open plan/bundle with days left; 7-day and 3-day warnings and grace shown in red; first unpaid invoice. Shown to the owner and to staff with “billing” permission only.
- **Business details:** owner edits names, category, page language, phone, email, address. Page address, timezone and currency stay Super Admin only (address is printed on cards).
- **My page (editor):** title + intro in EN/AR, three colours with a readability check (WCAG contrast; unreadable combinations refused), logo + cover image upload, up to 12 links (8 types, EN/AR labels, hide/show, move up/down), live preview of the draft beside the editor. Everything saves to a **draft**; **Publish** creates a numbered version; earlier versions can be copied back into the draft (never straight to live).
- **Uploads:** JPG/PNG/WebP only, max 5 MB, real content checked, re-encoded to WebP (removes hidden data/scripts), resized, stored outside the public folder, served by random ID. SVG refused.
- **Public page** `DOMAIN/slug`: own small stylesheet, mobile first, owner colours, logo, cover, links, contact (tap to call/mail, address to the map link), EN/AR switch, no cookies, no session. Unknown/unpublished/archived → 404. Suspended → neutral “not available” page (503). One motion idea: links rise softly in turn (off with reduced motion).
- **Bundles:** every bundle with lock status, contents, price (from Super Admin prices), request activation (owner only, one open request), pending/declined state. The live demo is **not built yet** — the screen says so; demos come with each bundle in Phase 5.
- **Staff:** owner adds staff (setup link by email, shown once), ticks permissions, blocks/allows access, sends a new setup link. Only staff of their own business.
- **Plan & invoices:** subscriptions and issued invoices (read only). No online payment.
- **Notifications:** plan stages and request decisions in plain sentences, mark read / all read. New: owners are notified when the Super Admin approves or rejects a request.
- **Super Admin → Business → Page:** paste or upload ready-made HTML (500 KB max) into the draft, switch back to the builder, publish, and an **audited preview** (reason required, recorded in admin previews + activity log, link valid 30 minutes).
- **Custom HTML isolation:** always shown inside a sandboxed iframe with no same-origin rights (CSP `sandbox allow-scripts allow-popups…`, opaque origin): cannot read cookies, the dashboard or other businesses. Draft HTML only through a signed short-lived address. Optional separate sandbox domain via `ASTREA_SANDBOX_URL` for production.

## Verified
- **162 automated tests, all passing** (see TESTING.md).
- Browser check on the dev server (temporary test owner, locked again afterwards): checklist, editor save, links, confirm dialog, publish, public page at phone width in English and Arabic (RTL), no cookies on the public page, Arabic editor without sideways scroll.
- Every admin route checked: guest → login, owner/staff → 403, Super Admin without 2FA → security page.
- Browser smoke test on the real dev server: sign in + 2FA, overview, create business (reserved address error shown, then success), confirm dialog, Arabic RTL with Arabic bundle names. No server errors.
- `npm run build` succeeds.

## Not done / pending
- Phase 4–6.
- Phase 3 limits: bundle demos arrive with Phase 5; visit/tap analytics arrive with Phase 4. The theme library has one ASTREA base theme (owners change colours, not layouts).
- A locked test owner `smoke-owner@astrea.test` was added to the dev DB's “Smoke Test Café” (published test page). `migrate:fresh --seed` removes it.
- A temporary smoke-test Super Admin (`smoke-admin@astrea.test`, suspended, unknown password) and a test business "Smoke Test Café" remain in the **dev** DB `astrea_platform`. Resetting the dev DB (`php artisan migrate:fresh --seed`) removes them; it was not run automatically.
- Base plan expiry: business suspended automatically after grace; renewal reactivates it (manual suspensions untouched).
- Activity log shows action codes (e.g. `business.status_changed`), not translated sentences.

## Blocked
- Nothing.

## Notes
- Start MySQL from the XAMPP Control Panel before working.
- Emails (setup links, password reset) go to `storage/logs/laravel.log` locally.
- The scheduler must run in production (`php artisan schedule:run` every minute) for subscription warnings and locking.
