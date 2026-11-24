/**
 * Editor part of the block "Sign out" (UC-13, ANF-WP-305): registers the block, which WordPress
 * writes on the server; the editor shows a preview of the button.
 *
 * @license GPL-2.0-or-later
 */
( function ( blocks, element, blockEditor, i18n ) {
	'use strict';

	blocks.registerBlockType( 'tuurio-id/sign-out', {
		edit: function () {
			return element.createElement(
				'div',
				blockEditor.useBlockProps( { className: 'wp-block-buttons' } ),
				element.createElement(
					'span',
					{ className: 'wp-block-button__link wp-element-button' },
					i18n.__( 'Sign out', 'tuurio-id-passkey-login-sso-2fa' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.i18n );
