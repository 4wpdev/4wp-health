/**
 * SVG ring progress (steps, exercise summary).
 */

import { clampRatio, formatNumber } from '../format';

export function ringHtml( options ) {
	const size = options.size || 120;
	const stroke = options.stroke || 10;
	const ratio = clampRatio( options.value, options.goal );
	const radius = ( size - stroke ) / 2;
	const circumference = 2 * Math.PI * radius;
	const offset = circumference * ( 1 - ratio );
	const label = options.label || '';
	const sub = options.sub || '';
	const color = options.color || '#2ea87a';

	return (
		'<div class="forwp-health-ring__wrap" style="--ring-size:' +
		size +
		'px">' +
		'<svg class="forwp-health-ring__svg" width="' +
		size +
		'" height="' +
		size +
		'" viewBox="0 0 ' +
		size +
		' ' +
		size +
		'" role="img" aria-label="' +
		escapeAttr( label ) +
		'">' +
		'<circle class="forwp-health-ring__track" cx="' +
		size / 2 +
		'" cy="' +
		size / 2 +
		'" r="' +
		radius +
		'" fill="none" stroke-width="' +
		stroke +
		'" />' +
		'<circle class="forwp-health-ring__progress" cx="' +
		size / 2 +
		'" cy="' +
		size / 2 +
		'" r="' +
		radius +
		'" fill="none" stroke="' +
		color +
		'" stroke-width="' +
		stroke +
		'" stroke-dasharray="' +
		circumference +
		'" stroke-dashoffset="' +
		offset +
		'" transform="rotate(-90 ' +
		size / 2 +
		' ' +
		size / 2 +
		')" />' +
		'</svg>' +
		'<div class="forwp-health-ring__center">' +
		'<span class="forwp-health-ring__value">' +
		( options.displayValue != null
			? options.displayValue
			: formatNumber( options.value ) ) +
		'</span>' +
		( sub
			? '<span class="forwp-health-ring__sub">' + escapeHtml( sub ) + '</span>'
			: '' ) +
		'</div></div>'
	);
}

function escapeHtml( text ) {
	return String( text )
		.replace( /&/g, '&amp;' )
		.replace( /</g, '&lt;' )
		.replace( />/g, '&gt;' );
}

function escapeAttr( text ) {
	return escapeHtml( text ).replace( /"/g, '&quot;' );
}
