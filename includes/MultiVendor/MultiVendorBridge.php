<?php
/**
 * Multivendor ship-from address adapters.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\MultiVendor;

defined( 'ABSPATH' ) || exit;

interface OriginProviderInterface {

	/**
	 * @return array<string, mixed>|null Address array compatible with ShipmentBuilder::format_address().
	 */
	public function get_origin_address( int $order_id ): ?array;
}

class StoreOriginProvider implements OriginProviderInterface {

	public function get_origin_address( int $order_id ): ?array {
		return null;
	}
}

class MultiVendorBridge {

	/** @var array<int, OriginProviderInterface> */
	private array $providers = array();

	public function __construct() {
		$this->providers[] = new DokanProvider();
		$this->providers[] = new WcfmProvider();
		$this->providers[] = new YithProvider();
		$this->providers[] = new StoreOriginProvider();
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function resolve_origin( int $order_id ): ?array {
		foreach ( $this->providers as $provider ) {
			$address = $provider->get_origin_address( $order_id );

			if ( ! empty( $address ) ) {
				return $address;
			}
		}

		return null;
	}

	public function register_filter(): void {
		add_filter(
			'ss_shipping_ship_from_address',
			function ( array $address, array $settings ) {
				if ( ! empty( $address ) || empty( $GLOBALS['ss_shipping_current_order_id'] ) ) {
					return $address;
				}

				$origin = $this->resolve_origin( (int) $GLOBALS['ss_shipping_current_order_id'] );

				return $origin ?? $address;
			},
			10,
			2
		);
	}
}

class DokanProvider implements OriginProviderInterface {

	public function get_origin_address( int $order_id ): ?array {
		if ( ! function_exists( 'dokan' ) ) {
			return null;
		}

		$order  = wc_get_order( $order_id );
		$seller = $order ? get_post_meta( $order->get_id(), '_dokan_vendor_id', true ) : 0;

		if ( ! $seller ) {
			return null;
		}

		$store_info = dokan()->vendor->get( (int) $seller )->get_shop_info();

		return array(
			'company'   => $store_info['store_name'] ?? '',
			'address_1' => $store_info['address']['street_1'] ?? '',
			'address_2' => $store_info['address']['street_2'] ?? '',
			'city'      => $store_info['address']['city'] ?? '',
			'state'     => $store_info['address']['state'] ?? '',
			'postcode'  => $store_info['address']['zip'] ?? '',
			'country'   => $store_info['address']['country'] ?? '',
			'phone'     => $store_info['phone'] ?? '',
		);
	}
}

class WcfmProvider implements OriginProviderInterface {

	public function get_origin_address( int $order_id ): ?array {
		if ( ! function_exists( 'wcfm_get_vendor_store_address_by_order' ) ) {
			return null;
		}

		$address = wcfm_get_vendor_store_address_by_order( $order_id );

		return is_array( $address ) ? $address : null;
	}
}

class YithProvider implements OriginProviderInterface {

	public function get_origin_address( int $order_id ): ?array {
		if ( ! class_exists( 'YITH_Vendors' ) ) {
			return null;
		}

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return null;
		}

		$vendor_id = (int) get_post_meta( $order->get_id(), '_yith_vendor_id', true );

		if ( ! $vendor_id ) {
			return null;
		}

		return array(
			'company'   => get_user_meta( $vendor_id, 'yith_vendor_store_name', true ),
			'address_1' => get_user_meta( $vendor_id, 'yith_vendor_store_address', true ),
			'city'      => get_user_meta( $vendor_id, 'yith_vendor_store_city', true ),
			'state'     => get_user_meta( $vendor_id, 'yith_vendor_store_state', true ),
			'postcode'  => get_user_meta( $vendor_id, 'yith_vendor_store_postcode', true ),
			'country'   => get_user_meta( $vendor_id, 'yith_vendor_store_country', true ),
		);
	}
}
