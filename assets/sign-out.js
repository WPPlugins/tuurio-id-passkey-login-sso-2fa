/**
 * Sends the form to the sign-out at the sign-in service once (UC-13, ANF-KERN-205): the form carries
 * the ID token in its body and goes with POST, so the token never appears in an address. A page
 * restored from the browser's history does not send it again.
 *
 * @license GPL-2.0-or-later
 */
( function () {
	'use strict';

	var sent = false;

	function send() {
		var form = document.getElementById( 'tuurio-id-end-session' );
		if ( sent || ! form ) {
			return;
		}
		sent = true;
		// The prototype's method: a field named "submit" would hide the form's own.
		HTMLFormElement.prototype.submit.call( form );
	}

	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted ) {
			sent = true;
		}
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', send );
	} else {
		send();
	}
} )();
