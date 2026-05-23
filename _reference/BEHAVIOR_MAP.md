# Behavior Map (reference only — do not ship)

Derived from original plugin templates, readme, and PHAR file listing.
Clean-room implementation lives in `includes/`.

## Shipment meta schema

Stored on WC orders as `_ss_shipments` (array):

```php
[
  'id' => 'shipment-uuid',
  'service' => 'service_code',
  'rates' => [ 'service_code' => [ 'postage_description' => '...', 'service' => '...' ] ],
  'carrier_tracking_code' => '1Z...',
  'tracking_url' => 'https://...',
  'status' => 'in_transit',
  'status_name' => 'In Transit',
  'ship_date' => '2026-05-22',
  'label_id' => 'se-...',
  'shipment_id' => 'se-...',
  'label_url' => 'https://...',
  'tracking_events' => [
    [ 'type' => '...', 'title' => '...', 'subtitle' => '...', 'created_at' => '...' ],
  ],
]
```

## Settings parity (MVP + PRO)

- API key, sandbox mode, debug logging
- Method title, enabled, shipping zones
- Max rates, min/max cost filters
- Allowed services (multiselect)
- Rate cache TTL
- Default parcel weight/dimensions
- Notify customer on label purchase
- Import shipments cron interval
- Configurable packing boxes (JSON)
- Return label support
- Multivendor origin (adapter hook)

## ShipStation API v2 endpoints used

| Operation | Endpoint |
|-----------|----------|
| Validate credentials | GET /v2/carriers |
| Live rates | POST /v2/rates |
| List carriers/services | GET /v2/carriers, GET /v2/carriers/{id}/services |
| Create shipment | POST /v2/shipments |
| Buy label | POST /v2/labels/rates/{rate_id} |
| Get label | GET /v2/labels/{label_id} |
| Void label | PUT /v2/labels/{label_id}/void |
| List shipments | GET /v2/shipments |
| Warehouses | GET /v2/warehouses |
| Manifests | POST /v2/manifests, GET /v2/manifests/{id} |

## No license checks

This clone does not implement PluginLife, license keys, or feature gating.
