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
		'csdw_custom_label'       => __( 'Custom amount', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_min_amount'         => '1',
		'csdw_max_amount'         => '',
		'csdw_enable_message'     => 'yes',
		'csdw_message_max_length' => '500',
		'csdw_button_label'       => __( 'Donate', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_after_add'          => 'checkout',
		'csdw_donation_title'     => __( 'Donation', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_form_title'         => __( 'Support my work', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_form_description'   => __( 'If you enjoy my work, a small donation keeps it going. Thank you!', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_message_label'      => __( 'Leave a message (optional)', 'bigloop-coffee-snack-donations-for-woocommerce' ),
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
		'csdw_onetime_label'      => __( 'One-time', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_monthly_label'      => __( 'Monthly', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_yearly_label'       => __( 'Yearly', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_thankyou_message'   => __( 'Thank you so much for your support! Your donation really makes a difference.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		'csdw_myaccount_enabled'  => 'yes',
		'csdw_myaccount_label'    => __( 'Donations', 'bigloop-coffee-snack-donations-for-woocommerce' ),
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
	$value    = get_option( $key, $default );

	// A saved text that is still the English default follows the site language.
	$english = csdw_default_texts_en();
	if ( isset( $english[ $key ] ) && is_string( $value ) && $value === $english[ $key ] ) {
		return $default;
	}
	return $value;
}

/**
 * The English defaults of the text options, to recognize untouched texts after saving.
 *
 * @return array<string,string>
 */
function csdw_default_texts_en() {
	return array(
		'csdw_custom_label'     => 'Custom amount',
		'csdw_button_label'     => 'Donate',
		'csdw_donation_title'   => 'Donation',
		'csdw_form_title'       => 'Support my work',
		'csdw_form_description' => 'If you enjoy my work, a small donation keeps it going. Thank you!',
		'csdw_message_label'    => 'Leave a message (optional)',
		'csdw_onetime_label'    => 'One-time',
		'csdw_monthly_label'    => 'Monthly',
		'csdw_yearly_label'     => 'Yearly',
		'csdw_thankyou_message' => 'Thank you so much for your support! Your donation really makes a difference.',
		'csdw_myaccount_label'  => 'Donations',
	);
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
		return new WP_Error( 'csdw_invalid', __( 'Please choose or enter a donation amount.', 'bigloop-coffee-snack-donations-for-woocommerce' ) );
	}

	if ( $min > 0 && $amount < $min ) {
		/* translators: %s: minimum amount with currency. */
		return new WP_Error( 'csdw_too_low', sprintf( __( 'The minimum donation is %s.', 'bigloop-coffee-snack-donations-for-woocommerce' ), wp_strip_all_tags( wc_price( $min ) ) ) );
	}

	if ( '' !== $max && (float) $max > 0 && $amount > (float) $max ) {
		/* translators: %s: maximum amount with currency. */
		return new WP_Error( 'csdw_too_high', sprintf( __( 'The maximum donation is %s.', 'bigloop-coffee-snack-donations-for-woocommerce' ), wp_strip_all_tags( wc_price( (float) $max ) ) ) );
	}

	$presets   = is_array( $presets ) ? $presets : csdw_get_preset_amounts();
	$is_preset = in_array( $amount, $presets, false ); // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- float comparison.
	if ( ! $is_preset && 'yes' !== csdw_get_option( 'csdw_allow_custom' ) ) {
		return new WP_Error( 'csdw_custom_disabled', __( 'Please choose one of the listed amounts.', 'bigloop-coffee-snack-donations-for-woocommerce' ) );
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
			return __( 'per month', 'bigloop-coffee-snack-donations-for-woocommerce' );
		case 'year':
			return __( 'per year', 'bigloop-coffee-snack-donations-for-woocommerce' );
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
 * Built-in SVG icon for the form header and thank-you card.
 *
 * @param string $key coffee, snack or heart.
 * @return string Markup, or an empty string for "none".
 */
function csdw_icon_svg( $key ) {
	$svgs = array(
		'coffee' => '<path d="M12 22h22v10a10 10 0 0 1-10 10h-2a10 10 0 0 1-10-10Z" fill="#f4f0ec" stroke="#3b2418" stroke-width="2.5" stroke-linejoin="round"/><path d="M34 25h3a5 5 0 0 1 0 10h-3" fill="none" stroke="#3b2418" stroke-width="2.5"/><ellipse cx="23" cy="22" rx="11" ry="2.6" fill="#6f4e37" stroke="#3b2418" stroke-width="2.5"/><path d="M18 8c-2 2.5 2 4 0 6.5M24 6c-2 2.5 2 4 0 6.5M30 8c-2 2.5 2 4 0 6.5" fill="none" stroke="#c9b8a8" stroke-width="2.2" stroke-linecap="round"/><ellipse cx="24" cy="44" rx="14" ry="1.8" fill="#000" opacity="0.08"/>',
		'snack'  => '<circle cx="24" cy="24" r="17" fill="#e0a96d" stroke="#8a5a2b" stroke-width="2.5"/><circle cx="17" cy="18" r="2.6" fill="#5b3a1e"/><circle cx="28" cy="15" r="2.2" fill="#5b3a1e"/><circle cx="31" cy="27" r="2.6" fill="#5b3a1e"/><circle cx="20" cy="30" r="2.2" fill="#5b3a1e"/><circle cx="24" cy="22" r="1.6" fill="#5b3a1e"/>',
		'heart'  => '<path d="M24 41S7 31 7 18.5A9.5 9.5 0 0 1 24 13a9.5 9.5 0 0 1 17 5.5C41 31 24 41 24 41Z" fill="#e63946" stroke="#a3141a" stroke-width="2.5" stroke-linejoin="round"/><path d="M14 17a4 4 0 0 1 4-3" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" opacity="0.7"/>',
	);
	if ( ! isset( $svgs[ $key ] ) ) {
		return '';
	}
	return '<span class="csdw-icon-art csdw-icon-art--' . esc_attr( $key ) . '"><svg viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">' . $svgs[ $key ] . '</svg></span>';
}

/**
 * Load a plugin's bundled .mo file unless a WordPress.org language pack exists.
 *
 * @param string $domain Text domain.
 * @param string $dir    Folder with the bundled {domain}-{locale}.mo files.
 * @return bool Whether bundled translations were loaded.
 */
function csdw_load_bundled_translations( $domain, $dir ) {
	$locale = apply_filters( 'plugin_locale', determine_locale(), $domain ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
	if ( 'en_US' === $locale || is_readable( WP_LANG_DIR . '/plugins/' . $domain . '-' . $locale . '.mo' ) ) {
		return false;
	}
	$mofile = trailingslashit( $dir ) . $domain . '-' . $locale . '.mo';
	return is_readable( $mofile ) && load_textdomain( $domain, $mofile, $locale );
}

/**
 * Whether the Pro add-on is active.
 *
 * @return bool
 */
function csdw_is_pro() {
	return defined( 'CSDWP_VERSION' ) || class_exists( 'CSDWP_Pro' );
}

/**
 * Small line icon for the admin screens.
 *
 * @param string $name Icon name.
 * @return string SVG markup.
 */
function csdw_admin_icon( $name ) {
	$paths = array(
		'coffee'   => '<path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v3M10 2v3M14 2v3"/>',
		'coins'    => '<circle cx="8" cy="8" r="6"/><path d="M18.1 10.4A6 6 0 1 1 10.3 18"/><path d="M7 6h1v4"/><path d="m16.7 13.9.7.7-2.8 2.8"/>',
		'receipt'  => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
		'palette'  => '<path d="M12 22a10 10 0 1 1 10-10c0 2.8-2.2 4-4 4h-2a2 2 0 0 0-1.5 3.3A1.6 1.6 0 0 1 12 22Z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="10.5" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/>',
		'sparkles' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9Z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8Z"/>',
		'repeat'   => '<path d="m17 2 4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="m7 22-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
		'heart'    => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 12 5a5.5 5.5 0 0 0-10 3.5c0 2.3 1.5 4 3 5.5l7 7Z"/>',
		'package'  => '<path d="M21 8 12 3 3 8v8l9 5 9-5Z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
		'crown'    => '<path d="M2 7l5 5 5-8 5 8 5-5-2 12H4Z" fill="currentColor" stroke-linejoin="round"/>',
		'image'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
		'key'      => '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
		'chart'    => '<path d="M3 3v18h18"/><path d="M8 17v-5M13 17V8M18 17v-8"/>',
		'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
		'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="csdw-icon csdw-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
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
