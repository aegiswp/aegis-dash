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

		// Several lists on one screen belong to their own panels.
		if ( ! list || ! toggle || 1 !== tabs.length ) {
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

	sync();

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initSubsections );
	} else {
		initSubsections();
	}
} )();
