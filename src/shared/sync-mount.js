/**
 * Compact sync button (plugin Dashboard toolbar).
 */

import { fetchSyncStatus, runSync } from './api';

export function mountSyncButton( container, strings, onComplete ) {
	if ( ! container ) {
		return;
	}

	const syncBtn = container.querySelector( '#forwp-health-dashboard-sync-now' );
	const statusEl = container.querySelector( '#forwp-health-dashboard-sync-status' );
	const defaultLabel = syncBtn ? syncBtn.textContent : '';

	function setStatus( message ) {
		if ( statusEl ) {
			statusEl.textContent = message || '';
		}
	}

	function applyStatus( sync ) {
		const connected = !! ( sync && sync.connected );
		container.hidden = ! connected;

		if ( syncBtn ) {
			syncBtn.disabled = ! connected;
			if ( connected && defaultLabel ) {
				syncBtn.textContent = defaultLabel;
			}
		}
	}

	function loadStatus() {
		return fetchSyncStatus()
			.then( applyStatus )
			.catch( () => {
				container.hidden = true;
			} );
	}

	if ( syncBtn ) {
		syncBtn.addEventListener( 'click', () => {
			syncBtn.disabled = true;
			syncBtn.textContent = strings.syncRunning || 'Syncing…';
			setStatus( strings.syncRunning || 'Syncing…' );

			runSync()
				.then( ( res ) => {
					const isError = res.inserted === 0 && res.errors && res.errors.length;
					setStatus( res.message || strings.syncDone || 'Sync complete.' );
					if ( isError && res.message ) {
						syncBtn.setAttribute( 'title', res.message );
					} else {
						syncBtn.removeAttribute( 'title' );
					}
					return loadStatus();
				} )
				.then( () => {
					if ( typeof onComplete === 'function' ) {
						onComplete();
					}
				} )
				.catch( ( err ) => {
					const message = err.message || strings.syncFailed || 'Sync failed.';
					setStatus( message );
					syncBtn.setAttribute( 'title', message );
				} )
				.finally( () => {
					if ( syncBtn && ! container.hidden ) {
						syncBtn.disabled = false;
						syncBtn.textContent = defaultLabel;
					}
				} );
		} );
	}

	loadStatus();
}
