/**
 * Project ESLint flat config.
 *
 * Extends the @wordpress/scripts default config and ignores compiled
 * webpack output that lives next to the TypeScript block sources. Map and
 * Modal `index.js`/`view.js` are hand-maintained sources and stay linted.
 */

const defaultConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

const builtBlocks = '{countdown,related-posts,slide,slider,toggle,toggle-content}';

module.exports = [
	{
		ignores: [
			'eslint.config.cjs',
			'webpack.blocks.config.js',
			'scripts/**',
			'tools/**',
			`src/Blocks/${ builtBlocks }/*.js`,
			`src/Blocks/${ builtBlocks }/*.js.map`,
			'**/*.asset.php',
			'assets/admin/build/**',
			'build/**',
			'dist/**',
			'aegis-dash/**',
			'coverage/**',
			'vendor/**',
			'node_modules/**',
		],
	},
	...defaultConfig,
];
