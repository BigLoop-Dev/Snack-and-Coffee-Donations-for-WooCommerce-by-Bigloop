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
	 * Saved tiers, sorted by amount.
	 *
	 * @return array<int,array{up_to:float,art:string,caption:string}>
	 */
	public static function tiers() {
		$saved = get_option( 'csdwp_tiers', null );
		$tiers = is_array( $saved ) ? $saved : self::defaults()['tiers'];
		$valid = CSDWP_Illustrations::options();
		$clean = array();

		foreach ( $tiers as $tier ) {
			$up_to = isset( $tier['up_to'] ) ? (float) $tier['up_to'] : 0;
			$art   = isset( $tier['art'] ) ? (string) $tier['art'] : '';
			if ( $up_to <= 0 || ! isset( $valid[ $art ] ) ) {
				continue;
			}
			$clean[] = array(
				'up_to'   => $up_to,
				'art'     => $art,
				'caption' => isset( $tier['caption'] ) ? (string) $tier['caption'] : '',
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
		$valid    = CSDWP_Illustrations::options();
		return array(
			'art'     => isset( $valid[ $art ] ) ? $art : $defaults['art'],
			'caption' => (string) get_option( 'csdwp_top_caption', $defaults['caption'] ),
		);
	}

	/**
	 * The tier for an amount.
	 *
	 * @param float $amount Amount.
	 * @return array{art:string,caption:string}
	 */
	public static function for_amount( $amount ) {
		foreach ( self::tiers() as $tier ) {
			if ( $amount <= $tier['up_to'] ) {
				return $tier;
			}
		}
		return self::top();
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
		$keys    = array_unique( array_merge( wp_list_pluck( $tiers, 'art' ), array( $top['art'] ) ) );

		$arts = '';
		foreach ( $keys as $key ) {
			$svg = CSDWP_Illustrations::svg( $key );
			if ( $key === $current['art'] ) {
				$svg = preg_replace( '/class="csdwp-art /', 'class="csdwp-art is-active ', $svg, 1 );
			}
			$arts .= $svg;
		}

		$data = array(
			'tiers' => array_map(
				static fn( $t ) => array(
					'upTo'    => $t['up_to'],
					'art'     => $t['art'],
					'caption' => $t['caption'],
				),
				$tiers
			),
			'top'   => $top,
		);

		return '<span class="csdwp-tiers" data-tiers="' . esc_attr( wp_json_encode( $data ) ) . '">'
			. '<span class="csdwp-tiers__art">' . $arts . '</span>'
			. '<span class="csdwp-caption" aria-live="polite">' . esc_html( $current['caption'] ) . '</span>'
			. '</span>';
	}
}
