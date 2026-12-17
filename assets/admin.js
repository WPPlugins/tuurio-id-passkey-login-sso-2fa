/**
 * Tuurio ID: buttons that copy an address, the consent box of the setup, the field of the tenant
 * domain, and the guided setup that opens Tuurio in a window of its own and asks by itself.
 *
 * Use case UC-01. Requirements ANF-KERN-602 (17) (the tenant domain in one spelling), ANF-KERN-612
 * (a copied address is announced to assistive technology) and ANF-KERN-613 (no text of its own:
 * every label comes from the page, translated by WordPress).
 *
 * @license GPL-2.0-or-later
 */
( function () {
	'use strict';

	// The colour picker of WordPress for the accent colour of the e-mails, where its script runs;
	// without it the field stays a plain field for "#rrggbb".
	if ( window.jQuery && window.jQuery.fn && window.jQuery.fn.wpColorPicker ) {
		window.jQuery( '[data-tuurio-id-color]' ).wpColorPicker();
	}

	// The preview of the end of every e-mail follows the fields of the sender details and of the
	// address of the imprint as they are typed into (ANF-KERN-742 (d)); the text is cut as the e-mails
	// cut it: at most ten lines, empty lines at the edges dropped.
	document.querySelectorAll( '[data-tuurio-id-sender-preview]' ).forEach( function ( preview ) {
		var field = document.getElementById( preview.getAttribute( 'data-tuurio-id-sender-preview' ) );
		if ( ! field ) {
			return;
		}
		var fallback = preview.getAttribute( 'data-tuurio-id-sender-default' ) || '';
		var sync = function () {
			var lines = field.value.replace( /\r\n?/g, '\n' ).slice( 0, 1000 ).split( '\n' ).slice( 0, 10 );
			var text = lines.join( '\n' ).trim();
			preview.textContent = text === '' ? fallback : text;
		};
		field.addEventListener( 'input', sync );
	} );
	document.querySelectorAll( '[data-tuurio-id-imprint-preview]' ).forEach( function ( preview ) {
		var field = document.getElementById( preview.getAttribute( 'data-tuurio-id-imprint-preview' ) );
		if ( ! field ) {
			return;
		}
		field.addEventListener( 'input', function () {
			preview.hidden = field.value.trim().indexOf( 'https://' ) !== 0;
		} );
	} );

	// The field of the imprint: an entry without a scheme gets "https://" in front, as the core reads
	// it, and an address that is not a page of this website is named below the field as soon as the
	// field is left (ANF-KERN-616 (3), ANF-KERN-742 (e)). The sentence is the core's, written hidden by
	// the page; the core checks again when the form is saved.
	var imprintFits = function ( value, base ) {
		try {
			var entered = new URL( value );
			var own = new URL( base );
			return entered.protocol === 'https:' && entered.host === own.host && entered.pathname.indexOf( own.pathname ) === 0;
		} catch ( unreadable ) {
			return false;
		}
	};
	document.querySelectorAll( '[data-tuurio-id-imprint]' ).forEach( function ( field ) {
		var base = field.getAttribute( 'data-tuurio-id-imprint' ) || '';
		var error = document.getElementById( field.id + '-error' );
		field.addEventListener( 'change', function () {
			var value = field.value.trim();
			// A colon followed only by digits up to the path, the query or the end is the port of a host,
			// not a scheme, as CoreSettings::imprintAddress() reads it.
			if ( value !== '' && ! /^[A-Za-z][A-Za-z0-9+.-]*:(?![0-9]+(?:[\/?#]|$))/.test( value ) ) {
				value = 'https://' + value.replace( /^\/+/, '' );
			}
			if ( value !== field.value ) {
				field.value = value;
				field.dispatchEvent( new Event( 'input' ) );
			}
			var fits = value === '' || imprintFits( value, base );
			if ( error ) {
				error.hidden = fits;
			}
			if ( fits ) {
				field.removeAttribute( 'aria-invalid' );
			} else {
				field.setAttribute( 'aria-invalid', 'true' );
			}
		} );
	} );

	// The media library's dialog for the logo: choose an image or upload one; the image taken joins the
	// choice of the field and is chosen there. Labels come from the page.
	document.querySelectorAll( '[data-tuurio-id-media]' ).forEach( function ( button ) {
		var select = document.getElementById( button.getAttribute( 'data-tuurio-id-media' ) );
		if ( ! select || ! window.wp || ! window.wp.media ) {
			return;
		}
		var frame = null;
		button.hidden = false;
		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( ! frame ) {
				frame = window.wp.media( {
					title: button.getAttribute( 'data-tuurio-id-media-title' ) || button.textContent,
					button: { text: button.getAttribute( 'data-tuurio-id-media-choose' ) || button.textContent },
					library: { type: [ 'image/png', 'image/jpeg' ] },
					multiple: false,
				} );
				frame.on( 'select', function () {
					var chosen = frame.state().get( 'selection' ).first();
					if ( ! chosen ) {
						return;
					}
					var image = chosen.toJSON();
					var value = String( image.id );
					var status = document.getElementById( select.id + '-media-status' );
					if ( status ) {
						status.textContent = '';
					}
					// The logo is a PNG or JPEG image up to the size the page names, the core's limit
					// (ANF-KERN-616); another one is not taken, and the page says why.
					var largest = parseInt( button.getAttribute( 'data-tuurio-id-media-max' ), 10 ) || 0;
					if ( [ 'image/png', 'image/jpeg' ].indexOf( image.mime ) < 0 || ! image.filesizeInBytes || image.filesizeInBytes > largest ) {
						if ( status ) {
							status.textContent = button.getAttribute( 'data-tuurio-id-media-refused' ) || '';
						}
						return;
					}
					var option = null;
					Array.prototype.forEach.call( select.options, function ( candidate ) {
						if ( candidate.value === value ) {
							option = candidate;
						}
					} );
					if ( ! option ) {
						option = document.createElement( 'option' );
						option.value = value;
						option.textContent = ( image.title || '' ) + ' (' + ( image.filename || '' ) + ')';
						select.appendChild( option );
					}
					select.value = value;
					select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				} );
			}
			frame.open();
		} );
	} );

	document.querySelectorAll( '[data-tuurio-id-copy]' ).forEach( function ( button ) {
		var source = document.getElementById( button.getAttribute( 'data-tuurio-id-copy' ) );
		if ( ! source || ! navigator.clipboard ) {
			return;
		}
		button.hidden = false;
		button.addEventListener( 'click', function () {
			navigator.clipboard.writeText( source.textContent ).then( function () {
				var done = button.getAttribute( 'data-tuurio-id-done' );
				button.textContent = done;
				if ( window.wp && window.wp.a11y ) {
					window.wp.a11y.speak( done );
				}
			} );
		} );
	} );

	/*
	 * The guided setup (UC-01 step 3, ANF-KERN-602 (c), (d)): Tuurio opens in a window of its own, the
	 * setup page stays and asks by itself, at Tuurio's pace, through the plugin's own "Continue" form;
	 * "Check now" asks the same way without leaving the page. Each answer is the setup page itself:
	 * while it still shows the open run, its part replaces the one on the page (with a new protection
	 * value) and the window follows a new address at Tuurio; once it shows another step or a message,
	 * the window closes and the page goes there. Without the script, or with the window blocked, the
	 * page works as before with "Continue".
	 *
	 * The window keeps its link back to this tab: a window whose link was cut cannot be closed from
	 * here, and after a reload it cannot be found again. While the run is open a page in that window
	 * could therefore lead this tab elsewhere; the requirement accepts that for the run's duration, and
	 * the page shows the run's sign at every step, so that a copy can be told apart. The tab notes that
	 * it opened the window; after a reload the page finds the window again by its name, and a setup page
	 * without an open run (connected, cancelled, expired) closes it.
	 */
	var guidedName = 'tuurio-id-guided';
	var guidedWindow = null;
	// Set for this tab when the page closed Tuurio's window itself, read once by the next page: there
	// the hint that the tab can be closed is not needed. A mark older than a minute is not trusted.
	var closedMark = 'tuurio-id-guided-closed';
	// Set for this tab while the window of the guided way is open, so that the page looks for it after
	// a reload; a mark older than an hour, longer than any run, is not trusted.
	var openMark = 'tuurio-id-guided-window';

	function markClosed() {
		try {
			window.sessionStorage.setItem( closedMark, String( Date.now() ) );
		} catch ( e ) {}
	}

	function closedByThisPage() {
		var at = 0;
		try {
			at = parseInt( window.sessionStorage.getItem( closedMark ), 10 ) || 0;
			window.sessionStorage.removeItem( closedMark );
		} catch ( e ) {
			at = 0;
		}
		return at > 0 && Date.now() - at < 60000;
	}

	function markOpen( open ) {
		try {
			if ( open ) {
				window.sessionStorage.setItem( openMark, String( Date.now() ) );
			} else {
				window.sessionStorage.removeItem( openMark );
			}
		} catch ( e ) {}
	}

	// Finds the window this tab opened, after a reload, by its name. Without such a window the browser
	// gives nothing (a search without a click is blocked) or a new empty window, which is closed at
	// once; a window at Tuurio cannot be read from here, and that is the one.
	function findGuidedWindow() {
		var at = 0;
		var found = null;
		try {
			at = parseInt( window.sessionStorage.getItem( openMark ), 10 ) || 0;
		} catch ( e ) {
			at = 0;
		}
		if ( at <= 0 || Date.now() - at > 3600000 ) {
			markOpen( false );
			return null;
		}
		try {
			found = window.open( '', guidedName );
		} catch ( e ) {
			found = null;
		}
		if ( ! found ) {
			return null;
		}
		try {
			if ( 'about:blank' === found.location.href ) {
				found.close();
				markOpen( false );
				return null;
			}
		} catch ( e ) {}
		return found;
	}

	// A setup page without an open run ends the window of the run, also after a reload; a page with an
	// open run takes it up again.
	if ( document.querySelector( '.tuurio-id-setup' ) ) {
		guidedWindow = findGuidedWindow();
		if ( ! document.getElementById( 'tuurio-id-guided-run' ) ) {
			closeGuidedWindow();
		}
	}

	if ( closedByThisPage() ) {
		document.querySelectorAll( '.tuurio-id-guided-close-hint' ).forEach( function ( hint ) {
			hint.hidden = true;
		} );
	}

	// The forms of WordPress carry a field named "action", and a field of a form hides the form's
	// property of the same name ("action", "target", "method", "submit"); so the script reads and
	// writes the attributes, never the properties. A form without an address goes to this page.
	function formAddress( form ) {
		return form.getAttribute( 'action' ) || window.location.href;
	}

	// Opens the window empty, from the click and before any request goes out, so that the browser
	// allows it; the window keeps its link back to this tab, so that this page can close it.
	function openGuidedWindow() {
		var opened = null;
		try {
			opened = window.open( '', guidedName );
		} catch ( e ) {
			opened = null;
		}
		if ( opened ) {
			markOpen( true );
		}
		return opened;
	}

	function leadGuidedWindow( address ) {
		if ( ! guidedWindow || guidedWindow.closed ) {
			guidedWindow = openGuidedWindow();
		}
		if ( ! guidedWindow ) {
			return false;
		}
		try {
			guidedWindow.location.replace( address );
			return true;
		} catch ( e ) {
			return false;
		}
	}

	function guidedPage( html ) {
		return new DOMParser().parseFromString( html, 'text/html' );
	}

	function closeGuidedWindow() {
		if ( guidedWindow && ! guidedWindow.closed ) {
			try {
				guidedWindow.close();
				markClosed();
			} catch ( e ) {}
		}
		guidedWindow = null;
		markOpen( false );
	}

	// Shows the time left from the run's end the server named, measured against the server's clock
	// (ANF-KERN-602 (d)); shortly before the end the hint to hurry appears.
	function countDown( run ) {
		var shown = run.querySelector( '.tuurio-id-guided-remaining' );
		var until = parseInt( run.getAttribute( 'data-valid-until' ), 10 );
		var now = parseInt( run.getAttribute( 'data-now' ), 10 );
		if ( ! shown || ! until || ! now || run.hasAttribute( 'data-tuurio-id-counting' ) ) {
			return;
		}
		run.setAttribute( 'data-tuurio-id-counting', '' );
		var offset = now * 1000 - Date.now();
		var soon = run.querySelector( '.tuurio-id-guided-soon' );
		var template = shown.getAttribute( 'data-template' ) || '%s';
		shown.hidden = false;
		var tick = function () {
			if ( ! run.isConnected ) {
				return;
			}
			var left = Math.max( 0, Math.round( ( until * 1000 - ( Date.now() + offset ) ) / 1000 ) );
			shown.textContent = template.replace( '%s', Math.floor( left / 60 ) + ':' + ( '0' + ( left % 60 ) ).slice( -2 ) );
			if ( soon ) {
				soon.hidden = left > 120;
			}
			if ( left > 0 ) {
				window.setTimeout( tick, 1000 );
			}
		};
		tick();
	}

	// Puts the messages of the answer (the notices of the setup page outside the run) into the run's
	// place for them, so that a refusal is seen instead of a page that only seems to wait. Tells
	// whether one of them is an error or a warning.
	function adoptMessages( page, run ) {
		var slot = run.querySelector( '.tuurio-id-guided-messages' );
		var failed = false;
		if ( slot ) {
			slot.textContent = '';
		}
		page.querySelectorAll( '.tuurio-id-setup > .notice' ).forEach( function ( notice ) {
			if ( notice.classList.contains( 'notice-error' ) || notice.classList.contains( 'notice-warning' ) ) {
				failed = true;
			}
			if ( slot ) {
				slot.appendChild( document.importNode( notice, true ) );
			}
		} );
		return failed;
	}

	// After three failed requests in a row the page stops asking by itself and says so; "Check now"
	// stays, so the administrator goes on by hand (ANF-KERN-501).
	function stall( run ) {
		var stalled = run.querySelector( '.tuurio-id-guided-stalled' );
		var note = run.querySelector( '.tuurio-id-guided-auto' );
		var manual = run.querySelector( '.tuurio-id-guided-manual' );
		if ( stalled ) {
			stalled.hidden = false;
		}
		if ( note ) {
			note.hidden = true;
		}
		if ( manual ) {
			manual.hidden = false;
		}
	}

	function watchRun( run, failures ) {
		var form = run.querySelector( 'form[data-tuurio-id-guided-poll]' );
		var link = run.querySelector( '[data-tuurio-id-guided-open]' );
		var note = run.querySelector( '.tuurio-id-guided-auto' );
		var manual = run.querySelector( '.tuurio-id-guided-manual' );
		failures = failures || 0;
		if ( ! form || ! window.fetch || ! window.DOMParser || ! window.URLSearchParams ) {
			return;
		}
		countDown( run );
		// "Check now" asks at once, the same way, and the page stays: a reload would lose the window.
		if ( ! form.hasAttribute( 'data-tuurio-id-watched' ) ) {
			form.setAttribute( 'data-tuurio-id-watched', '' );
			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				window.clearTimeout( run.tuurioIdTimer );
				ask( run, 0 );
			} );
		}
		if ( failures >= 3 ) {
			stall( run );
			return;
		}
		if ( note ) {
			note.hidden = false;
		}
		// The page asks by itself, so the hint to check by hand would contradict it.
		if ( manual ) {
			manual.hidden = true;
		}
		if ( link && ! link.hasAttribute( 'data-tuurio-id-watched' ) ) {
			link.setAttribute( 'data-tuurio-id-watched', '' );
			link.addEventListener( 'click', function ( event ) {
				if ( leadGuidedWindow( link.href ) ) {
					event.preventDefault();
				}
			} );
		}
		var seconds = Math.max( 3, parseInt( run.getAttribute( 'data-interval' ), 10 ) || 3 );
		run.tuurioIdTimer = window.setTimeout( function () {
			ask( run, failures );
		}, seconds * 1000 );
	}

	// Asks once through the run's "Continue" form. One request at a time: Tuurio is asked one after the
	// other (ANF-KERN-602 (d)), so a click while a request is out waits for its answer.
	function ask( run, failures ) {
		var form = run.querySelector( 'form[data-tuurio-id-guided-poll]' );
		var link = run.querySelector( '[data-tuurio-id-guided-open]' );
		if ( ! form || run.tuurioIdAsking || ! run.isConnected ) {
			return;
		}
		run.tuurioIdAsking = true;
		// Sent as a plain form (application/x-www-form-urlencoded), the format the core reads; a
		// FormData body would go as multipart/form-data and be refused every time.
		window.fetch( formAddress( form ), { method: 'POST', body: new URLSearchParams( new FormData( form ) ), credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				// An error page of the server is no answer of the setup: ask again at the same pace.
				throw new Error( 'status ' + response.status );
			}
			return response.text().then( function ( html ) {
				return { url: response.url, page: guidedPage( html ) };
			} );
		} ).then( function ( answer ) {
			run.tuurioIdAsking = false;
			if ( ! run.isConnected ) {
				return;
			}
			var next = answer.page.getElementById( 'tuurio-id-guided-run' );
			if ( ! next ) {
				closeGuidedWindow();
				window.location.replace( answer.url );
				return;
			}
			var nextLink = next.querySelector( '[data-tuurio-id-guided-open]' );
			if ( nextLink && link && nextLink.href !== link.href && guidedWindow && ! guidedWindow.closed ) {
				leadGuidedWindow( nextLink.href );
			}
			var adopted = document.importNode( next, true );
			var failed = adoptMessages( answer.page, adopted );
			run.replaceWith( adopted );
			watchRun( adopted, failed ? failures + 1 : 0 );
		} ).catch( function () {
			run.tuurioIdAsking = false;
			// One unanswered request is not a failed setup: ask again at the same pace, and after
			// three in a row say so.
			if ( run.isConnected ) {
				watchRun( run, failures + 1 );
			}
		} );
	}

	function awaitRun( address, attempts ) {
		window.fetch( address, { credentials: 'same-origin' } ).then( function ( response ) {
			return response.ok ? response.text() : '';
		} ).then( function ( html ) {
			var run = guidedPage( html ).getElementById( 'tuurio-id-guided-run' );
			var current = document.querySelector( '.tuurio-id-setup' );
			if ( run && current ) {
				var fresh = guidedPage( html ).querySelector( '.tuurio-id-setup' );
				current.replaceWith( document.importNode( fresh || run, true ) );
				var adopted = document.getElementById( 'tuurio-id-guided-run' );
				if ( adopted ) {
					watchRun( adopted );
				}
				return;
			}
			var same = null;
			try {
				same = guidedWindow && ! guidedWindow.closed && guidedWindow.location.origin === window.location.origin ? guidedWindow.location.href : null;
			} catch ( e ) {
				same = null;
			}
			if ( same && 'about:blank' !== same ) {
				// The start ended on a page of this website, with its message: show it here.
				closeGuidedWindow();
				window.location.replace( same );
				return;
			}
			if ( attempts > 0 ) {
				window.setTimeout( function () {
					awaitRun( address, attempts - 1 );
				}, 2000 );
			} else {
				window.location.replace( address );
			}
		} ).catch( function () {
			window.location.replace( address );
		} );
	}

	document.querySelectorAll( 'form[data-tuurio-id-guided-start]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function () {
			if ( ! window.fetch || ! window.DOMParser ) {
				return;
			}
			guidedWindow = openGuidedWindow();
			if ( ! guidedWindow ) {
				// Blocked: the start goes on in this tab, as without the script.
				return;
			}
			form.setAttribute( 'target', guidedName );
			window.setTimeout( function () {
				awaitRun( form.getAttribute( 'data-tuurio-id-guided-start' ), 15 );
			}, 1500 );
		} );
	} );

	var openRun = document.getElementById( 'tuurio-id-guided-run' );
	if ( openRun ) {
		watchRun( openRun );
	}

	// The field of the tenant domain: "https://" stands in front of it, so a pasted one is taken away,
	// as are spaces at the edges, and the host name is written in lower case, as the core does it. A
	// character that does not belong to a domain is not deleted: the field says so at once, because a
	// deleted character would turn a typing mistake into another address. The core checks every entry
	// again; this only says it sooner. The field shows one message at a time: the sentence names the
	// character that does not belong, an underscore gets the hint that this may be the name of the
	// client, and the message the server wrote gives way, because it speaks of an entry that is being
	// changed.
	document.querySelectorAll( '[data-tuurio-id-tenant-domain]' ).forEach( function ( field ) {
		var note = document.getElementById( field.id + '-format' );
		var fromServer = document.getElementById( field.id + '-error' );
		var sentence = function ( host ) {
			var found = /[^a-z0-9.:-]/.exec( host );
			var named = field.getAttribute( 'data-tuurio-id-tenant-character' );
			var underscore = field.getAttribute( 'data-tuurio-id-tenant-underscore' );
			if ( found && found[ 0 ] === '_' && underscore ) {
				return underscore;
			}
			if ( found && ! /\s/.test( found[ 0 ] ) && named ) {
				return named.replace( '%s', found[ 0 ] );
			}
			return field.getAttribute( 'data-tuurio-id-tenant-domain' ) || '';
		};
		var tidy = function ( finished, changed ) {
			var before = field.value;
			var value = before.replace( /^\s+/, '' ).replace( /^https:\/\//i, '' );
			if ( finished ) {
				value = value.replace( /[\s\/]+$/, '' );
			}
			var slash = value.indexOf( '/' );
			value = slash < 0 ? value.toLowerCase() : value.slice( 0, slash ).toLowerCase() + value.slice( slash );
			if ( value !== before ) {
				var caret = field.selectionStart;
				field.value = value;
				if ( ! finished && typeof caret === 'number' ) {
					caret = Math.max( 0, caret - ( before.length - value.length ) );
					try {
						field.setSelectionRange( caret, caret );
					} catch ( error ) {
						// A field that does not support a selection keeps its caret.
					}
				}
			}
			var host = slash < 0 ? value : value.slice( 0, slash );
			var path = slash < 0 ? '' : value.slice( slash );
			var checked = finished ? host : host.replace( /\s+$/, '' );
			var wrong = ! /^[a-z0-9.:-]*$/.test( checked ) || ! /^[A-Za-z0-9._~!$&'()*+,;=:@%\/-]*$/.test( path );
			if ( note ) {
				note.textContent = wrong ? sentence( checked ) : '';
				note.hidden = ! wrong;
			}
			if ( fromServer && ( wrong || changed ) ) {
				fromServer.hidden = true;
			}
			if ( wrong ) {
				field.setAttribute( 'aria-invalid', 'true' );
			} else if ( ! fromServer || fromServer.hidden ) {
				field.removeAttribute( 'aria-invalid' );
			}
		};
		field.addEventListener( 'input', function () {
			tidy( false, true );
		} );
		field.addEventListener( 'change', function () {
			tidy( true, false );
		} );
		field.addEventListener( 'blur', function () {
			tidy( true, false );
		} );
	} );

	/*
	 * The settings as a file (UC-07): one button chooses the file and imports it at once. The field and
	 * its own button stay for a browser without the script.
	 */
	document.querySelectorAll( '[data-tuurio-id-pick]' ).forEach( function ( field ) {
		var form = field.form;
		var button = form ? form.querySelector( '[data-tuurio-id-pick-button]' ) : null;
		var plain = field.closest( '.tuurio-id-file-plain' );
		if ( ! form || ! button || ! plain ) {
			return;
		}
		// The field and its button leave the page and the order of the keyboard; the visible button is
		// a real button that opens the choice of a file (ANF-KERN-612).
		plain.hidden = true;
		button.hidden = false;
		button.addEventListener( 'click', function () {
			field.click();
		} );
		field.addEventListener( 'change', function () {
			if ( field.files && field.files.length > 0 ) {
				form.submit();
			}
		} );
	} );

	document.querySelectorAll( '[data-tuurio-id-requires]' ).forEach( function ( button ) {
		var box = document.getElementById( button.getAttribute( 'data-tuurio-id-requires' ) );
		if ( ! box ) {
			return;
		}
		var sync = function () {
			button.disabled = ! box.checked;
		};
		box.addEventListener( 'change', sync );
		sync();
	} );
}() );
