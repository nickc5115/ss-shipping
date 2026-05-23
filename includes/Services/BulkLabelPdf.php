<?php
/**
 * Bulk consolidated label PDF download.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Services;

use SS_Shipping\Storage\ShipmentMeta;
use WP_Error;

defined( 'ABSPATH' ) || exit;

class BulkLabelPdf {

	/**
	 * @param array<int> $order_ids Order IDs.
	 */
	public function build_download_url( array $order_ids ): string|WP_Error {
		$urls = $this->collect_label_urls( $order_ids );

		if ( empty( $urls ) ) {
			return new WP_Error( 'ss_shipping_no_labels', __( 'No label PDFs were found for the selected orders.', 'ss-shipping' ) );
		}

		if ( class_exists( '\\setasign\\Fpdi\\Fpdi' ) ) {
			return $this->merge_with_fpdi( $urls );
		}

		return $this->store_urls_as_zip( $urls );
	}

	/**
	 * @param array<int> $order_ids Order IDs.
	 * @return array<int, string>
	 */
	private function collect_label_urls( array $order_ids ): array {
		$urls = array();

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				continue;
			}

			foreach ( ShipmentMeta::get_shipments( $order ) as $shipment ) {
				if ( ! empty( $shipment['label_url'] ) ) {
					$urls[] = (string) $shipment['label_url'];
				}
			}
		}

		return $urls;
	}

	/**
	 * @param array<int, string> $urls Label PDF URLs.
	 */
	private function merge_with_fpdi( array $urls ): string|WP_Error {
		try {
			$pdf = new \setasign\Fpdi\Fpdi();

			foreach ( $urls as $url ) {
				$contents = $this->download_url( $url );

				if ( is_wp_error( $contents ) ) {
					continue;
				}

				$temp = wp_tempnam( 'ss-label.pdf' );

				if ( ! $temp ) {
					continue;
				}

				file_put_contents( $temp, $contents );
				$page_count = $pdf->setSourceFile( $temp );
				unlink( $temp );

				for ( $page = 1; $page <= $page_count; $page++ ) {
					$template = $pdf->importPage( $page );
					$size     = $pdf->getTemplateSize( $template );
					$pdf->AddPage( $size['orientation'], array( $size['width'], $size['height'] ) );
					$pdf->useTemplate( $template );
				}
			}

			$output = wp_tempnam( 'ss-labels-merged.pdf' );

			if ( ! $output ) {
				return new WP_Error( 'ss_shipping_pdf_error', __( 'Unable to create merged PDF file.', 'ss-shipping' ) );
			}

			$pdf->Output( $output, 'F' );

			return $this->publish_temp_file( $output, 'ss-shipping-labels.pdf' );
		} catch ( \Throwable $exception ) {
			return new WP_Error( 'ss_shipping_pdf_error', $exception->getMessage() );
		}
	}

	/**
	 * @param array<int, string> $urls Label PDF URLs.
	 */
	private function store_urls_as_zip( array $urls ): string|WP_Error {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'ss_shipping_zip_unavailable', __( 'ZipArchive is required to download multiple labels.', 'ss-shipping' ) );
		}

		$zip_path = wp_tempnam( 'ss-labels.zip' );
		$zip      = new \ZipArchive();

		if ( true !== $zip->open( $zip_path, \ZipArchive::OVERWRITE ) ) {
			return new WP_Error( 'ss_shipping_zip_error', __( 'Unable to create labels archive.', 'ss-shipping' ) );
		}

		foreach ( $urls as $index => $url ) {
			$contents = $this->download_url( $url );

			if ( is_wp_error( $contents ) ) {
				continue;
			}

			$zip->addFromString( 'label-' . ( $index + 1 ) . '.pdf', $contents );
		}

		$zip->close();

		return $this->publish_temp_file( $zip_path, 'ss-shipping-labels.zip' );
	}

	private function download_url( string $url ): string|WP_Error {
		$response = wp_remote_get( $url, array( 'timeout' => 30 ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code >= 400 ) {
			return new WP_Error( 'ss_shipping_download_failed', __( 'Failed to download a label file.', 'ss-shipping' ) );
		}

		return (string) wp_remote_retrieve_body( $response );
	}

	private function publish_temp_file( string $path, string $filename ): string {
		$upload = wp_upload_bits( $filename, null, file_get_contents( $path ) );
		@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		return $upload['url'] ?? '';
	}
}
