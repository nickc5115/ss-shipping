<?php
/**
 * Import shipments created in ShipStation dashboard.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Cron;

use SS_Shipping\Shipping\ShippingMethod;
use SS_Shipping\Storage\ShipmentMeta;

defined( 'ABSPATH' ) || exit;

class ImportShipments {

	public const HOOK = 'ss_shipping_import_shipments';

	public function register(): void {
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	public function run(): void {
		$method = ShippingMethod::get_default_instance();

		if ( ! $method ) {
			return;
		}

		$client = $method->get_client();
		$since  = gmdate( 'c', time() - DAY_IN_SECONDS );
		$result = $client->list_shipments(
			array(
				'shipment_status' => 'label_purchased',
				'created_at_start' => $since,
				'page_size'       => 50,
			)
		);

		if ( is_wp_error( $result ) ) {
			return;
		}

		foreach ( $result as $remote ) {
			$this->sync_remote_shipment( $remote );
		}
	}

	/**
	 * @param array<string, mixed> $remote Remote shipment payload.
	 */
	private function sync_remote_shipment( array $remote ): void {
		$external_id = (string) ( $remote['external_shipment_id'] ?? '' );

		if ( ! str_starts_with( $external_id, 'wc-order-' ) ) {
			return;
		}

		$order_id = (int) substr( $external_id, strlen( 'wc-order-' ) );
		$order    = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		$shipments = ShipmentMeta::get_shipments( $order );

		foreach ( $shipments as $shipment ) {
			if ( ( $shipment['shipment_id'] ?? '' ) === ( $remote['shipment_id'] ?? '' ) ) {
				return;
			}
		}

		ShipmentMeta::add_shipment(
			$order,
			array(
				'id'                    => $remote['shipment_id'] ?? wp_generate_uuid4(),
				'shipment_id'           => $remote['shipment_id'] ?? '',
				'service'               => $remote['service_code'] ?? '',
				'carrier_tracking_code' => $remote['tracking_number'] ?? '',
				'tracking_url'          => $remote['tracking_url'] ?? '',
				'status'                => $remote['shipment_status'] ?? 'imported',
				'status_name'           => $remote['shipment_status'] ?? __( 'Imported', 'ss-shipping' ),
				'ship_date'             => substr( (string) ( $remote['ship_date'] ?? gmdate( 'c' ) ), 0, 10 ),
				'rates'                 => array(),
				'tracking_events'       => array(),
			)
		);

		$order->add_order_note( __( 'ShipStation shipment imported from dashboard.', 'ss-shipping' ), false, true );
	}
}
