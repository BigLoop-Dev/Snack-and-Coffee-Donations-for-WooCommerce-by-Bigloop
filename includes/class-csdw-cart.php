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
	 * Error from the last form submission, shown inside the form.
	 *
	 * @var string
	 */
	public static $error = '';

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
		// Donations come from the front end; the settings screen's preview must never add to a cart.
		if ( is_admin() || ! isset( $_POST['csdw_donate_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['csdw_donate_nonce'] ) ), 'csdw_donate' ) ) {
			self::$error = __( 'Your session expired. Please try again.', 'bigloop-coffee-snack-donations-for-woocommerce' );
			return;
		}

		$choice = isset( $_POST['csdw_amount'] ) ? sanitize_text_field( wp_unslash( $_POST['csdw_amount'] ) ) : '';
		$amount = 'custom' === $choice
			? csdw_parse_amount( isset( $_POST['csdw_custom_amount'] ) ? sanitize_text_field( wp_unslash( $_POST['csdw_custom_amount'] ) ) : '' )
			: csdw_parse_amount( $choice );

		$period = isset( $_POST['csdw_period'] ) ? sanitize_key( wp_unslash( $_POST['csdw_period'] ) ) : 'once';

		// Presets shown on this particular form (signed, so they can't be tampered with).
		$presets = null;
		if ( isset( $_POST['csdw_presets'], $_POST['csdw_presets_hash'] ) ) {
			$list = sanitize_text_field( wp_unslash( $_POST['csdw_presets'] ) );
			$hash = sanitize_text_field( wp_unslash( $_POST['csdw_presets_hash'] ) );
			if ( hash_equals( wp_hash( 'csdw_presets|' . $list ), $hash ) ) {
				$presets = array_filter( array_map( 'csdw_parse_amount', explode( ',', $list ) ) );
			}
		}

		$message = '';
		if ( isset( $_POST['csdw_message'] ) ) {
			$message = sanitize_textarea_field( wp_unslash( $_POST['csdw_message'] ) );
			$max     = absint( csdw_get_option( 'csdw_message_max_length' ) );
			if ( $max > 0 ) {
				$message = mb_substr( $message, 0, $max );
			}
		}

		$result = self::add_donation(
			$amount,
			array(
				'message' => $message,
				'period'  => $period,
				'presets' => $presets,
			)
		);

		if ( is_wp_error( $result ) ) {
			// Shown inside the form, which works with classic and block themes alike.
			self::$error = $result->get_error_message();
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
	 * @param array $args   Extra data: message, period ("once", "month", "year"), presets.
	 * @return string|WP_Error Cart item key or error.
	 */
	public static function add_donation( $amount, $args = array() ) {
		$valid = csdw_validate_amount( $amount, isset( $args['presets'] ) ? $args['presets'] : null );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$period = isset( $args['period'] ) ? (string) $args['period'] : 'once';

		if ( 'once' === $period ) {
			$product_id = CSDW_Donation_Product::ensure_product();
		} else {
			if ( ! isset( csdw_get_recurring_periods()[ $period ] ) ) {
				return new WP_Error( 'csdw_invalid_period', __( 'Recurring donations are not available right now.', 'bigloop-coffee-snack-donations-for-woocommerce' ) );
			}
			$product_id = CSDW_Donation_Product::ensure_subscription_product( $period );
			if ( ! $product_id ) {
				return new WP_Error( 'csdw_invalid_period', __( 'Recurring donations are not available right now.', 'bigloop-coffee-snack-donations-for-woocommerce' ) );
			}
		}

		if ( ! WC()->cart ) {
			return new WP_Error( 'csdw_no_cart', __( 'The cart is not available right now.', 'bigloop-coffee-snack-donations-for-woocommerce' ) );
		}

		self::remove_existing_donations();

		$item_data = array(
			'csdw_donation' => array(
				'amount'  => (float) $amount,
				'message' => isset( $args['message'] ) ? (string) $args['message'] : '',
				'period'  => $period,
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
			return new WP_Error( 'csdw_add_failed', __( 'Sorry, we could not add your donation. Please try again.', 'bigloop-coffee-snack-donations-for-woocommerce' ) );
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
				self::set_product_price( $item['data'], (float) $item['csdw_donation']['amount'] );
			}
		}
	}

	/**
	 * Set the price on a cart product, including the recurring price for subscriptions.
	 *
	 * @param WC_Product $product Product (a per-cart-item copy).
	 * @param float      $amount  Amount.
	 */
	public static function set_product_price( $product, $amount ) {
		$product->set_price( $amount );
		$product->set_regular_price( $amount );
		if ( $product->is_type( array( 'subscription', 'variable-subscription', 'subscription_variation' ) ) ) {
			$product->update_meta_data( '_subscription_price', $amount );
			$product->update_meta_data( '_subscription_sign_up_fee', 0 );
			$product->update_meta_data( '_subscription_trial_length', 0 );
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
				'key'   => __( 'Your message', 'bigloop-coffee-snack-donations-for-woocommerce' ),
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
