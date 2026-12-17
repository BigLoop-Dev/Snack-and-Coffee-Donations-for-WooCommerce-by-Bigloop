/**
 * Coffee & Snack Donations Pro: add and remove amount tiers in the settings table.
 */
( function () {
	'use strict';

	function renumber( table ) {
		var rows = table.querySelectorAll( 'tbody tr' );
		for ( var i = 0; i < rows.length; i++ ) {
			var fields = rows[ i ].querySelectorAll( '[data-name]' );
			for ( var j = 0; j < fields.length; j++ ) {
				fields[ j ].name = 'csdwp_tiers[' + i + '][' + fields[ j ].getAttribute( 'data-name' ) + ']';
			}
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		var table;

		if ( target.closest && target.closest( '.csdwp-add-tier' ) ) {
			event.preventDefault();
			table = document.querySelector( '.csdwp-tiers-table' );
			var template = document.getElementById( 'csdwp-tier-template' );
			if ( table && template ) {
				table.querySelector( 'tbody' ).insertAdjacentHTML( 'beforeend', template.innerHTML );
				renumber( table );
			}
		}

		if ( target.closest && target.closest( '.csdwp-remove-tier' ) ) {
			event.preventDefault();
			table = target.closest( '.csdwp-tiers-table' );
			target.closest( 'tr' ).remove();
			renumber( table );
		}
	} );
}() );
