<?php
/**
 * WooCommerce shipping method integration.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Shipping;

use SS_Shipping\Api\Client;
use WC_Shipping_Method;

defined( 'ABSPATH' ) || exit;

class ShippingMethod extends WC_Shipping_Method {

	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'ss_shipstation';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'ShipStation Shipping', 'ss-shipping' );
		$this->method_description = __( 'Display live ShipStation carrier rates and purchase labels from WooCommerce admin.', 'ss-shipping' );
		$this->supports           = array(
			'shipping-zones',
			'instance-settings',
			'instance-settings-modal',
		);

		$this->init();
	}

	public function init(): void {
		$this->init_form_fields();
		$this->init_settings();

		$this->enabled  = $this->get_option( 'enabled', 'yes' );
		$this->title    = $this->get_option( 'title', $this->method_title );

		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public function init_form_fields(): void {
		$this->instance_form_fields = array(
			'enabled'          => array(
				'title'   => __( 'Enable', 'ss-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable ShipStation shipping rates', 'ss-shipping' ),
				'default' => 'yes',
			),
			'title'            => array(
				'title'       => __( 'Method title', 'ss-shipping' ),
				'type'        => 'text',
				'description' => __( 'Shown to customers during checkout.', 'ss-shipping' ),
				'default'     => __( 'ShipStation Shipping', 'ss-shipping' ),
				'desc_tip'    => true,
			),
			'api_key'          => array(
				'title'       => __( 'API key', 'ss-shipping' ),
				'type'        => 'password',
				'description' => __( 'ShipStation API v2 key.', 'ss-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
				'custom_attributes' => array(
					'autocomplete' => 'off',
				),
			),
			'sandbox'          => array(
				'title'   => __( 'Sandbox mode', 'ss-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Use ShipStation sandbox/test behavior where supported', 'ss-shipping' ),
				'default' => 'no',
			),
			'debug'            => array(
				'title'   => __( 'Debug logging', 'ss-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Log API requests to WooCommerce logs', 'ss-shipping' ),
				'default' => 'no',
			),
			'max_rates'        => array(
				'title'       => __( 'Maximum rates', 'ss-shipping' ),
				'type'        => 'number',
				'description' => __( 'Limit the number of rates shown at checkout. 0 = no limit.', 'ss-shipping' ),
				'default'     => '0',
				'desc_tip'    => true,
			),
			'min_cost'         => array(
				'title'       => __( 'Minimum rate cost', 'ss-shipping' ),
				'type'        => 'price',
				'description' => __( 'Hide rates below this amount.', 'ss-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'max_cost'         => array(
				'title'       => __( 'Maximum rate cost', 'ss-shipping' ),
				'type'        => 'price',
				'description' => __( 'Hide rates above this amount.', 'ss-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'allowed_services' => array(
				'title'       => __( 'Allowed services', 'ss-shipping' ),
				'type'        => 'textarea',
				'description' => __( 'Comma-separated ShipStation service codes. Leave blank to allow all returned services.', 'ss-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'service_names'    => array(
				'title'       => __( 'Custom service names', 'ss-shipping' ),
				'type'        => 'textarea',
				'description' => __( 'One per line: service_code|Display Name', 'ss-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'carrier_ids'      => array(
				'title'       => __( 'Carrier IDs', 'ss-shipping' ),
				'type'        => 'text',
				'description' => __( 'Optional comma-separated carrier IDs to limit rate shopping.', 'ss-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'cache_ttl'        => array(
				'title'       => __( 'Rate cache TTL (seconds)', 'ss-shipping' ),
				'type'        => 'number',
				'default'     => '900',
				'desc_tip'    => true,
			),
			'disable_cache'    => array(
				'title'   => __( 'Disable rate cache', 'ss-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Always request fresh rates from ShipStation', 'ss-shipping' ),
				'default' => 'no',
			),
			'default_weight'   => array(
				'title'   => __( 'Default package weight (oz)', 'ss-shipping' ),
				'type'    => 'decimal',
				'default' => '16',
			),
			'min_weight'       => array(
				'title'   => __( 'Minimum package weight (oz)', 'ss-shipping' ),
				'type'    => 'decimal',
				'default' => '1',
			),
			'default_length'   => array(
				'title'   => __( 'Default length (in)', 'ss-shipping' ),
				'type'    => 'decimal',
				'default' => '10',
			),
			'default_width'    => array(
				'title'   => __( 'Default width (in)', 'ss-shipping' ),
				'type'    => 'decimal',
				'default' => '8',
			),
			'default_height'   => array(
				'title'   => __( 'Default height (in)', 'ss-shipping' ),
				'type'    => 'decimal',
				'default' => '4',
			),
			'packing_boxes'    => array(
				'title'       => __( 'Packing boxes (JSON)', 'ss-shipping' ),
				'type'        => 'textarea',
				'description' => __( 'Optional JSON array of box definitions with length, width, height, extra_weight, max_items, and conditions.', 'ss-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'notify_customer'  => array(
				'title'   => __( 'Customer notifications', 'ss-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Email customers when a label is purchased', 'ss-shipping' ),
				'default' => 'yes',
			),
		);
	}

	public function process_admin_options(): bool {
		$processed = parent::process_admin_options();

		$api_key = $this->get_option( 'api_key', '' );

		if ( '' !== trim( (string) $api_key ) ) {
			$client = $this->get_client();
			$result = $client->validate_credentials();

			if ( is_wp_error( $result ) ) {
				\WC_Admin_Settings::add_error( $result->get_error_message() );
			} else {
				\WC_Admin_Settings::add_message( __( 'ShipStation API credentials validated successfully.', 'ss-shipping' ) );
			}
		}

		return $processed;
	}

	/**
	 * @param array<int, array<string, mixed>> $package Package data from WooCommerce.
	 */
	public function calculate_shipping( $package = array() ): void {
		if ( 'yes' !== $this->enabled ) {
			return;
		}

		$settings = $this->get_settings_array();
		$finder   = new RateFinder( $this->get_client() );
		$rates    = $finder->find_rates(
			$package['destination'] ?? array(),
			$package['contents'] ?? array(),
			$settings
		);

		if ( is_wp_error( $rates ) ) {
			if ( 'yes' === $this->get_option( 'debug', 'no' ) ) {
				wc_get_logger()->error( $rates->get_error_message(), array( 'source' => 'ss-shipping' ) );
			}
			return;
		}

		foreach ( $rates as $rate ) {
			$service_code = RateFinder::get_service_code( $rate );
			$label        = RateFinder::get_rate_label( $rate, $settings );
			$cost         = RateFinder::get_rate_amount( $rate );

			$this->add_rate(
				array(
					'id'        => $this->get_rate_id( $service_code, $rate ),
					'label'     => $label,
					'cost'      => $cost,
					'meta_data' => array(
						'ss_rate_id'     => $rate['rate_id'] ?? '',
						'ss_service_code'=> $service_code,
						'ss_carrier_id'  => $rate['carrier_id'] ?? '',
						'ss_rate'        => $rate,
					),
				)
			);
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_settings_array(): array {
		$settings = array();

		foreach ( array_keys( $this->instance_form_fields ) as $key ) {
			$settings[ $key ] = $this->get_option( $key );
		}

		return $settings;
	}

	public function get_client(): Client {
		return new Client(
			(string) $this->get_option( 'api_key', '' ),
			'yes' === $this->get_option( 'sandbox', 'no' ),
			'yes' === $this->get_option( 'debug', 'no' )
		);
	}

	/**
	 * @param array<string, mixed> $rate API rate row.
	 */
	private function get_rate_id( string $service_code, array $rate ): string {
		$rate_id = $rate['rate_id'] ?? $service_code;

		return $this->id . ':' . sanitize_title( (string) $rate_id );
	}

	/**
	 * @return self|null
	 */
	public static function get_default_instance(): ?self {
		$zones = \WC_Shipping_Zones::get_zones();

		foreach ( $zones as $zone ) {
			foreach ( $zone['shipping_methods'] as $method ) {
				if ( $method instanceof self ) {
					return $method;
				}
			}
		}

		$zone = new \WC_Shipping_Zone( 0 );

		foreach ( $zone->get_shipping_methods() as $method ) {
			if ( $method instanceof self ) {
				return $method;
			}
		}

		return null;
	}
}
