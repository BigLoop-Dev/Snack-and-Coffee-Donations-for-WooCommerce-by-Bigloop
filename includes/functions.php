<?php
/**
 * Helper functions.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values for every plugin option.
 *
 * @return array<string,mixed>
 */
function csdw_default_options() {
	return array(
		'csdw_preset_amounts'     => '3, 5, 10, 25',
		'csdw_default_amount'     => '5',
		'csdw_allow_custom'       => 'yes',
		'csdw_custom_label'       => __( 'Custom amount', 'coffee-snack-donations' ),
		'csdw_min_amount'         => '1',
		'csdw_max_amount'         => '',
		'csdw_enable_message'     => 'yes',
		'csdw_message_max_length' => '500',
		'csdw_button_label'       => __( 'Donate', 'coffee-snack-donations' ),
		'csdw_after_add'          => 'checkout',
		'csdw_donation_title'     => __( 'Donation', 'coffee-snack-donations' ),
	);
}

/**
 * Get a plugin option with its default.
 *
 * @param string $key Option name.
 * @return mixed
 */
function csdw_get_option( $key ) {
	$defaults = csdw_default_options();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_option( $key, $default );
}

/**
 * Preset amounts as an array of floats, sorted and de-duplicated.
 *
 * @return float[]
 */
function csdw_get_preset_amounts() {
	$raw     = (string) csdw_get_option( 'csdw_preset_amounts' );
	$amounts = array();

	foreach ( explode( ',', $raw ) as $part ) {
		$value = csdw_parse_amount( $part );
		if ( $value > 0 ) {
			$amounts[] = $value;
		}
	}

	$amounts = array_values( array_unique( $amounts, SORT_REGULAR ) );
	sort( $amounts, SORT_NUMERIC );

	/**
	 * Filter the preset donation amounts.
	 *
	 * @param float[] $amounts Preset amounts.
	 */
	return apply_filters( 'csdw_preset_amounts', $amounts );
}

/**
 * Turn user input such as "5", "5.50" or "5,50" into a float.
 *
 * @param mixed $value Raw value.
 * @return float
 */
function csdw_parse_amount( $value ) {
	$value = trim( wp_unslash( (string) $value ) );
	if ( '' === $value ) {
		return 0.0;
	}

	$value = wc_format_decimal( $value, wc_get_price_decimals() );
	return is_numeric( $value ) ? (float) $value : 0.0;
}

/**
 * Validate a donation amount against the configured limits.
 *
 * @param float $amount Amount.
 * @return true|WP_Error
 */
function csdw_validate_amount( $amount ) {
	$min = (float) csdw_get_option( 'csdw_min_amount' );
	$max = csdw_get_option( 'csdw_max_amount' );

	if ( $amount <= 0 ) {
		return new WP_Error( 'csdw_invalid', __( 'Please choose or enter a donation amount.', 'coffee-snack-donations' ) );
	}

	if ( $min > 0 && $amount < $min ) {
		/* translators: %s: minimum amount with currency. */
		return new WP_Error( 'csdw_too_low', sprintf( __( 'The minimum donation is %s.', 'coffee-snack-donations' ), wp_strip_all_tags( wc_price( $min ) ) ) );
	}

	if ( '' !== $max && (float) $max > 0 && $amount > (float) $max ) {
		/* translators: %s: maximum amount with currency. */
		return new WP_Error( 'csdw_too_high', sprintf( __( 'The maximum donation is %s.', 'coffee-snack-donations' ), wp_strip_all_tags( wc_price( (float) $max ) ) ) );
	}

	$is_preset = in_array( $amount, csdw_get_preset_amounts(), false ); // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- float comparison.
	if ( ! $is_preset && 'yes' !== csdw_get_option( 'csdw_allow_custom' ) ) {
		return new WP_Error( 'csdw_custom_disabled', __( 'Please choose one of the listed amounts.', 'coffee-snack-donations' ) );
	}

	return true;
}

/**
 * ID of the hidden donation product.
 *
 * @return int
 */
function csdw_get_donation_product_id() {
	return (int) get_option( 'csdw_product_id', 0 );
}

/**
 * Whether a product is the donation product.
 *
 * @param WC_Product|int $product Product or ID.
 * @return bool
 */
function csdw_is_donation_product( $product ) {
	$id = $product instanceof WC_Product ? $product->get_id() : (int) $product;
	if ( $product instanceof WC_Product && $product->get_parent_id() ) {
		$id = $product->get_parent_id();
	}
	return $id > 0 && csdw_get_donation_product_id() === $id;
}

/**
 * Whether an order contains a donation.
 *
 * @param WC_Order|int $order Order or ID.
 * @return bool
 */
function csdw_is_donation_order( $order ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
	return $order instanceof WC_Order && 'yes' === $order->get_meta( '_csdw_is_donation' );
}

/**
 * Load a template, allowing themes to override it in yourtheme/coffee-snack-donations/.
 *
 * @param string $name Template file name, e.g. "donation-form.php".
 * @param array  $args Variables passed to the template.
 */
function csdw_get_template( $name, $args = array() ) {
	wc_get_template( $name, $args, 'coffee-snack-donations/', CSDW_PATH . 'templates/' );
}
