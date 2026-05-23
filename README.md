# SS Shipping for WooCommerce

Clean-room WooCommerce plugin that integrates ShipStation API v2 for:

- Live shipping rates at cart/checkout
- Label purchase, print, and void from the order admin
- Return labels
- Shipment import cron (labels created in ShipStation dashboard)
- Tracking email notifications and My Account tracking display
- Rate caching and service filtering
- Configurable box packing rules
- Bulk consolidated label PDF/ZIP download
- Multivendor ship-from adapters (Dokan, WCFM, YITH)
- Manifest API helpers

This plugin intentionally has **no license checks** or third-party licensing SDK.

## Requirements

- PHP 8.1+
- WordPress 6.0+
- WooCommerce 8.0+
- ShipStation API v2 key

## Installation

1. Copy this folder to `wp-content/plugins/ss-shipping`
2. Optional: run `composer install` for PHPUnit and PDF merge dependencies
3. Activate the plugin in WordPress
4. Go to **WooCommerce → Settings → Shipping → Shipping zones**
5. Add **ShipStation Shipping** to a zone and enter your API key

## Development

```bash
composer install
composer test # vendor/bin/phpunit
```

Extract the original reference PHAR locally (optional, gitignored):

```bash
php _reference/extract-phar.php
```

## Reference

See `_reference/BEHAVIOR_MAP.md` for shipment meta schema and API mapping notes.

## License

GPL-2.0-or-later
