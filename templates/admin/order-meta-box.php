<?php
/**
 * Order admin meta box template.
 *
 * @package SS_Shipping
 *
 * @var WC_Order $order
 * @var array<int, array<string, mixed>> $shipments
 * @var SS_Shipping\Shipping\ShippingMethod|null $method
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ss-shipping-meta-box" data-order-id="<?php echo esc_attr( (string) $order->get_id() ); ?>">
	<?php if ( ! $method ) : ?>
		<p><?php esc_html_e( 'Add the ShipStation shipping method to a shipping zone to enable label purchase.', 'ss-shipping' ); ?></p>
	<?php else : ?>
		<div class="ss-shipping-actions">
			<button type="button" class="button ss-shipping-load-rates"><?php esc_html_e( 'Load rates', 'ss-shipping' ); ?></button>
			<label>
				<input type="checkbox" class="ss-shipping-return-label" value="1" />
				<?php esc_html_e( 'Return label', 'ss-shipping' ); ?>
			</label>
		</div>

		<div class="ss-shipping-rates" hidden>
			<label for="ss-shipping-rate-select"><?php esc_html_e( 'Select rate', 'ss-shipping' ); ?></label>
			<select id="ss-shipping-rate-select" class="ss-shipping-rate-select"></select>
			<button type="button" class="button button-primary ss-shipping-buy-label"><?php esc_html_e( 'Buy label', 'ss-shipping' ); ?></button>
		</div>

		<p class="ss-shipping-status" aria-live="polite"></p>
	<?php endif; ?>

	<?php if ( ! empty( $shipments ) ) : ?>
		<table class="widefat striped ss-shipping-shipments-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Tracking', 'ss-shipping' ); ?></th>
					<th><?php esc_html_e( 'Status', 'ss-shipping' ); ?></th>
					<th><?php esc_html_e( 'Date', 'ss-shipping' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'ss-shipping' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $shipments as $shipment ) : ?>
					<tr>
						<td>
							<?php if ( ! empty( $shipment['tracking_url'] ) && ! empty( $shipment['carrier_tracking_code'] ) ) : ?>
								<a href="<?php echo esc_url( $shipment['tracking_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html( $shipment['carrier_tracking_code'] ); ?>
								</a>
							<?php else : ?>
								&mdash;
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $shipment['status_name'] ?? $shipment['status'] ?? '-' ); ?></td>
						<td><?php echo esc_html( $shipment['ship_date'] ?? '-' ); ?></td>
						<td>
							<?php if ( ! empty( $shipment['label_url'] ) ) : ?>
								<a class="button" href="<?php echo esc_url( $shipment['label_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Print', 'ss-shipping' ); ?>
								</a>
							<?php endif; ?>
							<?php if ( ! empty( $shipment['id'] ) && ( $shipment['status'] ?? '' ) !== 'voided' ) : ?>
								<button type="button" class="button ss-shipping-refund-label" data-shipment-id="<?php echo esc_attr( (string) $shipment['id'] ); ?>">
									<?php esc_html_e( 'Void', 'ss-shipping' ); ?>
								</button>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p><?php esc_html_e( 'No shipments yet.', 'ss-shipping' ); ?></p>
	<?php endif; ?>
</div>
