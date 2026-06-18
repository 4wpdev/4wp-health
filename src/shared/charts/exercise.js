/**
 * Exercise days ring + day dots.
 */

import { ringHtml } from './ring';
import { shortDate } from '../format';

export function exerciseDaysHtml( block, strings = {} ) {
	if ( ! block ) {
		return '';
	}

	const goal = Number( block.goal ) || 5;
	const count = Number( block.count ) || 0;

	const summary =
		ringHtml( {
			size: 120,
			stroke: 10,
			value: count,
			goal,
			color: '#2563eb',
			sub:
				count +
				' / ' +
				goal +
				' ' +
				( strings.exerciseDays || 'Exercise days' ),
			label: ( strings.exerciseDays || 'Exercise days' ) + ' ' + count,
		} ) +
		'<div class="forwp-health-exercise-dots">' +
		( block.days || [] )
			.map( function ( day ) {
				const titleParts = [ shortDate( day.date ) ];
				if ( day.value > 0 ) {
					const unit = day.value_unit || '';
					titleParts.push(
						Math.round( day.value ) + ( unit ? ' ' + unit : '' )
					);
				}
				const hasData =
					day.has_data || ( ! day.active && day.value > 0 );
				return (
					'<div class="forwp-health-exercise-dot' +
					( day.active ? ' is-active' : '' ) +
					( ! day.active && hasData ? ' has-data' : '' ) +
					'" title="' +
					titleParts.join( ' · ' ) +
					'">' +
					'<span class="forwp-health-exercise-dot__inner"></span>' +
					'<span class="forwp-health-exercise-dot__date">' +
					shortDate( day.date ) +
					'</span></div>'
				);
			} )
			.join( '' ) +
		'</div>';

	return (
		'<div class="forwp-health-exercise-layout">' + summary + '</div>'
	);
}
