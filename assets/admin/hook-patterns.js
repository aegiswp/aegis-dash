/**
 * Hook Patterns Admin JavaScript
 *
 * Handles interactions for the hook patterns admin interface.
 *
 * @package
 */

( function () {
	'use strict';

	const config = window.aegisHookPatterns || {};

	/**
	 * Show a hook description below the select when a hook is chosen.
	 */
	function onHookChange() {
		const select = document.getElementById( 'aegis_hook_name' );
		if ( ! select || ! config.availableHooks ) {
			return;
		}

		const hookName = select.value;
		let description = '';

		Object.keys( config.availableHooks ).forEach( function ( group ) {
			if ( config.availableHooks[ group ][ hookName ] ) {
				description = config.availableHooks[ group ][ hookName ];
			}
		} );

		let desc = select.parentNode.querySelector( '.aegis-hook-description' );
		if ( ! desc ) {
			desc = document.createElement( 'p' );
			desc.className = 'description aegis-hook-description';
			select.parentNode.appendChild( desc );
		}
		desc.textContent = description;
	}

	/**
	 * Clamp priority to a sane range.
	 */
	function onPriorityChange() {
		const input = document.getElementById( 'aegis_priority' );
		if ( ! input ) {
			return;
		}
		const value = parseInt( input.value, 10 );
		if ( isNaN( value ) || value < -1000 || value > 1000 ) {
			input.value = config.defaultPriority || 10;
		}
	}

	/**
	 * Bind events once the DOM is ready.
	 */
	function init() {
		const hookSelect = document.getElementById( 'aegis_hook_name' );
		if ( hookSelect ) {
			hookSelect.addEventListener( 'change', onHookChange );
		}

		const priorityInput = document.getElementById( 'aegis_priority' );
		if ( priorityInput ) {
			priorityInput.addEventListener( 'change', onPriorityChange );
		}

		document
			.querySelectorAll( '.aegis-hook-pattern-status-toggle' )
			.forEach( function ( toggle ) {
				toggle.addEventListener( 'change', function () {
					const postId = toggle.getAttribute( 'data-post-id' );
					const enabled = toggle.checked;
					const config = window.aegisHookPatternsList || {};

					if ( ! postId || ! config.nonce ) {
						return;
					}

					jQuery
						.post( window.ajaxurl, {
							action: 'aegis_toggle_hook_pattern',
							nonce: config.nonce,
							id: postId,
							enabled: enabled ? 1 : 0,
						} )
						.fail( function () {
							toggle.checked = ! enabled;
						} );
				} );
			} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
