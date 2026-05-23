<?php
/**
 * ShipStation API v2 HTTP client.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Api;

use SS_Shipping\Support\Logger;
use WP_Error;

defined( 'ABSPATH' ) || exit;

class Client {

	public const BASE_URL = 'https://api.shipstation.com/';

	private string $api_key;
	private bool $sandbox;
	private Logger $logger;

	public function __construct( string $api_key, bool $sandbox = false, bool $debug = false ) {
		$this->api_key  = $api_key;
		$this->sandbox  = $sandbox;
		$this->logger   = new Logger( $debug );
	}

	public function validate_credentials(): bool|WP_Error {
		$response = $this->request( 'GET', 'v2/carriers' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return true;
	}

	/**
	 * @param array<string, mixed> $payload Rate request payload.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_rates( array $payload ): array|WP_Error {
		$response = $this->request( 'POST', 'v2/rates', $payload );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$rates = array();

		if ( ! empty( $response['rate_response']['rates'] ) && is_array( $response['rate_response']['rates'] ) ) {
			$rates = array_merge( $rates, $response['rate_response']['rates'] );
		}

		if ( ! empty( $response['rate_response']['invalid_rates'] ) && is_array( $response['rate_response']['invalid_rates'] ) ) {
			$rates = array_merge( $rates, $response['rate_response']['invalid_rates'] );
		}

		if ( ! empty( $response['rates'] ) && is_array( $response['rates'] ) ) {
			$rates = array_merge( $rates, $response['rates'] );
		}

		return array(
			'rates' => $rates,
			'raw'   => $response,
		);
	}

	/**
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function get_carriers(): array|WP_Error {
		$response = $this->request( 'GET', 'v2/carriers' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $response['carriers'] ?? array();
	}

	/**
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function get_carrier_services( string $carrier_id ): array|WP_Error {
		$response = $this->request( 'GET', 'v2/carriers/' . rawurlencode( $carrier_id ) . '/services' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $response['services'] ?? array();
	}

	/**
	 * @param array<string, mixed> $payload Shipment payload.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_shipment( array $payload ): array|WP_Error {
		return $this->request( 'POST', 'v2/shipments', $payload );
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_shipment( string $shipment_id ): array|WP_Error {
		return $this->request( 'GET', 'v2/shipments/' . rawurlencode( $shipment_id ) );
	}

	/**
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function list_shipments( array $query = array() ): array|WP_Error {
		$path = 'v2/shipments';

		if ( ! empty( $query ) ) {
			$path .= '?' . http_build_query( $query );
		}

		$response = $this->request( 'GET', $path );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $response['shipments'] ?? array();
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public function buy_label_for_rate( string $rate_id, array $payload = array() ): array|WP_Error {
		return $this->request( 'POST', 'v2/labels/rates/' . rawurlencode( $rate_id ), $payload );
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public function buy_label_for_shipment( string $shipment_id, array $payload = array() ): array|WP_Error {
		return $this->request( 'POST', 'v2/labels/shipment/' . rawurlencode( $shipment_id ), $payload );
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_label( string $label_id ): array|WP_Error {
		return $this->request( 'GET', 'v2/labels/' . rawurlencode( $label_id ) );
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public function void_label( string $label_id ): array|WP_Error {
		return $this->request( 'PUT', 'v2/labels/' . rawurlencode( $label_id ) . '/void' );
	}

	/**
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function get_warehouses(): array|WP_Error {
		$response = $this->request( 'GET', 'v2/warehouses' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $response['warehouses'] ?? array();
	}

	/**
	 * @param array<string, mixed> $payload Manifest payload.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_manifest( array $payload ): array|WP_Error {
		return $this->request( 'POST', 'v2/manifests', $payload );
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_manifest( string $manifest_id ): array|WP_Error {
		return $this->request( 'GET', 'v2/manifests/' . rawurlencode( $manifest_id ) );
	}

	/**
	 * @param array<string, mixed>|null $body Request body.
	 * @return array<string, mixed>|WP_Error
	 */
	private function request( string $method, string $path, ?array $body = null ): array|WP_Error {
		if ( '' === trim( $this->api_key ) ) {
			return new WP_Error( 'ss_shipping_missing_api_key', __( 'ShipStation API key is not configured.', 'ss-shipping' ) );
		}

		$url = self::BASE_URL . ltrim( $path, '/' );

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 30,
			'headers' => array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
				'API-Key'      => $this->api_key,
			),
		);

		if ( $this->sandbox ) {
			$args['headers']['Cache-Control'] = 'no-cache';
		}

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$this->logger->debug( 'API request', array( 'method' => $method, 'path' => $path, 'body' => $body ) );

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			$this->logger->error( 'API transport error', array( 'error' => $response->get_error_message() ) );
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( JSON_ERROR_NONE !== json_last_error() ) {
			$data = array( 'message' => $raw );
		}

		$this->logger->debug( 'API response', array( 'code' => $code, 'body' => $data ) );

		if ( $code >= 400 ) {
			$message = $data['message'] ?? $data['error'] ?? $raw;

			if ( is_array( $message ) ) {
				$message = wp_json_encode( $message );
			}

			return new WP_Error(
				'ss_shipping_api_error',
				sprintf(
					/* translators: 1: HTTP status code, 2: error message */
					__( 'ShipStation API error (%1$d): %2$s', 'ss-shipping' ),
					$code,
					(string) $message
				),
				array(
					'status' => $code,
					'body'   => $data,
				)
			);
		}

		return is_array( $data ) ? $data : array();
	}
}
