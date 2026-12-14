/**
 * Connects without leaving WordPress (KOM-409).
 *
 * «Connect with Komplian» opens Komplian in a small window over wp-admin: sign in (or create the
 * account), choose the workspace, approve. Komplian sends that window back to this page, the plugin
 * finishes the connection server to server, and the window hands the result to this tab and closes.
 * A browser that refuses the window goes on in this tab, as before.
 */
( function () {
	'use strict';

	var NAME = 'komplian-connect';
	var settings = window.komplianConnect || {};

	// 1. This page, back from Komplian with the result (komplian_notice), inside Komplian's window:
	// show the result in the wp-admin tab that is waiting for it, and close. Two ways, because signing in
	// with Google or Microsoft inside the window cuts the window's link to its opener (their pages send
	// Cross-Origin-Opener-Policy, and the window name is cleared with it): the opener when there is
	// still one, else a message to the waiting tab of this same site. Nobody waiting (the same-tab
	// fallback, a tab opened by hand): nothing happens and this page shows the result itself.
	var result = /[?&]komplian_notice=/.test( window.location.search );
	if ( result ) {
		var opener = null;
		try {
			opener = window.opener && ! window.opener.closed && window.opener.location.origin === window.location.origin ? window.opener : null;
		} catch ( e ) {
			opener = null;
		}
		if ( opener ) {
			opener.location.assign( window.location.href );
			window.close();
			return;
		}
		if ( 'BroadcastChannel' in window ) {
			var told = new BroadcastChannel( NAME );
			told.onmessage = function ( event ) {
				if ( event.data && 'received' === event.data.type ) {
					told.close();
					window.close();
				}
			};
			told.postMessage( { type: 'result', href: window.location.href } );
			window.setTimeout( function () {
				told.close();
			}, 3000 );
		}
	}

	// 2. The connect form: open the window first (a click is the only moment a browser allows it),
	// then send the form into it.
	var form = document.getElementById( 'komplian-connect-form' );
	if ( ! form ) {
		return;
	}
	var button = form.querySelector( '[type="submit"]' );
	var waiting = document.getElementById( 'komplian-connect-waiting' );
	var label = button ? button.value : '';

	function centred( width, height ) {
		var left = Math.max( 0, ( window.screenX || 0 ) + ( window.outerWidth - width ) / 2 );
		var top = Math.max( 0, ( window.screenY || 0 ) + ( window.outerHeight - height ) / 2.5 );
		return 'popup=yes,width=' + width + ',height=' + height + ',left=' + Math.round( left ) + ',top=' + Math.round( top );
	}

	function idle() {
		form.removeAttribute( 'target' );
		if ( button ) {
			button.disabled = false;
			button.value = label;
		}
		if ( waiting ) {
			waiting.hidden = true;
		}
	}

	var popup = null;
	var channel = null;

	// The window's result, when the window lost its link to this tab (see 1.). Only a page of this site.
	function listen() {
		if ( channel || ! ( 'BroadcastChannel' in window ) ) {
			return;
		}
		channel = new BroadcastChannel( NAME );
		channel.onmessage = function ( event ) {
			var data = event.data || {};
			if ( 'result' !== data.type || 'string' !== typeof data.href ) {
				return;
			}
			var target;
			try {
				target = new URL( data.href );
			} catch ( e ) {
				return;
			}
			if ( target.origin !== window.location.origin || target.pathname !== window.location.pathname ) {
				return;
			}
			channel.postMessage( { type: 'received' } );
			window.location.assign( target.href );
		};
	}
	form.addEventListener( 'submit', function () {
		popup = window.open( '', NAME, centred( 520, 760 ) );
		if ( ! popup ) {
			// Refused: this tab goes to Komplian, as before.
			form.removeAttribute( 'target' );
			return;
		}
		form.setAttribute( 'target', NAME );
		listen();
		try {
			popup.focus();
		} catch ( e ) {}
		// The form is sent into the window; this tab waits for it.
		window.setTimeout( function () {
			if ( button ) {
				button.disabled = true;
				button.value = settings.waiting || label;
			}
			if ( waiting ) {
				waiting.hidden = false;
			}
		}, 0 );
		var watch = window.setInterval( function () {
			if ( ! popup || popup.closed ) {
				window.clearInterval( watch );
				// Closed, or the link to it was cut by a sign-in with Google: stop waiting visibly, but keep
				// listening (listen()) in case the window still brings the result.
				idle();
			}
		}, 500 );
	} );

	var reopen = document.getElementById( 'komplian-connect-reopen' );
	if ( reopen ) {
		reopen.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( popup && ! popup.closed ) {
				popup.focus();
			}
		} );
	}
} )();
