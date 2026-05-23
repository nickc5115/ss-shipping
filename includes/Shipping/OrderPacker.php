<?php
/**
 * Box packing engine with configurable boxes and product conditions.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Shipping;

defined( 'ABSPATH' ) || exit;

class OrderPacker {

	/**
	 * @param array<int, array<string, mixed>> $contents WC package contents.
	 * @param array<string, mixed> $settings Method settings.
	 * @return array<int, array<string, mixed>>
	 */
	public function pack( array $contents, array $settings ): array {
		$boxes = $this->get_boxes( $settings );

		if ( empty( $boxes ) ) {
			return array( $this->build_default_package( $contents, $settings ) );
		}

		$parcels = array();

		foreach ( $boxes as $box ) {
			$matched = $this->match_items_to_box( $contents, $box );

			if ( empty( $matched['items'] ) ) {
				continue;
			}

			$parcels[] = $this->build_package_from_box( $matched['items'], $box, $settings );
			$contents  = $matched['remaining'];
		}

		if ( ! empty( $contents ) ) {
			$parcels[] = $this->build_default_package( $contents, $settings );
		}

		return ! empty( $parcels ) ? $parcels : array( $this->build_default_package( array(), $settings ) );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function get_boxes( array $settings ): array {
		$raw = $settings['packing_boxes'] ?? '';

		if ( is_array( $raw ) ) {
			return $raw;
		}

		if ( '' === trim( (string) $raw ) ) {
			return array();
		}

		$decoded = json_decode( (string) $raw, true );

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * @param array<int, array<string, mixed>> $contents Package contents.
	 * @return array{items: array<int, array<string, mixed>>, remaining: array<int, array<string, mixed>>}
	 */
	private function match_items_to_box( array $contents, array $box ): array {
		$operator = $box['items_operator'] ?? 'all';
		$matched  = array();
		$remaining = array();

		foreach ( $contents as $item ) {
			$product = $item['data'] ?? null;

			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$passes = $this->product_matches_conditions( $product, $box['conditions'] ?? array(), $operator );

			if ( $passes ) {
				$matched[] = $item;
			} else {
				$remaining[] = $item;
			}
		}

		$max_items = isset( $box['max_items'] ) ? (int) $box['max_items'] : 0;

		if ( $max_items > 0 && count( $matched ) > $max_items ) {
			$remaining = array_merge( array_slice( $matched, $max_items ), $remaining );
			$matched   = array_slice( $matched, 0, $max_items );
		}

		return array(
			'items'     => $matched,
			'remaining' => $remaining,
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $conditions Product conditions.
	 */
	private function product_matches_conditions( \WC_Product $product, array $conditions, string $operator ): bool {
		if ( empty( $conditions ) ) {
			return true;
		}

		$match_mode = $conditions['mode'] ?? 'include';

		if ( 'exclude' === $match_mode ) {
			return ! $this->evaluate_conditions( $product, $conditions, $operator );
		}

		return $this->evaluate_conditions( $product, $conditions, $operator );
	}

	/**
	 * @param array<int, array<string, mixed>> $conditions Product conditions.
	 */
	private function evaluate_conditions( \WC_Product $product, array $conditions, string $operator ): bool {
		$rules = $conditions['rules'] ?? $conditions;

		if ( isset( $conditions['rules'] ) ) {
			$rules = $conditions['rules'];
		}

		if ( ! is_array( $rules ) || empty( $rules ) ) {
			return true;
		}

		$results = array();

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}

			$field    = $rule['field'] ?? '';
			$compare  = $rule['compare'] ?? 'equals';
			$expected = $rule['value'] ?? '';

			$actual = match ( $field ) {
				'category' => array_map( 'intval', wc_get_product_term_ids( $product->get_id(), 'product_cat' ) ),
				'tag'      => array_map( 'intval', wc_get_product_term_ids( $product->get_id(), 'product_tag' ) ),
				'sku'      => $product->get_sku(),
				'weight'   => (float) wc_get_weight( $product->get_weight() ?: 0, 'oz' ),
				default    => $product->get_id(),
			};

			$results[] = $this->compare_value( $actual, $expected, $compare );
		}

		if ( empty( $results ) ) {
			return true;
		}

		return 'any' === $operator ? in_array( true, $results, true ) : ! in_array( false, $results, true );
	}

	private function compare_value( mixed $actual, mixed $expected, string $compare ): bool {
		if ( is_array( $actual ) ) {
			return match ( $compare ) {
				'not_in'  => ! in_array( (string) $expected, array_map( 'strval', $actual ), true ),
				default   => in_array( (string) $expected, array_map( 'strval', $actual ), true ),
			};
		}

		return match ( $compare ) {
			'not_equals' => (string) $actual !== (string) $expected,
			'greater'  => (float) $actual > (float) $expected,
			'less'     => (float) $actual < (float) $expected,
			default    => (string) $actual === (string) $expected,
		};
	}

	/**
	 * @param array<int, array<string, mixed>> $contents Package contents.
	 * @return array<string, mixed>
	 */
	private function build_default_package( array $contents, array $settings ): array {
		$weight = $this->calculate_weight( $contents, $settings );

		return array(
			'weight'     => array(
				'value' => $weight,
				'unit'  => 'ounce',
			),
			'dimensions' => array(
				'length' => (float) ( $settings['default_length'] ?? 10 ),
				'width'  => (float) ( $settings['default_width'] ?? 8 ),
				'height' => (float) ( $settings['default_height'] ?? 4 ),
				'unit'   => 'inch',
			),
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $items Matched items.
	 * @return array<string, mixed>
	 */
	private function build_package_from_box( array $items, array $box, array $settings ): array {
		$weight = $this->calculate_weight( $items, $settings ) + (float) ( $box['extra_weight'] ?? 0 );

		return array(
			'weight'     => array(
				'value' => max( (float) ( $settings['min_weight'] ?? 1 ), $weight ),
				'unit'  => 'ounce',
			),
			'dimensions' => array(
				'length' => (float) ( $box['length'] ?? $settings['default_length'] ?? 10 ),
				'width'  => (float) ( $box['width'] ?? $settings['default_width'] ?? 8 ),
				'height' => (float) ( $box['height'] ?? $settings['default_height'] ?? 4 ),
				'unit'   => 'inch',
			),
			'package_code' => $box['package_code'] ?? null,
		);
	}

	/**
	 * @param array<int, array<string, mixed>> $contents Package contents.
	 */
	private function calculate_weight( array $contents, array $settings ): float {
		$weight = 0.0;

		foreach ( $contents as $item ) {
			$product = $item['data'] ?? null;

			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$product_weight = (float) wc_get_weight( $product->get_weight() ?: 0, 'oz' );
			$qty            = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
			$weight        += max( 0, $product_weight ) * $qty;
		}

		if ( $weight <= 0 ) {
			$weight = (float) ( $settings['default_weight'] ?? 16 );
		}

		return max( (float) ( $settings['min_weight'] ?? 1 ), $weight );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function pack_for_order( \WC_Order $order, array $settings ): array {
		return $this->pack( $this->contents_from_order( $order ), $settings );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function contents_from_order( \WC_Order $order ): array {
		$contents = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();

			if ( ! $product ) {
				continue;
			}

			$contents[ 'item_' . $item_id ] = array(
				'data'     => $product,
				'quantity' => (int) $item->get_quantity(),
			);
		}

		return $contents;
	}
}
