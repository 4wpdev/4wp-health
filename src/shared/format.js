/**
 * Value formatting for charts.
 */

export function formatNumber( value ) {
	const n = Math.round( Number( value ) || 0 );
	return n.toLocaleString();
}

export function formatDistance( meters, strings = {} ) {
	const m = Number( meters ) || 0;
	if ( m >= 1000 ) {
		return ( m / 1000 ).toFixed( 1 ) + ' ' + ( strings.km || 'km' );
	}
	return Math.round( m ) + ' ' + ( strings.m || 'm' );
}

export function shortDate( dateStr ) {
	if ( ! dateStr ) {
		return '';
	}
	const parts = dateStr.split( '-' );
	if ( parts.length !== 3 ) {
		return dateStr;
	}
	return parts[ 2 ] + '/' + parts[ 1 ];
}

export function shortHour( dateStr, hour ) {
	if ( typeof hour === 'number' && hour >= 0 && hour <= 23 ) {
		return String( hour ).padStart( 2, '0' ) + ':00';
	}
	if ( ! dateStr ) {
		return '';
	}
	const timePart = dateStr.split( 'T' )[ 1 ];
	if ( timePart ) {
		return timePart.slice( 0, 2 ) + ':00';
	}
	return '';
}

export function formatYmd( date ) {
	const d = date instanceof Date ? date : new Date( date );
	if ( Number.isNaN( d.getTime() ) ) {
		return '';
	}
	const y = d.getFullYear();
	const m = String( d.getMonth() + 1 ).padStart( 2, '0' );
	const day = String( d.getDate() ).padStart( 2, '0' );
	return y + '-' + m + '-' + day;
}

export function defaultCustomRange( spanDays ) {
	const days = Math.max( 1, spanDays || 7 );
	const to = new Date();
	const from = new Date();
	from.setDate( from.getDate() - ( days - 1 ) );
	return {
		from: formatYmd( from ),
		to: formatYmd( to ),
	};
}

export function clampRatio( value, goal ) {
	if ( ! goal || goal <= 0 ) {
		return 0;
	}
	return Math.max( 0, Math.min( 1, value / goal ) );
}
