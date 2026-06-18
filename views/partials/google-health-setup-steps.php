<?php
/**
 * Google Health provider setup steps (Documentation + Providers hint).
 *
 * @package ForWP\Health
 * @var string               $redirect_uri         OAuth redirect URI for Google Cloud.
 * @var array<string,string> $setup_links          Google Cloud / OAuth doc URLs.
 * @var bool                 $setup_steps_show_title Whether to render the section title.
 */

defined( 'ABSPATH' ) || exit;

$redirect_uri           = isset( $redirect_uri ) ? $redirect_uri : '';
$setup_links            = isset( $setup_links ) && is_array( $setup_links ) ? $setup_links : array();
$setup_steps_show_title = ! empty( $setup_steps_show_title );
?>
<div class="forwp-health-setup-steps">
	<?php if ( $setup_steps_show_title ) : ?>
		<p class="forwp-health-setup-steps__title">
			<strong><?php esc_html_e( 'Google Health — create API credentials', '4wp-health' ); ?></strong>
		</p>
	<?php endif; ?>
	<ol class="forwp-health-steps">
		<li>
			<?php
			printf(
				wp_kses_post(
					/* translators: %s: URL to Google Cloud Console */
					__( 'Open the <a href="%s" target="_blank" rel="noopener noreferrer">Google Cloud Console</a> and select (or create) a project.', '4wp-health' )
				),
				esc_url( $setup_links['console'] ?? '' )
			);
			?>
		</li>
		<li>
			<?php
			printf(
				wp_kses_post(
					/* translators: %s: URL to enable Fitness API in Cloud Console */
					__( 'Enable the <a href="%s" target="_blank" rel="noopener noreferrer">Fitness API</a> for this project (Google Fit / Health Connect data on Android).', '4wp-health' )
				),
				esc_url( $setup_links['fitness'] ?? '' )
			);
			?>
		</li>
		<li>
			<?php esc_html_e( 'OAuth consent screen: keep the app in Testing until Fitness scopes are verified, and add your Google account under Test users.', '4wp-health' ); ?>
		</li>
		<li>
			<?php
			printf(
				wp_kses_post(
					/* translators: %s: URL to OAuth credentials page in Cloud Console */
					__( 'Go to <a href="%s" target="_blank" rel="noopener noreferrer">Credentials</a> → Create credentials → OAuth client ID.', '4wp-health' )
				),
				esc_url( $setup_links['credentials'] ?? '' )
			);
			?>
		</li>
		<li><?php esc_html_e( 'Application type: Web application.', '4wp-health' ); ?></li>
		<li>
			<?php esc_html_e( 'Authorized redirect URI — copy the value below (if Google rejects your domain, use the suggested loopback URI on the Settings tab):', '4wp-health' ); ?>
			<code class="forwp-health-redirect-uri"><?php echo esc_html( $redirect_uri ); ?></code>
			<button type="button" class="button button-small forwp-health-copy-redirect"><?php esc_html_e( 'Copy', '4wp-health' ); ?></button>
		</li>
		<li class="forwp-health-local-dev-note" hidden>
			<strong><?php esc_html_e( 'Local development:', '4wp-health' ); ?></strong>
			<?php
			printf(
				' %s',
				esc_html(
					sprintf(
						/* translators: %s: wp-admin URL of this site */
						__( 'Use %s for settings and Connect. Google may redirect through a loopback address briefly, then you return here automatically.', '4wp-health' ),
						admin_url()
					)
				)
			);
			?>
		</li>
		<li>
			<?php esc_html_e( 'As site administrator: paste Client ID and Client Secret on the Settings tab → API credentials, then Save credentials.', '4wp-health' ); ?>
		</li>
		<li>
			<?php esc_html_e( 'As each WordPress user (you, a client, or a trainer testing the flow): click Connect Google Health and approve read access in Google.', '4wp-health' ); ?>
		</li>
	</ol>
	<p class="description">
		<a href="<?php echo esc_url( $setup_links['oauth_doc'] ?? '' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Google Fitness API documentation', '4wp-health' ); ?></a>
	</p>
</div>
