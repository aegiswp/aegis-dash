/**
 * Webpack configuration for the Aegis block set (countdown, related-posts,
 * slide, slider, toggle, toggle-content).
 *
 * Extends `@wordpress/scripts` defaults:
 * - Discovers block.json entries under `src/`, then keeps only the blocks
 *   listed in `BUILT_BLOCKS`. Map and Modal are hand-maintained and must not
 *   be rebundled (their `index.js` is source, not output).
 * - Prefers `index.tsx` / `view.ts` when present so in-place `file:index.js`
 *   paths in block.json do not rebundle the compiled output.
 * - Emits compiled block assets in place under `src/Blocks/` so `file:` paths
 *   in block.json resolve next to the source `block.json`.
 *
 * `output.clean` is disabled because the output directory is the live `src/`
 * tree (PHP, SCSS, and TS sources must not be deleted on build).
 *
 * Run with: `wp-scripts build --webpack-copy-php --config webpack.blocks.config.js`.
 * The admin app uses wp-scripts defaults and is built by `npm run build:admin`.
 *
 * @package
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-scripts/
 */

const fs = require( 'fs' );
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

/**
 * Blocks compiled by this config. Everything else under src/Blocks is source.
 */
const BUILT_BLOCKS = [
	'countdown',
	'related-posts',
	'slide',
	'slider',
	'toggle',
	'toggle-content',
];

/**
 * Whether a webpack entry name belongs to one of the built blocks.
 *
 * @param {string} name Entry name such as `Blocks/slider/index`.
 * @return {boolean} True for built blocks.
 */
const isBuiltBlock = ( name ) =>
	BUILT_BLOCKS.some( ( block ) => name.startsWith( `Blocks/${ block }/` ) );

/**
 * Use TypeScript sources when webpack would otherwise compile the JS output.
 *
 * @param {string} entryPath Webpack entry path.
 * @return {string} Entry path to compile.
 */
const preferTypeScriptEntry = ( entryPath ) => {
	if ( typeof entryPath !== 'string' ) {
		return entryPath;
	}

	const tsx = entryPath.replace( /\.js$/, '.tsx' );
	if ( fs.existsSync( tsx ) ) {
		return tsx;
	}

	const ts = entryPath.replace( /\.js$/, '.ts' );
	if ( fs.existsSync( ts ) ) {
		return ts;
	}

	return entryPath;
};

/**
 * Walk webpack entry objects/arrays and prefer TypeScript sources.
 *
 * @param {import('webpack').Entry} entry Webpack entry.
 * @return {import('webpack').Entry} Remapped entry.
 */
const remapEntries = ( entry ) => {
	if ( typeof entry === 'function' ) {
		return remapEntries( entry() );
	}

	if ( Array.isArray( entry ) ) {
		return entry.map( preferTypeScriptEntry );
	}

	if ( entry && typeof entry === 'object' ) {
		return Object.fromEntries(
			Object.entries( entry )
				.filter( ( [ name ] ) => isBuiltBlock( name ) )
				.map( ( [ name, value ] ) => [ name, remapEntries( value ) ] )
		);
	}

	return preferTypeScriptEntry( entry );
};

/**
 * Keep wp-scripts defaults but emit into the live `src/` tree.
 *
 * @param {import('webpack').Configuration} config Default wp-scripts config.
 * @return {import('webpack').Configuration} Plugin webpack config.
 */
const withPluginOutput = ( config ) => ( {
	...config,
	entry: remapEntries( config.entry ),
	output: {
		...config.output,
		path: path.resolve( __dirname, 'src' ),
		clean: false,
	},
} );

module.exports = Array.isArray( defaultConfig )
	? defaultConfig.map( withPluginOutput )
	: withPluginOutput( defaultConfig );
