/**
 * Hydrate chart roots (blocks + dashboard widgets).
 */

import { fetchDashboard } from './api';
import {
	renderEmpty,
	renderError,
	renderLoading,
	renderMetric,
} from './render-metric';
import { getState, subscribe, getDashboardQuery } from './store';

const cache = new Map();

function cacheKey( userId, query ) {
	if ( query.periodMode === 'custom' ) {
		return userId + ':custom:' + query.from + ':' + query.to;
	}

	return userId + ':days:' + ( query.days || 7 );
}

async function loadData( userId, query, strings ) {
	const key = cacheKey( userId, query );
	if ( cache.has( key ) ) {
		return cache.get( key );
	}

	const promise = fetchDashboard( { userId, ...query } ).then( ( data ) => {
		if ( ! data.summary || Number( data.summary.count ) <= 0 ) {
			return { empty: true, data };
		}
		return { empty: false, data };
	} );

	cache.set( key, promise );
	return promise;
}

function invalidateCache() {
	cache.clear();
}

export function refreshCharts() {
	invalidateCache();
}

export function mountChartRoot( root, strings ) {
	if ( ! root ) {
		return () => {};
	}

	const metric = root.getAttribute( 'data-forwp-health-metric' ) || '';

	function refresh() {
		const state = getState();
		const query = getDashboardQuery( state );
		const resolvedUser =
			parseInt( root.getAttribute( 'data-forwp-health-user-id' ), 10 ) ||
			state.userId ||
			0;

		const blockDays = parseInt(
			root.getAttribute( 'data-forwp-health-days' ),
			10
		);
		const resolvedQuery =
			blockDays > 0 && ! state.from
				? { periodMode: 'preset', days: blockDays }
				: query;

		renderLoading( root, strings.loading );

		loadData( resolvedUser, resolvedQuery, strings )
			.then( ( result ) => {
				if ( result.empty ) {
					renderEmpty( root, strings.empty );
					return;
				}
				renderMetric( root, metric, result.data, strings );
			} )
			.catch( ( err ) => {
				renderError( root, err.message || strings.error );
			} );
	}

	refresh();
	const unsub = subscribe( () => {
		invalidateCache();
		refresh();
	} );

	return unsub;
}

export function mountAllCharts( container, strings ) {
	const roots = container.querySelectorAll( '[data-forwp-health-metric]' );
	const unsubs = [];
	roots.forEach( ( root ) => {
		if ( root.getAttribute( 'data-forwp-health-metric' ) === 'controls' ) {
			return;
		}
		const unsub = mountChartRoot( root, strings );
		if ( typeof unsub === 'function' ) {
			unsubs.push( unsub );
		}
	} );
	return () => unsubs.forEach( ( fn ) => fn() );
}
