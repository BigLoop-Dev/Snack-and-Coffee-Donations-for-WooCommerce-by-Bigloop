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
	 * Whether the card was already printed on this request.
	 *
	 * @var bool
	 */
	private static $rendered = false;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'woocommerce_thankyou_order_received_text', array( __CLASS__, 'received_text' ), 10, 2 );
		add_filter( 'woocommerce_thankyou_order_received_title', array( __CLASS__, 'received_title' ), 10, 2 );
		add_filter( 'woocommerce_endpoint_order-received_title', array( __CLASS__, 'page_title' ) );
		add_filter( 'render_block_core/heading', array( __CLASS__, 'rename_details_heading' ) );
		// Top of the page: before the "Order received" heading in block themes,
		// and at the start of the thank-you content in classic themes.
		add_filter( 'render_block_woocommerce/order-confirmation-status', array( __CLASS__, 'prepend_to_status_block' ) );
		add_action( 'woocommerce_before_thankyou', array( __CLASS__, 'render' ), 5 );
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
			return __( 'Here is a summary of your donation.', 'coffee-snack-donations' );
		}
		return $text;
	}

	/**
	 * Replace "Order completed" / "Order received" headings with donation wording.
	 *
	 * @param string        $title Title.
	 * @param WC_Order|null $order Order.
	 * @return string
	 */
	public static function received_title( $title, $order = null ) {
		if ( $order instanceof WC_Order && csdw_is_donation_order( $order ) && ! $order->has_status( array( 'failed', 'cancelled', 'refunded' ) ) ) {
			return __( 'Donation received', 'coffee-snack-donations' );
		}
		return $title;
	}

	/**
	 * Rename the "Order details" heading of the block order confirmation template.
	 *
	 * @param string $block_content Rendered heading.
	 * @return string
	 */
	public static function rename_details_heading( $block_content ) {
		if ( false === strpos( (string) $block_content, 'Order details' ) || ! is_order_received_page() ) {
			return $block_content;
		}
		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		if ( ! $order || ! csdw_is_donation_order( $order ) ) {
			return $block_content;
		}
		return str_replace( '>Order details<', '>' . esc_html__( 'Donation details', 'coffee-snack-donations' ) . '<', $block_content );
	}

	/**
	 * Page title of the order received endpoint (classic themes).
	 *
	 * @param string $title Title.
	 * @return string
	 */
	public static function page_title( $title ) {
		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		if ( $order && csdw_is_donation_order( $order ) && self::can_view( $order ) ) {
			return __( 'Donation received', 'coffee-snack-donations' );
		}
		return $title;
	}

	/**
	 * Put the card above the order confirmation status block (block themes).
	 *
	 * @param string $block_content Rendered block.
	 * @return string
	 */
	public static function prepend_to_status_block( $block_content ) {
		// WooCommerce only prints the status heading when the visitor may see the order
		// (otherwise it shows an email verification form). Follow the same rule.
		if ( false === strpos( (string) $block_content, '<h1' ) || false !== strpos( (string) $block_content, 'wc_verify_email' ) ) {
			return $block_content;
		}

		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		if ( ! $order || ! self::can_view( $order ) ) {
			return $block_content;
		}

		ob_start();
		self::render( $order->get_id() );
		return ob_get_clean() . $block_content;
	}

	/**
	 * Same check WooCommerce uses: a valid order key, and the right customer when logged in.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private static function can_view( $order ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the order key is the access check.
		$key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
		if ( '' === $key || ! hash_equals( $order->get_order_key(), $key ) ) {
			return false;
		}
		$customer_id = $order->get_customer_id();
		return ! $customer_id || get_current_user_id() === $customer_id;
	}

	/**
	 * Show the donation card at the top of the thank-you page.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function render( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( self::$rendered || ! $order || ! csdw_is_donation_order( $order ) || $order->has_status( 'failed' ) ) {
			return;
		}
		self::$rendered = true;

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
