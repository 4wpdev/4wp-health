/**
 * Editor chart preview (REST + shared render).
 */

import { useEffect, useRef } from '@wordpress/element';
import { useBlockProps } from '@wordpress/block-editor';
import { configureApi } from './api';
import { mountChartRoot } from './hydrate';
import { initFromConfig, setState } from './store';

export function ChartPreview( { metric, attributes, title } ) {
	const ref = useRef( null );
	const blockProps = useBlockProps( {
		className: 'forwp-health-block-chart is-editor-preview',
	} );

	useEffect( () => {
		const cfg = window.forwpHealthCharts || {};
		configureApi( cfg );
		initFromConfig( cfg );

		if ( attributes.userId ) {
			setState( { userId: attributes.userId } );
		}
		if ( attributes.days ) {
			setState( { days: attributes.days } );
		}
	}, [ attributes.userId, attributes.days ] );

	useEffect( () => {
		if ( ! ref.current ) {
			return undefined;
		}

		ref.current.setAttribute( 'data-forwp-health-metric', metric );
		ref.current.setAttribute(
			'data-forwp-health-days',
			String( attributes.days || 7 )
		);
		if ( attributes.userId ) {
			ref.current.setAttribute(
				'data-forwp-health-user-id',
				String( attributes.userId )
			);
		}

		const strings = ( window.forwpHealthCharts || {} ).strings || {};
		const unsub = mountChartRoot( ref.current, strings );
		return typeof unsub === 'function' ? unsub : undefined;
	}, [ metric, attributes.days, attributes.userId ] );

	return (
		<div { ...blockProps }>
			{ title ? <strong>{ title }</strong> : null }
			<div ref={ ref } />
		</div>
	);
}

export function defaultInspectorAttributes() {
	return {
		days: { type: 'number', default: 7 },
		userId: { type: 'number', default: 0 },
	};
}
