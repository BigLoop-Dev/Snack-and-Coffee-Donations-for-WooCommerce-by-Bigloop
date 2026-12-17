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
		var options = [ { label: __( 'Use global setting', 'coffee-snack-donations' ), value: '' } ];
		Object.keys( list || {} ).forEach( function ( key ) {
			options.push( { label: list[ key ], value: key } );
		} );
		return options;
	}

	var yesNo = [
		{ label: __( 'Use global setting', 'coffee-snack-donations' ), value: '' },
		{ label: __( 'Show', 'coffee-snack-donations' ), value: 'yes' },
		{ label: __( 'Hide', 'coffee-snack-donations' ), value: 'no' },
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
			[ 'accentColor', __( 'Accent', 'coffee-snack-donations' ) ],
			[ 'accentTextColor', __( 'Button text', 'coffee-snack-donations' ) ],
			[ 'textColor', __( 'Text', 'coffee-snack-donations' ) ],
			[ 'backgroundColor', __( 'Background', 'coffee-snack-donations' ) ],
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
			title: __( 'Colors', 'coffee-snack-donations' ),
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
						{ title: __( 'Content', 'coffee-snack-donations' ), initialOpen: true },
						el( 'p', { className: 'components-base-control__help' }, __( 'Leave a field empty to use the default from WooCommerce › Settings › Donations.', 'coffee-snack-donations' ) ),
						text( props, 'title', __( 'Title', 'coffee-snack-donations' ) ),
						text( props, 'description', __( 'Description', 'coffee-snack-donations' ), '', true ),
						select( props, 'icon', __( 'Icon', 'coffee-snack-donations' ), choice( choices.icon ) ),
						text( props, 'amounts', __( 'Preset amounts', 'coffee-snack-donations' ), __( 'Comma separated, e.g. 3, 5, 10', 'coffee-snack-donations' ) ),
						text( props, 'defaultAmount', __( 'Selected by default', 'coffee-snack-donations' ) ),
						text( props, 'customLabel', __( 'Custom amount button text', 'coffee-snack-donations' ) ),
						text( props, 'buttonLabel', __( 'Donate button text', 'coffee-snack-donations' ) ),
						select( props, 'showMessage', __( 'Message field', 'coffee-snack-donations' ), yesNo ),
						text( props, 'messageLabel', __( 'Message field label', 'coffee-snack-donations' ) ),
						select( props, 'showRecurring', __( 'Monthly / yearly options', 'coffee-snack-donations' ), yesNo )
					),
					el(
						c.PanelBody,
						{ title: __( 'Buttons', 'coffee-snack-donations' ), initialOpen: false },
						select( props, 'buttonStyle', __( 'Style', 'coffee-snack-donations' ), choice( choices.button_style ) ),
						select( props, 'buttonShape', __( 'Shape', 'coffee-snack-donations' ), choice( choices.button_shape ) ),
						select( props, 'buttonSize', __( 'Size', 'coffee-snack-donations' ), choice( choices.button_size ) )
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
