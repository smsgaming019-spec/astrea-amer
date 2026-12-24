# PROGRESS.md

_Last updated: 2026-12-24_

## Current phase
**Unified brief, all 6 parts done and verified — waiting for the owner's review.** Online at https://astrea-x.com (Hostinger) since 2026-12-24.

Brief parts: 1 Plans ✔ · 2 Website editor + automatic NFC/QR ✔ · 3 Growth tools ✔ · 4 Premium loyalty (cashier-confirmed) ✔ · 5 Super Admin Overview, Websites list, NFC/QR controls ✔ · 6 Black/ivory/gold design, GSAP, plan illustrations ✔.

## Done — Dashboard walk-through, website editor (owner 2026-12-23)
- Night design (black, gold dots, glass cards, floating top bar) on every Super Admin and owner page, the website editor and Add New Website.
- Link cards on every business page; "Stay connected" block in uploaded designs; design buttons pointing at saved links are tracked.
- "Your main link" box (NFC link, copy, test) with QR (PNG, SVG, print). Uploading HTML/ZIP fills empty fields (links, phone, email, WhatsApp, map, description, logo), audited.
- Step 1: no time zone (Asia/Beirut), USD/LBP only, Area with Lebanese city suggestions, one short description, owner email + password set by the Super Admin (no setup link).
- Step 3: open features white, locked red with a lock.
- Verified: full test suite, browser pane (phone width, EN). Not verified: desktop width of every page, Arabic of the new Step 1 fields in the browser, real phones.
- Next (owner, for the next session): go plan by plan and link every feature to the website end to end, starting with the loyalty card (own NFC card, live notice to staff, 7th-visit celebration and game choice).

## Done — Privacy policy and terms of use (owner request 2026-12-22)
- Two new public pages, Arabic and English: `/privacy` and `/terms` (one view, `site/legal.blade.php`; text in the `legal` block of `lang/*/web.php`). Linked in every page footer and under the sign-in card. Galaxy background like the other pages.
- Text written from what ASTREA really stores (hashed IP and device codes, loyalty name/phone/hashed PIN, optional location, 12-month retention, no cookies on the marketing site, one session cookie on sign-in and loyalty). Company: ASTREA, Lebanon; Lebanese Law No. 81/2018 named.
- Privacy email from `ASTREA_PRIVACY_EMAIL` (falls back to `ASTREA_CONTACT_EMAIL`); set in the local `.env` only.
- Verified: tests in `SiteTest`; desktop and phone, EN and AR in the browser pane.
- Not verified: legal review. The text is a careful draft, not legal advice; a Lebanese lawyer should review it before publishing.

## Done — Dark public website with 3D backgrounds (owner request 2026-12-22)
- Every public page and the sign-in screens are black and gold. One 3D background per page (`resources/js/site/modules/stage/`): homepage = the 3D card in a full-screen field of stars streaming toward the viewer (owner chose "warp" from six options), with a gold NFC pulse; How it works = gold points that turn card → phone → rings; Products = showroom with the white acrylic stand at real size (panel 10 × 14 cm, base 10 × 4.5 cm, leaning back 9°) carrying the ASTREA logo in the middle of its panel; Plans, Demos, About, FAQ and Contact = a slow gold spiral galaxy (owner choice), 404 = black satin; sign-in screens = gold NFC rings of points that pulse outward (owner chose it from five options). Card text says PVC (the stand stays acrylic).
- Phones get lighter scenes; reduced motion draws still frames; no WebGL keeps plain dark surfaces; the scene pauses when the tab is hidden, runs at half rate below the first screen, and lowers its resolution on slow devices.
- Verified: desktop 1440 and phone 375 in English and Arabic (RTL), no sideways scroll; frame rate measured in the browser pane (products, how it works, satin pages 60 fps; homepage (warp stars) 60 fps desktop and phone); menu, product picker, demos, contact and sign-in (password eye, CSRF) checked; full test suite and `npm run build` pass.
- Not verified: real phones, Safari, reduced-motion in a real browser (checked in code only).
- Removed: old hero tiles (`wave.js`), gold silk (`silk.js`) and their styles; the design samples. Backup refs: `refs/checkpoints/before-dark-website`, `refs/checkpoints/dark-website-progress`.

