/**
 * Snippets admin page interactions.
 *
 * @param $
 * @package
 * @since   1.0.0
 */
( function ( $ ) {
	'use strict';

	$( document ).on(
		'submit',
		'.aegis-snippet-settings-form, .aegis-snippets-settings-form',
		function () {
			$( this )
				.find( 'button[type="submit"], input[type="submit"]' )
				.prop( 'disabled', true );
		}
	);

	$( document ).on(
		'click',
		'.aegis-safe-mode-url-regenerate',
		function ( e ) {
			const i18n =
				( window.aegisSnippetsList && window.aegisSnippetsList.i18n ) ||
				{};
			if (
				! window.confirm(
					i18n.confirmRegenerate ||
						'Regenerate the Safe Mode URL? The old URL will stop working.'
				)
			) {
				e.preventDefault();
			}
		}
	);

	$( document ).on( 'click', '.aegis-safe-mode-url-copy', function () {
		const text = String( $( '#aegis-safe-mode-url' ).text() || '' ).trim();
		const i18n =
			( window.aegisSnippetsList && window.aegisSnippetsList.i18n ) || {};
		const $button = $( this );

		if ( ! text ) {
			return;
		}

		function markCopied() {
			$button.text( i18n.copied || 'Copied' );
			window.setTimeout( function () {
				$button.text( i18n.copyUrl || 'Copy' );
			}, 1500 );
		}

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( markCopied );
			return;
		}

		const input = document.createElement( 'textarea' );
		input.value = text;
		document.body.appendChild( input );
		input.select();
		document.execCommand( 'copy' );
		document.body.removeChild( input );
		markCopied();
	} );

	// Settings → Available locations: Enable all / Disable all.
	$( document ).on( 'click', '.aegis-snippet-locations-all', function ( e ) {
		e.preventDefault();
		$( this )
			.closest( '.aegis-snippet-locations' )
			.find( 'input[type="checkbox"][name="enabled_locations[]"]' )
			.prop( 'checked', String( $( this ).data( 'checked' ) ) === '1' );
	} );

	/**
	 * Status label for a snippet row (Aegis admin kit pill).
	 *
	 * @param {boolean} enabled Whether the snippet runs.
	 * @return {string} HTML.
	 */
	function statusMarkup( enabled ) {
		const i18n =
			( window.aegisSnippetsList && window.aegisSnippetsList.i18n ) || {};

		return enabled
			? '<span class="aegis-ui-pill aegis-ui-pill--ok">' +
					$( '<div>' )
						.text( i18n.activeLabel || 'Active' )
						.html() +
					'</span>'
			: '<span class="aegis-ui-pill">' +
					$( '<div>' )
						.text( i18n.disabledLabel || 'Disabled' )
						.html() +
					'</span>';
	}

	function notify( message, type ) {
		const page = document.querySelector( '.aegis-snippets-page' );

		if ( window.aegisUI && page && message ) {
			window.aegisUI.toast( page, message, type );
		} else if ( message && type === 'error' ) {
			window.alert( message ); // eslint-disable-line no-alert
		}
	}

	$( document ).on( 'change', '.aegis-snippet-status-toggle', function () {
		const $toggle = $( this );
		const $row = $toggle.closest( '[data-snippet-id]' );
		const id = $row.data( 'snippet-id' );
		const enabled = $toggle.is( ':checked' );
		const config = window.aegisSnippetsList || {};
		const i18n = config.i18n || {};

		if ( ! id || ! config.nonce ) {
			return;
		}

		$( '.aegis-snippet-item[data-snippet-id="' + id + '"]' )
			.attr( 'data-snippet-enabled', enabled ? '1' : '0' )
			.find( '.aegis-snippet-status-toggle' )
			.prop( 'checked', enabled );

		$( '.aegis-snippet-item[data-snippet-id="' + id + '"]' )
			.removeClass( 'has-error' )
			.find( '.aegis-snippets-status' )
			.html( statusMarkup( enabled ) );

		$.post( window.ajaxurl, {
			action: 'aegis_toggle_snippet',
			nonce: config.nonce,
			id,
			enabled: enabled ? 1 : 0,
		} )
			.done( function ( response ) {
				if ( ! response || ! response.success ) {
					revert();
					return;
				}
				notify( enabled ? i18n.enabled : i18n.disabled, 'success' );
			} )
			.fail( revert )
			.always( filterSnippetRows );

		function revert() {
			$( '.aegis-snippet-item[data-snippet-id="' + id + '"]' )
				.attr( 'data-snippet-enabled', enabled ? '0' : '1' )
				.find( '.aegis-snippet-status-toggle' )
				.prop( 'checked', ! enabled )
				.end()
				.find( '.aegis-snippets-status' )
				.html( statusMarkup( ! enabled ) );
			notify( i18n.toggleError, 'error' );
			filterSnippetRows();
		}
	} );

	function storageKey( name ) {
		return 'aegisSnippets' + name;
	}

	function filterSnippetRows() {
		const type =
			$( '.aegis-snippet-type-filter.is-active' ).data( 'type' ) || '';
		const tag = $( '#aegis-snippet-tag-filter' ).val() || '';
		const search = String(
			$( '#aegis-snippet-search' ).val() || ''
		).trim().toLowerCase();
		const hideInactive = $( '#aegis-snippet-hide-inactive' ).is(
			':checked'
		);
		let hidden = 0;

		$( '.aegis-snippet-item' ).each( function () {
			const $row = $( this );
			const matchType = ! type || $row.data( 'snippet-type' ) === type;
			const tags = String( $row.attr( 'data-snippet-tags' ) || '' ).split(
				','
			);
			const matchTag = ! tag || tags.indexOf( tag ) !== -1;
			const haystack = String( $row.attr( 'data-search' ) || '' );
			const matchSearch = ! search || haystack.indexOf( search ) !== -1;
			const enabled =
				String( $row.attr( 'data-snippet-enabled' ) ) === '1';
			const matchActive = ! hideInactive || enabled;
			const show = matchType && matchTag && matchSearch && matchActive;
			$row.toggle( show );
			if (
				hideInactive &&
				! enabled &&
				matchType &&
				matchTag &&
				matchSearch &&
				$row.closest( '.aegis-snippets-table-view' ).length
			) {
				hidden += 1;
			}
		} );

		$( '.aegis-snippets-folder' ).each( function () {
			const $folder = $( this );
			const visible = $folder.find(
				'.aegis-snippet-item:visible'
			).length;
			$folder.toggle( visible > 0 );
			$folder.find( '.aegis-snippets-folder-count' ).text( visible );
		} );

		const $count = $( '.aegis-snippets-hidden-count' );
		if ( hidden > 0 ) {
			const tpl =
				( window.aegisSnippetsList &&
					window.aegisSnippetsList.i18n &&
					window.aegisSnippetsList.i18n.hiddenInactive ) ||
				'%d inactive snippets hidden.';
			$count.text( tpl.replace( '%d', hidden ) ).prop( 'hidden', false );
		} else {
			$count.prop( 'hidden', true );
		}
	}

	function sortSnippetRows() {
		const sort = $( '#aegis-snippet-sort' ).val() || 'name-asc';
		const parts = sort.split( '-' );
		const key = parts[ 0 ];
		const dir = parts[ 1 ] === 'desc' ? -1 : 1;
		const attr = 'sort' + key.charAt( 0 ).toUpperCase() + key.slice( 1 );

		$( '.aegis-snippets-table tbody' ).each( function () {
			const $body = $( this );
			const rows = $body.children( 'tr' ).get();
			rows.sort( function ( a, b ) {
				const av = $( a ).data( attr );
				const bv = $( b ).data( attr );
				if ( key === 'name' ) {
					return (
						String( av || '' ).localeCompare( String( bv || '' ) ) *
						dir
					);
				}
				return ( Number( av ) - Number( bv ) ) * dir;
			} );
			$body.append( rows );
		} );
	}

	function setView( view ) {
		const $list = $( '.aegis-snippets-list' );
		$list.attr( 'data-view', view );
		$( '.aegis-snippet-view' )
			.removeClass( 'is-active' )
			.attr( 'aria-pressed', 'false' );
		$( '.aegis-snippet-view[data-view="' + view + '"]' )
			.addClass( 'is-active' )
			.attr( 'aria-pressed', 'true' );
		$( '.aegis-snippets-table-view' ).prop( 'hidden', view !== 'table' );
		$( '.aegis-snippets-grouped-view' ).prop(
			'hidden',
			view !== 'grouped'
		);
		try {
			window.localStorage.setItem( storageKey( 'View' ), view );
		} catch ( e ) {}
	}

	$( document ).on( 'click', '.aegis-snippet-type-filter', function () {
		$( '.aegis-snippet-type-filter' )
			.removeClass( 'is-active' )
			.attr( 'aria-pressed', 'false' );
		$( this ).addClass( 'is-active' ).attr( 'aria-pressed', 'true' );
		filterSnippetRows();
	} );

	$( document ).on(
		'change input',
		'#aegis-snippet-tag-filter, #aegis-snippet-search, #aegis-snippet-hide-inactive',
		function () {
			if ( this.id === 'aegis-snippet-hide-inactive' ) {
				try {
					window.localStorage.setItem(
						storageKey( 'HideInactive' ),
						$( this ).is( ':checked' ) ? '1' : '0'
					);
				} catch ( e ) {}
			}
			filterSnippetRows();
		}
	);

	$( document ).on( 'change', '#aegis-snippet-sort', function () {
		sortSnippetRows();
	} );

	$( document ).on( 'click', '.aegis-snippet-view', function () {
		setView( $( this ).data( 'view' ) );
	} );

	$( document ).on( 'click', '.aegis-snippets-folder-header', function () {
		const collapsed = $( this )
			.closest( '.aegis-snippets-folder' )
			.toggleClass( 'is-collapsed' )
			.hasClass( 'is-collapsed' );
		$( this ).attr( 'aria-expanded', collapsed ? 'false' : 'true' );
	} );

	$( document ).on( 'click', '.aegis-snippet-delete', function ( e ) {
		const message =
			( window.aegisSnippetsList &&
				window.aegisSnippetsList.i18n &&
				window.aegisSnippetsList.i18n.confirmDelete ) ||
			'Delete this snippet?';
		if ( ! window.confirm( message ) ) {
			e.preventDefault();
		}
	} );

	$( document ).on( 'click', '#aegis-snippet-import', function () {
		$( '#aegis-snippet-import-file' ).trigger( 'click' );
	} );

	$( document ).on( 'change', '#aegis-snippet-import-file', function () {
		const file = this.files && this.files[ 0 ];
		const config = window.aegisSnippetsList || {};
		if ( ! file || ! config.importNonce ) {
			return;
		}

		const reader = new FileReader();
		reader.onload = function () {
			$.post( window.ajaxurl, {
				action: 'aegis_import_snippets',
				nonce: config.importNonce,
				payload: reader.result,
			} )
				.done( function () {
					const dest =
						window.location.pathname +
						'?page=aegis-snippets&imported=1';

					if ( typeof window.aegisNavigateAdmin === 'function' ) {
						window.aegisNavigateAdmin( dest );
					} else {
						window.location.href = dest;
					}
				} )
				.fail( function () {
					notify(
						( config.i18n && config.i18n.importFailed ) ||
							'Could not import snippets.',
						'error'
					);
				} );
		};
		reader.readAsText( file );
		this.value = '';
	} );

	function currentType() {
		const $checked = $( 'input[name="snippet_type"]:checked' );
		return $checked.length ? $checked.val() : 'content';
	}

	function rebuildLocationCards( type, selected ) {
		const wrap = document.getElementById( 'aegis-snippet-location-cards' );
		const cards =
			( window.aegisSnippetEditor &&
				window.aegisSnippetEditor.locationCards &&
				window.aegisSnippetEditor.locationCards[ type ] ) ||
			[];

		if ( ! wrap ) {
			return;
		}

		wrap.innerHTML = '';

		cards.forEach( function ( card ) {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className =
				'aegis-snippet-location-card' +
				( card.wide ? ' is-wide' : '' ) +
				( card.value === selected ? ' is-selected' : '' );
			button.setAttribute( 'data-location', card.value );
			button.setAttribute(
				'aria-pressed',
				card.value === selected ? 'true' : 'false'
			);

			const title = document.createElement( 'strong' );
			title.textContent = card.label;
			const help = document.createElement( 'span' );
			help.textContent = card.help;

			button.appendChild( title );
			button.appendChild( help );
			wrap.appendChild( button );
		} );
	}

	function rebuildLocations( type, preferred ) {
		const select = document.getElementById( 'snippet_location' );
		const groups =
			( window.aegisSnippetEditor &&
				window.aegisSnippetEditor.locations &&
				window.aegisSnippetEditor.locations[ type ] ) ||
			[];

		if ( ! select ) {
			return;
		}

		select.innerHTML = '';

		groups.forEach( function ( group ) {
			const options = group.options || {};
			const keys = Object.keys( options );
			if ( ! keys.length ) {
				return;
			}

			let parent = select;
			if ( group.label ) {
				parent = document.createElement( 'optgroup' );
				parent.label = group.label;
				select.appendChild( parent );
			}

			keys.forEach( function ( value ) {
				const option = document.createElement( 'option' );
				option.value = value;
				option.textContent = options[ value ];
				parent.appendChild( option );
			} );
		} );

		if (
			preferred &&
			Array.prototype.some.call( select.options, function ( option ) {
				return option.value === preferred;
			} )
		) {
			select.value = preferred;
		} else if ( select.options.length ) {
			select.selectedIndex = 0;
		}

		rebuildLocationCards( type, select.value );
		toggleShortcodeRow();
	}

	function syncSelectedCard() {
		const selected = $( '#snippet_location' ).val();
		$( '.aegis-snippet-location-card' ).each( function () {
			const isSelected =
				String( $( this ).data( 'location' ) ) === String( selected );
			$( this ).toggleClass( 'is-selected', isSelected );
			$( this ).attr( 'aria-pressed', isSelected ? 'true' : 'false' );
		} );
	}

	function toggleShortcodeRow() {
		const location = $( '#snippet_location' ).val();
		$( '.aegis-snippet-shortcode-row' ).prop(
			'hidden',
			location !== 'shortcode'
		);
		syncSelectedCard();
		refreshShortcodeMarkup();
	}

	function slugFromTitle( title ) {
		return (
			String( title || '' )
				.toLowerCase()
				.replace( /['"]/g, '' )
				.replace( /[^a-z0-9]+/g, '-' )
				.replace( /^-+|-+$/g, '' ) || 'snippet'
		);
	}

	function refreshShortcodeMarkup() {
		const $code = $( '#aegis-snippet-shortcode-markup' );
		const tag =
			( window.aegisSnippetsList &&
				window.aegisSnippetsList.shortcodeTag ) ||
			'aegis_snippet';

		if ( ! $code.length || $code.data( 'locked' ) ) {
			return;
		}

		$code.text(
			'[' +
				tag +
				' id="' +
				slugFromTitle( $( '#snippet_title' ).val() ) +
				'"]'
		);
	}

	function copyShortcode() {
		const text = String( $( '#aegis-snippet-shortcode-markup' ).text() || '' ).trim();
		const i18n =
			( window.aegisSnippetsList && window.aegisSnippetsList.i18n ) || {};
		const $button = $( '.aegis-snippet-shortcode-copy-button' );

		if ( ! text ) {
			return;
		}

		function markCopied() {
			$button.attr( 'aria-label', i18n.copied || 'Copied' );
			window.setTimeout( function () {
				$button.attr( 'aria-label', i18n.copy || 'Copy shortcode' );
			}, 1500 );
		}

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( markCopied );
			return;
		}

		const input = document.createElement( 'textarea' );
		input.value = text;
		document.body.appendChild( input );
		input.select();
		document.execCommand( 'copy' );
		document.body.removeChild( input );
		markCopied();
	}

	function syncTypeTabs() {
		$( '.aegis-snippet-type-tabs .aegis-ui-tab' ).removeClass(
			'is-active'
		);
		$( 'input[name="snippet_type"]:checked' )
			.closest( '.aegis-ui-tab' )
			.addClass( 'is-active' );
	}

	$( document ).on( 'change', 'input[name="snippet_type"]', function () {
		syncTypeTabs();
		rebuildLocations( currentType() );
	} );

	$( document ).on( 'change', '#snippet_location', toggleShortcodeRow );

	$( document ).on( 'click', '.aegis-snippet-location-card', function () {
		const location = $( this ).data( 'location' );
		if ( location ) {
			$( '#snippet_location' ).val( location ).trigger( 'change' );
		}
	} );

	$( document ).on( 'input', '#snippet_title', refreshShortcodeMarkup );

	$( document ).on(
		'click',
		'.aegis-snippet-shortcode-copy-button',
		copyShortcode
	);

	// Restores the list view and filters, and syncs the editor's type tabs.
	function initScreen() {
		if ( document.querySelector( '.aegis-snippet-editor' ) ) {
			syncTypeTabs();
			toggleShortcodeRow();
		}

		if ( document.querySelector( '.aegis-snippets-list' ) ) {
			try {
				if (
					window.localStorage.getItem(
						storageKey( 'HideInactive' )
					) === '1'
				) {
					$( '#aegis-snippet-hide-inactive' ).prop( 'checked', true );
				}
				const savedView = window.localStorage.getItem(
					storageKey( 'View' )
				);
				if ( savedView === 'grouped' || savedView === 'table' ) {
					setView( savedView );
				}
			} catch ( e ) {}
			sortSnippetRows();
			filterSnippetRows();
		}
	}

	$( initScreen );
} )( jQuery );

