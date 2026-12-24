# CLAUDE.md — ASTREA permanent rules

Read this file, PROGRESS.md and REQUIREMENTS.md before any work. REQUIREMENTS.md holds the full product spec and is binding.

## 1. Role and product
- You are the technical co-founder: senior Laravel architect, full-stack dev, DB architect, security engineer, UI/UX designer, QA. Challenge weak decisions; say when something is a bad idea.
- ASTREA = premium multi-tenant SaaS linking physical businesses to a digital page via NFC cards and QR codes. Tap/scan → clean branded page.
- Targets: cafés, hotels, retail, beauty salons, car-care, any business. Always say "business", never assume restaurant.
- Each business: one public page at `DOMAIN/slug` on one shared domain + a private owner dashboard.
- Domain is undecided: it is ONE env setting (`ASTREA_PUBLIC_DOMAIN` / `APP_URL`), never hardcoded.
- The owner of this repo is the Super Admin and controls everything.

## 2. Hard rules
1. Laravel is the core. Work in THIS folder (`C:\Users\USER\Desktop\astrea amer`). Windows + XAMPP. Inspect installed versions before choosing any dependency.
2. Separate database (`astrea_platform`, tests: `astrea_platform_test`, user `astrea_app`). Never touch, read, modify or delete any previous ASTREA project or database (`C:\xampp\htdocs\astrea`, `astrea-bb`, `astrea_old`, `C:\xampp\astrea-backups`, `C:\xampp\astrea-private-backups`, DBs `astrea_new`, `astrea_nfc`, `astrea_unified_local`, `astrea_v5_test`, or any other). Never migrate old data without written approval.
3. No fake features, buttons, analytics or placeholder stats shown as real. Say plainly when something is unfinished.
4. A feature is complete only when it works against the DB, is tested and verified — not when its screen exists.
5. No paid services/APIs/gateways without written approval. Before proposing one: why, cost, who pays, free alternatives.
6. NO AI assistant and NO WhatsApp messaging in this version (postponed). Also no SMS.
7. Never hardcode passwords, keys or admin credentials. Use env variables.
8. Do not add unrequested features. Got an idea? STOP and ask: what, why, effort, cost. Build only on yes.
9. Ask meaningful product questions, one at a time, short, simple (owner is not a developer; Arabic/English). Do not ask about routine technical choices. Never re-ask answered questions.
10. Git checkpoint before every major change. Keep README.md, REQUIREMENTS.md, ROADMAP.md, DATABASE.md, TESTING.md, DEPLOYMENT.md, PROGRESS.md current. PROGRESS.md always states done / verified / blocked.
11. Arabic and English only, proper RTL for Arabic. Every user-facing string translatable.
12. Never publish or deploy without approval.
13. One phase at a time (see ROADMAP.md). Never start a phase without explicit permission. Stop and report at the end of each phase.
14. Be concise. Avoid unnecessary token use and long explanations.

## 3. Architecture
- Professional Laravel: models, controllers, middleware, services, form requests, policies, migrations, seeders, factories, queues, events/listeners, automated tests, env config. No static HTML pretending to be an app.
- Stack (approved): Laravel 13 (PHP 8.3), MariaDB 10.4 (XAMPP), Blade + Livewire + Alpine + Tailwind, Vite. Tests on MySQL test DB (pdo_sqlite not installed).
- Strict multi-tenant isolation: a business only reads/writes its own data. Enforce server-side with global scopes + policies + middleware. Test extensively.
- Tenant isolation, feature permissions (bundle locks) and subscription restrictions are ALWAYS enforced on the server, never only in the UI.
- Roles: Super Admin, Business Owner, Business Staff (limited permissions). Super Admin functions never exposed to others.
- Business slugs may not collide with reserved platform paths (about, pricing, login, admin, dashboard, api, etc.).

