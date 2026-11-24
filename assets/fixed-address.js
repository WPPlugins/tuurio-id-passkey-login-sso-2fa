/**
 * Makes the address field of a form of WordPress read-only where the address is kept at the sign-in
 * service (UC-10, UC-16; ANF-WP-108, ANF-WP-511).
 *
 * WordPress offers no place to change the address field of its profile or of its registration form
 * on the server, so the page carries a marker and this script does it in the browser: the marker
 * names the field (`data-tuurio-id-fixed-address`), optionally the address to enter
 * (`data-tuurio-id-address`) and a description of WordPress that no longer holds
 * (`data-tuurio-id-hides`). A marker with text is the note about the address: it moves below the
 * field and describes it. The server refuses every other address in any case; the script only spares
 * the person the attempt.
 *
 * @license GPL-2.0-or-later
 */
( function () {
	'use strict';

	function fix( marker ) {
		var name = marker.getAttribute( 'data-tuurio-id-fixed-address' );
		var address = marker.getAttribute( 'data-tuurio-id-address' );
		var hides = marker.getAttribute( 'data-tuurio-id-hides' );
		var fields = document.getElementsByName( name );
		var field = null;
		var outdated;
		var index;

		for ( index = 0; index < fields.length; index++ ) {
			if ( fields[ index ].tagName === 'INPUT' ) {
				field = fields[ index ];
				break;
			}
		}
		if ( ! field ) {
			return;
		}
		if ( address !== null ) {
			field.value = address;
		}
		field.readOnly = true;
		field.setAttribute( 'aria-readonly', 'true' );
		outdated = hides ? document.getElementById( hides ) : null;
		if ( outdated ) {
			outdated.hidden = true;
		}
		if ( marker.id && marker.textContent.trim() !== '' ) {
			field.insertAdjacentElement( 'afterend', marker );
			marker.hidden = false;
			field.setAttribute( 'aria-describedby', marker.id );
		}
	}

	function run() {
		var markers = document.querySelectorAll( '[data-tuurio-id-fixed-address]' );
		var index;

		for ( index = 0; index < markers.length; index++ ) {
			fix( markers[ index ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();
