<?php
/**
 * Transient-backed rate cache.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Shipping;

defined( 'ABSPATH' ) || exit;

class RateCache {

	public function get( string $key ): ?array {
		$cached = get_transient( $this->transient_key( $key ) );

		return is_array( $cached ) ? $cached : null;
	}

	/**
	 * @param array<int, array<string, mixed>> $rates Rates to cache.
	 */
	public function set( string $key, array $rates, int $ttl ): void {
		set_transient( $this->transient_key( $key ), $rates, max( 60, $ttl ) );
	}

	public function build_key( array $destination, array $packages, array $settings ): string {
		$payload = array(
			'destination' => $destination,
			'packages'    => $packages,
			'services'    => $settings['allowed_services'] ?? '',
			'carriers'    => $settings['carrier_ids'] ?? '',
		);

		return md5( wp_json_encode( $payload ) );
	}

	private function transient_key( string $key ): string {
		return 'ss_shipping_rates_' . $key;
	}
}
