<?php
/**
 * Poll ShipStation for tracking updates.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Cron;

use SS_Shipping\Shipping\ShippingMethod;
use SS_Shipping\Storage\ShipmentMeta;

defined( 'ABSPATH' ) || exit;

class UpdateTracking {

	public const HOOK = 'ss_shipping_update_tracking';

	public function register(): void {
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	public function run(): void {
		$method = ShippingMethod::get_default_instance();

		if ( ! $method ) {
			return;
		}

		$client = $method->get_client();
		$orders = wc_get_orders(
			array(
				'limit'      => 20,
				'status'     => array( 'processing', 'completed' ),
				'meta_query' => array(
					array(
						'key'     => ShipmentMeta::META_KEY,
						'compare' => 'EXISTS',
					),
				),
			)
		);

		foreach ( $orders as $order ) {
			foreach ( ShipmentMeta::get_shipments( $order ) as $shipment ) {
				$label_id = $shipment['label_id'] ?? '';

				if ( '' === $label_id ) {
					continue;
				}

				$label = $client->get_label( (string) $label_id );

				if ( is_wp_error( $label ) ) {
					continue;
				}

				$status = $label['tracking_status'] ?? $label['status'] ?? null;

				if ( null === $status || $status === ( $shipment['status'] ?? '' ) ) {
					continue;
				}

				ShipmentMeta::update_shipment(
					$order,
					(string) $shipment['id'],
					array(
						'status'      => $status,
						'status_name' => $label['tracking_status'] ?? $status,
						'tracking_url'=> $label['tracking_url'] ?? ( $shipment['tracking_url'] ?? '' ),
					)
				);
			}
		}
	}
}
