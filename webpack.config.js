/**
 * Extends @wordpress/scripts: block.json entries + dashboard widgets bundle.
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config.js' );

module.exports = {
	...defaultConfig,
	entry() {
		const inherited =
			typeof defaultConfig.entry === 'function'
				? defaultConfig.entry()
				: defaultConfig.entry || {};

		return {
			...inherited,
			'dashboard-widgets/index': path.resolve(
				process.cwd(),
				'src/dashboard-widgets/index.js'
			),
		};
	},
};
