<?php
/**
 * Connects the Pro illustrations to the free plugin's form, thank-you page, email and settings.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro integration.
 */
class CSDWP_Pro {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );

		add_filter( 'csdw_form_choices', array( __CLASS__, 'icon_choices' ) );
		add_filter( 'csdw_form_icon_html', array( __CLASS__, 'form_icon' ), 10, 3 );
		add_filter( 'csdw_thankyou_icon_html', array( __CLASS__, 'thankyou_icon' ), 10, 2 );
		add_filter( 'csdw_email_icon', array( __CLASS__, 'email_icon' ), 10, 2 );
		add_filter( 'csdw_allowed_illustration_html', array( __CLASS__, 'allowed_html' ) );

		add_filter( 'csdw_settings', array( __CLASS__, 'settings' ) );
		add_action( 'woocommerce_admin_field_csdwp_tiers', array( __CLASS__, 'render_tiers_field' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_csdwp_tiers', array( __CLASS__, 'sanitize_tiers' ), 10, 3 );
		add_action( 'woocommerce_admin_field_csdwp_image', array( __CLASS__, 'render_image_field' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_csdwp_top_image', 'absint' );

		// Make sure the stylesheet exists when the form is built in the block editor or Elementor preview.
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register front-end assets.
	 */
	public static function register_assets() {
		wp_register_style( 'csdwp-illustrations', CSDWP_URL . 'assets/css/illustrations.css', array(), CSDWP_VERSION );
		wp_register_script(
			'csdwp-form',
			CSDWP_URL . 'assets/js/pro-form.js',
			array(),
			CSDWP_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Block editor preview styles.
	 */
	public static function editor_assets() {
		wp_enqueue_style( 'csdwp-illustrations', CSDWP_URL . 'assets/css/illustrations.css', array(), CSDWP_VERSION );
	}

	/**
	 * Settings page script for the tiers table.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function admin_assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page check only.
		if ( 'woocommerce_page_wc-settings' === $hook && isset( $_GET['tab'] ) && 'csdw_donations' === $_GET['tab'] ) {
			wp_enqueue_media();
			wp_enqueue_script( 'csdwp-admin-tiers', CSDWP_URL . 'assets/js/admin-tiers.js', array( 'media-editor' ), CSDWP_VERSION, true );
			wp_localize_script(
				'csdwp-admin-tiers',
				'csdwpAdmin',
				array(
					'title'  => __( 'Choose an image or GIF', 'coffee-snack-donations-pro' ),
					'button' => __( 'Use this image', 'coffee-snack-donations-pro' ),
				)
			);
		}
	}

	/**
	 * Load the illustration styles (and the swapping script when needed).
	 *
	 * @param bool $with_script Also load the form script.
	 */
	private static function enqueue( $with_script = false ) {
		if ( ! wp_style_is( 'csdwp-illustrations', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'csdwp-illustrations' );
		if ( $with_script ) {
			wp_enqueue_script( 'csdwp-form' );
		}
	}

	/**
	 * Add the Pro illustrations to the form's icon choices.
	 *
	 * @param array $choices Choices.
	 * @return array
	 */
	public static function icon_choices( $choices ) {
		$icons = array( 'tiers' => __( 'Changes with the amount', 'coffee-snack-donations-pro' ) );
		foreach ( CSDWP_Illustrations::options() as $key => $label ) {
			$icons[ $key ] = $label;
		}
		$choices['icon'] = $icons + $choices['icon'];
		return $choices;
	}

	/**
	 * Form header illustration.
	 *
	 * @param string $html     Default HTML.
	 * @param string $key      Icon key.
	 * @param array  $settings Form settings.
	 * @return string
	 */
	public static function form_icon( $html, $key, $settings ) {
		if ( 'tiers' === $key ) {
			self::enqueue( true );
			$amounts = array_values( array_filter( array_map( 'csdw_parse_amount', explode( ',', (string) $settings['amounts'] ) ) ) );
			sort( $amounts, SORT_NUMERIC );
			$initial = csdw_parse_amount( $settings['default_amount'] );
			if ( ! in_array( $initial, $amounts, false ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- float comparison.
				$initial = $amounts ? $amounts[0] : 0;
			}
			return CSDWP_Tiers::markup( $initial );
		}

		if ( isset( CSDWP_Illustrations::options()[ $key ] ) ) {
			self::enqueue();
			return CSDWP_Illustrations::svg( $key );
		}

		return $html;
	}

	/**
	 * Thank-you illustration, picked by the donation amount when tiers are on.
	 *
	 * @param string   $html  Default HTML.
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function thankyou_icon( $html, $order ) {
		$key = (string) csdw_get_option( 'csdw_icon' );

		if ( 'tiers' === $key ) {
			self::enqueue();
			$tier = CSDWP_Tiers::for_amount( (float) $order->get_total() );
			$svg  = CSDWP_Tiers::art_html( $tier );
			if ( '' !== $tier['caption'] ) {
				$svg .= '<span class="csdwp-caption">' . esc_html( $tier['caption'] ) . '</span>';
			}
			return '<span class="csdwp-tiers">' . $svg . '</span>';
		}

		if ( isset( CSDWP_Illustrations::options()[ $key ] ) ) {
			self::enqueue();
			return CSDWP_Illustrations::svg( $key );
		}

		return $html;
	}

	/**
	 * Email emoji, matched to the tier (email clients can't play the animations).
	 *
	 * @param string        $icon  Emoji.
	 * @param WC_Order|null $order Order.
	 * @return string
	 */
	public static function email_icon( $icon, $order ) {
		$key = (string) csdw_get_option( 'csdw_icon' );
		if ( 'tiers' === $key && $order instanceof WC_Order ) {
			$tier = CSDWP_Tiers::for_amount( (float) $order->get_total() );
			return 'image' === $tier['art'] ? '🎉' : CSDWP_Illustrations::emoji( $tier['art'] );
		}
		if ( isset( CSDWP_Illustrations::options()[ $key ] ) ) {
			return CSDWP_Illustrations::emoji( $key );
		}
		return $icon;
	}

	/**
	 * Allow the tiers wrapper's data attributes through wp_kses().
	 *
	 * @param array $allowed Allowed HTML.
	 * @return array
	 */
	public static function allowed_html( $allowed ) {
		$allowed['span']['data-tiers'] = true;
		$allowed['span']['aria-live']  = true;
		$allowed['img']                = array(
			'src'      => true,
			'alt'      => true,
			'loading'  => true,
			'decoding' => true,
			'class'    => true,
		);
		return $allowed;
	}

	/**
	 * Add the Pro settings section.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public static function settings( $settings ) {
		$defaults = CSDWP_Tiers::defaults();

		$pro = array(
			array(
				'title' => __( 'Illustrations (Pro)', 'coffee-snack-donations-pro' ),
				'type'  => 'title',
				'desc'  => __( 'Set "Icon" in Form design to "Changes with the amount" to show a different animated illustration for each amount range. Donations above your highest range show the top illustration. Pick "Your own image" to upload a GIF, PNG or JPG instead.', 'coffee-snack-donations-pro' ),
				'id'    => 'csdwp_section',
			),
			array(
				'title' => __( 'Amount ranges', 'coffee-snack-donations-pro' ),
				'id'    => 'csdwp_tiers',
				'type'  => 'csdwp_tiers',
			),
			array(
				'title'   => __( 'Above the highest range', 'coffee-snack-donations-pro' ),
				'id'      => 'csdwp_top_art',
				'type'    => 'select',
				'class'   => 'csdwp-art-select',
				'default' => $defaults['top']['art'],
				'options' => self::art_options(),
			),
			array(
				'title' => __( 'Image above the highest range', 'coffee-snack-donations-pro' ),
				'id'    => 'csdwp_top_image',
				'type'  => 'csdwp_image',
			),
			array(
				'title'   => __( 'Caption above the highest range', 'coffee-snack-donations-pro' ),
				'id'      => 'csdwp_top_caption',
				'type'    => 'text',
				'default' => $defaults['top']['caption'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'csdwp_section',
			),
		);

		// Place the Pro section right after "Form design".
		$out      = array();
		$inserted = false;
		foreach ( $settings as $field ) {
			$out[] = $field;
			if ( ! $inserted && isset( $field['type'], $field['id'] ) && 'sectionend' === $field['type'] && 'csdw_design_section' === $field['id'] ) {
				$out      = array_merge( $out, $pro );
				$inserted = true;
			}
		}
		return $inserted ? $out : array_merge( $settings, $pro );
	}

	/**
	 * Illustration choices for the settings, including an uploaded image.
	 *
	 * @return array<string,string>
	 */
	private static function art_options() {
		return CSDWP_Illustrations::options() + array( 'image' => __( 'Your own image (GIF, PNG, JPG)', 'coffee-snack-donations-pro' ) );
	}

	/**
	 * Media library picker: hidden ID field, preview and buttons.
	 *
	 * @param string $name      Field name.
	 * @param int    $image_id  Attachment ID.
	 * @param string $data_name Name used when rows are renumbered (empty for fixed fields).
	 * @return string
	 */
	private static function image_picker( $name, $image_id, $data_name = '' ) {
		$url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
		return '<span class="csdwp-image-picker" style="display:inline-flex;align-items:center;gap:6px;margin-left:6px;vertical-align:middle">'
			. '<input type="hidden" ' . ( $data_name ? 'data-name="' . esc_attr( $data_name ) . '" ' : '' ) . 'name="' . esc_attr( $name ) . '" value="' . esc_attr( $image_id ? $image_id : '' ) . '" />'
			. '<img class="csdwp-image-preview" src="' . esc_url( $url ? $url : '' ) . '" alt="" style="width:36px;height:36px;object-fit:contain;' . ( $url ? '' : 'display:none' ) . '" />'
			. '<button type="button" class="button csdwp-choose-image">' . esc_html__( 'Choose image', 'coffee-snack-donations-pro' ) . '</button>'
			. '<button type="button" class="button-link csdwp-clear-image"' . ( $url ? '' : ' style="display:none"' ) . '>' . esc_html__( 'Remove', 'coffee-snack-donations-pro' ) . '</button>'
			. '</span>';
	}

	/**
	 * Image field for the top illustration.
	 *
	 * @param array $field Field config.
	 */
	public static function render_image_field( $field ) {
		?>
		<tr valign="top" class="csdwp-top-image-row">
			<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
			<td class="forminp">
				<?php echo self::image_picker( $field['id'], absint( get_option( $field['id'], 0 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in image_picker(). ?>
				<p class="description"><?php esc_html_e( 'Used when "Above the highest range" is set to "Your own image".', 'coffee-snack-donations-pro' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * One table row of the tiers editor.
	 *
	 * @param int|string $index Row index.
	 * @param array      $tier  Tier.
	 * @return string
	 */
	private static function tier_row( $index, $tier ) {
		$options = '';
		foreach ( self::art_options() as $key => $label ) {
			$options .= '<option value="' . esc_attr( $key ) . '"' . selected( $tier['art'], $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$name = 'csdwp_tiers[' . $index . ']';
		return '<tr>'
			. '<td><input type="number" min="0" step="any" style="width:7em" data-name="up_to" name="' . esc_attr( $name . '[up_to]' ) . '" value="' . esc_attr( '' === $tier['up_to'] ? '' : wc_format_localized_decimal( $tier['up_to'] ) ) . '" /></td>'
			. '<td><select class="csdwp-art-select" data-name="art" name="' . esc_attr( $name . '[art]' ) . '">' . $options . '</select>'
			. self::image_picker( $name . '[image]', isset( $tier['image'] ) ? (int) $tier['image'] : 0, 'image' ) . '</td>'
			. '<td><input type="text" style="width:100%" data-name="caption" name="' . esc_attr( $name . '[caption]' ) . '" value="' . esc_attr( $tier['caption'] ) . '" /></td>'
			. '<td><button type="button" class="button-link csdwp-remove-tier" aria-label="' . esc_attr__( 'Remove range', 'coffee-snack-donations-pro' ) . '">&times;</button></td>'
			. '</tr>';
	}

	/**
	 * Render the tiers editor.
	 *
	 * @param array $field Field config.
	 */
	public static function render_tiers_field( $field ) {
		$rows = '';
		foreach ( CSDWP_Tiers::tiers() as $i => $tier ) {
			$rows .= self::tier_row( $i, $tier );
		}
		$template = self::tier_row(
			'__i__',
			array(
				'up_to'   => '',
				'art'     => 'coffee',
				'image'   => 0,
				'caption' => '',
			)
		);
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
			<td class="forminp">
				<table class="widefat striped csdwp-tiers-table" style="max-width:720px">
					<thead>
						<tr>
							<th>
								<?php
								/* translators: %s: currency symbol. */
								echo esc_html( sprintf( __( 'Up to (%s)', 'coffee-snack-donations-pro' ), html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) );
								?>
							</th>
							<th><?php esc_html_e( 'Illustration', 'coffee-snack-donations-pro' ); ?></th>
							<th><?php esc_html_e( 'Caption', 'coffee-snack-donations-pro' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'coffee-snack-donations-pro' ); ?></span></th>
						</tr>
					</thead>
					<tbody><?php echo $rows; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tier_row(). ?></tbody>
				</table>
				<p><button type="button" class="button csdwp-add-tier"><?php esc_html_e( 'Add range', 'coffee-snack-donations-pro' ); ?></button></p>
				<p class="description"><?php esc_html_e( 'Each range starts just above the previous one. Example: up to 10 = coffee, up to 15 = bagel, up to 25 = burger, up to 50 = pizza.', 'coffee-snack-donations-pro' ); ?></p>
				<script type="text/html" id="csdwp-tier-template"><?php echo $template; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in tier_row(). ?></script>
			</td>
		</tr>
		<?php
	}

	/**
	 * Clean the submitted tiers.
	 *
	 * @param mixed $value     Sanitized value.
	 * @param array $option    Field config.
	 * @param mixed $raw_value Raw posted value.
	 * @return array
	 */
	public static function sanitize_tiers( $value, $option, $raw_value ) {
		$clean = array();
		foreach ( (array) $raw_value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$up_to = isset( $row['up_to'] ) ? (float) wc_format_decimal( wp_unslash( $row['up_to'] ) ) : 0;
			$art   = isset( $row['art'] ) ? sanitize_key( wp_unslash( $row['art'] ) ) : '';
			$image = isset( $row['image'] ) ? absint( $row['image'] ) : 0;
			if ( $up_to <= 0 || ! CSDWP_Tiers::is_valid_art( $art, $image ) ) {
				continue;
			}
			$clean[] = array(
				'up_to'   => $up_to,
				'art'     => $art,
				'image'   => 'image' === $art ? $image : 0,
				'caption' => isset( $row['caption'] ) ? sanitize_text_field( wp_unslash( $row['caption'] ) ) : '',
			);
		}
		usort( $clean, static fn( $a, $b ) => $a['up_to'] <=> $b['up_to'] );
		return $clean;
	}
}
