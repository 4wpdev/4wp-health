import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl } from '@wordpress/components';
import { ChartPreview } from '../../shared/edit-preview';

export default function Edit( { attributes, setAttributes } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Data range', '4wp-health' ) }>
					<RangeControl
						label={ __( 'Days', '4wp-health' ) }
						value={ attributes.days || 7 }
						onChange={ ( days ) => setAttributes( { days } ) }
						min={ 1 }
						max={ 90 }
					/>
				</PanelBody>
			</InspectorControls>
			<ChartPreview
				metric="exercise-days"
				attributes={ attributes }
				title={ __( 'Exercise days', '4wp-health' ) }
			/>
		</>
	);
}
