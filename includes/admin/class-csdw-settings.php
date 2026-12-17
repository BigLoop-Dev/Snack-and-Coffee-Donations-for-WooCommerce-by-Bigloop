<?php
/**
 * WooCommerce > Settings > Donations tab.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Donation settings.
 */
class CSDW_Settings {

	const TAB = 'csdw_donations';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB, array( __CLASS__, 'output' ) );
		add_action( 'woocommerce_update_options_' . self::TAB, array( __CLASS__, 'save' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'Donations', 'coffee-snack-donations' );
		return $tabs;
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$d          = csdw_default_options();
		$product_id = csdw_get_donation_product_id();

		$settings = array(
			array(
				'title' => __( 'Donation amounts', 'coffee-snack-donations' ),
				'type'  => 'title',
				'desc'  => sprintf(
					/* translators: %s: shortcode. */
					__( 'Add the donation form anywhere with the %s shortcode.', 'coffee-snack-donations' ),
					'<code>[coffee_snack_donation]</code>'
				),
				'id'    => 'csdw_amounts_section',
			),
			array(
				'title'    => __( 'Preset amounts', 'coffee-snack-donations' ),
				'desc'     => __( 'Comma separated, e.g. 3, 5, 10, 25.', 'coffee-snack-donations' ),
				'id'       => 'csdw_preset_amounts',
				'type'     => 'text',
				'default'  => $d['csdw_preset_amounts'],
				'desc_tip' => false,
			),
			array(
				'title'   => __( 'Selected by default', 'coffee-snack-donations' ),
				'desc'    => __( 'Must be one of the preset amounts. Leave empty to select the first one.', 'coffee-snack-donations' ),
				'id'      => 'csdw_default_amount',
				'type'    => 'text',
				'default' => $d['csdw_default_amount'],
			),
			array(
				'title'   => __( 'Custom amount', 'coffee-snack-donations' ),
				'desc'    => __( 'Let donors enter their own amount', 'coffee-snack-donations' ),
				'id'      => 'csdw_allow_custom',
				'type'    => 'checkbox',
				'default' => $d['csdw_allow_custom'],
			),
			array(
				'title'   => __( 'Custom amount button text', 'coffee-snack-donations' ),
				'id'      => 'csdw_custom_label',
				'type'    => 'text',
				'default' => $d['csdw_custom_label'],
			),
			array(
				'title'             => __( 'Minimum amount', 'coffee-snack-donations' ),
				'id'                => 'csdw_min_amount',
				'type'              => 'number',
				'default'           => $d['csdw_min_amount'],
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
			),
			array(
				'title'             => __( 'Maximum amount', 'coffee-snack-donations' ),
				'desc'              => __( 'Leave empty for no limit.', 'coffee-snack-donations' ),
				'id'                => 'csdw_max_amount',
				'type'              => 'number',
				'default'           => $d['csdw_max_amount'],
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'csdw_amounts_section',
			),

			array(
				'title' => __( 'Form and checkout', 'coffee-snack-donations' ),
				'type'  => 'title',
				'id'    => 'csdw_form_section',
			),
			array(
				'title'   => __( 'Donate button text', 'coffee-snack-donations' ),
				'id'      => 'csdw_button_label',
				'type'    => 'text',
				'default' => $d['csdw_button_label'],
			),
			array(
				'title'   => __( 'Donor message', 'coffee-snack-donations' ),
				'desc'    => __( 'Let donors leave a message with their donation', 'coffee-snack-donations' ),
				'id'      => 'csdw_enable_message',
				'type'    => 'checkbox',
				'default' => $d['csdw_enable_message'],
			),
			array(
				'title'             => __( 'Message length limit', 'coffee-snack-donations' ),
				'desc'              => __( 'Characters. 0 for no limit.', 'coffee-snack-donations' ),
				'id'                => 'csdw_message_max_length',
				'type'              => 'number',
				'default'           => $d['csdw_message_max_length'],
				'custom_attributes' => array( 'min' => '0' ),
			),
			array(
				'title'   => __( 'After clicking Donate', 'coffee-snack-donations' ),
				'id'      => 'csdw_after_add',
				'type'    => 'select',
				'default' => $d['csdw_after_add'],
				'options' => array(
					'checkout' => __( 'Go straight to checkout', 'coffee-snack-donations' ),
					'cart'     => __( 'Go to the cart', 'coffee-snack-donations' ),
				),
			),
			array(
				'title'   => __( 'Donation name', 'coffee-snack-donations' ),
				'desc'    => __( 'How the donation appears in the cart, orders and emails.', 'coffee-snack-donations' ),
				'id'      => 'csdw_donation_title',
				'type'    => 'text',
				'default' => $d['csdw_donation_title'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'csdw_form_section',
			),
		);

		if ( $product_id ) {
			$settings[] = array(
				'title' => __( 'Donation product', 'coffee-snack-donations' ),
				'type'  => 'title',
				'desc'  => sprintf(
					/* translators: %s: edit link. */
					__( 'Donations are processed through a hidden product (%s). You can set its tax class there if your donations are taxable.', 'coffee-snack-donations' ),
					'<a href="' . esc_url( get_edit_post_link( $product_id ) ) . '">#' . (int) $product_id . '</a>'
				),
				'id'    => 'csdw_product_section',
			);
			$settings[] = array(
				'type' => 'sectionend',
				'id'   => 'csdw_product_section',
			);
		}

		/**
		 * Filter the donation settings.
		 *
		 * @param array $settings Settings.
		 */
		return apply_filters( 'csdw_settings', $settings );
	}

	/**
	 * Output the tab.
	 */
	public static function output() {
		woocommerce_admin_fields( self::get_settings() );
	}

	/**
	 * Save the tab and keep the product name in sync.
	 */
	public static function save() {
		woocommerce_update_options( self::get_settings() );

		$product = wc_get_product( csdw_get_donation_product_id() );
		$title   = (string) csdw_get_option( 'csdw_donation_title' );
		if ( $product && '' !== $title && $product->get_name() !== $title ) {
			$product->set_name( $title );
			$product->save();
		}
	}
}
