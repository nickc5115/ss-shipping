<?php
/**
 * ShipStation manifest helpers.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Services;

use SS_Shipping\Api\Client;
use WP_Error;

defined( 'ABSPATH' ) || exit;

class ManifestService {

	private Client $client;

	public function __construct( Client $client ) {
		$this->client = $client;
	}

	/**
	 * @param array<int, string> $label_ids Label IDs.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_manifest( array $label_ids, string $warehouse_id = '' ): array|WP_Error {
		return $this->client->create_manifest(
			array_filter(
				array(
					'label_ids'    => array_values( $label_ids ),
					'warehouse_id' => $warehouse_id,
				)
			)
		);
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_manifest( string $manifest_id ): array|WP_Error {
		return $this->client->get_manifest( $manifest_id );
	}
}
