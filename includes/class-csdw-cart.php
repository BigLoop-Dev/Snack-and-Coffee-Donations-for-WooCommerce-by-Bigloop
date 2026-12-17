<?php
/**
 * Adds donations to the cart and keeps their custom price.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart handling for donations.
 */
class CSDW_Cart {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp_loaded', array( __CLASS__, 'handle_form_submit' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_donation_price' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_item_data' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_quantity', array( __CLASS__, 'fixed_quantity' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_permalink', array( __CLASS__, 'no_permalink' ), 10, 2 );
	}

	/**
	 * Process a submitted donation form.
	 */
	public static function handle_form_submit() {
		if ( ! isset( $_POST['csdw_donate_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['csdw_donate_nonce'] ) ), 'csdw_donate' ) ) {
			wc_add_notice( __( 'Your session expired. Please try again.', 'coffee-snack-donations' ), 'error' );
			return;
		}

		$choice = isset( $_POST['csdw_amount'] ) ? sanitize_text_field( wp_unslash( $_POST['csdw_amount'] ) ) : '';
		$amount = 'custom' === $choice
			? csdw_parse_amount( isset( $_POST['csdw_custom_amount'] ) ? sanitize_text_field( wp_unslash( $_POST['csdw_custom_amount'] ) ) : '' )
			: csdw_parse_amount( $choice );

		$message = '';
		if ( 'yes' === csdw_get_option( 'csdw_enable_message' ) && isset( $_POST['csdw_message'] ) ) {
			$message = sanitize_textarea_field( wp_unslash( $_POST['csdw_message'] ) );
			$max     = absint( csdw_get_option( 'csdw_message_max_length' ) );
			if ( $max > 0 ) {
				$message = mb_substr( $message, 0, $max );
			}
		}

		$result = self::add_donation( $amount, array( 'message' => $message ) );

		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
			return;
		}

		$redirect = 'cart' === csdw_get_option( 'csdw_after_add' ) ? wc_get_cart_url() : wc_get_checkout_url();

		/**
		 * Filter where the donor is sent after the donation is added to the cart.
		 *
		 * @param string $redirect URL.
		 * @param float  $amount   Donation amount.
		 */
		wp_safe_redirect( apply_filters( 'csdw_after_add_redirect', $redirect, $amount ) );
		exit;
	}

	/**
	 * Add a donation to the cart, replacing any donation already there.
	 *
	 * @param float $amount Amount.
	 * @param array $args   Extra data: message.
	 * @return string|WP_Error Cart item key or error.
	 */
	public static function add_donation( $amount, $args = array() ) {
		$valid = csdw_validate_amount( $amount );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$product_id = csdw_get_donation_product_id();
		if ( ! $product_id || ! wc_get_product( $product_id ) ) {
			$product_id = CSDW_Donation_Product::ensure_product();
		}

		if ( ! WC()->cart ) {
			return new WP_Error( 'csdw_no_cart', __( 'The cart is not available right now.', 'coffee-snack-donations' ) );
		}

		self::remove_existing_donations();

		$item_data = array(
			'csdw_donation' => array(
				'amount'  => (float) $amount,
				'message' => isset( $args['message'] ) ? (string) $args['message'] : '',
			),
		);

		/**
		 * Filter the cart item data stored with a donation.
		 *
		 * @param array $item_data Cart item data.
		 * @param float $amount    Amount.
		 * @param array $args      Form arguments.
		 */
		$item_data = apply_filters( 'csdw_donation_cart_item_data', $item_data, $amount, $args );

		$key = WC()->cart->add_to_cart( $product_id, 1, 0, array(), $item_data );

		if ( ! $key ) {
			return new WP_Error( 'csdw_add_failed', __( 'Sorry, we could not add your donation. Please try again.', 'coffee-snack-donations' ) );
		}

		return $key;
	}

	/**
	 * Remove donations already in the cart so only one is ever present.
	 */
	private static function remove_existing_donations() {
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( isset( $item['csdw_donation'] ) ) {
				WC()->cart->remove_cart_item( $key );
			}
		}
	}

	/**
	 * Set each donation's price to the amount chosen by the donor.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function apply_donation_price( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( isset( $item['csdw_donation']['amount'], $item['data'] ) && $item['data'] instanceof WC_Product ) {
				$item['data']->set_price( (float) $item['csdw_donation']['amount'] );
			}
		}
	}

	/**
	 * Show the donor message under the donation in cart and checkout.
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function display_item_data( $data, $item ) {
		if ( ! empty( $item['csdw_donation']['message'] ) ) {
			$data[] = array(
				'key'   => __( 'Your message', 'coffee-snack-donations' ),
				'value' => wp_kses_post( wpautop( $item['csdw_donation']['message'] ) ),
			);
		}
		return $data;
	}

	/**
	 * Donations always have a quantity of one.
	 *
	 * @param string $html     Quantity input HTML.
	 * @param string $key      Cart item key.
	 * @param array  $item     Cart item.
	 * @return string
	 */
	public static function fixed_quantity( $html, $key, $item = array() ) {
		return isset( $item['csdw_donation'] ) ? '1' : $html;
	}

	/**
	 * The donation product has no page to link to.
	 *
	 * @param string $permalink Permalink.
	 * @param array  $item      Cart item.
	 * @return string
	 */
	public static function no_permalink( $permalink, $item ) {
		return isset( $item['csdw_donation'] ) ? '' : $permalink;
	}
}
