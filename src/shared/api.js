/**
 * REST client for health dashboard data.
 */

let config = {
	restUrl: '',
	restPath: '',
	nonce: '',
};

export function configureApi( next ) {
	config = { ...config, ...next };
}

function getRestBase() {
	if ( config.restPath ) {
		return window.location.origin.replace( /\/$/, '' ) + config.restPath;
	}
	return ( config.restUrl || '' ).replace( /\/$/, '' ) + '/';
}

export async function fetchDashboard( query = {} ) {
	const params = new URLSearchParams();
	const userId = Number( query.userId ) || 0;

	if ( userId > 0 ) {
		params.set( 'user_id', String( userId ) );
	}

	if ( query.periodMode === 'custom' && query.from && query.to ) {
		params.set( 'from', query.from );
		params.set( 'to', query.to );
	} else {
		params.set( 'days', String( query.days || 7 ) );
	}

	const url =
		getRestBase().replace( /\/$/, '' ) +
		'/dashboard?' +
		params.toString();

	const res = await fetch( url, {
		credentials: 'same-origin',
		headers: {
			'X-WP-Nonce': config.nonce,
			Accept: 'application/json',
		},
	} );

	const text = await res.text();
	let data = {};
	if ( text ) {
		try {
			data = JSON.parse( text );
		} catch ( err ) {
			data = { message: text.substring( 0, 200 ) };
		}
	}

	if ( ! res.ok ) {
		throw new Error(
			( data && data.message ) || 'Request failed (' + res.status + ').'
		);
	}

	return data;
}

export async function fetchCustomers() {
	const url = getRestBase().replace( /\/$/, '' ) + '/dashboard/customers';
	const res = await fetch( url, {
		credentials: 'same-origin',
		headers: {
			'X-WP-Nonce': config.nonce,
			Accept: 'application/json',
		},
	} );

	const text = await res.text();
	let data = {};
	if ( text ) {
		data = JSON.parse( text );
	}

	if ( ! res.ok ) {
		throw new Error(
			( data && data.message ) || 'Request failed (' + res.status + ').'
		);
	}

	return data;
}

export async function fetchSyncStatus() {
	const url = getRestBase().replace( /\/$/, '' ) + '/sync';
	const res = await fetch( url, {
		credentials: 'same-origin',
		headers: {
			'X-WP-Nonce': config.nonce,
			Accept: 'application/json',
		},
	} );

	const text = await res.text();
	let data = {};
	if ( text ) {
		try {
			data = JSON.parse( text );
		} catch ( err ) {
			data = { message: text.substring( 0, 200 ) };
		}
	}

	if ( ! res.ok ) {
		throw new Error(
			( data && data.message ) || 'Request failed (' + res.status + ').'
		);
	}

	return data;
}

export async function runSync( { days = 30 } = {} ) {
	const url = getRestBase().replace( /\/$/, '' ) + '/sync';
	const res = await fetch( url, {
		method: 'POST',
		credentials: 'same-origin',
		headers: {
			'Content-Type': 'application/json',
			'X-WP-Nonce': config.nonce,
			Accept: 'application/json',
		},
		body: JSON.stringify( { days } ),
	} );

	const text = await res.text();
	let data = {};
	if ( text ) {
		try {
			data = JSON.parse( text );
		} catch ( err ) {
			data = { message: text.substring( 0, 200 ) };
		}
	}

	if ( ! res.ok ) {
		throw new Error(
			( data && data.message ) || 'Request failed (' + res.status + ').'
		);
	}

	return data;
}
