/**
 * Coffee & Snack Donations Pro: swap the illustration as the donor changes the amount.
 */
( function () {
	'use strict';

	function pick( data, amount ) {
		var tiers = data.tiers || [];
		for ( var i = 0; i < tiers.length; i++ ) {
			if ( amount <= tiers[ i ].upTo ) {
				return tiers[ i ];
			}
		}
		return data.top || {};
	}

	function apply( holder, amount ) {
		var data;
		try {
			data = JSON.parse( holder.getAttribute( 'data-tiers' ) || '{}' );
		} catch ( e ) {
			return;
		}

		var tier = pick( data, amount );
		var arts = holder.querySelectorAll( '.csdwp-art' );
		for ( var i = 0; i < arts.length; i++ ) {
			arts[ i ].classList.toggle( 'is-active', arts[ i ].getAttribute( 'data-key' ) === tier.key );
		}

		var caption = holder.querySelector( '.csdwp-caption' );
		if ( caption ) {
			caption.textContent = amount > 0 ? ( tier.caption || '' ) : '';
		}
	}

	function currentAmount( form ) {
		var checked = form.querySelector( 'input[name="csdw_amount"]:checked' );
		if ( ! checked ) {
			return 0;
		}
		if ( 'custom' === checked.value ) {
			var input = form.querySelector( 'input[name="csdw_custom_amount"]' );
			return input ? parseFloat( input.value ) || 0 : 0;
		}
		return parseFloat( checked.value ) || 0;
	}

	document.addEventListener( 'csdw:amountchange', function ( event ) {
		var holder = event.target && event.target.querySelector ? event.target.querySelector( '.csdwp-tiers' ) : null;
		if ( holder ) {
			apply( holder, event.detail ? event.detail.amount : 0 );
		}
	} );

	function boot() {
		var forms = document.querySelectorAll( '.csdw-form' );
		for ( var i = 0; i < forms.length; i++ ) {
			var holder = forms[ i ].querySelector( '.csdwp-tiers' );
			if ( holder ) {
				apply( holder, currentAmount( forms[ i ] ) );
			}
		}
	}

	document.addEventListener( 'csdw:previewupdated', boot );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
