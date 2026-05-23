<?php
/**
 * Label purchase, void, and return label workflows.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Services;

use SS_Shipping\Api\Client;
use SS_Shipping\Api\ShipmentBuilder;
use SS_Shipping\Shipping\OrderPacker;
use SS_Shipping\Shipping\RateFinder;
use SS_Shipping\Shipping\ShippingMethod;
use SS_Shipping\Storage\ShipmentMeta;
use WC_Order;
use WP_Error;

defined( 'ABSPATH' ) || exit;

class LabelService {

	private Client $client;
	private OrderPacker $packer;

	public function __construct( Client $client, ?OrderPacker $packer = null ) {
		$this->client = $client;
		$this->packer = $packer ?? new OrderPacker();
	}

	/**
	 * @param array<string, mixed> $settings Method settings.
	 * @return array<string, mixed>|WP_Error
	 */
	public function buy_label( WC_Order $order, array $settings, ?string $rate_id = null, bool $return_label = false ): array|WP_Error {
		$GLOBALS['ss_shipping_current_order_id'] = $order->get_id();

		$packages = $this->packer->pack_for_order( $order, $settings );

		if ( $rate_id ) {
			$label = $this->client->buy_label_for_rate(
				$rate_id,
				array(
					'label_format' => 'pdf',
					'label_layout' => '4x6',
				)
			);
		} else {
			$shipment_response = $this->client->create_shipment(
				ShipmentBuilder::build_order_shipment( $order, $packages, $settings, $return_label )
			);

			if ( is_wp_error( $shipment_response ) ) {
				return $shipment_response;
			}

			$shipment_id = $shipment_response['shipments'][0]['shipment_id'] ?? $shipment_response['shipment_id'] ?? '';

			if ( '' === $shipment_id ) {
				return new WP_Error( 'ss_shipping_missing_shipment', __( 'ShipStation did not return a shipment ID.', 'ss-shipping' ) );
			}

			$label = $this->client->buy_label_for_shipment(
				$shipment_id,
				array(
					'label_format' => 'pdf',
					'label_layout' => '4x6',
				)
			);
		}

		if ( is_wp_error( $label ) ) {
			return $label;
		}

		$shipment = ShipmentMeta::from_label_response( $label );
		ShipmentMeta::add_shipment( $order, $shipment );

		$order->add_order_note(
			sprintf(
				/* translators: %s: tracking number */
				__( 'ShipStation label purchased. Tracking: %s', 'ss-shipping' ),
				$shipment['carrier_tracking_code'] ?: __( 'pending', 'ss-shipping' )
			),
			false,
			true
		);

		if ( 'yes' === ( $settings['notify_customer'] ?? 'yes' ) ) {
			do_action( 'ss_shipping_tracking_created', $order, $shipment );
		}

		unset( $GLOBALS['ss_shipping_current_order_id'] );

		return $shipment;
	}

	/**
	 * @return true|WP_Error
	 */
	public function refund_label( WC_Order $order, string $shipment_id ): bool|WP_Error {
		$shipments = ShipmentMeta::get_shipments( $order );
		$target    = null;

		foreach ( $shipments as $shipment ) {
			if ( ( $shipment['id'] ?? '' ) === $shipment_id ) {
				$target = $shipment;
				break;
			}
		}

		if ( null === $target || empty( $target['label_id'] ) ) {
			return new WP_Error( 'ss_shipping_label_not_found', __( 'Shipment label not found.', 'ss-shipping' ) );
		}

		$result = $this->client->void_label( (string) $target['label_id'] );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		ShipmentMeta::update_shipment(
			$order,
			$shipment_id,
			array(
				'status'      => 'voided',
				'status_name' => __( 'Voided', 'ss-shipping' ),
			)
		);

		$order->add_order_note( __( 'ShipStation label voided.', 'ss-shipping' ), false, true );

		return true;
	}

	/**
	 * @param array<string, mixed> $settings Method settings.
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function quote_order_rates( WC_Order $order, array $settings ): array|WP_Error {
		$packages = $this->packer->pack_for_order( $order, $settings );
		$finder   = new RateFinder( $this->client );

		return $finder->find_rates(
			array(
				'first_name' => $order->get_shipping_first_name(),
				'last_name'  => $order->get_shipping_last_name(),
				'company'    => $order->get_shipping_company(),
				'address_1'  => $order->get_shipping_address_1(),
				'address_2'  => $order->get_shipping_address_2(),
				'city'       => $order->get_shipping_city(),
				'state'      => $order->get_shipping_state(),
				'postcode'   => $order->get_shipping_postcode(),
				'country'    => $order->get_shipping_country(),
			),
			$this->packer->contents_from_order( $order ),
			$settings
		);
	}

	public static function for_order( WC_Order $order ): ?self {
		$method = ShippingMethod::get_default_instance();

		if ( ! $method ) {
			return null;
		}

		return new self( $method->get_client() );
	}
}
