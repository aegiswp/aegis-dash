/**
 * End-to-end tests. They run against a WordPress site that already has the Aegis
 * theme and Aegis Dash active; see tests/e2e/README.md.
 */
const baseConfig = require( '@wordpress/scripts/config/playwright.config' );

module.exports = {
	...baseConfig,
	testDir: './specs',
	// The site is provided by whoever runs the tests, not started from here.
	webServer: undefined,
};
