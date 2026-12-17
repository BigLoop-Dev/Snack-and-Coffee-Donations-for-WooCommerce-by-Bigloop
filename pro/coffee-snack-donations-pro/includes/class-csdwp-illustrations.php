<?php
/**
 * Animated SVG illustrations.
 *
 * Every illustration is a self-contained inline SVG animated with CSS
 * (assets/css/illustrations.css), so it works in any theme without JavaScript.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Illustration library.
 */
class CSDWP_Illustrations {

	/**
	 * Available illustrations: key => label and email emoji.
	 *
	 * @return array<string,array{label:string,emoji:string}>
	 */
	public static function all() {
		$items = array(
			'coffee' => array(
				'label' => __( 'Steaming coffee', 'coffee-snack-donations-pro' ),
				'emoji' => '☕',
			),
			'bagel'  => array(
				'label' => __( 'Bagel being bitten', 'coffee-snack-donations-pro' ),
				'emoji' => '🥯',
			),
			'donut'  => array(
				'label' => __( 'Donut', 'coffee-snack-donations-pro' ),
				'emoji' => '🍩',
			),
			'burger' => array(
				'label' => __( 'Burger', 'coffee-snack-donations-pro' ),
				'emoji' => '🍔',
			),
			'pizza'  => array(
				'label' => __( 'Pizza', 'coffee-snack-donations-pro' ),
				'emoji' => '🍕',
			),
			'car'    => array(
				'label' => __( 'Red sports car', 'coffee-snack-donations-pro' ),
				'emoji' => '🏎️',
			),
		);

		/**
		 * Filter the illustration list. Add your own by also filtering csdwp_illustration_svg.
		 *
		 * @param array $items key => array( label, emoji ).
		 */
		return apply_filters( 'csdwp_illustrations', $items );
	}

	/**
	 * Labels only, for select fields.
	 *
	 * @return array<string,string>
	 */
	public static function options() {
		return wp_list_pluck( self::all(), 'label' );
	}

