/**
 * Coffee & Snack Donations: a short confetti burst on the donation thank-you page.
 * No dependencies. Skipped for visitors who prefer reduced motion.
 */
( function () {
	'use strict';

	if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}

	var settings = window.csdwConfetti || {};

	// Celebrate once per donation, not on every reload.
	try {
		if ( settings.once ) {
			if ( window.sessionStorage.getItem( settings.once ) ) {
				return;
			}
			window.sessionStorage.setItem( settings.once, '1' );
		}
	} catch ( e ) {}
	var colors = settings.colors && settings.colors.length ? settings.colors : [ '#6f4e37', '#f4a261', '#e9c46a', '#2a9d8f', '#e76f51', '#ffffff' ];
	var count = settings.count || 160;
	var duration = settings.duration || 3500;

	function start() {
		var canvas = document.createElement( 'canvas' );
		canvas.className = 'csdw-confetti';
		canvas.setAttribute( 'aria-hidden', 'true' );
		canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:99999;';
		document.body.appendChild( canvas );

		var ctx = canvas.getContext( '2d' );
		var dpr = window.devicePixelRatio || 1;
		var width, height;

		function resize() {
			width = window.innerWidth;
			height = window.innerHeight;
			canvas.width = width * dpr;
			canvas.height = height * dpr;
			ctx.setTransform( dpr, 0, 0, dpr, 0, 0 );
		}
		resize();
		window.addEventListener( 'resize', resize );

		var pieces = [];
		for ( var i = 0; i < count; i++ ) {
			var fromLeft = i % 2 === 0;
			pieces.push( {
				x: fromLeft ? width * 0.1 : width * 0.9,
				y: height * 0.75,
				vx: ( fromLeft ? 1 : -1 ) * ( 4 + Math.random() * 8 ),
				vy: -( 10 + Math.random() * 10 ),
				size: 6 + Math.random() * 6,
				ratio: 0.4 + Math.random() * 0.6,
				rotation: Math.random() * Math.PI,
				spin: ( Math.random() - 0.5 ) * 0.3,
				color: colors[ Math.floor( Math.random() * colors.length ) ],
				round: Math.random() < 0.25,
			} );
		}

		var startTime = null;

		function frame( now ) {
			if ( ! startTime ) {
				startTime = now;
			}
			var elapsed = now - startTime;
			ctx.clearRect( 0, 0, width, height );
			ctx.globalAlpha = elapsed > duration - 800 ? Math.max( 0, ( duration - elapsed ) / 800 ) : 1;

			for ( var j = 0; j < pieces.length; j++ ) {
				var p = pieces[ j ];
				p.vy += 0.35;
				p.vx *= 0.985;
				p.vy *= 0.985;
				p.x += p.vx;
				p.y += p.vy;
				p.rotation += p.spin;

				ctx.save();
				ctx.translate( p.x, p.y );
				ctx.rotate( p.rotation );
				ctx.fillStyle = p.color;
				if ( p.round ) {
					ctx.beginPath();
					ctx.arc( 0, 0, p.size / 2.5, 0, Math.PI * 2 );
					ctx.fill();
				} else {
					ctx.fillRect( -p.size / 2, -( p.size * p.ratio ) / 2, p.size, p.size * p.ratio * Math.abs( Math.cos( p.rotation * 2 ) ) + 1 );
				}
				ctx.restore();
			}

			if ( elapsed < duration ) {
				window.requestAnimationFrame( frame );
			} else {
				window.removeEventListener( 'resize', resize );
				canvas.remove();
			}
		}

		window.requestAnimationFrame( frame );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
