# ROADMAP.md

One phase at a time. Each phase must be finished, tested and approved by the owner before the next starts. Every phase starts by reading CLAUDE.md and PROGRESS.md.

## Phase 1 — Foundation (in progress)
1. Inspect environment, Git checkpoint. ✅
2. Locate previous ASTREA projects (do not read or change). ✅
3. New database + env config. ✅
4. Documentation files with real state. ✅
5. Full schema for all phases in DATABASE.md → owner approval before migrations. ⏳ awaiting approval
6. Auth and roles: login, logout, remember me, password reset, rate limiting, suspended accounts, role-based redirect, secure initial password setup, optional 2FA (required for Super Admin), Super Admin via secure artisan command.
7. Strict tenant isolation (scopes, policies, middleware).
8. Tests: login ok, wrong credentials, expired session, suspended account, password reset, unauthorized access, role restrictions, tenant isolation.
9. Update PROGRESS.md, Git checkpoint, short report. Stop.

## Phase 2 — Super Admin dashboard
Overview, business management, accounts, staff permissions, feature store and bundle management (locked by default), activation requests and manual unlock, subscriptions and prices, invoices and manual payment confirmation, notifications, activity log, global search. All UI states + destructive confirmations. Test every button and form.

## Phase 3 — Business owner dashboard and public page
Onboarding checklist (progress, resume), profile, logo/media, social/contact/menu links, page editor with live preview, draft/published versions, locked bundles with demo + request activation, permanent subscription bar with 3-stage warnings, notifications, sandboxed paste/upload HTML. Arabic/English with RTL.

## Phase 4 — NFC and QR center
Per REQUIREMENTS.md and tracking honesty rules. Separate loyalty-card link per business. Real analytics only.

## Phase 5 — The three bundles
Bundle One → report → Bundle Two → report → Bundle Three → report. Each with isolated interactive demo. Points, prizes, coupons, redemptions server-side and atomic.

## Phase 6 — Marketing website, 3D, final polish
Multi-page Swiss marketing site, hero 3D card, scroll story (Three.js, GSAP, Lenis), mobile/WebGL/reduced-motion fallbacks, three visual directions first, full QA from Super Admin / owner / customer perspective, deployment docs. No deploy without approval.

## Later (ask first)
Owner 3D logo preview in card-ordering flow. NTAG 424 DNA verification per business.

## Postponed
AI assistant, WhatsApp messaging, SMS, payment gateways.
