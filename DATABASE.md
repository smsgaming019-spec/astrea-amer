# DATABASE.md — ASTREA schema (all phases)

Status: **Approved by owner 2026-12-17 (including assumptions A1–A6).** Phase 1 tables created: sections 1, 2, 3 and 9 (backups table comes with the backup system). Other sections are created in their phases.
Database: `astrea_platform` (MariaDB 10.4, utf8mb4). Tests: `astrea_platform_test`.

## Conventions
- Every tenant table has `business_id` (FK, indexed). Models use a `BelongsToBusiness` trait with a global scope; policies check `business_id` again. Super Admin bypasses the scope only through explicit, audited calls.
- All times stored in UTC. "Calendar day" rules use the business's `timezone` and are stored as `local_date`.
- Money: `decimal(12,2)` + `currency` (ISO 4217, 3 chars).
- Bilingual text: `*_en` / `*_ar` columns.
- Secrets (PIN, tokens, 2FA) are stored hashed or encrypted, never plain.
- IPs and device fingerprints are stored as salted hashes (privacy).
- Phases noted as [P1]…[P5]. Tables are created in the phase that needs them.

## 1. Accounts and access [P1]
**users**: id, business_id (null for Super Admin), name, email (unique), password, role (`super_admin|owner|staff`), locale (`en|ar`), status (`active|suspended`), suspended_at, suspended_reason, must_set_password, password_set_at, two_factor_secret (encrypted), two_factor_recovery_codes (encrypted), two_factor_confirmed_at, last_login_at, last_login_ip_hash, remember_token, timestamps, soft deletes.
**password_reset_tokens**, **sessions**: Laravel standard.
**permissions**: id, key (unique, e.g. `customers.view`, `prizes.manage`), label_en, label_ar, group. Seeded from code.
**user_permissions**: user_id, permission_id. Only for staff; owners have all business permissions.
**initial_password_tokens**: user_id, token_hash, expires_at, used_at. One-time link for first password setup.

## 2. Businesses [P1]
**businesses**: id, uuid, slug (unique, not in reserved list), name_en, name_ar, category, timezone (e.g. `Asia/Beirut`), default_locale, currency, status (`active|suspended|archived`), is_demo, contact_phone, contact_email, address, latitude, longitude, whatsapp, maps_url, description_en, description_ar (website editor, Phase 2 of the unified brief), created_by, timestamps, soft deletes.

## 3. Catalogue, subscriptions and billing [P1 tables, P2 UI]
**bundles**: id, key, name_en/ar, description_en/ar, is_active, sort, tier [2026-12-20]. Plans = `essential` (tier 1), `growth` (2), `premium` (3); each includes the lower tiers' features (`PlanCatalog`). Retired bundles `loyalty|marketing|engagement` keep tier null and is_active false.
**features**: id, key (e.g. `loyalty_card`, `spin_wheel`, `scratch_win`, `offers`, `events`, `themes`, `campaigns`, `google_review`, `survey`, `monthly_draw`), name_en/ar, description_en/ar, is_core (core = always on, e.g. public page), sort.
**bundle_features**: bundle_id, feature_id. Super Admin edits bundle contents here.
**prices**: id, bundle_id (null = base plan), period (`monthly|yearly|one_time`), amount, currency, active_from, active_to.
**activation_requests**: id, business_id, bundle_id, requested_by, status (`pending|approved|rejected|cancelled`), message, decided_by, decided_at, decision_note, timestamps.
**subscriptions**: id, business_id, bundle_id (null = base plan), price_id, amount, currency, period, starts_at, expires_at, grace_days, grace_ends_at, status (`scheduled|active|grace|expired|cancelled`), warned_7d_at, warned_3d_at, warned_expired_at, activation_request_id, cancelled_at, cancel_reason, notes, created_by, timestamps. Rule (service-enforced, row-locked): at most one open (scheduled/active/grace) subscription per business + bundle. [P2]
**business_features**: id, business_id, feature_id, subscription_id, status (`locked|active|grace|expired`), unlocked_by, unlocked_at, locked_at. **The single server-side source of truth for "is this feature on?"** Default for every optional feature = `locked`.
**activation_requests.bundle_id** is nullable [P2]: null = owner's request to renew the base plan.
**activation_requests plan quote** [2026-12-20]: current_bundle_id (plan when asked), period (`monthly|yearly`), quoted_amount, quoted_currency (price at request time), receipt_path (private disk). One pending request per business (service-enforced, row-locked).
**subscriptions review flag** [2026-12-20]: review_flagged_at, review_note (`legacy_bundle` = pre-plans subscription to move to a plan). Recording a plan cancels the other open subscriptions (`cancel_reason = replaced_by_plan:<key>`).
**settings `payment_instructions`** (business_id null): {en, ar, receipt_required}.
**activation_requests payment report** [2026-12-19]: payment_amount, payment_currency, payment_reference (reported by the owner, optional), payment_verified_at, payment_verified_by (Super Admin). Verification never enables a bundle; approval does.

