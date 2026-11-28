=== UA Promo Publisher ===
Contributors: uaserver
Tags: promotion, marketing, directory, forum, campaigns
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage promotion resources and publication campaigns for WordPress, Joomla, software and apps.

== Features ==
* Categorized destination library.
* Add, edit and delete destinations.
* Individual and bulk URL checks and daily scheduled checks.
* Campaigns with per-destination status.
* Published URL and moderator reply/rejection reason.
* Ukrainian and English language selection.
* GitHub Releases updater.

== Important ==
External websites have different login, CAPTCHA and anti-spam systems. This version opens destination forms and tracks the workflow; users complete authentication and confirm submission. It does not bypass access controls.

== Payment integration ==
No Freemius SDK is bundled. When UA Project Manager is active on the same site, the plugin registers a Pay Box service with slug ua-promo-publisher. Configure Product ID, Plan ID and Product Secret Key in UA Project Manager > Pay Box > Services. The plugin displays the hosted checkout link and provides the [ua_promo_publisher_payment] shortcode. The manager validates signed Freemius webhooks and keeps secret credentials server-side.

== Installation ==
Upload the ZIP in Plugins > Add New > Upload Plugin, then activate.

== Changelog ==
= 1.0.4 =
Connect Freemius hosted checkout to UA Project Manager Pay Box; add payment shortcode and webhook endpoint display.

= 1.0.2 =
Initial UA Project Manager Pay Box checkout bridge.

= 1.0.0 =
Initial release.
