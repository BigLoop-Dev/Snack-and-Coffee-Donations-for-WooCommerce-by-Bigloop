<?php
/**
 * The donation form, shared by the shortcode, the block and the Elementor widget.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the donation form.
 */
class CSDW_Form {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_shortcode( 'coffee_snack_donation', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
	}

	/**
	 * Register front-end assets; they are enqueued only when a form is rendered.
	 */
	public static function register_assets() {
		wp_register_style( 'csdw-form', CSDW_URL . 'assets/css/donation-form.css', array(), CSDW_VERSION );
		wp_register_script(
			'csdw-form',
			CSDW_URL . 'assets/js/donation-form.js',
			array(),
			CSDW_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Every option the form accepts. An empty value means "use the global setting".
	 *
	 * @return array<string,string>
	 */
	public static function option_keys() {
		return array(
			'title'             => 'csdw_form_title',
			'description'       => 'csdw_form_description',
			'amounts'           => 'csdw_preset_amounts',
			'default_amount'    => 'csdw_default_amount',
			'custom_label'      => 'csdw_custom_label',
			'button_label'      => 'csdw_button_label',
			'message_label'     => 'csdw_message_label',
			'show_message'      => 'csdw_enable_message',
			'show_recurring'    => 'csdw_recurring_enabled',
			'icon'              => 'csdw_icon',
			'accent_color'      => 'csdw_accent_color',
			'accent_text_color' => 'csdw_accent_text_color',
			'text_color'        => 'csdw_text_color',
			'background_color'  => 'csdw_background_color',
			'button_style'      => 'csdw_button_style',
			'button_shape'      => 'csdw_button_shape',
			'button_size'       => 'csdw_button_size',
		);
	}

	/**
	 * Allowed values for the select-type options.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function choices() {
		/**
		 * Filter the choices for the form's select options (icon, button style, shape, size).
		 *
		 * @param array $choices Option => value => label.
		 */
		return apply_filters( 'csdw_form_choices', self::default_choices() );
	}

	/**
	 * Built-in choices.
	 *
	 * @return array<string,array<string,string>>
	 */
	private static function default_choices() {
		return array(
			'icon'         => array(
				'coffee' => __( 'Coffee', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'snack'  => __( 'Snack', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'heart'  => __( 'Heart', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'none'   => __( 'No icon', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			),
			'button_style' => array(
				'filled'  => __( 'Filled', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'outline' => __( 'Outline', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'soft'    => __( 'Soft', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			),
			'button_shape' => array(
				'rounded' => __( 'Rounded', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'pill'    => __( 'Pill', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'square'  => __( 'Square', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			),
			'button_size'  => array(
				'small'  => __( 'Small', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'medium' => __( 'Medium', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'large'  => __( 'Large', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			),
		);
	}

	/**
	 * Shortcode callback.
	 *
	 * Every option can be passed as an attribute, e.g.
	 * [coffee_snack_donation title="Fuel my work" amounts="3,5,10" custom_label="Other" accent_color="#e63946" button_shape="pill"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$defaults = array_fill_keys( array_keys( self::option_keys() ), '' );
		$atts     = shortcode_atts( $defaults, $atts, 'coffee_snack_donation' );
		return self::render( $atts );
	}

	/**
	 * Resolve the final settings: overrides first, then the global settings.
	 *
	 * @param array $args Overrides.
	 * @return array<string,mixed>
	 */
	public static function resolve_settings( $args ) {
		$settings = array();
		foreach ( self::option_keys() as $key => $option ) {
			$value            = isset( $args[ $key ] ) ? $args[ $key ] : '';
			$value            = is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : (string) $value;
			$settings[ $key ] = '' !== $value ? $value : csdw_get_option( $option );
		}

		foreach ( self::choices() as $key => $allowed ) {
			if ( ! isset( $allowed[ $settings[ $key ] ] ) ) {
				$settings[ $key ] = csdw_default_options()[ self::option_keys()[ $key ] ];
			}
		}

		foreach ( array( 'accent_color', 'accent_text_color', 'text_color', 'background_color' ) as $key ) {
			$settings[ $key ] = self::sanitize_color( $settings[ $key ] );
		}

		/**
		 * Filter the donation form settings before rendering.
		 *
		 * @param array $settings Resolved settings.
		 * @param array $args     Overrides passed in.
		 */
		return apply_filters( 'csdw_form_settings', $settings, $args );
	}

	/**
	 * Accept hex, rgb(a), hsl(a) and CSS variable colors.
	 *
	 * @param string $color Color.
	 * @return string Empty if invalid.
	 */
	public static function sanitize_color( $color ) {
		$color = trim( (string) $color );
		if ( '' === $color ) {
			return '';
		}
		if ( sanitize_hex_color( $color ) ) {
			return $color;
		}
		if ( preg_match( '/^(rgba?|hsla?)\(\s*[0-9.,%\s\/]+\)$/i', $color ) || preg_match( '/^var\(--[a-z0-9-_]+\)$/i', $color ) ) {
			return $color;
		}
		return '';
	}

	/**
	 * Render the form.
	 *
	 * @param array $args Overrides, see option_keys().
	 * @return string
	 */
	public static function render( $args = array() ) {
		$s = self::resolve_settings( (array) $args );

		$amounts = array();
		foreach ( explode( ',', (string) $s['amounts'] ) as $part ) {
			$value = csdw_parse_amount( $part );
			if ( $value > 0 ) {
				$amounts[] = $value;
			}
		}
		$amounts = array_values( array_unique( $amounts, SORT_REGULAR ) );
		sort( $amounts, SORT_NUMERIC );

		$default = csdw_parse_amount( $s['default_amount'] );
		if ( ! in_array( $default, $amounts, false ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- float comparison.
			$default = $amounts ? $amounts[0] : 0;
		}

		$periods = 'yes' === $s['show_recurring'] ? csdw_get_recurring_periods() : array();

		$style_vars = array(
			'--csdw-accent'      => $s['accent_color'],
			'--csdw-accent-text' => $s['accent_text_color'],
			'--csdw-text'        => $s['text_color'],
			'--csdw-bg'          => $s['background_color'],
		);
		$style      = '';
		foreach ( $style_vars as $var => $value ) {
			if ( '' !== $value ) {
				$style .= $var . ':' . $value . ';';
			}
		}

		$classes = array(
			'csdw-form',
			'csdw-form--' . $s['button_style'],
			'csdw-form--' . $s['button_shape'],
			'csdw-form--' . $s['button_size'],
		);
		if ( ! empty( $args['class'] ) ) {
			$classes = array_merge( $classes, array_map( 'sanitize_html_class', explode( ' ', (string) $args['class'] ) ) );
		}

		$icon_html = csdw_icon_svg( $s['icon'] );

		/**
		 * Filter the illustration shown in the form header.
		 *
		 * @param string $icon_html HTML (an SVG icon by default).
		 * @param string $icon      Icon key chosen for this form.
		 * @param array  $settings  Resolved form settings.
		 */
		$icon_html = (string) apply_filters( 'csdw_form_icon_html', $icon_html, $s['icon'], $s );

		$template_args = array(
			'form_id'         => wp_unique_id( 'csdw-form-' ),
			'classes'         => implode( ' ', array_filter( $classes ) ),
			'style'           => $style,
			'icon'            => $icon_html,
			'title'           => (string) $s['title'],
			'description'     => (string) $s['description'],
			'amounts'         => $amounts,
			'default_amount'  => $default,
			'allow_custom'    => 'yes' === csdw_get_option( 'csdw_allow_custom' ),
			'custom_label'    => (string) $s['custom_label'],
			'button_label'    => (string) $s['button_label'],
			'enable_message'  => 'yes' === $s['show_message'],
			'message_label'   => (string) $s['message_label'],
			'message_max'     => absint( csdw_get_option( 'csdw_message_max_length' ) ),
			'min_amount'      => (float) csdw_get_option( 'csdw_min_amount' ),
			'max_amount'      => (float) csdw_get_option( 'csdw_max_amount' ),
			'periods'         => $periods,
			'onetime_label'   => (string) csdw_get_option( 'csdw_onetime_label' ),
			'currency_symbol' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'price_format'    => array(
				'pos'      => (string) get_option( 'woocommerce_currency_pos', 'left' ),
				'decimals' => wc_get_price_decimals(),
				'dec'      => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
			),
			'suffixes'        => array(
				'month' => csdw_period_suffix( 'month' ),
				'year'  => csdw_period_suffix( 'year' ),
			),
		);

		wp_enqueue_style( 'csdw-form' );
		wp_enqueue_script( 'csdw-form' );

		ob_start();
		csdw_get_template( 'donation-form.php', $template_args );
		return (string) ob_get_clean();
	}

	/**
	 * Format an amount for a preset button: no decimals for whole numbers.
	 *
	 * @param float $amount Amount.
	 * @return string HTML.
	 */
	public static function format_preset( $amount ) {
		$decimals = ( floor( $amount ) === (float) $amount ) ? 0 : wc_get_price_decimals();
		return wc_price( $amount, array( 'decimals' => $decimals ) );
	}
}
