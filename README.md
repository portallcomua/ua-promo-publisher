# UA Promo Publisher 1.0.1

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

## Freemius
Create the product in Freemius, download the official SDK and paste the product-specific generated snippet into the main plugin file. Product credentials are not fabricated. Keep secret keys private. Documentation: https://freemius.com/help/documentation/wordpress/integration-with-sdk/

## Updates
GitHub Actions packages the plugin as ua-promo-publisher.zip and publishes a versioned release when the plugin version is updated and pushed to main.

## UA Project Manager
This standalone plugin uses its own uapp_ tables and does not modify UA Project Manager. A dedicated synchronization adapter to UPM mailing lists is planned after standalone testing.
