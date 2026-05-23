<?php
/**
 * Live rate lookup and filtering.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Shipping;

use SS_Shipping\Api\Client;
use SS_Shipping\Api\ShipmentBuilder;
use WP_Error;

defined( 'ABSPATH' ) || exit;

class RateFinder {

	private Client $client;
	private RateCache $cache;
	private OrderPacker $packer;

	public function __construct( Client $client, ?RateCache $cache = null, ?OrderPacker $packer = null ) {
		$this->client = $client;
		$this->cache  = $cache ?? new RateCache();
		$this->packer = $packer ?? new OrderPacker();
	}

	/**
	 * @param array<string, mixed> $destination Package destination.
	 * @param array<int, array<string, mixed>> $contents Package contents.
	 * @param array<string, mixed> $settings Method settings.
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function find_rates( array $destination, array $contents, array $settings ): array|WP_Error {
		$packages = $this->packer->pack( $contents, $settings );
		$cache_key = $this->cache->build_key( $destination, $packages, $settings );
		$cache_ttl = (int) ( $settings['cache_ttl'] ?? 900 );

		if ( 'yes' !== ( $settings['disable_cache'] ?? 'no' ) ) {
			$cached = $this->cache->get( $cache_key );

			if ( null !== $cached ) {
				return $this->filter_rates( $cached, $settings );
			}
		}

		$payload = ShipmentBuilder::build_rate_request( $destination, $packages, $settings );
		$result  = $this->client->get_rates( $payload );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$rates = $result['rates'] ?? array();

		if ( 'yes' !== ( $settings['disable_cache'] ?? 'no' ) && ! empty( $rates ) ) {
			$this->cache->set( $cache_key, $rates, $cache_ttl );
		}

		return $this->filter_rates( $rates, $settings );
	}

	/**
	 * @param array<int, array<string, mixed>> $rates API rates.
	 * @return array<int, array<string, mixed>>
	 */
	public function filter_rates( array $rates, array $settings ): array {
		$min_cost = isset( $settings['min_cost'] ) && '' !== $settings['min_cost'] ? (float) $settings['min_cost'] : null;
		$max_cost = isset( $settings['max_cost'] ) && '' !== $settings['max_cost'] ? (float) $settings['max_cost'] : null;
		$allowed  = $this->parse_allowed_services( $settings['allowed_services'] ?? '' );
		$max_rates = (int) ( $settings['max_rates'] ?? 0 );

		$filtered = array();

		foreach ( $rates as $rate ) {
			$amount = $this->get_rate_amount( $rate );

			if ( null !== $min_cost && $amount < $min_cost ) {
				continue;
			}

			if ( null !== $max_cost && $amount > $max_cost ) {
				continue;
			}

			$service_code = $this->get_service_code( $rate );

			if ( ! empty( $allowed ) && ! in_array( $service_code, $allowed, true ) ) {
				continue;
			}

			$filtered[] = $rate;
		}

		usort(
			$filtered,
			static fn( $a, $b ) => self::get_rate_amount( $a ) <=> self::get_rate_amount( $b )
		);

		if ( $max_rates > 0 ) {
			$filtered = array_slice( $filtered, 0, $max_rates );
		}

		return $filtered;
	}

	/**
	 * @param array<string, mixed> $rate API rate row.
	 */
	public static function get_rate_amount( array $rate ): float {
		if ( isset( $rate['shipping_amount']['amount'] ) ) {
			return (float) $rate['shipping_amount']['amount'];
		}

		if ( isset( $rate['total_amount']['amount'] ) ) {
			return (float) $rate['total_amount']['amount'];
		}

		return (float) ( $rate['shipment_cost']['amount'] ?? 0 );
	}

	/**
	 * @param array<string, mixed> $rate API rate row.
	 */
	public static function get_service_code( array $rate ): string {
		return (string) ( $rate['service_code'] ?? $rate['service_type'] ?? $rate['service_id'] ?? '' );
	}

	/**
	 * @param array<string, mixed> $rate API rate row.
	 */
	public static function get_rate_label( array $rate, array $settings = array() ): string {
		$service_code = self::get_service_code( $rate );
		$custom_names = self::parse_custom_service_names( $settings['service_names'] ?? '' );

		if ( isset( $custom_names[ $service_code ] ) ) {
			return $custom_names[ $service_code ];
		}

		return (string) ( $rate['service_type'] ?? $rate['carrier_friendly_name'] ?? $rate['service_code'] ?? __( 'ShipStation Rate', 'ss-shipping' ) );
	}

	/**
	 * @return array<int, string>
	 */
	private function parse_allowed_services( string $value ): array {
		if ( '' === trim( $value ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_map( 'trim', explode( ',', $value ) )
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	private static function parse_custom_service_names( string $value ): array {
		$map = array();

		foreach ( array_filter( array_map( 'trim', explode( "\n", $value ) ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );

			if ( count( $parts ) === 2 && '' !== $parts[0] ) {
				$map[ $parts[0] ] = $parts[1];
			}
		}

		return $map;
	}
}
