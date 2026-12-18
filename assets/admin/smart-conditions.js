/**
 * Smart Conditional Logic UI — shared across Snippets, Hook Patterns, and posts.
 *
 * @param wp
 * @package
 */
( function ( wp ) {
	'use strict';

	const __ = wp.i18n.__;
	const sprintf = wp.i18n.sprintf;

	const configs = document.querySelectorAll(
		'[data-aegis-smart-conditions]'
	);

	if (
		! configs.length &&
		! document.getElementById( 'aegis-conditions-ui' ) &&
		! document.getElementById( 'aegis-smart-conditions-ui' )
	) {
		return;
	}

	function el( tag, attrs, children ) {
		const node = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( key ) {
				if ( key === 'className' ) {
					node.className = attrs[ key ];
				} else if ( key.indexOf( 'on' ) === 0 ) {
					node.addEventListener(
						key.slice( 2 ).toLowerCase(),
						attrs[ key ]
					);
				} else {
					node.setAttribute( key, attrs[ key ] );
				}
			} );
		}
		if ( children ) {
			if ( ! Array.isArray( children ) ) {
				children = [ children ];
			}
			children.forEach( function ( child ) {
				if ( typeof child === 'string' ) {
					node.appendChild( document.createTextNode( child ) );
				} else if ( child ) {
					node.appendChild( child );
				}
			} );
		}
		return node;
	}

	const clConfig =
		window.aegisConditionsConfig ||
		window.aegisSnippetConditionsConfig ||
		{};

	function isEnabled( group, feature ) {
		return !! (
			clConfig.settings &&
			clConfig.settings[ group ] &&
			clConfig.settings[ group ][ feature ]
		);
	}

	function normalizeCapability( value ) {
		return String( value || '' )
			.trim()
			.toLowerCase()
			.replace( /\s+/g, '_' )
			.replace( /[^a-z0-9_\-]/g, '' );
	}

	const boolFields = [
		'user_status',
		'user_role',
		'user_capability',
		'wp_fusion_tag',
		'wp_fusion_list',
		'wp_fusion_logged_in',
	];

	const fieldOptions = [
		{ value: 'post_type', label: __( 'Page / Post Type', 'aegis-dash' ) },
	];

	if ( isEnabled( 'user', 'user_status' ) ) {
		fieldOptions.push( {
			value: 'user_status',
			label: __( 'User / Logged-in', 'aegis-dash' ),
		} );
	}
	if ( isEnabled( 'user', 'user_role' ) ) {
		fieldOptions.push( {
			value: 'user_role',
			label: __( 'User Role', 'aegis-dash' ),
		} );
	}
	if ( isEnabled( 'user', 'user_capability' ) ) {
		fieldOptions.push( {
			value: 'user_capability',
			label: __( 'User Capability', 'aegis-dash' ),
		} );
	}
	if ( isEnabled( 'pro_conditions', 'advanced_location' ) ) {
		fieldOptions.push( {
			value: 'page_url',
			label: __( 'Page / URL', 'aegis-dash' ),
		} );
	}
	if ( isEnabled( 'visibility', 'query_string' ) ) {
		fieldOptions.push( {
			value: 'query_string',
			label: __( 'Query Parameter', 'aegis-dash' ),
		} );
	}
	if ( isEnabled( 'wp_fusion', 'tags' ) ) {
		fieldOptions.push( {
			value: 'wp_fusion_tag',
			label: __( 'WP Fusion Tag', 'aegis-dash' ),
		} );
	}
	if ( isEnabled( 'wp_fusion', 'lists' ) ) {
		fieldOptions.push( {
			value: 'wp_fusion_list',
			label: __( 'WP Fusion List', 'aegis-dash' ),
		} );
	}
	if (
		isEnabled( 'wp_fusion', 'tags' ) ||
		isEnabled( 'wp_fusion', 'lists' )
	) {
		fieldOptions.push( {
			value: 'wp_fusion_logged_in',
			label: __( 'WP Fusion Logged-in (CRM)', 'aegis-dash' ),
		} );
	}

	const operatorOptions = [
		{ value: 'is', label: __( 'Equal', 'aegis-dash' ) },
		{ value: 'isNot', label: __( 'Is not', 'aegis-dash' ) },
		{ value: 'contains', label: __( 'Includes', 'aegis-dash' ) },
		{ value: 'notContains', label: __( "Doesn't contain", 'aegis-dash' ) },
		{ value: 'startsWith', label: __( 'Starts with', 'aegis-dash' ) },
	];

	const boolOperatorOptions = operatorOptions.filter( function ( o ) {
		return o.value === 'is' || o.value === 'isNot';
	} );

	function operatorsFor( field ) {
		return boolFields.indexOf( field ) !== -1
			? boolOperatorOptions
			: operatorOptions;
	}

	function defaultOperatorFor( field ) {
		return boolFields.indexOf( field ) !== -1 ? 'is' : 'contains';
	}

	function fusionSelectOptions( choices, current, emptyLabel ) {
		const value = String( current || '' );
		let listed = false;
		const options = [ { value: '', label: emptyLabel } ];

		( choices || [] ).forEach( function ( choice ) {
			const choiceValue = String( choice.value || choice );
			const choiceLabel = choice.label || choiceValue;

			if ( choiceValue === value ) {
				listed = true;
			}

			options.push( { value: choiceValue, label: choiceLabel } );
		} );

		if ( value !== '' && ! listed ) {
			options.splice( 1, 0, {
				value,
				label: sprintf(
					/* translators: %s: saved WP Fusion tag or list ID */
					__( '%s (saved)', 'aegis-dash' ),
					value
				),
			} );
		}

		return options;
	}

	function defaultSmartLogic() {
		return {
			enabled: false,
			action: 'show',
			groups: [
				{
					relation: 'all',
					rules: [
						{ field: 'post_type', operator: 'contains', value: '' },
					],
				},
			],
		};
	}

	function initMount( mount, textarea, config ) {
		const conditions = config.conditions || {};
		if ( ! conditions.smartLogic ) {
			conditions.smartLogic = defaultSmartLogic();
		}
		window.aegisActiveConditions = conditions;

		function sync() {
			if ( textarea ) {
				textarea.value = JSON.stringify( conditions );
			}
		}

		mount.classList.add( 'aegis-smart-conditions' );

		const body = el( 'div', { className: 'aegis-smart-conditions-body' } );
		const isEmbedded = mount.id === 'aegis-smart-conditions-ui';

		if ( ! isEmbedded ) {
			const headerBtn = el(
				'button',
				{
					type: 'button',
					className: 'aegis-smart-conditions-header',
					onClick() {
						body.classList.toggle( 'hidden' );
					},
				},
				__( 'Advanced Conditional Logic', 'aegis-dash' )
			);
			mount.appendChild( headerBtn );
		}

		mount.appendChild( body );

		const enableRow = el( 'div', {
			className: 'aegis-smart-conditions-enable',
		} );
		enableRow.appendChild(
			el( 'span', null, __( 'Enable Conditional Logic', 'aegis-dash' ) )
		);
		const enableWrap = el( 'label', { className: 'aegis-toggle' } );
		const enableToggle = el( 'input', { type: 'checkbox' } );
		enableToggle.checked = !! conditions.smartLogic.enabled;
		enableWrap.appendChild( enableToggle );
		enableWrap.appendChild(
			el( 'span', { className: 'aegis-toggle-slider' } )
		);
		enableRow.appendChild( enableWrap );
		body.appendChild( enableRow );

		const builder = el( 'div', { className: 'aegis-smart-logic-builder' } );
		builder.hidden = ! conditions.smartLogic.enabled;
		body.appendChild( builder );

		enableToggle.addEventListener( 'change', function () {
			conditions.smartLogic.enabled = enableToggle.checked;
			builder.hidden = ! enableToggle.checked;
			sync();
		} );

		const actionRow = el( 'div', {
			className: 'aegis-smart-logic-action',
		} );
		const actionSelect = el( 'select' );
		[
			{ value: 'show', label: __( 'Show', 'aegis-dash' ) },
			{ value: 'hide', label: __( 'Hide', 'aegis-dash' ) },
		].forEach( function ( opt ) {
			const o = el( 'option', { value: opt.value }, opt.label );
			if ( opt.value === conditions.smartLogic.action ) {
				o.selected = true;
			}
			actionSelect.appendChild( o );
		} );
		actionSelect.addEventListener( 'change', function () {
			conditions.smartLogic.action = actionSelect.value;
			sync();
		} );
		actionRow.appendChild( actionSelect );
		actionRow.appendChild(
			document.createTextNode(
				' ' + __( 'this snippet if', 'aegis-dash' )
			)
		);
		builder.appendChild( actionRow );

		const groupsWrap = el( 'div', { className: 'aegis-smart-groups' } );
		builder.appendChild( groupsWrap );

		function valueInputFor( rule ) {
			const field = rule.field || 'post_type';
			let input;

			if ( field === 'wp_fusion_logged_in' ) {
				return null;
			}

			if ( field === 'user_status' ) {
				input = el( 'select' );
				[
					{
						value: 'logged-in',
						label: __( 'Logged in', 'aegis-dash' ),
					},
					{
						value: 'logged-out',
						label: __( 'Logged out', 'aegis-dash' ),
					},
				].forEach( function ( opt ) {
					const o = el( 'option', { value: opt.value }, opt.label );
					const current = String( rule.value );
					if (
						current === opt.value ||
						( opt.value === 'logged-in' &&
							[ 'true', '1', 'yes' ].indexOf( current ) !==
								-1 ) ||
						( opt.value === 'logged-out' &&
							[ 'false', '0', 'no' ].indexOf( current ) !== -1 )
					) {
						o.selected = true;
					}
					input.appendChild( o );
				} );
			} else if ( field === 'user_role' ) {
				const roleList = clConfig.roles || [];
				if ( roleList.length ) {
					input = el( 'select' );
					input.appendChild(
						el(
							'option',
							{ value: '' },
							__( 'Select role', 'aegis-dash' )
						)
					);
					roleList.forEach( function ( role ) {
						const value = role.value || role;
						const label = role.label || value;
						const o = el( 'option', { value }, label );
						if ( String( rule.value ) === String( value ) ) {
							o.selected = true;
						}
						input.appendChild( o );
					} );
				} else {
					input = el( 'input', {
						type: 'text',
						value: rule.value || '',
						placeholder: __(
							'administrator, editor',
							'aegis-dash'
						),
					} );
				}
			} else if (
				field === 'wp_fusion_tag' ||
				field === 'wp_fusion_list'
			) {
				const fusionChoices =
					field === 'wp_fusion_list'
						? clConfig.wpFusionLists || []
						: clConfig.wpFusionTags || [];
				if (
					fusionChoices.length ||
					String( rule.value || '' ) !== ''
				) {
					input = el( 'select' );
					fusionSelectOptions(
						fusionChoices,
						rule.value,
						field === 'wp_fusion_list'
							? __( 'Select list', 'aegis-dash' )
							: __( 'Select tag', 'aegis-dash' )
					).forEach( function ( choice ) {
						const o = el(
							'option',
							{ value: choice.value },
							choice.label
						);
						if (
							String( rule.value || '' ) ===
							String( choice.value )
						) {
							o.selected = true;
						}
						input.appendChild( o );
					} );
				} else {
					input = el( 'input', {
						type: 'text',
						value: rule.value || '',
						placeholder:
							field === 'wp_fusion_list'
								? __( 'List ID or slug', 'aegis-dash' )
								: __( 'Tag ID or slug', 'aegis-dash' ),
					} );
				}
			} else {
				let placeholder = __( 'Value', 'aegis-dash' );
				if ( field === 'post_type' ) {
					placeholder = __( 'post, page, product', 'aegis-dash' );
				} else if ( field === 'user_capability' ) {
					placeholder = __( 'edit_posts', 'aegis-dash' );
				}

				input = el( 'input', {
					type: 'text',
					value: rule.value || '',
					placeholder,
				} );
			}

			input.addEventListener( 'change', function () {
				let next = input.value;
				if ( field === 'user_capability' ) {
					next = normalizeCapability( next );
					input.value = next;
				}
				rule.value = next;
				sync();
			} );

			return input;
		}

		function renderGroups() {
			groupsWrap.innerHTML = '';
			conditions.smartLogic.groups.forEach( function ( group, groupIdx ) {
				if ( groupIdx > 0 ) {
					groupsWrap.appendChild(
						el(
							'div',
							{ className: 'aegis-smart-group-or' },
							__( 'OR', 'aegis-dash' )
						)
					);
				}

				const groupEl = el( 'div', { className: 'aegis-smart-group' } );

				( group.rules || [] ).forEach( function ( rule, ruleIdx ) {
					const row = el( 'div', { className: 'aegis-smart-rule' } );

					const fieldSel = el( 'select' );
					fieldOptions.forEach( function ( f ) {
						const o = el( 'option', { value: f.value }, f.label );
						if ( f.value === rule.field ) {
							o.selected = true;
						}
						fieldSel.appendChild( o );
					} );
					fieldSel.addEventListener( 'change', function () {
						rule.field = fieldSel.value;
						rule.value = '';
						if (
							operatorsFor( rule.field ).every( function ( o ) {
								return o.value !== rule.operator;
							} )
						) {
							rule.operator = defaultOperatorFor( rule.field );
						}
						renderGroups();
						sync();
					} );
					row.appendChild( fieldSel );

					const opSel = el( 'select' );
					const ops = operatorsFor( rule.field );
					if (
						ops.every( function ( o ) {
							return o.value !== rule.operator;
						} )
					) {
						rule.operator = defaultOperatorFor( rule.field );
					}
					ops.forEach( function ( o ) {
						const opt = el( 'option', { value: o.value }, o.label );
						if ( o.value === rule.operator ) {
							opt.selected = true;
						}
						opSel.appendChild( opt );
					} );
					opSel.addEventListener( 'change', function () {
						rule.operator = opSel.value;
						sync();
					} );
					row.appendChild( opSel );

					const valueInput = valueInputFor( rule );
					if ( valueInput ) {
						row.appendChild( valueInput );
					}

					const removeBtn = el(
						'button',
						{
							type: 'button',
							className: 'aegis-smart-rule-remove',
							title: __( 'Remove', 'aegis-dash' ),
							onClick() {
								group.rules.splice( ruleIdx, 1 );
								renderGroups();
								sync();
							},
						},
						'\u00D7'
					);
					row.appendChild( removeBtn );
					groupEl.appendChild( row );
				} );

				const actions = el( 'div', {
					className: 'aegis-smart-group-actions',
				} );
				const addRule = el(
					'button',
					{
						type: 'button',
						className: 'button aegis-smart-add-rule',
						onClick() {
							group.rules.push( {
								field: 'post_type',
								operator: 'contains',
								value: '',
							} );
							renderGroups();
							sync();
						},
					},
					__( '+ And', 'aegis-dash' )
				);
				actions.appendChild( addRule );
				groupEl.appendChild( actions );
				groupsWrap.appendChild( groupEl );
			} );
		}

		renderGroups();

		const addGroup = el(
			'button',
			{
				type: 'button',
				className: 'button button-primary aegis-smart-add-group',
				onClick() {
					conditions.smartLogic.groups.push( {
						relation: 'all',
						rules: [
							{
								field: 'post_type',
								operator: 'contains',
								value: '',
							},
						],
					} );
					renderGroups();
					sync();
				},
			},
			__( '+ Add new group', 'aegis-dash' )
		);
		builder.appendChild( addGroup );

		sync();
	}

	function initTagChips( container, hiddenInput, initialTags ) {
		const tags = Array.isArray( initialTags ) ? initialTags.slice() : [];

		container.className = 'aegis-tag-chips';
		const input = el( 'input', {
			type: 'text',
			className: 'aegis-tag-chips-input',
			placeholder: __( 'Add tag…', 'aegis-dash' ),
		} );

		function render() {
			container.innerHTML = '';
			tags.forEach( function ( tag, idx ) {
				const chip = el( 'span', { className: 'aegis-tag-chip' } );
				const remove = el(
					'button',
					{
						type: 'button',
						className: 'aegis-tag-chip-remove',
						onClick() {
							tags.splice( idx, 1 );
							render();
						},
					},
					'\u00D7'
				);
				chip.appendChild( remove );
				chip.appendChild( document.createTextNode( tag ) );
				container.appendChild( chip );
			} );
			container.appendChild( input );
			if ( hiddenInput ) {
				hiddenInput.value = tags.join( ',' );
			}
		}

		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' || e.key === ',' ) {
				e.preventDefault();
				const val = input.value.trim().replace( /,$/, '' );
				if ( val && tags.indexOf( val ) === -1 ) {
					tags.push( val );
					input.value = '';
					render();
				}
			}
		} );

		render();
	}

	window.AegisSmartConditions = {
		initMount,
		initTagChips,
	};

	const legacyMount = document.getElementById( 'aegis-conditions-ui' );
	const legacyTextarea = document.getElementById( 'aegis_conditions' );
	if ( legacyMount && legacyTextarea && window.aegisConditionsConfig ) {
		initMount( legacyMount, legacyTextarea, window.aegisConditionsConfig );
	}

	const snippetMount = document.getElementById( 'aegis-smart-conditions-ui' );
	const snippetTextarea = document.getElementById( 'snippet_conditions' );
	if (
		snippetMount &&
		snippetTextarea &&
		window.aegisSnippetConditionsConfig
	) {
		initMount(
			snippetMount,
			snippetTextarea,
			window.aegisSnippetConditionsConfig
		);
	}

	const tagContainer = document.getElementById( 'aegis-snippet-tags' );
	const tagHidden = document.getElementById( 'snippet_tags' );
	if ( tagContainer && tagHidden && window.aegisSnippetConditionsConfig ) {
		initTagChips(
			tagContainer,
			tagHidden,
			window.aegisSnippetConditionsConfig.tags || []
		);
	}

	const hookTagContainer = document.getElementById(
		'aegis-hook-pattern-tags'
	);
	const hookTagHidden = document.getElementById( 'aegis_tags' );
	if (
		hookTagContainer &&
		hookTagHidden &&
		window.aegisSnippetConditionsConfig
	) {
		initTagChips(
			hookTagContainer,
			hookTagHidden,
			window.aegisSnippetConditionsConfig.tags || []
		);
	}

	const hookMount = document.getElementById( 'aegis-smart-conditions-ui' );
	const hookTextarea = document.getElementById( 'aegis_conditions' );
	if ( hookMount && hookTextarea && window.aegisSnippetConditionsConfig ) {
		initMount(
			hookMount,
			hookTextarea,
			window.aegisSnippetConditionsConfig
		);
	}
} )( window.wp );
