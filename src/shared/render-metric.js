/**
 * Render metric charts into a DOM root.
 */

import { ringHtml } from './charts/ring';
import {
	barChartHtml,
	caloriesFormatter,
	distanceFormatter,
} from './charts/bar';
import { exerciseDaysHtml } from './charts/exercise';
import { formatNumber, shortDate } from './format';

function focusLabel( today, strings ) {
	if ( today && today.is_calendar_today === false && today.date ) {
		return shortDate( today.date );
	}
	return strings.today || 'Today';
}

export function renderMetric( root, metric, data, strings = {} ) {
	if ( ! root || ! data ) {
		return;
	}

	const heroLabel = focusLabel( data.today, strings );

	switch ( metric ) {
		case 'steps':
			renderSteps( root, data, strings, heroLabel );
			break;
		case 'distance':
			root.innerHTML = barChartHtml(
				data.distance,
				distanceFormatter( strings ),
				strings,
				Number( data.today && data.today.distance_m ) || 0,
				{ focusLabel: heroLabel }
			);
			break;
		case 'calories':
			root.innerHTML = barChartHtml(
				data.calories,
				caloriesFormatter( strings ),
				strings,
				Number( data.today && data.today.calories ) || 0,
				{ focusLabel: heroLabel }
			);
			break;
		case 'exercise-days':
			root.innerHTML = exerciseDaysHtml( data.exercise_days, strings );
			break;
		default:
			root.innerHTML = '';
	}
}

function renderSteps( root, data, strings, focusLabel ) {
	const goal = Number( data.goals && data.goals.steps ) || 10000;
	const todaySteps = Number( data.today && data.today.steps ) || 0;
	const daily = ( data.steps && data.steps.daily ) || [];

	root.innerHTML =
		'<div class="forwp-health-steps-layout">' +
		'<div class="forwp-health-steps-today">' +
		'<p class="forwp-health-chart-card__kicker">' +
		focusLabel +
		'</p>' +
		ringHtml( {
			size: 140,
			stroke: 12,
			value: todaySteps,
			goal,
			sub:
				( strings.goal || 'Goal' ) + ': ' + formatNumber( goal ),
			label: ( strings.steps || 'Steps' ) + ' ' + formatNumber( todaySteps ),
		} ) +
		'</div>' +
		'<div class="forwp-health-steps-week">' +
		daily
			.map( function ( row ) {
				return (
					'<div class="forwp-health-steps-day">' +
					ringHtml( {
						size: 56,
						stroke: 5,
						value: row.value,
						goal,
						displayValue: '',
						label: shortDate( row.date ) + ' ' + formatNumber( row.value ),
					} ) +
					'<span class="forwp-health-steps-day__label">' +
					shortDate( row.date ) +
					'</span>' +
					'<span class="forwp-health-steps-day__value">' +
					formatNumber( row.value ) +
					'</span></div>'
				);
			} )
			.join( '' ) +
		'</div></div>';
}

export function renderEmpty( root, message ) {
	if ( root ) {
		root.innerHTML =
			'<p class="forwp-health-widget-empty">' +
			( message || '' ) +
			'</p>';
	}
}

export function renderLoading( root, message ) {
	if ( root ) {
		root.innerHTML =
			'<p class="forwp-health-widget-loading">' +
			( message || '…' ) +
			'</p>';
	}
}

export function renderError( root, message ) {
	if ( root ) {
		root.innerHTML =
			'<p class="forwp-health-widget-error">' +
			( message || '' ) +
			'</p>';
	}
}
