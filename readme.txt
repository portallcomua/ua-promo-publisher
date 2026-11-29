=== UA Promo Publisher ===
Contributors: uaserver
Tags: promotion, campaigns, marketing, links, publishing, email
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage promotion resources, run controlled email outreach and track publication results per resource.

== Description ==

* Resource directory with contact email and contact person.
* Per-resource and bulk link checks with HTTP code and diagnostic result.
* Green verified state for successful checks; restricted and failed checks are distinct.
* Campaign email subject/body with personalization placeholders.
* WordPress wp_mail() outreach in batches of five, scheduled through WP-Cron.
* Retry failed email handoffs without resending messages already marked sent.
* Separate email and publication statuses.
* Per-resource reports: published, rejected, pending, sent, failed.
* Published links open in a new browser tab; moderator notes are retained.
* Ukrainian and English administration interface.
* Optional UA Project Manager Pay Box checkout integration.
* GitHub Releases updater through the native WordPress updater.

A successful wp_mail() result confirms handoff to the configured mail transport, not inbox delivery. SMTP is recommended. Use legitimate relevant contacts and comply with privacy, anti-spam and destination rules. CAPTCHA, login, moderation and final publication remain under the user's control.

== Installation ==

1. Upload the ZIP through Plugins > Add New Plugin > Upload Plugin.
2. Install and activate UA Promo Publisher.
3. Open Promo Publisher > Resources and add resources/contact addresses.
4. Create a campaign and review recipients before starting the mailing.

== Updating ==

Updates are installed through WordPress using GitHub Releases. Existing resources, campaigns and reports are preserved.

== Changelog ==

= 1.2.0 =
* Rebuilt the plugin workflow and fixed invalid escaped quotes in SQL queries.
* Added schema upgrades that preserve existing resources and campaigns.
* Added contact email/name fields to resources.
* Added individual and bulk link diagnostics with HTTP status and visible verified state.
* Added campaign email composition, personalization and a five-message queue batch.
* Added scheduled continuation and retry of failed email handoffs.
* Added per-resource email and publication reporting.
* Added published URL links that open in a new tab and moderator/rejection notes.
* Kept UA Project Manager code untouched; deeper integration remains a separate next phase.

= 1.1.1 =
* Improved GitHub Releases updater and added manual update check.
* Added campaign-to-mailing draft bridge.
* Hardened destination URL checks and redirect handling.
* Fixed resource type selection when editing.

= 1.0.4 =
* Improved Pay Box service lookup.
