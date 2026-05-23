<?php
/**
 * Order admin meta box and AJAX label actions.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Admin;

use SS_Shipping\Services\BulkLabelPdf;
use SS_Shipping\Services\LabelService;
use SS_Shipping\Shipping\RateFinder;
use SS_Shipping\Shipping\ShippingMethod;
use SS_Shipping\Storage\ShipmentMeta;
use WC_Order;

defined( 'ABSPATH' ) || exit;

class OrderMetaBox {

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ), 30 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_ss_shipping_get_rates', array( $this, 'ajax_get_rates' ) );
		add_action( 'wp_ajax_ss_shipping_buy_label', array( $this, 'ajax_buy_label' ) );
		add_action( 'wp_ajax_ss_shipping_refund_label', array( $this, 'ajax_refund_label' ) );
		add_filter( 'bulk_actions-edit-shop_order', array( $this, 'register_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( $this, 'handle_bulk_actions' ), 10, 3 );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( $this, 'register_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( $this, 'handle_bulk_actions' ), 10, 3 );
	}

	public function add_meta_box(): void {
		$screens = array( 'shop_order' );

		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}

		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box(
				'ss-shipping-shipments',
				__( 'ShipStation Shipments', 'ss-shipping' ),
				array( $this, 'render_meta_box' ),
				$screen,
				'normal',
				'high'
			);
		}
	}

	public function enqueue_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}

		wp_enqueue_style(
			'ss-shipping-admin',
			SS_SHIPPING_URL . 'assets/css/admin.css',
			array(),
			SS_SHIPPING_VERSION
		);

		wp_enqueue_script(
			'ss-shipping-admin',
			SS_SHIPPING_URL . 'assets/js/admin-order.js',
			array( 'jquery' ),
			SS_SHIPPING_VERSION,
			true
		);

		wp_localize_script(
			'ss-shipping-admin',
			'ssShippingAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ss_shipping_admin' ),
				'i18n'    => array(
					'loading'      => __( 'Loading rates...', 'ss-shipping' ),
					'buying'       => __( 'Purchasing label...', 'ss-shipping' ),
					'refunding'    => __( 'Voiding label...', 'ss-shipping' ),
					'error'        => __( 'Something went wrong.', 'ss-shipping' ),
				),
			)
		);
	}

	/**
	 * @param WC_Order|\WP_Post $post_or_order Post or order object.
	 */
	public function render_meta_box( $post_or_order ): void {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order );

		if ( ! $order ) {
			return;
		}

		$shipments = ShipmentMeta::get_shipments( $order );
		$method    = ShippingMethod::get_default_instance();

		include SS_SHIPPING_PATH . 'templates/admin/order-meta-box.php';
	}

	public function ajax_get_rates(): void {
		$this->verify_request();

		$order = wc_get_order( absint( $_POST['order_id'] ?? 0 ) );

		if ( ! $order ) {
			wp_send_json_error( array( 'message' => __( 'Invalid order.', 'ss-shipping' ) ), 400 );
		}

		$method = ShippingMethod::get_default_instance();

		if ( ! $method ) {
			wp_send_json_error( array( 'message' => __( 'ShipStation shipping method is not configured.', 'ss-shipping' ) ), 400 );
		}

		$service = new LabelService( $method->get_client() );
		$rates   = $service->quote_order_rates( $order, $method->get_settings_array() );

		if ( is_wp_error( $rates ) ) {
			wp_send_json_error( array( 'message' => $rates->get_error_message() ), 400 );
		}

		$formatted = array_map(
			static function ( array $rate ) use ( $method ): array {
				$settings = $method->get_settings_array();

				return array(
					'rate_id'      => $rate['rate_id'] ?? '',
					'service_code' => RateFinder::get_service_code( $rate ),
					'label'        => RateFinder::get_rate_label( $rate, $settings ),
					'amount'       => RateFinder::get_rate_amount( $rate ),
				);
			},
			$rates
		);

		wp_send_json_success( array( 'rates' => $formatted ) );
	}

	public function ajax_buy_label(): void {
		$this->verify_request();

		$order   = wc_get_order( absint( $_POST['order_id'] ?? 0 ) );
		$rate_id = sanitize_text_field( wp_unslash( $_POST['rate_id'] ?? '' ) );
		$return_label = '1' === ( $_POST['return_label'] ?? '0' );

		if ( ! $order ) {
			wp_send_json_error( array( 'message' => __( 'Invalid order.', 'ss-shipping' ) ), 400 );
		}

		$method = ShippingMethod::get_default_instance();

		if ( ! $method ) {
			wp_send_json_error( array( 'message' => __( 'ShipStation shipping method is not configured.', 'ss-shipping' ) ), 400 );
		}

		$service  = new LabelService( $method->get_client() );
		$settings = $method->get_settings_array();
		$result   = $service->buy_label( $order, $settings, $rate_id ?: null, $return_label );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'shipment' => $result,
				'message'  => __( 'Label purchased successfully.', 'ss-shipping' ),
			)
		);
	}

	public function ajax_refund_label(): void {
		$this->verify_request();

		$order       = wc_get_order( absint( $_POST['order_id'] ?? 0 ) );
		$shipment_id = sanitize_text_field( wp_unslash( $_POST['shipment_id'] ?? '' ) );

		if ( ! $order || '' === $shipment_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'ss-shipping' ) ), 400 );
		}

		$service = LabelService::for_order( $order );

		if ( ! $service ) {
			wp_send_json_error( array( 'message' => __( 'ShipStation shipping method is not configured.', 'ss-shipping' ) ), 400 );
		}

		$result = $service->refund_label( $order, $shipment_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( array( 'message' => __( 'Label voided successfully.', 'ss-shipping' ) ) );
	}

	/**
	 * @param array<string, string> $actions Bulk actions.
	 * @return array<string, string>
	 */
	public function register_bulk_actions( array $actions ): array {
		$actions['ss_shipping_download_labels'] = __( 'Download ShipStation labels PDF', 'ss-shipping' );
		return $actions;
	}

	/**
	 * @param array<int> $order_ids Order IDs.
	 */
	public function handle_bulk_actions( string $redirect, string $action, array $order_ids ): string {
		if ( 'ss_shipping_download_labels' !== $action || empty( $order_ids ) ) {
			return $redirect;
		}

		$pdf = new BulkLabelPdf();
		$url = $pdf->build_download_url( $order_ids );

		if ( is_wp_error( $url ) ) {
			return add_query_arg( 'ss_shipping_error', rawurlencode( $url->get_error_message() ), $redirect );
		}

		wp_safe_redirect( $url );
		exit;
	}

	private function verify_request(): void {
		check_ajax_referer( 'ss_shipping_admin', 'nonce' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'ss-shipping' ) ), 403 );
		}
	}
}
