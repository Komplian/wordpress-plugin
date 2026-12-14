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

	// 1. This page, loaded inside Komplian's window after the connection: show the result in the
	// tab that opened it, and close. Only to a wp-admin page of this same site.
	if ( window.name === NAME && window.opener && ! window.opener.closed ) {
		var mine = false;
		try {
			mine = window.opener.location.origin === window.location.origin;
		} catch ( e ) {
			mine = false;
		}
		if ( mine ) {
			window.opener.location.assign( window.location.href );
			window.name = '';
			window.close();
			return;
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
	form.addEventListener( 'submit', function () {
		popup = window.open( '', NAME, centred( 520, 760 ) );
		if ( ! popup ) {
			// Refused: this tab goes to Komplian, as before.
			form.removeAttribute( 'target' );
			return;
		}
		form.setAttribute( 'target', NAME );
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
				// Closed without connecting (a connection reloads this tab before closing it).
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
