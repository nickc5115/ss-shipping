<?php
/**
 * My Account tracking table.
 *
 * @package SS_Shipping
 *
 * @var string $id
 * @var array<int, array<string, mixed>> $shipments
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $shipments ) ) {
	return;
}
?>
<h2><?php esc_html_e( 'Tracking Information', 'ss-shipping' ); ?></h2>

<table class="shop_table shop_table_responsive ss-shipping-tracking">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Postage Type', 'ss-shipping' ); ?></th>
			<th><?php esc_html_e( 'Tracking Number', 'ss-shipping' ); ?></th>
			<th><?php esc_html_e( 'Status', 'ss-shipping' ); ?></th>
			<th><?php esc_html_e( 'Date', 'ss-shipping' ); ?></th>
			<th>&nbsp;</th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $shipments as $shipment ) : ?>
			<tr>
				<td data-title="<?php esc_attr_e( 'Postage Type', 'ss-shipping' ); ?>">
					<?php
					if ( ! empty( $shipment['service'] ) && ! empty( $shipment['rates'][ $shipment['service'] ] ) ) {
						$rate = $shipment['rates'][ $shipment['service'] ];
						echo esc_html( $rate['postage_description'] ?? $rate['service'] ?? '-' );
					} else {
						echo '-';
					}
					?>
				</td>
				<td data-title="<?php esc_attr_e( 'Tracking Number', 'ss-shipping' ); ?>">
					<?php if ( ! empty( $shipment['carrier_tracking_code'] ) && ! empty( $shipment['tracking_url'] ) ) : ?>
						<a href="<?php echo esc_url( $shipment['tracking_url'] ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html( $shipment['carrier_tracking_code'] ); ?>
						</a>
					<?php else : ?>
						-
					<?php endif; ?>
				</td>
				<td data-title="<?php esc_attr_e( 'Status', 'ss-shipping' ); ?>">
					<?php echo esc_html( $shipment['status_name'] ?? $shipment['status'] ?? '-' ); ?>
				</td>
				<td data-title="<?php esc_attr_e( 'Date', 'ss-shipping' ); ?>">
					<?php echo esc_html( ! empty( $shipment['ship_date'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $shipment['ship_date'] ) ) : '-' ); ?>
				</td>
				<td>
					<?php if ( ! empty( $shipment['tracking_events'] ) ) : ?>
						<button type="button" class="button ss-shipping-toggle-events" data-target="ss-shipment-events-<?php echo esc_attr( (string) $shipment['id'] ); ?>">
							<?php esc_html_e( 'Track', 'ss-shipping' ); ?>
						</button>
					<?php endif; ?>
				</td>
			</tr>
			<?php if ( ! empty( $shipment['tracking_events'] ) ) : ?>
				<tr id="ss-shipment-events-<?php echo esc_attr( (string) $shipment['id'] ); ?>" class="ss-shipment-events" hidden>
					<td colspan="5">
						<h3><?php esc_html_e( 'Tracking History', 'ss-shipping' ); ?></h3>
						<ul>
							<?php foreach ( $shipment['tracking_events'] as $event ) : ?>
								<?php if ( ! empty( $event['type'] ) && str_contains( (string) $event['type'], 'buy' ) ) { continue; } ?>
								<li>
									<strong><?php echo esc_html( $event['title'] ?? '' ); ?></strong>
									<?php echo esc_html( $event['subtitle'] ?? '' ); ?>
									<?php if ( ! empty( $event['created_at'] ) ) : ?>
										<time datetime="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( $event['created_at'] ) ) ); ?>">
											<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $event['created_at'] ) ) ); ?>
										</time>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</td>
				</tr>
			<?php endif; ?>
		<?php endforeach; ?>
	</tbody>
</table>
