<?php
/**
 * Plain text tracking email partial.
 *
 * @package SS_Shipping
 *
 * @var array<int, array<string, mixed>> $shipments
 * @var string $viewOrderUrl
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $shipments ) ) {
	return;
}

echo esc_html__( 'Tracking Information', 'ss-shipping' ) . "\n\n";

foreach ( $shipments as $shipment ) {
	echo esc_html( $shipment['carrier_tracking_code'] ?? '-' ) . ' - ';
	echo esc_html( $shipment['status_name'] ?? $shipment['status'] ?? '-' ) . ' - ';
	echo esc_html( $shipment['ship_date'] ?? '-' ) . "\n";
	if ( ! empty( $shipment['tracking_url'] ) ) {
		echo esc_url( $shipment['tracking_url'] ) . "\n";
	}
	echo "\n";
}
