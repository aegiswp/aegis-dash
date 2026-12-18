/**
 * Blocks tab on the Dashboard: one card per block with a master switch, search, and filters.
 *
 * A block is on when any of its feature toggles is on. The switch turns every available feature
 * of the block on or off and saves straight away; switching a block off remembers which features
 * were on, so switching it back on restores them. The individual features are on the Blocks screen.
 *
 * @param $
 * @package
 */
( function ( $ ) {
	'use strict';

	const $ov = $( '.aegis-blocks-overview' );

	if ( ! $ov.length || typeof window.aegisBlocksOverview === 'undefined' ) {
		return;
	}

	const cfg = window.aegisBlocksOverview;
	const i18n = cfg.i18n || {};
	let filter = 'all';
	const $cards = $ov.find( '.aegis-block-card' );

	function format( text, a, b ) {
		return String( text || '' )
			.replace( '%1$d', a )
			.replace( '%2$d', b );
	}

	function paint( $card, count ) {
		const on = count.on;
		const total = count.total;
		let status;

		if ( $card.hasClass( 'is-locked' ) ) {
			status = i18n.needsPro || 'Needs Aegis Pro';
		} else if ( on === 0 ) {
			status = i18n.off || 'Off';
		} else if ( on === total ) {
			status = format( i18n.all || 'All %2$d features on', on, total );
		} else {
			status = format(
				i18n.partial || '%1$d of %2$d features on',
				on,
				total
			);
		}

		$card
			.toggleClass( 'is-on', on > 0 )
			.toggleClass( 'is-partial', on > 0 && on < total )
			.attr( 'data-on', on > 0 ? '1' : '0' );
		$card.find( '.aegis-block-master' ).prop( 'checked', on > 0 );
		$card.find( '.aegis-block-card-status' ).text( status );
	}

	function applyFilters() {
		const needle = String( $( '#aegis-blocks-search' ).val() || '' )
			.trim()
			.toLowerCase();
		let shown = 0;

		$cards.each( function () {
			const $card = $( this );
			const on = $card.attr( 'data-on' ) === '1';
			const tier = $card.attr( 'data-tier' );
			const visible =
				( ! needle ||
					String( $card.attr( 'data-search' ) ).indexOf( needle ) !==
						-1 ) &&
				( filter === 'all' ||
					( filter === 'on' && on ) ||
					( filter === 'off' && ! on ) ||
					filter === tier );

			$card.prop( 'hidden', ! visible );

			if ( visible ) {
				shown++;
			}
		} );

		$ov.find( '.aegis-blocks-empty' ).prop( 'hidden', shown > 0 );
	}

	function busy( on ) {
		$ov.toggleClass( 'is-busy', on )
			.find( '.aegis-block-master, [data-bulk]' )
			.not( '[data-locked]' )
			.prop( 'disabled', on );
	}

	/**
	 * Switch one block, or "all", then repaint every card from the saved state.
	 *
	 * @param {string}   block Block key or "all".
	 * @param {boolean}  on    Target state.
	 * @param {Function} undo  Puts the switch back if the request fails.
	 */
	function toggle( block, on, undo ) {
		busy( true );

		$.post( cfg.ajaxUrl, {
			action: 'aegis_toggle_block',
			nonce: cfg.nonce,
			block,
			on: on ? '1' : '0',
		} )
			.done( function ( response ) {
				if ( ! response || ! response.success || ! response.data ) {
					undo();
					window.alert( i18n.error || 'Could not change the block.' ); // eslint-disable-line no-alert
					return;
				}

				$.each( response.data.blocks || {}, function ( key, count ) {
					paint(
						$cards.filter( '[data-block="' + key + '"]' ),
						count
					);
				} );
				applyFilters();
			} )
			.fail( function () {
				undo();
				window.alert( i18n.error || 'Could not change the block.' ); // eslint-disable-line no-alert
			} )
			.always( function () {
				busy( false );
			} );
	}

	$ov.on( 'change', '.aegis-block-master', function () {
		const box = this;
		const turnOn = box.checked;

		toggle(
			$( box ).closest( '.aegis-block-card' ).attr( 'data-block' ),
			turnOn,
			function () {
				box.checked = ! turnOn;
			}
		);
	} );

	$ov.on( 'click', '[data-bulk]', function () {
		toggle( 'all', $( this ).attr( 'data-bulk' ) === 'on', function () {} );
	} );

	$ov.on( 'click', '[data-filter]', function () {
		filter = $( this ).attr( 'data-filter' );
		$ov.find( '[data-filter]' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );
		applyFilters();
	} );

	$ov.on( 'input', '#aegis-blocks-search', applyFilters );

	applyFilters();
	/**
	 * Add-on cards: one switch turns every feature of the add-on on or off.
	 */
	$( document ).on( 'change', '.aegis-addon-master', function () {
		const box = this;
		const turnOn = box.checked;
		const $wrap = $( box ).closest( '.aegis-addon-features' );
		const slug = $wrap.attr( 'data-addon' );

		$wrap.addClass( 'is-busy' );

		$.post( cfg.ajaxUrl, {
			action: 'aegis_toggle_addon',
			nonce: cfg.nonce,
			addon: slug,
			on: turnOn ? '1' : '0',
		} )
			.done( function ( response ) {
				const counts =
					response && response.success && response.data
						? ( response.data.features || {} )[ slug ]
						: null;

				if ( ! counts ) {
					box.checked = ! turnOn;
					window.alert(
						i18n.addonError || 'Could not change the add-on.'
					);
					return;
				}

				box.checked = counts.on > 0;
				$wrap
					.find( '.aegis-addon-count' )
					.text( format( i18n.partial, counts.on, counts.total ) );
			} )
			.fail( function () {
				box.checked = ! turnOn;
				window.alert(
					i18n.addonError || 'Could not change the add-on.'
				);
			} )
			.always( function () {
				$wrap.removeClass( 'is-busy' );
			} );
	} );
} )( jQuery );
