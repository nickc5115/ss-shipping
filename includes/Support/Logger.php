<?php
/**
 * Debug logger wrapper.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Support;

defined( 'ABSPATH' ) || exit;

class Logger {

	private bool $enabled;

	public function __construct( bool $enabled = false ) {
		$this->enabled = $enabled;
	}

	/**
	 * @param array<string, mixed> $context Context data.
	 */
	public function debug( string $message, array $context = array() ): void {
		if ( ! $this->enabled ) {
			return;
		}

		$this->log( 'debug', $message, $context );
	}

	/**
	 * @param array<string, mixed> $context Context data.
	 */
	public function error( string $message, array $context = array() ): void {
		$this->log( 'error', $message, $context );
	}

	/**
	 * @param array<string, mixed> $context Context data.
	 */
	private function log( string $level, string $message, array $context ): void {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->log(
				$level,
				$message . ( $context ? ' ' . wp_json_encode( $context ) : '' ),
				array( 'source' => 'ss-shipping' )
			);
			return;
		}

		error_log( '[ss-shipping][' . $level . '] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