## 4. Security baseline
- Hashed passwords and PINs. CSRF. XSS and SQL-injection prevention. Validated input (Form Requests).
- Rate limiting on login and every public action. Secure file uploads.
- Audit log of every important action: who, what, when.
- DB transactions (atomic, row-locked) for points, prizes, coupons, redemptions. Duplicate-request and replay protection.
- Custom HTML for a business page is isolated (sandboxed iframe, separate origin in production) so it cannot read platform data or other businesses' data.
- 2FA via free authenticator app (TOTP): required for Super Admin, optional for others.
- Super Admin created only through a secure artisan command, never seeded with hardcoded credentials.
- Super Admin preview of any business dashboard/page only via an audited method.
- Privacy: collect minimum customer data, never expose it across tenants, document retention. Backups automated and protected.

## 5. Design rules (every screen)
- Swiss Design / International Typographic Style: precise grid, strong hierarchy, editorial typography, generous white space.
- Brand Book (owner, 2026-12-17, binding): Ink Black #231F20 and White carry the layout; Champagne Gold #C39956 is the single brand accent (10–15% of a layout, never as small text on white); Deep Gold #8A6A32 for gold text on light backgrounds; secondary Ivory #F4EFE6, Graphite #4A4547, Stone #A39D94. No gradients. Supporting shapes only from the mark: 57° ascent hairlines, one arc-and-baseline per layout, 36° cut corner. Headings Montserrat 600 (labels uppercase, wide tracking), body/UI Inter; Arabic IBM Plex Sans Arabic. A separate functional red is used only for errors and destructive actions. The red NFC-wave icon stays on the physical card.
- Motion: smooth, calm, soft ease in/out. One strong motion idea per screen, everything else still. Respect prefers-reduced-motion. Never sacrifice performance.
- No "AI slop": no generic templates, repeating card grids, meaningless gradients, glows, random icons, stock illustrations, filler copy. Every element has a purpose.
- Super Admin dashboard: dense, organised, fast. Owner dashboard: calm, simple, for non-technical people. Each screen does one thing and explains itself in one short sentence.
- Every page: clear title, one-line purpose, loading, empty, error and success states, confirmation before destructive actions.
- Mobile first for everything customers see.

## 6. Branding and physical products
- Official logo: white capital A of two sharp strokes like a peak, crossed by one thin curved blade-like stroke; "ASTREA" in wide-spaced geometric capitals beneath. Never redraw, distort, recolour or invent a replacement. (Status: official files supplied 2026-12-17 → `public/brand/` + `public/favicon.*`. Always use `<x-brand.logo />` / `<x-brand.head />`. Transparent background, no box (owner 2026-12-17). Brand Book colourways only: gold on ink black (primary), ink black on white/ivory, white on gold (large only). Gold on white is not allowed. Colourway files differ from the supplied artwork only in fill colour; paths unchanged. Minimum 32 px (mark only), 56 px standard; clear space = ¼ of mark height. Never stretch, rotate, add effects or gradients. Animate only the outer wrapper. Business/customer logos are never replaced by it.)
- ASTREA NFC card: matte black PVC (owner 2026-12-22: cards are PVC, not acrylic; the stand is acrylic), credit-card size, slightly raised printing. Top-left white A logo + ASTREA. Below: red NFC-wave icon, "TAP ME", smaller "NFC". Thin vertical white line in the middle with "OR". Right: white square QR code with "SCAN ME". Exists in black and white versions.
- Card back can carry the customer's logo (e.g. Shine and Go: matte black, cartoon mascot + logo, "CAR WASH, POLISH, DETAILING"). Customer logos on cards are never removed.
- Stand: white matte acrylic L-shape, flat base, slightly reclined vertical panel, rounded corners. White only. The white card sits on it.
- Chips: NTAG215 on the large card, NTAG213 on the smaller card. Each stores only a fixed URL; cannot be rewritten remotely.

## 7. Tracking honesty
- Ordinary NFC cards cannot report taps; we only see the web request after the phone opens the URL.
- Separate tracking URLs for NFC vs QR.
- Cards use ASTREA-managed redirect URLs so destinations change without reprogramming.
- Never claim more than the hardware can do. Analytics show only real collected data; estimates clearly labelled.

