# REQUIREMENTS.md — ASTREA product specification (binding)

Source: owner's Master Prompt + Initialization Update (2026-12-17). Changes only with owner approval.

## Accounts
- No public sign-up. The Super Admin creates every business and owner account (owner gets a one-time password setup link). Staff are created by the Super Admin or the owner.
- Suspending a business blocks sign-in for its owner and staff (signed out immediately if already signed in). Its data is kept.

## Locked bundles and activation
- Every optional feature and bundle is locked by default.
- Owner sees it in the dashboard with a lock, short description, price, and a live demo using sample data isolated from real data.
- Button sends an activation request to Super Admin. Super Admin confirms payment outside the system and unlocks manually. A business can never unlock anything alone.
- Every request and unlock is logged with date and actor.

## Payments and warnings
- Manual payment only, no gateway. Super Admin records subscriptions, prices, due dates, expiry dates, invoices.
- Owner dashboard has a small permanent bar: active bundles, days until expiry, payment due.
- Warnings: 7 days before expiry (gentle), 3 days before (clear), at expiry followed by a short grace period. After grace the bundle locks again. Business data is never deleted.

## Public business page
- One mobile-first page per business at `DOMAIN/slug`.
- Social links: Instagram, Facebook, TikTok, Google review, WhatsApp link, maps link, menu. Offers slider below the links.
- Owner controls logo, background, colours, theme.
- Super Admin can paste or upload ready HTML for a business page; rendered in an isolated sandbox.
- Arabic and English.

## Bundle One — Loyalty (Loyalty Card, Spinning Wheel, Scratch and Win)
- Loyalty card has its own separate link per business, generated when unlocked, programmed onto a separate white NFC card. Not the main page link.
- Customer registers once: name, phone, 4-digit PIN (hashed). 5 wrong attempts lock for a few minutes. Owner resets forgotten PIN with a temporary PIN; every reset logged.
- PIN pad on every tap; phone never remembers the PIN.
- One point per customer per business per calendar day regardless of taps.
- 7th visit is a fixed rule; nobody can change it, not even the owner.
- On the 7th visit: short celebration, customer chooses Spinning Wheel or Scratch and Win.
- Prize always decided on the server; animation only displays the result. Owner controls prizes, quantities, probabilities. Probabilities must total exactly 100%, validated before save. Every change logged. Stock tracked; out-of-stock prize stops appearing. Each prize gets a single-use redemption code.
- Customers page: name, phone, registration date, visit counter (e.g. 3 of 7), exact day and hour of each visit, filters.
- Anti-cheat: see CLAUDE.md §8 (approved loyalty security level). Owner chooses strictness. Honest documentation of limits.

## Bundle Two — Offers and Smart Marketing
- Offers slider at bottom of page: product image, name, old price struck through, new price large. Auto-advances smoothly, swipe support. Start/end dates; disappears when it ends.
- Events (Happy Hour, Black Friday, holidays, anniversaries): name, start/end in business timezone, offers (discount, free item, special service price), theme. When live: banner with live countdown; reverts after.
- Themes: carefully designed ready themes (not generic templates); owner picks and adjusts within limits. Super Admin edits/adds themes or pastes HTML.
- Smart Campaigns tie events, offers, themes. Owner sets dates, chooses offers and theme, previews, activates, pauses, resumes, cancels. Rollback never overwrites unrelated manual changes or other campaigns. Detect conflicts between campaigns.
- Coupons (NOT approved yet — ask first). If approved: fixed or percentage, start/end, total and per-customer limits, one-time or reusable codes, server-validated, atomic single redemption, redemption history. Opening a coupon is never proof of purchase.

## Bundle Three — Reviews and Engagement
- Clear Google review link. Never reward reviews. Never ask for positive reviews only. Never claim review verification.
- Short satisfaction survey, visible to owner only.
- Monthly draw, completely independent of reviews: "Join this month's draw" with name and phone. Nothing connects it to the review link. Owner sees entries, spins a wheel to pick a winner, confirms manually, sees winner history, contacts winner by phone.

## Motion and design reference
- Public site: headline rises line by line with soft ease; sections reveal gently on scroll; card tilts with mouse and turns on scroll; thin red scroll-progress line at top; links get soft underline.
- Business page (mobile first): logo, links with soft slide on hover, Happy Hour banner with live countdown, offers slider (auto-advance, swipe, old price struck, new price large), monthly draw card separate from the Google review link.
- Samples are rough; improve on them. Always soft, one strong idea per screen, reduced-motion support.

## Super Admin
Full control: businesses, accounts, staff permissions, page builder (paste/upload HTML), themes, NFC & QR center, feature store, bundles and contents, prices, subscriptions, invoices, notifications, analytics, system health, security, backups, activity log, demo mode isolated from real data. Audited preview of any business dashboard or page.

## NFC and QR center
Unique card IDs, assign to businesses, managed redirect URLs, activate/deactivate, change destination without reprogramming, QR generation and download, separate NFC vs QR tracking URLs, activity history, visit analytics. Explain hardware limits honestly. Separate loyalty-card link per business.

## Analytics
Only real data: visits, NFC vs QR, link clicks, loyalty, offers, campaigns. Date filters, CSV export. Estimates labelled; never invent numbers.

## Backups
Automatic scheduled DB and file backups, history, retention, protected storage, restore with confirmation.

## Marketing website (Phase 6)
Pages: Home, About, Products, NFC technology, How it works, Features, Bundles, Pricing, Demos, Contact, FAQ, Sign in. Hero 3D ASTREA card (Three.js) matching §6 of CLAUDE.md, static fallback for slow phones/no WebGL, reduced motion. Scroll-driven 3D story (Three.js, GSAP, Lenis): card in the dark → phone approaches → red waves → screen opens business page → card becomes loyalty stamp → dashboard. Show three visual directions before committing.

## Owner logo 3D preview (later, ask first)
In owner dashboard card-ordering flow: upload logo, see it on card back, spin, switch black/white card, labelled as approximate preview. Build only after dashboard phase approval and owner's yes.

## Open product questions (asked one at a time when needed)
- Loyalty customer identity: shared across businesses or per business?
- Does the 7-visit counter restart after a reward?
- What happens when every prize is out of stock?
- Grace period length (days)?
- Base subscription for page + dashboard, or only bundles paid?
- Invoice numbering / tax requirements?
- Currency per business?
- Which country's privacy law applies to customer data?
