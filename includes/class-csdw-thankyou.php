<?php
/**
 * Thank-you (order received) page for donations.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Thank-you page.
 */
class CSDW_Thankyou {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'woocommerce_thankyou_order_received_text', array( __CLASS__, 'received_text' ), 10, 2 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'render' ), 5 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'order_details_message' ) );
	}

	/**
	 * Replace the generic "Thank you. Your order has been received." text.
	 *
	 * @param string        $text  Text.
	 * @param WC_Order|null $order Order.
	 * @return string
	 */
	public static function received_text( $text, $order = null ) {
		if ( $order && csdw_is_donation_order( $order ) ) {
			return __( 'Your donation has been received.', 'coffee-snack-donations' );
		}
		return $text;
	}

	/**
	 * Show the donation card at the top of the thank-you page.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function render( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! csdw_is_donation_order( $order ) || $order->has_status( 'failed' ) ) {
			return;
		}

		wp_enqueue_style( 'csdw-form' );

		csdw_get_template(
			'thankyou.php',
			array(
				'order'    => $order,
				'name'     => $order->get_billing_first_name(),
				'message'  => (string) $order->get_meta( '_csdw_donor_message' ),
				'thankyou' => (string) csdw_get_option( 'csdw_thankyou_message' ),
				'period'   => (string) $order->get_meta( '_csdw_period' ),
				'icon'     => self::icon(),
			)
		);
	}

	/**
	 * Show the donor's message on the View order page in My Account.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function order_details_message( $order ) {
		if ( is_order_received_page() || ! $order instanceof WC_Order || ! csdw_is_donation_order( $order ) ) {
			return;
		}
		$message = (string) $order->get_meta( '_csdw_donor_message' );
		if ( '' === $message ) {
			return;
		}
		wp_enqueue_style( 'csdw-form' );
		echo '<h2>' . esc_html__( 'Your message', 'coffee-snack-donations' ) . '</h2>';
		echo '<blockquote class="csdw-quote">' . wp_kses_post( wpautop( esc_html( $message ) ) ) . '</blockquote>';
	}

	/**
	 * The icon chosen in settings, as an emoji.
	 *
	 * @return string
	 */
	public static function icon() {
		$icons = array(
			'coffee' => '☕',
			'snack'  => '🍪',
			'heart'  => '❤️',
			'none'   => '',
		);
		$icon  = (string) csdw_get_option( 'csdw_icon' );
		return isset( $icons[ $icon ] ) ? $icons[ $icon ] : '☕';
	}
}
