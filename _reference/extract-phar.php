<?php
/**
 * Run locally: php _reference/extract-phar.php
 * Extracts the original plugin PHAR for private reference only.
 */

$phar_path = dirname( __DIR__, 2 ) . '/Downloads/wc-shipstation-shipping-pro/includes.phar';

if ( ! file_exists( $phar_path ) ) {
	$phar_path = '/Users/nickcarfagno/Downloads/wc-shipstation-shipping-pro/includes.phar';
}

$out_dir = __DIR__ . '/wc-shipstation-extracted';

if ( ! file_exists( $phar_path ) ) {
	fwrite( STDERR, "PHAR not found at: {$phar_path}\n" );
	exit( 1 );
}

if ( ! class_exists( 'Phar' ) ) {
	fwrite( STDERR, "PHP phar extension is required.\n" );
	exit( 1 );
}

if ( ! is_dir( $out_dir ) ) {
	mkdir( $out_dir, 0755, true );
}

$phar = new Phar( $phar_path );
$phar->extractTo( $out_dir, null, true );

echo "PHAR extracted to: {$out_dir}\n";
