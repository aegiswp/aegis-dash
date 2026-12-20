const { test, expect } = require( '@wordpress/e2e-test-utils-playwright' );

// Console output that neither Aegis plugin causes.
const IGNORED_MESSAGES = [
	'JQMIGRATE',
	// Core's own theme.json gives core/button presets, and the editor then
	// warns about the stylesheet that holds them.
	'global-styles-css-custom-properties-inline-css was added to the iframe incorrectly',
	// Headless Chromium's software graphics, seen with the Map block.
	'GL Driver Message',
];

const AEGIS_BLOCKS = [
	{ name: 'aegis/countdown' },
	{ name: 'aegis/map' },
	{ name: 'aegis/modal' },
	{ name: 'aegis/related-posts' },
	{ name: 'aegis/slider', child: 'aegis/slide' },
	{ name: 'aegis/toggle', child: 'aegis/toggle-content' },
	{ name: 'aegis/tabs', child: 'aegis/tab' },
	{ name: 'aegis/image-compare' },
];

const CORE_BLOCKS = [
	{ name: 'core/group' },
	{ name: 'core/paragraph', attributes: { content: 'Text' } },
	{ name: 'core/buttons', child: 'core/button' },
	{ name: 'core/image' },
	{ name: 'core/video' },
	{ name: 'core/audio' },
];

/**
 * Opens every collapsed panel in the block inspector.
 *
 * @param {import('@playwright/test').Locator} sidebar Editor settings sidebar.
 */
async function expandPanels( sidebar ) {
	const collapsed = sidebar.locator(
		'.components-panel__body-toggle[aria-expanded="false"]'
	);
	for ( let left = await collapsed.count(); left > 0; left-- ) {
		await collapsed.first().click();
	}
}

/**
 * Opens each dropdown a locator matches, checks something appeared, closes it.
 *
 * @param {import('@playwright/test').Page}    page     Editor page.
 * @param {import('@playwright/test').Locator} triggers Buttons that open a popover or menu.
 * @return {Promise<number>} How many were opened.
 */
async function openEach( page, triggers ) {
	let opened = 0;
	for ( const trigger of await triggers.all() ) {
		if (
			! ( await trigger.isVisible() ) ||
			! ( await trigger.isEnabled() )
		) {
			continue;
		}
		const name =
			( await trigger.getAttribute( 'aria-label' ) ) ||
			( await trigger.innerText() );
		await trigger.click();
		await expect( trigger, `"${ name }" opens` ).toHaveAttribute(
			'aria-expanded',
			'true'
		);
		await page.keyboard.press( 'Escape' );
		await expect( trigger, `"${ name }" closes` ).toHaveAttribute(
			'aria-expanded',
			'false'
		);
		opened++;
	}
	return opened;
}

/**
 * Exercises the inspector and toolbar of the selected block.
 *
 * @param {import('@playwright/test').Page} page Editor page.
 */
async function exerciseControls( page ) {
	const sidebar = page.getByRole( 'region', { name: 'Editor settings' } );
	const tabs = sidebar
		.locator( '.block-editor-block-inspector' )
		.getByRole( 'tab' );
	const tabCount = await tabs.count();

	for ( let index = 0; index < Math.max( tabCount, 1 ); index++ ) {
		if ( tabCount ) {
			await tabs.nth( index ).click();
		}
		await expandPanels( sidebar );
		// Colour pickers, and the options menu of each tools panel.
		await openEach(
			page,
			sidebar.locator(
				'.block-editor-panel-color-gradient-settings__dropdown, .components-tools-panel-header button[aria-haspopup]'
			)
		);
	}

	await openEach(
		page,
		page
			.getByRole( 'toolbar', { name: 'Block tools' } )
			.locator(
				'button[aria-haspopup="true"], button[aria-haspopup="menu"]'
			)
	);
}

test.describe( 'Editor controls', () => {
	let messages;

	test.beforeEach( async ( { admin, page } ) => {
		messages = [];
		page.on( 'console', ( message ) => {
			if (
				[ 'warning', 'error' ].includes( message.type() ) &&
				! IGNORED_MESSAGES.some( ( text ) =>
					message.text().includes( text )
				)
			) {
				messages.push( message.text() );
			}
		} );
		page.on( 'pageerror', ( error ) => messages.push( error.message ) );
		await admin.createNewPost();
	} );

	for ( const { name, child, attributes } of [
		...AEGIS_BLOCKS,
		...CORE_BLOCKS,
	] ) {
		test( `${ name } panels, pickers and menus`, async ( {
			editor,
			page,
		} ) => {
			const registered = await page.evaluate(
				( block ) => !! window.wp.blocks.getBlockType( block ),
				name
			);
			test.skip( ! registered, `${ name } is not registered` );

			await editor.insertBlock( {
				name,
				attributes,
				innerBlocks: child ? [ { name: child } ] : [],
			} );
			await editor.openDocumentSettingsSidebar();

			const ids = await page.evaluate( () => {
				const store = window.wp.data.select( 'core/block-editor' );
				const root = store.getBlocks().at( -1 );
				return [ root.clientId, root.innerBlocks[ 0 ]?.clientId ];
			} );

			for ( const clientId of ids.slice( 0, child ? 2 : 1 ) ) {
				await page.evaluate(
					( id ) =>
						window.wp.data
							.dispatch( 'core/block-editor' )
							.selectBlock( id ),
					clientId
				);
				await exerciseControls( page );
			}

			await expect(
				editor.canvas.locator( `[data-block="${ ids[ 0 ] }"]` )
			).toBeAttached();
			await expect(
				editor.canvas.getByText( 'This block has encountered an error' )
			).toHaveCount( 0 );
			expect( messages ).toEqual( [] );
		} );
	}
} );
