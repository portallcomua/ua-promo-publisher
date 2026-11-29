=== UA Promo Publisher ===
Contributors: uaserver
Tags: publishing, classified-ads, directories, listings, promotion
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.3.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Prepare, submit and track listings on directories, classified boards and relevant communities.

== Description ==

* Create reusable listings with title, description and destination URL.
* Keep a personal contact email for listings. The field is blank by default and each site owner enters their own address.
* Manage destinations with category, submission URL, instructions and link diagnostics.
* Choose a guided/manual submission method or a destination-specific JSON API endpoint.
* Copy prepared listing content for destinations without a supported API.
* Send JSON requests only to destinations explicitly configured with a compatible API.
* Store per-destination submission results and HTTP diagnostics.
* Track action required, submitted, pending moderation, published, rejected and failed states.
* Record the real published URL and moderator notes.
* Ukrainian and English administration interface.
* Optional UA Project Manager Pay Box checkout integration.
* GitHub Releases updater through the native WordPress updater.

The contact email is listing data, not an email marketing or mailing feature. A successful API response means the endpoint accepted the request; it does not prove that a listing is publicly published. Verify the destination page before marking a listing as published. CAPTCHA, login, moderation and destination rules remain under the destination's control.

== Installation ==

1. Download the ZIP from GitHub Releases.
2. In WordPress open Plugins > Add New Plugin > Upload Plugin.
3. Upload ua-promo-publisher.zip, install and activate.
4. Open Promo Publisher > Settings and enter your own contact email if you want it included in listings.
5. Open Promo Publisher > Destinations and review or add the websites where you want to submit listings.
6. Create a listing, select destinations and use the action shown for each destination.

== Publishing methods ==

Guided/manual: the plugin prepares the title, description, URL and contact email in a copy-ready field and opens the destination submission page. The user completes any required fields and submits the destination's form.

API: use only when the destination documents a compatible JSON endpoint for creating listings. Configure the endpoint URL and optional Bearer token on that destination. The plugin sends title, description, url, contact_email and site_name as JSON. A 2xx response is recorded as Submitted, never automatically as Published.

There is no universal publishing method that works on every external board. Do not configure an ordinary webpage or login URL as an API endpoint.

== Updating ==

Updates are installed through WordPress using GitHub Releases. Existing destination, listing and report data are preserved.

Stable package URL:
https://github.com/portallcomua/ua-promo-publisher/releases/latest/download/ua-promo-publisher.zip

== Changelog ==

= 1.3.2 =
* Restored the complete 20-entry predefined destination catalogue from the earlier version.
* Existing installations are upgraded by adding missing default destinations without deleting or duplicating user entries.

= 1.3.1 =
* Preserved previously saved publication URLs when editing a report.

= 1.3.0 =
* Rebuilt the workflow around listings and external publishing destinations, not email campaigns.
* Added a personal contact email setting, blank by default.
* Added guided/manual preparation and destination-specific JSON API submission modes.
* Added per-destination submission messages and explicit publication verification.
* Preserved existing resources and listing records through schema upgrades.
* Kept Ukrainian/English interface, Pay Box connection and GitHub updater.

= 1.2.0 =
* Previous release included email outreach features; this workflow is no longer used.

= 1.1.1 =
* Improved GitHub Releases updater and manual update check.

== Author ==

UAServer — https://uaserver.pp.ua