/**
 * Snippet editor extras: type description, library, fullscreen, priority presets,
 * description counter, revisions, Ctrl/Cmd+S, and an unsaved-changes warning.
 * @param $
 */
( function ( $ ) {
	'use strict';

	const extras = window.aegisSnippetEditorExtras;
	const $form = $( '.aegis-snippet-editor' );

	if ( ! extras || ! $form.length ) {
		return;
	}

	const i18n = extras.i18n || {};
	let dirty = false;
	let submitting = false;

	function cm() {
		const node = document.querySelector(
			'.aegis-snippet-code-panel .CodeMirror'
		);
		return node && node.CodeMirror ? node.CodeMirror : null;
	}

	function currentType() {
		return $( 'input[name="snippet_type"]:checked' ).val() || 'content';
	}

	function setCode( value ) {
		const editor = cm();

		if ( editor ) {
			editor.setValue( value );
		} else {
			$( '#snippet_content' ).val( value );
		}
	}

	function getCode() {
		const editor = cm();
		return editor
			? editor.getValue()
			: String( $( '#snippet_content' ).val() || '' );
	}

	// Type description line and template choices follow the selected type.
	function syncType() {
		const type = currentType();
		$( '#aegis-snippet-type-desc' ).text(
			( extras.typeDescriptions || {} )[ type ] || ''
		);
	}

	$( document ).on( 'change', 'input[name="snippet_type"]', syncType );
	syncType();

	// Library dialog: snippets from the Aegis docs, filtered by search.
	function isStarterOrEmpty() {
		const current = getCode().replace( /\r\n/g, '\n' ).trim();
		const starters =
			( window.aegisSnippetEditor &&
				window.aegisSnippetEditor.starters ) ||
			{};

		return (
			current === '' ||
			Object.keys( starters ).some( function ( key ) {
				return (
					String( starters[ key ] )
						.replace( /\r\n/g, '\n' )
						.trim() === current
				);
			} )
		);
	}

	function renderTemplates( query ) {
		const $list = $( '#aegis-snippet-templates-list' ).empty();
		const needle = String( query || '' ).toLowerCase();
		const groups = {};

		( extras.templates || [] ).forEach( function ( item, index ) {
			const haystack = (
				item.label +
				' ' +
				item.desc +
				' ' +
				item.group
			).toLowerCase();

			if ( needle && haystack.indexOf( needle ) === -1 ) {
				return;
			}

			( groups[ item.group ] = groups[ item.group ] || [] ).push( {
				item,
				index,
			} );
		} );

		Object.keys( groups ).forEach( function ( group ) {
			$list.append( $( '<h4>' ).text( group ) );
			groups[ group ].forEach( function ( entry ) {
				$list.append(
					$(
						'<button type="button" class="aegis-snippet-template-item">'
					)
						.attr( 'data-index', entry.index )
						.append( $( '<strong>' ).text( entry.item.label ) )
						.append( $( '<span>' ).text( entry.item.desc ) )
				);
			} );
		} );

		if ( ! $list.children().length ) {
			$list.append(
				$( '<p class="aegis-ui-muted">' ).text( 'No snippets match.' )
			);
		}
	}

	$( document ).on( 'click', '#aegis-snippet-templates-open', function () {
		const dialog = document.getElementById( 'aegis-snippet-templates' );

		if ( ! dialog ) {
			return;
		}

		$( '#aegis-snippet-templates-search' ).val( '' );
		renderTemplates( '' );
		dialog.showModal();
	} );

	$( document ).on( 'input', '#aegis-snippet-templates-search', function () {
		renderTemplates( $( this ).val() );
	} );

	$( document ).on( 'click', '.aegis-snippet-templates-close', function () {
		document.getElementById( 'aegis-snippet-templates' ).close();
	} );

	$( document ).on( 'click', '.aegis-snippet-template-item', function () {
		const item = ( extras.templates || [] )[
			parseInt( $( this ).attr( 'data-index' ), 10 )
		];

		if ( ! item ) {
			return;
		}

		if (
			! isStarterOrEmpty() &&
			! window.confirm(
				i18n.overwrite || 'Replace the current code with this snippet?'
			)
		) {
			return;
		}

		const $radio = $(
			'input[name="snippet_type"][value="' + item.type + '"]'
		);

		if ( $radio.length && ! $radio.is( ':checked' ) ) {
			$radio.prop( 'checked', true ).trigger( 'change' );
		}

		setCode( item.code );

		if ( ! String( $( '#snippet_title' ).val() || '' ).trim() ) {
			$( '#snippet_title' ).val( item.label );
		}

		dirty = true;
		document.getElementById( 'aegis-snippet-templates' ).close();
	} );

	// Fullscreen editor. A sticky ancestor in the admin shell forms a stacking
	// context below the WordPress menu, so a fixed panel cannot cover it; the
	// Fullscreen API puts the panel in the top layer instead.
	function applyFullscreen( on ) {
		$( '.aegis-snippet-code-panel' ).toggleClass( 'is-fullscreen', on );
		$( 'body' ).toggleClass( 'aegis-snippet-fullscreen-open', on );
		$( '#aegis-snippet-fullscreen' )
			.attr( 'aria-pressed', on ? 'true' : 'false' )
			.text(
				on
					? i18n.exitFullscreen || 'Exit Fullscreen'
					: i18n.fullscreen || 'Fullscreen'
			);

		const editor = cm();

		if ( editor ) {
			editor.refresh();
		}
	}

	$( document ).on( 'click', '#aegis-snippet-fullscreen', function () {
		const panel = document.querySelector( '.aegis-snippet-code-panel' );
		const on = ! panel.classList.contains( 'is-fullscreen' );

		if ( ! panel.requestFullscreen ) {
			applyFullscreen( on );
			return;
		}

		if ( on ) {
			panel.requestFullscreen().catch( () => applyFullscreen( true ) );
		} else if ( document.fullscreenElement ) {
			document.exitFullscreen();
		} else {
			applyFullscreen( false );
		}
	} );

	document.addEventListener( 'fullscreenchange', function () {
		applyFullscreen(
			document.fullscreenElement ===
				document.querySelector( '.aegis-snippet-code-panel' )
		);
	} );

	$( document ).on( 'keydown', function ( event ) {
		if (
			event.key === 'Escape' &&
			$( '.aegis-snippet-code-panel' ).hasClass( 'is-fullscreen' )
		) {
			$( '#aegis-snippet-fullscreen' ).trigger( 'click' );
		}

		if (
			( event.ctrlKey || event.metaKey ) &&
			String( event.key ).toLowerCase() === 's'
		) {
			event.preventDefault();
			submitting = true;
			const editor = cm();

			if ( editor ) {
				editor.save();
			}

			const form = $form.get( 0 );

			if ( form.requestSubmit ) {
				form.requestSubmit();
			} else {
				$form.trigger( 'submit' );
			}
		}
	} );

	// Priority presets.
	$( document ).on(
		'click',
		'.aegis-snippet-priority-presets button',
		function () {
			$( '#snippet_priority' )
				.val( $( this ).data( 'priority' ) )
				.trigger( 'input' );
		}
	);

	// Description counter.
	function noteCount() {
		const $note = $( '#snippet_note' );
		const max = parseInt( $note.attr( 'maxlength' ), 10 ) || 240;
		$( '#aegis-snippet-note-count' ).text(
			$note.val().length + ' / ' + max
		);
	}

	$( document ).on( 'input', '#snippet_note', noteCount );
	noteCount();

	// Revisions: load an earlier version into the editor.
	$( document ).on( 'click', '.aegis-snippet-revision-restore', function () {
		const code = ( extras.revisions || [] )[
			parseInt( $( this ).data( 'index' ), 10 )
		];

		if ( typeof code !== 'string' ) {
			return;
		}

		if (
			window.confirm(
				i18n.restore ||
					'Replace the current code with this earlier version?'
			)
		) {
			setCode( code );
			dirty = true;
		}
	} );

	// Unsaved changes.
	$form.on( 'input change', ':input', function () {
		dirty = true;
	} );

	$( document ).on(
		'keyup',
		'.aegis-snippet-code-panel .CodeMirror',
		function () {
			dirty = true;
		}
	);

	$form.on( 'submit', function () {
		submitting = true;
	} );

	$( window ).on( 'beforeunload', function ( event ) {
		if ( dirty && ! submitting ) {
			event.preventDefault();
			event.returnValue =
				i18n.leave || 'You have unsaved changes. Leave this page?';
			return event.returnValue;
		}

		return undefined;
	} );
} )( jQuery );
