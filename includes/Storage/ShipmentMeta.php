<?php
/**
 * Order shipment metadata storage (HPOS compatible).
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Storage;

use SS_Shipping\Shipping\RateFinder;
use WC_Order;

defined( 'ABSPATH' ) || exit;

class ShipmentMeta {

	public const META_KEY = '_ss_shipments';

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_shipments( WC_Order $order ): array {
		$shipments = $order->get_meta( self::META_KEY, true );

		return is_array( $shipments ) ? $shipments : array();
	}

	/**
	 * @param array<int, array<string, mixed>> $shipments Shipments list.
	 */
	public static function save_shipments( WC_Order $order, array $shipments ): void {
		$order->update_meta_data( self::META_KEY, array_values( $shipments ) );
		$order->save();
	}

	/**
	 * @param array<string, mixed> $shipment Shipment payload.
	 */
	public static function add_shipment( WC_Order $order, array $shipment ): array {
		$shipments   = self::get_shipments( $order );
		$shipment    = self::normalize_shipment( $shipment );
		$shipments[] = $shipment;
		self::save_shipments( $order, $shipments );

		return $shipment;
	}

	/**
	 * @param array<string, mixed> $updates Partial shipment updates.
	 */
	public static function update_shipment( WC_Order $order, string $shipment_id, array $updates ): ?array {
		$shipments = self::get_shipments( $order );
		$found     = null;

		foreach ( $shipments as $index => $shipment ) {
			if ( ( $shipment['id'] ?? '' ) !== $shipment_id ) {
				continue;
			}

			$shipments[ $index ] = self::normalize_shipment( array_merge( $shipment, $updates ) );
			$found               = $shipments[ $index ];
			break;
		}

		if ( null === $found ) {
			return null;
		}

		self::save_shipments( $order, $shipments );

		return $found;
	}

	public static function remove_shipment( WC_Order $order, string $shipment_id ): bool {
		$shipments = self::get_shipments( $order );
		$original  = count( $shipments );

		$shipments = array_values(
			array_filter(
				$shipments,
				static fn( array $shipment ): bool => ( $shipment['id'] ?? '' ) !== $shipment_id
			)
		);

		if ( count( $shipments ) === $original ) {
			return false;
		}

		self::save_shipments( $order, $shipments );

		return true;
	}

	/**
	 * @param array<string, mixed> $api_label Label API response.
	 * @param array<string, mixed> $rate Selected rate data.
	 * @return array<string, mixed>
	 */
	public static function from_label_response( array $api_label, array $rate = array() ): array {
		$tracking = $api_label['tracking_number'] ?? $api_label['tracking_url'] ?? '';
		$service  = RateFinder::get_service_code( $rate );

		return self::normalize_shipment(
			array(
				'id'                      => $api_label['label_id'] ?? wp_generate_uuid4(),
				'label_id'                => $api_label['label_id'] ?? '',
				'shipment_id'             => $api_label['shipment_id'] ?? '',
				'service'                 => $service,
				'rates'                   => array(
					$service => array(
						'service'              => $service,
						'postage_description'  => $rate['service_type'] ?? $rate['service_code'] ?? '',
					),
				),
				'carrier_tracking_code'   => $api_label['tracking_number'] ?? '',
				'tracking_url'            => $api_label['tracking_url'] ?? '',
				'status'                  => $api_label['status'] ?? 'label_purchased',
				'status_name'             => $api_label['status'] ?? __( 'Label purchased', 'ss-shipping' ),
				'ship_date'               => gmdate( 'Y-m-d' ),
				'label_url'               => $api_label['label_download']['pdf'] ?? $api_label['label_download']['href'] ?? '',
				'tracking_events'         => array(),
			)
		);
	}

	/**
	 * @param array<string, mixed> $shipment Shipment payload.
	 * @return array<string, mixed>
	 */
	public static function normalize_shipment( array $shipment ): array {
		if ( empty( $shipment['id'] ) ) {
			$shipment['id'] = wp_generate_uuid4();
		}

		$shipment['tracking_events'] = is_array( $shipment['tracking_events'] ?? null ) ? $shipment['tracking_events'] : array();
		$shipment['rates']           = is_array( $shipment['rates'] ?? null ) ? $shipment['rates'] : array();

		return $shipment;
	}
}
