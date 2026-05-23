<?php
/**
 * HTML tracking email partial.
 *
 * @package SS_Shipping
 *
 * @var string $id
 * @var array<int, array<string, mixed>> $shipments
 * @var string $viewOrderUrl
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $shipments ) ) {
	return;
}
?>
<h2><?php esc_html_e( 'Tracking Information', 'ss-shipping' ); ?></h2>
<table class="td" cellspacing="0" cellpadding="6" style="width: 100%; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;" border="1">
	<thead>
		<tr>
			<th scope="col" class="td" style="text-align: left;"><?php esc_html_e( 'Tracking Number', 'ss-shipping' ); ?></th>
			<th scope="col" class="td" style="text-align: left;"><?php esc_html_e( 'Status', 'ss-shipping' ); ?></th>
			<th scope="col" class="td" style="text-align: left;"><?php esc_html_e( 'Date', 'ss-shipping' ); ?></th>
			<th scope="col" class="td" style="text-align: left;">&nbsp;</th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $shipments as $shipment ) : ?>
			<tr>
				<td class="td" style="text-align: left;">
					<?php if ( ! empty( $shipment['carrier_tracking_code'] ) && ! empty( $shipment['tracking_url'] ) ) : ?>
						<a href="<?php echo esc_url( $shipment['tracking_url'] ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html( $shipment['carrier_tracking_code'] ); ?>
						</a>
					<?php else : ?>
						-
					<?php endif; ?>
				</td>
				<td class="td" style="text-align: left;">
					<?php echo esc_html( $shipment['status_name'] ?? $shipment['status'] ?? '-' ); ?>
				</td>
				<td class="td" style="text-align: left;">
					<?php echo esc_html( ! empty( $shipment['ship_date'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $shipment['ship_date'] ) ) : '-' ); ?>
				</td>
				<td class="td" style="text-align: left;">
					<a href="<?php echo esc_url( ! empty( $shipment['tracking_url'] ) ? $shipment['tracking_url'] : $viewOrderUrl ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Track', 'ss-shipping' ); ?>
					</a>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
<br />
