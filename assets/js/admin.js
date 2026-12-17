/**
 * Coffee & Snack Donations: modern settings screen.
 *
 * Groups WooCommerce's settings sections into cards with a section switcher,
 * and keeps the live preview in sync with the unsaved values.
 */
( function () {
	'use strict';

	var config = window.csdwAdmin || {};
	var STORAGE_KEY = 'csdwSettingsSection';

	var ICONS = {
		csdw_amounts_section: '💰',
		csdw_form_section: '🧾',
		csdw_design_section: '🎨',
		csdwp_section: '✨',
		csdw_recurring_section: '🔁',
		csdw_after_section: '🎉',
		csdw_product_section: '📦',
	};

	function slug( text ) {
		return String( text ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' );
	}

	/**
	 * Wrap each h2 + description + table into a card and build the nav.
	 */
	function buildCards( main, nav ) {
		var nodes = Array.prototype.slice.call( main.children );
		var cards = [];
		var card = null;

		nodes.forEach( function ( node ) {
			if ( 'H2' === node.tagName ) {
				card = document.createElement( 'section' );
				card.className = 'csdw-card';
				var head = document.createElement( 'header' );
				head.className = 'csdw-card__head';
				node.parentNode.insertBefore( card, node );
				head.appendChild( node );
				card.appendChild( head );
				cards.push( card );
				return;
			}
			if ( ! card ) {
				return;
			}
			if ( node.id && /-description$/.test( node.id ) ) {
				node.classList.add( 'csdw-card__desc' );
				card.querySelector( '.csdw-card__head' ).appendChild( node );
				card.setAttribute( 'data-section', node.id.replace( /-description$/, '' ) );
				return;
			}
			card.appendChild( node );
		} );

		cards.forEach( function ( c ) {
			var title = c.querySelector( 'h2' ).textContent.trim();
			var id = c.getAttribute( 'data-section' ) || findSectionId( c ) || slug( title );
			c.id = 'csdw-section-' + slug( id );
			var icon = ICONS[ id ] || '•';
			c.querySelector( 'h2' ).insertAdjacentHTML( 'afterbegin', '<span class="csdw-card__icon" aria-hidden="true">' + icon + '</span>' );

			// Section with no fields (e.g. the product note) stays a slim info card.
			if ( ! c.querySelector( 'tr' ) ) {
				c.classList.add( 'csdw-card--info' );
			}

			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'csdw-nav__item';
			button.setAttribute( 'data-target', c.id );
			button.innerHTML = '<span aria-hidden="true">' + icon + '</span> ';
			button.appendChild( document.createTextNode( title ) );
			nav.appendChild( button );
		} );

		return cards;
	}

	// Sections without a description have no id on the page; find it from a field.
	function findSectionId( card ) {
		var field = card.querySelector( '[name^="csdw"]' );
		if ( ! field ) {
			return '';
		}
		if ( 0 === field.name.indexOf( 'csdwp' ) ) {
			return 'csdwp_section';
		}
		return '';
	}

	function showSection( cards, nav, id ) {
		var found = false;
		cards.forEach( function ( c ) {
			var active = c.id === id;
			found = found || active;
			c.classList.toggle( 'is-active', active );
		} );
		if ( ! found && cards.length ) {
			id = cards[ 0 ].id;
			cards[ 0 ].classList.add( 'is-active' );
		}
		Array.prototype.forEach.call( nav.children, function ( b ) {
			var active = b.getAttribute( 'data-target' ) === id;
			b.classList.toggle( 'is-active', active );
			b.setAttribute( 'aria-current', active ? 'true' : 'false' );
		} );
		try {
			window.sessionStorage.setItem( STORAGE_KEY, id );
		} catch ( e ) {}
	}

	/**
	 * Show dependent rows only when their toggle is on.
	 */
	var DEPENDS = {
		csdw_custom_label: 'csdw_allow_custom',
		csdw_min_amount: 'csdw_allow_custom',
		csdw_max_amount: 'csdw_allow_custom',
		csdw_message_max_length: 'csdw_enable_message',
		csdw_message_label: 'csdw_enable_message',
		csdw_recurring_periods: 'csdw_recurring_enabled',
		csdw_onetime_label: 'csdw_recurring_enabled',
		csdw_monthly_label: 'csdw_recurring_enabled',
		csdw_yearly_label: 'csdw_recurring_enabled',
		csdw_myaccount_label: 'csdw_myaccount_enabled',
		csdw_hide_from_orders: 'csdw_myaccount_enabled',
	};

	function syncDepends() {
		Object.keys( DEPENDS ).forEach( function ( field ) {
			var input = document.getElementById( field ) || document.querySelector( '[name="' + field + '[]"]' );
			var toggle = document.getElementById( DEPENDS[ field ] );
			if ( ! input || ! toggle ) {
				return;
			}
			var row = input.closest( 'tr' );
			if ( row ) {
				row.classList.toggle( 'csdw-row--off', ! toggle.checked );
			}
		} );
	}

	/**
	 * Live preview.
	 */
	var COLOR_VARS = {
		csdw_accent_color: '--csdw-accent',
		csdw_accent_text_color: '--csdw-accent-text',
		csdw_text_color: '--csdw-text',
		csdw_background_color: '--csdw-bg',
	};

	function collectValues( form ) {
		var values = {};
		var fields = form.querySelectorAll( '[name^="csdw"]' );
		Array.prototype.forEach.call( fields, function ( f ) {
			if ( f.disabled || ! f.name || f.closest( '.csdw-admin__preview' ) ) {
				return;
			}
			if ( 'checkbox' === f.type ) {
				values[ f.name ] = f.checked ? 'yes' : 'no';
				return;
			}
			if ( 'radio' === f.type && ! f.checked ) {
				return;
			}
			if ( 'SELECT' === f.tagName && f.multiple ) {
				values[ f.name ] = Array.prototype.filter.call( f.options, function ( o ) {
					return o.selected;
				} ).map( function ( o ) {
					return o.value;
				} );
				return;
			}
			values[ f.name ] = f.value;
		} );
		return values;
	}

	function toParams( values ) {
		var params = new URLSearchParams();
		params.append( 'action', 'csdw_preview' );
		params.append( 'nonce', config.nonce || '' );
		Object.keys( values ).forEach( function ( name ) {
			var value = values[ name ];
			// Field names like csdwp_tiers[0][art] and csdw_x[] become values[csdwp_tiers][0][art].
			var match = name.match( /^([^\[]+)(.*)$/ );
			var key = 'values[' + match[ 1 ].replace( /\[\]$/, '' ) + ']' + match[ 2 ].replace( /^\[\]$/, '' );
			if ( Array.isArray( value ) ) {
				value.forEach( function ( v ) {
					params.append( key + '[]', v );
				} );
			} else {
				params.append( key, value );
			}
		} );
		return params;
	}

	function initPreview( form ) {
		var body = document.querySelector( '.csdw-admin__preview-body' );
		if ( ! body || ! config.ajaxUrl ) {
			return;
		}
		var timer = null;
		var request = 0;

		function applyColors() {
			var preview = body.querySelector( '.csdw-form' );
			if ( ! preview ) {
				return;
			}
			Object.keys( COLOR_VARS ).forEach( function ( id ) {
				var input = document.getElementById( id );
				if ( input ) {
					if ( input.value ) {
						preview.style.setProperty( COLOR_VARS[ id ], input.value );
					} else {
						preview.style.removeProperty( COLOR_VARS[ id ] );
					}
				}
			} );
		}

		function refresh() {
			var id = ++request;
			body.classList.add( 'is-loading' );
			window.fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: toParams( collectValues( form ) ),
			} ).then( function ( r ) {
				return r.json();
			} ).then( function ( json ) {
				if ( id !== request || ! json || ! json.success ) {
					return;
				}
				body.innerHTML = json.data.html;
				document.dispatchEvent( new CustomEvent( 'csdw:previewupdated', { detail: { body: body } } ) );
			} ).catch( function () {} ).then( function () {
				if ( id === request ) {
					body.classList.remove( 'is-loading' );
				}
			} );
		}

		function schedule( event ) {
			var name = event.target && event.target.name ? event.target.name : '';
			if ( 0 !== name.indexOf( 'csdw' ) ) {
				return;
			}
			if ( COLOR_VARS[ event.target.id ] ) {
				applyColors();
				return;
			}
			window.clearTimeout( timer );
			timer = window.setTimeout( refresh, 'input' === event.type ? 450 : 50 );
		}

		form.addEventListener( 'input', schedule );
		form.addEventListener( 'change', schedule );

		// WooCommerce's color picker updates the field without firing input events.
		window.setInterval( applyColors, 400 );

		// Image picker and tier rows (Pro) change hidden fields.
		document.addEventListener( 'click', function ( event ) {
			if ( event.target.closest && event.target.closest( '.csdwp-remove-tier, .csdwp-clear-image' ) ) {
				window.clearTimeout( timer );
				timer = window.setTimeout( refresh, 100 );
			}
		} );
		document.addEventListener( 'csdwp:imagechange', refresh );

		// The preview is for looking only.
		body.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
		}, true );
	}

	/**
	 * Free version: list the Pro icons in the Icon select, locked, with a crown.
	 */
	function addLockedIcons() {
		var select = document.getElementById( 'csdw_icon' );
		if ( ! select || config.isPro || ! config.proIcons ) {
			return;
		}
		var group = document.createElement( 'optgroup' );
		group.label = '👑 ' + ( config.proLabel || 'Pro' );
		config.proIcons.forEach( function ( label ) {
			var option = document.createElement( 'option' );
			option.disabled = true;
			option.textContent = label + ' 👑';
			group.appendChild( option );
		} );
		select.appendChild( group );

		var row = select.closest( 'tr' );
		var th = row ? row.querySelector( 'th' ) : null;
		if ( th && config.proUrl ) {
			var hint = document.createElement( 'p' );
			hint.className = 'description';
			hint.innerHTML = '';
			var link = document.createElement( 'a' );
			link.href = config.proUrl;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.className = 'csdw-pro-badge';
			link.textContent = '👑 ' + ( config.proLabel || 'Pro' );
			hint.appendChild( link );
			hint.appendChild( document.createTextNode( ' ' + ( config.proIcons.slice( 1, 7 ).join( ', ' ) ) ) );
			select.parentNode.appendChild( hint );
		}
	}

	function init() {
		var root = document.querySelector( '.csdw-admin' );
		if ( ! root ) {
			return;
		}
		var main = root.querySelector( '.csdw-admin__main' );
		var nav = root.querySelector( '.csdw-admin__nav' );
		if ( ! config.isPro ) {
			ICONS.csdwp_section = '👑';
		}
		var cards = buildCards( main, nav );

		var saved = '';
		try {
			saved = window.sessionStorage.getItem( STORAGE_KEY ) || '';
		} catch ( e ) {}
		showSection( cards, nav, saved );

		nav.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '.csdw-nav__item' );
			if ( button ) {
				showSection( cards, nav, button.getAttribute( 'data-target' ) );
			}
		} );

		var form = root.closest( 'form' ) || document.getElementById( 'mainform' );
		var submit = form ? form.querySelector( 'p.submit' ) : null;
		if ( submit ) {
			main.appendChild( submit );
		}
		if ( form ) {
			form.addEventListener( 'change', syncDepends );
			syncDepends();
			initPreview( form );
		}

		addLockedIcons();

		document.body.classList.add( 'csdw-ready' );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
