<?php
/**
 * ShipmentMeta unit tests.
 *
 * @package SS_Shipping
 */

declare(strict_types=1);

namespace SS_Shipping\Tests;

use PHPUnit\Framework\TestCase;
use SS_Shipping\Storage\ShipmentMeta;

final class ShipmentMetaTest extends TestCase {

	public function test_normalizes_shipment_shape(): void {
		$shipment = ShipmentMeta::normalize_shipment(
			array(
				'service' => 'ups_ground',
			)
		);

		$this->assertNotEmpty( $shipment['id'] );
		$this->assertIsArray( $shipment['rates'] );
		$this->assertIsArray( $shipment['tracking_events'] );
	}

	public function test_builds_shipment_from_label_response(): void {
		$shipment = ShipmentMeta::from_label_response(
			array(
				'label_id'         => 'lbl_123',
				'shipment_id'      => 'shp_123',
				'tracking_number'  => '1Z999',
				'tracking_url'     => 'https://example.com/track',
				'label_download'   => array( 'pdf' => 'https://example.com/label.pdf' ),
			),
			array(
				'service_code' => 'ups_ground',
				'service_type' => 'UPS Ground',
			)
		);

		$this->assertSame( 'lbl_123', $shipment['label_id'] );
		$this->assertSame( '1Z999', $shipment['carrier_tracking_code'] );
		$this->assertSame( 'ups_ground', $shipment['service'] );
	}
}
