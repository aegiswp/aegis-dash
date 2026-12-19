/**
 * Slider Block - Editor Component
 *
 * @package
 * @since   1.0.0
 */

import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
	InnerBlocks,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import type { BlockEditorSelectors } from '../../types/block-editor';
import {
	PanelBody,
	SelectControl,
	ToggleControl,
	RangeControl,
	TextControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useEffect, useRef } from '@wordpress/element';
import { innerTemplate } from '../inner-template';

export type SliderAttributes = {
	type: string;
	perPage: number;
	perMove: number;
	autoplay: boolean;
	pauseOnHover: boolean;
	loop: boolean;
	drag: boolean;
	showArrows: boolean;
	showDots: boolean;
	speed: number;
	interval: number;
	direction: 'ltr' | 'rtl' | 'ttb';
	height: string;
	breakpoints: boolean;
	keyboard: boolean;
};

interface EditProps {
	attributes: SliderAttributes;
	setAttributes: ( attrs: Partial< SliderAttributes > ) => void;
	clientId: string;
}

interface SliderFeatures {
	slide: boolean;
	fade: boolean;
	navigation: boolean;
	pagination: boolean;
	loop: boolean;
	keyboard: boolean;
	responsive: boolean;
	autoplay: boolean;
}

declare global {
	interface Window {
		aegisSliderFeatures?: Partial< SliderFeatures >;
	}
}

const ALLOWED_BLOCKS = [ 'aegis/slide' ];

export const TEMPLATE: [ string, Record< string, unknown > ][] = [
	[ 'aegis/slide', {} ],
	[ 'aegis/slide', {} ],
	[ 'aegis/slide', {} ],
];

function sliderFeatures(): SliderFeatures {
	const raw = window.aegisSliderFeatures;

	if ( ! raw ) {
		return {
			slide: true,
			fade: true,
			navigation: true,
			pagination: true,
			loop: true,
			keyboard: true,
			responsive: true,
			autoplay: true,
		};
	}

	return {
		slide: !! raw.slide,
		fade: !! raw.fade,
		navigation: !! raw.navigation,
		pagination: !! raw.pagination,
		loop: !! raw.loop,
		keyboard: !! raw.keyboard,
		responsive: !! raw.responsive,
		autoplay: !! raw.autoplay,
	};
}

