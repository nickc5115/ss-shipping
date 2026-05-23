<?php
/**
 * Customer tracking email integration.
 *
 * @package SS_Shipping
 */

namespace SS_Shipping\Emails;

use SS_Shipping\Storage\ShipmentMeta;
use WC_Email;
use WC_Order;

defined( 'ABSPATH' ) || exit;

class TrackingEmail extends WC_Email {

	/** @var array<int, array<string, mixed>> */
	public $shipments = array();

	public function __construct() {
		$this->id             = 'ss_shipping_tracking';
		$this->title          = __( 'ShipStation tracking', 'ss-shipping' );
		$this->description    = __( 'Sent to customers when a ShipStation label is purchased.', 'ss-shipping' );
		$this->customer_email = true;
		$this->template_html  = 'email/tracking-info.php';
		$this->template_plain = 'email/plain/tracking-info.php';
		$this->template_base  = SS_SHIPPING_PATH . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
		);

		add_action( 'ss_shipping_tracking_created', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();
	}

	/**
	 * @param array<string, mixed> $shipment Shipment payload.
	 */
	public function trigger( WC_Order $order, array $shipment = array() ): void {
		$this->object                         = $order;
		$this->recipient                      = $order->get_billing_email();
		$this->placeholders['{order_number}'] = $order->get_order_number();

		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			return;
		}

		$this->shipments = array( $shipment );

		$this->send(
			$this->get_recipient(),
			$this->get_subject(),
			$this->get_content(),
			$this->get_headers(),
			$this->get_attachments()
		);
	}

	public function get_default_subject(): string {
		return __( 'Tracking information for order {order_number}', 'ss-shipping' );
	}

	public function get_default_heading(): string {
		return __( 'Your shipment is on the way', 'ss-shipping' );
	}

	public function get_content_html(): string {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'         => $this->object,
				'shipments'     => $this->shipments ?? array(),
				'email_heading' => $this->get_heading(),
				'sent_to_admin' => false,
				'plain_text'    => false,
				'email'         => $this,
				'id'            => 'ss-shipping',
				'viewOrderUrl'  => $this->object instanceof WC_Order ? $this->object->get_view_order_url() : '',
			),
			'',
			$this->template_base
		);
	}

	public function get_content_plain(): string {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'         => $this->object,
				'shipments'     => $this->shipments ?? array(),
				'email_heading' => $this->get_heading(),
				'sent_to_admin' => false,
				'plain_text'    => true,
				'email'         => $this,
				'id'            => 'ss-shipping',
				'viewOrderUrl'  => $this->object instanceof WC_Order ? $this->object->get_view_order_url() : '',
			),
			'',
			$this->template_base
		);
	}

	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'    => array(
				'title'   => __( 'Enable/Disable', 'ss-shipping' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable this email notification', 'ss-shipping' ),
				'default' => 'yes',
			),
			'subject'    => array(
				'title'       => __( 'Subject', 'ss-shipping' ),
				'type'        => 'text',
				'description' => sprintf( /* translators: %s: placeholder list */ __( 'Available placeholders: %s', 'ss-shipping' ), '<code>{order_number}</code>' ),
				'default'     => $this->get_default_subject(),
				'desc_tip'    => true,
			),
			'heading'    => array(
				'title'    => __( 'Email heading', 'ss-shipping' ),
				'type'     => 'text',
				'default'  => $this->get_default_heading(),
				'desc_tip' => true,
			),
		);
	}

	public function register(): void {
		add_filter(
			'woocommerce_email_classes',
			static function ( array $emails ): array {
				$emails['ss_shipping_tracking'] = new self();
				return $emails;
			}
		);
	}
}
