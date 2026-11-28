# UA Promo Publisher 1.0.4

Author: UAServer  
Plugin page: https://uaserver.pp.ua/ua-promo-publisher  
Repository: https://github.com/portallcomua/ua-promo-publisher

## Features
- Resource categories: WordPress, Joomla, Software, Apps.
- Initial directory of 20 communities and submission destinations.
- Add, edit and delete resource entries and update changed URLs.
- Individual and bulk link checks, plus daily scheduled checks.
- Campaign creation with selected destinations.
- Per-destination statuses: queued, action required, submitted, pending review, published, rejected and failed.
- Published URL and moderator response/rejection reason fields.
- Ukrainian and English interface setting.
- GitHub Releases update checker.

## Submission automation and CAPTCHA
External websites have different login systems, forms, anti-spam policies and JavaScript workflows. This release opens each destination form and tracks its status; the user completes login/CAPTCHA and confirms submission. It does not bypass CAPTCHA or claim universal automatic posting. Site-specific adapters can be added where permitted.

WordPress.org prohibits spam and harassment. Follow community posting rules.

## Freemius / UA Project Manager Pay Box
No Freemius SDK is bundled. When UA Project Manager is active on the same WordPress site, UA Promo Publisher registers a Pay Box service with slug `ua-promo-publisher`. Configure the Freemius Product ID, Plan ID and Product Secret Key in UA Project Manager → Pay Box → Services. The manager generates or stores the Checkout URL and keeps secret credentials server-side.

The plugin settings page displays the hosted checkout link when the manager reports a configured, enabled service. The shortcode `[ua_promo_publisher_payment]` displays the same payment button on a public page. Configure the Freemius webhook using the endpoint displayed on the plugin settings page:
`/wp-json/upb/v1/freemius/webhook/{service_id}`

The manager validates signed Freemius webhooks. A successful redirect/checkout return alone is not treated as proof of payment. UA Promo Publisher does not currently gate individual features by license status; this integration exposes the manager's checkout link and leaves payment/license records in UA Project Manager.

## Updates
GitHub Actions packages the plugin as ua-promo-publisher.zip and publishes a versioned release when the plugin version is updated and pushed to main.

## UA Project Manager
This standalone plugin uses its own uapp_ tables and does not modify UA Project Manager. A dedicated synchronization adapter to UPM mailing lists is planned after standalone testing.
