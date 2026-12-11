/**
 * Aegis workspace shell: appearance and section list, remembered in this browser.
 */
( function () {
	'use strict';

	const body = document.body;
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

	sync();
} )();
