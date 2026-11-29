# UA Promo Publisher

UA Promo Publisher manages promotion destinations, campaign outreach and publication results from WordPress.

## Features

- Resource directory with category, destination URL, contact email and contact person.
- Per-resource and bulk URL checks with HTTP status, diagnostic message and last-checked date.
- Clear green **Verified** state for successful link checks; restricted and failed checks are distinguished.
- Campaign creation with project link, email subject and message templates.
- Per-resource personalized email outreach through WordPress `wp_mail()`.
- Queue sends in small batches (5 emails per run) and schedules subsequent batches through WP-Cron.
- Retry failed email handoffs without resending messages already marked as sent.
- Separate email and publication statuses for every resource.
- Per-resource report: published, rejected, pending/action required, email sent or email failed.
- Published URL opens in a new browser tab; moderator response/rejection reason is retained.
- Ukrainian and English administration interface.
- Optional UA Project Manager Pay Box checkout integration.
- GitHub Releases updater using the stable latest-download ZIP URL.

## Installation

1. Download the ZIP from [GitHub Releases](https://github.com/portallcomua/ua-promo-publisher/releases/latest).
2. In WordPress open **Plugins → Add New Plugin → Upload Plugin**.
3. Upload `ua-promo-publisher.zip`, install and activate.
4. Open **Promo Publisher → Resources** and add contact email addresses where appropriate.

## Campaign and mailing workflow

1. Add resources and their legitimate business/editorial contact addresses.
2. Check individual links or run a bulk check. Review each result, HTTP status and diagnostic.
3. Create a campaign, select destinations, and compose the email subject/body. Available placeholders:
   - `{contact_name}`
   - `{site_name}`
   - `{project_name}`
   - `{project_url}`
   - `{resource_url}`
4. Review the selected recipients and start the mailing. WordPress sends at most five messages per queue run; WP-Cron schedules further batches.
5. Review the report for every resource. Email handoff and publication result are separate. Update each publication to **Published**, **Rejected**, or a pending state, add the published URL and moderator response.
6. Published URLs open in a new tab from the report.

**Important:** A successful `wp_mail()` result means WordPress handed the message to its configured mail transport. It does not prove inbox delivery. Configure a reliable SMTP/mail transport and test it before a campaign. Use only relevant, legitimate contact addresses and comply with applicable privacy, anti-spam and site-specific rules. The plugin does not bypass CAPTCHA, login, moderation or submission restrictions, and does not automatically publish content to third-party sites.

## UA Project Manager

UA Project Manager code is not modified by this plugin release. A deeper shared contacts-and-mailings integration can be completed after the manager's current code work is finished.

## Updating

Updates are delivered through GitHub Releases and WordPress's native updater. Use **Dashboard → Updates** or the manual check on the plugin settings page.

Stable package URL:

`https://github.com/portallcomua/ua-promo-publisher/releases/latest/download/ua-promo-publisher.zip`

Existing resources, campaigns and reports are preserved during updates; the database schema is upgraded in the background on the next WordPress admin request.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- WP-Cron enabled or a real server cron calling wp-cron.php
- A working WordPress mail transport (SMTP recommended)

## Author

UAServer — https://uaserver.pp.ua
