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
					__( 'Add the donation form with the "Donation form" block, the Elementor widget or the %s shortcode.', 'coffee-snack-donations' ),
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

		$choices = CSDW_Form::choices();

		$settings = array_merge(
			$settings,
			array(
				array(
					'title' => __( 'Form design', 'coffee-snack-donations' ),
					'type'  => 'title',
					'desc'  => __( 'Defaults for every donation form. Each block, Elementor widget or shortcode can override them.', 'coffee-snack-donations' ),
					'id'    => 'csdw_design_section',
				),
				array(
					'title'   => __( 'Title', 'coffee-snack-donations' ),
					'id'      => 'csdw_form_title',
					'type'    => 'text',
					'default' => $d['csdw_form_title'],
				),
				array(
					'title'   => __( 'Description', 'coffee-snack-donations' ),
					'id'      => 'csdw_form_description',
					'type'    => 'textarea',
					'default' => $d['csdw_form_description'],
				),
				array(
					'title'   => __( 'Icon', 'coffee-snack-donations' ),
					'id'      => 'csdw_icon',
					'type'    => 'select',
					'default' => $d['csdw_icon'],
					'options' => $choices['icon'],
				),
				array(
					'title'   => __( 'Message field label', 'coffee-snack-donations' ),
					'id'      => 'csdw_message_label',
					'type'    => 'text',
					'default' => $d['csdw_message_label'],
				),
				array(
					'title'   => __( 'Accent color', 'coffee-snack-donations' ),
					'desc'    => __( 'Buttons, borders and the selected amount.', 'coffee-snack-donations' ),
					'id'      => 'csdw_accent_color',
					'type'    => 'color',
					'default' => $d['csdw_accent_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Button text color', 'coffee-snack-donations' ),
					'id'      => 'csdw_accent_text_color',
					'type'    => 'color',
					'default' => $d['csdw_accent_text_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Text color', 'coffee-snack-donations' ),
					'desc'    => __( 'Leave empty to use your theme\'s text color.', 'coffee-snack-donations' ),
					'id'      => 'csdw_text_color',
					'type'    => 'color',
					'default' => $d['csdw_text_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Background color', 'coffee-snack-donations' ),
					'desc'    => __( 'Leave empty for no background.', 'coffee-snack-donations' ),
					'id'      => 'csdw_background_color',
					'type'    => 'color',
					'default' => $d['csdw_background_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Button style', 'coffee-snack-donations' ),
					'id'      => 'csdw_button_style',
					'type'    => 'select',
					'default' => $d['csdw_button_style'],
					'options' => $choices['button_style'],
				),
				array(
					'title'   => __( 'Button shape', 'coffee-snack-donations' ),
					'id'      => 'csdw_button_shape',
					'type'    => 'select',
					'default' => $d['csdw_button_shape'],
					'options' => $choices['button_shape'],
				),
				array(
					'title'   => __( 'Button size', 'coffee-snack-donations' ),
					'id'      => 'csdw_button_size',
					'type'    => 'select',
					'default' => $d['csdw_button_size'],
					'options' => $choices['button_size'],
				),
				array(
					'type' => 'sectionend',
					'id'   => 'csdw_design_section',
				),

				array(
					'title' => __( 'Recurring donations', 'coffee-snack-donations' ),
					'type'  => 'title',
					'desc'  => csdw_subscriptions_active()
						? __( 'Recurring donations are processed by WooCommerce Subscriptions.', 'coffee-snack-donations' )
						: __( 'Install and activate WooCommerce Subscriptions to accept recurring donations. Until then the frequency options stay hidden.', 'coffee-snack-donations' ),
					'id'    => 'csdw_recurring_section',
				),
				array(
					'title'   => __( 'Recurring donations', 'coffee-snack-donations' ),
					'desc'    => __( 'Let donors give monthly or yearly', 'coffee-snack-donations' ),
					'id'      => 'csdw_recurring_enabled',
					'type'    => 'checkbox',
					'default' => $d['csdw_recurring_enabled'],
				),
				array(
					'title'   => __( 'Frequencies offered', 'coffee-snack-donations' ),
					'id'      => 'csdw_recurring_periods',
					'type'    => 'multiselect',
					'class'   => 'wc-enhanced-select',
					'default' => $d['csdw_recurring_periods'],
					'options' => array(
						'month' => __( 'Monthly', 'coffee-snack-donations' ),
						'year'  => __( 'Yearly', 'coffee-snack-donations' ),
					),
				),
				array(
					'title'   => __( '"One-time" label', 'coffee-snack-donations' ),
					'id'      => 'csdw_onetime_label',
					'type'    => 'text',
					'default' => $d['csdw_onetime_label'],
				),
				array(
					'title'   => __( '"Monthly" label', 'coffee-snack-donations' ),
					'id'      => 'csdw_monthly_label',
					'type'    => 'text',
					'default' => $d['csdw_monthly_label'],
				),
				array(
					'title'   => __( '"Yearly" label', 'coffee-snack-donations' ),
					'id'      => 'csdw_yearly_label',
					'type'    => 'text',
					'default' => $d['csdw_yearly_label'],
				),
				array(
					'type' => 'sectionend',
					'id'   => 'csdw_recurring_section',
				),

				array(
					'title' => __( 'After the donation', 'coffee-snack-donations' ),
					'type'  => 'title',
					'id'    => 'csdw_after_section',
				),
				array(
					'title'   => __( 'Thank-you message', 'coffee-snack-donations' ),
					'desc'    => __( 'Shown on the order received page and in the donation email.', 'coffee-snack-donations' ),
					'id'      => 'csdw_thankyou_message',
					'type'    => 'textarea',
					'default' => $d['csdw_thankyou_message'],
					'css'     => 'min-height:80px;',
				),
				array(
					'title'   => __( 'Confetti', 'coffee-snack-donations' ),
					'desc'    => __( 'Celebrate with a confetti burst on the thank-you page', 'coffee-snack-donations' ),
					'id'      => 'csdw_confetti',
					'type'    => 'checkbox',
					'default' => $d['csdw_confetti'],
				),
				array(
					'title'   => __( 'My Account tab', 'coffee-snack-donations' ),
					'desc'    => __( 'Show a Donations tab in My Account', 'coffee-snack-donations' ),
					'id'      => 'csdw_myaccount_enabled',
					'type'    => 'checkbox',
					'default' => $d['csdw_myaccount_enabled'],
				),
				array(
					'title'   => __( 'Tab name', 'coffee-snack-donations' ),
					'id'      => 'csdw_myaccount_label',
					'type'    => 'text',
					'default' => $d['csdw_myaccount_label'],
				),
				array(
					'title'   => __( 'Orders tab', 'coffee-snack-donations' ),
					'desc'    => __( 'Hide donations from the regular Orders tab', 'coffee-snack-donations' ),
					'id'      => 'csdw_hide_from_orders',
					'type'    => 'checkbox',
					'default' => $d['csdw_hide_from_orders'],
				),
				array(
					'type' => 'sectionend',
					'id'   => 'csdw_after_section',
				),
			)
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

		// The My Account endpoint may have been switched on or off.
		update_option( 'csdw_flush_rewrite_rules', 'yes' );

		$product = wc_get_product( csdw_get_donation_product_id() );
		$title   = (string) csdw_get_option( 'csdw_donation_title' );
		if ( $product && '' !== $title && $product->get_name() !== $title ) {
			$product->set_name( $title );
			$product->save();
		}
	}
}
