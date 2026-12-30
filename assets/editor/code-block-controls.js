/**
 * Per-block Code settings in the editor.
 *
 * The theme reads these attributes when it renders a Code block. An unset control follows the
 * site-wide default set in Aegis Dash → Blocks → Code. Aegis Pro adds its own controls, preview
 * and highlights through the `aegis.codeBlock.groups`, `aegis.codeBlock.preview` and
 * `aegis.codeBlock.paint` hooks.
 *
 * @param {Object} wp WordPress global.
 * @package
 */
( function ( wp ) {
	'use strict';

	const { addFilter, applyFilters, doAction } = wp.hooks;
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
	const freeGroups = [
		{
			title: __( 'Code', 'aegis-dash' ),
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
	];

	const attributeTypes = {
		toggle: 'boolean',
		text: 'string',
		select: 'string',
		number: 'number',
	};

	/*
	 * Attributes Aegis Pro edits. They stay registered here so a post saved with them keeps its
	 * values when it is edited while Aegis Pro is inactive; Gutenberg drops unregistered ones.
	 */
	const proAttributeTypes = {
		highlightLines: 'string',
		highlightHover: 'boolean',
		blurLines: 'string',
		blurReveal: 'boolean',
		headerStyle: 'string',
		headerText: 'string',
		fileName: 'string',
		footerText: 'string',
		footerLink: 'string',
		footerLinkNewTab: 'boolean',
		maxHeight: 'number',
		collapseLong: 'boolean',
		collapseLines: 'number',
		showMoreLabel: 'string',
		showLessLabel: 'string',
		downloadButton: 'boolean',
		copyPosition: 'string',
	};

	addFilter(
		'blocks.registerBlockType',
		'aegis-dash/code-block-attributes',
		( settings, name ) => {
			if ( name !== 'core/code' ) {
				return settings;
			}

			const added = {};

			Object.keys( proAttributeTypes ).forEach( ( key ) => {
				added[ key ] = { type: proAttributeTypes[ key ] };
			} );

			freeGroups.forEach( ( group ) => {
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
	 * One control for a field definition.
	 *
	 * @param {Array|Object}            field         Field definition, or a function returning a custom control.
	 * @param {Object}                  attributes    Block attributes.
	 * @param {(attrs: Object) => void} setAttributes Block attribute setter.
	 * @return {Object} Element.
	 */
	function renderField( field, attributes, setAttributes ) {
		if ( typeof field === 'function' ) {
			return field( attributes, setAttributes );
		}

		const [ name, type, label, extra ] = field;
		const common = { key: name, label, __nextHasNoMarginBottom: true };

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
		const panels = applyFilters( 'aegis.codeBlock.groups', freeGroups ).map(
			( group ) =>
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
	// Names painted last time, so a name that no longer has a range is cleared.
	let painted = highlightNames;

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
		const priorities = {};
		const add = ( name, range, priority ) => {
			if ( range ) {
				( buckets[ name ] = buckets[ name ] || [] ).push( range );
				priorities[ name ] = priority || 1;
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

				doAction( 'aegis.codeBlock.paint', {
					text,
					attributes: a,
					add: ( name, from, to, priority ) =>
						add( name, rangeOf( doc, nodes, from, to ), priority ),
				} );
			}
		);

		painted.concat( Object.keys( buckets ) ).forEach( ( name ) => {
			if ( buckets[ name ] ) {
				const h = new win.Highlight( ...buckets[ name ] );
				h.priority = priorities[ name ];
				win.CSS.highlights.set( name, h );
			} else {
				win.CSS.highlights.delete( name );
			}
		} );
		painted = Object.keys( buckets );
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
			const fromClass = /\blanguage-([a-z0-9+#-]+)/i.exec(
				a.className || ''
			);
			const language =
				a.codeLanguage || ( fromClass && fromClass[ 1 ] ) || '';
			const languageName = language
				? languages[ language.toLowerCase() ] || language
				: '';
			const label = on( 'languageLabel' ) ? languageName : '';
			const classes = [ 'aegis-code-preview' ];
			const style = { ...( props.wrapperProps?.style || {} ) };

			if ( label ) {
				classes.push( 'has-header' );
			}
			if ( on( 'copyToClipboard' ) ) {
				classes.push( 'has-icon-copy' );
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
			if ( on( 'showLineNumbers' ) ) {
				classes.push( 'show-line-numbers' );
				const lines = String( a.content || '' ).split(
					/<br\s*\/?>|\n/i
				).length;
				const count = Math.min( lines, 500 );
				const start =
					Number( a.startingLine ) > 1 ? Number( a.startingLine ) : 1;
				style[ '--aegis-code-gutter' ] =
					'"' +
					Array.from( { length: count }, ( _, i ) => start + i ).join(
						'\\A '
					) +
					'"';
			}

			const preview = applyFilters(
				'aegis.codeBlock.preview',
				{
					classes,
					style,
					data: { 'data-header': label, 'data-footer': '' },
				},
				a,
				{ defaults, languageLabel: label }
			);

			return el( BlockListBlock, {
				...props,
				className: [ props.className, ...preview.classes ]
					.filter( Boolean )
					.join( ' ' ),
				wrapperProps: {
					...props.wrapperProps,
					...preview.data,
					style: preview.style,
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