**businesses.suspension_cause** [P2]: null | `manual` | `base_plan_expired`.

**invoices**: id, business_id, subscription_id, number (unique, null while draft, `INV-YYYY-####` given at issue), issued_at, voided_at, void_reason, issue_date, due_date, subtotal, tax, total, currency, status (`draft|issued|paid|void`), paid_at, payment_method (free text: cash, bank transfer…), payment_reference, confirmed_by, notes, timestamps.
**invoice_items**: id, invoice_id, description, quantity, unit_price, total.

## 4. Public page and themes [P3]
**themes**: id, key, name_en/ar, is_system, tokens (json: colours, fonts, spacing), adjustable (json: which tokens owners may change and limits), custom_html_path (optional, Super Admin only), is_active, created_by, timestamps.
**pages**: id, business_id (unique), theme_id, draft_version_id, published_version_id.
**page_versions**: id, business_id, page_id, version_no, status (`draft|published|archived`), mode (`builder|custom_html`), settings (json: logo, background, colours, layout, `widgets` {key: {on, position}}, `bindings` {design link name: link type}), custom_html_path, asset_root (folder of an uploaded ZIP design; null for a single HTML file), import_report (json: upload check — missing files, skipped files, slots, external hosts, forms, link names), created_by, published_by, published_at, timestamps.
**page_links**: id, business_id, page_version_id, type (`instagram|facebook|tiktok|google_review|whatsapp|whatsapp_group|maps|menu|custom`), url, label_en/ar, icon (null = automatic from type), sort, is_visible.
**media**: id, uuid (public random ID used in URLs), business_id, purpose (`logo|background|offer|prize|theme|other`), disk, path, mime, size, width, height, checksum, uploaded_by, timestamps. Files stored outside public root, served via controlled route; type and size validated.

