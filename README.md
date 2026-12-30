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

**Royal Lead Manager** is a complete, production-ready WordPress CRM and outreach plugin built by **[Royal Technologies](https://www.royaltechbd.com/)** specifically for small businesses in Bangladesh (schools, clinics, shops, agencies, and service providers).

Collect leads, normalize Bangladeshi phone numbers (`01XXXXXXXXX`), run safe **manual WhatsApp outreach batches** with rotating templates, track replies, demos, and follow-ups, import/export via CSV or Google Sheets, and optionally send compliant **Bulk Email** and **Bulk SMS** campaigns to opted-in contacts only.

> **WhatsApp Safety Policy:** This plugin **never** automates bulk WhatsApp sending, uses no unofficial APIs, and performs no scraping. Every WhatsApp button opens a standard `https://wa.me/8801XXXXXXXXX?text=...` click-to-chat link so you press Send manually — protecting your number from suspension.

---

## Features Overview

### Lead Management & CRM
- Custom database tables created via `dbDelta` on activation (`wp_rlm_leads`, `wp_rlm_activities`, `wp_rlm_templates`, `wp_rlm_campaigns`, `wp_rlm_queue`).
- Unique Bangladeshi phone enforcement: automatically converts Bangla digits, strips spaces/dashes/`+880`/`880`/`00880`, normalizes to `01XXXXXXXXX`, and blocks duplicates at both validation and database index level.
- Extensible status pipeline: `new`, `batch_given`, `contacted`, `replied`, `demo_booked`, `proposal_sent`, `client`, `excluded`, `opted_out` (plus custom statuses in Settings).
- Extensible lead types (`school`, `clinic`, `shop`, `other`, customizable).
- Modern responsive UI with local **DataTables** (search, sort, pagination, bulk actions: change status, assign user, delete, export CSV).
- Full lead detail view with contact info, quick WhatsApp/Call/Email actions, quick status/follow-up/opt-out updater, and chronological **Activity Timeline**.
- Local **SweetAlert2** dialogs and toasts for saves, confirmations, test emails, SMS balance checks, and API key alerts.
- Instant client-side **tab switching** with URL hash persistence (no unnecessary reloads).
- **Zero external CDNs:** SweetAlert2 and DataTables are bundled locally under `assets/lib/`.

### Daily WhatsApp Batch (Manual Click-to-Chat)
- Picks the next `N` leads with status `new` (configurable default batch size and product priority order).
- Immediately transitions picked leads to `batch_given` so **batch leads never repeat in any future batch**.
- Rotates WhatsApp templates across consecutive cards so sequential leads do not receive identical text.
- Quick actions on every card: **Open WhatsApp**, **Sent** (sets status `contacted`, `last_contact` today, `next_followup` +2 days, logs activity), **No WhatsApp** (sets `whatsapp_status = no`), **Replied** (`status = replied`, `whatsapp_status = yes`), and **Skip**.

### Templates & Placeholders
- Full CRUD for `whatsapp`, `email`, and `sms` templates.
- Supported placeholders: `{name}`, `{type}`, `{area}`, `{product}`, `{sender_name}`, `{company}`.
- Live sample preview and click-to-insert placeholder chips.
- Automatic Bangla / Unicode SMS character & part counter (`70` chars single / `67` chars multipart; `160` / `153` for GSM-7).
- Activation seeds **5 starter Bangla templates** (3 WhatsApp, 1 Email, 1 SMS) with a polite, generic business tone and no pricing in the first message.

### Import & Export
- **CSV Upload** with interactive **Column Mapping** screen, auto-matching hints, duplicate handling (`skip` or `update`), default fallback fields, and detailed import report (`added`, `updated`, `skipped`, `failed`, row error log).
- **Google Sheets Import** via published HTTPS CSV URL (also auto-converts standard Sheets URLs to `/export?format=csv`).
- **CSV Export** of all or filtered leads with UTF-8 BOM (so Microsoft Excel displays Bangla cleanly) and spreadsheet formula-injection protection.

### Bulk Email Campaigns (Optional — Default: Off)
- Enable under **Settings → Bulk Email**.
- Segment by `type`, `product`, `status`, and `area`. Strictly excludes `opt_out = 1`, `excluded`, and `opted_out` leads.
- Uses `wp_mail()` so **Royal SMTP** or any SMTP plugin handles delivery.
- **Deliverability note:** Use a dedicated subdomain (e.g. `mail.example.com`) with SPF, DKIM, and DMARC configured — never your primary domain for bulk outreach.
- WP-Cron queue processor (`rlm_five_minutes`) respects `throttle_per_hour`.
- Every email appends a **signed HMAC-SHA256 unsubscribe footer link** (`?rlm_unsubscribe=TOKEN`) and `List-Unsubscribe` header. Clicking marks `opt_out = 1` and `status = opted_out` and displays a confirmation page.
- Automatic bounce/failure handling: leads reaching **3 failed sends** are auto-excluded (`status = excluded`).
- Test send to admin email before launching.
- Campaign report: `total`, `pending`, `sent`, `failed`, `bounced`, `unsubscribed`.

### Bulk SMS Campaigns (Optional — Default: Off, eSMS-Compatible)
- Enable under **Settings → Bulk SMS (eSMS)**.
- Native presets compatible with `D:\laragon\www\esms` Bangladesh SMS drivers:
  - **Generic HTTP API** (custom endpoint, GET/POST, form/JSON, custom param mapping, extra static params, custom balance URL)
  - **Alpha SMS** (`sms.net.bd`) + live balance check
  - **MimSMS** (`api.mimsms.com`) + live balance check
  - **BDWebs SMS** (`bdwebs.com`) with automatic Bangla Unicode flags (`type=unicode`, `unicode=1`, `coding=2`) + live balance check
  - **GreenWeb SMS** (`greenweb.com.bd`)
  - **SMSQ** (`smsq.com.bd`)
- Bangla Unicode counter (70 chars/part), estimated total SMS parts, and cost estimate when per-SMS price is set.
- Compliance notice regarding BTRC rules, approved Sender ID/Masking, never sending to unknown/purchased lists, and manual opt-out marking.

### Dashboard, Follow-ups & Reports
- KPI cards: Total Leads, New, Contacted, Replied, Demos Booked, Clients Won, Follow-ups Due Today (+ overdue badge), WhatsApp Yes / No (+ unknown).
- **Last 30 Days Activity** chart rendered with inline SVG (no external chart library).
- Breakdown bars by Status, Product, and Type.
- Follow-ups screen: overdue and due today first, one-click WhatsApp, Email, Call, Done, and Reschedule.

### GitHub Auto-Updates & About / What's New
- Built-in updater (`includes/class-rlm-updater.php`) pulling updates directly from **GitHub Releases** and `royal-lead-manager.json` with plugin banners (`772x250`, `1544x500`) and icons (`128x128`, `256x256`).
- Supports WordPress background auto-updates, 12-hour transient cache, SSL verification, extracted folder normalization, and manual **Check for Updates** link on the Plugins screen.
- **About & What's New** page showcasing Royal Technologies (`https://www.royaltechbd.com/`) and a **same-day grouped Changelog** (multiple releases on the same date such as `26.12.24`, `26.12.24.1` are grouped as **1 day**).

---

## Installation

### Option 1: From GitHub Releases (Recommended)
1. Download `royal-lead-manager.zip` from [GitHub Releases](https://github.com/Royal-Technologies/Royal-Lead-Manager/releases).
2. In WordPress Admin, navigate to **Plugins → Add New → Upload Plugin**.
3. Upload `royal-lead-manager.zip`, click **Install Now**, then **Activate**.
4. Open **Lead Manager** in the admin sidebar.

### Option 2: Manual / Git Clone
```bash
cd wp-content/plugins/
git clone https://github.com/Royal-Technologies/Royal-Lead-Manager.git royal-lead-manager
```
Activate **Royal Lead Manager** inside WordPress Admin → **Plugins**.

### Requirements
- WordPress `6.0+`
- PHP `7.4+`
- MySQL `5.7+` / MariaDB `10.3+`

---

## REST API Documentation (`rlm/v1`)

Generate named API keys in **Lead Manager → Settings → REST API**. You can create multiple active keys (one per person, script, or app), rename any key, and revoke individual keys anytime without affecting others. Each key is displayed once upon creation with a one-click Copy button and stored using HMAC-SHA256 hashing. Any previously generated single API key is automatically preserved as a `Legacy API Key` (click **Rename** to label it). Last-used timestamps are tracked per key (throttled every 5 minutes).

**Base URL:**
```
https://your-site.com/wp-json/rlm/v1/
```

**Authentication Header (required on every request):**
```
X-RLM-Key: rlm_your_generated_key
```

**Rate Limiting:** Fixed 60-second window per key (configurable in Settings, default `60 req/min`). Exceeding the limit returns HTTP `429`.

### Endpoints

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/leads` | Filter & paginate leads (`search`, `type`, `product`, `status`, `whatsapp_status`, `area`, `opt_out`, `orderby`, `order`, `page`, `per_page`) |
| `POST` | `/leads` | Create a new lead. Validates BD phone (`422`) and rejects duplicates (`409`) |
| `GET` | `/leads/{id}` | Retrieve a single lead plus latest 50 activities (`404` if missing) |
| `PATCH` | `/leads/{id}` | Update partial or full lead fields |
| `POST` | `/leads/{id}/activity` | Append an activity (`type`: `note`, `status_change`, `message_sent`, `email_sent`, `sms_sent`, `call`, `demo`; `body`) |
| `GET` | `/batch?count=20` | Pick next `N` `new` leads (transitions to `batch_given` so they never repeat), optional `product` filter, returns rotating `message` and `whatsapp_url` |
| `GET` | `/stats` | Return dashboard KPIs, breakdowns, and 30-day activity series |

### Example `curl` Commands
```bash
# List leads
curl -H "X-RLM-Key: rlm_YOUR_KEY" \
  "https://your-site.com/wp-json/rlm/v1/leads?status=new&per_page=10"

# Create a lead
curl -X POST -H "X-RLM-Key: rlm_YOUR_KEY" -H "Content-Type: application/json" \
  -d '{"name":"Model High School","phone":"+880 1711-000000","type":"school","area":"Mirpur"}' \
  "https://your-site.com/wp-json/rlm/v1/leads"

# Add activity
curl -X POST -H "X-RLM-Key: rlm_YOUR_KEY" -H "Content-Type: application/json" \
  -d '{"type":"call","body":"Spoke with principal, demo requested."}' \
  "https://your-site.com/wp-json/rlm/v1/leads/1/activity"

# Pull next batch of 20
curl -H "X-RLM-Key: rlm_YOUR_KEY" \
  "https://your-site.com/wp-json/rlm/v1/batch?count=20"
```

---

## Security & Privacy
- Custom capability `manage_rlm_leads` assigned to `administrator` on activation.
- Nonce verification on every admin POST form, GET CSV export, and AJAX endpoint.
- Strict input sanitization, output escaping, and `$wpdb->prepare()` prepared statements.
- No external requests except your configured SMS gateway, balance check, Google Sheets CSV import, and GitHub update check.
- Deactivation preserves all data. Uninstall drops tables and options **only** if you check **Delete all plugin tables and settings when uninstalling** in Settings.

---

## Internationalization (i18n)
All UI labels, messages, and notices are written in English and wrapped in gettext calls under text domain `royal-lead-manager`. A complete translation template is included at `languages/royal-lead-manager.pot` for Bangla (`bn_BD`) or any other language.

---

## Test Checklist
- [ ] **Activation:** Plugin activates cleanly; all 5 `wp_rlm_*` tables are created; 5 default Bangla templates (3 WhatsApp, 1 Email, 1 SMS) are seeded once; `manage_rlm_leads` capability added to administrator.
- [ ] **Import with duplicates:** Upload a CSV containing `+8801711-000000`, `01711000000`, invalid phone `12345`, and missing name rows. Verify column mapping works, **Skip** reports duplicate skipped and invalid failed, and **Update** updates existing fields without creating duplicate rows.
- [ ] **Batch flow:** Create 5 `new` leads, generate a batch of 3. Verify 3 cards show rotating templates, their status becomes `batch_given`, clicking **Sent** sets `contacted` + `last_contact` today + `next_followup` +2 days + logs activity, and generating another batch never repeats the first 3 leads.
- [ ] **WhatsApp link format:** Inspect batch card button href; confirm format `https://wa.me/8801XXXXXXXXX?text=<url-encoded message>` opens in a new tab with no auto-send.
- [ ] **Unsubscribe flow:** Send a test/campaign email to a test lead, click the signed unsubscribe link; verify confirmation page renders, `opt_out = 1`, `status = opted_out`, tampered token returns HTTP `400`, and subsequent campaigns skip that lead.
- [ ] **Queue throttle & auto-exclude:** Create a campaign with `throttle_per_hour = 2` and 5 recipients; trigger **Process Queue Now** twice within 1 hour and verify at most 2 sends occur. Force 3 failures for one lead and verify status auto-changes to `excluded`.
- [ ] **API auth failure & success:** Request `/wp-json/rlm/v1/leads` with missing/wrong `X-RLM-Key` → verify `401`. Generate key in Settings, send valid header → verify `200`, duplicate `POST /leads` → `409`, invalid phone → `422`, exceeding rate limit → `429`.

---

## Changelog

*Multiple releases published on the same calendar day (e.g. `26.12.24`, `26.12.24.1`) are grouped together under one day.*

### December 30, 2026 (`26.12.30.3`, `26.12.30.2`, `26.12.30.1`, `26.12.30`)
- **Feature:** Added support for multiple named REST API keys with individual Rename and Revoke actions, one-click key copy, throttled per-key last-used tracking, and seamless preservation of any existing single API key as a `Legacy API Key`.
- **Improvement:** Made the Area filter and Add/Edit Lead drawer area suggestions dependent on the selected Country, placed Country and Area side-by-side, and reset/disabled Area when a country has no matching areas.
- **Feature:** Made lead phone optional with international E.164 support alongside BD numbers, required website or email when phone is empty, added 9 new lead fields (DB v1.3.0), isolated daily WhatsApp batches to BD mobile leads, added International / Web Form follow-ups and Country/Channel charts, and skipped phone-less / non-BD numbers during SMS/WhatsApp sending.
- **Fix:** Tightened desktop navigation tab spacing and overflow scrollbar styling so all tabs fit cleanly on one line.

### December 25, 2026 (`26.12.25.1`, `26.12.25`)
- **Security:** Added per-IP failed auth throttling, non-local HTTPS enforcement (`rlm_api_require_https` filter), and `POST /rlm/v1/batch` (legacy `GET` deprecated).
- **Security:** Changed unsubscribe `GET` links to a `POST` confirmation page and added RFC 8058 `List-Unsubscribe-Post` one-click header support.
- **Security:** Sanitized remote Royal Hub team avatar color values to safe CSS color/gradient patterns.
- **Security:** Hardened Google Sheets CSV import with strict host allowlist (`docs.google.com` / `*.googleusercontent.com`), `wp_safe_remote_get()`, and 5 MB response limit.
- **Security:** Restricted Settings, API key management, SMS balance checks, and test emails to administrators (`manage_options`).
- **Security:** Required HTTPS with TLS verification (`sslverify = true`) for BDWebs SMS send and balance endpoints.
- **Security:** Prevented CSV import update mode from downgrading `opt_out` or protected statuses (`opted_out`, `excluded`).
- **Security:** Validated updater download URLs against trusted HTTPS GitHub hosts and added CSV upload limits (5 MB / 10,000 rows).

### December 24, 2026 (`26.12.24`)
- **Feature:** Initial public free release of Royal Lead Manager with full lead CRUD, BD phone normalization, duplicate detection, status pipeline, and activity timeline.
- **Feature:** Today's WhatsApp Batch screen with rotating templates, manual `wa.me` links, and quick Sent / No WhatsApp / Replied / Skip actions.
- **Feature:** CSV import with column mapping, duplicate skip/update report, Google Sheets published CSV URL import, and UTF-8 BOM CSV export.
- **Feature:** Optional Bulk Email (WP-Cron throttle, `wp_mail`, signed unsubscribe link, 3-fail auto-exclude) and optional Bulk SMS (eSMS-compatible drivers: Alpha SMS, MimSMS, BDWebs, GreenWeb, SMSQ, and Generic HTTP API; Bangla 70-char part counter & cost estimate).
- **Feature:** REST API (`rlm/v1`) with HMAC-hashed `X-RLM-Key` auth, per-key rate limiting, and 7 endpoints.
- **Feature:** Modern responsive admin UI with instant tab switching, local DataTables, local SweetAlert2, inline SVG 30-day activity chart, GitHub auto-updater with banners/icons, and About & What's New spotlight page.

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
