/**
 * Donation form block (editor). Written without a build step so the plugin ships as plain files.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	var defaults = ( window.csdwBlockDefaults || {} );

	function choice( list ) {
		var options = [ { label: __( 'Use global setting', 'bigloop-coffee-snack-donations-for-woocommerce' ), value: '' } ];
		Object.keys( list || {} ).forEach( function ( key ) {
			options.push( { label: list[ key ], value: key } );
		} );
		return options;
	}

	var yesNo = [
		{ label: __( 'Use global setting', 'bigloop-coffee-snack-donations-for-woocommerce' ), value: '' },
		{ label: __( 'Show', 'bigloop-coffee-snack-donations-for-woocommerce' ), value: 'yes' },
		{ label: __( 'Hide', 'bigloop-coffee-snack-donations-for-woocommerce' ), value: 'no' },
	];

	function text( props, key, label, help, multiline ) {
		var Control = multiline ? c.TextareaControl : c.TextControl;
		return el( Control, {
			label: label,
			help: help,
			value: props.attributes[ key ],
			placeholder: defaults[ key ] || '',
			onChange: function ( value ) {
				var update = {};
				update[ key ] = value;
				props.setAttributes( update );
			},
		} );
	}

	function select( props, key, label, options ) {
		return el( c.SelectControl, {
			label: label,
			value: props.attributes[ key ],
			options: options,
			onChange: function ( value ) {
				var update = {};
				update[ key ] = value;
				props.setAttributes( update );
			},
		} );
	}

	function colors( props ) {
		var settings = [
			[ 'accentColor', __( 'Accent', 'bigloop-coffee-snack-donations-for-woocommerce' ) ],
			[ 'accentTextColor', __( 'Button text', 'bigloop-coffee-snack-donations-for-woocommerce' ) ],
			[ 'textColor', __( 'Text', 'bigloop-coffee-snack-donations-for-woocommerce' ) ],
			[ 'backgroundColor', __( 'Background', 'bigloop-coffee-snack-donations-for-woocommerce' ) ],
		].map( function ( pair ) {
			return {
				label: pair[ 1 ],
				value: props.attributes[ pair[ 0 ] ] || undefined,
				onChange: function ( value ) {
					var update = {};
					update[ pair[ 0 ] ] = value || '';
					props.setAttributes( update );
				},
			};
		} );

		return el( be.PanelColorSettings, {
			title: __( 'Colors', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			initialOpen: false,
			colorSettings: settings,
		} );
	}

	registerBlockType( 'coffee-snack-donations/donation-form', {
		edit: function ( props ) {
			var blockProps = be.useBlockProps();
			var choices = defaults.choices || {};

			return el(
				Fragment,
				null,
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Content', 'bigloop-coffee-snack-donations-for-woocommerce' ), initialOpen: true },
						el( 'p', { className: 'components-base-control__help' }, __( 'Leave a field empty to use the default from WooCommerce › Settings › Donations.', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
						text( props, 'title', __( 'Title', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
						text( props, 'description', __( 'Description', 'bigloop-coffee-snack-donations-for-woocommerce' ), '', true ),
						select( props, 'icon', __( 'Icon', 'bigloop-coffee-snack-donations-for-woocommerce' ), choice( choices.icon ) ),
						text( props, 'amounts', __( 'Preset amounts', 'bigloop-coffee-snack-donations-for-woocommerce' ), __( 'Comma separated, e.g. 3, 5, 10', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
						text( props, 'defaultAmount', __( 'Selected by default', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
						text( props, 'customLabel', __( 'Custom amount button text', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
						text( props, 'buttonLabel', __( 'Donate button text', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
						select( props, 'showMessage', __( 'Message field', 'bigloop-coffee-snack-donations-for-woocommerce' ), yesNo ),
						text( props, 'messageLabel', __( 'Message field label', 'bigloop-coffee-snack-donations-for-woocommerce' ) ),
						select( props, 'showRecurring', __( 'Monthly / yearly options', 'bigloop-coffee-snack-donations-for-woocommerce' ), yesNo )
					),
					el(
						c.PanelBody,
						{ title: __( 'Buttons', 'bigloop-coffee-snack-donations-for-woocommerce' ), initialOpen: false },
						select( props, 'buttonStyle', __( 'Style', 'bigloop-coffee-snack-donations-for-woocommerce' ), choice( choices.button_style ) ),
						select( props, 'buttonShape', __( 'Shape', 'bigloop-coffee-snack-donations-for-woocommerce' ), choice( choices.button_shape ) ),
						select( props, 'buttonSize', __( 'Size', 'bigloop-coffee-snack-donations-for-woocommerce' ), choice( choices.button_size ) )
					),
					colors( props )
				),
				el(
					'div',
					blockProps,
					el( c.Disabled, null, el( ServerSideRender, { block: 'coffee-snack-donations/donation-form', attributes: props.attributes } ) )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