export default function Edit( {
	attributes,
	setAttributes,
	clientId,
}: EditProps ) {
	const extras = sliderFeatures();
	const previewPerPage =
		attributes.type === 'fade' ? 1 : Math.max( 1, attributes.perPage || 1 );
	const listRef = useRef< HTMLDivElement | null >( null );
	const slideCount = useSelect(
		( select ) =>
			(
				select( blockEditorStore ) as unknown as BlockEditorSelectors
			 ).getBlockCount( clientId ),
		[ clientId ]
	);
	const selectedSlideClientId = useSelect(
		( select ) => {
			const store = select(
				blockEditorStore
			) as unknown as BlockEditorSelectors;
			const selectedId = store.getSelectedBlockClientId();
			if ( ! selectedId ) {
				return null;
			}
			if ( store.getBlockRootClientId( selectedId ) === clientId ) {
				return selectedId;
			}
			let current: string | null = selectedId;
			while ( current ) {
				const parentId = store.getBlockRootClientId( current );
				if ( parentId === clientId ) {
					return current;
				}
				current = parentId;
			}
			return null;
		},
		[ clientId ]
	);
	const showArrows = extras.navigation && attributes.showArrows;
	const showDots = extras.pagination && attributes.showDots;
	const blockProps = useBlockProps( {
		className: [
			'aegis-slider-editor',
			`aegis-slider-type-${ attributes.type }`,
			previewPerPage === 1 ? 'is-single-page' : '',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: {
			'--aegis-slider-per-page': String( previewPerPage ),
		} as Record< string, string >,
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'aegis-slider-editor__list', ref: listRef },
		{
			allowedBlocks: ALLOWED_BLOCKS,
			template: innerTemplate( TEMPLATE ),
			orientation: 'horizontal',
			renderAppender: InnerBlocks.ButtonBlockAppender,
		}
	);

	// Keep the active slide fully in view while editing (avoids "half slider").
	useEffect( () => {
		if ( ! selectedSlideClientId || ! listRef.current ) {
			return;
		}
		const slide = listRef.current.querySelector(
			`[data-block="${ selectedSlideClientId }"]`
		);
		slide?.scrollIntoView( {
			behavior: 'smooth',
			block: 'nearest',
			inline: 'start',
		} );
	}, [ selectedSlideClientId ] );

	const typeOptions = [
		{ label: __( 'Slider', 'aegis-dash' ), value: 'slider' },
		{
			label: __( 'Marquee', 'aegis-dash' ),
			value: 'marquee',
		},
		extras.fade
			? { label: __( 'Fade', 'aegis-dash' ), value: 'fade' }
			: null,
	].filter( Boolean ) as { label: string; value: string }[];

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Slider Settings', 'aegis-dash' ) }>
					<SelectControl
						label={ __( 'Type', 'aegis-dash' ) }
						value={ attributes.type }
						options={ typeOptions }
						onChange={ ( value ) =>
							setAttributes(
								value === 'fade'
									? { type: value, perPage: 1 }
									: { type: value }
							)
						}
					/>
					<RangeControl
						label={ __( 'Slides Per Page', 'aegis-dash' ) }
						value={ attributes.perPage }
						onChange={ ( value ) =>
							setAttributes( { perPage: value } )
						}
						min={ 1 }
						max={ attributes.type === 'fade' ? 1 : 6 }
					/>
					<RangeControl
						label={ __( 'Slides Per Move', 'aegis-dash' ) }
						value={ attributes.perMove }
						onChange={ ( value ) =>
							setAttributes( { perMove: value } )
						}
						min={ 1 }
						max={ attributes.perPage }
					/>
					<RangeControl
						label={ __( 'Transition Speed (ms)', 'aegis-dash' ) }
						value={ attributes.speed }
						onChange={ ( value ) =>
							setAttributes( { speed: value } )
						}
						min={ 100 }
						max={ 2000 }
						step={ 100 }
					/>
					<SelectControl
						label={ __( 'Direction', 'aegis-dash' ) }
						value={ attributes.direction }
						options={ [
							{
								label: __( 'Left to Right', 'aegis-dash' ),
								value: 'ltr',
							},
							{
								label: __( 'Right to Left', 'aegis-dash' ),
								value: 'rtl',
							},
							{
								label: __( 'Top to Bottom', 'aegis-dash' ),
								value: 'ttb',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { direction: value } )
						}
					/>
					{ attributes.direction === 'ttb' && (
						<TextControl
							label={ __( 'Height', 'aegis-dash' ) }
							value={ attributes.height }
							onChange={ ( value ) =>
								setAttributes( { height: value } )
							}
							help={ __(
								'Required for vertical sliders (e.g. 400px).',
								'aegis-dash'
							) }
						/>
					) }
				</PanelBody>

				{ extras.autoplay && (
					<PanelBody
						title={ __( 'Autoplay', 'aegis-dash' ) }
						initialOpen={ false }
					>
						<ToggleControl
							label={ __( 'Enable Autoplay', 'aegis-dash' ) }
							checked={ attributes.autoplay }
							onChange={ ( value ) =>
								setAttributes( { autoplay: value } )
							}
						/>
						{ attributes.autoplay && (
							<>
								<RangeControl
									label={ __(
										'Interval (ms)',
										'aegis-dash'
									) }
									value={ attributes.interval }
									onChange={ ( value ) =>
										setAttributes( { interval: value } )
									}
									min={ 1000 }
									max={ 15000 }
									step={ 500 }
								/>
								<ToggleControl
									label={ __(
										'Pause on Hover',
										'aegis-dash'
									) }
									checked={ attributes.pauseOnHover }
									onChange={ ( value ) =>
										setAttributes( { pauseOnHover: value } )
									}
								/>
							</>
						) }
					</PanelBody>
				) }

				<PanelBody
					title={ __( 'Navigation', 'aegis-dash' ) }
					initialOpen={ false }
				>
					{ extras.navigation && (
						<ToggleControl
							label={ __( 'Show Arrows', 'aegis-dash' ) }
							checked={ attributes.showArrows }
							onChange={ ( value ) =>
								setAttributes( { showArrows: value } )
							}
						/>
					) }
					{ extras.pagination && (
						<ToggleControl
							label={ __( 'Show Dots', 'aegis-dash' ) }
							checked={ attributes.showDots }
							onChange={ ( value ) =>
								setAttributes( { showDots: value } )
							}
						/>
					) }
					{ extras.loop && (
						<ToggleControl
							label={ __( 'Loop', 'aegis-dash' ) }
							checked={ attributes.loop }
							onChange={ ( value ) =>
								setAttributes( { loop: value } )
							}
						/>
					) }
					<ToggleControl
						label={ __( 'Drag', 'aegis-dash' ) }
						checked={ attributes.drag }
						onChange={ ( value ) =>
							setAttributes( { drag: value } )
						}
					/>
					{ extras.keyboard && (
						<ToggleControl
							label={ __( 'Keyboard Navigation', 'aegis-dash' ) }
							checked={ attributes.keyboard }
							onChange={ ( value ) =>
								setAttributes( { keyboard: value } )
							}
							help={ __(
								'Arrow keys move slides when the slider is focused.',
								'aegis-dash'
							) }
						/>
					) }
				</PanelBody>

				{ extras.responsive && (
					<PanelBody
						title={ __( 'Responsive', 'aegis-dash' ) }
						initialOpen={ false }
					>
						<ToggleControl
							label={ __(
								'Enable Responsive Breakpoints',
								'aegis-dash'
							) }
							checked={ attributes.breakpoints }
							onChange={ ( value ) =>
								setAttributes( { breakpoints: value } )
							}
							help={ __(
								'Automatically reduces slides per page on smaller screens.',
								'aegis-dash'
							) }
						/>
					</PanelBody>
				) }
			</InspectorControls>

			<div className="aegis-slider-editor__preview">
				<div className="aegis-slider-editor__label">
					{ __( 'Slider', 'aegis-dash' ) }
					<span className="aegis-slider-editor__badge">
						{ previewPerPage } { __( 'per page', 'aegis-dash' ) }
					</span>
				</div>
				<div className="aegis-slider-editor__viewport">
					{ showArrows && (
						<span
							className="aegis-slider-editor__arrow is-prev"
							aria-hidden="true"
						/>
					) }
					<div { ...innerBlocksProps } />
					{ showArrows && (
						<span
							className="aegis-slider-editor__arrow is-next"
							aria-hidden="true"
						/>
					) }
				</div>
				{ showDots && slideCount > 0 && (
					<div
						className="aegis-slider-editor__dots"
						aria-hidden="true"
					>
						{ Array.from( { length: slideCount } ).map(
							( _, index ) => (
								<span
									key={ index }
									className={
										index === 0 ? 'is-active' : undefined
									}
								/>
							)
						) }
					</div>
				) }
			</div>
		</div>
	);
}