	/**
	 * Email-safe emoji for an illustration.
	 *
	 * @param string $key Illustration key.
	 * @return string
	 */
	public static function emoji( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ]['emoji'] : '☕';
	}

	/**
	 * Markup for an uploaded image (GIF, PNG, JPG, WebP or SVG from the media library).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	public static function image( $attachment_id ) {
		$url = wp_get_attachment_image_url( $attachment_id, 'medium' );
		if ( ! $url ) {
			return '';
		}
		// Animated GIFs lose their animation when resized, so always use the original.
		if ( 'image/gif' === get_post_mime_type( $attachment_id ) ) {
			$url = wp_get_attachment_url( $attachment_id );
		}
		return '<span class="csdwp-art csdwp-art--image" data-key="image">'
			. '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async" />'
			. '</span>';
	}

	/**
	 * SVG markup for an illustration.
	 *
	 * @param string $key Illustration key.
	 * @return string
	 */
	public static function svg( $key ) {
		$uid = wp_unique_id( 'csdwp-' );

		switch ( $key ) {
			case 'coffee':
				$svg = self::coffee();
				break;
			case 'bagel':
				$svg = self::bagel( $uid );
				break;
			case 'donut':
				$svg = self::donut();
				break;
			case 'burger':
				$svg = self::burger();
				break;
			case 'pizza':
				$svg = self::pizza();
				break;
			case 'car':
				$svg = self::car( $uid );
				break;
			default:
				$svg = '';
		}

		/**
		 * Filter an illustration's SVG markup.
		 *
		 * @param string $svg SVG markup.
		 * @param string $key Illustration key.
		 * @param string $uid Unique id prefix for masks and gradients.
		 */
		$svg = (string) apply_filters( 'csdwp_illustration_svg', $svg, $key, $uid );

		if ( '' === $svg ) {
			return '';
		}

		return '<span class="csdwp-art csdwp-art--' . esc_attr( $key ) . '" data-key="' . esc_attr( $key ) . '">' . $svg . '</span>';
	}

	/**
	 * Cup of coffee with rising steam.
	 *
	 * @return string
	 */
	private static function coffee() {
		return '<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
			. '<g class="csdwp-steam" fill="none" stroke="#c9b8a8" stroke-width="4" stroke-linecap="round">'
			. '<path class="csdwp-steam__1" d="M44 46c-6-7 6-11 0-18s6-11 0-18"/>'
			. '<path class="csdwp-steam__2" d="M60 46c-6-7 6-11 0-18s6-11 0-18"/>'
			. '<path class="csdwp-steam__3" d="M76 46c-6-7 6-11 0-18s6-11 0-18"/>'
			. '</g>'
			. '<ellipse cx="60" cy="104" rx="44" ry="7" fill="#e8ddd3"/>'
			. '<path d="M86 62h6a12 12 0 0 1 0 24h-8" fill="none" stroke="#f4f0ec" stroke-width="7"/>'
			. '<path d="M86 62h6a12 12 0 0 1 0 24h-8" fill="none" stroke="#d9cfc6" stroke-width="2"/>'
			. '<path d="M28 54h60v22a26 26 0 0 1-26 26h-8a26 26 0 0 1-26-26z" fill="#f4f0ec" stroke="#d9cfc6" stroke-width="2"/>'
			. '<ellipse cx="58" cy="55" rx="29" ry="6" fill="#6f4e37"/>'
			. '<ellipse class="csdwp-crema" cx="54" cy="54" rx="10" ry="2.2" fill="#a47551"/>'
			. '</svg>';
	}

	/**
	 * Bagel with bites appearing one after another (an invisible mouth).
	 *
	 * @param string $uid Unique id prefix.
	 * @return string
	 */
	private static function bagel( $uid ) {
		$mask = $uid . '-bites';
		return '<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
			. '<defs><mask id="' . esc_attr( $mask ) . '" maskUnits="userSpaceOnUse">'
			. '<rect x="0" y="0" width="120" height="120" fill="#fff"/>'
			. '<circle cx="60" cy="62" r="11" fill="#000"/>'
			. '<g class="csdwp-bites" fill="#000">'
			. '<circle class="csdwp-bite csdwp-bite--1" cx="100" cy="44" r="12"/>'
			. '<circle class="csdwp-bite csdwp-bite--1" cx="104" cy="60" r="10"/>'
			. '<circle class="csdwp-bite csdwp-bite--2" cx="102" cy="78" r="12"/>'
			. '<circle class="csdwp-bite csdwp-bite--2" cx="92" cy="92" r="10"/>'
			. '<circle class="csdwp-bite csdwp-bite--3" cx="80" cy="102" r="12"/>'
			. '<circle class="csdwp-bite csdwp-bite--3" cx="64" cy="106" r="10"/>'
			. '</g></mask></defs>'
			. '<g mask="url(#' . esc_attr( $mask ) . ')">'
			. '<ellipse cx="60" cy="66" rx="42" ry="38" fill="#b9783f"/>'
			. '<ellipse cx="60" cy="62" rx="42" ry="38" fill="#d99a55"/>'
			. '<ellipse cx="60" cy="58" rx="34" ry="28" fill="#e7b073" opacity="0.6"/>'
			. '<g fill="#fff6e6">'
			. '<ellipse cx="40" cy="40" rx="3" ry="1.6" transform="rotate(-30 40 40)"/>'
			. '<ellipse cx="58" cy="32" rx="3" ry="1.6"/>'
			. '<ellipse cx="78" cy="38" rx="3" ry="1.6" transform="rotate(30 78 38)"/>'
			. '<ellipse cx="34" cy="62" rx="3" ry="1.6" transform="rotate(80 34 62)"/>'
			. '<ellipse cx="46" cy="84" rx="3" ry="1.6" transform="rotate(-40 46 84)"/>'
			. '<ellipse cx="70" cy="86" rx="3" ry="1.6" transform="rotate(20 70 86)"/>'
			. '<ellipse cx="86" cy="62" rx="3" ry="1.6" transform="rotate(70 86 62)"/>'
			. '</g></g>'
			. '<g class="csdwp-crumbs" fill="#d99a55">'
			. '<circle class="csdwp-crumb csdwp-crumb--1" cx="104" cy="56" r="2.2"/>'
			. '<circle class="csdwp-crumb csdwp-crumb--2" cx="98" cy="86" r="2"/>'
			. '<circle class="csdwp-crumb csdwp-crumb--3" cx="74" cy="104" r="2.2"/>'
			. '</g>'
			. '</svg>';
	}

	/**
	 * Donut with frosting and twinkling sprinkles.
	 *
	 * @return string
	 */
	private static function donut() {
		return '<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
			. '<ellipse class="csdwp-shadow" cx="60" cy="108" rx="34" ry="5" fill="#000" opacity="0.08"/>'
			. '<g class="csdwp-bob">'
			. '<path d="M60 18a42 40 0 1 0 0.01 0zM60 48a13 12 0 1 1-0.01 0z" fill="#d9a066" fill-rule="evenodd"/>'
			. '<path d="M60 22c-21 0-38 15-38 34 0 5 4 6 7 3s6-1 8 2 7 3 9 0 6-3 9 0 7 3 10 0 6-3 9-1 7 2 9-1 5-2 7 1 4-1 4-4c0-19-17-34-38-34zM60 48a13 12 0 1 0 0.01 0z" fill="#ff7eb6" fill-rule="evenodd"/>'
			. '<g stroke-width="3.2" stroke-linecap="round">'
			. '<line class="csdwp-sprinkle" x1="36" y1="40" x2="41" y2="36" stroke="#ffd166"/>'
			. '<line class="csdwp-sprinkle" x1="50" y1="30" x2="56" y2="31" stroke="#06d6a0"/>'
			. '<line class="csdwp-sprinkle" x1="70" y1="30" x2="74" y2="35" stroke="#118ab2"/>'
			. '<line class="csdwp-sprinkle" x1="84" y1="42" x2="86" y2="48" stroke="#fff"/>'
			. '<line class="csdwp-sprinkle" x1="32" y1="56" x2="34" y2="62" stroke="#118ab2"/>'
			. '<line class="csdwp-sprinkle" x1="82" y1="60" x2="87" y2="57" stroke="#ffd166"/>'
			. '<line class="csdwp-sprinkle" x1="44" y1="70" x2="49" y2="72" stroke="#fff"/>'
			. '<line class="csdwp-sprinkle" x1="70" y1="70" x2="74" y2="67" stroke="#06d6a0"/>'
			. '</g></g>'
			. '</svg>';
	}

	/**
	 * Burger whose layers bounce into place.
	 *
	 * @return string
	 */
	private static function burger() {
		return '<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
			. '<ellipse cx="60" cy="108" rx="40" ry="5" fill="#000" opacity="0.08"/>'
			. '<path class="csdwp-layer csdwp-layer--1" d="M22 88h76a4 4 0 0 1 0 8c0 6-8 10-14 10H36c-6 0-14-4-14-10a4 4 0 0 1 0-8z" fill="#e0a458"/>'
			. '<rect class="csdwp-layer csdwp-layer--2" x="20" y="74" width="80" height="14" rx="7" fill="#6b3e26"/>'
			. '<path class="csdwp-layer csdwp-layer--3" d="M20 72h80l-10 10-8-6-10 8-8-7-8 7-10-8-8 6-10-6z" fill="#ffc93c"/>'
			. '<path class="csdwp-layer csdwp-layer--4" d="M18 66c6-4 10 4 16 0s10 4 16 0 10 4 16 0 10 4 16 0 10 4 16 0v6H18z" fill="#6ab04c"/>'
			. '<g class="csdwp-layer csdwp-layer--5">'
			. '<path d="M20 64c0-22 18-40 40-40s40 18 40 40z" fill="#e8a24a"/>'
			. '<path d="M28 56c2-14 14-24 26-26" fill="none" stroke="#f6c681" stroke-width="4" stroke-linecap="round"/>'
			. '<g fill="#fff3d6"><ellipse cx="46" cy="40" rx="2.6" ry="1.4"/><ellipse cx="62" cy="34" rx="2.6" ry="1.4"/><ellipse cx="76" cy="42" rx="2.6" ry="1.4"/><ellipse cx="58" cy="50" rx="2.6" ry="1.4"/><ellipse cx="84" cy="54" rx="2.6" ry="1.4"/></g>'
			. '</g>'
			. '</svg>';
	}

	/**
	 * Pizza slice lifting away with stretchy cheese.
	 *
	 * @return string
	 */
	private static function pizza() {
		return '<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
			. '<ellipse cx="60" cy="108" rx="44" ry="5" fill="#000" opacity="0.08"/>'
			. '<path d="M16 96a46 14 0 0 0 88 0l-6-6H22z" fill="#c98a3c"/>'
			. '<path d="M20 92h80l-40-6z" fill="#f6c453"/>'
			. '<g class="csdwp-cheese" fill="#f6d26b">'
			. '<rect class="csdwp-string csdwp-string--1" x="46" y="70" width="3" height="20" rx="1.5"/>'
			. '<rect class="csdwp-string csdwp-string--2" x="58" y="70" width="3" height="20" rx="1.5"/>'
			. '<rect class="csdwp-string csdwp-string--3" x="70" y="70" width="3" height="20" rx="1.5"/>'
			. '</g>'
			. '<g class="csdwp-slice">'
			. '<path d="M60 16L30 74h60z" fill="#f6c453"/>'
			. '<path d="M30 74h60l-2 6H32z" fill="#c98a3c"/>'
			. '<path d="M40 54c3 6 1 10 0 14M74 50c-2 6 0 9 2 14" fill="none" stroke="#f6c453" stroke-width="4" stroke-linecap="round"/>'
			. '<circle cx="58" cy="40" r="6" fill="#d1495b"/>'
			. '<circle cx="48" cy="60" r="6" fill="#d1495b"/>'
			. '<circle cx="70" cy="62" r="6" fill="#d1495b"/>'
			. '<circle cx="64" cy="52" r="2" fill="#2d6a4f"/><circle cx="52" cy="48" r="2" fill="#2d6a4f"/>'
			. '</g>'
			. '</svg>';
	}

	/**
	 * Red sports car speeding along.
	 *
	 * @param string $uid Unique id prefix for the paint gradient.
	 * @return string
	 */
	private static function car( $uid ) {
		$grad  = $uid . '-paint';
		$wheel = '<circle r="11" fill="#151515"/><circle r="8.6" fill="#e6e6e6"/><circle r="7.2" fill="#c81d1d"/>'
			. '<g stroke="#7a0f12" stroke-width="2" stroke-linecap="round">'
			. '<line x1="0" y1="-6.4" x2="0" y2="6.4"/><line x1="-5.5" y1="-3.2" x2="5.5" y2="3.2"/><line x1="-5.5" y1="3.2" x2="5.5" y2="-3.2"/>'
			. '</g><circle r="2.2" fill="#ff7a45"/>';

		return '<svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
			. '<defs><linearGradient id="' . esc_attr( $grad ) . '" x1="0" y1="0" x2="0" y2="1">'
			. '<stop offset="0" stop-color="#f23b3b"/><stop offset="0.6" stop-color="#e02424"/><stop offset="1" stop-color="#a3141a"/>'
			. '</linearGradient></defs>'
			. '<g class="csdwp-speed" stroke="#cfcfcf" stroke-width="2.5" stroke-linecap="round">'
			. '<line class="csdwp-speed__1" x1="0" y1="66" x2="10" y2="66"/>'
			. '<line class="csdwp-speed__2" x1="1" y1="76" x2="13" y2="76"/>'
			. '<line class="csdwp-speed__3" x1="0" y1="86" x2="8" y2="86"/>'
			. '</g>'
			. '<ellipse cx="63" cy="100" rx="54" ry="3" fill="#000" opacity="0.18"/>'
			. '<g class="csdwp-car">'
			. '<g class="csdwp-car__body" transform="translate(122 0) scale(-1 1)">'
			. '<path d="M4 86C4 81 9 79 18 77L38 72C48 65 60 61 74 61C86 61 97 64 105 69L114 68L117 63L119 64L117 74C118 82 117 89 112 92L11 94C6 93 4 90 4 86Z" fill="url(#' . esc_attr( $grad ) . ')" stroke="#111" stroke-width="2.2" stroke-linejoin="round"/>'
			. '<path d="M44 71C53 66 63 63 74 63C85 63 94 66 100 69L50 72Z" fill="#2b2326" stroke="#111" stroke-width="1.4" stroke-linejoin="round"/>'
			. '<path d="M51 70C58 66 65 64.5 73 64.5L69 67C63 67 58 68.5 54 70.5Z" fill="#76676b"/>'
			. '<path d="M76 63L77 71" stroke="#111" stroke-width="1.4"/>'
			. '<path d="M10 83C36 77 72 73 112 72" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"/>'
			. '<path d="M62 78L76 76.5L74 84L63 85Z" fill="#1a1a1a"/>'
			. '<path d="M6 82L18 79L16 83L7 85Z" fill="#f4f4f4" stroke="#111" stroke-width="0.9"/>'
			. '<path d="M45 68l6-1.5 1 3.5-5 1z" fill="#c81d1d" stroke="#111" stroke-width="1.1" stroke-linejoin="round"/>'
			. '<path d="M44 93L80 92.5" stroke="#111" stroke-width="2.4" stroke-linecap="round"/>'
			. '<path d="M17 89A14 14 0 0 1 45 89" fill="#1a1a1a"/>'
			. '<path d="M81 89A14 14 0 0 1 109 89" fill="#1a1a1a"/>'
			. '</g>'
			. '<g transform="translate(91 89)"><g class="csdwp-wheel">' . $wheel . '</g></g>'
			. '<g transform="translate(27 89)"><g class="csdwp-wheel">' . $wheel . '</g></g>'
			. '</g>'
			. '</svg>';
	}
}
