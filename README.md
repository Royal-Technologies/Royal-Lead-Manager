# Royal Lead Manager

<p align="center">
  <img src="assets/images/banner-772x250.png" alt="Royal Lead Manager Banner" width="772">
</p>

<p align="center">
  <a href="https://github.com/Royal-Technologies/Royal-Lead-Manager"><img src="https://img.shields.io/badge/version-26.12.30.3-blue.svg" alt="Version"></a>
  <img src="https://img.shields.io/badge/Price-100%25%20Free%20Forever-brightgreen.svg" alt="100% Free">
  <a href="https://www.gnu.org/licenses/gpl-2.0.html"><img src="https://img.shields.io/badge/license-GPL--2.0%2B-green.svg" alt="License"></a>
  <img src="https://img.shields.io/badge/WordPress-6.0%2B-blue.svg" alt="WordPress">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-purple.svg" alt="PHP">
  <img src="https://img.shields.io/badge/Auto--Updates-GitHub%20Releases-success.svg" alt="Auto-Updates">
</p>

---

## 100% Free & Open Source

**Royal Lead Manager** is a free WordPress CRM and outreach plugin built by **[Royal Technologies](https://www.royaltechbd.com/)** for small businesses in Bangladesh and international outreach teams.

Collect and qualify leads (Bangladeshi or international), run safe **manual WhatsApp click-to-chat batches** with rotating templates, track replies, demos, and follow-ups, capture leads automatically from forms and WooCommerce, import/export via CSV, Excel (`.xlsx`), Google Sheets, or JSON backup, and optionally send compliant **Bulk Email** and **Bulk SMS** campaigns to opted-in contacts only.

> **WhatsApp Safety Policy:** This plugin **never** automates bulk WhatsApp sending, uses no unofficial WhatsApp APIs, and performs no scraping. Every WhatsApp button opens a standard `https://wa.me/<number>?text=...` click-to-chat link so you press Send manually — protecting your number from suspension.

---

## Features Overview

### Lead Management & CRM
- **6 custom database tables** (`DB v1.3.0`) created and upgraded via `dbDelta`: `wp_rlm_leads`, `wp_rlm_activities`, `wp_rlm_templates`, `wp_rlm_campaigns`, `wp_rlm_queue`, and `wp_rlm_sms_logs`.
- **Flexible phone & international lead support:**
  - Bangladeshi mobile numbers (`+880`, `00880`, `880`, `1XXXXXXXXX`, Bangla digits) normalize automatically to `01XXXXXXXXX`.
  - International numbers in **E.164** format (`+<countrycode>`, 7–15 digits) are supported alongside BD numbers.
  - Phone is **optional** when a website or email is provided; phone-less leads are deduplicated by normalized website domain (HTTP `409`).
- **Extended lead qualification fields:** `country`, `contact_form_url`, `segment`, `priority_tier`, `icp_score`, `buying_signal`, `relevant_offer`, `outreach_channel` (`whatsapp`, `sms`, `email`, `web_form`, `phone`), and `confirmation_evidence`.
- **Country-dependent Area filtering:** Selecting a country dynamically scopes Area filter options and Add/Edit Lead drawer suggestions, resetting or disabling Area when a country has no matching areas.
- **Organization & pipeline tools:**
  - Core statuses (`new`, `batch_given`, `contacted`, `replied`, `demo_booked`, `proposal_sent`, `client`, `excluded`, `opted_out`) plus custom statuses and customizable lead types in Settings.
  - Lead **tags**, up to **20 custom fields**, automatic **lead scoring** (`0–100`, Hot / Warm / Cold), **duplicate detection & safe merge**, and drag-and-drop **Kanban** pipeline view.
  - Extended bulk actions (status change, assign user, add/remove tags, set product/follow-up, delete, export CSV/XLSX).
- **Fast, self-hosted admin UI:** Instant AJAX/PJAX navigation with hover prefetch, client-side sub-tabs with hash persistence, right slide-over drawer modals, local **DataTables**, and local **SweetAlert2** (zero external CDNs).

### Daily WhatsApp Batch (Manual Click-to-Chat)
- Picks the next `N` eligible `new` leads (respects default batch size and product priority order).
- **Isolated to Bangladeshi mobile leads:** Automatically excludes international, phone-less, `web_form`, opted-out, and excluded leads (and reports how many were skipped).
- Transitions picked leads to `batch_given` so **leads never repeat** in future batches.
- Rotates WhatsApp templates across consecutive cards with quick actions: **Open WhatsApp**, **Sent** (`contacted`, `last_contact` today, `next_followup` +2 days, logs activity), **No WhatsApp**, **Replied**, and **Skip**.

### Templates & Placeholders
- Full CRUD for `whatsapp`, `email`, and `sms` templates.
- Placeholders: `{name}`, `{type}`, `{area}`, `{product}`, `{sender_name}`, `{company}`.
- Live sample preview, click-to-insert placeholder chips, and Bangla/Unicode SMS part counter (`70` chars single / `67` chars multipart; `160` / `153` for GSM-7).
- First activation seeds **5 starter Bangla templates** (3 WhatsApp, 1 Email, 1 SMS) with a polite, generic business tone and no pricing in the first message.

### Import, Export & Backup
- **CSV Upload** (`5 MB` / `10,000` rows max) with interactive column mapping, auto-matching hints, default fallback fields, skip/update duplicate handling (never downgrades `opt_out` or protected `opted_out`/`excluded` statuses), and detailed import report.
- **Google Sheets Import** via published HTTPS CSV URL with strict host allowlist (`docs.google.com` and `*.googleusercontent.com`), `wp_safe_remote_get()`, and a `5 MB` size limit.
- **CSV & Excel (`.xlsx`) Export** of all or filtered leads with UTF-8 BOM (for clean Bangla rendering in Excel) and spreadsheet formula-injection protection.
- **JSON Backup & Merge-Restore** (administrators only): exports plugin data safely with API keys, SMS credentials, and webhook secrets stripped, and restores without wiping existing records.

### Auto Lead Capture & Webhooks
- Built-in integrations (configurable under **Settings → Integrations**):
  - **Rafin Addons Pro — Form Widget** (`rafin_form_entry` + webhook action)
  - **Contact Form 7**
  - **WPForms**
  - **Elementor Pro Forms**
  - **WooCommerce Orders** (plus manual **Sync Past Orders Now**)
- **Inbound REST webhook:** `POST /wp-json/rlm/v1/webhook/form` (requires `X-RLM-Key`).
- **Outbound webhook:** Sends `lead_created` and `status_changed` events signed with HMAC-SHA256, including a **Send Test Webhook** button.

### Bulk Email Campaigns (Optional — Default: Off)
- Enable under **Settings → Bulk Email**.
- Segments by `type`, `product`, `status`, and `area`; strictly excludes `opt_out = 1`, `opted_out`, and `excluded` leads.
- Sends through `wp_mail()` (compatible with Royal SMTP or any SMTP plugin) with a dedicated-subdomain SPF/DKIM/DMARC deliverability warning.
- WP-Cron queue processor (`rlm_five_minutes`) enforces `throttle_per_hour`, shows a delivery progress bar, supports **Retry Failed**, and auto-excludes leads after **3 failed sends**.
- Signed HMAC-SHA256 unsubscribe links show a **POST confirmation page** on `GET` (preventing scanner-triggered opt-outs) and support **RFC 8058** `List-Unsubscribe-Post` one-click unsubscribes.
- Administrator-only test email sending before campaign launch.

### Bulk SMS Campaigns & SMS Logs (Optional — Default: Off)
- Enable under **Settings → Bulk SMS (eSMS)**.
- **Multi-gateway management** with priority ordering, active/inactive toggle, automatic fallback, and live balance fetching:
  - **Generic HTTP API** (custom URL, GET/POST, form/JSON, parameter mapping, extra static params, custom balance URL)
  - **Alpha SMS** (`sms.net.bd`) + live balance check
  - **MimSMS** (`api.mimsms.com`) + live balance check
  - **BDWebs SMS** (official HTTPS `smsapi.cloudex.top` endpoint, documented parameters only, automatic Bangla Unicode flags, strict HTTP/JSON `201` confirmation, real `apiMessageId` tracking, live balance check returning `null` on failure)
  - **GreenWeb SMS** (`greenweb.com.bd`)
  - **SMSQ** (`smsq.com.bd`)
- Automatically skips opted-out, excluded, phone-less, and non-Bangladeshi numbers on BD SMS gateways with explicit skip reasons.
- **SMS Logs** tab under **Campaigns**: records both REST API and campaign queue dispatches in `wp_rlm_sms_logs`, supports status/source/category/date/phone filters, popup view for full messages, and an administrator-only cleanup tool for legacy `gw_legacy` entries.
- BTRC compliance notice included (approved Sender ID / Masking, no purchased/unknown lists, manual opt-out marking).

### Dashboard, Follow-ups, Privacy & Audit
- KPI overview, inline SVG **Last 30 Days Activity** chart, breakdowns by **Status**, **Product**, **Type**, **Country**, and **Outreach Channel**, **SMS Delivery Overview** card, and **Source Conversion** report.
- **Follow-ups** screen with overdue/today/upcoming views, **International / Web Form** queue with Country filter, one-click Done / Reschedule / WhatsApp / Email / Call actions, optional **daily follow-up reminder email digest**, and a **WordPress Dashboard widget**.
- **GDPR Privacy Tools** personal data exporter and eraser, **Audit Log** tab (settings, API keys, gateways, backups, SMS sends), and dismissible onboarding guide.

### GitHub Auto-Updates, About & What's New
- Built-in updater (`includes/class-rlm-updater.php`) pulling releases from GitHub with trusted HTTPS host validation, plugin banners (`772x250`, `1544x500`), icons (`128x128`, `256x256`), 12-hour transient cache, and a manual **Check for Updates** link.
- Separate top-level **About** (powered by the Royal Hub Showcase client) and **What's New** screens.
- **Same-day changelog grouping:** Multiple releases on the same calendar date are grouped under **one day block showing only the latest version of that day**.

---

## Installation

### Option 1: From GitHub Releases (Recommended)
1. Download `royal-lead-manager.zip` from [GitHub Releases](https://github.com/Royal-Technologies/Royal-Lead-Manager/releases).
2. Go to **Plugins → Add New → Upload Plugin** in WordPress Admin.
3. Upload `royal-lead-manager.zip`, click **Install Now**, then **Activate**.
4. Open **Lead Manager** in the admin sidebar.

### Option 2: Manual / Git Clone
```bash
cd wp-content/plugins/
git clone https://github.com/Royal-Technologies/Royal-Lead-Manager.git royal-lead-manager
```
Activate **Royal Lead Manager** under **Plugins**.

### Requirements
- WordPress `6.0+`
- PHP `7.4+`
- MySQL `5.7+` / MariaDB `10.3+`

---

## REST API Documentation (`rlm/v1`)

**Base URL:**
```text
https://your-site.com/wp-json/rlm/v1/
```

**Authentication Header (required on every request):**
```text
X-RLM-Key: rlm_your_generated_key
```

### Multiple Named API Keys
- Manage keys in **Lead Manager → Settings → REST API** (administrators only).
- Create **multiple active keys** with descriptive names (e.g. `Rahim`, `n8n Automation`, `Mobile App`).
- Each full key is displayed **once** upon creation with a one-click **Copy Key** button and stored securely as an **HMAC-SHA256** hash.
- **Rename** or **Revoke** any individual key anytime without affecting other active keys.
- Any existing single API key from earlier versions is automatically preserved as **`Legacy API Key`** with zero downtime (click **Rename** to label it).
- Each key tracks **Last Used** time independently (throttled to one write every 5 minutes in a separate transient to avoid option contention).

### Security & Rate Limiting
- **HTTPS enforced** on non-local sites (filterable via `rlm_api_require_https`).
- **Failed-auth throttling** per client IP (`10` failed attempts per 60 seconds returns HTTP `429`).
- **Per-key rate limit:** Fixed 60-second window (configurable in Settings, default `60 req/min`).
- **Stricter SMS send limit:** `POST /sms/send` is limited to `5 req/min` per key (filterable via `rlm_api_sms_rate_limit`).

### Endpoints

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/leads` | List/filter & paginate leads (`search`, `type`, `product`, `status`, `whatsapp_status`, `area`, `country`, `segment`, `priority_tier`, `outreach_channel`, `has_phone`, `followup_filter`, `opt_out`, `orderby`, `order`, `page`, `per_page`) |
| `POST` | `/leads` | Create a lead. Validates BD or E.164 phone; requires website or email if phone is empty; rejects duplicates by phone or normalized website domain (`409`) |
| `GET` | `/leads/{id}` | Retrieve a single lead plus latest 50 activities (`404` if missing) |
| `PATCH` | `/leads/{id}` | Update partial or full lead fields |
| `POST` | `/leads/{id}/activity` | Append an activity entry (`type`, `body`) |
| `POST` | `/batch` | Pick next `N` eligible BD mobile `new` leads (marks `batch_given`, returns rotating `message` and `wa.me` URLs + `skipped`). Legacy `GET /batch` remains with deprecation headers |
| `GET` | `/stats` | Return dashboard KPIs, Status/Product/Type/Country/Outreach Channel breakdowns, and 30-day activity series |
| `POST` | `/webhook/form` | Ingest generic form webhook payloads (including Rafin Addons Pro Webhook action) |
| `GET` | `/sms/status` | Check SMS gateway enabled status, sender ID, and live balance (`null` when unavailable) |
| `POST` | `/sms/send` | Send SMS to `lead_ids` and/or `phones` (supports `dry_run`, `allow_repeat`, `category`, deduplication, opt-out/excluded/non-BD skip checks, balance enforcement, max `100` unique recipients/req, `5 req/min`) |
| `GET` | `/sms/log` | Paginated SMS send logs (filter by `date_from`, `date_to`, `category`, `status`, `phone`, `lead_id`) |

### Example `curl` Commands
```bash
# List leads filtered by country and outreach channel
curl -H "X-RLM-Key: rlm_YOUR_KEY" \
  "https://your-site.com/wp-json/rlm/v1/leads?country=Bangladesh&outreach_channel=whatsapp&per_page=10"

# Create a lead (phone is optional when website or email is supplied)
curl -X POST -H "X-RLM-Key: rlm_YOUR_KEY" -H "Content-Type: application/json" \
  -d '{"name":"Model High School","phone":"+880 1711-000000","type":"school","country":"Bangladesh","area":"Mirpur"}' \
  "https://your-site.com/wp-json/rlm/v1/leads"

# Pull next non-repeating WhatsApp batch (POST recommended)
curl -X POST -H "X-RLM-Key: rlm_YOUR_KEY" \
  "https://your-site.com/wp-json/rlm/v1/batch?count=20"

# Dry-run SMS send check
curl -X POST -H "X-RLM-Key: rlm_YOUR_KEY" -H "Content-Type: application/json" \
  -d '{"lead_ids":[1,2],"message":"Hello from Royal Technologies","dry_run":true}' \
  "https://your-site.com/wp-json/rlm/v1/sms/send"
```

---

## Security & Privacy
- Custom capability `manage_rlm_leads` assigned to `administrator` on activation; sensitive actions (Settings, API keys, SMS gateways/balance, test emails, backup/restore, SMS log cleanup) require `manage_options`.
- Nonce verification on every form submission, export URL, and AJAX request.
- Strict input sanitization, output escaping, and `$wpdb->prepare()` prepared SQL queries.
- HMAC-SHA256 hashed API keys verified via constant-time `hash_equals()` across all stored keys; plaintext keys are shown once and never stored or exported in backups.
- Deactivation always preserves data. Uninstall drops custom tables and options **only** if **Delete all plugin tables and settings when uninstalling** is enabled under **Settings → Safety & Data**.

---

## Internationalization (i18n)
All UI strings, notices, and error messages are written in English and wrapped in WordPress gettext functions using text domain `royal-lead-manager`. A translation template is provided at `languages/royal-lead-manager.pot`. *(Only the 5 initial starter templates seeded on first activation are in Bangla per product specification.)*

---

## Testing Checklist
- [ ] **Activation & schema:** Activates cleanly; creates all 6 `wp_rlm_*` tables (`DB v1.3.0`); seeds 5 starter Bangla templates once; grants `manage_rlm_leads` to administrator.
- [ ] **Phone & international leads:** Verify BD numbers normalize to `01XXXXXXXXX`, E.164 numbers (`+14155550199`) validate cleanly, phone-less leads require website or email, and duplicate phone/domain returns HTTP `409`.
- [ ] **Country/Area filter & batch isolation:** Verify Area dropdown/suggestions follow Country, daily WhatsApp batch selects BD mobile leads only, and International / Web Form leads appear under **Follow-ups**.
- [ ] **Multiple named API keys:** Verify legacy single key stays active as `Legacy API Key`, creating named keys preserves existing keys, renaming works, revoking 1 key disables only that key (and permanently removes revoked legacy key), and rate limiting returns `429`.
- [ ] **Import/export & backups:** Test CSV upload (skip/update preserving `opt_out`/`opted_out`/`excluded`), Google Sheets allowlist, `.xlsx`/CSV formula safety, and JSON backup scrubbing of secrets/API keys.
- [ ] **Email & SMS safety:** Verify GET unsubscribe shows POST confirmation, RFC 8058 one-click works, 3-fail auto-excludes leads, `POST /sms/send` dry-run/opt-out/non-BD skip checks work, and SMS logs record real sends only.

---

## Changelog

*Multiple releases published on the same calendar day are grouped into one day block showing only the latest version of that day.*

### December 30, 2026 (`26.12.30.3`)
- **Feature:** Added support for multiple named REST API keys with individual Rename and Revoke actions, one-click key copy, throttled per-key last-used tracking, and seamless preservation of any existing single API key as a `Legacy API Key`.
- **Improvement:** Made the Area filter and Add/Edit Lead drawer area suggestions dependent on the selected Country, placed Country and Area side-by-side (Country first), and automatically reset or disabled Area when a country has no matching areas.
- **Feature:** Made lead phone optional with international E.164 support (`+<countrycode>`, 7–15 digits) alongside BD numbers, required website or email when phone is empty, and deduplicated phone-less leads by normalized website domain (HTTP `409`).
- **Feature:** Added 9 new lead fields across DB (`v1.3.0`), REST API, admin views, import/export, and backup/restore (`country`, `contact_form_url`, `segment`, `priority_tier`, `icp_score`, `buying_signal`, `relevant_offer`, `outreach_channel`, `confirmation_evidence`).
- **Feature:** Isolated daily WhatsApp batches to BD mobile leads, added an International / Web Form follow-up list with Country filter, added Country and Outreach Channel filters on Leads, and added Country & Outreach Channel charts on the Dashboard and `/rlm/v1/stats`.
- **Security:** Automatically skipped phone-less (and non-BD on BD SMS gateways) leads during SMS/WhatsApp sending with explicit skip reasons.
- **Fix:** Tightened desktop navigation tab spacing and overflow scrollbar styling so all tabs fit cleanly on one line on desktop while staying scrollable on narrow screens.

### December 28, 2026 (`26.12.28`)
- **Improvement:** Updated the SMS Logs table: renamed Date to Date & Time, narrowed Lead column, fixed Error / ID width to `120px`, removed the Message column, and added an Action view icon opening the full message in a popup.
- **Improvement:** Split **About** and **What's New** into two separate top-level navigation tabs and admin submenus.

### December 27, 2026 (`26.12.27.3`)
- **Fix:** Updated BDWebs SMS integration to use official HTTPS endpoints (`smsapi.cloudex.top`) and documented parameters only, with strict HTTP + JSON status `201` confirmation, real `apiMessageId` tracking, live-only balance returning `null` on failure, and no duplicate GET retries on network/timeout errors.
- **Fix:** Added an administrator-only cleanup banner on **Campaigns → SMS Logs** to mark failed or delete legacy `gw_legacy` sent logs while correcting affected lead activity notes and recalculating `last_contact`.
- **Feature:** Added an **SMS Logs** tab under **Campaigns** with filters, a Dashboard **SMS Delivery Overview** card, and queue SMS logging in `wp_rlm_sms_logs`.
- **Feature:** Added SMS REST API endpoints (`GET /sms/status`, `POST /sms/send`, `GET /sms/log`) with `dry_run`, deduplication, opt-out protection, balance enforcement, and `5 req/min` rate limiting.
- **Fix:** Fixed a fatal error when saving/updating/deleting SMS gateways (`RLM_Helpers::audit`), restored built-in BDWebs defaults, auto-fetched formatted live balances, and surfaced server error details on AJAX failures.

### December 26, 2026 (`26.12.26`)
- **Fix:** Aligned the first and last date labels on the **Last 30 Days Activity** chart so they are no longer clipped at the edges.

### December 25, 2026 (`26.12.25.3`)
- **Fix:** Removed a stray closing PHP tag in the dashboard template that caused the onboarding visibility assignment to render as raw text.
- **Feature:** Added tags, custom fields (up to 20), lead scoring (`0–100` Hot/Warm/Cold), duplicate detection & merge, extended bulk actions, drag-and-drop Kanban pipeline, native `.xlsx` export, JSON backup & restore, campaign Retry Failed with progress bar, daily follow-up email digest, and WP Dashboard widget.
- **Feature:** Added auto lead capture for Rafin Addons Pro Forms, Contact Form 7, WPForms, Elementor Pro Forms, WooCommerce orders, inbound `/rlm/v1/webhook/form`, signed outbound webhooks with Test button, GDPR Privacy Tools, Audit Log tab, Source Conversion report, and dismissible onboarding guide.
- **Security:** Hardened REST API (per-IP failed auth throttling, non-local HTTPS enforcement, `POST /batch`), unsubscribe flow (POST confirmation + RFC 8058), Google Sheets import (host allowlist + `5 MB` cap), admin-only `manage_options` restrictions, BDWebs TLS verification, CSV opt-out protection, and updater download host validation.

### December 24, 2026 (`26.12.24.1`)
- **Fix:** Restored visible SVG dropdown chevron arrows and widened the DataTables entries-per-page dropdown.
- **Improvement:** Unified `40px` control heights, moved top-level Lead Manager menu to position `24`, polished DataTables/dashboard/template layouts, and preserved newest-first default lead ordering.
- **Feature:** Initial public free release of Royal Lead Manager with lead CRUD, BD phone normalization, daily manual WhatsApp batch with rotating templates, CSV & Google Sheets import/export, optional Bulk Email & eSMS-compatible Bulk SMS campaigns, REST API (`rlm/v1`), local DataTables/SweetAlert2, GitHub auto-updater, and About / What's New screens.

---

## Developer & Contact

<div align="center">

<h3>Royal Technologies</h3>
<p><em>Professional Web Development, WordPress Plugins &amp; Software Solutions</em></p>

<table>
  <tr>
    <th align="left">Address</th>
    <td align="left">D - 408, Housing Estate, Kushtia - 7000, Bangladesh</td>
  </tr>
  <tr>
    <th align="left">Email</th>
    <td align="left"><a href="mailto:info@royaltechbd.com">info@royaltechbd.com</a></td>
  </tr>
  <tr>
    <th align="left">Website</th>
    <td align="left"><a href="https://www.royaltechbd.com/">https://www.royaltechbd.com/</a></td>
  </tr>
  <tr>
    <th align="left">Phone</th>
    <td align="left"><a href="tel:01552333272">01552333272</a></td>
  </tr>
</table>

</div>

## License
GPL-2.0-or-later — Made with care by **[Royal Technologies](https://www.royaltechbd.com/)**.
