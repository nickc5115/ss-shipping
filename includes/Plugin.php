<?php
/**
 * Main plugin bootstrap.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping;

use SS_Shipping\MultiVendor\MultiVendorBridge;
use SS_Shipping\Admin\OrderMetaBox;
use SS_Shipping\Cron\ImportShipments;
use SS_Shipping\Cron\UpdateTracking;
use SS_Shipping\Emails\TrackingEmail;
use SS_Shipping\Shipping\ShippingMethod;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public function register(): void {
		$this->declare_hpos_compatibility();
		$this->register_shipping_method();
		$this->register_admin();
		$this->register_cron();
		$this->register_emails();
		$this->register_frontend();
		( new MultiVendorBridge() )->register_filter();
	}

	public static function activate(): void {
		if ( ! wp_next_scheduled( ImportShipments::HOOK ) ) {
			wp_schedule_event( time(), 'hourly', ImportShipments::HOOK );
		}

		if ( ! wp_next_scheduled( UpdateTracking::HOOK ) ) {
			wp_schedule_event( time(), 'hourly', UpdateTracking::HOOK );
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( ImportShipments::HOOK );
		wp_clear_scheduled_hook( UpdateTracking::HOOK );
	}

	private function declare_hpos_compatibility(): void {
		add_action(
			'before_woocommerce_init',
			static function (): void {
				if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
						'custom_order_tables',
						SS_SHIPPING_FILE,
						true
					);
				}
			}
		);
	}

	private function register_shipping_method(): void {
		add_action(
			'woocommerce_shipping_init',
			static function (): void {
				require_once SS_SHIPPING_PATH . 'includes/Shipping/ShippingMethod.php';
			}
		);

		add_filter(
			'woocommerce_shipping_methods',
			static function ( array $methods ): array {
				$methods['ss_shipstation'] = ShippingMethod::class;
				return $methods;
			}
		);
	}

	private function register_admin(): void {
		if ( is_admin() ) {
			( new OrderMetaBox() )->register();
		}
	}

	private function register_cron(): void {
		( new ImportShipments() )->register();
		( new UpdateTracking() )->register();
	}

	private function register_emails(): void {
		( new TrackingEmail() )->register();
	}

	private function register_frontend(): void {
		add_action(
			'woocommerce_view_order',
			array( $this, 'render_my_account_tracking' ),
			20
		);
	}

	public function render_my_account_tracking( int $order_id ): void {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		$shipments = Storage\ShipmentMeta::get_shipments( $order );

		if ( empty( $shipments ) ) {
			return;
		}

		wc_get_template(
			'myaccount/tracking-info.php',
			array(
				'id'        => 'ss-shipping',
				'shipments' => $shipments,
			),
			'',
			SS_SHIPPING_PATH . 'templates/'
		);
	}
}
