<?php
/**
 * Pictures of what the separate Pro add-on looks like, drawn with sample data.
 *
 * These are static markup only: there is no Pro code, form control or stored setting behind them.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro previews in the settings.
 */
class CSDW_Pro_Preview {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'woocommerce_admin_field_csdw_pro_preview', array( __CLASS__, 'render' ) );
	}

	/**
	 * Settings sections with the previews.
	 *
	 * @return array
	 */
	public static function sections() {
		$sections = array(
			'analytics' => array(
				__( 'Donation analytics', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				__( 'See how many people add a donation to the cart, how far they get and how much they give.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			),
			'followups' => array(
				__( 'Follow-up emails', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				__( 'Remind people who typed their email at checkout but didn\'t finish their donation.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			),
		);
		$fields   = array();
		foreach ( $sections as $key => $texts ) {
			$id       = 'csdw_pro_' . $key . '_section';
			$fields[] = array(
				'title' => $texts[0],
				'type'  => 'title',
				'desc'  => $texts[1],
				'id'    => $id,
			);
			// No ID, so WooCommerce has nothing to save.
			$fields[] = array(
				'type'    => 'csdw_pro_preview',
				'preview' => $key,
			);
			$fields[] = array(
				'type' => 'sectionend',
				'id'   => $id,
			);
		}
		return $fields;
	}

	/**
	 * Output a preview.
	 *
	 * @param array $field Field config.
	 */
	public static function render( $field ) {
		?>
		<tr class="csdw-pro-preview">
			<td>
				<div class="csdw-pro-preview__bar">
					<span><?php echo csdw_admin_icon( 'crown' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php esc_html_e( 'Preview of the separate Pro add-on, with sample data. It is not part of the free plugin.', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></span>
					<a class="csdw-pro-badge" href="<?php echo esc_url( CSDW_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get Pro', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></a>
				</div>
				<div class="csdw-mock" aria-hidden="true">
					<?php
					if ( 'analytics' === $field['preview'] ) {
						self::analytics();
					} else {
						self::followups();
					}
					?>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Sample analytics.
	 */
	private static function analytics() {
		$tiles = array(
			array( __( 'People who added a donation', 'bigloop-coffee-snack-donations-for-woocommerce' ), number_format_i18n( 91 ) ),
			array( __( 'People who donated', 'bigloop-coffee-snack-donations-for-woocommerce' ), number_format_i18n( 45 ) ),
			array( __( 'Donated', 'bigloop-coffee-snack-donations-for-woocommerce' ), wp_strip_all_tags( wc_price( 498 ) ) ),
			array( __( 'Won back by follow-ups', 'bigloop-coffee-snack-donations-for-woocommerce' ), wp_strip_all_tags( wc_price( 61 ) ) ),
		);
		echo '<div class="csdw-mock__tiles">';
		foreach ( $tiles as $tile ) {
			echo '<div class="csdw-mock__card"><span>' . esc_html( $tile[0] ) . '</span><strong>' . esc_html( html_entity_decode( $tile[1], ENT_QUOTES, 'UTF-8' ) ) . '</strong></div>';
		}
		echo '</div>';

		$steps = array(
			array( __( 'Added to cart', 'bigloop-coffee-snack-donations-for-woocommerce' ), 91 ),
			array( __( 'Opened checkout', 'bigloop-coffee-snack-donations-for-woocommerce' ), 85 ),
			array( __( 'Entered email', 'bigloop-coffee-snack-donations-for-woocommerce' ), 67 ),
			array( __( 'Donated', 'bigloop-coffee-snack-donations-for-woocommerce' ), 45 ),
		);
		echo '<div class="csdw-mock__card"><strong>' . esc_html__( 'Where people stop', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</strong>';
		foreach ( $steps as $step ) {
			echo '<div class="csdw-mock__step"><span>' . esc_html( $step[0] ) . '</span><span class="csdw-mock__track"><i style="width:' . esc_attr( round( 100 * $step[1] / 91 ) ) . '%"></i></span><b>' . esc_html( number_format_i18n( $step[1] ) ) . '</b></div>';
		}
		echo '</div>';

		// Finished and unfinished donations per day.
		$days = array( array( 1, 2 ), array( 2, 4 ), array( 4, 2 ), array( 1, 3 ), array( 4, 3 ), array( 2, 1 ), array( 3, 4 ), array( 5, 2 ), array( 3, 2 ), array( 2, 5 ), array( 4, 4 ), array( 3, 1 ), array( 5, 4 ), array( 6, 3 ) );
		echo '<div class="csdw-mock__card"><strong>' . esc_html__( 'Donations added to the cart', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</strong>'
			. '<div class="csdw-mock__legend"><span class="is-done">' . esc_html__( 'Donated', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</span><span class="is-left">' . esc_html__( 'Not finished', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</span></div><div class="csdw-mock__chart">';
		foreach ( $days as $day ) {
			echo '<div><i class="is-left" style="height:' . esc_attr( 10 * $day[1] ) . '%"></i><i class="is-done" style="height:' . esc_attr( 10 * $day[0] ) . '%"></i></div>';
		}
		echo '</div></div>';
	}

	/**
	 * Sample follow-up settings and email.
	 */
	private static function followups() {
		$rows = array(
			array( __( 'First email after (hours)', 'bigloop-coffee-snack-donations-for-woocommerce' ), '1' ),
			array( __( 'Second email after (hours)', 'bigloop-coffee-snack-donations-for-woocommerce' ), '24' ),
			array( __( 'Button text', 'bigloop-coffee-snack-donations-for-woocommerce' ), __( 'Finish my donation', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
		);
		echo '<div class="csdw-mock__cols"><div class="csdw-mock__card"><div class="csdw-mock__toggle"><i></i>' . esc_html__( 'Send reminders for unfinished donations', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</div>';
		foreach ( $rows as $row ) {
			echo '<div class="csdw-mock__field"><span>' . esc_html( $row[0] ) . '</span><b>' . esc_html( $row[1] ) . '</b></div>';
		}
		$amount = html_entity_decode( wp_strip_all_tags( wc_price( 10 ) ), ENT_QUOTES, 'UTF-8' );
		echo '</div><div class="csdw-mock__card csdw-mock__email">'
			. csdw_icon_svg( 'coffee' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			. '<strong>' . esc_html( str_replace( '{amount}', $amount, __( 'Your {amount} donation is waiting', 'bigloop-coffee-snack-donations-for-woocommerce' ) ) ) . '</strong>'
			. '<span>' . esc_html__( 'You were about to send a donation but didn\'t finish. If you\'d still like to, it\'s ready for you and only takes a minute.', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</span>'
			. '<em>' . esc_html( $amount ) . '</em><span class="csdw-mock__button">' . esc_html__( 'Finish my donation', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</span></div></div>';
	}
}
