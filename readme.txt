=== Royal Lead Manager ===
Contributors: royaltechnologies
Tags: leads, crm, whatsapp, email campaign, sms, bangladesh
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 26.12.30.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A 100% free lead management and outreach plugin for small businesses in Bangladesh by Royal Technologies.

== Description ==

Royal Lead Manager helps small businesses in Bangladesh collect leads (schools, clinics, shops, and more), send manual WhatsApp messages one by one with rotating templates, track replies/demos/follow-ups, and optionally run compliant Bulk Email and Bulk SMS campaigns to opted-in contacts only.

* 100% Free Forever — no license checks or paid tiers.
* Unique Bangladeshi phone normalization (01XXXXXXXXX).
* Today's WhatsApp Batch with rotating templates & manual wa.me links (no automation).
* CSV upload with column mapping & Google Sheets published CSV URL import.
* Optional Bulk Email (WP-Cron throttle, signed unsubscribe link, 3-fail auto-exclude).
* Optional Bulk SMS (eSMS-compatible drivers: Alpha SMS, MimSMS, BDWebs, GreenWeb, SMSQ, Generic HTTP API) with Bangla 70-char part counter.
* REST API (rlm/v1) with multiple named HMAC-hashed X-RLM-Key keys (individual rename/revoke), per-key last-used tracking, and rate limiting.
* Modern responsive UI with local DataTables, local SweetAlert2, instant tab switching, and GitHub auto-updates.

== Changelog ==

= December 30, 2026 (26.12.30.3, 26.12.30.2, 26.12.30.1, 26.12.30) =
* Feature: Added support for multiple named REST API keys with individual Rename and Revoke actions, one-click key copy, last-used tracking, and seamless preservation of any existing single API key as a Legacy API Key.
* Improvement: Made the Area filter and Add/Edit Lead drawer area suggestions dependent on the selected Country, placed Country and Area side-by-side (Country first), and automatically reset or disable Area when a country has no matching areas.
* Feature: Made lead phone optional with international E.164 support (+countrycode, 7-15 digits) alongside BD numbers, required website or email when phone is empty, and deduplicated phone-less leads by normalized website domain (HTTP 409).
* Feature: Added 9 new lead fields across DB (v1.3.0), REST API (create/patch/list/filters), admin UI, import/export, and backup/restore: country, contact_form_url, segment, priority_tier, icp_score, buying_signal, relevant_offer, outreach_channel, and confirmation_evidence.
* Feature: Isolated daily WhatsApp batches to BD mobile leads (excluding international, phone-less, and web_form leads), added an International / Web Form follow-up list with Country filter, and added Country and Outreach Channel filters on Leads.
* Feature: Added Leads by Country and Leads by Outreach Channel breakdown charts to the Dashboard and /rlm/v1/stats.
* Security: Automatically skipped phone-less (and non-BD for BD SMS gateways) leads during SMS/WhatsApp sending with explicit skipped reasons.
* Fix: Tightened desktop navigation tab spacing and added slim/hidden overflow scrollbar styling so all tabs fit on one line without a scrollbar on desktop while staying cleanly scrollable on narrow screens.

= December 28, 2026 (26.12.28) =
* Improvement: Updated the SMS Logs table: renamed Date to Date & Time, narrowed the Lead column, fixed Error / ID width to 120px, removed the Message column, and added an Action column with a view icon that opens the full message in a popup.
* Improvement: Split About and What's New into two separate top-level navigation tabs and admin submenus without sub-tabs.

= December 27, 2026 (26.12.27.3, 26.12.27.2, 26.12.27.1, 26.12.27) =
* Fix: Updated BDWebs SMS integration to use official HTTPS endpoints (smsapi.cloudex.top), documented parameters only, strict HTTP + JSON status (201) validation, real apiMessageId extraction (removed gw_legacy placeholder fallback), live-only balance verification returning null on failure, and no duplicate GET retry on network/timeout errors.
* Fix: Added an administrator-only SMS Logs cleanup action to mark failed or delete legacy gw_legacy "sent" entries while correcting matching lead activity notes and recalculating last_contact.
* Feature: Added an SMS Logs tab under Lead Manager -> Campaigns with status, source, category, date, and phone filters, plus an SMS Delivery Overview card on the Dashboard.
* Improvement: Campaign queue SMS dispatches (sent and failed) are now recorded in wp_rlm_sms_logs alongside REST API sends.
* Feature: Added SMS REST API endpoints under rlm/v1 (GET /sms/status, POST /sms/send with dry_run, opt-out enforcement, balance check, 5 req/min limit, and GET /sms/log).
* Fix: Fixed a fatal error when saving, updating, or deleting SMS API gateways in Settings (replaced undefined RLM_DB::log_activity call with RLM_Helpers::audit).
* Fix: Restored eSMS-compatible built-in BDWebs SMS send and balance endpoints so BDWebs SMS works out of the box with just username and password, matching eSMS.
* Improvement: Auto-fetched formatted live balances in the SMS APIs table, clarified BDWebs/MimSMS drawer labels and optional URL hints, and surfaced server error details on AJAX failures.

