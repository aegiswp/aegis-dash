/**
 * Modal block frontend: open/close and focus trap. Automatic triggers, show once, auto close and device
 * visibility come from Aegis Pro through the `aegis-modal-ready` and `aegis-modal-before-open` events.
 *
 * @package
 */
( function () {
	'use strict';

	const INIT_ATTR = 'data-aegis-modal-init';

	function focusable( dialog ) {
		return Array.from(
			dialog.querySelectorAll(
				'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
			)
		);
	}

	function openModal( instance ) {
		const dialog = instance.dialog;
		const config = instance.config;

		if ( ! dialog.hasAttribute( 'hidden' ) ) {
			return;
		}

		const proceed = instance.wrapper.dispatchEvent(
			new CustomEvent( 'aegis-modal-before-open', {
				bubbles: true,
				cancelable: true,
				detail: { modalId: config.modalId },
			} )
		);

		if ( ! proceed ) {
			return;
		}

		instance.previousFocus = document.activeElement;
		dialog.removeAttribute( 'hidden' );
		dialog.setAttribute( 'aria-hidden', 'false' );

		if ( config.preventScroll ) {
			document.body.style.overflow = 'hidden';
		}

		// Safari's Tab skips links and buttons without a tabindex, which lets focus walk out of the dialog.
		focusable( dialog ).forEach( function ( item ) {
			if ( ! item.hasAttribute( 'tabindex' ) ) {
				item.tabIndex = 0;
			}
		} );

		requestAnimationFrame( function () {
			const items = focusable( dialog );
			if ( items.length > 0 ) {
				items[ 0 ].focus();
			} else {
				dialog.focus();
			}
		} );

		if ( instance.trigger ) {
			instance.trigger.setAttribute( 'aria-expanded', 'true' );
		}

		instance.wrapper.dispatchEvent(
			new CustomEvent( 'aegis-modal-opened', {
				bubbles: true,
				detail: { modalId: config.modalId },
			} )
		);
	}

	function closeModal( instance ) {
		const dialog = instance.dialog;
		const config = instance.config;

		dialog.setAttribute( 'hidden', '' );
		dialog.setAttribute( 'aria-hidden', 'true' );

		if ( config.preventScroll ) {
			document.body.style.overflow = '';
		}

		if ( instance.trigger ) {
			instance.trigger.setAttribute( 'aria-expanded', 'false' );
		}

		if ( config.returnFocus && instance.previousFocus ) {
			instance.previousFocus.focus();
		}

		instance.wrapper.dispatchEvent(
			new CustomEvent( 'aegis-modal-closed', {
				bubbles: true,
				detail: { modalId: config.modalId },
			} )
		);
	}

	function onKeydown( event, instance ) {
		const dialog = instance.dialog;
		const config = instance.config;

		if ( event.key === 'Escape' && config.closeEsc ) {
			event.preventDefault();
			closeModal( instance );
			return;
		}

		if ( event.key !== 'Tab' || ! config.focusTrap ) {
			return;
		}

		const items = focusable( dialog );

		if ( items.length === 0 ) {
			return;
		}

		const first = items[ 0 ];
		const last = items[ items.length - 1 ];

		if ( event.shiftKey ) {
			if ( document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			}
			return;
		}

		if ( document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	function parseConfig( wrapper ) {
		return {
			modalId: wrapper.getAttribute( 'data-modal-id' ) || '',
			modalType: wrapper.getAttribute( 'data-modal-type' ) || 'popup',
			triggerType:
				wrapper.getAttribute( 'data-trigger-type' ) || 'button',
			animation: wrapper.getAttribute( 'data-animation' ) || 'fade',
			closeEsc: wrapper.getAttribute( 'data-close-esc' ) !== 'false',
			closeOverlay:
				wrapper.getAttribute( 'data-close-overlay' ) !== 'false',
			preventScroll:
				wrapper.getAttribute( 'data-prevent-scroll' ) !== 'false',
			focusTrap: wrapper.getAttribute( 'data-focus-trap' ) !== 'false',
			returnFocus:
				wrapper.getAttribute( 'data-return-focus' ) !== 'false',
		};
	}

	function initWrapper( wrapper ) {
		if ( wrapper.hasAttribute( INIT_ATTR ) ) {
			return;
		}

		wrapper.setAttribute( INIT_ATTR, '' );

		const config = parseConfig( wrapper );
		const dialog = wrapper.querySelector( '.aegis-modal' );
		const trigger = wrapper.querySelector( '.aegis-modal-trigger' );

		if ( ! dialog ) {
			return;
		}

		const instance = {
			wrapper,
			dialog,
			trigger,
			closeButtons: wrapper.querySelectorAll( '[data-close-modal]' ),
			config,
			previousFocus: null,
		};

		if ( trigger ) {
			trigger.addEventListener( 'click', function () {
				openModal( instance );
			} );
		}

		instance.closeButtons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				closeModal( instance );
			} );
		} );

		dialog.addEventListener( 'keydown', function ( event ) {
			onKeydown( event, instance );
		} );

		wrapper.addEventListener( 'aegis-modal-open', function () {
			openModal( instance );
		} );

		wrapper.addEventListener( 'aegis-modal-close', function () {
			closeModal( instance );
		} );

		wrapper.dispatchEvent(
			new CustomEvent( 'aegis-modal-ready', {
				bubbles: true,
				detail: {
					modalId: config.modalId,
					triggerType: config.triggerType,
				},
			} )
		);
	}

	function init() {
		document
			.querySelectorAll( '.aegis-modal-wrapper' )
			.forEach( initWrapper );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
