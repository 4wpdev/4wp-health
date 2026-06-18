/**
 * Customer + period controls (dashboard widget + block).
 */

import { fetchCustomers } from './api';
import { defaultCustomRange } from './format';
import { getState, setState, subscribe } from './store';

function normalizeCustomDates( fromInput, toInput ) {
	let from = fromInput.value;
	let to = toInput.value;

	if ( ! from || ! to ) {
		return null;
	}

	if ( from > to ) {
		const swap = from;
		from = to;
		to = swap;
		fromInput.value = from;
		toInput.value = to;
	}

	return { from, to };
}

function syncPeriodUi( root, state ) {
	const periodSelect = root.querySelector( '[data-forwp-health-period-select]' );
	const customRange = root.querySelector( '[data-forwp-health-custom-range]' );
	const dateFrom = root.querySelector( '[data-forwp-health-date-from]' );
	const dateTo = root.querySelector( '[data-forwp-health-date-to]' );

	if ( ! periodSelect ) {
		return;
	}

	const isCustom =
		state.periodMode === 'custom' || ( state.from && state.to );

	if ( isCustom ) {
		periodSelect.value = 'custom';
		if ( customRange ) {
			customRange.hidden = false;
		}
		if ( dateFrom && state.from ) {
			dateFrom.value = state.from;
		}
		if ( dateTo && state.to ) {
			dateTo.value = state.to;
		}
		return;
	}

	periodSelect.value = String( state.days || 7 );
	if ( customRange ) {
		customRange.hidden = true;
	}
}

function applyCustomRange( periodSelect, customRange, dateFrom, dateTo ) {
	if ( ! dateFrom || ! dateTo ) {
		return false;
	}

	const range = normalizeCustomDates( dateFrom, dateTo );
	if ( ! range ) {
		return false;
	}

	if ( periodSelect ) {
		periodSelect.value = 'custom';
	}
	if ( customRange ) {
		customRange.hidden = false;
	}

	setState( {
		periodMode: 'custom',
		from: range.from,
		to: range.to,
	} );

	return true;
}

function bindPeriodControls( root ) {
	const periodSelect = root.querySelector( '[data-forwp-health-period-select]' );
	const customRange = root.querySelector( '[data-forwp-health-custom-range]' );
	const dateFrom = root.querySelector( '[data-forwp-health-date-from]' );
	const dateTo = root.querySelector( '[data-forwp-health-date-to]' );
	const applyButton = root.querySelector( '[data-forwp-health-date-apply]' );

	if ( ! periodSelect ) {
		return;
	}

	syncPeriodUi( root, getState() );
	subscribe( ( state ) => syncPeriodUi( root, state ) );

	periodSelect.addEventListener( 'change', () => {
		const value = periodSelect.value;

		if ( value === 'custom' ) {
			if ( customRange ) {
				customRange.hidden = false;
			}

			const current = getState();
			let from = current.from;
			let to = current.to;

			if ( ! from || ! to ) {
				const defaults = defaultCustomRange( current.days || 7 );
				from = defaults.from;
				to = defaults.to;
			}

			if ( dateFrom ) {
				dateFrom.value = from;
			}
			if ( dateTo ) {
				dateTo.value = to;
			}

			setState( {
				periodMode: 'custom',
				from,
				to,
			} );
			return;
		}

		if ( customRange ) {
			customRange.hidden = true;
		}

		setState( {
			periodMode: 'preset',
			days: parseInt( value, 10 ) || 7,
			from: '',
			to: '',
		} );
	} );

	function onCustomDateChange() {
		applyCustomRange( periodSelect, customRange, dateFrom, dateTo );
	}

	if ( dateFrom ) {
		dateFrom.addEventListener( 'change', onCustomDateChange );
		dateFrom.addEventListener( 'input', onCustomDateChange );
	}
	if ( dateTo ) {
		dateTo.addEventListener( 'change', onCustomDateChange );
		dateTo.addEventListener( 'input', onCustomDateChange );
	}
	if ( applyButton ) {
		applyButton.addEventListener( 'click', onCustomDateChange );
	}
}

export function mountControls( root, strings ) {
	if ( ! root || root.dataset.forwpHealthControlsMounted ) {
		return;
	}

	root.dataset.forwpHealthControlsMounted = '1';

	const customerField = root.querySelector( '.forwp-health-controls-customer' );
	const customerSelect = root.querySelector( '[data-forwp-health-customer-select]' );

	bindPeriodControls( root );

	fetchCustomers()
		.then( ( payload ) => {
			let customers = payload.customers || [];
			const canSelect = !! payload.can_select_all;
			const currentId =
				getState().userId || payload.current_user_id || 0;

			if ( customers.length === 0 && currentId ) {
				customers = [ { id: currentId, display_name: '', email: '' } ];
			}

			if ( customerField ) {
				customerField.hidden = ! canSelect && customers.length <= 1;
			}

			if ( customerSelect ) {
				customerSelect.innerHTML = customers
					.map( ( c ) => {
						const label = c.display_name || c.email || '#' + c.id;
						const selected =
							String( c.id ) === String( currentId ) ? ' selected' : '';
						return (
							'<option value="' +
							c.id +
							'"' +
							selected +
							'>' +
							label +
							'</option>'
						);
					} )
					.join( '' );

				customerSelect.addEventListener( 'change', () => {
					setState( {
						userId: parseInt( customerSelect.value, 10 ) || 0,
					} );
				} );
			}
		} )
		.catch( () => {
			// Period controls still work without customer list.
		} );

	void strings;
}
