<?php
/**
 * Plugin Name: SS Shipping for WooCommerce
 * Plugin URI: https://github.com/ss-shipping/ss-shipping
 * Description: ShipStation live shipping rates, label purchase, tracking notifications, and shipment import for WooCommerce.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * Author: SS Shipping
 * Text Domain: ss-shipping
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 *
 * @package SS_Shipping
 */

defined( 'ABSPATH' ) || exit;

define( 'SS_SHIPPING_VERSION', '1.0.0' );
define( 'SS_SHIPPING_FILE', __FILE__ );
define( 'SS_SHIPPING_PATH', plugin_dir_path( __FILE__ ) );
define( 'SS_SHIPPING_URL', plugin_dir_url( __FILE__ ) );

if ( file_exists( SS_SHIPPING_PATH . 'vendor/autoload.php' ) ) {
	require_once SS_SHIPPING_PATH . 'vendor/autoload.php';
} else {
	require_once SS_SHIPPING_PATH . 'includes/autoload.php';
}

/**
 * Initialize plugin after WooCommerce loads.
 */
function ss_shipping_init(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function (): void {
				echo '<div class="notice notice-error"><p>';
				esc_html_e( 'SS Shipping requires WooCommerce to be installed and active.', 'ss-shipping' );
				echo '</p></div>';
			}
		);
		return;
	}

	SS_Shipping\Plugin::instance()->register();
}
add_action( 'plugins_loaded', 'ss_shipping_init', 20 );

register_activation_hook( __FILE__, array( 'SS_Shipping\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SS_Shipping\\Plugin', 'deactivate' ) );
