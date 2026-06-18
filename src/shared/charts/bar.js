/**
 * CSS bar chart (distance, calories).
 */

import { formatNumber, formatDistance, shortDate, shortHour } from '../format';

function escapeAttr( value ) {
	return String( value ).replace( /"/g, '&quot;' );
}

function rowLabel( row, granularity ) {
	if ( granularity === 'hour' ) {
		return shortHour( row.date, row.hour );
	}
	return shortDate( row.date );
}

function summaryHtml( block, formatter, strings, todayValue, focusLabel ) {
	const isHourly = block.granularity === 'hour';
	const dailyGoal = isHourly
		? Number( block.daily_goal ) || Number( block.goal ) * 24
		: Number( block.goal ) || 1;
	const todayLine =
		todayValue > 0
			? '<span class="forwp-health-bar-chart__today">' +
			  ( focusLabel || strings.today || 'Today' ) +
			  ': ' +
			  formatter( todayValue ) +
			  '</span>'
			: '';

	return (
		'<div class="forwp-health-bar-chart__summary">' +
		todayLine +
		'<span>' +
		( strings.goal || 'Goal' ) +
		': ' +
		formatter( dailyGoal ) +
		' / ' +
		( strings.day || 'day' ) +
		'</span>' +
		'<span>' +
		formatter( block.average || 0 ) +
		( isHourly ? ' avg/h' : ' avg' ) +
		'</span></div>'
	);
}

function useRowsLayout( daily, options, granularity ) {
	if ( granularity === 'hour' ) {
		return false;
	}
	if ( options.layout === 'rows' ) {
		return true;
	}
	if ( options.layout === 'columns' ) {
		return false;
	}
	return daily.length > 7;
}

function columnsChartHtml( block, formatter, strings, todayValue, options = {} ) {
	const granularity = block.granularity || 'day';
	const barGoal = Number( block.goal ) || 1;
	const daily = block.daily || [];
	const maxVal = Math.max( barGoal, block.max || 0, 1 );
	const chartClass =
		granularity === 'hour'
			? ' forwp-health-bar-chart--hours'
			: '';

	return (
		'<div class="forwp-health-bar-chart forwp-health-bar-chart--columns' +
		chartClass +
		'">' +
		summaryHtml( block, formatter, strings, todayValue, options.focusLabel ) +
		'<div class="forwp-health-bar-chart__bars">' +
		daily
			.map( function ( row ) {
				const pct = Math.min( 100, ( row.value / maxVal ) * 100 );
				const hit = row.value >= barGoal && row.value > 0;
				const label = rowLabel( row, granularity );
				return (
					'<div class="forwp-health-bar-chart__col' +
					( hit ? ' is-goal-met' : '' ) +
					'" title="' +
					escapeAttr( label + ': ' + formatter( row.value ) ) +
					'">' +
					'<div class="forwp-health-bar-chart__bar" style="height:' +
					pct +
					'%"></div>' +
					'<span class="forwp-health-bar-chart__date">' +
					label +
					'</span></div>'
				);
			} )
			.join( '' ) +
		'</div></div>'
	);
}

function rowsChartHtml( block, formatter, strings, todayValue, options = {} ) {
	const barGoal = Number( block.goal ) || 1;
	const daily = block.daily || [];
	const maxVal = Math.max( barGoal, block.max || 0, 1 );

	return (
		'<div class="forwp-health-bar-chart forwp-health-bar-chart--rows">' +
		summaryHtml( block, formatter, strings, todayValue, options.focusLabel ) +
		'<div class="forwp-health-bar-chart__list">' +
		daily
			.map( function ( row ) {
				const pct = Math.min( 100, ( row.value / maxVal ) * 100 );
				const hit = row.value >= barGoal && row.value > 0;
				const label = rowLabel( row, block.granularity || 'day' );
				return (
					'<div class="forwp-health-bar-chart__row' +
					( hit ? ' is-goal-met' : '' ) +
					'" title="' +
					escapeAttr( label + ': ' + formatter( row.value ) ) +
					'">' +
					'<span class="forwp-health-bar-chart__date">' +
					label +
					'</span>' +
					'<div class="forwp-health-bar-chart__track">' +
					'<div class="forwp-health-bar-chart__bar-h" style="width:' +
					pct +
					'%"></div></div>' +
					'<span class="forwp-health-bar-chart__value">' +
					formatter( row.value ) +
					'</span></div>'
				);
			} )
			.join( '' ) +
		'</div></div>'
	);
}

export function barChartHtml( block, formatter, strings = {}, todayValue = 0, options = {} ) {
	if ( ! block ) {
		return '';
	}

	const daily = block.daily || [];
	const granularity = block.granularity || 'day';

	if ( useRowsLayout( daily, options, granularity ) ) {
		return rowsChartHtml( block, formatter, strings, todayValue, options );
	}

	return columnsChartHtml( block, formatter, strings, todayValue, options );
}

export function distanceFormatter( strings ) {
	return function ( v ) {
		return formatDistance( v, strings );
	};
}

export function caloriesFormatter( strings ) {
	return function ( v ) {
		return formatNumber( v ) + ' ' + ( strings.kcal || 'kcal' );
	};
}
