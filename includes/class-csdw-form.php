<?php
/**
 * The donation form and its [coffee_snack_donation] shortcode.
 *
 * Step 2 adds styling options, the Gutenberg block and the Elementor widget,
 * all of which render through CSDW_Form::render().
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
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register front-end assets; they are enqueued only when a form is rendered.
	 */
	public static function register_assets() {
		wp_register_style( 'csdw-form', CSDW_URL . 'assets/css/donation-form.css', array(), CSDW_VERSION );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'        => '',
				'amounts'      => '',
				'custom_label' => '',
				'button_label' => '',
			),
			$atts,
			'coffee_snack_donation'
		);

		return self::render( $atts );
	}

	/**
	 * Render the form.
	 *
	 * @param array $args Overrides: title, amounts (comma list), custom_label, button_label.
	 * @return string
	 */
	public static function render( $args = array() ) {
		$amounts = csdw_get_preset_amounts();
		if ( ! empty( $args['amounts'] ) ) {
			$amounts = array_values( array_filter( array_map( 'csdw_parse_amount', explode( ',', (string) $args['amounts'] ) ) ) );
		}

		$default = csdw_parse_amount( csdw_get_option( 'csdw_default_amount' ) );
		if ( ! in_array( $default, $amounts, false ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- float comparison.
			$default = $amounts ? $amounts[0] : 0;
		}

		$template_args = array(
			'form_id'        => wp_unique_id( 'csdw-form-' ),
			'title'          => (string) ( $args['title'] ?? '' ),
			'amounts'        => $amounts,
			'default_amount' => $default,
			'allow_custom'   => 'yes' === csdw_get_option( 'csdw_allow_custom' ),
			'custom_label'   => '' !== (string) ( $args['custom_label'] ?? '' ) ? (string) $args['custom_label'] : (string) csdw_get_option( 'csdw_custom_label' ),
			'button_label'   => '' !== (string) ( $args['button_label'] ?? '' ) ? (string) $args['button_label'] : (string) csdw_get_option( 'csdw_button_label' ),
			'enable_message' => 'yes' === csdw_get_option( 'csdw_enable_message' ),
			'message_max'    => absint( csdw_get_option( 'csdw_message_max_length' ) ),
			'min_amount'     => (float) csdw_get_option( 'csdw_min_amount' ),
			'max_amount'     => (float) csdw_get_option( 'csdw_max_amount' ),
			'currency'       => get_woocommerce_currency_symbol(),
		);

		wp_enqueue_style( 'csdw-form' );

		ob_start();
		csdw_get_template( 'donation-form.php', $template_args );
		return (string) ob_get_clean();
	}
}
