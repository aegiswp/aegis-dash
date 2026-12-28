/**
 * Aegis workspace shell: appearance and section list, remembered in this browser.
 */
( function () {
	'use strict';

	const body = document.body;

	/*
	 * The panel's sticky #wpcontent is a stacking context, and WordPress prints the admin bar
	 * inside it, so the menu (z-index 9990) would paint over the bar's left side when the
	 * window scrolls. On the body, the bar takes part in the page's own stacking order again.
	 */
	function liftAdminBar() {
		const bar = document.getElementById( 'wpadminbar' );

		if ( bar && bar.parentElement !== body ) {
			body.append( bar );
		}
	}

	if ( body.classList.contains( 'aegis-no-topbar' ) ) {
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', liftAdminBar );
		} else {
			liftAdminBar();
		}
	}

	if ( ! body.classList.contains( 'aegis-shell' ) ) {
		return;
	}

	function remember( key, value ) {
		try {
			window.localStorage.setItem( key, value );
		} catch {}
	}

	try {
		body.classList.toggle(
			'is-dark',
			'dark' === window.localStorage.getItem( 'aegisAdminTheme' )
		);
		body.classList.toggle(
			'is-nav-closed',
			'1' === window.localStorage.getItem( 'aegisAdminNavClosed' )
		);
	} catch {}

	const theme = document.querySelector( '[data-aegis-app="theme"]' );
	const nav = document.querySelector( '[data-aegis-app="nav"]' );

	function sync() {
		if ( theme ) {
			theme.setAttribute(
				'aria-pressed',
				body.classList.contains( 'is-dark' )
			);
		}
		if ( nav ) {
			nav.setAttribute(
				'aria-expanded',
				! body.classList.contains( 'is-nav-closed' )
			);
		}
	}

	if ( theme ) {
		theme.addEventListener( 'click', function () {
			remember(
				'aegisAdminTheme',
				body.classList.toggle( 'is-dark' ) ? 'dark' : 'light'
			);
			sync();
		} );
	}

	if ( nav ) {
		nav.addEventListener( 'click', function () {
			remember(
				'aegisAdminNavClosed',
				body.classList.toggle( 'is-nav-closed' ) ? '1' : ''
			);
			sync();
		} );
	}

	/*
	 * A screen's sub-tabs, listed under its own entry. The originals stay where they are,
	 * hidden, because some screens bind their handlers to the form around them.
	 */
	function initSubsections() {
		const list = document.getElementById( 'aegis-app-sub' );
		const toggle = document.querySelector( '[data-aegis-app="sub"]' );
		const tabs = document.querySelectorAll(
			'#wpbody-content .aegis-ui-subnav'
		);

		// Several lists on one screen belong to their own panels; a page that names its own sections has them already.
		if (
			! list ||
			! toggle ||
			1 !== tabs.length ||
			list.classList.contains( 'aegis-app-sub--sections' )
		) {
			return;
		}

		const source = tabs[ 0 ];
		const pairs = Array.from(
			source.querySelectorAll( '.aegis-ui-subnav-item' )
		).map( function ( item ) {
			const link = document.createElement( 'a' );
			const label = document.createElement( 'span' );
			const copy = item.cloneNode( true );
			// Screens wrap their icon differently; it is the leading element that holds no text.
			const icon = copy.firstElementChild;

			link.href = item.getAttribute( 'href' ) || '#';
			link.title = item.textContent.trim().replace( /\s+/g, ' ' );
			if ( icon && ! icon.textContent.trim() ) {
				icon.classList.add( 'aegis-app-subicon' );
				link.append( icon );
			}
			label.append( ...copy.childNodes );
			link.append( label );
			link.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				item.click();
			} );
			list.append( link );

			return { item, link };
		} );

		if ( ! pairs.length ) {
			return;
		}

		function mirror() {
			pairs.forEach( function ( { item, link } ) {
				link.className = 'aegis-app-sublink';
				[ 'is-active', 'has-results', 'no-results' ].forEach(
					function ( state ) {
						link.classList.toggle(
							state,
							item.classList.contains( state )
						);
					}
				);
				link.hidden = item.hidden || 'none' === item.style.display;
				if ( item.classList.contains( 'is-active' ) ) {
					link.setAttribute( 'aria-current', 'true' );
				} else {
					link.removeAttribute( 'aria-current' );
				}
			} );
		}

		new window.MutationObserver( mirror ).observe( source, {
			subtree: true,
			attributeFilter: [ 'class', 'style', 'hidden' ],
		} );
		mirror();

		function setOpen( open ) {
			toggle.setAttribute( 'aria-expanded', open );
			list.classList.toggle( 'is-closed', ! open );
		}

		toggle.addEventListener( 'click', function () {
			const open = 'true' !== toggle.getAttribute( 'aria-expanded' );
			remember( 'aegisAdminSubClosed', open ? '' : '1' );
			setOpen( open );
		} );

		let closed = false;
		try {
			closed =
				'1' === window.localStorage.getItem( 'aegisAdminSubClosed' );
		} catch {}

		setOpen( ! closed );
		source.classList.add( 'is-in-sidebar' );
		source.closest( '.aegis-ui-split' )?.classList.add( 'has-sidebar-nav' );

		// Some screens keep their sub-tabs in a view that is not always on display.
		function follow() {
			const shown = source.parentElement.getClientRects().length > 0;
			toggle.hidden = ! shown;
			list.hidden = ! shown;
		}

		new window.MutationObserver( follow ).observe(
			document.getElementById( 'wpbody-content' ),
			{ subtree: true, attributeFilter: [ 'class', 'style', 'hidden' ] }
		);
		follow();
	}

	/*
	 * Sections a page named in the `aegis_admin_shell_screens` filter. The address hash
	 * (#section=id) is the source of truth, so a link or a reload lands on the same section.
	 * A click, or a change of the hash, tells the page with an `aegis:section` event on
	 * window: detail { page, id }. A page moves the highlight itself with
	 * window.aegisShell.setSection( id ), which does not fire the event.
	 */
	function initSections() {
		const list = document.getElementById( 'aegis-app-sub' );

		if (
			! list ||
			! list.classList.contains( 'aegis-app-sub--sections' )
		) {
			return;
		}

		const toggle = document.querySelector( '[data-aegis-app="sub"]' );
		const page = list.dataset.aegisPage || '';
		const links = Array.from(
			list.querySelectorAll( '[data-aegis-section-id]' )
		);
		const crumb = document.querySelector( '[data-aegis-crumb]' );
		const ids = links.map( function ( link ) {
			return link.dataset.aegisSectionId;
		} );
		let current = list.dataset.aegisSection || ids[ 0 ] || '';

		function fromHash() {
			const found = /(?:^#|&)section=([^&]+)/.exec(
				window.location.hash
			);
			const id = found ? decodeURIComponent( found[ 1 ] ) : '';

			return ids.includes( id ) ? id : '';
		}

		function show( id ) {
			current = id;
			list.dataset.aegisSection = id;
			links.forEach( function ( link ) {
				const on = link.dataset.aegisSectionId === id;

				link.classList.toggle( 'is-active', on );
				if ( on ) {
					link.setAttribute( 'aria-current', 'true' );
					if ( crumb ) {
						crumb.textContent = link.title;
					}
				} else {
					link.removeAttribute( 'aria-current' );
				}
			} );
		}

		function writeHash( id ) {
			const next = '#section=' + encodeURIComponent( id );

			if ( window.location.hash !== next ) {
				window.history.replaceState( null, '', next );
			}
		}

		function announce( id ) {
			window.dispatchEvent(
				new window.CustomEvent( 'aegis:section', {
					detail: { page, id },
				} )
			);
		}

		links.forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				const id = link.dataset.aegisSectionId;

				// Let a modified click open the address in a new tab.
				if (
					event.defaultPrevented ||
					event.metaKey ||
					event.ctrlKey ||
					event.shiftKey ||
					event.altKey ||
					0 !== event.button
				) {
					return;
				}

				event.preventDefault();
				if ( id !== current ) {
					show( id );
					writeHash( id );
					announce( id );
				}
			} );
		} );

		window.addEventListener( 'hashchange', function () {
			const id = fromHash();

			if ( id && id !== current ) {
				show( id );
				announce( id );
			}
		} );

		window.aegisShell = Object.assign( window.aegisShell || {}, {
			/**
			 * Highlight a section and keep the address in step. Fires no event.
			 *
			 * @param {string} id Section id.
			 * @return {boolean} False when the id is not one of the page's sections.
			 */
			setSection( id ) {
				if ( ! ids.includes( id ) ) {
					return false;
				}
				show( id );
				writeHash( id );
				return true;
			},
			/**
			 * The section on display.
			 *
			 * @return {string} Section id.
			 */
			getSection() {
				return current;
			},
		} );

		const fromAddress = fromHash();
		if ( fromAddress ) {
			show( fromAddress );
		}

		if ( toggle ) {
			const setOpen = function ( open ) {
				toggle.setAttribute( 'aria-expanded', open );
				list.classList.toggle( 'is-closed', ! open );
			};

			toggle.addEventListener( 'click', function () {
				const open = 'true' !== toggle.getAttribute( 'aria-expanded' );
				remember( 'aegisAdminSubClosed', open ? '' : '1' );
				setOpen( open );
			} );

			let closed = false;
			try {
				closed =
					'1' ===
					window.localStorage.getItem( 'aegisAdminSubClosed' );
			} catch {}
			setOpen( ! closed );
		}
	}

	sync();

	function init() {
		initSubsections();
		initSections();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
