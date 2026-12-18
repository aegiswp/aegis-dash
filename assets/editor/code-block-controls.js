/**
 * Per-block Code settings in the editor.
 *
 * The theme reads these attributes when it renders a Code block. An unset control follows the
 * site-wide default set in Aegis Dash → Blocks → Code. Pro options show only while Aegis Pro is
 * active, and the theme ignores them on the front end otherwise.
 *
 * @param {Object} wp WordPress global.
 * @package
 */
( function ( wp ) {
	'use strict';

	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { InspectorControls, BlockControls } = wp.blockEditor;
	const {
		PanelBody,
		ToggleControl,
		TextControl,
		SelectControl,
		ToolbarGroup,
		ToolbarButton,
		Dropdown,
		MenuGroup,
		MenuItem,
	} = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const config = window.aegisCodeBlock || {};
	const isPro = !! config.pro;
	const defaults = config.defaults || {};
	const languages = config.languages || {};
	const languageKeys = Object.keys( languages ).sort( ( a, b ) =>
		languages[ a ].localeCompare( languages[ b ], undefined, {
			sensitivity: 'base',
		} )
	);

	/*
	 * Field definitions: [ attribute, type, label, extra ].
	 * Types: toggle, text, number, select.
	 */
	const groups = [
		{
			title: __( 'Code', 'aegis-dash' ),
			pro: false,
			open: true,
			fields: [
				[
					'showLineNumbers',
					'toggle',
					__( 'Show line numbers', 'aegis-dash' ),
				],
				[
					'startingLine',
					'number',
					__( 'Starting line number', 'aegis-dash' ),
					{ min: 1, max: 99999 },
				],
				[
					'wrapLines',
					'toggle',
					__( 'Wrap long lines', 'aegis-dash' ),
				],
				[
					'syntaxHighlight',
					'toggle',
					__( 'Syntax highlighting', 'aegis-dash' ),
				],
				[
					'codeLanguage',
					'select',
					__( 'Language', 'aegis-dash' ),
					[
						{
							value: '',
							label: __(
								'From the language- class',
								'aegis-dash'
							),
						},
					].concat(
						languageKeys.map( ( key ) => ( {
							value: key,
							label: languages[ key ],
						} ) )
					),
				],
				[
					'languageLabel',
					'toggle',
					__( 'Show language label', 'aegis-dash' ),
				],
				[
					'tabSize',
					'number',
					__( 'Tab size', 'aegis-dash' ),
					{ min: 1, max: 8 },
				],
				[
					'disablePadding',
					'toggle',
					__( 'Remove padding', 'aegis-dash' ),
				],
				[ 'copyLabel', 'text', __( 'Copy button text', 'aegis-dash' ) ],
				[ 'copiedLabel', 'text', __( 'Copied text', 'aegis-dash' ) ],
			],
		},
		{
			title: __( 'Code lines', 'aegis-dash' ),
			pro: true,
			fields: [
				[
					'highlightLines',
					'text',
					__( 'Highlight lines', 'aegis-dash' ),
					{ placeholder: '3,7-9' },
				],
				[
					'highlightHover',
					'toggle',
					__( 'Show highlight on hover only', 'aegis-dash' ),
				],
				[
					'blurLines',
					'text',
					__( 'Blur lines', 'aegis-dash' ),
					{ placeholder: '1-2,10' },
				],
				[
					'blurReveal',
					'toggle',
					__( 'Remove blur on hover', 'aegis-dash' ),
				],
			],
		},
		{
			title: __( 'Code header and footer', 'aegis-dash' ),
			pro: true,
			fields: [
				[
					'headerStyle',
					'headers',
					__( 'Header style', 'aegis-dash' ),
				],
				[ 'headerText', 'text', __( 'Header text', 'aegis-dash' ) ],
				[
					'fileName',
					'text',
					__( 'File name', 'aegis-dash' ),
					{ placeholder: 'functions.php' },
				],
				[ 'footerText', 'text', __( 'Footer text', 'aegis-dash' ) ],
				[
					'footerLink',
					'text',
					__( 'Footer link', 'aegis-dash' ),
					{ placeholder: 'https://' },
				],
				[
					'footerLinkNewTab',
					'toggle',
					__( 'Open footer link in a new tab', 'aegis-dash' ),
				],
			],
		},
		{
			title: __( 'Code size and buttons', 'aegis-dash' ),
			pro: true,
			fields: [
				[
					'maxHeight',
					'number',
					__( 'Maximum height (px), then scroll', 'aegis-dash' ),
					{ min: 80, max: 2000 },
				],
				[
					'collapseLong',
					'toggle',
					__( 'Collapse long blocks', 'aegis-dash' ),
				],
				[
					'collapseLines',
					'number',
					__( 'Collapse after lines', 'aegis-dash' ),
					{ min: 3, max: 500 },
				],
				[
					'showMoreLabel',
					'text',
					__( 'Show more text', 'aegis-dash' ),
				],
				[
					'showLessLabel',
					'text',
					__( 'Show less text', 'aegis-dash' ),
				],
				[
					'downloadButton',
					'toggle',
					__( 'Download button', 'aegis-dash' ),
				],
				[
					'copyPosition',
					'select',
					__( 'Copy button position', 'aegis-dash' ),
					[
						{ value: '', label: __( 'Top right', 'aegis-dash' ) },
						{
							value: 'left',
							label: __( 'Top left', 'aegis-dash' ),
						},
						{
							value: 'bottom',
							label: __( 'Bottom right', 'aegis-dash' ),
						},
					],
				],
			],
		},
	];

	const attributeTypes = {
		toggle: 'boolean',
		text: 'string',
		select: 'string',
		headers: 'string',
		number: 'number',
	};

	addFilter(
		'blocks.registerBlockType',
		'aegis-dash/code-block-attributes',
		( settings, name ) => {
			if ( name !== 'core/code' ) {
				return settings;
			}

			const added = {};

			groups.forEach( ( group ) => {
				group.fields.forEach( ( field ) => {
					added[ field[ 0 ] ] = {
						type: attributeTypes[ field[ 1 ] ],
					};
				} );
			} );

			return {
				...settings,
				attributes: { ...settings.attributes, ...added },
			};
		}
	);

	/**
	 * Visual header style picker: a small drawing of each style instead of a drop-down.
	 *
	 * @param {Object}                  props          Component props.
	 * @param {string}                  props.label    Control label.
	 * @param {string}                  props.value    Selected style.
	 * @param {(value: string) => void} props.onChange Change handler.
	 * @return {Object} Element.
	 */
	function HeaderPicker( { label, value, onChange } ) {
		const bar = {
			display: 'flex',
			alignItems: 'center',
			gap: 4,
			height: 18,
			padding: '0 6px',
			borderBottom: '1px solid currentColor',
		};
		const faint = { opacity: 0.45 };
		const dot = {
			width: 5,
			height: 5,
			borderRadius: '50%',
			background: 'currentColor',
			...faint,
		};
		const text = {
			width: 26,
			height: 4,
			borderRadius: 2,
			background: 'currentColor',
			...faint,
		};
		const lines = el(
			'div',
			{ style: { padding: '5px 6px' } },
			el( 'div', {
				style: { ...text, width: 40, marginBottom: 3 },
			} ),
			el( 'div', { style: { ...text, width: 28 } } )
		);
		const sample = {
			none: el(
				'div',
				null,
				el( 'div', { style: { height: 18 } } ),
				lines
			),
			plain: el(
				'div',
				null,
				el( 'div', { style: bar }, el( 'span', { style: text } ) ),
				lines
			),
			dots: el(
				'div',
				null,
				el(
					'div',
					{ style: bar },
					el( 'span', { style: dot } ),
					el( 'span', { style: dot } ),
					el( 'span', { style: dot } ),
					el( 'span', { style: { ...text, marginLeft: 2 } } )
				),
				lines
			),
			pill: el(
				'div',
				null,
				el(
					'div',
					{ style: bar },
					el( 'span', {
						style: {
							...text,
							width: 30,
							height: 10,
							borderRadius: 5,
						},
					} )
				),
				lines
			),
		};
		const names = {
			none: __( 'None', 'aegis-dash' ),
			plain: __( 'Plain', 'aegis-dash' ),
			dots: __( 'Dots', 'aegis-dash' ),
			pill: __( 'Pill', 'aegis-dash' ),
		};

		return el(
			wp.components.BaseControl,
			{ label, __nextHasNoMarginBottom: true },
			el(
				'div',
				{
					style: {
						display: 'grid',
						gridTemplateColumns: '1fr 1fr',
						gap: 8,
					},
				},
				Object.keys( names ).map( ( key ) =>
					el(
						'button',
						{
							key,
							type: 'button',
							'aria-pressed': value === key,
							onClick: () => onChange( key ),
							style: {
								padding: 0,
								cursor: 'pointer',
								textAlign: 'center',
								background: 'transparent',
								color: 'inherit',
								border:
									value === key
										? '2px solid var(--wp-admin-theme-color, #3858e9)'
										: '1px solid var(--wpds-color-stroke-surface-neutral, #ccc)',
								borderRadius: 4,
								overflow: 'hidden',
							},
						},
						el(
							'div',
							{ style: { minHeight: 44 } },
							sample[ key ]
						),
						el(
							'div',
							{
								style: {
									fontSize: 11,
									padding: '3px 0',
									borderTop:
										'1px solid var(--wpds-color-stroke-surface-neutral, #ddd)',
								},
							},
							names[ key ]
						)
					)
				)
			)
		);
	}
	/**
	 * One control for a field definition.
	 *
	 * @param {Array}                   field         Field definition.
	 * @param {Object}                  attributes    Block attributes.
	 * @param {(attrs: Object) => void} setAttributes Block attribute setter.
	 * @return {Object} Element.
	 */
	function renderField( field, attributes, setAttributes ) {
		const [ name, type, label, extra ] = field;
		const common = { key: name, label, __nextHasNoMarginBottom: true };

		if ( type === 'headers' ) {
			return el( HeaderPicker, {
				key: name,
				label,
				// An unset style with header text or a file name shows as Plain.
				value:
					attributes[ name ] ||
					( attributes.headerText || attributes.fileName
						? 'plain'
						: 'none' ),
				onChange: ( next ) => setAttributes( { [ name ]: next } ),
			} );
		}

		if ( type === 'toggle' ) {
			const value = attributes[ name ] ?? defaults[ name ] ?? false;

			return el( ToggleControl, {
				...common,
				checked: !! value,
				onChange: ( next ) => setAttributes( { [ name ]: next } ),
			} );
		}

		if ( type === 'select' ) {
			return el( SelectControl, {
				...common,
				__next40pxDefaultSize: true,
				options: extra,
				value: attributes[ name ] || '',
				onChange: ( next ) =>
					setAttributes( { [ name ]: next || undefined } ),
			} );
		}

		if ( type === 'number' ) {
			return el( TextControl, {
				...common,
				__next40pxDefaultSize: true,
				type: 'number',
				min: extra.min,
				max: extra.max,
				value: attributes[ name ] ?? '',
				onChange: ( next ) =>
					setAttributes( {
						[ name ]: next === '' ? undefined : Number( next ),
					} ),
			} );
		}

		return el( TextControl, {
			...common,
			__next40pxDefaultSize: true,
			placeholder: ( extra && extra.placeholder ) || '',
			value: attributes[ name ] || '',
			onChange: ( next ) =>
				setAttributes( { [ name ]: next || undefined } ),
		} );
	}

	/**
	 * Toolbar dropdown that switches the block's language.
	 *
	 * @param {Object}                  props               Component props.
	 * @param {Object}                  props.attributes    Block attributes.
	 * @param {(attrs: Object) => void} props.setAttributes Block attribute setter.
	 * @return {Object} Element.
	 */
	function LanguageSwitcher( { attributes, setAttributes } ) {
		const fromClass = /\blanguage-([a-z0-9+#-]+)/i.exec(
			attributes.className || ''
		);
		const current =
			attributes.codeLanguage || ( fromClass && fromClass[ 1 ] ) || '';
		const known = languages[ current ];
		const text = current
			? ( known || current ).split( ' /' )[ 0 ]
			: __( 'Language', 'aegis-dash' );

		return el(
			ToolbarGroup,
			null,
			el( Dropdown, {
				popoverProps: { placement: 'bottom-start' },
				renderToggle: ( { isOpen, onToggle } ) =>
					el( ToolbarButton, {
						onClick: onToggle,
						'aria-expanded': isOpen,
						label: __( 'Change language', 'aegis-dash' ),
						showTooltip: true,
						children: text,
					} ),
				renderContent: ( { onClose } ) =>
					el(
						'div',
						{ style: { maxHeight: 320, overflowY: 'auto' } },
						el(
							MenuGroup,
							{ label: __( 'Language', 'aegis-dash' ) },
							el(
								MenuItem,
								{
									isSelected: ! current,
									onClick: () => {
										setAttributes( {
											codeLanguage: undefined,
											syntaxHighlight: false,
										} );
										onClose();
									},
								},
								__( 'Plain text', 'aegis-dash' )
							),
							languageKeys.map( ( key ) =>
								el(
									MenuItem,
									{
										key,
										isSelected: key === current,
										onClick: () => {
											setAttributes( {
												codeLanguage: key,
												syntaxHighlight: true,
											} );
											onClose();
										},
									},
									languages[ key ]
								)
							)
						)
					),
			} )
		);
	}

	// Rendered HTML by attribute set, so a block already seen is shown at once.
	const renderedCache = new Map();

	/**
	 * Unselected Code blocks show the exact front-end HTML.
	 *
	 * The block is rendered on the server by the same code that renders it on the front end, and the
	 * theme's front-end stylesheets are loaded in the editor, so the editor cannot drift from the site.
	 * Selecting the block switches to the editable version.
	 *
	 * @param {Object} props      Component props.
	 * @param {string} props.html Rendered front-end HTML.
	 * @return {Object} Element.
	 */
	function RenderedCode( { html } ) {
		const blockProps = wp.blockEditor.useBlockProps( {
			className: 'aegis-code-rendered',
		} );

		return el( 'div', {
			...blockProps,
			// The HTML comes from this site's own renderer, escaped the same way as on the front end.
			dangerouslySetInnerHTML: { __html: html },
		} );
	}

	/**
	 * Fetch the front-end HTML for a block's current attributes.
	 *
	 * @param {Object} attributes Block attributes.
	 * @return {string} HTML, or '' until it has loaded.
	 */
	function useRenderedHtml( attributes ) {
		const key = JSON.stringify( attributes );
		const [ html, setHtml ] = wp.element.useState(
			renderedCache.get( key ) || ''
		);

		wp.element.useEffect( () => {
			if ( renderedCache.has( key ) ) {
				setHtml( renderedCache.get( key ) );
				return undefined;
			}

			// Never show a stale render for changed attributes.
			setHtml( '' );

			let current = true;
			// Wait for a pause in typing before asking the server.
			const timer = window.setTimeout( () => {
				wp.apiFetch( {
					path: '/aegis-dash/v1/code-preview',
					method: 'POST',
					data: { attributes, content: attributes.content || '' },
				} )
					.then( ( result ) => {
						if ( result && result.html ) {
							renderedCache.set( key, result.html );
							if ( current ) {
								setHtml( result.html );
							}
						}
					} )
					.catch( () => {
						// Keep whatever is showing; the editable block still works.
					} );
			}, 600 );

			return () => {
				current = false;
				window.clearTimeout( timer );
			};
		}, [ key ] );

		return html;
	}

	/**
	 * Block edit wrapper: the rendered preview when not selected, the editable block when selected.
	 *
	 * The original edit component arrives as the BlockEdit prop.
	 *
	 * @param {Object} allProps Block edit props.
	 * @return {Object} Element.
	 */
	function CodeEdit( allProps ) {
		const { BlockEdit, ...props } = allProps;
		const html = useRenderedHtml( props.attributes );

		if ( ! props.isSelected && html ) {
			return el( RenderedCode, { html } );
		}

		const { attributes, setAttributes } = props;
		const panels = groups
			.filter( ( group ) => ! group.pro || isPro )
			.map( ( group ) =>
				el(
					PanelBody,
					{
						key: group.title,
						title: group.title,
						initialOpen: !! group.open,
					},
					group.fields.map( ( field ) =>
						renderField( field, attributes, setAttributes )
					)
				)
			);

		return el(
			Fragment,
			null,
			el( BlockEdit, props ),
			el(
				BlockControls,
				{ group: 'block' },
				el( LanguageSwitcher, { attributes, setAttributes } )
			),
			el( InspectorControls, null, panels )
		);
	}
	const withCodeControls = createHigherOrderComponent(
		( BlockEdit ) => ( props ) =>
			props.name === 'core/code'
				? el( CodeEdit, { ...props, BlockEdit } )
				: el( BlockEdit, props ),
		'withAegisCodeControls'
	);

	addFilter(
		'editor.BlockEdit',
		'aegis-dash/code-block-controls',
		withCodeControls
	);

	/*
	 * Editor colours, line highlights and blurred lines.
	 *
	 * The editable code can't hold extra elements, so the CSS Custom Highlight API paints ranges
	 * over its text instead (styled by ::highlight() rules in code-block-editor.css). The
	 * tokenizer uses the same rules the theme uses on the front end, exported by PHP.
	 */
	const highlighter = config.highlighter || {};
	const compiled = {};
	// A newline is consumed on its own, so rules anchored to a line start get tried after it.
	const plainRule = /\w+|[ \t]+|\r?\n|[\s\S]/y;
	const highlightNames = [
		'comment',
		'string',
		'number',
		'attr',
		'keyword',
		'variable',
		'type',
		'tag',
		'inserted',
		'deleted',
	].map( ( type ) => 'aegis-tok-' + type );

	/**
	 * Compiled rules for a rule set.
	 *
	 * @param {string} set Rule set name.
	 * @return {Array} Array of [ type, RegExp ].
	 */
	function rulesFor( set ) {
		if ( ! compiled[ set ] ) {
			compiled[ set ] = ( ( highlighter.rules || {} )[ set ] || [] )
				.map( ( rule ) => {
					try {
						return [
							rule[ 0 ],
							new RegExp(
								rule[ 1 ],
								rule[ 2 ].replace( /[^ims]/g, '' ) + 'y'
							),
						];
					} catch {
						// A rule the browser can't compile is skipped.
						return null;
					}
				} )
				.filter( Boolean );
		}

		return compiled[ set ];
	}

	/**
	 * Split text into typed tokens.
	 *
	 * @param {string} text Code.
	 * @param {string} set  Rule set name.
	 * @return {Array} Array of [ type, start, end ].
	 */
	function tokenize( text, set ) {
		const rules = rulesFor( set );
		const tokens = [];
		let pos = 0;

		while ( pos < text.length ) {
			let hit = null;

			for ( const [ type, re ] of rules ) {
				re.lastIndex = pos;
				const m = re.exec( text );
				if ( m && m[ 0 ] !== '' ) {
					hit = [ type, m[ 0 ].length ];
					break;
				}
			}

			if ( ! hit ) {
				plainRule.lastIndex = pos;
				pos += plainRule.exec( text )[ 0 ].length;
				continue;
			}

			tokens.push( [ hit[ 0 ], pos, pos + hit[ 1 ] ] );
			pos += hit[ 1 ];
		}

		return tokens;
	}

	/**
	 * Line numbers such as "3,7-9" as a set.
	 *
	 * @param {string} list Comma-separated numbers and ranges.
	 * @return {Set} Line numbers.
	 */
	function lineSet( list ) {
		const set = new Set();

		String( list || '' )
			.split( ',' )
			.forEach( ( part ) => {
				const m = /^\s*(\d{1,4})\s*(?:-\s*(\d{1,4}))?\s*$/.exec( part );
				if ( ! m ) {
					return;
				}
				const from = Number( m[ 1 ] );
				const to = Math.min( Number( m[ 2 ] || m[ 1 ] ), from + 500 );
				for ( let n = from; n <= to; n++ ) {
					set.add( n );
				}
			} );

		return set;
	}

	/**
	 * A Range over [ start, end ) of an element's text.
	 *
	 * @param {Document} doc   Document.
	 * @param {Array}    nodes Text nodes with offsets.
	 * @param {number}   start Start offset.
	 * @param {number}   end   End offset.
	 * @return {Range|null} Range.
	 */
	function rangeOf( doc, nodes, start, end ) {
		const first = nodes.find( ( n ) => start < n.end );
		const last = nodes.find( ( n ) => end <= n.end && end > n.start );

		if ( ! first || ! last || end <= start ) {
			return null;
		}

		const range = doc.createRange();
		range.setStart( first.node, Math.max( 0, start - first.start ) );
		range.setEnd( last.node, end - last.start );

		return range;
	}

	/**
	 * Resolve the rule set for the block's language, or ''.
	 *
	 * @param {Object} a Block attributes.
	 * @return {string} Rule set.
	 */
	function setFor( a ) {
		const fromClass = /\blanguage-([a-z0-9+#-]+)/i.exec(
			a.className || ''
		);
		const lang = String(
			a.codeLanguage || ( fromClass && fromClass[ 1 ] ) || ''
		).toLowerCase();

		return ( highlighter.aliases || {} )[ lang ] || '';
	}

	let scheduled = false;

	/** Repaint highlights for every Code block in the editor canvas. */
	function paintHighlights() {
		scheduled = false;

		const frame = document.querySelector( 'iframe[name="editor-canvas"]' );
		const doc = ( frame && frame.contentDocument ) || document;
		const win = doc.defaultView;

		if ( ! win || ! win.CSS || ! win.CSS.highlights || ! win.Highlight ) {
			return;
		}

		const buckets = {};
		const add = ( name, range ) => {
			if ( range ) {
				( buckets[ name ] = buckets[ name ] || [] ).push( range );
			}
		};
		const select = wp.data.select( 'core/block-editor' );

		doc.querySelectorAll( 'pre.wp-block-code[data-block]' ).forEach(
			( pre ) => {
				const code = pre.querySelector( 'code' ) || pre;
				const a = select.getBlockAttributes( pre.dataset.block ) || {};
				const walker = doc.createTreeWalker( code, 5 );
				const nodes = [];
				let text = '';

				// The editor stores line breaks as <br>; they count as "\n", as in the saved code.
				for ( let n = walker.nextNode(); n; n = walker.nextNode() ) {
					if ( n.nodeType === 1 ) {
						text += n.nodeName === 'BR' ? '\n' : '';
					} else {
						nodes.push( {
							node: n,
							start: text.length,
							end: text.length + n.nodeValue.length,
						} );
						text += n.nodeValue;
					}
				}

				if ( ! text || text.length > 30000 ) {
					return;
				}

				const set = setFor( a );

				if (
					set &&
					!! ( a.syntaxHighlight ?? defaults.syntaxHighlight )
				) {
					tokenize( text, set ).forEach( ( t ) =>
						add(
							'aegis-tok-' + t[ 0 ],
							rangeOf( doc, nodes, t[ 1 ], t[ 2 ] )
						)
					);
				}

				if ( isPro && ( a.highlightLines || a.blurLines ) ) {
					const marked = lineSet( a.highlightLines );
					const blurred = lineSet( a.blurLines );
					let start = 0;

					text.split( '\n' ).forEach( ( line, i ) => {
						const end = start + line.length;
						if ( marked.has( i + 1 ) ) {
							add(
								'aegis-hl',
								rangeOf( doc, nodes, start, end )
							);
						}
						if ( blurred.has( i + 1 ) ) {
							add(
								'aegis-blur',
								rangeOf( doc, nodes, start, end )
							);
						}
						start = end + 1;
					} );
				}
			}
		);

		highlightNames
			.concat( [ 'aegis-hl', 'aegis-blur' ] )
			.forEach( ( name ) => {
				if ( buckets[ name ] ) {
					const h = new win.Highlight( ...buckets[ name ] );
					h.priority =
						{ 'aegis-blur': 3, 'aegis-hl': 2 }[ name ] || 1;
					win.CSS.highlights.set( name, h );
				} else {
					win.CSS.highlights.delete( name );
				}
			} );
	}

	/** Paint on the next frame, once per burst of changes. */
	function scheduleHighlights() {
		if ( ! scheduled ) {
			scheduled = true;
			window.requestAnimationFrame( () =>
				window.setTimeout( paintHighlights, 30 )
			);
		}
	}

	/**
	 * Editor preview: mirrors the front-end settings on the block wrapper (the `<pre>`),
	 * styled by code-block-editor.css. Colours, highlighted and blurred lines are painted by
	 * paintHighlights(). Only the "Show more" button shows on the front end alone.
	 */
	const withCodePreview = createHigherOrderComponent(
		( BlockListBlock ) => ( props ) => {
			wp.element.useEffect( () => {
				if ( props.name === 'core/code' ) {
					scheduleHighlights();
				}
			} );

			if ( props.name !== 'core/code' || ! props.isSelected ) {
				return el( BlockListBlock, props );
			}

			const a = props.attributes;
			const on = ( name ) => !! ( a[ name ] ?? defaults[ name ] );
			const pro = ( name ) => ( isPro ? a[ name ] : undefined );
			const fromClass = /\blanguage-([a-z0-9+#-]+)/i.exec(
				a.className || ''
			);
			const language =
				a.codeLanguage || ( fromClass && fromClass[ 1 ] ) || '';
			const rawStyle = pro( 'headerStyle' ) || '';
			const noHeader = rawStyle === 'none';
			const headerStyle = noHeader ? '' : rawStyle;
			const languageName = language
				? languages[ language.toLowerCase() ] || language
				: '';
			const label = on( 'languageLabel' ) ? languageName : '';
			const header =
				( ! noHeader &&
					( pro( 'headerText' ) || pro( 'fileName' ) ) ) ||
				label ||
				'';
			const tag =
				! noHeader &&
				( pro( 'headerText' ) || pro( 'fileName' ) ) &&
				label
					? label
					: '';
			const footer = pro( 'footerText' ) || '';
			const maxHeight = pro( 'maxHeight' );
			const classes = [ 'aegis-code-preview' ];
			const style = { ...( props.wrapperProps?.style || {} ) };

			if ( header || headerStyle ) {
				classes.push( 'has-header' );
			}
			if ( headerStyle === 'dots' ) {
				classes.push( 'has-header-dots' );
			}
			if ( headerStyle === 'pill' ) {
				classes.push( 'has-header-pill' );
			}
			if ( on( 'copyToClipboard' ) ) {
				classes.push( 'has-icon-copy' );
			}
			if ( on( 'downloadButton' ) && isPro ) {
				classes.push( 'has-icon-download' );
			}
			if ( pro( 'highlightHover' ) ) {
				classes.push( 'has-highlight-hover' );
			}
			if ( pro( 'blurReveal' ) ) {
				classes.push( 'has-blur-reveal' );
			}
			if ( footer ) {
				classes.push( 'has-footer' );
			}
			if ( ! on( 'wrapLines' ) ) {
				classes.push( 'nowrap-lines' );
			}
			if ( a.disablePadding ) {
				classes.push( 'padding-disabled' );
			}
			if ( a.tabSize ) {
				style.tabSize = a.tabSize;
			}
			if ( maxHeight ) {
				classes.push( 'has-max-height' );
				style.maxHeight = maxHeight + 'px';
			}
			if ( isPro && on( 'collapseLong' ) ) {
				const limit = Number( a.collapseLines ) || 20;
				const total = String( a.content || '' ).split( '\n' ).length;

				if ( total > limit ) {
					classes.push( 'is-collapse-preview' );
					style[ '--aegis-code-lines' ] = limit;
				}
			}
			if ( on( 'showLineNumbers' ) ) {
				classes.push( 'show-line-numbers' );
				const text = String( a.content || '' )
					.replace( /<br\s*\/?>/gi, '\n' )
					.replace( /<[^>]+>/g, '' );
				const count = Math.min( text.split( '\n' ).length, 500 );
				const start =
					Number( a.startingLine ) > 1 ? Number( a.startingLine ) : 1;
				style[ '--aegis-code-gutter' ] =
					'"' +
					Array.from( { length: count }, ( _, i ) => start + i ).join(
						'\\A '
					) +
					'"';
			}

			return el( BlockListBlock, {
				...props,
				className: [ props.className, ...classes ]
					.filter( Boolean )
					.join( ' ' ),
				wrapperProps: {
					...props.wrapperProps,
					'data-header': header + ( tag ? '  ·  ' + tag : '' ),
					'data-footer': footer,
					style,
				},
			} );
		},
		'withAegisCodePreview'
	);

	addFilter(
		'editor.BlockListBlock',
		'aegis-dash/code-block-preview',
		withCodePreview
	);
} )( window.wp );
