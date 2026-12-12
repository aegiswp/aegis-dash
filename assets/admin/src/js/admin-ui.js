/**
 * Aegis Admin UI — markup helpers shared by the add-on admin apps.
 *
 * Exposes window.aegisUI. Each helper returns an HTML string that matches
 * admin-ui.css and the PHP helpers in src/Admin/UI.php. Dependency-free so
 * any add-on app can list `aegis-admin-ui` as a script dependency.
 *
 * @package
 * @since   1.0.3
 */
( function () {
	'use strict';

	const TONES = [ 'ok', 'warn', 'err', 'info' ];

	function esc( value ) {
		const d = document.createElement( 'div' );
		d.textContent =
			value === null || value === undefined ? '' : String( value );
		return d.innerHTML;
	}

	function icon( name ) {
		return name
			? `<span class="dashicons dashicons-${ esc( name ) }" aria-hidden="true"></span>`
			: '';
	}

	function tone( value ) {
		return TONES.includes( value ) ? value : '';
	}

	/**
	 * Page head at the top of a canvas view.
	 *
	 * @param {Object} args { icon, title, titleHtml, desc, actions } — titleHtml and actions are trusted HTML.
	 */
	function head( args ) {
		const a = args || {};
		return `<header class="aegis-ui-head">
			${ a.icon ? `<span class="aegis-ui-icon aegis-ui-icon--lg">${ icon( a.icon ) }</span>` : '' }
			<div class="aegis-ui-head-text"><h2>${ a.titleHtml || esc( a.title ) }</h2>${ a.desc ? `<p>${ esc( a.desc ) }</p>` : '' }</div>
			${ a.actions ? `<div class="aegis-ui-card-actions">${ a.actions }</div>` : '' }
		</header>`;
	}

	/**
	 * Stat tile.
	 *
	 * @param {Object} args { label, value, icon, meta, metaHtml, href } — metaHtml is trusted HTML.
	 */
	function stat( args ) {
		const a = args || {};
		const tag = a.href ? 'a' : 'div';
		const href = a.href ? ` href="${ esc( a.href ) }"` : '';
		const meta = a.metaHtml || ( a.meta ? esc( a.meta ) : '' );
		return `<${ tag } class="aegis-ui-stat"${ href }>
			<span class="aegis-ui-stat-label">${ icon( a.icon ) }${ esc( a.label ) }</span>
			<strong class="aegis-ui-stat-value">${ esc( a.value === null || a.value === undefined ? '—' : a.value ) }</strong>
			${ meta ? `<span class="aegis-ui-stat-meta">${ meta }</span>` : '' }
		</${ tag }>`;
	}

	/**
	 * Change against a previous value, as "+12%" or "-4%". Empty without a previous value.
	 *
	 * @param {number|string} now    Current value.
	 * @param {number|string} before Previous value.
	 */
	function trend( now, before ) {
		if ( ! Number( before ) ) {
			return '';
		}
		const change = Math.round(
			( ( Number( now ) - Number( before ) ) / Number( before ) ) * 100
		);
		return `<span class="aegis-ui-trend ${ change >= 0 ? 'is-up' : 'is-down' }">${ change >= 0 ? '+' : '' }${ change }%</span>`;
	}

	function stats( items ) {
		return `<div class="aegis-ui-stats">${ ( items || [] ).map( stat ).join( '' ) }</div>`;
	}

	function pill( label, kind ) {
		const t = tone( kind );
		return `<span class="aegis-ui-pill${ t ? ` aegis-ui-pill--${ t }` : '' }">${ esc( label ) }</span>`;
	}

	/**
	 * Notice.
	 *
	 * @param {Object} args { title, message, tone, icon }
	 */
	function notice( args ) {
		const a = args || {};
		const t = tone( a.tone ) || 'info';
		return `<div class="aegis-ui-notice aegis-ui-notice--${ t }" role="${ t === 'err' ? 'alert' : 'status' }">
			${ icon( a.icon ) }
			<div class="aegis-ui-notice-body"><strong>${ esc( a.title ) }</strong>${ a.message ? `<p>${ esc( a.message ) }</p>` : '' }</div>
		</div>`;
	}

	function hint( text ) {
		return `<p class="aegis-ui-hint">${ icon( 'info-outline' ) }<span>${ esc( text ) }</span></p>`;
	}

	/**
	 * Empty state.
	 *
	 * @param {Object} args { icon, title, titleHtml, message, action } — action and titleHtml are trusted HTML.
	 */
	function emptyState( args ) {
		const a = args || {};
		return `<div class="aegis-ui-empty">
			${ a.icon ? `<span class="aegis-ui-icon">${ icon( a.icon ) }</span>` : '' }
			<h2>${ a.titleHtml || esc( a.title ) }</h2>
			${ a.message ? `<p>${ esc( a.message ) }</p>` : '' }
			${ a.action || '' }
		</div>`;
	}

	/**
	 * Card.
	 *
	 * @param {Object} args { icon, title, titleHtml, desc, actions, body, wide, locked, lockedHtml, flush } — actions, body, titleHtml, lockedHtml are trusted HTML.
	 */
	function card( args ) {
		const a = args || {};
		const classes = [ 'aegis-ui-card' ];
		if ( a.wide ) {
			classes.push( 'aegis-ui-card--wide' );
		}
		if ( a.locked ) {
			classes.push( 'is-locked' );
		}
		return `<section class="${ classes.join( ' ' ) }">
			<div class="aegis-ui-card-head">
				<div><h3>${ icon( a.icon ) }${ a.titleHtml || esc( a.title ) }</h3>${ a.desc ? `<p>${ esc( a.desc ) }</p>` : '' }</div>
				${ a.actions ? `<div class="aegis-ui-card-actions">${ a.actions }</div>` : '' }
			</div>
			${ a.locked && a.lockedHtml ? a.lockedHtml : '' }
			${ a.body !== null && a.body !== undefined ? `<div class="aegis-ui-card-body${ a.flush ? ' aegis-ui-card-body--flush' : '' }">${ a.body }</div>` : '' }
		</section>`;
	}

	/**
	 * Toggle setting row. The input carries data-key so apps can bind it.
	 *
	 * @param {Object} args { key, title, desc, checked, disabled, badge } — badge is trusted HTML.
	 */
	function toggle( args ) {
		const a = args || {};
		return `<div class="aegis-ui-setting">
			<div><strong>${ esc( a.title ) }${ a.badge || '' }</strong>${ a.desc ? `<small>${ esc( a.desc ) }</small>` : '' }</div>
			<label class="aegis-ui-switch">
				<input type="checkbox" data-key="${ esc( a.key ) }" value="1" aria-label="${ esc( a.title ) }"${ a.checked ? ' checked' : '' }${ a.disabled ? ' disabled' : '' }>
				<span></span>
			</label>
		</div>`;
	}

	/**
	 * Labelled field. `control` is trusted HTML.
	 *
	 * @param {string} title   Label.
	 * @param {string} control Field markup.
	 * @param {string} desc    Help text.
	 */
	function field( title, control, desc ) {
		return `<label class="aegis-ui-field">
			<span>${ esc( title ) }</span>
			${ control }
			${ desc ? `<small>${ esc( desc ) }</small>` : '' }
		</label>`;
	}

	const caret = () =>
		'<span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>';

	function dataAttrs( data ) {
		return Object.entries( data || {} )
			.map( ( [ k, v ] ) => ` data-${ esc( k ) }="${ esc( v ) }"` )
			.join( '' );
	}

	/**
	 * Menu item. '-' draws a divider.
	 *
	 * @param {Object|string} item { action, data, href, icon, label, badge, desc, danger, current } — badge is trusted HTML.
	 */
	function menuItem( item ) {
		if ( item === '-' ) {
			return '<hr>';
		}
		const classes = [ 'aegis-ui-menu-item' ];
		if ( item.danger ) {
			classes.push( 'is-danger' );
		}
		if ( item.current ) {
			classes.push( 'is-current' );
		}
		const inner = `${ icon( item.icon ) }<span><strong>${ esc( item.label ) }${ item.badge || '' }</strong>${ item.desc ? `<small>${ esc( item.desc ) }</small>` : '' }</span>`;
		const attrs = `class="${ classes.join( ' ' ) }" role="menuitem"${ item.action ? ` data-action="${ esc( item.action ) }"` : '' }${ dataAttrs( item.data ) }`;
		return item.href
			? `<a ${ attrs } href="${ esc( item.href ) }">${ inner }</a>`
			: `<button type="button" ${ attrs }>${ inner }</button>`;
	}

	/**
	 * Drop-down menu with its toggle button. Opening and closing is handled here.
	 *
	 * @param {Object} args { label, icon, items, toggleClass, className }
	 */
	function menu( args ) {
		const a = args || {};
		return `<div class="aegis-ui-menu-wrap${ a.className ? ' ' + esc( a.className ) : '' }">
			<button type="button" class="${ esc( a.toggleClass || 'button aegis-ui-btn' ) }" data-ui-menu aria-haspopup="true" aria-expanded="false">${ icon( a.icon ) }${ esc( a.label ) }${ caret() }</button>
			<div class="aegis-ui-menu" role="menu" hidden>${ ( a.items || [] ).map( menuItem ).join( '' ) }</div>
		</div>`;
	}

	/**
	 * Toolbar tabs. Tabs with `more: true` open from a "More" tab at the end of the row.
	 *
	 * @param {Array}  list      [ { key, label, icon, badge, more } ] — badge is trusted HTML.
	 * @param {string} active    Active key.
	 * @param {string} moreLabel Translated label of the "More" tab.
	 */
	function tabs( list, active, moreLabel ) {
		const all = list || [];
		const main = all.filter( ( t ) => ! t.more );
		const more = all.filter( ( t ) => t.more );
		const current = more.find( ( t ) => t.key === active );
		const overflow = more.length
			? `<div class="aegis-ui-menu-wrap aegis-ui-tabs-more">
				<button type="button" class="aegis-ui-tab${ current ? ' is-active' : '' }" data-ui-menu aria-haspopup="true" aria-expanded="false">${ current ? icon( current.icon ) + esc( current.label ) : esc( moreLabel || 'More' ) }${ caret() }</button>
				<div class="aegis-ui-menu" role="menu" hidden>${ more
					.map( ( t ) =>
						menuItem( {
							action: 'tab',
							data: { tab: t.key },
							icon: t.icon,
							label: t.label,
							badge: t.badge,
							current: t.key === active,
						} )
					)
					.join( '' ) }</div>
			</div>`
			: '';
		return `<nav class="aegis-ui-tabs" role="tablist">
			${ main
				.map(
					( t ) =>
						`<button type="button" role="tab" class="aegis-ui-tab${ active === t.key ? ' is-active' : '' }" data-action="tab" data-tab="${ esc( t.key ) }" aria-selected="${ active === t.key }">${ icon( t.icon ) }${ esc( t.label ) }${ t.badge || '' }</button>`
				)
				.join( '' ) }
		</nav>${ overflow }`;
	}

	/**
	 * Tabs at the top of a side panel. Buttons carry data-action="panel" and data-panel.
	 *
	 * @param {Array}  list   [ { key, label } ]
	 * @param {string} active Active key.
	 */
	function panelTabs( list, active ) {
		return `<div class="aegis-ui-panel-tabs" role="tablist">${ (
			list || []
		)
			.map(
				( t ) =>
					`<button type="button" role="tab" class="aegis-ui-panel-tab${ active === t.key ? ' is-active' : '' }" data-action="panel" data-panel="${ esc( t.key ) }" aria-selected="${ active === t.key }">${ esc( t.label ) }</button>`
			)
			.join( '' ) }</div>`;
	}

	/* Menus: one set of listeners for every menu on the page. */

	function closeMenus( except ) {
		document
			.querySelectorAll( '[data-ui-menu][aria-expanded="true"]' )
			.forEach( ( menuToggle ) => {
				if ( menuToggle === except ) {
					return;
				}
				menuToggle.setAttribute( 'aria-expanded', 'false' );
				const list = menuToggle.nextElementSibling;
				if ( list ) {
					list.hidden = true;
				}
			} );
	}

	// The items a menu offers, in order.
	function menuItems( list ) {
		return list
			? Array.from( list.querySelectorAll( '[role="menuitem"]' ) ).filter(
					( item ) => ! item.disabled
				)
			: [];
	}

	function openMenu( menuToggle, which ) {
		const list = menuToggle.nextElementSibling;
		closeMenus( menuToggle );
		menuToggle.setAttribute( 'aria-expanded', 'true' );
		if ( list ) {
			list.hidden = false;
			const items = menuItems( list );
			const target =
				'last' === which ? items[ items.length - 1 ] : items[ 0 ];
			if ( target ) {
				target.focus();
			}
		}
	}

	document.addEventListener( 'click', ( e ) => {
		const menuToggle = e.target.closest( '[data-ui-menu]' );

		if ( menuToggle ) {
			if ( menuToggle.getAttribute( 'aria-expanded' ) === 'true' ) {
				closeMenus();
			} else {
				openMenu( menuToggle );
			}
			return;
		}

		// A chosen item, or a click anywhere else, closes open menus. Choosing
		// with the keyboard hands focus back to the button that opened the menu.
		const chosen = e.target.closest( '.aegis-ui-menu [role="menuitem"]' );
		const opener = chosen
			? chosen.closest( '.aegis-ui-menu' ).previousElementSibling
			: null;
		closeMenus();
		if ( opener && 0 === e.detail && opener.isConnected ) {
			opener.focus();
		}
	} );

	document.addEventListener( 'keydown', ( e ) => {
		const button = e.target.closest
			? e.target.closest( '[data-ui-menu]' )
			: null;
		const list = e.target.closest
			? e.target.closest( '.aegis-ui-menu' )
			: null;

		// On the button: the arrow keys open the menu, as in the WAI-ARIA menu button pattern.
		if (
			button &&
			button.getAttribute( 'aria-expanded' ) !== 'true' &&
			( 'ArrowDown' === e.key || 'ArrowUp' === e.key )
		) {
			e.preventDefault();
			openMenu( button, 'ArrowUp' === e.key ? 'last' : 'first' );
			return;
		}

		if ( 'Escape' === e.key ) {
			const open = document.querySelector(
				'[data-ui-menu][aria-expanded="true"]'
			);
			if ( open ) {
				closeMenus();
				open.focus();
			}
			return;
		}

		if ( ! list || list.hidden ) {
			return;
		}

		const opener = list.previousElementSibling;

		if ( 'Tab' === e.key ) {
			closeMenus();
			if ( opener ) {
				opener.focus();
			}
			return;
		}

		const items = menuItems( list );
		const index = items.indexOf( e.target.ownerDocument.activeElement );
		let next = null;

		if ( 'ArrowDown' === e.key ) {
			next = items[ ( index + 1 ) % items.length ];
		} else if ( 'ArrowUp' === e.key ) {
			next = items[ ( index - 1 + items.length ) % items.length ];
		} else if ( 'Home' === e.key ) {
			next = items[ 0 ];
		} else if ( 'End' === e.key ) {
			next = items[ items.length - 1 ];
		}

		if ( next ) {
			e.preventDefault();
			next.focus();
		}
	} );

	/*
	 * Tabs on frames drawn in PHP: <div class="aegis-ui-frame" data-ui-tabs="active-key">
	 * with tab buttons (data-action="tab" data-tab) and panels whose data-ui-panel lists
	 * the tab keys they show on. The PHP prints the first state; clicks switch here.
	 * JS apps own their own tabs and do not carry data-ui-tabs.
	 */

	function showTab( tabFrame, key ) {
		tabFrame.dataset.uiTabs = key;
		tabFrame
			.querySelectorAll( '[data-action="tab"][data-tab]' )
			.forEach( ( tab ) => {
				const on = tab.dataset.tab === key;
				tab.classList.toggle( 'is-active', on );
				tab.setAttribute( 'aria-selected', String( on ) );
			} );
		tabFrame.querySelectorAll( '[data-ui-panel]' ).forEach( ( panel ) => {
			panel.hidden = ! panel.dataset.uiPanel.split( ' ' ).includes( key );
		} );
	}

	document.addEventListener( 'click', ( e ) => {
		const tab = e.target.closest(
			'[data-ui-tabs] [data-action="tab"][data-tab]'
		);

		if ( ! tab ) {
			return;
		}

		const tabFrame = tab.closest( '[data-ui-tabs]' );
		const first = tabFrame.querySelector( '[data-action="tab"][data-tab]' );
		showTab( tabFrame, tab.dataset.tab );
		writeTab( tab.dataset.tab, first ? first.dataset.tab : '' );
	} );

	/**
	 * Frame contents: toolbar + body. All arguments are trusted HTML.
	 *
	 * @param {Object} args { scope, tabs, actions, canvas, panel, panelLabel }
	 */
	function frame( args ) {
		const a = args || {};
		return `<div class="aegis-ui-toolbar">
				${ a.scope ? `<div class="aegis-ui-scope">${ a.scope }</div>` : '' }
				${ a.tabs || '<div class="aegis-ui-tabs"></div>' }
				${ a.actions ? `<div class="aegis-ui-toolbar-actions">${ a.actions }</div>` : '' }
			</div>
			<div class="aegis-ui-body${ a.panel ? ' has-panel' : '' }">
				<main class="aegis-ui-canvas">${ a.canvas || '' }</main>
				${ a.panel ? `<aside class="aegis-ui-panel" aria-label="${ esc( a.panelLabel || '' ) }">${ a.panel }</aside>` : '' }
			</div>`;
	}

	/**
	 * Read ?tab= from the URL, falling back when unknown.
	 *
	 * @param {string[]} known    Tab keys.
	 * @param {string}   fallback Tab used when ?tab= is missing or unknown.
	 */
	function readTab( known, fallback ) {
		const requested =
			new URLSearchParams( window.location.search ).get( 'tab' ) || '';
		return ( known || [] ).includes( requested ) ? requested : fallback;
	}

	/**
	 * Write ?tab= to the URL without a reload. The fallback tab clears it.
	 *
	 * @param {string} tab      Tab key.
	 * @param {string} fallback Default tab (removes ?tab=).
	 */
	function writeTab( tab, fallback ) {
		const url = new URL( window.location.href );
		if ( tab === fallback ) {
			url.searchParams.delete( 'tab' );
		} else {
			url.searchParams.set( 'tab', tab );
		}
		window.history.replaceState( {}, '', url.toString() );
	}

	/**
	 * Short message in the corner of the screen. It lives on the page wrapper, outside
	 * the frame, so redrawing the frame does not remove it.
	 *
	 * @param {HTMLElement} root    App root.
	 * @param {string}      message Text.
	 * @param {string}      type    'success' (default) or 'error'.
	 */
	function toast( root, message, type ) {
		if ( ! root ) {
			return;
		}
		const host = root.closest( '.aegis-admin-page' ) || root;
		let el = host.querySelector( ':scope > .aegis-ui-toast' );
		if ( ! el ) {
			el = document.createElement( 'div' );
			el.className = 'aegis-ui-toast';
			el.setAttribute( 'role', 'status' );
			host.insertBefore( el, host.firstChild );
		}
		const kind = type || 'success';
		el.dataset.type = kind;
		el.setAttribute( 'role', kind === 'success' ? 'status' : 'alert' );
		el.innerHTML = '';

		// A WordPress-style notice at the top of the page that stays in view while you scroll: icon, message, and a close button.
		const iconEl = document.createElement( 'span' );
		iconEl.className =
			'dashicons ' +
			( kind === 'success' ? 'dashicons-yes-alt' : 'dashicons-warning' );
		iconEl.setAttribute( 'aria-hidden', 'true' );

		const text = document.createElement( 'span' );
		text.className = 'aegis-ui-toast-text';
		const title = document.createElement( 'strong' );
		title.textContent = message;
		text.appendChild( title );

		const close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'aegis-ui-toast-close';
		close.innerHTML =
			'<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>';
		close.setAttribute( 'aria-label', 'Dismiss' );
		close.addEventListener( 'click', () => el.remove() );

		el.append( iconEl, text, close );
		clearTimeout( el._aegisTimer );
		el._aegisTimer = setTimeout(
			() => el.remove(),
			kind === 'error' ? 9000 : 5000
		);
	}

	/**
	 * Set a status line: '', 'success', or 'error'.
	 *
	 * @param {HTMLElement} el      Status element.
	 * @param {string}      message Text.
	 * @param {string}      state   '', 'success', or 'error'.
	 */
	function status( el, message, state ) {
		if ( ! el ) {
			return;
		}
		el.className = 'aegis-ui-status' + ( state ? ` is-${ state }` : '' );
		el.textContent = message || '';
	}

	function busy( root, on ) {
		if ( root ) {
			root.classList.toggle( 'is-busy', !! on );
		}
	}

	/**
	 * Start an app on its container once the page has loaded.
	 *
	 * @param {string}                    id    Container element ID.
	 * @param {(el: HTMLElement) => void} start Called once per container element with that element.
	 */
	function mount( id, start ) {
		const run = () => {
			const el = document.getElementById( id );
			if ( el && ! el.dataset.aegisMounted ) {
				el.dataset.aegisMounted = '1';
				start( el );
			}
		};

		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', run );
		} else {
			run();
		}
	}

	/**
	 * Click-to-sort for the Modals, Hooks, Snippets and Presets list tables.
	 * Name, Status and Last Modified headers become sortable.
	 */
	function initTableSort() {
		const SORTABLE = [ 'name', 'status', 'last modified' ];
		document
			.querySelectorAll(
				'.aegis-modals-table, .aegis-hooks-table, .aegis-snippets-table, .aegis-presets-table'
			)
			.forEach( ( table ) => {
				const headRow = table.querySelector( 'thead tr' );
				const body = table.querySelector( 'tbody' );
				if ( ! headRow || ! body ) {
					return;
				}
				Array.from( headRow.children ).forEach( ( th, index ) => {
					const label = th.textContent.trim().toLowerCase();
					if ( SORTABLE.indexOf( label ) === -1 ) {
						return;
					}
					th.classList.add( 'aegis-ui-sortable' );
					th.tabIndex = 0;
					th.setAttribute( 'role', 'columnheader' );
					th.setAttribute( 'aria-sort', 'none' );
					const sort = () => {
						const dir =
							th.getAttribute( 'aria-sort' ) === 'ascending'
								? 'descending'
								: 'ascending';
						Array.from( headRow.children ).forEach(
							( other ) =>
								other.hasAttribute( 'aria-sort' ) &&
								other.setAttribute( 'aria-sort', 'none' )
						);
						th.setAttribute( 'aria-sort', dir );
						const value = ( tr ) => {
							const cell = tr.children[ index ];
							const text = cell
								? cell.textContent.replace( /s+/g, ' ' ).trim()
								: '';
							if ( label === 'last modified' ) {
								const time = Date.parse( text );
								return isNaN( time ) ? 0 : time;
							}
							return text.toLowerCase();
						};
						const rows = Array.from(
							body.querySelectorAll( ':scope > tr' )
						);
						rows.sort( ( a, b ) => {
							const x = value( a );
							const y = value( b );
							const order = Number( x > y ) - Number( x < y );
							return dir === 'ascending' ? order : -order;
						} );
						rows.forEach( ( row ) => body.appendChild( row ) );
					};
					th.addEventListener( 'click', sort );
					th.addEventListener( 'keydown', ( event ) => {
						if ( event.key === 'Enter' || event.key === ' ' ) {
							event.preventDefault();
							sort();
						}
					} );
				} );
			} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initTableSort );
	} else {
		initTableSort();
	}

	/**
	 * Alerts printed by PHP (for example Safe Mode): the close button hides the alert. An alert with a
	 * data-dismiss-key stays hidden for the rest of the browser session.
	 * @param {string}  key   Dismiss key of the alert.
	 * @param {boolean} write Whether to remember the dismissal.
	 */
	function dismissStore( key, write ) {
		try {
			if ( write ) {
				window.sessionStorage.setItem( 'aegisDismissed:' + key, '1' );
			}
			return (
				window.sessionStorage.getItem( 'aegisDismissed:' + key ) === '1'
			);
		} catch {
			return false;
		}
	}

	function initAlerts() {
		document
			.querySelectorAll( '.aegis-ui-alert[data-dismiss-key]' )
			.forEach( ( el ) => {
				if (
					dismissStore( el.getAttribute( 'data-dismiss-key' ), false )
				) {
					el.hidden = true;
				}
			} );
	}

	document.addEventListener( 'click', ( e ) => {
		const btn = e.target.closest
			? e.target.closest( '.aegis-ui-alert-close' )
			: null;
		const alert = btn ? btn.closest( '.aegis-ui-alert' ) : null;

		if ( ! alert ) {
			return;
		}

		const key = alert.getAttribute( 'data-dismiss-key' );

		if ( key ) {
			dismissStore( key, true );
		}

		alert.hidden = true;
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAlerts );
	} else {
		initAlerts();
	}

	window.aegisUI = {
		esc,
		icon,
		head,
		stat,
		stats,
		trend,
		pill,
		notice,
		hint,
		emptyState,
		card,
		toggle,
		field,
		tabs,
		menu,
		menuItem,
		panelTabs,
		frame,
		readTab,
		writeTab,
		showTab,
		toast,
		status,
		busy,
		mount,
	};
} )();