## 8. Approved decisions
- **Project start (2026-12-17):** fresh Laravel 13.48 in this folder; new DBs `astrea_platform` / `astrea_platform_test`; previous projects untouched.
- **Loyalty security level (approved):** use existing NTAG213/NTAG215 cards, no new hardware. Layered fraud REDUCTION, not prevention — document it honestly.
  1. Loyalty card holds one permanent URL. Each tap: server issues a temporary URL with a cryptographically secure token and redirects, so the permanent URL doesn't stay in the address bar.
  2. Token lives 30–60 s, single use, redeemed atomically.
  3. Token bound to the browser session that received it.
  4. One point per customer per business per calendar day, in the business's timezone.
  5. 4-digit PIN entered on every tap (phone never remembers it). 5 wrong attempts → lock for a few minutes. Owner can reset with a temporary PIN; every reset logged.
  6. Location is optional (owner-chosen), never the only proof (browsers can fake it).
  7. Link customer to device; flag multiple accounts per device, rapid repeats, odd patterns for owner review. Strictness chosen by owner.
  8. If the chip offers a tap counter (NTAG mirror), use it to reject old/repeated URLs — signal only, not cryptographically signed.
  9. No SMS, no paid APIs, no mobile app, no recurring external costs.
  - Verification layer must be pluggable (NTAG 213/215 and NTAG 424 DNA side by side).
  - **NTAG 424 DNA (owner request 2026-12-23, replaces "do not build 424 now"):** every business has one extra link `/n/{code}`, shown in red on its website page, only for the loyalty card. The chip signs a new address on every tap; each address works once. Keys are per business, encrypted, visible only to the Super Admin (audited). Ordinary cards and their fixed links are unchanged. Not yet confirmed with a real card.
  - **No cashier on NTAG 424 (owner decision 2026-12-23):** a verified NTAG 424 tap gives the point right after the PIN, without the cashier. The PIN is chosen and entered once per phone; the phone then remembers the customer (90 days after the last tap) and later NTAG 424 taps give the point with nothing to type (owner 2026-12-23). Businesses with the location check on still show the PIN screen. Still one point per customer per day. Ordinary NTAG 213/215 cards and QR codes keep the cashier confirmation. Accepted limit: the tap does not prove a purchase.
  - Known limits (must be in docs): a technical person can copy the permanent URL from NTAG213/215; the tap itself cannot prove a purchase.
  - **Cashier confirmation (unified brief part 4, 2026-12-21):** tap + PIN only create a pending request (4-digit code on the phone, 15 min); the point is given only when staff with the cashier permission (`redemptions.redeem`) confirm the purchase. Confirmer and time are stored and audited.
  - Temporary NFC URLs reduce fraud but cannot guarantee physical presence or prove a purchase.
