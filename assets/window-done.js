/**
 * Closes the window of its own at the end of the sign-in from the administration's dialog, where the
 * browser allows it (UC-12, ANF-WP-204 (4)).
 *
 * The window was opened by a form and has passed the sign-in service, so most browsers refuse a
 * script to close it; the page then keeps its sentence that the work goes on in the first window and
 * this one can be closed. The script tries once, after the page has loaded.
 *
 * @license GPL-2.0-or-later
 */
( function () {
	'use strict';

	window.addEventListener( 'load', function () {
		window.close();
	} );
}() );
