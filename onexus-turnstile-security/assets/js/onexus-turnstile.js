/* Onexus Turnstile: explicit rendering, AJAX-safe. */
( function () {
	'use strict';

	var cfg = window.onexusTurnstile || {};

	function renderAll() {
		if ( ! window.turnstile ) {
			return;
		}
		document.querySelectorAll( '.onexus-turnstile:not([data-rendered])' ).forEach( function ( el ) {
			el.setAttribute( 'data-rendered', '1' );
			var block = 'wc_block' === el.getAttribute( 'data-action' );
			window.turnstile.render( el, {
				callback: block ? setBlockData : undefined,
				'expired-callback': block ? function () { setBlockData( '' ); } : undefined,
				sitekey: cfg.sitekey,
				theme: cfg.theme,
				size: cfg.size,
				appearance: cfg.appearance,
				language: cfg.language,
				action: el.getAttribute( 'data-action' )
			} );
		} );
	}

	// Tokens work once, so get a new one after an AJAX submission.
	function reset( root ) {
		if ( ! window.turnstile ) {
			return;
		}
		( root || document ).querySelectorAll( '.onexus-turnstile[data-rendered]' ).forEach( function ( el ) {
			window.turnstile.reset( el );
		} );
	}

	function setBlockData( token ) {
		var store = window.wp && window.wp.data && window.wp.data.dispatch( 'wc/store/checkout' );
		if ( ! store ) {
			return;
		}
		var hp = document.querySelector( '#onexus-block input[name="onexus_hp"]' );
		var data = { token: token, hp: hp ? hp.value : '' };
		if ( store.setExtensionData ) {
			store.setExtensionData( 'onexus-turnstile', data );
		} else {
			store.__internalSetExtensionData( 'onexus-turnstile', data );
		}
	}

	// The block checkout is drawn by React, so the widget is inserted once it appears.
	function addBlockWidget() {
		var actions = cfg.block && document.querySelector( '.wc-block-checkout__actions' );
		if ( ! actions || document.getElementById( 'onexus-block' ) ) {
			return;
		}
		var box = document.createElement( 'div' );
		box.id = 'onexus-block';
		box.innerHTML = '<div class="onexus-turnstile" data-action="wc_block"></div>' +
			'<div class="onexus-hp" aria-hidden="true"><input type="text" name="onexus_hp" tabindex="-1" autocomplete="off"></div>';
		actions.parentNode.insertBefore( box, actions );
	}

	// Tokens work once: get a new one when the block checkout request fails.
	function watchBlockCheckout() {
		if ( ! cfg.block || ! window.fetch ) {
			return;
		}
		var nativeFetch = window.fetch;
		window.fetch = function ( input, init ) {
			var request = nativeFetch.apply( this, arguments );
			var url = String( input && input.url ? input.url : input );
			var method = String( ( init && init.method ) || ( input && input.method ) || 'GET' ).toUpperCase();
			if ( 'POST' === method && /wc\/store(\/v1)?\/checkout/.test( url.replace( /%2F/gi, '/' ) ) ) {
				var renew = function () {
					setBlockData( '' );
					reset( document.getElementById( 'onexus-block' ) || document );
				};
				request.then( function ( response ) {
					if ( ! response.ok ) {
						renew();
					}
				}, renew );
			}
			return request;
		};
	}

	window.onexusTurnstileLoad = function () {
		addBlockWidget();
		renderAll();
		watchBlockCheckout();
		// Forms added later: popups, checkout refresh, etc.
		new MutationObserver( function () {
			addBlockWidget();
			renderAll();
		} ).observe( document.body, { childList: true, subtree: true } );
	};

	// Contact Form 7.
	document.addEventListener( 'wpcf7submit', function ( e ) {
		reset( e.target );
	} );

	// WooCommerce checkout and AJAX form plugins use jQuery.
	var ajaxActions = [ 'elementor_pro_forms_send_form', 'wpforms_submit', 'fluentform_submit', 'forminator_submit_form_custom-forms' ];
	document.addEventListener( 'DOMContentLoaded', function () {
		if ( ! window.jQuery ) {
			return;
		}
		window.jQuery( document.body ).on( 'checkout_error', function () {
			reset();
		} );
		window.jQuery( document ).on( 'ajaxComplete', function ( e, xhr, settings ) {
			var data = settings && settings.data;
			var action = '';
			if ( window.FormData && data instanceof window.FormData ) {
				action = data.get( 'action' );
			} else if ( 'string' === typeof data ) {
				action = new URLSearchParams( data ).get( 'action' );
			}
			if ( ajaxActions.indexOf( action ) !== -1 ) {
				reset();
			}
		} );
	} );
}() );
