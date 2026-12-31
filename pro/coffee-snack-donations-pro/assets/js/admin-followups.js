/**
 * Coffee & Snack Donations Pro: follow-up settings.
 */
( function () {
	'use strict';

	var config = window.csdwpFollowups || {};

	function row( id ) {
		var field = document.getElementById( id );
		return field ? field.closest( 'tr' ) : null;
	}

	function sync() {
		var main = document.getElementById( 'csdwp_followups' );
		var second = document.getElementById( 'csdwp_followup2' );
		if ( ! main || ! second ) {
			return;
		}
		[ 'csdwp_followup_consent', 'csdwp_followup1_hours', 'csdwp_followup1_subject', 'csdwp_followup1_message', 'csdwp_followup2', 'csdwp_followup_button', 'csdwp_followup_keep_days', 'csdwp-test-followup' ].forEach( function ( id ) {
			var tr = row( id );
			if ( tr ) {
				tr.classList.toggle( 'csdw-row--off', ! main.checked );
			}
		} );
		[ 'csdwp_followup2_hours', 'csdwp_followup2_subject', 'csdwp_followup2_message' ].forEach( function ( id ) {
			var tr = row( id );
			if ( tr ) {
				tr.classList.toggle( 'csdw-row--off', ! main.checked || ! second.checked );
			}
		} );
	}

	document.addEventListener( 'change', sync );
	sync();

	var button = document.getElementById( 'csdwp-test-followup' );
	var result = document.getElementById( 'csdwp-test-result' );
	if ( button && result ) {
		button.addEventListener( 'click', function () {
			button.disabled = true;
			result.textContent = '';
			window.fetch( config.url, {
				method: 'POST',
				credentials: 'same-origin',
				body: new URLSearchParams( { action: 'csdwp_test_followup', nonce: config.nonce } ),
			} ).then( function ( response ) {
				return response.json();
			} ).then( function ( json ) {
				result.textContent = json && json.success ? json.data : config.error;
			} ).catch( function () {
				result.textContent = config.error;
			} ).then( function () {
				button.disabled = false;
			} );
		} );
	}
}() );
