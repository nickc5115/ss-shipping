<?php
/**
 * Address and shipment payload builders for ShipStation API v2.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Api;

use WC_Order;
use WC_Order_Item_Product;

defined( 'ABSPATH' ) || exit;

class ShipmentBuilder {

	/**
	 * @param array<string, mixed> $destination Package destination from WC.
	 * @param array<int, array<string, mixed>> $packages Packed parcels.
	 * @return array<string, mixed>
	 */
	public static function build_rate_request( array $destination, array $packages, array $settings = array() ): array {
		return array(
			'rate_options' => array(
				'carrier_ids' => self::parse_list_setting( $settings['carrier_ids'] ?? '' ),
				'service_codes' => self::parse_list_setting( $settings['allowed_services'] ?? '' ),
				'package_types' => array(),
			),
			'shipment' => array(
				'validate_address' => 'no_validation',
				'ship_to'          => self::format_address( $destination, true ),
				'ship_from'        => self::get_store_address( $settings ),
				'packages'         => $packages,
			),
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $packages Packed parcels.
	 * @return array<string, mixed>
	 */
	public static function build_order_shipment( WC_Order $order, array $packages, array $settings = array(), bool $return_label = false ): array {
		$ship_to = self::format_address(
			array(
				'first_name' => $order->get_shipping_first_name(),
				'last_name'  => $order->get_shipping_last_name(),
				'company'    => $order->get_shipping_company(),
				'address_1'  => $order->get_shipping_address_1(),
				'address_2'  => $order->get_shipping_address_2(),
				'city'       => $order->get_shipping_city(),
				'state'      => $order->get_shipping_state(),
				'postcode'   => $order->get_shipping_postcode(),
				'country'    => $order->get_shipping_country(),
				'phone'      => $order->get_billing_phone(),
			),
			true
		);

		$payload = array(
			'shipments' => array(
				array(
					'external_shipment_id' => 'wc-order-' . $order->get_id(),
					'validate_address'     => 'no_validation',
					'ship_to'              => $ship_to,
					'ship_from'            => self::get_store_address( $settings ),
					'packages'             => $packages,
					'items'                => self::build_items( $order ),
				),
			),
		);

		if ( $return_label ) {
			$payload['shipments'][0]['is_return'] = true;
			$payload['shipments'][0]['ship_to']     = self::get_store_address( $settings );
			$payload['shipments'][0]['ship_from']   = $ship_to;
		}

		return $payload;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function build_items( WC_Order $order ): array {
		$items = array();

		/** @var WC_Order_Item_Product $item */
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();

			$items[] = array(
				'name'       => $item->get_name(),
				'sku'        => $product ? $product->get_sku() : '',
				'quantity'   => (int) $item->get_quantity(),
				'unit_price' => (float) $order->get_item_total( $item, false, true ),
			);
		}

		return $items;
	}

	/**
	 * @param array<string, mixed> $address Address data.
	 * @return array<string, mixed>
	 */
	public static function format_address( array $address, bool $is_residential = false ): array {
		return array_filter(
			array(
				'name'                          => trim( ( $address['first_name'] ?? '' ) . ' ' . ( $address['last_name'] ?? '' ) ),
				'company_name'                  => $address['company'] ?? '',
				'address_line1'                 => $address['address_1'] ?? ( $address['address'] ?? '' ),
				'address_line2'                 => $address['address_2'] ?? '',
				'city_locality'                 => $address['city'] ?? '',
				'state_province'                => $address['state'] ?? '',
				'postal_code'                   => $address['postcode'] ?? '',
				'country_code'                  => $address['country'] ?? '',
				'phone'                         => $address['phone'] ?? '',
				'address_residential_indicator' => $is_residential ? 'yes' : 'no',
			),
			static fn( $value ) => '' !== $value && null !== $value
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_store_address( array $settings = array() ): array {
		$origin = apply_filters( 'ss_shipping_ship_from_address', array(), $settings );

		if ( ! empty( $origin ) ) {
			return self::format_address( $origin, false );
		}

		return self::format_address(
			array(
				'company'   => get_bloginfo( 'name' ),
				'address_1' => get_option( 'woocommerce_store_address' ),
				'address_2' => get_option( 'woocommerce_store_address_2' ),
				'city'      => get_option( 'woocommerce_store_city' ),
				'state'     => get_option( 'woocommerce_default_country' ) ? self::get_store_state() : '',
				'postcode'  => get_option( 'woocommerce_store_postcode' ),
				'country'   => self::get_store_country(),
				'phone'     => get_option( 'woocommerce_store_phone', '' ),
			),
			false
		);
	}

	private static function get_store_country(): string {
		$base = get_option( 'woocommerce_default_country', 'US' );
		$parts = explode( ':', (string) $base );

		return $parts[0] ?? 'US';
	}

	private static function get_store_state(): string {
		$base = get_option( 'woocommerce_default_country', '' );
		$parts = explode( ':', (string) $base );

		return $parts[1] ?? '';
	}

	/**
	 * @return array<int, string>
	 */
	private static function parse_list_setting( string $value ): array {
		if ( '' === trim( $value ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_map( 'trim', explode( ',', $value ) )
			)
		);
	}
}
