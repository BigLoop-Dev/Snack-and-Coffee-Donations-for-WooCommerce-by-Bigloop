<?php
/**
 * Amount tiers: which illustration shows for which donation amount.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tier settings and lookups.
 */
class CSDWP_Tiers {

	/**
	 * Default tiers.
	 *
	 * @return array{tiers:array,top:array}
	 */
	public static function defaults() {
		return array(
			'tiers' => array(
				array(
					'up_to'   => 10,
					'art'     => 'coffee',
					'caption' => __( 'That\'s a coffee!', 'coffee-snack-donations-pro' ),
				),
				array(
					'up_to'   => 15,
					'art'     => 'bagel',
					'caption' => __( 'That\'s a bagel!', 'coffee-snack-donations-pro' ),
				),
				array(
					'up_to'   => 25,
					'art'     => 'burger',
					'caption' => __( 'That\'s a burger!', 'coffee-snack-donations-pro' ),
				),
				array(
					'up_to'   => 50,
					'art'     => 'pizza',
					'caption' => __( 'That\'s a whole pizza!', 'coffee-snack-donations-pro' ),
				),
			),
			'top'   => array(
				'art'     => 'car',
				'caption' => __( 'Whoa, that\'s a sports car!', 'coffee-snack-donations-pro' ),
			),
		);
	}

	/**
	 * Show default captions saved in English in the site language.
	 *
	 * @param string $caption Saved caption.
	 * @return string
	 */
	public static function localize( $caption ) {
		$english = array(
			'That\'s a coffee!'           => __( 'That\'s a coffee!', 'coffee-snack-donations-pro' ),
			'That\'s a bagel!'            => __( 'That\'s a bagel!', 'coffee-snack-donations-pro' ),
			'That\'s a burger!'           => __( 'That\'s a burger!', 'coffee-snack-donations-pro' ),
			'That\'s a whole pizza!'      => __( 'That\'s a whole pizza!', 'coffee-snack-donations-pro' ),
			'Whoa, that\'s a sports car!' => __( 'Whoa, that\'s a sports car!', 'coffee-snack-donations-pro' ),
		);
		return isset( $english[ $caption ] ) ? $english[ $caption ] : $caption;
	}

	/**
	 * Saved tiers, sorted by amount.
	 *
	 * @return array<int,array{up_to:float,art:string,caption:string}>
	 */
	public static function tiers() {
		$saved = get_option( 'csdwp_tiers', null );
		$tiers = is_array( $saved ) ? $saved : self::defaults()['tiers'];
		$clean = array();

		foreach ( $tiers as $tier ) {
			$up_to = isset( $tier['up_to'] ) ? (float) $tier['up_to'] : 0;
			$art   = isset( $tier['art'] ) ? (string) $tier['art'] : '';
			$image = isset( $tier['image'] ) ? absint( $tier['image'] ) : 0;
			if ( $up_to <= 0 || ! self::is_valid_art( $art, $image ) ) {
				continue;
			}
			$clean[] = array(
				'up_to'   => $up_to,
				'art'     => $art,
				'image'   => $image,
				'caption' => isset( $tier['caption'] ) ? self::localize( (string) $tier['caption'] ) : '',
			);
		}

		usort( $clean, static fn( $a, $b ) => $a['up_to'] <=> $b['up_to'] );

		return $clean;
	}

	/**
	 * Illustration for amounts above the highest tier.
	 *
	 * @return array{art:string,caption:string}
	 */
	public static function top() {
		$defaults = self::defaults()['top'];
		$art      = (string) get_option( 'csdwp_top_art', $defaults['art'] );
		$image    = absint( get_option( 'csdwp_top_image', 0 ) );
		$valid    = self::is_valid_art( $art, $image );
		return array(
			'art'     => $valid ? $art : $defaults['art'],
			'image'   => $valid ? $image : 0,
			'caption' => self::localize( (string) get_option( 'csdwp_top_caption', $defaults['caption'] ) ),
		);
	}

	/**
	 * Whether an illustration choice can be shown.
	 *
	 * @param string $art   Illustration key, or "image" for an uploaded image.
	 * @param int    $image Attachment ID when $art is "image".
	 * @return bool
	 */
	public static function is_valid_art( $art, $image ) {
		if ( 'image' === $art ) {
			return $image > 0 && wp_attachment_is_image( $image );
		}
		return isset( CSDWP_Illustrations::options()[ $art ] );
	}

	/**
	 * Markup for one tier's illustration: an animated drawing or the uploaded image.
	 *
	 * @param array  $tier   Tier.
	 * @param string $key    Key the form script uses to switch tiers.
	 * @param bool   $active Whether it's visible initially.
	 * @return string
	 */
	public static function art_html( $tier, $key = '', $active = false ) {
		if ( 'image' === $tier['art'] ) {
			$html = CSDWP_Illustrations::image( (int) $tier['image'] );
		} else {
			$html = CSDWP_Illustrations::svg( $tier['art'] );
		}
		if ( '' === $html ) {
			return '';
		}
		if ( '' !== $key ) {
			$html = preg_replace( '/data-key="[^"]*"/', 'data-key="' . esc_attr( $key ) . '"', $html, 1 );
		}
		if ( $active ) {
			$html = preg_replace( '/class="csdwp-art /', 'class="csdwp-art is-active ', $html, 1 );
		}
		return $html;
	}

	/**
	 * The tier for an amount.
	 *
	 * @param float $amount Amount.
	 * @return array{art:string,caption:string}
	 */
	public static function for_amount( $amount ) {
		foreach ( self::tiers() as $i => $tier ) {
			if ( $amount <= $tier['up_to'] ) {
				$tier['key'] = 't' . $i;
				return $tier;
			}
		}
		$top        = self::top();
		$top['key'] = 'top';
		return $top;
	}

	/**
	 * Markup with every tier's illustration; JavaScript shows the one matching the amount.
	 *
	 * @param float $initial_amount Amount selected when the page loads.
	 * @return string
	 */
	public static function markup( $initial_amount ) {
		$tiers   = self::tiers();
		$top     = self::top();
		$current = self::for_amount( $initial_amount );

		$arts = '';
		$list = array();
		foreach ( $tiers as $i => $tier ) {
			$arts  .= self::art_html( $tier, 't' . $i, 't' . $i === $current['key'] );
			$list[] = array(
				'upTo'    => $tier['up_to'],
				'key'     => 't' . $i,
				'caption' => $tier['caption'],
			);
		}
		$arts .= self::art_html( $top, 'top', 'top' === $current['key'] );

		$data = array(
			'tiers' => $list,
			'top'   => array(
				'key'     => 'top',
				'caption' => $top['caption'],
			),
		);

		return '<span class="csdwp-tiers" data-tiers="' . esc_attr( wp_json_encode( $data ) ) . '">'
			. '<span class="csdwp-tiers__art">' . $arts . '</span>'
			. '<span class="csdwp-caption" aria-live="polite">' . esc_html( $current['caption'] ) . '</span>'
			. '</span>';
	}
}
