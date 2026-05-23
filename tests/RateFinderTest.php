<?php
/**
 * RateFinder unit tests.
 *
 * @package SS_Shipping
 */

declare(strict_types=1);

namespace SS_Shipping\Tests;

use PHPUnit\Framework\TestCase;
use SS_Shipping\Shipping\RateFinder;

final class RateFinderTest extends TestCase {

	public function test_filters_by_cost_and_service(): void {
		$finder = new RateFinder( $this->createMock( \SS_Shipping\Api\Client::class ) );
		$rates  = array(
			array(
				'service_code'    => 'usps_priority',
				'shipping_amount' => array( 'amount' => 5.25 ),
			),
			array(
				'service_code'    => 'ups_ground',
				'shipping_amount' => array( 'amount' => 15.00 ),
			),
		);

		$filtered = $finder->filter_rates(
			$rates,
			array(
				'min_cost'         => '6',
				'max_cost'         => '20',
				'allowed_services' => 'ups_ground',
				'max_rates'        => '1',
			)
		);

		$this->assertCount( 1, $filtered );
		$this->assertSame( 'ups_ground', RateFinder::get_service_code( $filtered[0] ) );
	}

	public function test_get_rate_label_uses_custom_name(): void {
		$rate = array(
			'service_code' => 'usps_priority',
			'service_type' => 'USPS Priority Mail',
		);

		$label = RateFinder::get_rate_label(
			$rate,
			array(
				'service_names' => "usps_priority|Fast USPS\n",
			)
		);

		$this->assertSame( 'Fast USPS', $label );
	}
}
