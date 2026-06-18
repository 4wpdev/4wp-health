<?php
/**
 * Admin settings (Settings + Data + Documentation), aligned with 4WP Drive.
 *
 * @package ForWP\Health
 */

use ForWP\Health\Auth\Google_OAuth;

defined( 'ABSPATH' ) || exit;

$forwp_health_oauth                      = Google_OAuth::instance();
$forwp_health_redirect_uri               = $forwp_health_oauth->get_redirect_uri();
$forwp_health_oauth_redirect_placeholder = admin_url( 'admin.php?page=forwp-health-oauth' );
$forwp_health_setup_links                = Google_OAuth::get_setup_links();
$forwp_health_icon_url                   = FORWP_HEALTH_URL . 'assets/icon-health.svg';
$forwp_health_is_admin                   = current_user_can( 'manage_options' );
?>
<div class="wrap forwp-health-admin-shell">
	<?php if ( '1' === $connected ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Google Health connected successfully for your account.', '4wp-health' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( '1' === ( $email_mismatch ?? '' ) ) : ?>
		<div class="notice notice-warning is-dismissible">
			<p><?php esc_html_e( 'Google account email differs from your WordPress email. Data is linked to your current WordPress login.', '4wp-health' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $oauth_err ) : ?>
		<div class="notice notice-error is-dismissible">
			<p><?php echo esc_html( Google_OAuth::format_admin_error_message( $oauth_err, $oauth_msg ) ); ?></p>
		</div>
	<?php endif; ?>

	<h1 class="forwp-health-admin-heading">
		<span class="forwp-health-admin-heading__icon" aria-hidden="true">
			<img src="<?php echo esc_url( $forwp_health_icon_url ); ?>" alt="" width="28" height="28" />
		</span>
		<span class="forwp-health-admin-heading__text"><?php esc_html_e( '4WP Health', '4wp-health' ); ?></span>
	</h1>

	<div id="forwp-health-settings-status" class="forwp-health-status forwp-health-status--global" aria-live="polite"></div>

	<div class="forwp-health-admin-app">
		<div class="forwp-health-tab-panel components-tab-panel">
			<div class="components-tab-panel__tabs" role="tablist" aria-label="<?php esc_attr_e( '4WP Health settings', '4wp-health' ); ?>">
				<button type="button" role="tab" id="forwp-health-tab-settings" class="components-button components-tab-panel__tabs-item forwp-health-tab is-active" aria-selected="true" aria-controls="forwp-health-panel-settings" data-tab="settings">
					<?php esc_html_e( 'Settings', '4wp-health' ); ?>
				</button>
				<button type="button" role="tab" id="forwp-health-tab-documentation" class="components-button components-tab-panel__tabs-item forwp-health-tab" aria-selected="false" aria-controls="forwp-health-panel-documentation" data-tab="documentation" tabindex="-1">
					<?php esc_html_e( 'Documentation', '4wp-health' ); ?>
				</button>
			</div>

			<div id="forwp-health-panel-settings" role="tabpanel" aria-labelledby="forwp-health-tab-settings" class="components-tab-panel__tab-content">
				<div class="forwp-health-intro-card">
					<div class="forwp-health-intro-card__body">
						<h3 class="forwp-health-intro-card__title"><?php esc_html_e( 'How connection works', '4wp-health' ); ?></h3>
						<p class="forwp-health-intro-card__text">
							<?php esc_html_e( 'Two steps: (1) a site administrator saves the Google OAuth app (Client ID + Secret). (2) each signed-in WordPress user clicks Connect and grants read access to their Google Fit / Fitness data.', '4wp-health' ); ?>
						</p>
						<p class="forwp-health-intro-card__text">
							<?php esc_html_e( 'Tokens stay on the server — never in the browser. Charts and trainer sharing will use this connection in a later release.', '4wp-health' ); ?>
						</p>
						<p class="forwp-health-intro-card__cta">
							<?php esc_html_e( 'New? Open Documentation for the full Google Cloud checklist, then return here to save credentials and connect.', '4wp-health' ); ?>
						</p>
					</div>
				</div>

				<div class="forwp-health-setup-hint notice notice-info inline">
					<?php
					$redirect_uri           = $forwp_health_redirect_uri;
					$setup_links            = $forwp_health_setup_links;
					$setup_steps_show_title = true;
					require FORWP_HEALTH_PATH . 'views/partials/google-health-setup-steps.php';
					?>
				</div>

				<div class="forwp-health-google-layout">
					<div class="forwp-health-admin-panel forwp-health-admin-panel--embedded">
						<h3 class="forwp-health-admin-section-title"><?php esc_html_e( 'Google Health', '4wp-health' ); ?></h3>

						<?php if ( $forwp_health_is_admin ) : ?>
							<div class="forwp-health-panel forwp-health-panel--nested forwp-health-panel--compact forwp-health-dev-redirect-panel" id="forwp-health-oauth-redirect-panel" hidden>
								<h2><?php esc_html_e( 'Development mode — OAuth redirect', '4wp-health' ); ?></h2>
								<p class="description" id="forwp-health-oauth-redirect-desc">
									<?php esc_html_e( 'Local sites only. If you work on a non-public hostname, Google may reject OAuth. Enable the loopback redirect below: we substitute a loopback address and your Local port instead of the site domain. Copy the suggested URI into Google Cloud Console, then connect.', '4wp-health' ); ?>
								</p>
								<p class="description forwp-health-dev-redirect-locked" id="forwp-health-dev-redirect-locked-note" hidden></p>
								<p class="forwp-health-notice-inline" id="forwp-health-wpconfig-redirect-note" hidden>
									<?php esc_html_e( 'Redirect URI is locked in wp-config.php (FORWP_HEALTH_OAUTH_REDIRECT_URI). Register that exact value in Google Cloud; the field below is ignored.', '4wp-health' ); ?>
								</p>
								<div class="forwp-health-dev-redirect-fields" id="forwp-health-dev-redirect-fields">
									<div class="forwp-health-oauth-inline">
										<input type="url" class="large-text code" id="forwp-health-oauth-redirect" placeholder="<?php echo esc_attr( $forwp_health_oauth_redirect_placeholder ); ?>" disabled />
										<span class="forwp-health-oauth-inline__btns">
											<button type="button" class="button button-small" id="forwp-health-use-suggested-redirect" hidden disabled><?php esc_html_e( 'Use suggested', '4wp-health' ); ?></button>
											<button type="button" class="button button-primary" id="forwp-health-save-oauth-redirect" disabled><?php esc_html_e( 'Save redirect', '4wp-health' ); ?></button>
										</span>
									</div>
									<p class="description" id="forwp-health-oauth-redirect-suggested" hidden></p>
								</div>
							</div>
						<?php endif; ?>

						<div class="forwp-health-google-row forwp-health-google-row--two">
							<?php if ( $forwp_health_is_admin ) : ?>
								<div class="forwp-health-panel forwp-health-panel--nested">
									<h2><?php esc_html_e( 'API credentials (administrator)', '4wp-health' ); ?></h2>
									<p class="description"><?php esc_html_e( 'One OAuth client for the whole site. Required before anyone can connect.', '4wp-health' ); ?></p>
									<p id="forwp-health-credentials-locked" class="forwp-health-notice-inline" hidden>
										<?php esc_html_e( 'Credentials are locked via wp-config.php constants and cannot be edited here.', '4wp-health' ); ?>
									</p>
									<table class="form-table" role="presentation">
										<tr>
											<th scope="row"><label for="forwp-health-client-id"><?php esc_html_e( 'Client ID', '4wp-health' ); ?></label></th>
											<td><input type="text" class="large-text code" id="forwp-health-client-id" autocomplete="off" /></td>
										</tr>
										<tr>
											<th scope="row"><label for="forwp-health-client-secret"><?php esc_html_e( 'Client Secret', '4wp-health' ); ?></label></th>
											<td>
												<input type="password" class="large-text code" id="forwp-health-client-secret" autocomplete="new-password" />
												<p class="description" id="forwp-health-secret-hint"></p>
											</td>
										</tr>
									</table>
									<p class="forwp-health-inline-actions">
										<button type="button" class="button button-primary" id="forwp-health-save-credentials"><?php esc_html_e( 'Save credentials', '4wp-health' ); ?></button>
									</p>
									<p class="description forwp-health-help">
										<?php esc_html_e( 'Redirect URI for Google Cloud:', '4wp-health' ); ?>
										<code class="forwp-health-redirect-uri"><?php echo esc_html( $forwp_health_redirect_uri ); ?></code>
										<button type="button" class="button button-small forwp-health-copy-redirect"><?php esc_html_e( 'Copy', '4wp-health' ); ?></button>
									</p>
								</div>
							<?php else : ?>
								<div class="forwp-health-panel forwp-health-panel--nested">
									<h2><?php esc_html_e( 'Site setup (administrator)', '4wp-health' ); ?></h2>
									<p class="description" id="forwp-health-admin-setup-line">
										<?php esc_html_e( 'Ask a site administrator to save Google OAuth credentials before you can connect.', '4wp-health' ); ?>
									</p>
								</div>
							<?php endif; ?>

							<div class="forwp-health-panel forwp-health-panel--nested">
								<h2><?php esc_html_e( 'Your account', '4wp-health' ); ?></h2>
								<p class="description"><?php esc_html_e( 'Connect your personal Google account. Data is linked to your WordPress login.', '4wp-health' ); ?></p>
								<p id="forwp-health-connection-line" class="forwp-health-connection-line"></p>
								<p class="forwp-health-field">
									<label for="forwp-health-day-timezone"><?php esc_html_e( 'Day timezone (Google Fit)', '4wp-health' ); ?></label>
									<select id="forwp-health-day-timezone" class="regular-text"></select>
								</p>
								<p class="description">
									<?php esc_html_e( 'Match the location shown in Google Fit (e.g. USA → US Eastern). Sync again after changing.', '4wp-health' ); ?>
								</p>
								<p class="forwp-health-inline-actions">
									<button type="button" class="button" id="forwp-health-save-day-timezone"><?php esc_html_e( 'Save timezone', '4wp-health' ); ?></button>
								</p>
								<p class="forwp-health-inline-actions">
									<a href="#" class="button button-primary disabled" id="forwp-health-connect" aria-disabled="true"><?php esc_html_e( 'Connect Google Health', '4wp-health' ); ?></a>
									<button type="button" class="button" id="forwp-health-disconnect" hidden><?php esc_html_e( 'Disconnect', '4wp-health' ); ?></button>
								</p>
							</div>
						</div>

						<div class="forwp-health-panel forwp-health-panel--nested forwp-health-sync-panel" id="forwp-health-sync-panel" hidden>
							<h2><?php esc_html_e( 'Data sync', '4wp-health' ); ?></h2>
							<p class="description"><?php esc_html_e( 'Pull the last 30 days from Google Fitness. View rows under 4WP Health → Health Data in the admin menu.', '4wp-health' ); ?></p>
							<p class="description" id="forwp-health-sync-line"></p>
							<p class="forwp-health-inline-actions">
								<button type="button" class="button button-primary" id="forwp-health-sync-now"><?php esc_html_e( 'Sync now', '4wp-health' ); ?></button>
							</p>
						</div>
					</div>
				</div>

				<h3 class="forwp-health-admin-section-title forwp-health-registry-title"><?php esc_html_e( 'Provider registry', '4wp-health' ); ?></h3>
				<p class="forwp-health-admin-muted"><?php esc_html_e( 'Live and planned health data sources.', '4wp-health' ); ?></p>
				<div id="forwp-health-provider-grid" class="forwp-health-provider-grid" aria-live="polite"></div>
			</div>

			<div id="forwp-health-panel-documentation" role="tabpanel" aria-labelledby="forwp-health-tab-documentation" class="components-tab-panel__tab-content" hidden>
				<div class="forwp-health-docs-intro">
					<p class="forwp-health-admin-muted">
						<?php esc_html_e( 'Follow these steps once per site. After credentials are saved, each user connects individually from the Settings tab.', '4wp-health' ); ?>
					</p>
				</div>

				<div class="forwp-health-accordion">
					<details class="forwp-health-accordion__item" open>
						<summary class="forwp-health-accordion__summary">
							<span class="forwp-health-accordion__title"><?php esc_html_e( 'Google Health — full setup checklist', '4wp-health' ); ?></span>
							<span class="forwp-health-accordion__hint"><?php esc_html_e( 'Google Cloud + OAuth', '4wp-health' ); ?></span>
						</summary>
						<div class="forwp-health-accordion__panel">
							<?php
							$redirect_uri           = $forwp_health_redirect_uri;
							$setup_links            = $forwp_health_setup_links;
							$setup_steps_show_title = false;
							require FORWP_HEALTH_PATH . 'views/partials/google-health-setup-steps.php';
							?>
						</div>
					</details>

					<details class="forwp-health-accordion__item">
						<summary class="forwp-health-accordion__summary">
							<span class="forwp-health-accordion__title"><?php esc_html_e( 'Who does what', '4wp-health' ); ?></span>
						</summary>
						<div class="forwp-health-accordion__panel">
							<ul class="forwp-health-docs-list">
								<li><strong><?php esc_html_e( 'Administrator', '4wp-health' ); ?></strong> — <?php esc_html_e( 'Creates Google Cloud project, enables Fitness API, saves Client ID + Secret in 4WP Health.', '4wp-health' ); ?></li>
								<li><strong><?php esc_html_e( 'Each user', '4wp-health' ); ?></strong> — <?php esc_html_e( 'Clicks Connect Google Health and approves read scopes in Google (activity, body, sleep, heart rate).', '4wp-health' ); ?></li>
								<li><strong><?php esc_html_e( 'Trainer (planned)', '4wp-health' ); ?></strong> — <?php esc_html_e( 'Will get read-only access to a client’s synced metrics via 4WP Account + LMS.', '4wp-health' ); ?></li>
							</ul>
						</div>
					</details>

					<details class="forwp-health-accordion__item">
						<summary class="forwp-health-accordion__summary">
							<span class="forwp-health-accordion__title"><?php esc_html_e( 'Other providers (roadmap)', '4wp-health' ); ?></span>
						</summary>
						<div class="forwp-health-accordion__panel">
							<p class="description">
								<?php esc_html_e( 'Apple Health has no web OAuth — needs an iOS bridge. Health Connect on Android often syncs through Google Fit. Strava and Garmin will use their own OAuth APIs in future releases.', '4wp-health' ); ?>
							</p>
						</div>
					</details>
				</div>
			</div>
		</div>
	</div>
</div>
