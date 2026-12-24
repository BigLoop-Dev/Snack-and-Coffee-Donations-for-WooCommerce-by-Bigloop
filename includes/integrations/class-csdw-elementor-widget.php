<?php
/**
 * Elementor "Donation form" widget.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

/**
 * Donation form widget.
 */
class CSDW_Elementor_Widget extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'csdw_donation_form';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Donation form', 'bigloop-coffee-snack-donations-for-woocommerce' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-heart';
	}

	/**
	 * Widget categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'donation', 'donate', 'coffee', 'snack', 'tip' );
	}

	/**
	 * Styles the widget needs.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'csdw-form' );
	}

	/**
	 * Scripts the widget needs.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'csdw-form' );
	}

	/**
	 * Options for a select control, with "use global" first.
	 *
	 * @param array<string,string> $items Choices.
	 * @return array<string,string>
	 */
	private function with_global( $items ) {
		return array_merge( array( '' => __( 'Use global setting', 'bigloop-coffee-snack-donations-for-woocommerce' ) ), $items );
	}

	/**
	 * Register controls.
	 */
	protected function register_controls() {
		$choices = CSDW_Form::choices();
		$global  = __( 'Leave empty to use the default from WooCommerce › Settings › Donations.', 'bigloop-coffee-snack-donations-for-woocommerce' );
		$yes_no  = array(
			''    => __( 'Use global setting', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'yes' => __( 'Show', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'no'  => __( 'Hide', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		);

		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Content', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$texts = array(
			'title'          => array( __( 'Title', 'bigloop-coffee-snack-donations-for-woocommerce' ), Controls_Manager::TEXT ),
			'description'    => array( __( 'Description', 'bigloop-coffee-snack-donations-for-woocommerce' ), Controls_Manager::TEXTAREA ),
			'amounts'        => array( __( 'Preset amounts', 'bigloop-coffee-snack-donations-for-woocommerce' ), Controls_Manager::TEXT ),
			'default_amount' => array( __( 'Selected by default', 'bigloop-coffee-snack-donations-for-woocommerce' ), Controls_Manager::TEXT ),
			'custom_label'   => array( __( 'Custom amount button text', 'bigloop-coffee-snack-donations-for-woocommerce' ), Controls_Manager::TEXT ),
			'button_label'   => array( __( 'Donate button text', 'bigloop-coffee-snack-donations-for-woocommerce' ), Controls_Manager::TEXT ),
			'message_label'  => array( __( 'Message field label', 'bigloop-coffee-snack-donations-for-woocommerce' ), Controls_Manager::TEXT ),
		);

		foreach ( $texts as $key => $config ) {
			$option = CSDW_Form::option_keys()[ $key ];
			$this->add_control(
				$key,
				array(
					'label'       => $config[0],
					'type'        => $config[1],
					'placeholder' => (string) csdw_get_option( $option ),
					'description' => 'title' === $key ? $global : '',
					'dynamic'     => array( 'active' => true ),
				)
			);
		}

		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $this->with_global( $choices['icon'] ),
				'default' => '',
			)
		);

		$this->add_control(
			'show_message',
			array(
				'label'   => __( 'Message field', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $yes_no,
				'default' => '',
			)
		);

		$this->add_control(
			'show_recurring',
			array(
				'label'   => __( 'Monthly / yearly options', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $yes_no,
				'default' => '',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Form', 'bigloop-coffee-snack-donations-for-woocommerce' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$selects = array(
			'button_style' => __( 'Button style', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'button_shape' => __( 'Button shape', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'button_size'  => __( 'Button size', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		);
		foreach ( $selects as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'   => $label,
					'type'    => Controls_Manager::SELECT,
					'options' => $this->with_global( $choices[ $key ] ),
					'default' => '',
				)
			);
		}

		$colors = array(
			'accent_color'      => __( 'Accent color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'accent_text_color' => __( 'Button text color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'text_color'        => __( 'Text color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'background_color'  => __( 'Background color', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		);
		foreach ( $colors as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label' => $label,
					'type'  => Controls_Manager::COLOR,
				)
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Render the widget.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$args     = array();
		foreach ( array_keys( CSDW_Form::option_keys() ) as $key ) {
			if ( isset( $settings[ $key ] ) && is_scalar( $settings[ $key ] ) ) {
				$args[ $key ] = (string) $settings[ $key ];
			}
		}
		echo CSDW_Form::render( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
	}
}
