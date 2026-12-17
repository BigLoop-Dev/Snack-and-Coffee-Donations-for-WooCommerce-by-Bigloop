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
		'csdw_form_title'         => __( 'Support my work', 'coffee-snack-donations' ),
		'csdw_form_description'   => __( 'If you enjoy my work, a small donation keeps it going. Thank you!', 'coffee-snack-donations' ),
		'csdw_message_label'      => __( 'Leave a message (optional)', 'coffee-snack-donations' ),
		'csdw_icon'               => 'coffee',
		'csdw_accent_color'       => '#6f4e37',
		'csdw_accent_text_color'  => '#ffffff',
		'csdw_text_color'         => '',
		'csdw_background_color'   => '#fbf7f3',
		'csdw_button_style'       => 'filled',
		'csdw_button_shape'       => 'rounded',
		'csdw_button_size'        => 'medium',
		'csdw_recurring_enabled'  => 'yes',
		'csdw_recurring_periods'  => array( 'month' ),
		'csdw_onetime_label'      => __( 'One-time', 'coffee-snack-donations' ),
		'csdw_monthly_label'      => __( 'Monthly', 'coffee-snack-donations' ),
		'csdw_yearly_label'       => __( 'Yearly', 'coffee-snack-donations' ),
		'csdw_thankyou_message'   => __( 'Thank you so much for your support! Your donation really makes a difference.', 'coffee-snack-donations' ),
		'csdw_myaccount_enabled'  => 'yes',
		'csdw_myaccount_label'    => __( 'Donations', 'coffee-snack-donations' ),
		'csdw_hide_from_orders'   => 'yes',
		'csdw_confetti'           => 'yes',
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
 * @param float   $amount  Amount.
 * @param float[] $presets Preset amounts shown on the form; defaults to the global presets.
 * @return true|WP_Error
 */
function csdw_validate_amount( $amount, $presets = null ) {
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

	$presets   = is_array( $presets ) ? $presets : csdw_get_preset_amounts();
	$is_preset = in_array( $amount, $presets, false ); // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- float comparison.
	if ( ! $is_preset && 'yes' !== csdw_get_option( 'csdw_allow_custom' ) ) {
		return new WP_Error( 'csdw_custom_disabled', __( 'Please choose one of the listed amounts.', 'coffee-snack-donations' ) );
	}

	return true;
}

/**
 * ID of the hidden one-time donation product.
 *
 * @return int
 */
function csdw_get_donation_product_id() {
	return (int) get_option( 'csdw_product_id', 0 );
}

/**
 * IDs of the hidden subscription products, keyed by billing period.
 *
 * @return array<string,int>
 */
function csdw_get_subscription_product_ids() {
	$ids = get_option( 'csdw_subscription_product_ids', array() );
	return is_array( $ids ) ? array_map( 'absint', $ids ) : array();
}

/**
 * Every hidden product the plugin uses.
 *
 * @return int[]
 */
function csdw_get_all_donation_product_ids() {
	$ids = array_merge( array( csdw_get_donation_product_id() ), array_values( csdw_get_subscription_product_ids() ) );
	return array_values( array_filter( array_map( 'absint', $ids ) ) );
}

/**
 * Whether a product is one of the donation products.
 *
 * @param WC_Product|int $product Product or ID.
 * @return bool
 */
function csdw_is_donation_product( $product ) {
	$id = $product instanceof WC_Product ? $product->get_id() : (int) $product;
	if ( $product instanceof WC_Product && $product->get_parent_id() ) {
		$id = $product->get_parent_id();
	}
	return $id > 0 && in_array( $id, csdw_get_all_donation_product_ids(), true );
}

/**
 * Whether WooCommerce Subscriptions is active and usable.
 *
 * @return bool
 */
function csdw_subscriptions_active() {
	return class_exists( 'WC_Subscriptions' ) && class_exists( 'WC_Product_Subscription' ) && function_exists( 'wcs_get_subscriptions' );
}

/**
 * Recurring periods offered on the form, e.g. array( 'month' => 'Monthly' ).
 *
 * Empty when recurring donations are off or WooCommerce Subscriptions is not active.
 *
 * @return array<string,string>
 */
