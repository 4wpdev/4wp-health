/**
 * Block view bootstrap.
 */

import domReady from '@wordpress/dom-ready';
import { configureApi } from './api';
import { mountControls } from './controls-mount';
import { mountChartRoot } from './hydrate';
import { initFromConfig } from './store';

export function initMetricBlockView( blockClass, metric ) {
	domReady( () => {
		const cfg = window.forwpHealthCharts || {};
		const strings = cfg.strings || {};

		configureApi( cfg );
		initFromConfig( cfg );

		document.querySelectorAll( '.' + blockClass ).forEach( ( block ) => {
			const root = block.querySelector(
				'[data-forwp-health-metric="' + metric + '"]'
			);
			if ( root ) {
				mountChartRoot( root, strings );
			}
		} );
	} );
}

export function initControlsBlockView( blockClass ) {
	domReady( () => {
		const cfg = window.forwpHealthCharts || {};
		configureApi( cfg );
		initFromConfig( cfg );

		document.querySelectorAll( '.' + blockClass ).forEach( ( block ) => {
			const root = block.querySelector(
				'[data-forwp-health-metric="controls"]'
			);
			if ( root ) {
				mountControls( root, cfg.strings || {} );
			}
		} );
	} );
}