= December 26, 2026 (26.12.26) =
* Fix: Aligned the first and last date labels on the Last 30 Days Activity chart so they are no longer clipped at the left and right edges.

= December 25, 2026 (26.12.25.3, 26.12.25.2, 26.12.25.1, 26.12.25) =
* Fix: Removed a stray closing PHP tag in the dashboard template that caused the onboarding visibility assignment to render as raw text.
* Feature: Added lead tags, custom fields (up to 20), lead scoring (0-100 Hot/Warm/Cold), duplicate detection & merge, extended bulk actions, and drag-and-drop Kanban pipeline view.
* Feature: Added native Excel (.xlsx) export, JSON backup & merge-restore, campaign Retry Failed with delivery progress bar, daily follow-up email digest, and WordPress dashboard widget.
* Feature: Added auto lead capture integrations for Rafin Addons Pro Forms, Contact Form 7, WPForms, Elementor Pro Forms, WooCommerce orders, inbound REST webhook (/rlm/v1/webhook/form), and signed outbound webhooks with Test button.
* Feature: Added GDPR Privacy Tools exporter/eraser, Audit Log tab, Source Conversion report, and dismissible onboarding guide.
* Security: Added per-IP failed auth throttling, non-local HTTPS enforcement (rlm_api_require_https filter), and POST /rlm/v1/batch (legacy GET deprecated).
* Security: Changed unsubscribe GET links to a POST confirmation page and added RFC 8058 List-Unsubscribe-Post one-click header.
* Security: Sanitized remote Royal Hub team avatar color values to safe CSS color/gradient patterns.
* Security: Hardened Google Sheets CSV import with strict host allowlist (docs.google.com / *.googleusercontent.com), wp_safe_remote_get(), and 5 MB response limit.
* Security: Restricted Settings, API key management, SMS balance checks, and test emails to administrators (manage_options).
* Security: Required HTTPS with TLS verification (sslverify = true) for BDWebs SMS send and balance endpoints.
* Security: Prevented CSV import update mode from downgrading opt_out or protected statuses (opted_out / excluded).
* Security: Validated updater download URLs against trusted HTTPS GitHub hosts and added CSV upload limits (5 MB / 10,000 rows).

= 26.12.24.2 =
* Improvement: Updated About page to use the centralized Royal Hub Showcase client with 24h caching, offline fallback, live stats (26+ plugins, 13+ Laravel suites), promo banner support, and updated brand hero layout.

= December 24, 2026 (26.12.24.1, 26.12.24) =
* Fix: Restored clear dropdown chevron arrows on all select fields and DataTables length selector.
* Fix: Widened DataTables entries per page dropdown so numbers no longer collide with the arrow.
* Improvement: Unified control height (40px) across all inputs, selects, search fields, and buttons; removed WordPress core select width/line-height conflicts.
* Improvement: Moved Lead Manager admin menu directly above Comments (position 24).
* Improvement: Polished DataTables controls/pagination, Export CSV placement, non-stretched flex buttons, dashboard status bar colors, lead detail WhatsApp template spacing, and default newest-first lead ordering.
* Feature: Initial free release with lead CRUD, BD phone normalization, status pipeline, activity timeline, and KPI dashboard.
* Feature: Daily WhatsApp batch with rotating templates, manual wa.me links, and quick actions.
* Feature: CSV import with column mapping, Google Sheets CSV URL import, and UTF-8 BOM CSV export.
* Feature: Optional Bulk Email & Bulk SMS (eSMS-compatible providers) with queue throttling and compliance safeguards.
* Feature: REST API (rlm/v1) with hashed X-RLM-Key auth and rate limiting.
* Feature: Modern responsive UI with instant tabs, local DataTables, local SweetAlert2, GitHub auto-updater, and About/What's New page.
