/**
 * Modal block editor.
 *
 * @param wp
 * @package
 */
( function ( wp ) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { SVG, Path } = wp.primitives;
	const { __ } = wp.i18n;
	const {
		InspectorControls,
		InnerBlocks,
		MediaUpload,
		MediaUploadCheck,
		useBlockProps,
	} = wp.blockEditor;
	const {
		PanelBody,
		SelectControl,
		TextControl,
		Button,
		RangeControl,
		ToggleControl,
		__experimentalUnitControl: ExperimentalUnitControl,
	} = wp.components;
	const { createElement: el } = wp.element;

	const UnitControl = ExperimentalUnitControl || TextControl;

	const icon = el(
		SVG,
		{ xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24' },
		el( Path, {
			d: 'M18 4H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H6V6h12v12zM8 8h8v2H8V8zm0 4h8v2H8v-2z',
		} )
	);

	function features() {
		return (
			( window.aegisModalEditor && window.aegisModalEditor.features ) ||
			{}
		);
	}

	function selectValue( options, current, fallback ) {
		if (
			options.some( function ( option ) {
				return option.value === current;
			} )
		) {
			return current;
		}

		return options.length ? options[ 0 ].value : fallback;
	}

	/**
	 * Small viewport diagram showing where each modal type sits on the page.
	 * @param props
	 */
	function ModalTypeGlyph( props ) {
		const type = props.type;
		const kids = [
			el( 'rect', {
				key: 'page',
				x: 0,
				y: 0,
				width: 80,
				height: 48,
				rx: 3,
				fill: '#e8e8e8',
			} ),
			el( 'rect', {
				key: 'l1',
				x: 8,
				y: 8,
				width: 44,
				height: 4,
				rx: 1,
				fill: '#c3c4c7',
			} ),
			el( 'rect', {
				key: 'l2',
				x: 8,
				y: 16,
				width: 30,
				height: 3,
				rx: 1,
				fill: '#dcdcde',
			} ),
		];
		const dim = el( 'rect', {
			key: 'dim',
			x: 0,
			y: 0,
			width: 80,
			height: 48,
			rx: 3,
			fill: '#1e1e1e',
			opacity: 0.35,
		} );
		const lines = function ( x, y, w ) {
			return [
				el( 'rect', {
					key: 'c1',
					x,
					y,
					width: w,
					height: 3,
					rx: 1,
					fill: '#c3c4c7',
				} ),
				el( 'rect', {
					key: 'c2',
					x,
					y: y + 7,
					width: w * 0.7,
					height: 3,
					rx: 1,
					fill: '#dcdcde',
				} ),
			];
		};
		if ( type === 'off-canvas' ) {
			kids.push(
				dim,
				el( 'rect', {
					key: 'p',
					x: 50,
					y: 0,
					width: 30,
					height: 48,
					fill: '#fff',
				} )
			);
			kids.push.apply( kids, lines( 55, 10, 20 ) );
		} else if ( type === 'bottom-sheet' ) {
			kids.push(
				dim,
				el( 'rect', {
					key: 'p',
					x: 0,
					y: 26,
					width: 80,
					height: 22,
					rx: 3,
					fill: '#fff',
				} )
			);
			kids.push.apply( kids, lines( 8, 32, 46 ) );
		} else if ( type === 'fullscreen' ) {
			kids.push(
				el( 'rect', {
					key: 'p',
					x: 3,
					y: 3,
					width: 74,
					height: 42,
					rx: 2,
					fill: '#fff',
				} )
			);
			kids.push.apply( kids, lines( 10, 12, 56 ) );
		} else {
			kids.push(
				dim,
				el( 'rect', {
					key: 'p',
					x: 20,
					y: 11,
					width: 40,
					height: 26,
					rx: 3,
					fill: '#fff',
				} )
			);
			kids.push.apply( kids, lines( 26, 18, 28 ) );
		}
		return el(
			'svg',
			{
				className: 'aegis-modal-type-picker__glyph',
				viewBox: '0 0 80 48',
				'aria-hidden': true,
			},
			kids
		);
	}

	function ModalTypePicker( props ) {
		return el(
			'div',
			{ className: 'aegis-modal-type-picker' },
			el(
				'p',
				{ className: 'aegis-modal-type-picker__label' },
				__( 'Modal Type', 'aegis-dash' )
			),
			el(
				'div',
				{
					className: 'aegis-modal-type-picker__grid',
					role: 'listbox',
					'aria-label': __( 'Modal Type', 'aegis-dash' ),
				},
				props.options.map( function ( item ) {
					return el(
						'button',
						{
							key: item.value,
							type: 'button',
							role: 'option',
							'aria-selected': props.value === item.value,
							className:
								'aegis-modal-type-picker__option' +
								( props.value === item.value
									? ' is-selected'
									: '' ),
							onClick() {
								props.onChange( item.value );
							},
						},
						el( ModalTypeGlyph, { type: item.value } ),
						el(
							'span',
							{ className: 'aegis-modal-type-picker__name' },
							item.label
						)
					);
				} )
			)
		);
	}

	/**
	 * Glyphs for the Trigger Type and Animation pickers.
	 * @param props
	 */
	function OptionGlyph( props ) {
		const g = '#1e1e1e';
		const m = '#c3c4c7';
		const t = props.type;
		const r = function ( key, x, y, w, h, fill, rx ) {
			return el( 'rect', {
				key,
				x,
				y,
				width: w,
				height: h,
				rx: rx || 2,
				fill,
			} );
		};
		const arrow = function ( d ) {
			return el( 'path', {
				key: 'a',
				d,
				fill: 'none',
				stroke: g,
				strokeWidth: 2,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
			} );
		};
		const map = {
			button: [
				r( 'b', 20, 14, 40, 20, g, 10 ),
				r( 'l', 30, 22, 20, 4, '#fff', 2 ),
			],
			text: [
				r( 't', 18, 20, 44, 4, g, 1 ),
				r( 'u', 18, 28, 44, 2, g, 1 ),
			],
			icon: [
				el( 'circle', { key: 'c', cx: 40, cy: 24, r: 13, fill: g } ),
				el( 'path', {
					key: 'p',
					d: 'M35 18l12 6-12 6z',
					fill: '#fff',
				} ),
			],
			image: [
				r( 'i', 18, 10, 44, 28, m, 3 ),
				el( 'path', {
					key: 'm',
					d: 'M22 34l11-12 8 8 6-6 11 10z',
					fill: g,
				} ),
			],
			scroll: [
				r( 'p', 30, 6, 20, 36, m, 3 ),
				arrow( 'M40 16v16m-6-6l6 6 6-6' ),
			],
			'exit-intent': [
				r( 'p', 18, 12, 44, 28, m, 3 ),
				arrow( 'M40 36V8m-6 6l6-6 6 6' ),
			],
			timed: [
				el( 'circle', {
					key: 'c',
					cx: 40,
					cy: 24,
					r: 14,
					fill: 'none',
					stroke: g,
					strokeWidth: 2,
				} ),
				arrow( 'M40 15v9l6 4' ),
			],
			fade: [
				r( 'a', 14, 12, 52, 24, g, 3 ),
				r( 'b', 14, 12, 26, 24, m, 3 ),
			],
			'slide-up': [
				r( 'p', 22, 8, 36, 32, m, 3 ),
				arrow( 'M40 34V14m-6 6l6-6 6 6' ),
			],
			'slide-down': [
				r( 'p', 22, 8, 36, 32, m, 3 ),
				arrow( 'M40 14v20m-6-6l6 6 6-6' ),
			],
			'slide-left': [
				r( 'p', 22, 8, 36, 32, m, 3 ),
				arrow( 'M54 24H26m6-6l-6 6 6 6' ),
			],
			'slide-right': [
				r( 'p', 22, 8, 36, 32, m, 3 ),
				arrow( 'M26 24h28m-6-6l6 6-6 6' ),
			],
			zoom: [
				r( 'o', 12, 8, 56, 32, m, 3 ),
				r( 'n', 26, 17, 28, 14, g, 2 ),
			],
			none: [ r( 'n', 20, 12, 40, 24, g, 3 ) ],
		};
		return el(
			'svg',
			{
				className: 'aegis-modal-type-picker__glyph is-option',
				viewBox: '0 0 80 48',
				'aria-hidden': true,
			},
			map[ t ] || map.none
		);
	}

	function OptionPicker( props ) {
		return el(
			'div',
			{ className: 'aegis-modal-type-picker' },
			el(
				'p',
				{ className: 'aegis-modal-type-picker__label' },
				props.label
			),
			el(
				'div',
				{
					className: 'aegis-modal-type-picker__grid is-compact',
					role: 'listbox',
					'aria-label': props.label,
				},
				props.options.map( function ( item ) {
					return el(
						'button',
						{
							key: item.value,
							type: 'button',
							role: 'option',
							'aria-selected': props.value === item.value,
							className:
								'aegis-modal-type-picker__option' +
								( props.value === item.value
									? ' is-selected'
									: '' ),
							onClick() {
								props.onChange( item.value );
							},
						},
						el( OptionGlyph, { type: item.value } ),
						el(
							'span',
							{ className: 'aegis-modal-type-picker__name' },
							item.label
						)
					);
				} )
			)
		);
	}

	function Edit( props ) {
		const { attributes, setAttributes } = props;
		const feat = features();

		const typeOptions = [
			{ label: __( 'Popup', 'aegis-dash' ), value: 'popup' },
		];
		if ( feat.offcanvas ) {
			typeOptions.push( {
				label: __( 'Off-Canvas', 'aegis-dash' ),
				value: 'off-canvas',
			} );
			typeOptions.push( {
				label: __( 'Bottom Sheet', 'aegis-dash' ),
				value: 'bottom-sheet',
			} );
		}
		if ( feat.fullscreen ) {
			typeOptions.push( {
				label: __( 'Fullscreen', 'aegis-dash' ),
				value: 'fullscreen',
			} );
		}

		const triggerOptions = [];
		if ( feat.click ) {
			triggerOptions.push( {
				label: __( 'Button', 'aegis-dash' ),
				value: 'button',
			} );
		}
		if ( feat.text ) {
			triggerOptions.push( {
				label: __( 'Text', 'aegis-dash' ),
				value: 'text',
			} );
		}
		if ( feat.icon ) {
			triggerOptions.push( {
				label: __( 'Icon', 'aegis-dash' ),
				value: 'icon',
			} );
		}
		if ( feat.image ) {
			triggerOptions.push( {
				label: __( 'Image', 'aegis-dash' ),
				value: 'image',
			} );
		}
		if ( feat.scrollDepth ) {
			triggerOptions.push( {
				label: __( 'Scroll Position', 'aegis-dash' ),
				value: 'scroll',
			} );
		}
		if ( feat.exitIntent ) {
			triggerOptions.push( {
				label: __( 'Exit Intent', 'aegis-dash' ),
				value: 'exit-intent',
			} );
		}
		if ( feat.timeDelay ) {
			triggerOptions.push( {
				label: __( 'Timed Delay', 'aegis-dash' ),
				value: 'timed',
			} );
		}

		const animationOptions = feat.animations
			? [
					{ label: __( 'Fade', 'aegis-dash' ), value: 'fade' },
					{
						label: __( 'Slide Up', 'aegis-dash' ),
						value: 'slide-up',
					},
					{
						label: __( 'Slide Down', 'aegis-dash' ),
						value: 'slide-down',
					},
					{
						label: __( 'Slide Left', 'aegis-dash' ),
						value: 'slide-left',
					},
					{
						label: __( 'Slide Right', 'aegis-dash' ),
						value: 'slide-right',
					},
					{ label: __( 'Zoom', 'aegis-dash' ), value: 'zoom' },
					{ label: __( 'None', 'aegis-dash' ), value: 'none' },
				]
			: [ { label: __( 'None', 'aegis-dash' ), value: 'none' } ];

		const modalTypeValue = selectValue(
			typeOptions,
			attributes.modalType,
			'popup'
		);
		const triggerTypeValue = selectValue(
			triggerOptions,
			attributes.triggerType,
			'button'
		);
		const animationValue = selectValue(
			animationOptions,
			attributes.animation,
			'none'
		);
		const blockProps = useBlockProps( {
			className: 'aegis-modal-editor aegis-modal-type-' + modalTypeValue,
		} );

		const inspector = [
			el(
				PanelBody,
				{
					title: __( 'Modal Settings', 'aegis-dash' ),
					key: 'settings',
				},
				el( ModalTypePicker, {
					value: modalTypeValue,
					options: typeOptions,
					onChange( value ) {
						setAttributes( { modalType: value } );
					},
				} ),
				el( TextControl, {
					label: __( 'Modal Title', 'aegis-dash' ),
					value: attributes.modalTitle,
					onChange( value ) {
						setAttributes( { modalTitle: value } );
					},
					help: __(
						'Used for accessibility. Can be visually hidden.',
						'aegis-dash'
					),
				} ),
				el( TextControl, {
					label: __( 'Modal ID', 'aegis-dash' ),
					value: attributes.modalId,
					onChange( value ) {
						setAttributes( { modalId: value } );
					},
					help: __(
						'Unique identifier. Auto-generated if empty.',
						'aegis-dash'
					),
				} )
			),
		];

		if ( triggerOptions.length ) {
			inspector.push(
				el(
					PanelBody,
					{
						title: __( 'Trigger Settings', 'aegis-dash' ),
						initialOpen: false,
						key: 'trigger',
					},
					el( OptionPicker, {
						label: __( 'Trigger Type', 'aegis-dash' ),
						value: triggerTypeValue,
						options: triggerOptions,
						onChange( value ) {
							setAttributes( { triggerType: value } );
						},
					} ),
					[ 'button', 'text', 'icon' ].indexOf( triggerTypeValue ) !==
						-1
						? el( TextControl, {
								label: __( 'Trigger Text', 'aegis-dash' ),
								value: attributes.triggerText,
								onChange( value ) {
									setAttributes( { triggerText: value } );
								},
							} )
						: null,
					triggerTypeValue === 'icon'
						? el( TextControl, {
								label: __( 'Trigger Icon HTML', 'aegis-dash' ),
								value: attributes.triggerIcon,
								onChange( value ) {
									setAttributes( { triggerIcon: value } );
								},
								help: __(
									'Inline SVG or HTML for the icon trigger. Empty uses a default icon.',
									'aegis-dash'
								),
							} )
						: null,
					triggerTypeValue === 'scroll'
						? el( RangeControl, {
								label: __(
									'Scroll Percentage (%)',
									'aegis-dash'
								),
								value: attributes.scrollTriggerPercent || 50,
								onChange( value ) {
									setAttributes( {
										scrollTriggerPercent: value,
									} );
								},
								min: 0,
								max: 100,
							} )
						: null,
					triggerTypeValue === 'scroll'
						? el( ToggleControl, {
								label: __( 'Trigger Only Once', 'aegis-dash' ),
								checked: attributes.scrollTriggerOnce !== false,
								onChange( value ) {
									setAttributes( {
										scrollTriggerOnce: value,
									} );
								},
								help: __(
									'Only trigger once per page load.',
									'aegis-dash'
								),
							} )
						: null,
					triggerTypeValue === 'exit-intent'
						? el( RangeControl, {
								label: __( 'Sensitivity (px)', 'aegis-dash' ),
								value: attributes.exitIntentSensitivity || 20,
								onChange( value ) {
									setAttributes( {
										exitIntentSensitivity: value,
									} );
								},
								min: 0,
								max: 100,
								help: __(
									'Distance from the top of the viewport to trigger.',
									'aegis-dash'
								),
							} )
						: null,
					triggerTypeValue === 'exit-intent'
						? el( RangeControl, {
								label: __( 'Delay (ms)', 'aegis-dash' ),
								value: attributes.exitIntentDelay || 0,
								onChange( value ) {
									setAttributes( { exitIntentDelay: value } );
								},
								min: 0,
								max: 5000,
								step: 100,
								help: __(
									'Wait this long after exit intent before opening.',
									'aegis-dash'
								),
							} )
						: null,
					triggerTypeValue === 'timed'
						? el( RangeControl, {
								label: __( 'Delay (seconds)', 'aegis-dash' ),
								value:
									( attributes.timedTriggerDelay || 5000 ) /
									1000,
								onChange( value ) {
									setAttributes( {
										timedTriggerDelay: value * 1000,
									} );
								},
								min: 1,
								max: 60,
							} )
						: null,
					triggerTypeValue === 'image'
						? el(
								MediaUploadCheck,
								null,
								el( MediaUpload, {
									onSelect( media ) {
										setAttributes( {
											triggerImageUrl: media.url,
											triggerImageAlt: media.alt,
										} );
									},
									allowedTypes: [ 'image' ],
									render( ref ) {
										return el(
											Button,
											{
												onClick: ref.open,
												variant: 'secondary',
											},
											attributes.triggerImageUrl
												? __(
														'Replace Image',
														'aegis-dash'
													)
												: __(
														'Select Image',
														'aegis-dash'
													)
										);
									},
								} )
							)
						: null
				)
			);
		}

		inspector.push(
			el(
				PanelBody,
				{
					title: __( 'Behavior', 'aegis-dash' ),
					initialOpen: false,
					key: 'behavior',
				},
				el( OptionPicker, {
					label: __( 'Animation', 'aegis-dash' ),
					value: animationValue,
					options: animationOptions,
					onChange( value ) {
						setAttributes( { animation: value } );
					},
				} ),
				feat.animations
					? el( RangeControl, {
							label: __(
								'Animation Duration (ms)',
								'aegis-dash'
							),
							value: attributes.animationDuration,
							onChange( value ) {
								setAttributes( { animationDuration: value } );
							},
							min: 0,
							max: 1000,
							step: 50,
						} )
					: null,
				el( ToggleControl, {
					label: __( 'Close on Escape', 'aegis-dash' ),
					checked: attributes.closeOnEsc,
					onChange( value ) {
						setAttributes( { closeOnEsc: value } );
					},
				} ),
				el( ToggleControl, {
					label: __( 'Close on Overlay Click', 'aegis-dash' ),
					checked: attributes.closeOnOverlay,
					onChange( value ) {
						setAttributes( { closeOnOverlay: value } );
					},
				} ),
				el( ToggleControl, {
					label: __( 'Show Close Button', 'aegis-dash' ),
					checked: attributes.showCloseButton,
					onChange( value ) {
						setAttributes( { showCloseButton: value } );
					},
				} ),
				attributes.showCloseButton
					? el( SelectControl, {
							label: __( 'Close Button Position', 'aegis-dash' ),
							value: attributes.closeButtonPosition,
							options: [
								{
									label: __( 'On dialog', 'aegis-dash' ),
									value: 'inside',
								},
								{
									label: __(
										'Top right of screen',
										'aegis-dash'
									),
									value: 'outside',
								},
							],
							onChange( value ) {
								setAttributes( { closeButtonPosition: value } );
							},
							help: __(
								'On dialog pins the control to the panel. Top right of screen matches the Image lightbox.',
								'aegis-dash'
							),
						} )
					: null
			),
			el(
				PanelBody,
				{
					title: __( 'Accessibility', 'aegis-dash' ),
					initialOpen: false,
					key: 'a11y',
				},
				el( ToggleControl, {
					label: __( 'Prevent Body Scroll', 'aegis-dash' ),
					checked: attributes.preventBodyScroll,
					onChange( value ) {
						setAttributes( { preventBodyScroll: value } );
					},
				} ),
				el( ToggleControl, {
					label: __( 'Focus Trap', 'aegis-dash' ),
					checked: attributes.focusTrap,
					onChange( value ) {
						setAttributes( { focusTrap: value } );
					},
					help: __(
						'Keep focus within the modal when open.',
						'aegis-dash'
					),
				} ),
				el( ToggleControl, {
					label: __( 'Return Focus', 'aegis-dash' ),
					checked: attributes.returnFocus,
					onChange( value ) {
						setAttributes( { returnFocus: value } );
					},
					help: __(
						'Return focus to trigger when modal closes.',
						'aegis-dash'
					),
				} )
			),
			el(
				PanelBody,
				{
					title: __( 'Size & Styling', 'aegis-dash' ),
					initialOpen: false,
					key: 'size',
				},
				el( UnitControl, {
					label: __( 'Width', 'aegis-dash' ),
					value: attributes.width,
					onChange( value ) {
						setAttributes( { width: value || '500px' } );
					},
				} ),
				el( UnitControl, {
					label: __( 'Max Width', 'aegis-dash' ),
					value: attributes.maxWidth,
					onChange( value ) {
						setAttributes( { maxWidth: value || '90vw' } );
					},
				} ),
				el( UnitControl, {
					label: __( 'Height', 'aegis-dash' ),
					value: attributes.height,
					onChange( value ) {
						setAttributes( { height: value || 'auto' } );
					},
				} ),
				el( UnitControl, {
					label: __( 'Max Height', 'aegis-dash' ),
					value: attributes.maxHeight,
					onChange( value ) {
						setAttributes( { maxHeight: value || '90vh' } );
					},
				} ),
				el( UnitControl, {
					label: __( 'Border Radius', 'aegis-dash' ),
					value: attributes.borderRadius,
					onChange( value ) {
						setAttributes( { borderRadius: value || '8px' } );
					},
				} ),
				el( UnitControl, {
					label: __( 'Padding', 'aegis-dash' ),
					value: attributes.padding,
					onChange( value ) {
						setAttributes( { padding: value || '24px' } );
					},
				} ),
				el( RangeControl, {
					label: __( 'Overlay Blur (px)', 'aegis-dash' ),
					value: attributes.overlayBlur,
					onChange( value ) {
						setAttributes( { overlayBlur: value } );
					},
					min: 0,
					max: 20,
				} )
			)
		);

		const triggerPreview = el(
			'div',
			{ className: 'aegis-modal-editor__trigger-preview' },
			el(
				'span',
				{
					className:
						'aegis-modal-trigger aegis-modal-trigger--' +
						triggerTypeValue,
				},
				triggerTypeValue === 'image' && attributes.triggerImageUrl
					? el( 'img', {
							src: attributes.triggerImageUrl,
							alt: attributes.triggerImageAlt,
						} )
					: el(
							'span',
							null,
							attributes.triggerText ||
								__( 'Open Modal', 'aegis-dash' )
						)
			)
		);

		return el(
			'div',
			blockProps,
			el( InspectorControls, null, inspector ),
			triggerPreview,
			el(
				'div',
				{ className: 'aegis-modal-editor__content-preview' },
				el(
					'div',
					{ className: 'aegis-modal-editor__content-label' },
					__( 'Modal Content', 'aegis-dash' ),
					modalTypeValue !== 'popup'
						? el(
								'span',
								{ className: 'aegis-modal-editor__type-badge' },
								modalTypeValue
							)
						: null
				),
				el( InnerBlocks )
			)
		);
	}

	const variations = [
		{
			name: 'popup',
			title: __( 'Popup', 'aegis-dash' ),
			description: __( 'A centered popup modal.', 'aegis-dash' ),
			attributes: { modalType: 'popup' },
			isDefault: true,
		},
	];

	const feat = features();

	if ( feat.offcanvas ) {
		variations.push(
			{
				name: 'off-canvas',
				title: __( 'Off-Canvas', 'aegis-dash' ),
				description: __( 'A side panel that slides in.', 'aegis-dash' ),
				attributes: { modalType: 'off-canvas' },
			},
			{
				name: 'bottom-sheet',
				title: __( 'Bottom Sheet', 'aegis-dash' ),
				description: __(
					'A panel that slides up from the bottom.',
					'aegis-dash'
				),
				attributes: { modalType: 'bottom-sheet' },
			}
		);
	}

	if ( feat.fullscreen ) {
		variations.push( {
			name: 'fullscreen',
			title: __( 'Fullscreen', 'aegis-dash' ),
			description: __( 'A fullscreen overlay.', 'aegis-dash' ),
			attributes: { modalType: 'fullscreen' },
		} );
	}

	registerBlockType( 'aegis/modal', {
		icon,
		edit: Edit,
		save() {
			return el( InnerBlocks.Content );
		},
		variations,
		transforms: {
			from: [
				{
					type: 'block',
					blocks: [ 'core/group' ],
					transform( attributes, innerBlocks ) {
						return wp.blocks.createBlock(
							'aegis/modal',
							{},
							innerBlocks
						);
					},
				},
			],
		},
	} );
} )( window.wp );
