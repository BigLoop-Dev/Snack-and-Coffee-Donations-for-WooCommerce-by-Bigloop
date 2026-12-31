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
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_ajax_csdw_preview', array( __CLASS__, 'ajax_preview' ) );
	}

	/**
	 * Whether the current screen is our settings tab.
	 *
	 * @return bool
	 */
	public static function is_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen check only.
		return isset( $_GET['page'], $_GET['tab'] ) && 'wc-settings' === $_GET['page'] && self::TAB === $_GET['tab'];
	}

	/**
	 * Admin styles and scripts for the settings tab.
	 */
	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_style( 'csdw-admin', CSDW_URL . 'assets/css/admin.css', array(), CSDW_VERSION );
		wp_enqueue_style( 'csdw-form' );
		wp_enqueue_script( 'csdw-admin', CSDW_URL . 'assets/js/admin.js', array(), CSDW_VERSION, true );
		wp_localize_script(
			'csdw-admin',
			'csdwAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'csdw_preview' ),
				'isPro'   => csdw_is_pro(),
				'proUrl'  => CSDW_PRO_URL,
				'proTag'  => __( 'Pro', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'icons'   => array(
					'csdw_amounts_section'       => csdw_admin_icon( 'coins' ),
					'csdw_form_section'          => csdw_admin_icon( 'receipt' ),
					'csdw_design_section'        => csdw_admin_icon( 'palette' ),
					'csdwp_section'              => csdw_admin_icon( csdw_is_pro() ? 'sparkles' : 'crown' ),
					'csdw_recurring_section'     => csdw_admin_icon( 'repeat' ),
					'csdw_after_section'         => csdw_admin_icon( 'heart' ),
					'csdw_product_section'       => csdw_admin_icon( 'package' ),
					'csdwp_license_section'      => csdw_admin_icon( 'key' ),
					'csdw_pro_analytics_section' => csdw_admin_icon( 'chart' ),
					'csdw_pro_followups_section' => csdw_admin_icon( 'mail' ),
					'crown'                      => csdw_admin_icon( 'crown' ),
				),
			)
		);
	}

	/**
	 * Mark the body so the modern layout only applies to our tab.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		return self::is_screen() ? $classes . ' csdw-settings-screen' : $classes;
	}

	/**
	 * Render the preview with the unsaved values from the settings form.
	 */
	public static function ajax_preview() {
		check_ajax_referer( 'csdw_preview', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( null, 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below with map_deep().
		$values = isset( $_POST['values'] ) && is_array( $_POST['values'] ) ? wp_unslash( $_POST['values'] ) : array();
		foreach ( $values as $name => $value ) {
			$name = sanitize_key( $name );
			if ( 0 !== strpos( $name, 'csdw' ) ) {
				continue;
			}
			$value = map_deep( $value, 'sanitize_textarea_field' );
			add_filter( 'pre_option_' . $name, static fn() => $value );
		}

		wp_send_json_success( array( 'html' => self::preview_html() ) );
	}

	/**
	 * The donation form as a non-submitting preview.
	 *
	 * @return string
	 */
	private static function preview_html() {
		$html = CSDW_Form::render( array( 'class' => 'csdw-form--preview' ) );
		// The settings page is already a form, and forms can't be nested: show it as a div that can't submit.
		$html = preg_replace( '#<form\b([^>]*)>#', '<div$1>', $html, 1 );
		$html = str_replace( '</form>', '</div>', $html );
		$html = str_replace( 'type="submit"', 'type="button"', $html );
		// Detach the preview's fields from the settings form so they're never saved or submitted.
		return preg_replace( '#<(input|textarea|select|button)\b#', '<$1 form="csdw-preview-only"', $html );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'Donations', 'bigloop-coffee-snack-donations-for-woocommerce' );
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
				'title' => __( 'Donation amounts', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'The amounts donors can pick from, and the limits for amounts they type in.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'    => 'csdw_amounts_section',
			),
			array(
				'title'    => __( 'Preset amounts', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'desc'     => __( 'Comma separated, e.g. 3, 5, 10, 25.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'       => 'csdw_preset_amounts',
				'type'     => 'text',
				'default'  => $d['csdw_preset_amounts'],
				'desc_tip' => false,
			),
			array(
				'title'   => __( 'Selected by default', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'desc'    => __( 'Must be one of the preset amounts. Leave empty to select the first one.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'      => 'csdw_default_amount',
				'type'    => 'text',
				'default' => $d['csdw_default_amount'],
			),
			array(
				'title'   => __( 'Custom amount', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'desc'    => __( 'Let donors enter their own amount', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'      => 'csdw_allow_custom',
				'type'    => 'checkbox',
				'default' => $d['csdw_allow_custom'],
			),
			array(
				'title'   => __( 'Custom amount button text', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'      => 'csdw_custom_label',
				'type'    => 'text',
				'default' => $d['csdw_custom_label'],
			),
			array(
				'title'             => __( 'Minimum amount', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'                => 'csdw_min_amount',
				'type'              => 'number',
				'default'           => $d['csdw_min_amount'],
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
			),
			array(
				'title'             => __( 'Maximum amount', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'desc'              => __( 'Leave empty for no limit.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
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
				'title' => __( 'Form and checkout', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'What donors see on the form, and where they go after clicking Donate.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'    => 'csdw_form_section',
			),
			array(
				'title'   => __( 'Donate button text', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'      => 'csdw_button_label',
				'type'    => 'text',
				'default' => $d['csdw_button_label'],
			),
			array(
				'title'   => __( 'Donor message', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'desc'    => __( 'Let donors leave a message with their donation', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'      => 'csdw_enable_message',
				'type'    => 'checkbox',
				'default' => $d['csdw_enable_message'],
			),
			array(
				'title'             => __( 'Message length limit', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'desc'              => __( 'Characters. 0 for no limit.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'                => 'csdw_message_max_length',
				'type'              => 'number',
				'default'           => $d['csdw_message_max_length'],
				'custom_attributes' => array( 'min' => '0' ),
			),
			array(
				'title'   => __( 'After clicking Donate', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'id'      => 'csdw_after_add',
				'type'    => 'select',
				'default' => $d['csdw_after_add'],
				'options' => array(
					'checkout' => __( 'Go straight to checkout', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'cart'     => __( 'Go to the cart', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Donation name', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'desc'    => __( 'How the donation appears in the cart, orders and emails.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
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
					'title' => __( 'Form design', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => __( 'Defaults for every donation form. Each block, Elementor widget or shortcode can override them.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'    => 'csdw_design_section',
				),
				array(
					'title'   => __( 'Title', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_form_title',
					'type'    => 'text',
					'default' => $d['csdw_form_title'],
				),
				array(
					'title'   => __( 'Description', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_form_description',
					'type'    => 'textarea',
					'default' => $d['csdw_form_description'],
				),
				array(
					'title'   => __( 'Icon', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_icon',
					'type'    => 'select',
					'default' => $d['csdw_icon'],
					'options' => $choices['icon'],
				),
				array(
					'title'   => __( 'Message field label', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_message_label',
					'type'    => 'text',
					'default' => $d['csdw_message_label'],
				),
				array(
					'title'   => __( 'Accent color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Buttons, borders and the selected amount.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_accent_color',
					'type'    => 'color',
					'default' => $d['csdw_accent_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Button text color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_accent_text_color',
					'type'    => 'color',
					'default' => $d['csdw_accent_text_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Text color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Leave empty to use your theme\'s text color.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_text_color',
					'type'    => 'color',
					'default' => $d['csdw_text_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Background color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Leave empty for no background.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_background_color',
					'type'    => 'color',
					'default' => $d['csdw_background_color'],
					'css'     => 'width:6em;',
				),
				array(
					'title'   => __( 'Button style', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_button_style',
					'type'    => 'select',
					'default' => $d['csdw_button_style'],
					'options' => $choices['button_style'],
				),
				array(
					'title'   => __( 'Button shape', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_button_shape',
					'type'    => 'select',
					'default' => $d['csdw_button_shape'],
					'options' => $choices['button_shape'],
				),
				array(
					'title'   => __( 'Button size', 'bigloop-coffee-snack-donations-for-woocommerce' ),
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
					'title' => __( 'Recurring donations', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => csdw_subscriptions_active()
						? __( 'Recurring donations are processed by WooCommerce Subscriptions.', 'bigloop-coffee-snack-donations-for-woocommerce' )
						: __( 'Install and activate WooCommerce Subscriptions to accept recurring donations. Until then the frequency options stay hidden.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'    => 'csdw_recurring_section',
				),
				array(
					'title'   => __( 'Recurring donations', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Let donors give monthly or yearly', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_recurring_enabled',
					'type'    => 'checkbox',
					'default' => $d['csdw_recurring_enabled'],
				),
				array(
					'title'   => __( 'Frequencies offered', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_recurring_periods',
					'type'    => 'multiselect',
					'class'   => 'wc-enhanced-select',
					'default' => $d['csdw_recurring_periods'],
					'options' => array(
						'month' => __( 'Monthly', 'bigloop-coffee-snack-donations-for-woocommerce' ),
						'year'  => __( 'Yearly', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					),
				),
				array(
					'title'   => __( '"One-time" label', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_onetime_label',
					'type'    => 'text',
					'default' => $d['csdw_onetime_label'],
				),
				array(
					'title'   => __( '"Monthly" label', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_monthly_label',
					'type'    => 'text',
					'default' => $d['csdw_monthly_label'],
				),
				array(
					'title'   => __( '"Yearly" label', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_yearly_label',
					'type'    => 'text',
					'default' => $d['csdw_yearly_label'],
				),
				array(
					'type' => 'sectionend',
					'id'   => 'csdw_recurring_section',
				),

				array(
					'title' => __( 'After the donation', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => __( 'The thank-you page, the celebration and where donors find their donations later.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'    => 'csdw_after_section',
				),
				array(
					'title'   => __( 'Thank-you message', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Shown on the order received page and in the donation email.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_thankyou_message',
					'type'    => 'textarea',
					'default' => $d['csdw_thankyou_message'],
					'css'     => 'min-height:80px;',
				),
				array(
					'title'   => __( 'Confetti', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Celebrate with a confetti burst on the thank-you page', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_confetti',
					'type'    => 'checkbox',
					'default' => $d['csdw_confetti'],
				),
				array(
					'title'   => __( 'My Account tab', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Show a Donations tab in My Account', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_myaccount_enabled',
					'type'    => 'checkbox',
					'default' => $d['csdw_myaccount_enabled'],
				),
				array(
					'title'   => __( 'Tab name', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'id'      => 'csdw_myaccount_label',
					'type'    => 'text',
					'default' => $d['csdw_myaccount_label'],
				),
				array(
					'title'   => __( 'Orders tab', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'desc'    => __( 'Hide donations from the regular Orders tab', 'bigloop-coffee-snack-donations-for-woocommerce' ),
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
				'title' => __( 'Donation product', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => sprintf(
					/* translators: %s: edit link. */
					__( 'Donations are processed through a hidden product (%s). You can set its tax class there if your donations are taxable.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'<a href="' . esc_url( get_edit_post_link( $product_id ) ) . '">#' . (int) $product_id . '</a>'
				),
				'id'    => 'csdw_product_section',
			);
			$settings[] = array(
				'type' => 'sectionend',
				'id'   => 'csdw_product_section',
			);
		}

		if ( ! csdw_is_pro() ) {
			// Plain information about the separate add-on: no disabled controls (WordPress.org guideline 5).
			$features = array(
				__( 'Animated illustrations', 'bigloop-coffee-snack-donations-for-woocommerce' ) => __( 'They change with the amount, and you can use your own GIFs and images.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				__( 'Donation analytics', 'bigloop-coffee-snack-donations-for-woocommerce' ) => __( 'See how many people add a donation to the cart, how far they get and how much they give.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				__( 'Follow-up emails', 'bigloop-coffee-snack-donations-for-woocommerce' ) => __( 'Remind people who typed their email at checkout but didn\'t finish their donation.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			);
			$list     = '';
			foreach ( $features as $name => $text ) {
				$list .= '<li><strong>' . esc_html( $name ) . '</strong><br>' . esc_html( $text ) . '</li>';
			}
			$teaser = array(
				array(
					'title' => __( 'Pro features', 'bigloop-coffee-snack-donations-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => esc_html__( 'These come with the separate Pro add-on:', 'bigloop-coffee-snack-donations-for-woocommerce' )
						. '<ul class="csdw-pro-list">' . $list . '</ul>'
						. '<a class="button" href="' . esc_url( CSDW_PRO_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Get Pro', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</a>',
					'id'    => 'csdwp_section',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'csdwp_section',
				),
			);
			$out    = array();
			foreach ( $settings as $field ) {
				$out[] = $field;
				if ( isset( $field['type'], $field['id'] ) && 'sectionend' === $field['type'] && 'csdw_design_section' === $field['id'] ) {
					$out = array_merge( $out, $teaser, CSDW_Pro_Preview::sections() );
				}
			}
			$settings = $out;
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
		$is_pro = csdw_is_pro();
		?>
		<div class="csdw-admin">
			<div class="csdw-admin__hero">
				<span class="csdw-admin__logo" aria-hidden="true"><?php echo csdw_admin_icon( 'coffee' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
				<div class="csdw-admin__hero-text">
					<h1 class="csdw-admin__title">
						<?php esc_html_e( 'Coffee & Snack Donations', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>
					</h1>
					<p class="csdw-admin__subtitle">
						<?php
						printf(
							/* translators: %s: shortcode. */
							esc_html__( 'Add the form with the "Donation form" block, the Elementor widget or the %s shortcode.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
							'<code>[coffee_snack_donation]</code>'
						);
						?>
					</p>
				</div>
				<div class="csdw-admin__actions">
					<?php if ( ! $is_pro ) : ?>
						<a class="csdw-admin__pill csdw-admin__pill--pro" href="<?php echo esc_url( CSDW_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo csdw_admin_icon( 'crown' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php esc_html_e( 'Get Pro', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></a>
					<?php endif; ?>
					<a class="csdw-admin__pill" href="<?php echo esc_url( CSDW_SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo csdw_admin_icon( 'coffee' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php esc_html_e( 'Support us', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></a>
					<span class="csdw-admin__version">v<?php echo esc_html( CSDW_VERSION ); ?></span>
				</div>
			</div>
			<div class="csdw-admin__nav" role="navigation" aria-label="<?php esc_attr_e( 'Donation settings sections', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>"></div>
			<div class="csdw-admin__layout">
				<div class="csdw-admin__main">
					<?php woocommerce_admin_fields( self::get_settings() ); ?>
				</div>
				<aside class="csdw-admin__preview" aria-label="<?php esc_attr_e( 'Live preview', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>">
					<div class="csdw-admin__preview-card">
						<div class="csdw-admin__preview-head">
							<span class="csdw-admin__dot"></span><span class="csdw-admin__dot"></span><span class="csdw-admin__dot"></span>
							<span class="csdw-admin__preview-label"><?php esc_html_e( 'Live preview', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></span>
						</div>
						<div class="csdw-admin__preview-body">
							<?php echo self::preview_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the form template. ?>
						</div>
					</div>
					<p class="csdw-admin__preview-note"><?php esc_html_e( 'Updates as you edit. Changes apply to your site after you save.', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></p>
				</aside>
			</div>
		</div>
		<?php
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
