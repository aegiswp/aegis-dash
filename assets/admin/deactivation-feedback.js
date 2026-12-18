/**
 * Deactivation feedback dialog on the Plugins screen.
 *
 * Clicking Deactivate on a registered Aegis plugin opens the dialog instead of
 * following the link. Skip follows the link; Send posts the answer, then follows
 * the link whether or not the send worked. Bulk deactivation is left alone.
 *
 * @package
 * @since   1.0.3
 */

/* global aegisDeactivationFeedback */

( function () {
	'use strict';

	const config = window.aegisDeactivationFeedback;
	const dialog = document.getElementById( 'aegis-deactivation-feedback' );

	if ( ! config || ! dialog || typeof dialog.showModal !== 'function' ) {
		return;
	}

	const form = dialog.querySelector( 'form' );
	const title = dialog.querySelector( '#aegis-feedback-title' );
	const send = dialog.querySelector( '[data-feedback="send"]' );
	const email = form.elements.aegis_feedback_email;
	let current = null;

	function selectedReason() {
		const checked = form.querySelector(
			'input[name="aegis_feedback_reason"]:checked'
		);
		return checked ? checked.value : '';
	}

	function reset() {
		form.reset();
		form.querySelectorAll( 'textarea[data-reason]' ).forEach( ( area ) => {
			area.hidden = true;
		} );
		email.hidden = true;
		send.disabled = true;
		send.textContent = send.dataset.label || send.textContent;
		dialog.querySelectorAll( 'button' ).forEach( ( button ) => {
			if ( button !== send ) {
				button.disabled = false;
			}
		} );
	}

	function open( basename, href ) {
		current = { basename, href };
		reset();
		title.textContent = config.title.replace(
			'%s',
			config.plugins[ basename ]
		);
		dialog.showModal();
	}

	function deactivate() {
		window.location.href = current.href;
	}

	document.querySelectorAll( 'tr[data-plugin]' ).forEach( ( row ) => {
		const basename = row.getAttribute( 'data-plugin' );
		const link = row.querySelector( '.deactivate a' );

		if (
			! link ||
			! Object.prototype.hasOwnProperty.call( config.plugins, basename )
		) {
			return;
		}

		link.addEventListener( 'click', ( event ) => {
			if (
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.button !== 0
			) {
				return;
			}

			event.preventDefault();
			open( basename, link.href );
		} );
	} );

	// Show the note field for the chosen reason only.
	form.addEventListener( 'change', ( event ) => {
		const target = event.target;

		if ( target.name === 'aegis_feedback_reason' ) {
			form.querySelectorAll( 'textarea[data-reason]' ).forEach(
				( area ) => {
					area.hidden = area.dataset.reason !== target.value;
				}
			);

			const area = form.querySelector(
				`textarea[data-reason="${ target.value }"]`
			);

			if ( area ) {
				area.focus();
			}

			send.disabled = false;
		}

		if ( target.name === 'aegis_feedback_contact' ) {
			email.hidden = ! target.checked;
		}
	} );

	dialog.addEventListener( 'click', ( event ) => {
		const action = event.target.closest( '[data-feedback]' );

		// A click on the backdrop closes the dialog.
		if ( event.target === dialog ) {
			dialog.close();
			return;
		}

		if ( ! action ) {
			return;
		}

		const which = action.dataset.feedback;

		if ( which === 'cancel' ) {
			dialog.close();
			return;
		}

		if ( which === 'skip' ) {
			deactivate();
			return;
		}

		const reason = selectedReason();

		if ( ! reason ) {
			return;
		}

		const area = form.querySelector(
			`textarea[data-reason="${ reason }"]`
		);
		const body = new window.URLSearchParams();

		body.set( 'action', 'aegis_deactivation_feedback' );
		body.set( 'nonce', config.nonce );
		body.set( 'plugin', current.basename );
		body.set( 'reason', reason );
		body.set( 'details', area ? area.value : '' );
		body.set(
			'site',
			form.elements.aegis_feedback_site.checked ? '1' : ''
		);
		body.set(
			'contact',
			form.elements.aegis_feedback_contact.checked ? '1' : ''
		);
		body.set( 'email', email.value );

		send.dataset.label = send.textContent;
		send.textContent = config.sending;
		dialog.querySelectorAll( 'button' ).forEach( ( button ) => {
			button.disabled = true;
		} );

		window
			.fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type':
						'application/x-www-form-urlencoded; charset=UTF-8',
				},
				body: body.toString(),
			} )
			.catch( () => null )
			.then( deactivate );
	} );
} )();