function csdw_get_recurring_periods() {
	if ( ! csdw_subscriptions_active() || 'yes' !== csdw_get_option( 'csdw_recurring_enabled' ) ) {
		return array();
	}

	$labels  = array(
		'month' => (string) csdw_get_option( 'csdw_monthly_label' ),
		'year'  => (string) csdw_get_option( 'csdw_yearly_label' ),
	);
	$enabled = (array) csdw_get_option( 'csdw_recurring_periods' );
	$periods = array();

	foreach ( $labels as $period => $label ) {
		if ( in_array( $period, $enabled, true ) ) {
			$periods[ $period ] = $label;
		}
	}

	/**
	 * Filter the recurring periods offered on the donation form.
	 *
	 * @param array<string,string> $periods Period => label.
	 */
	return apply_filters( 'csdw_recurring_periods', $periods );
}

/**
 * Human label for a billing period, e.g. "month" -> "per month".
 *
 * @param string $period Period.
 * @return string
 */
function csdw_period_suffix( $period ) {
	switch ( $period ) {
		case 'month':
			return __( 'per month', 'coffee-snack-donations' );
		case 'year':
			return __( 'per year', 'coffee-snack-donations' );
		default:
			return '';
	}
}

/**
 * Whether WooCommerce stores orders in its own tables (HPOS).
 *
 * @return bool
 */
function csdw_hpos_enabled() {
	return class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class )
		&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
}

/**
 * Add a donation filter to wc_get_orders() arguments for either storage engine.
 *
 * @param array $args    wc_get_orders() arguments.
 * @param bool  $only_donations True to return only donations, false to exclude them.
 * @return array
 */
function csdw_filter_order_query_args( $args, $only_donations = true ) {
	if ( csdw_hpos_enabled() ) {
		$args['meta_query']   = isset( $args['meta_query'] ) ? (array) $args['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$args['meta_query'][] = $only_donations
			? array(
				'key'   => '_csdw_is_donation',
				'value' => 'yes',
			)
			: array(
				'key'     => '_csdw_is_donation',
				'compare' => 'NOT EXISTS',
			);
	} else {
		// Translated to a meta query in CSDW_Order::cpt_query_vars().
		$args['csdw_donation'] = $only_donations ? 'only' : 'exclude';
	}
	return $args;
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

/**
 * Markup allowed for illustrations (emoji or inline SVG) in the form and thank-you card.
 *
 * @return array
 */
function csdw_allowed_illustration_html() {
	$common = array(
		'class'             => true,
		'id'                => true,
		'style'             => true,
		'fill'              => true,
		'stroke'            => true,
		'stroke-width'      => true,
		'stroke-linecap'    => true,
		'stroke-linejoin'   => true,
		'stroke-dasharray'  => true,
		'stroke-dashoffset' => true,
		'opacity'           => true,
		'transform'         => true,
		'mask'              => true,
		'clip-path'         => true,
		'data-tier'         => true,
		'data-key'          => true,
	);

	$allowed = array(
		'span'           => $common + array( 'aria-hidden' => true ),
		'div'            => $common + array( 'aria-hidden' => true ),
		'svg'            => $common + array(
			'xmlns'       => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'aria-hidden' => true,
			'focusable'   => true,
			'role'        => true,
		),
		'g'              => $common,
		'path'           => $common + array( 'd' => true ),
		'circle'         => $common + array(
			'cx' => true,
			'cy' => true,
			'r'  => true,
		),
		'ellipse'        => $common + array(
			'cx' => true,
			'cy' => true,
			'rx' => true,
			'ry' => true,
		),
		'rect'           => $common + array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
			'ry'     => true,
		),
		'line'           => $common + array(
			'x1' => true,
			'y1' => true,
			'x2' => true,
			'y2' => true,
		),
		'polygon'        => $common + array( 'points' => true ),
		'polyline'       => $common + array( 'points' => true ),
		'defs'           => array(),
		'mask'           => $common + array( 'maskunits' => true ),
		'clippath'       => array( 'id' => true ),
		'lineargradient' => array(
			'id' => true,
			'x1' => true,
			'y1' => true,
			'x2' => true,
			'y2' => true,
		),
		'stop'           => array(
			'offset'     => true,
			'stop-color' => true,
		),
	);

	/**
	 * Filter the markup allowed in illustrations.
	 *
	 * @param array $allowed wp_kses() allowed HTML.
	 */
	return apply_filters( 'csdw_allowed_illustration_html', $allowed );
}
