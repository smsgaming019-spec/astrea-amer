# ASTREA audit — 2026-12-20

Read-only audit before the next phase. No application code, data or settings were changed.
**Confirmed** = reproduced in the code, the database or the browser. **Suggestion** = my judgement, not a defect.

## 0. Skills and tests available

| Skill | Source (commit) | Status |
|---|---|---|
| interface-design | Dammyjay93/interface-design (2f9be32) | Installed in `.claude/skills/`. Instructions only. |
| systematic-debugging | obra/superpowers (522986d) | Installed. Instructions + 1 shell helper (npm-based, not useful here). |
| webapp-testing | anthropics/skills (c82f95b) | Installed, **but its scripts need Python + Playwright, which are not installed** (Python is missing on this PC). I used the built-in browser and headless Chrome instead. Installing Python needs your OK. |

I downloaded each repo with `git clone`, read every file before installing (no hidden commands, outside links or prompt tricks), and did not use `npx skills` (it would have downloaded and run an extra tool).

Tests run: full suite **279 passed / 2923 assertions** (13 tenant-isolation tests among them). Browser: 22 Super Admin URLs, 12 owner URLs (through the audited read-only preview), 9 public URLs, each at desktop and at 375 px phone width, plus a scan for untranslated text keys.

## 1. Critical problems
None confirmed. Server-side protection holds:
- Every `/admin` route requires Super Admin + 2FA + rate limit. Every `/dashboard` route requires owner/staff, and the tenant context is set before route binding.
- Bundle features are enforced on the server (locked feature → 403, even if the URL is typed in by hand).
- No public POST lacks a rate limit.
- Custom HTML runs only in a CSP sandbox (opaque origin, no same-origin access).

## 2. Functional problems (confirmed)
1. **8 Super Admin screens scroll sideways on phones.** Businesses, Business details, Accounts, Subscriptions, Themes, Activity log, System health, Backups. Root cause: tables have no horizontal-scroll wrapper, so the phone zooms the whole page out (Activity log renders 975 px wide).
2. **Error pages are unbranded Laravel defaults.** 403 ("This feature is locked for your business."), 419 (session expired), 429 (too many requests) and 500. They have no navigation, no way back and no next step. Only 404 is designed. An owner who opens a locked feature hits a dead end instead of "Unlock this bundle".
3. **Activity log is not readable for a non-developer.** It shows raw codes (`auth.login`, `admin.dashboard_preview_started`) and raw JSON ("After: {"why":"ended"}"). These are not translated into Arabic. The Overview "recent activity" shows the same codes.
4. **The scheduler does not run on this PC** (no heartbeat recorded). So the automatic jobs (subscription expiry and grace, daily backups, 12-month data deletion) only run when started by hand. Production needs a cron entry; it belongs in the deployment checklist.

## 3. Missing features (compared with your brief)
1. **ZIP upload does not exist.** "HTML upload" is a single `.html` file (max 500 KB) or pasted HTML, and only the Super Admin can do it. An uploaded page that links to its own images, CSS or JS files will break, because only the one file is stored. A ZIP site upload would need safe unpacking (size and file-type limits, no path tricks) and serving from the sandbox origin. **Needs your decision.**
2. **No "website generation".** Owners build their page with the builder: logo, cover image, links, theme, draft/publish/restore. Nothing is generated automatically. If you meant something else by "website creation and generation", tell me.
3. **No prices are set** (prices table is empty). The website and the owner's Bundles screen correctly say "Price on request", but subscription plan cards cannot show real prices until you enter them in Super Admin → Prices.
4. **Your business "deli" has no owner account and no page.** Its public link returns 404. It needs an owner created by you (by design, no self sign-up).
5. **No business has a base plan recorded.** Under the current rules, a business without a base plan never expires or suspends; only an expiring base plan triggers suspension. **Question for you:** should a business without a base plan be blocked from publishing?

## 4. Design and UX problems
1. **Conflict in your new brief (needs a decision).** The brief asks for "black, ivory and gold", "glass effects" and GSAP animations in the dashboards. Your recorded decisions say otherwise:
   - 2026-12-19: dashboards use the new light design (Instrument Sans, light surfaces).
   - Brand Book: no glows, no gradients, Montserrat/Inter.
   I will not change direction until you choose.
2. **Typography is split three ways:**
   - Website and dashboards: Instrument Sans + Plex Mono.
   - Brand Book: Montserrat + Inter + IBM Plex Sans Arabic.
   - Public business pages: their own themes.
3. **Dashboards have almost no motion.** Only the dialog backdrops have a light blur (the closest thing to "glass" today). GSAP is used on the public website only.
4. **Owner page editor on a phone is a long single column** (look, links, publish), with no sticky Save. Owners will scroll far to save. (Suggestion.)
5. **Sample data shows in real screens:**
   - "Sample Car Care (redesign check)" with 2 pending requests, so the Overview always shows "2 Needs attention".
   - "Smoke Test Café" with a suspended test owner.
   You have not yet said whether to keep or remove them.

## 5. Recommended improvements (suggestions)
1. Wrap every admin table in a horizontal-scroll container, or switch to stacked rows on phones. (Fixes 2.1; small.)
2. Branded 403/419/429/500/503 pages in EN/AR. The 403 for a locked feature should link to Bundles → Request activation. (Fixes 2.2; small.)
3. Human activity log: translated sentences ("Amer signed in", "Payment verified for Loyalty — deli"), with technical details folded away. (Fixes 2.3; medium.)
4. Speed: pages take 0.7–2 s locally (debug on, OPcache off, cache and sessions in the database). Likely fine in production with OPcache and config/route/view caching; I will measure it at deployment. (Not confirmed as a production problem.)
5. Subscription plan cards: build them once prices exist. Show the base plan and the three bundles with what is inside, the price, and a "Request activation" path. Never show a made-up price.
6. Before any visual redesign: settle 4.1 and 4.2, then write the result into `.interface-design/system.md` so every screen follows one system.

## Not changed
No code, data, settings or design were modified. The database was not reset and nothing was deployed. The test Super Admin was unlocked only for this audit and is locked again. The dashboard preview I opened was ended (it is audited).
