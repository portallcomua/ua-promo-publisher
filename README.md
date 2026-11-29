# UA Promo Publisher

**UA Promo Publisher** helps manage product-promotion destinations and campaigns from WordPress.

- Promotion resources grouped by platform/category.
- Link availability checks with safe HTTP requests and redirect validation.
- Campaigns with per-destination publication status and moderator notes.
- Ukrainian and English administration interface (automatic language detection or manual selection).
- Optional checkout button through UA Project Manager Pay Box; Freemius credentials remain in the central manager.
- Campaign-to-mailing bridge for UA Project Manager: select a saved campaign on the Project Manager mailing page to prefill a mailing draft.
- GitHub Releases updater integrated with the native WordPress plugin updater.

## Installation

1. Download the latest ZIP from [GitHub Releases](https://github.com/portallcomua/ua-promo-publisher/releases/latest).
2. In WordPress open **Plugins → Add New Plugin → Upload Plugin**.
3. Upload ua-promo-publisher.zip, install and activate.
4. Open **Promo Publisher** in the WordPress administration menu.

The plugin creates its own database tables on activation. Existing campaign data and settings are stored in the database and are not removed by plugin updates.

## Updating

Updates are delivered through GitHub Releases and WordPress's native updater. Open **Dashboard → Updates** or **Plugins**, check for updates and use **Update now**. The settings page also provides a manual GitHub release check.

The update package uses the permanent URL:

`https://github.com/portallcomua/ua-promo-publisher/releases/latest/download/ua-promo-publisher.zip`

## UA Project Manager mailing integration

When both plugins are active on the same WordPress site, open **UA Project Manager → Розсилки проєктів**. The UA Promo Publisher panel lets an authorized manager select a saved campaign and prefill the mailing name, subject and message. Review the draft, choose the recipient source and send it using Project Manager. The bridge does not send email automatically.

## Publication workflow

1. Add or review destinations under **Promo Publisher → Resources**.
2. Create a campaign and select the destinations.
3. Open each destination's submission form and complete any required login, CAPTCHA, moderation or confirmation manually.
4. Track the result in the campaign history, including the published URL and moderator response.

The plugin does not bypass CAPTCHA, account login, moderation or destination-specific anti-spam rules. Link checks indicate HTTP availability, not whether a site accepts submissions.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- Optional: UA Project Manager for Pay Box and mailing integration.

## Author

UAServer — https://uaserver.pp.ua
