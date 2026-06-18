/**
 * WP Dashboard + plugin admin: health widgets hydration.
 */

import '../shared/styles/charts.scss';
import { configureApi } from '../shared/api';
import { mountAllCharts } from '../shared/hydrate';
import { initFromConfig } from '../shared/store';
import { mountControls } from '../shared/controls-mount';
import { mountSyncButton } from '../shared/sync-mount';
import { refreshCharts } from '../shared/hydrate';
import { getState, setState } from '../shared/store';

function boot() {
	const cfg = window.forwpHealthCharts || {};
	const strings = cfg.strings || {};

	configureApi( {
		restUrl: cfg.restUrl,
		restPath: cfg.restPath,
		nonce: cfg.nonce,
	} );

	initFromConfig( cfg );

	document
		.querySelectorAll( '[data-forwp-health-metric="controls"]' )
		.forEach( ( root ) => mountControls( root, strings ) );

	document.querySelectorAll( '.forwp-health-widgets-root' ).forEach( ( container ) => {
		mountAllCharts( container, strings );
	} );

	/* Plugin admin dashboard page (single container). */
	const adminApp = document.getElementById( 'forwp-health-dashboard-app' );
	if ( adminApp ) {
		mountAllCharts( adminApp, strings );

		const syncButton = adminApp.querySelector( '[data-forwp-health-sync-button]' );
		mountSyncButton( syncButton, strings, () => {
			refreshCharts();
			setState( getState() );
		} );
	}
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', boot );
} else {
	boot();
}
