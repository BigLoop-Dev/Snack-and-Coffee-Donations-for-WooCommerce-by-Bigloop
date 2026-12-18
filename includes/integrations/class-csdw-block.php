<?php
/**
 * Gutenberg "Donation form" block.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the block.
 */
class CSDW_Block {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the block type from block.json.
	 */
	public static function register() {
		$type = register_block_type(
			CSDW_PATH . 'blocks/donation-form',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);

		if ( $type && ! empty( $type->editor_script_handles ) ) {
			wp_set_script_translations( $type->editor_script_handles[0], 'coffee-snack-donations', CSDW_PATH . 'languages' );
			$defaults = array( 'choices' => CSDW_Form::choices() );
			foreach ( CSDW_Form::option_keys() as $key => $option ) {
				$value = csdw_get_option( $option );
				if ( is_scalar( $value ) ) {
					$defaults[ self::camel( $key ) ] = (string) $value;
				}
			}
			wp_add_inline_script(
				$type->editor_script_handles[0],
				'window.csdwBlockDefaults = ' . wp_json_encode( $defaults ) . ';',
				'before'
			);
		}
	}

	/**
	 * Server-side render.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$args = array();
		foreach ( array_keys( CSDW_Form::option_keys() ) as $key ) {
			$camel = self::camel( $key );
			if ( isset( $attributes[ $camel ] ) ) {
				$args[ $key ] = $attributes[ $camel ];
			}
		}

		$wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => 'csdw-block' ) ) : 'class="csdw-block"';

		return '<div ' . $wrapper . '>' . CSDW_Form::render( $args ) . '</div>';
	}

	/**
	 * Convert snake_case to camelCase.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function camel( $key ) {
		return lcfirst( str_replace( ' ', '', ucwords( str_replace( '_', ' ', $key ) ) ) );
	}
}
