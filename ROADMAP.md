# ROADMAP.md

One phase at a time. Each phase must be finished, tested and approved by the owner before the next starts. Every phase starts by reading CLAUDE.md and PROGRESS.md.

## Phase 1 — Foundation (done, awaiting owner review)
1. Inspect environment, Git checkpoint. ✅
2. Locate previous ASTREA projects (do not read or change). ✅
3. New database + env config. ✅
4. Documentation files with real state. ✅
5. Full schema for all phases in DATABASE.md → approved. ✅
6. Auth and roles: login, logout, remember me, password reset, rate limiting, suspended accounts, role-based redirect, secure initial password setup, 2FA (required for Super Admin, optional others), Super Admin via secure artisan command. ✅
7. Strict tenant isolation (scopes, policies, middleware). ✅
8. Tests (55 passing). ✅
9. PROGRESS.md, Git checkpoint, report. ✅

## Phase 2 — Super Admin dashboard — DONE (waiting for owner review)
Overview, business management, accounts, staff permissions, feature store and bundle management (locked by default), activation requests and manual unlock, subscriptions and prices, invoices and manual payment confirmation, notifications, activity log, global search. All UI states + destructive confirmations. Test every button and form.

## Phase 3 — Business owner dashboard and public page — DONE
Onboarding checklist (progress, resume), profile, logo/media, social/contact/menu links, page editor with live preview, draft/published versions, locked bundles with demo + request activation, permanent subscription bar with 3-stage warnings, notifications, sandboxed paste/upload HTML. Arabic/English with RTL.

## Phase 4 — NFC and QR center — DONE
Per REQUIREMENTS.md and tracking honesty rules. Separate loyalty-card link per business. Real analytics only.

## Phase 5 — Premium UI/UX, motion and brand identity (owner instruction 2026-12-17) — DONE
Brand Book applied everywhere; premium design system for sign-in, renewal and both dashboards; marketing website with cinematic opening, interactive 3D card / stand / phone, scroll story, page transitions, magnetic buttons; lightweight fallbacks, reduced motion, RTL. (Replaces the former Phase 6 website work; the owner's instruction replaced the “three visual directions” step.)

## Phase 6 — The three bundles
Bundle One → report → Bundle Two → report → Bundle Three → report. Each with isolated interactive demo. Points, prizes, coupons, redemptions server-side and atomic.
- Bundle One (Loyalty): DONE 2026-12-17.
- Bundle Two (Offers & Smart Marketing, no coupons): DONE 2026-12-17.
- Bundle Three (Reviews & Engagement): DONE 2026-12-17.
- Interactive demos of the three bundles (website `/demos`, linked from the owner Bundles screen): DONE 2026-12-17. Phase 6 complete.

## Phase 7 — Final polish, full QA, deployment docs — DONE 2026-12-17 (waiting for owner review)
Remaining website pages (Demos when bundles exist), performance budget review, full QA from Super Admin / owner / customer perspective, deployment docs. No deploy without approval.

## Master brief (owner, 2026-12-23) — built on what exists, nothing rebuilt
1. Plans 10 / 15 / 25 USD, cumulative, enforced on the server — DONE earlier.
2. Essential: digital menu, opening hours, section order, website, NFC/QR, demo — DONE.
3. Growth: daily/weekly/monthly schedules, occasions, offer slider, polls, feedback dates, offer views and click rate, period comparison, campaign results and history — DONE.
4. Premium: My Loyalty Card from the website, prize history, congratulations moment — DONE. Add to Wallet: WAITING for the owner (needs a paid Apple developer account).
5. ASTREA Staff phone page (`/staff`) — first version DONE. The brief was cut off after "Employee name": the rest is WAITING for the owner.

## Later (ask first)
Owner 3D logo preview in card-ordering flow. NTAG 424 DNA verification per business.

## Postponed
AI assistant, WhatsApp messaging, SMS, payment gateways.
