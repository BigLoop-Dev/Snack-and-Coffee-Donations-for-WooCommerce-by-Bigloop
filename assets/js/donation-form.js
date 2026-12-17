/**
 * Coffee & Snack Donations: keeps the Donate button label in sync with the chosen amount
 * and frequency, and shows the custom amount field when it is selected.
 */
( function () {
	'use strict';

	function formatPrice( amount, config ) {
		var f = config.format || {};
		var decimals = Math.round( amount ) === amount ? 0 : parseInt( f.decimals || 2, 10 );
		var fixed = amount.toFixed( decimals ).split( '.' );
		var whole = fixed[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, f.thousand || ',' );
		var number = fixed.length > 1 ? whole + ( f.dec || '.' ) + fixed[ 1 ] : whole;
		var symbol = config.symbol || '';

		switch ( f.pos ) {
			case 'right':
				return number + symbol;
			case 'right_space':
				return number + '\u00a0' + symbol;
			case 'left_space':
				return symbol + '\u00a0' + number;
			default:
				return symbol + number;
		}
	}

	function init( form ) {
		var config;
		try {
			config = JSON.parse( form.getAttribute( 'data-csdw' ) || '{}' );
		} catch ( e ) {
			config = {};
		}

		var button = form.querySelector( '.csdw-form__submit' );
		var customInput = form.querySelector( 'input[name="csdw_custom_amount"]' );

		function selectedValue( name ) {
			var checked = form.querySelector( 'input[name="' + name + '"]:checked' );
			return checked ? checked.value : '';
		}

		function update() {
			var choice = selectedValue( 'csdw_amount' );
			var period = selectedValue( 'csdw_period' ) || 'once';
			var isCustom = 'custom' === choice;
			var amount = isCustom ? parseFloat( customInput && customInput.value ) : parseFloat( choice );

			form.classList.toggle( 'is-custom', isCustom );

			// Let add-ons react to the chosen amount (e.g. swap the illustration).
			var detail = { amount: amount > 0 ? amount : 0, period: period };
			var event;
			try {
				event = new CustomEvent( 'csdw:amountchange', { bubbles: true, detail: detail } );
			} catch ( e ) {
				event = document.createEvent( 'CustomEvent' );
				event.initCustomEvent( 'csdw:amountchange', true, false, detail );
			}
			form.dispatchEvent( event );
			if ( customInput ) {
				customInput.required = isCustom;
			}

			if ( ! button ) {
				return;
			}

			var label = config.label || button.textContent;
			if ( amount > 0 ) {
				label += ' ' + formatPrice( amount, config );
				if ( 'once' !== period && config.suffixes && config.suffixes[ period ] ) {
					label += ' ' + config.suffixes[ period ];
				}
			}
			button.textContent = label;
		}

		form.addEventListener( 'change', function ( event ) {
			update();
			if ( event.target && 'csdw_amount' === event.target.name && 'custom' === event.target.value && customInput ) {
				customInput.focus();
			}
		} );

		if ( customInput ) {
			customInput.addEventListener( 'input', update );
		}

		form.addEventListener( 'submit', function () {
			if ( button ) {
				button.disabled = true;
			}
		} );

		update();
	}

	function boot() {
		var forms = document.querySelectorAll( '.csdw-form' );
		for ( var i = 0; i < forms.length; i++ ) {
			if ( ! forms[ i ].getAttribute( 'data-csdw-ready' ) ) {
				forms[ i ].setAttribute( 'data-csdw-ready', '1' );
				init( forms[ i ] );
			}
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	// The settings screen's live preview re-renders the form.
	document.addEventListener( 'csdw:previewupdated', boot );

	// Elementor renders widgets dynamically in the editor preview.
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/csdw_donation_form.default', boot );
		}
	} );
}() );
