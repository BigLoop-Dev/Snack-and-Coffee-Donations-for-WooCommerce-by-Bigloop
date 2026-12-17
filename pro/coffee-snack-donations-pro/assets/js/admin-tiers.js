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

	// Show the image picker only where "Your own image" is selected.
	function pickerFor( select ) {
		if ( select.closest( '.csdwp-tiers-table' ) ) {
			return select.parentNode.querySelector( '.csdwp-image-picker' );
		}
		var row = document.querySelector( '.csdwp-top-image-row' );
		return row || null;
	}

	function syncPicker( select ) {
		var picker = pickerFor( select );
		if ( picker ) {
			picker.style.display = 'image' === select.value ? '' : 'none';
		}
	}

	function syncAll() {
		var selects = document.querySelectorAll( '.csdwp-art-select' );
		for ( var i = 0; i < selects.length; i++ ) {
			syncPicker( selects[ i ] );
		}
	}

	document.addEventListener( 'change', function ( event ) {
		if ( event.target.classList && event.target.classList.contains( 'csdwp-art-select' ) ) {
			syncPicker( event.target );
		}
	} );

	function chooseImage( picker ) {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		var l10n = window.csdwpAdmin || {};
		var frame = window.wp.media( {
			title: l10n.title || 'Choose image',
			button: { text: l10n.button || 'Use this image' },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			var thumb = file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url;
			picker.querySelector( 'input[type="hidden"]' ).value = file.id;
			var img = picker.querySelector( '.csdwp-image-preview' );
			img.src = thumb;
			img.style.display = '';
			picker.querySelector( '.csdwp-clear-image' ).style.display = '';
			document.dispatchEvent( new CustomEvent( 'csdwp:imagechange' ) );
		} );
		frame.open();
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		var table;
		var picker;

		if ( target.closest && target.closest( '.csdwp-choose-image' ) ) {
			event.preventDefault();
			chooseImage( target.closest( '.csdwp-image-picker' ) );
			return;
		}

		if ( target.closest && target.closest( '.csdwp-clear-image' ) ) {
			event.preventDefault();
			picker = target.closest( '.csdwp-image-picker' );
			picker.querySelector( 'input[type="hidden"]' ).value = '';
			picker.querySelector( '.csdwp-image-preview' ).style.display = 'none';
			target.style.display = 'none';
			return;
		}

		if ( target.closest && target.closest( '.csdwp-add-tier' ) ) {
			event.preventDefault();
			table = document.querySelector( '.csdwp-tiers-table' );
			var template = document.getElementById( 'csdwp-tier-template' );
			if ( table && template ) {
				table.querySelector( 'tbody' ).insertAdjacentHTML( 'beforeend', template.innerHTML );
				renumber( table );
				syncAll();
			}
		}

		if ( target.closest && target.closest( '.csdwp-remove-tier' ) ) {
			event.preventDefault();
			table = target.closest( '.csdwp-tiers-table' );
			target.closest( 'tr' ).remove();
			renumber( table );
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', syncAll );
	} else {
		syncAll();
	}
}() );
