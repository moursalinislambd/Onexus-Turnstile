/* Onexus Turnstile admin: show or hide a key field. */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest ? e.target.closest( '.ox-reveal' ) : null;
		if ( ! button ) {
			return;
		}
		var input = button.parentNode.querySelector( 'input' );
		var icon = button.querySelector( '.dashicons' );
		var show = 'password' === input.type;
		input.type = show ? 'text' : 'password';
		button.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
		if ( icon ) {
			icon.className = 'dashicons ' + ( show ? 'dashicons-hidden' : 'dashicons-visibility' );
		}
	} );
}() );
