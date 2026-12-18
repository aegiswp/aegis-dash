/**
 * Modals admin list: enable/disable, delete, copy ID / shortcode.
 *
 * @param $
 * @package
 * @since   1.0.0
 */
( function ( $ ) {
	'use strict';

	let copyTimer = null;

	function config() {
		return window.aegisModalsList || {};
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

	function statusMarkup(
		enabled,
		triggerEnabled,
		postStatusLabel,
		published
	) {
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

		if ( ! triggerEnabled ) {
			return (
				'<span class="aegis-ui-pill aegis-ui-pill--warn">' +
				$( '<div>' )
					.text( strings.triggerOffLabel || 'Trigger off' )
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
	 * @param {Element} el      Element on the Modals screen.
	 * @param {string}  message Text.
	 * @param {string}  type    success or error.
	 */
	function notify( el, message, type ) {
		if ( window.aegisUI && message ) {
			window.aegisUI.toast( el, message, type );
		}
	}

	$( document ).on( 'click', '.aegis-modals-copy', function () {
		const $button = $( this );
		const text = $button.attr( 'data-copy' ) || '';
		const defaultLabel = $button.attr( 'data-copy-label' ) || '';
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
						defaultLabel || strings.copyId || 'Copy modal ID'
					);
					$icon
						.removeClass( 'dashicons-yes' )
						.addClass( 'dashicons-clipboard' );
				}, 2000 );
			} )
			.catch( function () {
				/* Clipboard may be blocked; leave the value visible to copy manually. */
			} );
	} );

	$( document ).on( 'change', '.aegis-modal-enabled-toggle', function () {
		const $toggle = $( this );
		const $row = $toggle.closest( 'tr' );
		const enabled = $toggle.is( ':checked' );
		const strings = config();

		if ( ! strings.nonce ) {
			return;
		}

		$toggle.prop( 'disabled', true );

		$.post( window.ajaxurl, {
			action: 'aegis_toggle_modal',
			nonce: strings.nonce,
			post_id: $row.data( 'post-id' ),
			modal_id: $row.data( 'modal-id' ),
			block_index: $row.data( 'block-index' ),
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
				$row.find( '.aegis-modals-status' ).html(
					statusMarkup(
						enabled,
						String( $row.data( 'trigger-enabled' ) ) === '1',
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

	$( document ).on( 'click', '.aegis-modal-delete', function () {
		const $button = $( this );
		const $row = $button.closest( 'tr' );
		const strings = config();

		if ( ! strings.nonce ) {
			return;
		}

		if (
			! window.confirm(
				strings.confirmDelete || 'Delete this modal from the page?'
			)
		) {
			return;
		}

		$button.prop( 'disabled', true );

		$.post( window.ajaxurl, {
			action: 'aegis_delete_modal',
			nonce: strings.nonce,
			post_id: $row.data( 'post-id' ),
			modal_id: $row.data( 'modal-id' ),
			block_index: $row.data( 'block-index' ),
		} )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					$button.prop( 'disabled', false );
					notify( $button[ 0 ], strings.deleteError, 'error' );
					return;
				}

				notify( $button[ 0 ], strings.deleted, 'success' );
				$row.remove();

				if ( $( '.aegis-modals-list tbody tr' ).length === 0 ) {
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

	function chooser() {
		return document.getElementById( 'aegis-modals-chooser' );
	}

	function closeChooser() {
		const dialog = chooser();

		if ( dialog && dialog.open ) {
			dialog.close();
		}
	}

	$( document ).on( 'click', '.aegis-modals-add-new', function ( event ) {
		const dialog = chooser();

		if ( ! dialog || typeof dialog.showModal !== 'function' ) {
			return;
		}

		event.preventDefault();
		dialog.showModal();
	} );

	$( document ).on(
		'click',
		'.aegis-modals-chooser-close',
		function ( event ) {
			event.preventDefault();
			closeChooser();
		}
	);

	$( document ).on( 'click', '#aegis-modals-chooser', function ( event ) {
		if ( event.target === this ) {
			closeChooser();
		}
	} );
} )( jQuery );
