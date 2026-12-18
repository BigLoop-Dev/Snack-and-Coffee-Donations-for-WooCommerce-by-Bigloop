<?php
/**
 * Plugin Name:       Coffee & Snack Donations for WooCommerce
 * Plugin URI:        https://github.com/BigLoop-Dev/Snack-and-Coffee-Donations-for-WooCommerce-by-Bigloop
 * Description:       Let supporters buy you a coffee or a snack through WooCommerce: preset and custom amounts, one-time or recurring, with a dedicated Donations area in My Account.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Bigloop
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       coffee-snack-donations
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.4
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

define( 'CSDW_VERSION', '0.1.0' );
define( 'CSDW_FILE', __FILE__ );
define( 'CSDW_PATH', plugin_dir_path( __FILE__ ) );
define( 'CSDW_URL', plugin_dir_url( __FILE__ ) );
define( 'CSDW_SUPPORT_URL', 'https://bigloop.dev/buy-us-coffee' );
define( 'CSDW_PRO_URL', 'https://bigloop.dev/donations-pro' );

require_once CSDW_PATH . 'includes/functions.php';
require_once CSDW_PATH . 'includes/class-csdw-plugin.php';

// Declare compatibility with WooCommerce High-Performance Order Storage and the block checkout.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

register_activation_hook( __FILE__, array( 'CSDW_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'CSDW_Plugin', 'instance' ) );
