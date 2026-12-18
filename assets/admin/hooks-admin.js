/**
 * Hooks admin list: enable/disable, delete, copy hook name.
 *
 * @param $
 * @package
 * @since   1.0.0
 */
( function ( $ ) {
	'use strict';

	let copyTimer = null;

	function config() {
		return window.aegisHooksList || {};
	}

	function copyText( text ) {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			const input = document.createElement( 'textarea' );
			input.value = text;
			input.setAttribute( 'readonly', '' );
			input.style.position = 'absolute';
			input.style.left = '-9999px';
			document.body.appendChild( input );
			input.select();

			try {
				document.execCommand( 'copy' );
				resolve();
			} catch ( error ) {
				reject( error );
			} finally {
				document.body.removeChild( input );
			}
		} );
	}

	function statusMarkup( enabled, postStatusLabel, published ) {
		const strings = config();

		if ( ! enabled ) {
			return (
				'<span class="aegis-ui-pill">' +
				$( '<div>' )
					.text( strings.disabledLabel || 'Disabled' )
					.html() +
				'</span>'
			);
		}

		return (
			'<span class="aegis-ui-pill aegis-ui-pill--' +
			( published ? 'ok' : 'warn' ) +
			'">' +
			$( '<div>' ).text( postStatusLabel ).html() +
			'</span>'
		);
	}

	/**
	 * Message in the corner of the screen (Aegis admin kit).
	 *
	 * @param {Element} el      Element on the Hooks screen.
	 * @param {string}  message Text.
	 * @param {string}  type    success or error.
	 */
	function notify( el, message, type ) {
		if ( window.aegisUI && message ) {
			window.aegisUI.toast( el, message, type );
		}
	}

	$( document ).on( 'click', '.aegis-hooks-copy', function () {
		const $button = $( this );
		const text = $button.attr( 'data-copy' ) || '';
		const strings = config();

		if ( ! text ) {
			return;
		}

		copyText( text )
			.then( function () {
				const $icon = $button.find( '.dashicons' );
				$button.addClass( 'is-copied' );
				$button.attr( 'title', strings.copied || 'Copied' );
				$icon
					.removeClass( 'dashicons-clipboard' )
					.addClass( 'dashicons-yes' );

				window.clearTimeout( copyTimer );
				copyTimer = window.setTimeout( function () {
					$button.removeClass( 'is-copied' );
					$button.attr(
						'title',
						strings.copyHook || 'Copy hook name'
					);
					$icon
						.removeClass( 'dashicons-yes' )
						.addClass( 'dashicons-clipboard' );
				}, 2000 );
			} )
			.catch( function () {
				/* Clipboard may be blocked; leave the name visible to copy manually. */
			} );
	} );

	$( document ).on( 'change', '.aegis-hook-enabled-toggle', function () {
		const $toggle = $( this );
		const $row = $toggle.closest( 'tr' );
		const enabled = $toggle.is( ':checked' );
		const strings = config();

		if ( ! strings.nonce ) {
			return;
		}

		$toggle.prop( 'disabled', true );

		$.post( window.ajaxurl, {
			action: 'aegis_toggle_hook_instance',
			nonce: strings.nonce,
			post_id: $row.data( 'post-id' ),
			enabled: enabled ? 1 : 0,
		} )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					$toggle.prop( 'checked', ! enabled );
					notify( $toggle[ 0 ], strings.toggleError, 'error' );
					return;
				}

				notify(
					$toggle[ 0 ],
					enabled ? strings.enabled : strings.disabled,
					'success'
				);
				$row.find( '.aegis-hooks-status' ).html(
					statusMarkup(
						enabled,
						String( $row.data( 'post-status-label' ) || '' ),
						String( $row.data( 'published' ) ) === '1'
					)
				);
			} )
			.fail( function () {
				$toggle.prop( 'checked', ! enabled );
				notify( $toggle[ 0 ], strings.toggleError, 'error' );
			} )
			.always( function () {
				$toggle.prop( 'disabled', false );
			} );
	} );

	$( document ).on( 'click', '.aegis-hook-delete', function () {
		const $button = $( this );
		const $row = $button.closest( 'tr' );
		const strings = config();

		if ( ! strings.nonce ) {
			return;
		}

		if (
			! window.confirm(
				strings.confirmDelete || 'Move this hook pattern to Trash?'
			)
		) {
			return;
		}

		$button.prop( 'disabled', true );

		$.post( window.ajaxurl, {
			action: 'aegis_delete_hook_instance',
			nonce: strings.nonce,
			post_id: $row.data( 'post-id' ),
		} )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					$button.prop( 'disabled', false );
					notify( $button[ 0 ], strings.deleteError, 'error' );
					return;
				}

				notify( $button[ 0 ], strings.deleted, 'success' );
				$row.remove();

				if ( $( '.aegis-hooks-list tbody tr' ).length === 0 ) {
					if ( typeof window.aegisReloadAdmin === 'function' ) {
						window.aegisReloadAdmin();
					} else {
						window.location.reload();
					}
				}
			} )
			.fail( function () {
				$button.prop( 'disabled', false );
				notify( $button[ 0 ], strings.deleteError, 'error' );
			} );
	} );
} )( jQuery );
