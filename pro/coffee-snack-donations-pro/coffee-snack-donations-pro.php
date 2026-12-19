<?php
/**
 * Plugin Name:       Coffee & Snack Donations Pro
 * Plugin URI:        https://bigloop.dev/donations-pro
 * Description:       Animated illustrations for Coffee & Snack Donations: steaming coffee, a bagel being bitten, donut, burger, pizza and a red sports car, chosen by donation amount.
 * Version:           0.2.0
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

define( 'CSDWP_VERSION', '0.2.0' );
define( 'CSDWP_FILE', __FILE__ );
define( 'CSDWP_PATH', plugin_dir_path( __FILE__ ) );
define( 'CSDWP_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'init',
	static function () {
		// Bundled translations, used only when WordPress.org has no language pack for the site language.
		if ( function_exists( 'csdw_load_bundled_translations' ) ) {
			csdw_load_bundled_translations( 'coffee-snack-donations-pro', CSDWP_PATH . 'languages' );
		}
	},
	0
);

// License key and updates. Loaded on its own so updates keep working while the free plugin is off.
require_once CSDWP_PATH . 'includes/class-csdwp-license.php';
add_action( 'plugins_loaded', array( 'CSDWP_License', 'init' ), 5 );
register_deactivation_hook( __FILE__, array( 'CSDWP_License', 'unschedule' ) );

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

		// The free plugin starts on init; hook in just after it.
		add_action( 'init', array( 'CSDWP_Pro', 'init' ), 1 );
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
