<?php
/**
 * Main plugin bootstrap.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin's components once WooCommerce is available.
 */
final class CSDW_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var CSDW_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return CSDW_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Bundled translations (Spanish, Armenian, Japanese, Russian). Language packs from WordPress.org take priority.
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		// Components read translated settings, so they start on init (translations are ready by then).
		add_action( 'init', array( $this, 'load' ), 0 );
	}

	/**
	 * Load the bundled translations when WordPress has no language pack for the site language.
	 * Language packs from WordPress.org load automatically and take priority.
	 */
	public function load_textdomain() {
		csdw_load_bundled_translations( 'coffee-snack-donations', CSDW_PATH . 'languages' );
	}

	/**
	 * Load and start the plugin's components.
	 */
	public function load() {
		require_once CSDW_PATH . 'includes/class-csdw-donation-product.php';
		require_once CSDW_PATH . 'includes/class-csdw-cart.php';
		require_once CSDW_PATH . 'includes/class-csdw-order.php';
		require_once CSDW_PATH . 'includes/class-csdw-form.php';
		require_once CSDW_PATH . 'includes/class-csdw-account.php';
		require_once CSDW_PATH . 'includes/class-csdw-thankyou.php';
		require_once CSDW_PATH . 'includes/class-csdw-emails.php';
		require_once CSDW_PATH . 'includes/integrations/class-csdw-block.php';
		require_once CSDW_PATH . 'includes/integrations/class-csdw-elementor.php';

		CSDW_Donation_Product::init();
		CSDW_Cart::init();
		CSDW_Order::init();
		CSDW_Form::init();
		CSDW_Account::init();
		CSDW_Thankyou::init();
		CSDW_Emails::init();
		CSDW_Block::init();
		CSDW_Elementor::init();

		if ( is_admin() ) {
			require_once CSDW_PATH . 'includes/admin/class-csdw-settings.php';
			CSDW_Settings::init();
			add_filter( 'plugin_action_links_' . plugin_basename( CSDW_FILE ), array( $this, 'action_links' ) );
			add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		}
	}

	/**
	 * Activation: create the hidden donation product.
	 */
	public static function activate() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once CSDW_PATH . 'includes/class-csdw-donation-product.php';
		CSDW_Donation_Product::ensure_product();
		update_option( 'csdw_flush_rewrite_rules', 'yes' );
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=csdw_donations' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'coffee-snack-donations' ) . '</a>' );
		return $links;
	}

	/**
	 * Add "Get Pro" and "Buy me a coffee" links under the plugin description.
	 *
	 * @param string[] $links Links.
	 * @param string   $file  Plugin file.
	 * @return string[]
	 */
	public function row_meta( $links, $file ) {
		if ( plugin_basename( CSDW_FILE ) !== $file ) {
			return $links;
		}
		if ( ! csdw_is_pro() ) {
			$links[] = '<a href="' . esc_url( CSDW_PRO_URL ) . '" target="_blank" rel="noopener noreferrer"><strong>' . esc_html__( 'Get Pro', 'coffee-snack-donations' ) . '</strong></a>';
		}
		$links[] = '<a href="' . esc_url( CSDW_SUPPORT_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Buy me a coffee', 'coffee-snack-donations' ) . '</a>';
		return $links;
	}

	/**
	 * Notice shown when WooCommerce is not active.
	 */
	public function missing_woocommerce_notice() {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Coffee & Snack Donations for WooCommerce needs WooCommerce to be installed and active.', 'coffee-snack-donations' ) . '</p></div>';
	}
}
