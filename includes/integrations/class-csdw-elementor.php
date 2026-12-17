<?php
/**
 * Elementor integration: registers the Donation form widget when Elementor is active.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elementor loader.
 */
class CSDW_Elementor {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Make sure our assets are registered for Elementor's preview.
	 */
	public static function register_assets() {
		if ( ! wp_script_is( 'csdw-form', 'registered' ) ) {
			CSDW_Form::register_assets();
		}
	}

	/**
	 * Register the widget.
	 *
	 * @param \Elementor\Widgets_Manager $manager Widgets manager.
	 */
	public static function register_widget( $manager ) {
		require_once CSDW_PATH . 'includes/integrations/class-csdw-elementor-widget.php';
		$manager->register( new CSDW_Elementor_Widget() );
	}
}