## 5. NFC and QR center [P4]
**nfc_cards**: id, uid (unique public code in URL; chip = /t/uid, printed QR = /q/uid), business_id (nullable until assigned), purpose (`main_page|loyalty`), chip_type (`ntag213|ntag215|ntag424`), card_color (`black|white`), form (`card|stand`), status (`unassigned|active|inactive|lost`), label, destination_url (null = business page), last_chip_counter, assigned_at, notes, is_website_link (the website's permanent NFC link, made automatically with the website), created_by, timestamps. Fail-closed tenant scope; only the platform creates or moves cards.
**qr_codes**: id, code (unique, shared namespace with card uids), business_id, purpose (`main_page|loyalty`), label (null = the business's main QR), destination_url, status (`active|inactive`), created_by, timestamps.
**page_visits**: id, business_id, source (`nfc|qr|direct`), nfc_card_id, qr_code_id, visited_at, local_date, ip_hash, device_hash, user_agent (truncated), referrer, chip_counter. Real requests only.
**link_clicks**: id, business_id, page_link_id, page_visit_id, link_type, link_url (kept because links are copied on each publish), clicked_at, local_date.
Destination changes are recorded in **audit_logs**.

## 6. Bundle One — Loyalty [P5]
**loyalty_settings**: business_id (PK), strictness (`relaxed` = signals only | `normal` = also refuse over the accounts-per-phone limit | `strict` = also refuse QR scans, repeated chip counters, outside the radius), token_ttl_seconds (30–60), location_check (bool), latitude, longitude, radius_m, pin_lock_minutes, max_accounts_per_device.
**loyalty_customers**: id, business_id, name, phone (E.164), pin_hash, pin_is_temporary, failed_pin_attempts, locked_until, status (`active|blocked`), registered_at, last_visit_at, timestamps. Unique (business_id, phone). *(Assumption A1)*
**devices**: id, business_id, device_hash, first_seen_at, last_seen_at.
**loyalty_customer_devices**: loyalty_customer_id, device_id, first_seen_at.
**tap_tokens**: id, business_id, nfc_card_id, qr_code_id, source (`nfc|qr`), token_hash (unique, HMAC of the random token), session_hash, chip_counter, signals (json), issued_at, expires_at, claimed_at, used_at, ip_hash, device_id. Claimed by the first session with an atomic `UPDATE … WHERE session_hash IS NULL`, used with `UPDATE … WHERE used_at IS NULL AND expires_at > now()`.
**verifiers**: NTAG 213/215 cards use the fixed `/t/{uid}` link; NTAG 424 DNA uses `/n/{code}` checked by `Ntag424Verifier`.

**ntag424_links** (2026-12-23): id, business_id (unique), code (unique, in `/n/{code}`), keys (encrypted JSON: master, meta, file AES-128 keys), timestamps.

**tap_tokens.signed_tap** (2026-12-23): true for a verified NTAG 424 tap; its point needs no cashier.

**ntag424_chips** (2026-12-23): id, business_id, uid (chip ID), last_counter (only goes up; an equal or older counter is refused), first_tap_at, last_tap_at. Unique (business_id, uid).
**loyalty_visits**: id, business_id, loyalty_customer_id, tap_token_id, local_date, visited_at, cycle_no, visit_no (1–7), latitude, longitude, accuracy_m, device_id, signals (json). **Unique (business_id, loyalty_customer_id, local_date)** = one point per day enforced by the database.
**loyalty_claims** (part 4): id, business_id, loyalty_customer_id, tap_token_id (unique), device_id, code (4 digits shown to the cashier), status `pending|confirmed|rejected|expired`, signals, latitude/longitude/accuracy_m, requested_at, expires_at (15 min), decided_by, decided_at, timestamps. A point is created only by a cashier confirming a pending claim.
**loyalty_visits** (added part 4): loyalty_claim_id (unique), confirmed_by (staff user; null for points before cashier confirmation).
**prizes**: id, business_id, name_en/ar, media_id, probability_bp (basis points; active prizes must total exactly 10000 = 100%), stock_total, stock_remaining (null = unlimited), is_no_prize (the optional “Thank you” entry; gives no code), is_active, sort, timestamps. Max 12. *(Assumption A3)*
**loyalty_rewards**: id, business_id, loyalty_customer_id, cycle_no, earned_at, game (`wheel|scratch`), prize_id, decided_at, status (`awaiting_choice|awarded|redeemed|void`). Unique (loyalty_customer_id, cycle_no). Prize chosen server-side in a transaction with stock row lock.
**redemption_codes**: id, business_id, loyalty_reward_id, code (unique, random), status (`issued|redeemed|void`), redeemed_at, redeemed_by.
**fraud_flags**: id, business_id, loyalty_customer_id, device_id, type (`multi_account_device|rapid_repeat|location_mismatch|counter_replay|token_reuse|qr_scan|odd_pattern`), details (json), status (`open|dismissed|confirmed`), reviewed_by, reviewed_at, timestamps.

## 7. Bundle Two — Offers and marketing [P5]
**offers**: id, business_id, name_en/ar, media_id, old_price, new_price (both optional; old must be higher), currency (copied from the business), starts_at, ends_at (null = open), is_active, sort, timestamps. Max 30 per business.
**events**: id, business_id, name_en/ar, type (`happy_hour|black_friday|holiday|anniversary|custom`), starts_at, ends_at, theme_id, banner_en/ar, status (`active|paused`), timestamps.
**event_offers**: id, business_id, event_id, sort, kind (`discount|free_item|special_price`), offer_id, value, description_en/ar.
**campaigns**: id, business_id, name, starts_at, ends_at, theme_id, status stored as `draft|active|paused|cancelled` (scheduled / live / completed are computed from the dates), activated_by, activated_at, paused_at, cancelled_at, timestamps.
**campaign_items**: id, business_id, campaign_id, item_type (`offer|event`), item_id. Unique (campaign_id, item_type, item_id). An item in any campaign is shown only while one of its campaigns is live.
**themes.tokens**: `colors` {background, text, accent}, `font` (`sans|serif`), `links` (`line|block|outline`). The page's draft/published settings keep the chosen `theme` key.
Campaigns never overwrite base page settings: the public page is computed as *base + active campaign overlays*, so pausing or cancelling a campaign removes only its own overlay. Conflicts (overlapping dates with competing themes) are detected on save.
**events** (added part 3): repeat_days (`1,2,…` ISO weekdays, null = no weekly repeat), daily_start, daily_end (local times; end before start = crosses midnight).
**offers** (added part 3): link_url (menu item, opened through `/o/{id}`), published_at (first time published; null + inactive = Draft).
**polls**: id, business_id, question_en/ar, options (json list of {en, ar}), status `draft|open|closed`, opened_at, closes_at (optional auto close), closed_at, created_by, timestamps. Max 50 per business; one open at a time.
**poll_votes**: id, business_id, poll_id, option (index), device_hash (HMAC, never the raw cookie), local_date, voted_at. Unique (poll_id, device_hash). Deleted after 12 months.
**coupons**, **coupon_redemptions**: reserved. **Not created until coupons are approved.**

## 8. Bundle Three — Reviews and engagement [P5]
**engagement_settings**: business_id (PK), google_review_url, show_review_card, show_survey_card, show_draw_card, timestamps.
**surveys**: id, business_id (unique), questions (json: id, type `rating|choice|text`, text_en/ar, options_en/ar, required; max 5), is_active, timestamps.
**survey_responses**: id, business_id, survey_id, answers (json, each with a copy of its question), rating (first 1–5 answer), device_hash (HMAC, hidden), local_date, submitted_at. Unique (survey_id, device_hash, local_date). Visible to the business only.
**draws**: id, business_id, month (`YYYY-MM`, business timezone), prize_en/ar, status (`open|drawn|confirmed`), winner_entry_id, entries_at_draw, drawn_by, drawn_at, confirmed_by, confirmed_at, timestamps. Unique (business_id, month).
**draw_entries**: id, business_id, draw_id, name, phone (normalised), device_hash (HMAC, hidden), passed_over_at, created_at. Unique (draw_id, phone). No link to reviews or surveys.
Review-link taps are stored in **link_clicks** with `link_type = google_review` and no page_link_id.

## 9. System [P1 audit/settings, rest later]
**audit_logs**: id, actor_user_id, actor_role, business_id, action, subject_type, subject_id, before (json), after (json), ip_hash, user_agent, created_at. Append-only (no update or delete in app code).
**admin_previews**: id, admin_user_id, business_id, kind (`page|dashboard`), reason, started_at, ended_at. Every Super Admin preview of a business page or dashboard (Phase 7 added `kind`).
**settings**: id, business_id (null = platform), key, value (json). Unique (business_id, key).
**notifications**: Laravel standard (in-app).
**idempotency_keys**: id, key (unique), scope, actor, response_code, created_at. Blocks duplicate submits on points/prizes/redemptions/entries.
**backups** (built Phase 7): id, type (`database|files`), path (file name inside the protected backup folder), size, checksum (sha256), status (`running|done|failed`), error, started_at, finished_at, triggered_by (null = scheduler), restored_at, restored_by (console user).

**Retention (owner decision 2026-12-17):** page_visits, link_clicks, survey_responses and draw_entries are deleted after 12 months (`config('astrea.retention_months')`, nightly `astrea:retention:prune`). Draw rows keep month, prize and entries_at_draw; winner_entry_id is cleared. Loyalty tables are not affected.

**Timestamp note (Phase 7):** with `explicit_defaults_for_timestamp=OFF`, MariaDB gives the first NOT NULL timestamp column of a table `ON UPDATE CURRENT_TIMESTAMP`. Migration `2026_12_23_100200` removes it from admin_previews.started_at, backups.started_at, initial_password_tokens.expires_at, link_clicks.clicked_at, page_visits.visited_at, subscriptions.starts_at; a test keeps it that way.
**jobs**, **failed_jobs**, **cache**: Laravel standard.

## 10. Master brief additions (2026-12-23)
- `menu_categories`, `menu_items` (business_id, names/descriptions EN+AR, price, media, sold out, sort); `businesses.opening_hours` json; `offers.menu_item_id`, `event_offers.menu_item_id`.
- `events.repeat_month_days` ("1,15"); `campaigns.kind`; `offers.description_en/ar`.
- `offer_impressions` (offer_id + local_date unique, `shown` counter; deleted after 12 months); `link_clicks.offer_id`.
- `loyalty_settings.card_design` json (look of the loyalty card, set by the Super Admin).
- `push_subscriptions` (one consenting phone: business, customer, endpoint, unique endpoint_hash, keys; deleted when stopped or gone); `push_messages` (title, body, look json, image, audience, status scheduled|sending|sent|cancelled|missed, send_at, sent_at); `push_deliveries` (message + phone unique, token, status pending|sent|gone|failed, opened_at; deleted after 12 months).

- `businesses.business_card` json (uploaded business card screen: key, path, root, report); `nfc_cards.is_business_card_link`; purpose `business_card` on nfc_cards and qr_codes.

## Demo isolation
Bundle demos (Phase 6) use no database at all: fixed sample data (`App\Support\Demo\DemoData`) is rendered once and played in the visitor's browser, so a demo can never read or change a business. The `is_demo` flag stays available; Super Admin lists, analytics and billing already exclude `is_demo` businesses.

## Assumptions (approved 2026-12-17)
- **A1:** loyalty customers are separate per business (one registration per business).
- **A2:** after the 7th visit and reward, the counter restarts (cycle_no + 1).
- **A3:** owner may add a "no prize / thank you" entry; if every prize is out of stock, the game is not shown and the owner is alerted.
- **A4:** grace period is stored per subscription (`grace_days`); default to be decided.
- **A5:** a base plan (page + dashboard) is possible via `bundle_id = null`.
- **A6:** each business has its own currency.
