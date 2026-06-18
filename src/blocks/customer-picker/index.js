import './style.scss';
import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';
import metadata from './block.json';

function Edit() {
	const blockProps = useBlockProps( {
		className: 'forwp-health-block-controls is-editor-preview',
	} );
	return (
		<div { ...blockProps }>
			<p>
				<strong>{ __( 'Health Customer Picker', '4wp-health' ) }</strong>
			</p>
			<p>{ __( 'On the frontend, trainers can switch customer and period for nearby Health blocks.', '4wp-health' ) }</p>
		</div>
	);
}

registerBlockType( metadata.name, { edit: Edit, save: () => null } );
