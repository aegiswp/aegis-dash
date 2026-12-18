/**
 * Google Maps API settings (Connectors → Google Maps).
 *
 * Depends on theme aegisAdmin localized on aegis-admin-settings.
 * @param $
 */
( function ( $ ) {
	'use strict';

	function showNotice( message, type ) {
		const host = document.querySelector(
			'.aegis-admin-page .aegis-ui-frame'
		);
		const text = $( '<div>' ).html( message ).text();

		if ( window.aegisUI && host ) {
			window.aegisUI.toast(
				host,
				text,
				type === 'error' ? 'error' : 'success'
			);
		} else if ( type === 'error' ) {
			window.alert( text ); // eslint-disable-line no-alert
		}
	}

	function secretFilled( value ) {
		return String( value || '' ).trim() !== '';
	}

	function syncGoogleMapsActionButtons() {
		const serverFilled = secretFilled(
			$( 'input[name="aegis_google_maps[server_api_key]"]' ).val()
		);

		$( '.aegis-test-google-maps' ).prop( 'disabled', ! serverFilled );
	}

	$( document ).ready( syncGoogleMapsActionButtons );

	$( document ).on(
		'input change',
		'input[name="aegis_google_maps[browser_api_key]"], input[name="aegis_google_maps[server_api_key]"]',
		syncGoogleMapsActionButtons
	);

	$( document ).on( 'aegis:connectors-save', function ( e, requests ) {
		const fields = $( '.aegis-google-maps-field' ).toArray();

		// Untouched credentials are not written again.
		if ( fields.every( ( el ) => el.value === el.defaultValue ) ) {
			return;
		}

		const settings = {};

		fields.forEach( ( el ) => {
			const match = el.name.match( /aegis_google_maps\[(\w+)\]/ );

			if ( match ) {
				// Always include the field so the server can preserve masked secrets.
				settings[ match[ 1 ] ] = el.value || '';
			}
		} );

		requests.push(
			$.post( aegisAdmin.ajaxUrl, {
				action: 'aegis_save_google_maps',
				nonce: aegisAdmin.nonce,
				settings,
			} ).done( function ( response ) {
				if ( response.success ) {
					fields.forEach( ( el ) => ( el.defaultValue = el.value ) );
				}
			} )
		);
	} );

	$( document ).on( 'click', '.aegis-test-google-maps', function ( e ) {
		e.preventDefault();
		const $btn = $( this );

		if ( typeof aegisAdmin === 'undefined' || $btn.prop( 'disabled' ) ) {
			return;
		}

		if (
			! secretFilled(
				$( 'input[name="aegis_google_maps[server_api_key]"]' ).val()
			)
		) {
			syncGoogleMapsActionButtons();
			return;
		}

		const originalHtml = $btn.html();
		const $label = $btn.find( '.aegis-button-label' );
		$btn.prop( 'disabled', true );

		if ( $label.length ) {
			$label.text( 'Testing...' );
		} else {
			$btn.text( 'Testing...' );
		}

		$.ajax( {
			url: aegisAdmin.ajaxUrl,
			type: 'POST',
			data: {
				action: 'aegis_test_google_maps',
				nonce: aegisAdmin.nonce,
			},
			success( response ) {
				if ( response.success ) {
					showNotice( response.data.message, 'success' );
				} else {
					showNotice(
						response.data.message || aegisAdmin.error,
						'error'
					);
				}
			},
			error() {
				showNotice( aegisAdmin.error, 'error' );
			},
			complete() {
				$btn.html( originalHtml );
				syncGoogleMapsActionButtons();
			},
		} );
	} );
} )( jQuery );
