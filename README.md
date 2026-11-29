# UA Promo Publisher

Prepare, submit and track listings on directories, classified boards and relevant communities from WordPress. Current release: **1.3.2**. The full predefined 20-destination catalogue from the earlier version is restored; existing sites receive only missing entries during upgrade.

## Features

- Create reusable listings with a title, description and destination URL.
- Personal **Contact email for listings** setting. It is blank by default; every site owner enters their own email.
- Manage destination websites, submission URLs, categories and instructions.
- Check destination link availability and review HTTP diagnostics.
- **Guided/manual submission:** prepare copy-ready listing content and open the destination's submission page.
- **Destination-specific API:** send JSON only when a destination provides a compatible documented API endpoint.
- Track each destination separately: action required, submitted, pending moderation, published, rejected or failed.
- Save the real publication URL and moderator notes.
- Ukrainian and English administration interface.
- Optional UA Project Manager Pay Box checkout integration.
- GitHub Releases updater using the permanent latest-download ZIP URL.

## Installation

1. Download the ZIP from [GitHub Releases](https://github.com/portallcomua/ua-promo-publisher/releases/latest).
2. In WordPress open **Plugins → Add New Plugin → Upload Plugin**.
3. Upload `ua-promo-publisher.zip`, install and activate.
4. Open **Promo Publisher → Settings** and enter your own contact email if you want it included in listings. The field is empty by default.
5. Open **Promo Publisher → Destinations** and review or add the websites where you want to publish.
6. Create a listing, select destinations and use the action shown for each destination.

## Publishing methods

### Guided/manual submission

For destinations without a supported API, the plugin prepares the title, description, URL and contact email in a copy-ready field and provides the destination's submission link. Complete any required form fields and submit the listing on that site.

### Destination-specific JSON API

Choose API only when the destination documents an endpoint for creating listings. Configure the API URL and optional Bearer token for that destination. The plugin sends JSON fields:

- `title`
- `description`
- `url`
- `contact_email`
- `site_name`

An HTTP 2xx response is recorded as **Submitted**, not **Published**. Verify the actual public listing page before marking it Published.

**Important:** There is no universal method that can automatically publish to every external board. Sites use different forms, APIs, logins, CAPTCHA and moderation rules. The plugin does not bypass those controls. Do not configure a normal webpage or login URL as an API endpoint.

## Contact email

The email field in **Settings → Contact email for listings** is intentionally blank by default. Each WordPress site owner enters their own address. It is listing contact information, not an email mailing or marketing campaign.

## Updating

Updates are delivered through GitHub Releases and WordPress's native updater.

Stable package URL:

`https://github.com/portallcomua/ua-promo-publisher/releases/latest/download/ua-promo-publisher.zip`

Existing destination and listing data are preserved during schema upgrades.

## Requirements

- WordPress 6.0+
- PHP 7.4+

## Author

UAServer — https://uaserver.pp.ua
