<?php
/**
 * Plugin Name:       Coffee & Snack Donations Pro
 * Plugin URI:        https://bigloop.dev/donations-pro
 * Description:       Animated illustrations for Coffee & Snack Donations: steaming coffee, a bagel being bitten, donut, burger, pizza and a red sports car, chosen by donation amount. Plus donation analytics and follow-up emails for unfinished donations.
 * Version:           0.3.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Bigloop
 * Author URI:        https://bigloop.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       coffee-snack-donations-pro
 * Domain Path:       /languages
 * Update URI:        https://bigloop.dev/coffee-snack-donations-pro
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

define( 'CSDWP_VERSION', '0.3.0' );
define( 'CSDWP_FILE', __FILE__ );
define( 'CSDWP_PATH', plugin_dir_path( __FILE__ ) );
define( 'CSDWP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load the bundled translations of the current language, unless WordPress.org has a language pack for it.
 */
function csdwp_load_translations() {
	if ( function_exists( 'csdw_load_bundled_translations' ) ) {
		csdw_load_bundled_translations( 'coffee-snack-donations-pro', CSDWP_PATH . 'languages' );
		// The free plugin has no language files of its own, so Pro brings them for sites that use it.
		csdw_load_bundled_translations( 'bigloop-coffee-snack-donations-for-woocommerce', CSDWP_PATH . 'languages' );
	}
}
add_action( 'init', 'csdwp_load_translations', 0 );

// Block editor strings of the free plugin, unless a WordPress.org language pack has them.
add_filter(
	'load_script_translation_file',
	static function ( $file, $handle, $domain ) {
		if ( 'bigloop-coffee-snack-donations-for-woocommerce' !== $domain || ( $file && is_readable( $file ) ) ) {
			return $file;
		}
		$bundled = CSDWP_PATH . 'languages/' . $domain . '-' . determine_locale() . '-' . md5( 'blocks/donation-form/index.js' ) . '.json';
		return is_readable( $bundled ) ? $bundled : $file;
	},
	10,
	3
);

// License key and updates. Loaded on its own so updates keep working while the free plugin is off.
require_once CSDWP_PATH . 'includes/class-csdwp-license.php';
add_action( 'plugins_loaded', array( 'CSDWP_License', 'init' ), 5 );
register_deactivation_hook(
	__FILE__,
	static function () {
		CSDWP_License::unschedule();
		if ( class_exists( 'CSDWP_Followups' ) ) {
			CSDWP_Followups::unschedule();
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'CSDW_Plugin' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Coffee & Snack Donations Pro needs the free Coffee & Snack Donations for WooCommerce plugin to be active.', 'coffee-snack-donations-pro' ) . '</p></div>';
				}
			);
			return;
		}

		require_once CSDWP_PATH . 'includes/class-csdwp-illustrations.php';
		require_once CSDWP_PATH . 'includes/class-csdwp-tiers.php';
		require_once CSDWP_PATH . 'includes/class-csdwp-pro.php';
		require_once CSDWP_PATH . 'includes/class-csdwp-tracker.php';
		require_once CSDWP_PATH . 'includes/class-csdwp-followups.php';
		require_once CSDWP_PATH . 'includes/class-csdwp-analytics.php';

		// The free plugin starts on init; hook in just after it.
		add_action( 'init', array( 'CSDWP_Pro', 'init' ), 1 );
		add_action( 'init', array( 'CSDWP_Tracker', 'init' ), 1 );
		add_action( 'init', array( 'CSDWP_Followups', 'init' ), 1 );
		add_action( 'init', array( 'CSDWP_Analytics', 'init' ), 1 );
	},
	20
);

register_activation_hook(
	__FILE__,
	static function () {
		// Switch the form to amount-based illustrations if the default coffee emoji is still in use.
		if ( 'coffee' === get_option( 'csdw_icon', 'coffee' ) ) {
			update_option( 'csdw_icon', 'tiers' );
		}
	}
);