## Done — Black, ivory and gold dashboards with motion (unified brief part 6)
- Both dashboards sit on Brand Book Ivory (#F4EFE6). The Super Admin rail and the owner header are Ink Black with the official mark in gold (the Brand Book primary colourway; never gold on white). White glass cards, light glass top bar, a soft gold edge on hover and keyboard focus. Premium wears the plan sheet's warm gold; the business's own plan is marked in ink, so the two never look alike.
- One line-icon set (`<x-icon>`) for both navigations.
- GSAP (already installed) in `resources/js/motion.js`, loaded only when the visitor allows motion: cards reveal in sequence (12 px rise, 70 ms apart) when they come into view, `<details>` panels open and close smoothly, and the lock turns into a check only after the server confirms an approval. No blocking intro, no looping effects, controls stay usable; reduced motion shows everything at once.
- Plan illustrations (`<x-plan-illustration>`, text alternative in EN/AR): Essential — a phone comes near the NFC stand and the menu opens; Growth — the Happy Hour countdown starts and an offer slides in; Premium — the seventh point fills gold and the reward wheel turns. They play once when visible, pause off-screen and replay on hover/focus.
- The new widget already animates into the live preview (part 2).
- Fixed on the way: arrows now point the right way in Arabic; Arabic benefit counts use the right plural (5 ميزات, 12 ميزة).
- Tests: `DesignMotionTest` (3); `BrandingTest` now expects the gold mark on the ink rail; `OverviewTest` no longer depends on a currency tie.
- Browser check: Super Admin Overview desktop; owner Plans desktop and 375 px phone in Arabic (no sideways scroll, illustrations, numbers left-to-right). Reduced motion was checked in code only (the browser pane cannot emulate it).
- Not done: the public website and sign-in screens keep their own design (the brief covers the dashboards).
## Done — Super Admin Overview + owner home (unified brief part 5)
- **Overview rebuilt in the brief's order** (`App\Services\Admin\OverviewService`, `Admin\HomeController`): 1 key numbers (businesses with active/inactive, published websites, money collected this month and this year from paid invoices per currency, active plans, NFC taps · QR scans); 2 action required (pending requests, plans ending in 7 days, expired in the last 30 days, overdue invoices, unread notifications, plus grace, suspended and legacy lists when not empty); 3 trends with period buttons (30 / 90 days, 12 months, this year) or custom dates — revenue, new businesses, NFC vs QR (ink vs champagne gold, legend + table view) and businesses per plan, each with % change against the previous period of the same length (no percentage when there is nothing to compare); 4 business table (logo, name, owner email, plan, payment state, end date and days left, Open / Website / Plan actions; search by name, address or owner email; status and plan filters; 10 per page); 5 recent activity tabs (new businesses, payments & renewals, plan changes, website publications, admin activity).
- Every number links to its filtered list; plan bars filter the business table. Real records only; demo businesses are left out everywhere; money in different currencies is never added together (charts use the main currency, others listed beside). Bars rise once on load only when the visitor allows motion (GSAP is part 6).
- **Owner home**: “Your plan” card first (plan, renewal or grace date, prominent Edit website button for people with website rights, links to My website, Plans & Features and Your requests). On phones it comes before the setup steps.
- **Websites list and NFC/QR controls** were built in part 2 (not rebuilt; their existing tests pass in this run): search, “+ Add new website”, draft/live, last update, edit / preview / open live; Copy NFC link, QR preview, PNG/SVG download, Test destination, separate NFC and QR counts; links stay the same after design, address or destination changes.
- Only the Super Admin can open the Overview (owners and staff get 403); assigning owners, approving paid access and changing prices stay Super Admin only.
- Tests: `OverviewTest` (8); `AdminPagesTest` and `DashboardRedesignTest` updated for the new layout.
- Note: “Smoke Test Café” has only legacy bundles, so its owner home honestly shows “No plan yet” until it is moved to a plan.
## Done — Premium loyalty, cashier-confirmed (unified brief part 4)
- **15 Cashier confirmation**: tap + PIN (all earlier protections kept: temporary single-use token, session binding, PIN lock, location, device signals) now create a *pending purchase* with a 4-digit code on the customer's phone, valid 15 minutes. The point is added only when staff confirm it on **Loyalty → Cashier**. One transaction with the request and customer rows locked plus the unique (customer, local day) key: two cashiers pressing at once, or two requests the same day, still give one point. Rejected and expired requests give nothing. A new tap while one is waiting reuses it (same code).
- **18 Cashier screen** (permission `redemptions.redeem`, now named “Cashier: confirm purchases and hand over prizes”): waiting purchases (code, name, last 3 phone digits, points so far, review signals; refreshes itself every 6 s) with Confirm purchase / Not a purchase; Check a customer by phone (points “n of 7”, prize waiting, last points with who confirmed each); Hand over a prize (existing single-use code, staff and time recorded). Confirm/reject are audited with the staff member.
- **13 / 14 / 16 / 17** were already built and are kept: card + phone/PIN sign-in, one game credit per 7 points (unique per cycle), wheel or scratch once, prizes with chances (must total 100%) and stock enforced on the server.
- Customer screen: “Show this code to the cashier” waiting view that moves on by itself; progress now says points (“5 of 7 points”); a “Your points” history list. While a request waits, the customer stays signed in until it expires.
- Demo businesses never give a real point (`confirm` refuses). The public loyalty demo and its self-playing tour now include the cashier step; website copy updated (EN/AR).
- Migration `2026_12_28_100000_cashier_confirmed_loyalty` (reversible; backup #8 first): `loyalty_claims`, `loyalty_visits.loyalty_claim_id` + `confirmed_by`. Existing points kept (shown as “before cashier confirmation”).
- Tests: `CashierLoyaltyTest` (7) + `LoyaltyTest` updated to include the cashier step. Full suite green (see TESTING.md).
- Not redone: the recorded WebM tour videos still show the older flow without the cashier step.

## Done — Growth tools (unified brief part 3)
- **06 Happy Hour**: an event can repeat every week on chosen days between two times (business time zone; a window past midnight belongs to the day it starts), always inside its start/end dates. The page shows it only inside today's window and the countdown runs to the end of that window. The events list shows Live now / Scheduled with the next start.
- **07 Holiday / special-event campaigns**: already built (campaigns start and stop by date; pause / resume / cancel).
- **08 Offer slider**: each offer can link to its menu item ("See on the menu"); the link goes through a counted redirect `/o/{offer}` that only works while the offer is live.
- **09 Offers dashboard**: clear states Draft / Scheduled / Live / Paused / Ended / In a campaign; Publish, Pause, Resume buttons; move up / down to reorder the slider; preview card on the offer form with a link to the website preview. All actions audited.
- **10 Customer polls** (new): Marketing → Polls. One question, 2–6 answers (EN/AR), optional automatic close time. One poll open at a time (opening one closes the other). Public vote page `/poll/{slug}`: one vote per phone (device fingerprint, DB unique key), honeypot, rate-limited; customers see a thank-you, never totals. Results (counts + %) are private to the business. Number of answers is locked once people have voted. New website block "Customer poll". Votes deleted after 12 months.
- **11 Feedback form + private inbox**: already built (satisfaction survey with text questions; answers only in the owner's survey results).
- **12 Analytics**: poll votes per question in Analytics (owner and Super Admin), offer menu-link clicks in Top links. Editor preview links go nowhere and demo businesses are never counted (visits, clicks).
- Tests: `GrowthToolsTest` (8). Full suite green (see TESTING.md).
- Known limits: the editor preview of an offer link points to the real menu page (opening it is not counted).

## Done — Website editor + automatic NFC/QR (unified brief part 2)
- One editor for both sides: Super Admin → **Websites** (`/admin/websites`, list with search, live/draft filter, owner, plan, design type, last change; **+ Add New Website**) and owner → **My website** (`/dashboard/website`, needs `page.edit`). Opening a business's editor as Super Admin is audited (`website.editor_opened`).
- Three steps on one page (typed text is never lost when moving between steps), a live phone/desktop preview beside the form (full-screen on phones), and an action bar: Save draft · Preview · Publish website (confirm). Saves go to the draft without reloading; the live site changes only on Publish.
- Step 1 Business information: names, category, language, phone, WhatsApp, email, address, map link, short descriptions, logo. Website address (slug, unique + reserved check, final URL shown) and time zone are Super Admin-only. Add New Website also sets currency and can invite the owner (normal one-time setup link).
- Step 2 Design & links: **Generate website** from a theme using the real details (headline, description, WhatsApp and map links); **Upload HTML** (one file, 2 MB) and **Upload ZIP** (index.html + CSS/JS/fonts/images, relative paths kept, 400 files, 60 MB) — Super Admin only. Uploads are checked: server code and unknown types skipped, unsafe paths refuse the ZIP, missing files / `/`-paths / forms / external hosts / slots reported in plain words. Designs are served only in the sandbox (no same-origin, no server execution); draft files use a signed link that expires after 2 hours. A new design replaces only the draft design. Links manager: 9 link types incl. WhatsApp group, labels, icons, show/hide, reorder, and binding of `data-astrea-link="…"` buttons in uploaded designs.
- Step 3 Plan features grouped Digital presence / Offers & marketing / Loyalty & rewards: current plan, blocks with on/off, position (below top section / above menu link / near the end, or `data-astrea-slot="…"`), how-to, Configure link, Show in preview; locked rows name the minimum plan (checked again on the server). New websites start with every block off; turning one off keeps its settings. Offer slider: add the first offer right there. Preview shows editor-only “add …” notes for empty blocks; visitors never see them.
- Blocks are inserted into uploaded designs as text (the design stays byte-identical), once each, with ASTREA's widget styles scoped under `.astrea-w`.
- Automatic NFC & QR: every new website gets a permanent NFC link (`/t/…`) and a QR code (`/q/…`), shown in the editor and on the owner's Cards page with Copy, Preview QR, Download PNG/SVG, Test destination (not counted) and real 30-day NFC vs QR visit counts. Both keep working after design, slug or destination changes. Available on every plan.
- Tests: `WebsiteEditorTest` (14) + updated public page / admin access tests. Full suite green (see TESTING.md).
- Kept, linked from Step 2: the older page screen for background image and version history.
- Known limits: engagement screens still have their own “show on page” switches alongside the editor switches; live sites with an old page keep showing every block they showed before until the owner changes a switch.

## Done — Plans: Essential / Growth / Premium (owner brief 2026-12-20)
- One catalog (`app/Support/PlanCatalog.php`): Essential 10 USD/month (5 benefits), Growth 15 (12), Premium 25 (19 — the monthly draw added to Premium, owner decision 2026-12-20). 12 months = 12 × monthly, no discount. Each plan includes the one before. Bilingual benefit texts in `lang/*/plans.php`.
- Reversible migration `2026_12_25_100000_introduce_plans`: `bundles.tier`, request quote/period/receipt fields, legacy review flag. On the dev DB (backup taken first) the old Loyalty / Marketing / Engagement bundles were retired (kept, inactive) and their open subscriptions kept running but flagged “Move to a plan” for the Super Admin. Nothing deleted.
- One plan at a time: recording a plan replaces the other open subscriptions (audited `subscription.replaced`); access is recomputed from all open subscriptions. A plan is the base plan: when it ends with nothing else open, the business is suspended (existing rule).
- Owner → Plans & Features: current plan, 3 plan cards (price, 12-month total, state, key benefits, Live demo, action), Compare all features (table on desktop, groups on phones), request history. Request window: what the plan adds, monthly / 12 months with amounts, payment instructions, optional or required receipt (JPG/PNG/WebP/PDF, 5 MB, private storage), amount + reference, message. Price quoted at request time is stored. One pending request at a time; a plan at or below the current one is refused. While pending, the page checks every 20 s and offers a reload when ASTREA decides — no sign-out needed. `/dashboard/bundles` redirects here.
- Super Admin: Prices page now per plan + period (adding a price ends the old one) and payment instructions (EN/AR, receipt required on/off). Request page shows plan, current plan, period, quoted price, receipt (admin-only, served with nosniff + sandbox). Approval form pre-filled with the period and end date. Requests for retired bundles can only be rejected. Overview has a “Move to a plan” queue. New subscriptions can only be plans.
- Analytics (Visits) is now a Growth benefit (12): Essential owners no longer see it.
- Public website Plans & pricing page shows the three plans, benefits and current prices.
- Not yet built (later parts): polls tool (3), cashier confirmation of points (4), Essential live demo (6). The benefit lists already describe them — the public page and owner cards say what the plan will include.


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

## Done — Phase 4
- **Managed addresses:** every card has one permanent ID. Chip → `DOMAIN/t/{id}` (NFC), QR printed on the same card → `DOMAIN/q/{id}`; stand-alone QR codes → `DOMAIN/q/{code}`; page links → `DOMAIN/l/{id}`. Always 302 + no-store, so a destination change works on the next tap without reprogramming. IDs: 10 random characters without look-alikes. `t`, `q`, `l` are reserved and can never be business addresses.
- **Super Admin → NFC & QR:** create 1–500 card IDs (stock or straight to a business; chip NTAG213/215, colour, card/stand, use), CSV export of chip and printed-QR addresses for programming, filters, card page (addresses, usage, printed QR in PNG/SVG/EPS, settings, history), assign / move / return to stock (reason), activate / deactivate / lost, custom https destination (loops refused), stand-alone QR codes per business (label, destination, on/off, downloads). Every change audited.
- **Loyalty cards:** can only be created/assigned when the business's loyalty card feature is unlocked. Until Phase 5, a loyalty tap shows “The loyalty card is not active yet” (honest, no fake flow).
- **Inactive, lost, stock or unknown cards** show a neutral “This card is not active” page and are not counted.
- **Counting (honest):** real page requests only; robots, link previews and browser prefetch are not counted; raw IPs never stored (hashes salted per day); NFC, QR and direct counted separately and never twice; suspended businesses' taps not counted. NTAG counter mirror (`?c=`) stored as a signal only.
- **Owner → Cards & QR:** main QR code made automatically, downloads in PNG/SVG/EPS, the business's cards with last use, hardware limits explained.
- **Owner → Visits** (owner or staff with “analytics”) and **Super Admin → Business → Visit analytics:** date range (max 366 days, business timezone), visits / NFC / QR / direct / link clicks, daily bar chart with hover details and a table view, most clicked links, by card and QR code, devices labelled as an estimate, CSV download.
- QR images made on our own server (bacon-qr-code, already installed with Fortify; PNG drawn with GD). No external service, no cost.

## Done — Phase 5 (Brand Book, design system, website)
- **Brand Book applied** (owner PDF, 2026-12-17): Ink Black #231F20 + White base, Champagne Gold #C39956 accent, Deep Gold #8A6A32 for gold text on light, Ivory/Graphite/Stone secondary. Montserrat headings (self-hosted), Inter body, IBM Plex Sans Arabic for Arabic. A separate functional red only for errors, overdue and destructive actions. Shared tokens in `resources/css/tokens.css`.
- **Logo colourways**: gold (on ink, primary) and ink (on white/ivory) files in `public/brand/`, made from the supplied artwork by changing the fill colour only. `<x-brand.logo tone="gold|ink">`. Emblem shown at 36 px minimum (Brand Book: 32 px). Favicon is now the gold mark on ink.
- **Sign-in, password, 2FA, security and renewal screens**: split layout — ink panel with the gold logo, 57° hairlines and one arc-and-baseline; form on white; cut-corner buttons. Mobile shows the form only.
- **Both dashboards** use the new tokens (gold active states on the dark header/sidebar, Montserrat titles and figures, cut-corner primary buttons, danger red for overdue). Kept clean and fast — no cinematic motion there.
- **Marketing website** (`/`, `/products`, `/how-it-works`, `/bundles`, `/about`, `/faq`, `/contact`; `/pricing` → `/bundles#pricing`), English + Arabic (`?lang=ar`, RTL), sessionless (no cookies). `/` was a redirect to sign-in before; sign-in stays one click away in the header.
  - Copy is honest: bundles shown as “in development”; prices only from the Prices table (current ones), otherwise “price on request”; contact details only if `ASTREA_CONTACT_EMAIL` / `ASTREA_CONTACT_PHONE` are set; hardware limits shown on How it works.
  - Motion: once-per-visit opening (official logo faded in only — never transformed), Lenis smooth scroll + GSAP ScrollTrigger, line reveals by word (Arabic joins kept), scroll-driven “story of one tap”, magnetic buttons (mouse only), cross-page view transitions, header hides on scroll down.
  - 3D (three.js, lazy-loaded only on capable desktops/tablets): procedural NFC card (black/white, face painted from the real logo, a working QR code and raised print), white acrylic L-stand, phone; soft contact shadows, room lighting, pointer tilt + drag. Story: card → phone taps (waves) → page opens on the phone → stand. Products: object viewer with tabs.
  - Fallbacks: phones, low-memory devices, save-data and reduced motion get the CSS-drawn card/stand/phone (no WebGL). Reduced motion: no opening, no smooth scroll, no reveals. Opening has a CSS safety timeout so it can never block the page.
- Fixed in passing: the business address field pattern caused a browser console error (`[a-z0-9-]` under the `v` regex flag).

## Done — Phase 6, Bundle One (Loyalty)
- **Separate loyalty link**: a white loyalty card (purpose `loyalty`) or the business's loyalty QR leads to `/t/…` or `/q/…`; the server issues a temporary token (40 random characters, only an HMAC stored, 30–60 s, single use), the first browser session claims it, and the customer lands on a clean `/loyalty/{slug}` page (the permanent link does not stay in the address bar).
- **Customer flow** (mobile first, business colours/logo, English/Arabic RTL): register once (name, phone, 4-digit PIN entered twice) → every visit: enter PIN (phone remembered on that phone, never the PIN). 5 wrong PINs lock for the owner-set minutes. A temporary PIN from the owner forces a new PIN.
- **One point per customer per day** in the business's timezone — enforced by a database unique key. 7th visit → spinning wheel or scratch card; the **server decides the prize** under a row lock (weighted chances, stock), the animation only shows it; reloading returns the same result. One-time 8-character code. Counter restarts (round 2).
- **Prizes**: up to 12, chances must total exactly 100%, optional quantity, optional “Thank you” (no prize) entry. A prize that runs out stops appearing; if all run out the game is hidden, the customer keeps the prize for later and the owner is notified.
- **Owner dashboard → Loyalty**: overview with real figures, loyalty link/QR (PNG/SVG), customers (search, filters), customer page (every visit with day and hour, prizes, codes, phones used), temporary PIN (shown once, logged), pause/resume, redeem a code (used/unknown/cancelled clearly shown), review signals, settings.
- **Fraud reduction (not prevention)** — strictness chosen by the owner: *relaxed* = signals only; *normal* = also refuses a point when one phone holds more accounts than the owner's limit; *strict* = also refuses QR scans, an old/repeated chip counter and (if location is on) taps outside the radius. Signals: several accounts on one phone, repeated taps, location, counter replay, QR scan.
- Staff need the matching permission for each screen (customers.view, customers.reset_pin, redemptions.redeem, prizes.manage, fraud.review); settings are owner-only. All locked if the bundle is not active. Every important action is in the audit log.
- Known limits (also on the owner's Loyalty page): a technical person can copy the permanent link from an NTAG213/215 card; the tap alone is not proof of purchase (cashier confirmation added in part 4); browsers can fake location. NTAG 424 DNA not built (pluggable later, needs approval).

## Done — Phase 6, Bundle Two (Offers & Smart Marketing) — no coupons (owner decision 2026-12-17)
- **Offers** (Dashboard → Marketing → Offers): name EN/AR, optional photo (re-encoded, hidden data removed), old price struck through, new price large, start/end in the business's timezone. Shown in a slider at the bottom of the page: swipe (native scroll-snap), dots, calm auto-advance that pauses on touch/hover/focus, off with reduced motion. Each offer disappears by itself when it ends. Up to 30.
- **Events** (Happy Hour, Black Friday, holiday, anniversary, special): dates, banner text, up to 6 deals (discount / free item / special price, optionally linked to an offer), optional theme while live. While live the page shows the banner with a live countdown; it disappears at the end and the page returns to its own look.
- **Themes**: 7 designed themes (ASTREA Base, Ink & Gold, Ivory Editorial, Midnight, Garden, Happy Hour, Festive) — colours, heading type (modern/editorial) and link style (lines/solid/outlined); all pass readable-contrast checks. Owner picks one in My page → Theme (goes into the draft, then publish) and can still fine-tune colours. Super Admin → Themes: edit and add themes (contrast enforced; base theme always on).
- **Smart Campaigns**: dates + chosen offers/events + optional theme → preview → activate → pause / resume / cancel. A campaign is an overlay computed on every request; it never writes to the page, so pausing/cancelling removes only its own items and theme. Items in a campaign appear only while that campaign is live. Conflicts refused on save and on activation: two overlapping campaigns with a theme, or the same offer/event in two overlapping campaigns. Theme order: page → live event → live campaign.
- Server-side everywhere: each part needs its own unlocked feature (offers, events, themes, campaigns) and permission (offers.manage for offers/events, campaigns.manage, page.edit for themes); a locked feature also hides its content on the public page. Every change is in the audit log.
- Limit: offers, events and campaign themes appear only on builder pages, not on a page that uses custom HTML (that page runs sandboxed). Offer/campaign analytics (views, clicks) not built yet.

## Done — Phase 6, Bundle Three (Reviews & Engagement)
- **Google review link** (Dashboard → Reviews & draw → Google review): only Google links accepted (https; google.*, g.page, goo.gl, g.co). Page card “Leave a Google review” goes through `/r/{slug}`, which counts the tap and redirects. Same link for everyone (no filtering of unhappy customers), never rewarded, never claimed as verified; the owner screen states these rules and says a tap is not proof of a review.
- **Satisfaction survey** (`/survey/{slug}`): up to 5 questions (rating 1–5, pick one option, short text), EN/AR; default 2 questions. Anonymous (no name/phone), one answer per phone per day, honeypot field, rate limited. Each answer keeps a copy of the question it answered. Owner/staff with `survey.view` see count, last 30 days, average and rating spread, option counts, latest answers; only the owner edits questions. Owner can close the survey and hide its card separately.
- **Monthly draw** (`/draw/{slug}`): name + phone + consent; one entry per phone per month (phone normalised), max 3 entries per device per month, honeypot, rate limited. Month follows the business timezone. Optional prize text (EN/AR). Owner (or staff with `draw.manage`): entries list with tap-to-call, “Spin the wheel” → server picks with `random_int` inside a row-locked transaction, entries close; the wheel animation only shows the server's result (reduced motion respected). Call the winner, then confirm (final) or “not reachable — pick again” (that entry is left out). History of past months with winner and phone. Every pick/confirm/prize change audited.
- **Independence**: no table, column, route or text connects the draw to reviews or the survey; the draw page shows no review link; the review redirect never leads to the draw.
- Server-side: each part needs its own unlocked feature (google_review, survey, monthly_draw) and permission; a locked feature returns 404 publicly and hides its card. Cards do not appear on custom-HTML pages.
- Not built: deleting old survey answers / draw entries automatically (retention period is an open owner question); exporting entries.

## Done — Phase 6, interactive bundle demos
- Website **Demos** page (`/demos`, in the main menu) and one live demo per bundle (`/demos/loyalty`, `/demos/marketing`, `/demos/engagement`), EN/AR, phone and desktop. A phone shows the customer's screens of a fictional business (“Lumière Studio”, a beauty salon) and an owner panel beside it shows what the owner sees, with an activity log; numbered “Try this” steps tick off as the visitor goes; a dark “Honest about what it does” section lists the real limits.
- Loyalty: NFC tap (waves), PIN pad with link countdown, stamp presses in, second tap the same day refused, “Next day” in the owner panel, 7th visit → wheel or scratch card → prize code → owner redeems it; card restarts.
- Marketing: 7 real themes (cross-fade), event with live countdown and its theme, campaign with its theme on top and its offer added to the slider (swipe, dots, calm auto-advance); switching off returns the page exactly.
- Engagement: review link (explains it opens Google on a real page), survey → owner averages and rating bars update, draw entry with validation and duplicate check → owner spins the wheel, confirms or picks again.
- **Isolation by construction** (replaces the earlier “demo business in the DB” plan): demos use fixed sample data rendered once and played in the browser. No request is sent, no row is read from or written to any business, nothing is stored; refreshing starts over. A test asserts no write and no business-table query on any demo page.
- Owner dashboard → Bundles: each bundle now links to its live demo (was “coming soon”).

## Done — Phase 7 (final polish, QA, deployment docs)
- Website pages **NFC technology** (`/nfc-technology`: what happens in a tap, the chips, managed addresses, loyalty protections, honest limits, which phones work) and **Features** (`/features`: base plan + three bundles with demo links, trust, what ASTREA does not do). Footer and mobile menu list every page. All website pages of REQUIREMENTS.md now exist.
- **Backups**: database (mysqldump → gzip) and uploaded files (zip), sha256 checksum, protected folder outside the web root. Nightly database, weekly files, retention 14 days (newest 3 always kept). Super Admin → Backups: history, run now, download (logged). Restore only from the server console (`php artisan astrea:backup:restore <n>`): checksum check, typed RESTORE, safety backup first.
- **System health** (Super Admin): live checks of database, migrations, scheduler heartbeat, latest backup, background jobs, storage, disk space, debug mode, HTTPS, email sending; server facts.
- **Audited dashboard preview**: Super Admin opens any business dashboard as its owner sees it, with a reason, for 30 minutes, read-only (only page views allowed; every request runs in a transaction that is always rolled back). Start and end are in the activity log. Refused for suspended businesses or owners.
- **Performance**: bundle-permission check now one query instead of two (customer page 37 → 28 queries). Budget recorded in DEPLOYMENT.md §8.
- **Bug fixed (older, found during QA)**: MariaDB silently made six timestamp columns update to “now” on every row change — including `subscriptions.starts_at`. Fixed by migration + regression test. Dev data checked: no subscription had been edited, nothing was damaged.
- DEPLOYMENT.md rewritten as a full launch checklist (domain first — cards store fixed addresses — server, env, install, scheduler, updates, backups, email, security checklist, performance budget).

## Changed 2026-12-24 — Old data is kept
- Owner decision: nothing is deleted automatically any more. The nightly deletion is out of the scheduler, `retention_months` is null, and the owner, customer and privacy texts say records are kept. Replaces the section below.
- Scheduled jobs run inside the scheduler process, because the live hosting blocks `proc_open`. **Blocked:** the nightly database backup on the live server (mysqldump needs `proc_open`); files backup works.

## Replaced — Data retention (owner decision 2026-12-17: 12 months)
- Visits, link clicks, survey answers and draw entries older than 12 months are deleted automatically every night at 04:00 (`php artisan astrea:retention:prune`, period in `config/astrea.php` `retention_months`). Draw entries go by whole draw month; the draw and its prize stay, the winner link is cleared. Loyalty records are not affected. Each run with deletions is written to the activity log.
- Owners are told on Visits, Survey and Monthly draw screens; customers see it in the draw consent line.

## Done — New website design (owner decision 2026-12-19)
- Public website rebuilt from the supplied design folder (`astrea amer new design`): light layout, Instrument Sans + Plex Mono, drawn card/phone/stand, new demos page with all three bundles as tabs.
- Ported into Laravel Blade (`resources/views/site/*`, layout `components/layouts/site.blade.php`, scripts `resources/js/site/*`, styles `resources/css/site.css`). Every string in `lang/{en,ar}/web.php` and `webjs.php`; Arabic added (the design was English-only) with RTL and IBM Plex Sans Arabic.
- Kept: real prices from the database ("Price on request" when none), contact details from config only, real QR on every drawn card, sessionless pages, `?lang=ar`.
- `/nfc-technology` → `/how-it-works#nfc`, `/features` → `/bundles#features`, `/demos/{bundle}` → `/demos#{bundle}` (301). New branded 404 page.
- Old site views, demo views, demo.css/js, DemoData and the three.js story scene removed. Added npm packages: motion, lottie-web (free, MIT).
- Verified: 270 tests pass; checked in the browser at desktop and phone sizes, English and Arabic.

## Done — Dashboard redesign + Super Admin improvements (owner requests 2026-12-19)
- Both dashboards use the new design: tokens (`resources/css/tokens.css`), shared components in `resources/css/app.css` (panels, readable tables, rounded inputs, status tags with dot + word, empty states, dialogs), grouped light Super Admin sidebar with phone menu, owner pill navigation that scrolls on phones. Official mark in the ink colourway. Every existing screen inherits it; routes, permissions and data unchanged.
- Owner → Bundles: Enabled / Locked / Request sent / Grace / Partly enabled; what's inside; next step by permission — Manage (first section this user may open), Try demo, Request activation (owner only, optional amount + payment reference). Try demo opens the website demo for that bundle in a same-origin frame (`/demos?embed=<bundle>`): sample data in the browser only, no session, no writes (tested).
- Super Admin Overview: "Needs attention" first — pending requests (with payment state), renewals due within 14 days, grace periods, suspended businesses; every row links to its record; real counts; empty states. Demo businesses excluded.
- Businesses: search by name (EN/AR), owner/staff email or slug; filters for business status, subscription (base plan active / ending in 14 days / grace / none) and enabled bundle. Detail page sections: owner & staff, public page (live version, unpublished draft), NFC cards & QR codes with tracking links, bundles + requests, billing, activity; Open public page and Copy link. No URL is changed.
- Requests: payment reported / verified / enabled shown as three separate steps. New audited action "Mark payment as verified" (`admin.requests.verify-payment`, enables nothing). Approve and reject confirmations list the business, owners notified, features turned on and payment state; all recorded in the audit log.
- Owner preview: the existing audited read-only dashboard preview (GET only, 30 min, reason required) — no impersonation added.
- Migration `2026_12_24_100000_add_payment_report_to_activation_requests`. Tests: `DashboardRedesignTest` (7) + updated Branding/Demo/AdminPages tests. Full suite 277 passed.
- Dev sample data added for the check: business "Sample Car Care (redesign check)" (`sample-car-care`) with owner `sample-owner@astrea.test` (must set password, never signed in) and two pending requests; request 1 has its payment marked verified, not approved.

## Done — "Watch how it works" tours + bundle videos (owner request 2026-12-19: "Both")
- Dashboards: Owner Home has "How each bundle works" (one ▶ per bundle); Owner Bundles shows Watch / Try demo on every bundle (enabled or locked); Super Admin Bundles shows them too. Shared components `x-demo.buttons` / `x-demo.dialog`.
- Each demo (Loyalty, Offers & Marketing, Reviews & Engagement) has a self-playing tour: it presses the demo's own buttons step by step with an EN/AR caption, a gold ring on what is pressed, progress, Pause / Replay / Stop. On the website Demos page and in Owner → Bundles ("Watch how it works" opens the isolated demo with `&tour=1`). Still sample data only, nothing saved. During the tour the wheel always lands on a prize; by hand it stays random. Code: `resources/js/site/modules/tour.js`.
- Videos: `marketing-videos/astrea-{loyalty,marketing,engagement}-{en,ar}.webm` (1280×664, 25–40 s, 0.5–1.5 MB), recorded from the tours with the installed Chrome (`tools/record-tours.mjs`, no downloads). Git-ignored; re-record after design changes. WebM plays in Chrome/Android/WhatsApp Web; iPhone and Instagram prefer MP4 — converting needs a free tool (ffmpeg), not installed.

## Done — Master brief (owner, 2026-12-23)
- Essential: digital menu (`/menu/{slug}`, sections, photos, sold out, live offer prices), opening hours, order of website sections, "My Loyalty Card" block, Essential demo with tour on `/demos`.
- Growth: events repeat daily, weekly or on days of the month; campaign occasions; percent off and description on offers; offers shown/opened are real counters (kept 12 months); Visits compares with the previous period; campaign results and history; feedback date filter.
- Premium: phone + PIN open the card without a tap (registration too). Looking never gives a point: tap + PIN + cashier are still needed. "Keep me signed in" is an encrypted cookie for 90 days that ends when the PIN changes or the customer is blocked. Ten wrong PINs a day per phone number on this route; the counter is not affected.
- ASTREA Staff: `/staff`, permission `redemptions.redeem`, live waiting list (every 4 s), confirm / refuse, prize codes, can be added to a phone's home screen. Sound and vibration work only while the page is open; there are no push notifications.
- Migrations `2026_12_30_100000` and `2026_12_30_100100` (reversible). The first ran on the dev DB before a backup was taken (backup #9 followed; only new rows were added); backup #10 was taken before the second.
- Not done: Add to Wallet (needs approval of a paid account), the missing end of the brief's Phase 5.

## Verified
- **291 automated tests, all passing** (2026-12-20, incl. `PlansTest`: counts 5/12/19, prices, per-tier server locks, request/duplicate/not-higher/quote/receipt, approve upgrade, reject keeps access, expiry, legacy flag, staff and tenant limits).
- Plans browser check (2026-12-20): website Plans & pricing EN + AR on a phone; owner Plans page desktop, request window, Arabic on a 375 px phone (no sideways scroll, compare groups open); Super Admin Overview queue, Prices + payment instructions, retired-bundle request. Fixed during the check: compare rows in code-style caps, request window without padding, “bundle” wording on admin pages, “Ask for a quote” on fixed prices. Test accounts locked again.
- Previously: **267 automated tests, all passing** (see TESTING.md), including a crawl that opens every screen as Super Admin, owner, staff and visitor in English and Arabic.
- Phase 7 browser check: NFC technology and Features pages (EN desktop, AR); System health (real results: scheduler not running locally, disk 5% free, debug on, no HTTPS, mail to log — all expected locally except disk space); backup run from the web; dashboard preview of Smoke Test Café — gold bar, owner view, save attempt refused and nothing changed, End preview, start/end in the activity log. Fixed during the check: backups failed under the local dev server (Windows network variable missing for mysqldump); a misleading “check the highlighted fields” banner on backup/preview errors; owner's Sign out/account link hidden during preview; preview end time labelled UTC. Temporary test accounts locked again.
- Demo browser check: loyalty played to the 7th visit → wheel → prize code; marketing event + campaign (Midnight theme on top, 4 offers, countdown ticking); Arabic engagement demo on a phone — survey (required rating enforced, average updated to 3.9 from 7 answers), draw entry, spin → wheel stopped on the winner; no sideways scroll; desktop layout; Demos index. Fixed during the check: an 8th stamp could be added after the 7th; inline JSON broke the page; index page missed its styles; sample entrant names were Latin in Arabic.
- Bundle Three browser check (dev server): review link saved; phone-size page shows the feedback links and the separate draw card with prize under the Festive event theme; draw entry as a customer; three test entries → spin → wheel stops on the server's winner, name and tap-to-call number shown; Arabic survey on a phone → answer appears in the owner's results with average 4/5. Fixed during the check: hidden anti-bot field made Arabic pages scroll sideways (content off-screen); scale labels were under the wrong ends in Arabic; wheel showed first names only (ambiguous) and two dark slices touched with an odd count.
- Bundle Two browser check (dev server): offers and an event created through the owner forms; public page at phone width with the Festive event theme, live ticking countdown, deals, offers slider auto-advancing; Arabic RTL page (slides line up exactly); theme picker; campaign created → activated (its Midnight theme on top, its offer first) → cancelled (page back to the event's look, campaign offer gone). Fixed during the check: an empty grey box for offers without a photo, serif on the small “Offers” label, deal values like “-20%” now direction-safe in Arabic.
- Bundle One browser check (dev server, phone width): tap → clean PIN page with countdown, registration with two PIN pads, first point, remembered phone, 7th visit → wheel stopped on the server's result, owner Loyalty screens in English and Arabic (RTL), unknown-code message. Found and fixed during the check: a crash when the phone was remembered, decimals in the countdown, scroll arrows in the sub-menu, success notes in the business's accent colour (now ink), “no prize” labelled as collected.
- Phase 5 browser check (dev server): home at 1440 px — opening, 3D hero, all four story chapters, 60 FPS with 3D running, no console errors; products viewer (black card, stand); Arabic home RTL; mobile 375 px — no sideways scroll, no WebGL loaded, CSS story fallback; Arabic bundles page on mobile; sign-in on mobile; owner dashboard home, visits, billing in English and Arabic (temporary test owner, locked again afterwards).
- Browser check: a real tap and scan of a test card redirected to the page and appeared in Visits (2 taps, 1 scan, correct day), main QR code shown and downloadable, page links go through the click counter.
- Browser check on the dev server (temporary test owner, locked again afterwards): checklist, editor save, links, confirm dialog, publish, public page at phone width in English and Arabic (RTL), no cookies on the public page, Arabic editor without sideways scroll.
- Every admin route checked: guest → login, owner/staff → 403, Super Admin without 2FA → security page.
- Browser smoke test on the real dev server: sign in + 2FA, overview, create business (reserved address error shown, then success), confirm dialog, Arabic RTL with Arabic bundle names. No server errors.
- `npm run build` succeeds.

## Not done / pending
- Owner review of Phases 6–7. Launch decisions (DEPLOYMENT.md §0): final domain, sandbox subdomain, email sender, hosting.
- This PC: disk C has only ~13 GB (5%) free — System health flags it.
- XAMPP has OPcache off, so local pages take ~0.3 s longer; production must enable it.
- Dev DB: “Smoke Test Café” also has a test Reviews & Engagement subscription (amount 0), a test Google review link, a test prize, three test draw entries (winner picked, not confirmed) and one test survey answer.
- Dev DB: “Smoke Test Café” also has a test Marketing subscription (amount 0), two test offers, a Happy Hour test event (Festive theme) and a cancelled test campaign.
- Dev DB: “Smoke Test Café” now has a test Loyalty subscription (amount 0, note “Dev smoke test only”), one white loyalty card, three test prizes and one test loyalty customer.
- Phase 5 limits: the 3D objects are illustrations built in code from the product description — colours/finish to be confirmed against a physical sample. The colourway logo files were derived from the supplied artwork (fill colour only). The former “three visual directions” step was replaced by the owner's Brand Book instruction. Demos page built in Phase 6. Website contact details are empty until set in `.env`.
- Phase 4 limits: offers/campaign/loyalty analytics come with their bundles. NTAG 424 DNA can be recorded as chip type but is not verified (not approved). Old visit records are deleted after 12 months (decided 2026-12-17).
- Dev DB: a test card “Front counter” was added to “Smoke Test Café” with a few real test visits.
- Phase 3 limits: bundle demos arrive with Phase 5; visit/tap analytics arrive with Phase 4. The theme library has one ASTREA base theme (owners change colours, not layouts).
- A locked test owner `smoke-owner@astrea.test` was added to the dev DB's “Smoke Test Café” (published test page). `migrate:fresh --seed` removes it.
- A temporary smoke-test Super Admin (`smoke-admin@astrea.test`, suspended, unknown password) and a test business "Smoke Test Café" remain in the **dev** DB `astrea_platform`. Resetting the dev DB (`php artisan migrate:fresh --seed`) removes them; it was not run automatically.
- Base plan expiry: business suspended automatically after grace; renewal reactivates it (manual suspensions untouched).


## Blocked
- Nothing.

## Notes
- Start MySQL from the XAMPP Control Panel before working.
- Emails (setup links, password reset) go to `storage/logs/laravel.log` locally.
- The scheduler must run in production (`php artisan schedule:run` every minute) for subscription warnings and locking.

## NTAG 424 DNA loyalty link (2026-12-23)
- Done: `/n/{code}` per business; signature check (AES-128 + CMAC, NXP AN12196), each tap address works once, older ones die; red "NTAG 424" box on the website page (admin and owner, AR/EN); programming page for the Super Admin only (audited, not cached); link previews do not use up a tap.
- Verified: `Ntag424Test` (8 tests, incl. the published NXP example and RFC 4493), full suite 375/375, screens checked in EN/AR, desktop and phone. Backup #11 taken before the migration on the dev database.
- NOT verified: a real NTAG 424 DNA card. Needs genuine cards programmed with the keys (SDM on). Program them only after the final domain is set.
- Limit: if keys ever leak they cannot be changed from the dashboard yet; cards would need reprogramming anyway.

## NTAG 424: point without the cashier (owner decision 2026-12-23)
- Done: `tap_tokens.signed_tap` (migration 2026_12_30_100300, backup #12 before it); a verified `/n/{code}` tap + PIN adds the point at once (audited as `loyalty.point_by_signed_tap`); ordinary cards and QR codes unchanged; customer history shows "NTAG 424 tap"; owner texts AR/EN updated.
- Verified: full suite 376/376. NOT verified: a real NTAG 424 card.
- Public website still describes the ordinary card (cashier confirms). Update it when NTAG 424 cards are really offered.

## PIN once per phone, customer file, card designs (2026-12-23)
- Done: signed NTAG 424 tap on a remembered phone gives the point with no typing (a PIN reset, block or sign-out ends it); ordinary cards unchanged. Owner → Loyalty → Customers: "Download the list (Excel)" (`App\Support\Xlsx`, text cells only).
- Verified: full suite 379/379; the file opens in Excel with "+" and leading zeros kept; customers page looked at in Arabic.
- Owner rejected the first five card designs (2026-12-23): wants square cards with tidy tick boxes "Day 1, Day 2 …". He chose the standard (black and gold, ticks); see the next section.

## Loyalty card design per business + customer notifications (2026-12-23)
- Card design: Super Admin → Websites → Loyalty card design (logo, colours, symbol, shape, texts, or an HTML/ZIP card). Checked in a browser on desktop and phone width; ZIP upload by test only.
- Notifications: Owner → Loyalty → Notifications (owner only, Premium). Title, message, font (4), colours, picture (drawn title, photo or none), audience (everyone / 2+ visits / visits 5–6), now or at a chosen date and time in the business's time zone, cancel, counts of accepted and opened. At most 3 a day; a message more than 60 minutes late is not sent.
- Customer: asked on their card, "No, thanks" is remembered on that phone; can stop at any time; iPhone gets the Add to Home Screen steps.
- Free: Web Push, encryption written with PHP's openssl and checked against the official example (RFC 8291). Keys only in `.env` (`php artisan astrea:push:keys`). Migration 2026_12_30_100500, backup #14 before it.
- Verified: a real notification went through Google to Chrome on this computer, was shown and its page opened; phone width of both screens.
- NOT verified: a real Android phone, any iPhone (both need the final HTTPS domain). Timed sending needs the scheduler running every minute (DEPLOYMENT.md §10).
- Open: the owner will say what the business owner gets about the card design.

## One dashboard menu on every screen (2026-12-23)
- The tile menu the owner chose was only used below 1024 px; computers still showed the old side rail, and the owner dashboard a sideways strip. Now `<x-tile-menu>` is the only menu in both dashboards; logo, Menu, search and tools share one bar on computers.
- Verified in Chrome: 1440 and 375 px, Arabic and English, both dashboards; Escape and Close work and focus returns to Menu.
- Full width on computers (owner request): both dashboards fill the screen, bigger buttons, text, tables and menu tiles; public website content up to 104rem wide, bigger buttons. Checked at 1536×730, 1920×950 and 375 px.
- Businesses page: one square card per business instead of a table (owner choice, shape 2): logo or first letter, name, current plan, status, Open page and Details. The owner's email and billing stay in Details; search still finds by email.
- Accounts page: the same square cards (owner request): round first letter, name, email, role and business, last sign-in or "password not set", Business and Details buttons.

## Tidy cards in both dashboards, motion drawings on the website (2026-12-24)
- Every list page of both dashboards now shows one card per thing (`<x-cards>`, `<x-item>`), long logs show one strip per entry, tabs and filters are one row of pills (`<x-pill-tabs>`). Cards enter one by one and lift a little under the pointer; reduced motion shows them still. Tables stay only where rows are compared: plan comparison, invoice lines, offer statistics, event items.
- Website: 11 small animated drawings (`<x-site.motion>`): six on the homepage ("What your customers see"), four on the steps of How it works, one per plan. They play only while on screen, have a pause button, and stand still with reduced motion.
- Verified: full test suite, Chrome at 1366 and 375 px, Arabic and English. Not verified: a real phone.

## Business card (2026-12-24)
- Done: every business has a business card like the table stand: its own permanent NFC link (`/t/…`) and QR code (`/q/…`), both separate from the main link, and an HTML/ZIP file that opens as its own screen at `/{slug}/card`. Website editor → step 1 → Business card. Upload, replace and remove: Super Admin only; the owner sees the links and the QR code.
- The file is live right after the upload (no draft). Without a file the links open the website. The file runs in the sandbox. Links of the published website appear on it: in the file's own buttons (`data-astrea-link`), the rest below the card or in `data-astrea-slot="links"`.
- One business card per business. Extra cards can be made with the purpose "Business card" (NFC cards page) and open the same screen.
- Migration `2026_12_30_100600_business_card` (reversible), backup #15 before it.
- Verified: every test group passed (one crawl entry corrected and re-run), a real upload, tap, and removal in Chrome at 1366 and 375 px in Arabic. Not verified: a real phone or a real card.

## Scan of every page (2026-12-24)
- Checked on the trial copy: every link of the public website, both dashboards and the business pages (Arabic and English); 92 different screens in Chrome at 1366 and 375 px in Arabic (errors, broken images, sideways overflow, buttons without a name).
- Fixed: "Open page" on the Businesses list led to a "not found" page for businesses without a published website (now "Edit"); the event form was wider than a phone; the footer link "NFC technology" did not reach its section; How it works still promised a one-time password link; the activity log showed codes instead of names (`lang/*/activity.php`, a test keeps it complete); two fields shared one id in the website editor.
- Missing, waiting for the owner: public contact details (the Contact page says "being prepared"), final domain and HTTPS, email sender, hosting, the rest of the brief's Phase 5, Apple Wallet approval.
- Verified: every test group passed (one old assertion that expected the broken link was corrected and re-run).

## Back button (2026-12-24)
- A small "Back" button above the title of every dashboard page, on the sign-in and account screens and in the header of the public website; not on the three home pages, nor on the renewal page (the only page its owner may open).
- It leads to the page the person was on before in that tab (`resources/js/back.js`): saving, filters and language changes do not count as a page, "new" forms are skipped. Opened in a new tab it leads to the screen above (`App\Support\BackLink`).
- Checked in Chrome at 1366 and 375 px. The customers' pages (business page, menu, loyalty card) keep their own links.

## Contact details (2026-12-24)
- The owner supplied a public email and phone (first in `.env`), and changes them himself on Admin → Contact details; the website follows at once, an empty field is hidden. The old address `/nfc-technology` now lands on the right section too.

## Guide (2026-12-24)
- Admin → Guide: 18 jobs in five groups with search; every step has a written line and a drawing. Button names in it are read from the real screens. Super Admin only.
