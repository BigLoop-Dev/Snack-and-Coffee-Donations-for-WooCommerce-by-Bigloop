/**
 * Coffee & Snack Donations Pro: notices the email typed at checkout.
 *
 * Works with the classic and the block checkout. The address is only sent to
 * the site when reminders are on and the donor has not said no.
 */
( function () {
	'use strict';

	var config = window.csdwpCheckout;
	if ( ! config ) {
		return;
	}

	var FIELD = '#billing_email, .wc-block-checkout input[type="email"], form.checkout input[type="email"]';
	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
	var declined = !! config.declined;
	var consent = !! config.consent;
	var last = '';

	function post( data ) {
		var body = new URLSearchParams( data );
		body.append( 'nonce', config.nonce );
		window.fetch( config.url, { method: 'POST', credentials: 'same-origin', keepalive: true, body: body } ).catch( function () {} );
	}

	function report( field ) {
		var email = field.value.trim();
		var valid = EMAIL.test( email );
		var data = {};
		if ( valid ) {
			data.entered = 1;
		}
		if ( 'off' !== config.mode && ! declined ) {
			// An emptied or unticked field clears the address stored before.
			data.email = valid && ( 'checkbox' !== config.mode || consent ) ? email : '';
			if ( consent ) {
				data.consent = 1;
			}
		}
		var key = JSON.stringify( data );
		if ( key === last || ( ! valid && ! last ) ) {
			return;
		}
		last = key;
		post( data );
	}

	function buildNote( field ) {
		var note = document.createElement( 'div' );
		note.className = 'csdwp-reminder-note';
		note.style.cssText = 'margin:6px 0 12px;font-size:0.85em;line-height:1.5;opacity:0.85;clear:both';

		if ( 'checkbox' === config.mode ) {
			var label = document.createElement( 'label' );
			var box = document.createElement( 'input' );
			box.type = 'checkbox';
			box.checked = consent;
			box.style.marginRight = '6px';
			box.addEventListener( 'change', function () {
				consent = box.checked;
				report( document.querySelector( FIELD ) || field );
			} );
			label.appendChild( box );
			label.appendChild( document.createTextNode( config.checkbox ) );
			note.appendChild( label );
			return note;
		}

		note.setAttribute( 'role', 'status' );
		if ( declined ) {
			note.textContent = config.ok;
			return note;
		}
		var button = document.createElement( 'button' );
		button.type = 'button';
		button.textContent = config.decline;
		button.style.cssText = 'all:unset;cursor:pointer;text-decoration:underline';
		button.addEventListener( 'focus', function () {
			button.style.outline = '2px solid currentColor';
		} );
		button.addEventListener( 'blur', function () {
			button.style.outline = '';
		} );
		button.addEventListener( 'click', function () {
			declined = true;
			post( { decline: 1 } );
			note.textContent = config.ok;
		} );
		note.appendChild( document.createTextNode( config.note + ' ' ) );
		note.appendChild( button );
		return note;
	}

	// The block checkout draws its fields late and can redraw them, so keep checking.
	var seen = null;
	function attach() {
		var field = document.querySelector( FIELD );
		if ( ! field ) {
			return;
		}
		if ( 'off' !== config.mode ) {
			// The classic checkout re-sorts its rows, so put the note back under the email when it moved.
			var wrap = field.closest( '.form-row, .wc-block-components-text-input' ) || field;
			var note = document.querySelector( '.csdwp-reminder-note' );
			if ( ! note || note.previousElementSibling !== wrap ) {
				wrap.parentNode.insertBefore( note || buildNote( field ), wrap.nextSibling );
			}
		}
		if ( field !== seen ) {
			seen = field;
			report( field );
		}
	}

	[ 'change', 'focusout' ].forEach( function ( type ) {
		document.addEventListener( type, function ( event ) {
			if ( event.target.matches && event.target.matches( FIELD ) ) {
				report( event.target );
			}
		} );
	} );

	attach();
	var queued = false;
	new MutationObserver( function () {
		if ( ! queued ) {
			queued = true;
			window.setTimeout( function () {
				queued = false;
				attach();
			}, 200 );
		}
	} ).observe( document.body, { childList: true, subtree: true } );
}() );
