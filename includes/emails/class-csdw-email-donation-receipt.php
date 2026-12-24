<?php
/**
 * Donation receipt email sent to the donor.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Donation receipt.
 */
class CSDW_Email_Donation_Receipt extends WC_Email {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'csdw_donation_receipt';
		$this->customer_email = true;
		$this->title          = __( 'Donation receipt', 'bigloop-coffee-snack-donations-for-woocommerce' );
		$this->description    = __( 'Sent to donors when their donation is paid, including each recurring payment. Replaces the regular processing and completed order emails for donation orders.', 'bigloop-coffee-snack-donations-for-woocommerce' );
		$this->template_html  = 'emails/donation-receipt.php';
		$this->template_plain = 'emails/plain/donation-receipt.php';
		$this->template_base  = CSDW_PATH . 'templates/';
		$this->placeholders   = array(
			'{order_date}'   => '',
			'{order_number}' => '',
			'{amount}'       => '',
			'{first_name}'   => '',
		);

		// Paid donations are completed automatically; processing covers stores that turned that off.
		add_action( 'woocommerce_order_status_completed_notification', array( $this, 'trigger' ), 10, 2 );
		add_action( 'woocommerce_order_status_pending_to_processing_notification', array( $this, 'trigger' ), 10, 2 );
		add_action( 'woocommerce_order_status_on-hold_to_processing_notification', array( $this, 'trigger' ), 10, 2 );
		add_action( 'woocommerce_order_status_failed_to_processing_notification', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Thank you for your donation, {first_name}!', 'bigloop-coffee-snack-donations-for-woocommerce' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Thank you for your support', 'bigloop-coffee-snack-donations-for-woocommerce' );
	}

	/**
	 * Default additional content.
	 *
	 * @return string
	 */
	public function get_default_additional_content() {
		return '';
	}

	/**
	 * Send the email.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|bool $order    Order.
	 */
	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();

		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}

		if ( is_a( $order, 'WC_Order' ) && csdw_is_donation_order( $order ) && 'yes' !== $order->get_meta( '_csdw_receipt_sent' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $order->get_billing_email();
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
			$this->placeholders['{order_number}'] = $order->get_order_number();
			$this->placeholders['{amount}']       = html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
			$this->placeholders['{first_name}']   = $order->get_billing_first_name();

			if ( $this->is_enabled() && $this->get_recipient() ) {
				$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
				if ( $sent ) {
					$order->update_meta_data( '_csdw_receipt_sent', 'yes' );
					$order->save_meta_data();
				}
			}
		}

		$this->restore_locale();
	}

	/**
	 * Variables passed to both templates.
	 *
	 * @param bool $plain_text Plain text.
	 * @return array
	 */
	private function template_args( $plain_text ) {
		$order = $this->object;
		return array(
			'order'              => $order,
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'thankyou'           => (string) csdw_get_option( 'csdw_thankyou_message' ),
			'message'            => $order ? (string) $order->get_meta( '_csdw_donor_message' ) : '',
			'period'             => $order ? (string) $order->get_meta( '_csdw_period' ) : '',
			'is_renewal'         => $order && function_exists( 'wcs_order_contains_renewal' ) && wcs_order_contains_renewal( $order ),
			/**
			 * Filter the emoji shown at the top of the donation receipt email.
			 *
			 * @param string        $icon  Emoji.
			 * @param WC_Order|null $order Order.
			 */
			'icon'               => (string) apply_filters( 'csdw_email_icon', CSDW_Thankyou::icon(), $order ),
			'account_url'        => wc_get_account_endpoint_url( CSDW_Account::ENDPOINT ),
			'sent_to_admin'      => false,
			'plain_text'         => $plain_text,
			'email'              => $this,
		);
	}

	/**
	 * HTML content.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), 'coffee-snack-donations/', $this->template_base );
	}

	/**
	 * Plain text content.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), 'coffee-snack-donations/', $this->template_base );
	}
}
