/**
 * Shared customer / period state (dashboard widgets + customer-picker block).
 */

const listeners = new Set();

let state = {
	userId: 0,
	days: 7,
	periodMode: 'preset',
	from: '',
	to: '',
	canSelectAll: false,
};

export function getState() {
	return { ...state };
}

export function setState( partial ) {
	state = { ...state, ...partial };
	listeners.forEach( ( fn ) => fn( getState() ) );
}

export function subscribe( fn ) {
	listeners.add( fn );
	return () => listeners.delete( fn );
}

export function initFromConfig( config ) {
	if ( ! config ) {
		return;
	}
	setState( {
		userId: config.currentUserId || 0,
		days: config.defaultDays || 7,
		periodMode: 'preset',
		from: '',
		to: '',
		canSelectAll: !! config.canSelectAll,
	} );
}

/**
 * Query params for dashboard REST.
 */
export function getDashboardQuery( partialState ) {
	const current = partialState || getState();

	if ( current.from && current.to ) {
		return {
			periodMode: 'custom',
			from: current.from,
			to: current.to,
		};
	}

	return {
		periodMode: 'preset',
		days: current.days || 7,
	};
}
