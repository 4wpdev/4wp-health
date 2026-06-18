(function () {
	'use strict';

	if (typeof window.forwpHealthAdmin === 'undefined') {
		return;
	}

	var cfg = window.forwpHealthAdmin;
	var strings = cfg.strings || {};

	function getRestBase() {
		if (cfg.restPath) {
			return window.location.origin.replace(/\/$/, '') + cfg.restPath;
		}
		return cfg.restUrl;
	}

	function api(path, options) {
		options = options || {};
		var headers = {
			'Content-Type': 'application/json',
			'X-WP-Nonce': cfg.nonce,
		};
		var url =
			getRestBase().replace(/\/$/, '') + '/' + String(path).replace(/^\//, '');

		return fetch(url, {
			credentials: 'same-origin',
			method: options.method || 'GET',
			headers: Object.assign(headers, options.headers || {}),
			body: options.body,
		}).then(function (res) {
			return res.text().then(function (text) {
				var data = {};
				if (text) {
					try {
						data = JSON.parse(text);
					} catch (err) {
						data = { message: text.substring(0, 200) };
					}
				}
				if (!res.ok) {
					var message =
						(data && data.message) ||
						'Request failed (' + res.status + ').';
					throw new Error(message);
				}
				return data;
			});
		});
	}

	function setStatus(el, message, isError, visible) {
		if (!el) {
			return;
		}
		el.textContent = message || '';
		el.hidden = !visible;
		el.classList.toggle('forwp-health-status--visible', !!visible);
		el.classList.toggle('is-error', !!isError);
	}

	function copyTextToClipboardFallback(text) {
		var textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.setAttribute('readonly', '');
		textarea.style.position = 'fixed';
		textarea.style.left = '-9999px';
		document.body.appendChild(textarea);
		textarea.select();
		var copied = false;
		try {
			copied = document.execCommand('copy');
		} catch (err) {
			copied = false;
		}
		document.body.removeChild(textarea);
		return copied;
	}

	function copyTextToClipboard(text) {
		if (!text) {
			return Promise.resolve(false);
		}
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text).then(
				function () {
					return true;
				},
				function () {
					return copyTextToClipboardFallback(text);
				}
			);
		}
		return Promise.resolve(copyTextToClipboardFallback(text));
	}

	function setActiveTab(tabId) {
		document.querySelectorAll('.forwp-health-tab').forEach(function (btn) {
			var active = btn.getAttribute('data-tab') === tabId;
			btn.classList.toggle('is-active', active);
			btn.setAttribute('aria-selected', active ? 'true' : 'false');
			btn.tabIndex = active ? 0 : -1;
		});
		document.querySelectorAll('.forwp-health-tab-panel [role="tabpanel"]').forEach(function (panel) {
			var show =
				(tabId === 'settings' && panel.id === 'forwp-health-panel-settings') ||
				(tabId === 'documentation' && panel.id === 'forwp-health-panel-documentation');
			panel.hidden = !show;
		});
	}

	function renderProviderGrid(providers) {
		var grid = document.getElementById('forwp-health-provider-grid');
		if (!grid || !Array.isArray(providers)) {
			return;
		}

		grid.innerHTML = providers
			.map(function (provider) {
				var badges =
					'<span class="forwp-health-badge' +
					(provider.implemented ? ' is-live' : '') +
					'">' +
					(provider.implemented ? 'Live' : 'Planned') +
					'</span>';
				if (provider.connected) {
					badges += '<span class="forwp-health-badge is-connected">Connected</span>';
				}
				return (
					'<article class="forwp-health-provider-card' +
					(provider.implemented ? '' : ' is-planned') +
					'">' +
					'<h4>' +
					provider.label +
					badges +
					'</h4>' +
					'<p>' +
					provider.status +
					'</p>' +
					'</article>'
				);
			})
			.join('');
	}

	function updateDevRedirectPanel(data) {
		var panel = document.getElementById('forwp-health-oauth-redirect-panel');
		var lockedNote = document.getElementById('forwp-health-dev-redirect-locked-note');
		var oauthRedirect = document.getElementById('forwp-health-oauth-redirect');
		var useSuggestedBtn = document.getElementById('forwp-health-use-suggested-redirect');
		var saveOauthBtn = document.getElementById('forwp-health-save-oauth-redirect');
		var wpconfigNote = document.getElementById('forwp-health-wpconfig-redirect-note');

		if (!panel || !data) {
			return;
		}

		var show = !!data.local_dev_redirect_help;
		panel.hidden = !show;

		var canEdit =
			show &&
			data.has_client_config &&
			!data.connected &&
			!data.oauth_redirect_locked;

		panel.classList.toggle('is-inactive', show && !canEdit);

		if (lockedNote) {
			if (!show || canEdit) {
				lockedNote.hidden = true;
			} else if (!data.has_client_config) {
				lockedNote.hidden = false;
				lockedNote.textContent = strings.redirectLockedNeedsCreds || '';
			} else if (data.connected) {
				lockedNote.hidden = false;
				lockedNote.textContent = strings.redirectLockedConnected || '';
			} else {
				lockedNote.hidden = true;
			}
		}

		if (wpconfigNote) {
			wpconfigNote.hidden = !data.oauth_redirect_locked;
		}

		var fieldsLocked = !!data.oauth_redirect_locked || !canEdit;
		if (oauthRedirect) {
			oauthRedirect.disabled = fieldsLocked;
		}
		if (useSuggestedBtn) {
			useSuggestedBtn.disabled = fieldsLocked;
			useSuggestedBtn.hidden =
				!data.oauth_redirect_uri_suggested || !!data.oauth_redirect_locked;
			useSuggestedBtn.dataset.uri = data.oauth_redirect_uri_suggested || '';
		}
		if (saveOauthBtn) {
			saveOauthBtn.disabled = fieldsLocked;
		}
	}

	function applySettings(data) {
		var connectBtn = document.getElementById('forwp-health-connect');
		var disconnectBtn = document.getElementById('forwp-health-disconnect');
		var connectionLine = document.getElementById('forwp-health-connection-line');
		var adminSetupLine = document.getElementById('forwp-health-admin-setup-line');
		var clientId = document.getElementById('forwp-health-client-id');
		var clientSecret = document.getElementById('forwp-health-client-secret');
		var saveBtn = document.getElementById('forwp-health-save-credentials');
		var lockedNote = document.getElementById('forwp-health-credentials-locked');
		var secretHint = document.getElementById('forwp-health-secret-hint');
		var redirectCodes = document.querySelectorAll('.forwp-health-redirect-uri');
		var localDevNotes = document.querySelectorAll('.forwp-health-local-dev-note');
		var oauthRedirect = document.getElementById('forwp-health-oauth-redirect');
		var suggestedHint = document.getElementById('forwp-health-oauth-redirect-suggested');

		renderProviderGrid(data.providers);

		if (data.redirect_uri) {
			redirectCodes.forEach(function (el) {
				el.textContent = data.redirect_uri;
			});
		}

		if (oauthRedirect) {
			oauthRedirect.value =
				data.oauth_redirect_uri || data.oauth_redirect_uri_suggested || '';
		}

		localDevNotes.forEach(function (el) {
			el.hidden = !data.local_dev_redirect_help;
		});

		if (suggestedHint && data.oauth_redirect_uri_suggested) {
			suggestedHint.hidden = !data.local_dev_redirect_help;
			suggestedHint.textContent =
				'Suggested for ' +
				(data.site_host || 'this host') +
				': ' +
				data.oauth_redirect_uri_suggested;
		}

		updateDevRedirectPanel(data);

		if (connectionLine) {
			if (data.connected) {
				connectionLine.textContent = strings.connectedYou || '';
			} else if (data.has_client_config) {
				connectionLine.textContent = strings.credentialsReady || '';
			} else {
				connectionLine.textContent = strings.needsCredentials || strings.notConnectedYou || '';
			}
		}

		if (adminSetupLine && data.has_client_config) {
			adminSetupLine.textContent = strings.credentialsReady || '';
		}

		if (connectBtn) {
			if (data.connected || !data.auth_url) {
				connectBtn.classList.add('disabled');
				connectBtn.setAttribute('aria-disabled', 'true');
				connectBtn.href = '#';
			} else {
				connectBtn.classList.remove('disabled');
				connectBtn.removeAttribute('aria-disabled');
				connectBtn.href = data.auth_url;
			}
		}

		if (disconnectBtn) {
			disconnectBtn.hidden = !data.connected;
		}

		if (data.can_manage_settings && clientId && saveBtn) {
			var locked = !!data.credentials_locked;
			clientId.value = data.google_client_id || '';
			clientId.disabled = locked;
			if (clientSecret) {
				clientSecret.disabled = locked;
				clientSecret.value = '';
				clientSecret.placeholder = data.has_client_secret
					? '••••••••  (leave blank to keep current)'
					: '';
			}
			saveBtn.disabled = locked;
			if (lockedNote) {
				lockedNote.hidden = !locked;
			}
			if (secretHint) {
				secretHint.textContent = data.has_client_secret
					? strings.secretHintSaved || ''
					: strings.secretHintNew || '';
			}
		}

		updateSyncPanel(data);
		updateDayTimezoneField(data);
	}

	function updateDayTimezoneField(data) {
		var select = document.getElementById('forwp-health-day-timezone');
		if (!select || !data || !data.day_timezone_choices) {
			return;
		}

		var current = data.day_timezone || '';
		select.innerHTML = data.day_timezone_choices
			.map(function (choice) {
				return (
					'<option value="' +
					String(choice.id || '').replace(/"/g, '&quot;') +
					'"' +
					(String(choice.id || '') === String(current) ? ' selected' : '') +
					'>' +
					choice.label +
					'</option>'
				);
			})
			.join('');
	}

	function onSaveDayTimezone() {
		var select = document.getElementById('forwp-health-day-timezone');
		var status = document.getElementById('forwp-health-settings-status');
		var saveBtn = document.getElementById('forwp-health-save-day-timezone');

		if (saveBtn) {
			saveBtn.disabled = true;
		}
		setStatus(status, strings.saving || 'Saving…', false, true);

		api('account', {
			method: 'POST',
			body: JSON.stringify({
				day_timezone: select ? select.value : '',
			}),
		})
			.then(function (res) {
				setStatus(
					status,
					res.message || strings.dayTimezoneSaved || strings.saved || 'Saved.',
					false,
					true
				);
				return loadSettings();
			})
			.catch(function (err) {
				setStatus(status, err.message || 'Save failed.', true, true);
			})
			.finally(function () {
				if (saveBtn) {
					saveBtn.disabled = false;
				}
			});
	}

	function buildSyncSummary(sync) {
		if (!sync) {
			return '';
		}
		var parts = [];
		if (sync.google_email) {
			parts.push('Google: ' + sync.google_email);
		}
		if (sync.sample_count) {
			parts.push(sync.sample_count + ' sample(s)');
		}
		if (sync.last_synced_at) {
			parts.push('Last sync: ' + sync.last_synced_at + ' UTC');
		}
		return parts.join(' · ');
	}

	function updateSyncPanel(data) {
		var panel = document.getElementById('forwp-health-sync-panel');
		var syncLine = document.getElementById('forwp-health-sync-line');
		var syncBtn = document.getElementById('forwp-health-sync-now');
		var sync = data && data.sync ? data.sync : null;

		if (!panel) {
			return;
		}

		panel.hidden = !(data && data.connected);

		if (syncLine) {
			syncLine.textContent =
				data && data.connected && sync
					? buildSyncSummary(sync)
					: strings.syncNeedConnect || '';
		}

		if (syncBtn) {
			syncBtn.disabled = !(data && data.connected);
		}
	}

	function onSyncNow() {
		var status = document.getElementById('forwp-health-settings-status');
		var syncBtn = document.getElementById('forwp-health-sync-now');

		if (syncBtn) {
			syncBtn.disabled = true;
		}
		setStatus(status, strings.syncRunning || 'Syncing…', false, true);

		api('sync', { method: 'POST', body: '{}' })
			.then(function (res) {
				var isError = res.inserted === 0 && res.errors && res.errors.length;
				setStatus(status, res.message || strings.saved || 'Synced.', !!isError, true);
				return loadSettings();
			})
			.catch(function (err) {
				setStatus(status, err.message || 'Sync failed.', true, true);
			})
			.finally(function () {
				if (syncBtn) {
					syncBtn.disabled = false;
				}
			});
	}

	function loadSettings() {
		return api('settings').then(function (data) {
			applySettings(data);
			return data;
		});
	}

	function onSaveCredentials() {
		var clientId = document.getElementById('forwp-health-client-id');
		var clientSecret = document.getElementById('forwp-health-client-secret');
		var status = document.getElementById('forwp-health-settings-status');
		var saveBtn = document.getElementById('forwp-health-save-credentials');

		if (saveBtn) {
			saveBtn.disabled = true;
		}
		setStatus(status, strings.saving || 'Saving…', false, true);

		api('settings', {
			method: 'POST',
			body: JSON.stringify({
				google_client_id: clientId ? clientId.value.trim() : '',
				google_client_secret: clientSecret ? clientSecret.value : '',
			}),
		})
			.then(function (res) {
				if (clientSecret) {
					clientSecret.value = '';
				}
				setStatus(status, res.message || strings.saved || 'Saved.', false, true);
				return loadSettings();
			})
			.catch(function (err) {
				setStatus(status, err.message || 'Save failed.', true, true);
			})
			.finally(function () {
				if (saveBtn) {
					saveBtn.disabled = false;
				}
			});
	}

	function onSaveOauthRedirect() {
		var input = document.getElementById('forwp-health-oauth-redirect');
		var status = document.getElementById('forwp-health-settings-status');
		var saveBtn = document.getElementById('forwp-health-save-oauth-redirect');

		if (saveBtn) {
			saveBtn.disabled = true;
		}
		setStatus(status, strings.saving || 'Saving…', false, true);

		api('settings', {
			method: 'POST',
			body: JSON.stringify({
				oauth_redirect_uri: input ? input.value.trim() : '',
			}),
		})
			.then(function (res) {
				setStatus(status, res.message || strings.saved || 'Saved.', false, true);
				return loadSettings();
			})
			.catch(function (err) {
				setStatus(status, err.message || 'Save failed.', true, true);
			})
			.finally(function () {
				if (saveBtn) {
					saveBtn.disabled = false;
				}
			});
	}

	function onDisconnect() {
		if (!window.confirm(strings.disconnectQ || 'Disconnect?')) {
			return;
		}
		var status = document.getElementById('forwp-health-settings-status');
		api('oauth/disconnect', { method: 'POST', body: '{}' })
			.then(function (res) {
				setStatus(status, res.message || strings.saved || '', false, true);
				loadSettings();
			})
			.catch(function (err) {
				setStatus(status, err.message || 'Disconnect failed.', true, true);
			});
	}

	document.addEventListener('click', function (event) {
		var target = event.target;
		if (!(target instanceof Element)) {
			return;
		}

		var tabBtn = target.closest('.forwp-health-tab');
		if (tabBtn) {
			event.preventDefault();
			setActiveTab(tabBtn.getAttribute('data-tab') || 'settings');
			return;
		}

		if (target.closest('.forwp-health-copy-redirect')) {
			event.preventDefault();
			var row = target.closest('li, p');
			var code = row ? row.querySelector('.forwp-health-redirect-uri') : null;
			var status = document.getElementById('forwp-health-settings-status');
			var text = code ? (code.textContent || '').trim() : '';
			copyTextToClipboard(text).then(function (ok) {
				setStatus(
					status,
					ok ? strings.copyOk || 'Copied.' : strings.copyFail || 'Copy failed.',
					!ok,
					true
				);
			});
			return;
		}

		if (target.id === 'forwp-health-save-credentials') {
			event.preventDefault();
			onSaveCredentials();
			return;
		}

		if (target.id === 'forwp-health-use-suggested-redirect') {
			event.preventDefault();
			var redirectInput = document.getElementById('forwp-health-oauth-redirect');
			var uri = target.dataset.uri || '';
			if (redirectInput && uri) {
				redirectInput.value = uri;
			}
			return;
		}

		if (target.id === 'forwp-health-save-oauth-redirect') {
			event.preventDefault();
			onSaveOauthRedirect();
			return;
		}

		if (target.id === 'forwp-health-save-day-timezone') {
			event.preventDefault();
			onSaveDayTimezone();
			return;
		}

		if (target.id === 'forwp-health-sync-now') {
			event.preventDefault();
			onSyncNow();
			return;
		}

		if (target.id === 'forwp-health-disconnect') {
			event.preventDefault();
			onDisconnect();
		}
	});

	loadSettings().catch(function (err) {
		var status = document.getElementById('forwp-health-settings-status');
		setStatus(status, err.message || 'Could not load settings.', true, true);
	});
})();