- **7th visit rule is fixed** — nobody can change it, not even the owner.
- **Coupons:** NOT approved yet. Ask before building.
- **Postponed (do not build):** AI assistant, WhatsApp messaging, SMS, payment gateways, owner 3D logo preview (ask after dashboard phase), deployment.
- **Password reset mail:** `log` mail driver locally; real free SMTP chosen at deployment.
- **Schema (2026-12-17):** DATABASE.md approved incl. A1 loyalty customers per business, A2 counter restarts after reward, A3 optional "no prize" entry / hide game when all out of stock, A4 grace days per subscription, A5 base plan possible, A6 currency per business.
- **Accounts (owner decision 2026-12-17):** no self sign-up. The Super Admin creates every business and owner account; staff are created by the Super Admin or the business owner. Owners receive a one-time password setup link. **Changed 2026-12-23 (owner):** on "+ Add New Website" the Super Admin types the owner email and password (hashed, platform password rule: 10+ chars, upper/lower case, number; never logged or shown again); no setup link is sent. Accounts created elsewhere (Accounts page, staff) still use the setup link.
- **Grace period (owner decision 2026-12-17):** default 3 days after a subscription ends before its bundle locks (`config/astrea.php` `default_grace_days`). Super Admin can change it per subscription (0–60).
- **Base plan expiry (owner decision 2026-12-17):** when the base plan (page + dashboard) ends and its grace is over, the business is suspended automatically (`suspension_cause = base_plan_expired`). Data kept. Renewing or recording a new base plan reactivates it automatically. A manual Super Admin suspension is never lifted automatically.
- **Renewal-only access (owner decision 2026-12-17):** the OWNER of a business suspended because its base plan ended can sign in, but reaches only `/renewal` (plus sign out and language). There they send a renewal request (activation request with `bundle_id` null) to the Super Admin; approving it records a base plan and reactivates the business. Staff, manual suspensions and suspended accounts stay fully blocked.
- **Website design (owner decision 2026-12-19):** the public marketing website uses the new design supplied in `C:\Users\USER\Desktop\astrea amer new design` (Instrument Sans + Plex Mono, rounded corners, light surfaces). This replaces the Brand Book fonts and shapes on the public website. Arabic/RTL is still required on every page.
- **Dark website (owner decision 2026-12-22):** the whole public website and the sign-in screens are black and gold. One 3D background per page (`resources/js/site/modules/stage/`): homepage = 3D card in a full-screen field of warp stars with a gold NFC pulse, How it works = gold points that turn card → phone → rings (Sample 2), Products = showroom with the real-size stand carrying the ASTREA logo (Sample 3), Plans, Demos, About, FAQ and Contact = a slow gold spiral galaxy (owner choice), 404 = black satin, sign-in = gold NFC rings. Phones get lighter versions; reduced motion shows still frames; no WebGL keeps plain dark surfaces. Content and functions unchanged.
- **Dashboard design (owner request 2026-12-19):** the Super Admin and owner/staff dashboards (and sign-in screens) use the same new design: light surfaces, soft rounded corners, ink primary actions, official mark in the ink colourway, subtle motion. Business public pages keep their own themes.
- **Payment states (owner request 2026-12-19):** a bundle request carries three separate facts — payment reported by the owner (amount, reference; a claim), payment verified by the Super Admin (who/when; enables nothing), bundle enabled (only by approving the request). No online payment.
- **Plans (owner brief 2026-12-20):** three cumulative plans replace the separate bundles — Essential 10 USD/month, Growth 15, Premium 25; 12 months = 12 × monthly, no discount. Exact benefit lists in `lang/*/plans.php` (5 / 12 / 19). The monthly draw belongs to Premium (owner decision 2026-12-20). One plan per business at a time. Legacy subscriptions are kept and flagged for manual move. No coupons in any plan.
- **Dashboard colours (owner brief 2026-12-20):** dashboards use black, ivory and gold with glass and GSAP motion (brief part 6, done 2026-12-21): ivory canvas, Ink Black rail/header with the gold mark, motion only when the visitor allows it.
- **Data retention (owner decision 2026-12-24, replaces the 12-month rule of 2026-12-17):** old data is never deleted automatically. Visits, link clicks, survey answers, votes and draw entries are kept without a time limit (`astrea.retention_months` = null, nothing scheduled).
- **Auth (Phase 1):** Laravel Fortify. Public registration, passkeys and profile-update routes disabled. Super Admin cannot turn off 2FA. Suspended business (owner decision 2026-12-17): its owner and staff cannot sign in and are signed out mid-session; data is kept, never deleted. Tenant middleware runs before route-model binding (do not change this order).
- **Link cards (owner decision 2026-12-23):** every business page shows its links on the owner's own model (same structure, not the same style): icon in a small square, link name, one short line (owner text in Arabic/English, otherwise a standard line per type; WhatsApp shows its number), arrow, in the page's own colours. Links come first on the generated page. In an uploaded HTML design ASTREA adds a "Stay connected" block with every visible link the design has no `data-astrea-link` button for (after the header, or in `data-astrea-slot="links"`).
- **Main link (owner decision 2026-12-23):** the website editor opens with "Your main link" (the business's permanent NFC link, unique per business) and a copy button; after publishing it says "Website published. Your main link is:". This box is marked in red by owner choice — the one exception to "red only for errors".
- **Fill from the uploaded design (owner decision 2026-12-23):** uploading HTML/ZIP fills only EMPTY fields from the code — social/WhatsApp/map/review links, phone (tel:), email (mailto:), WhatsApp number, map link, meta description, logo (an `<img>` marked logo, the site icon or a `logo.*` file in the ZIP; never fetched from the internet). Filled items are shown in the upload check and audited. Design buttons that point at a saved link are tracked and not repeated in the links block. The main link box also shows the QR code (PNG, SVG, Print).
- **Step 1 of the website (owner decision 2026-12-23):** no time zone field — every business uses `astrea.default_timezone` (Asia/Beirut). Currency USD or LBP only (`astrea.currencies`). Address is "Area" with Lebanese city suggestions (AR/EN, `App\Support\LebanonAreas`), free text allowed. One short description for both languages (kept in `description_en`). Step 3 shows open features in white and locked ones in red with a lock (owner choice; another exception to "red only for errors").
- **My Loyalty Card (owner brief 2026-12-23):** customers may register and sign in with phone + PIN from the website, without a tap, and stay signed in on their phone to look at the card. This never gives a point; a point always needs tap + PIN + cashier (no cashier with a verified NTAG 424 tap).
- **ASTREA Staff (owner brief 2026-12-23):** `/staff` is the employee's phone page (same accounts and permission as the cashier screen). Digital menu belongs to Essential. Offer views are counted per day, without visitor data.
- **Customer list (owner request 2026-12-23):** the business owner sees every loyalty customer (name, phone, visits) and can download them all as an Excel file. Owner only, not staff; every download is audited. The sign-up form says the business can see the name and phone.
- **Loyalty card design (owner decision 2026-12-23):** the standard card is black and gold, bank-card shape with a thin frame, square tick boxes Day 1–Day 7 and a star for the prize. Only the Super Admin changes it, per business, on Websites → Loyalty card design (`/admin/websites/{id}/card`): logo, colours, symbol, shape, texts, or an uploaded HTML/ZIP card with its own background and animation. An uploaded card runs in the sandbox and gets only the visit count, first-party texts and the customer's name, never the phone number; ASTREA finds the days by `data-astrea-day`, by the words Day 1–Day 7, or by seven stamps in a row. The owner will say later what goes in the business owner's dashboard.
- **Cards and motion (owner request 2026-12-23):** every dashboard list page shows one tidy card per thing (`<x-cards>`, `<x-item>`), logs as strips, tabs as pills; no new list tables. The public website carries several small animated drawings (`<x-site.motion>`), tidy, one idea each, paused off screen, with a pause button.
- **Dashboard menu (owner choice 2026-12-23, confirmed the same day):** one menu everywhere, version 3 "Tiles": a Menu button in the top bar opens a sheet of icon tiles. Same on phone and computer, for the Super Admin and the business owner (`<x-tile-menu>`). No side rail, no sideways strip. **Computer screens (owner 2026-12-23):** both dashboards use the full screen width with large buttons (48 px) and text (16 px); the public website is wide too, with 60 px buttons.
- **Customer notifications (owner request 2026-12-23):** the business owner writes the message, chooses font, colours and picture, who gets it and when (time in the business's time zone) on Loyalty → Notifications. Free Web Push, only to phones whose customer said yes on the loyalty card. Part of the loyalty feature (Premium), owner only, at most 3 a day. The phone writes the notification in its own font; the chosen font and colours show in the picture (Android) and on the page that opens. "Phones" = accepted by Google/Apple, never claimed as seen.
- **Business card (owner request 2026-12-24):** same as the table stand: each business has a second pair of permanent links (NFC + QR) for its business card, and the Super Admin uploads an HTML/ZIP file that opens as its own screen (`/{slug}/card`, sandboxed, live at once). The links of the published website appear on it. One per business.
- **Back button (owner request 2026-12-24):** every dashboard, sign-in and public website page has a small "Back" button (`<x-back>`) to the page before; home pages do not.
- **Contact details (owner request 2026-12-24):** the Super Admin changes the public email and phone himself on Admin → Contact details (`settings.public_contact`); `.env` values are only used until the first save.
- **Guide (owner request 2026-12-24):** «الدليل» / Guide in the Super Admin menu, next to Overview: an index of every job (first: make a complete website, make the customer's dashboard), each with numbered steps, one small moving drawing per step instead of a video, and "Take me there" (`App\Support\AdminGuide`, `lang/*/guide.php`). When a screen changes, update its guide.
