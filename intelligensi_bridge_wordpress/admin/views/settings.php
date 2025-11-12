<?php
/**
 * Admin Settings Page Template
 *
 * Displays connection code, site information, and next steps.
 *
 * @package Intelligensi_Connector
 * @var array $token_info Token information from Token_Manager
 * @var array $settings Plugin settings
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap">
	<h1>
		<span class="dashicons dashicons-admin-site-alt3" style="font-size: 32px;"></span>
		<?php esc_html_e( 'Intelligensi.ai Connector', 'intelligensi-connector' ); ?>
	</h1>

	<?php if ( $token_info['is_expired'] ) : ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Connection Expired!', 'intelligensi-connector' ); ?></strong>
				<?php esc_html_e( 'Generate a new connection code below.', 'intelligensi-connector' ); ?>
			</p>
		</div>
	<?php else : ?>
		<div class="notice notice-success">
			<p>
				<strong><?php esc_html_e( 'Connected!', 'intelligensi-connector' ); ?></strong>
				<?php esc_html_e( 'Your site is ready to migrate.', 'intelligensi-connector' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<div class="card" style="max-width: 800px;">
		<h2><?php esc_html_e( 'Connection Code', 'intelligensi-connector' ); ?></h2>
		<p><?php esc_html_e( 'Copy this code and paste it into Intelligensi.ai to connect your site:', 'intelligensi-connector' ); ?></p>

		<div style="background: #f0f0f1; padding: 20px; border-radius: 4px; margin: 20px 0;">
			<input type="text"
				   id="intelligensi-token"
				   readonly
				   value="<?php echo esc_attr( $token_info['token'] ); ?>"
				   style="width: 100%; font-size: 18px; font-family: monospace; padding: 12px; border: 2px solid #2271b1;">
		</div>

		<p>
			<button type="button"
					class="button button-secondary"
					onclick="copyToken()">
				<?php esc_html_e( '📋 Copy Code', 'intelligensi-connector' ); ?>
			</button>
			<button type="button"
					class="button"
					onclick="generateNewToken()">
				<?php esc_html_e( '🔄 Generate New Code', 'intelligensi-connector' ); ?>
			</button>
		</p>

		<p class="description">
			<?php if ( ! $token_info['is_expired'] ) : ?>
				<?php
				/* translators: %s: human-readable time until expiration */
				printf(
					esc_html__( 'Expires in: %s', 'intelligensi-connector' ),
					'<strong>' . esc_html( human_time_diff( time(), $token_info['expires_at'] ) ) . '</strong>'
				);
				?>
			<?php else : ?>
				<span style="color: #d63638;">
					<?php esc_html_e( 'Code expired. Generate a new one.', 'intelligensi-connector' ); ?>
				</span>
			<?php endif; ?>
		</p>
	</div>

	<div class="card" style="max-width: 800px;">
		<h2><?php esc_html_e( 'Next Steps', 'intelligensi-connector' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Copy the connection code above', 'intelligensi-connector' ); ?></li>
			<li>
				<?php
				printf(
					/* translators: %s: URL to Intelligensi.ai */
					wp_kses_post( __( 'Go to <a href="%s" target="_blank">Intelligensi.ai</a>', 'intelligensi-connector' ) ),
					esc_url( 'https://intelligensi.ai' )
				);
				?>
			</li>
			<li><?php esc_html_e( 'Start a new WordPress migration', 'intelligensi-connector' ); ?></li>
			<li><?php esc_html_e( 'Paste your connection code when prompted', 'intelligensi-connector' ); ?></li>
			<li><?php esc_html_e( 'Click "Test Connection" to verify', 'intelligensi-connector' ); ?></li>
			<li><?php esc_html_e( 'Start migrating!', 'intelligensi-connector' ); ?></li>
		</ol>
	</div>

	<div class="card" style="max-width: 800px;">
		<h2><?php esc_html_e( 'Site Information', 'intelligensi-connector' ); ?></h2>
		<table class="widefat">
			<tr>
				<td><strong><?php esc_html_e( 'WordPress Version:', 'intelligensi-connector' ); ?></strong></td>
				<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'Site URL:', 'intelligensi-connector' ); ?></strong></td>
				<td><?php echo esc_html( get_site_url() ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'REST API:', 'intelligensi-connector' ); ?></strong></td>
				<td><?php echo esc_html( get_rest_url() ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'Total Posts:', 'intelligensi-connector' ); ?></strong></td>
				<td><?php echo absint( wp_count_posts()->publish ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'Total Pages:', 'intelligensi-connector' ); ?></strong></td>
				<td><?php echo absint( wp_count_posts( 'page' )->publish ); ?></td>
			</tr>
		</table>
	</div>
</div>

<script>
function copyToken() {
	const input = document.getElementById('intelligensi-token');
	input.select();
	document.execCommand('copy');
	alert('<?php echo esc_js( __( 'Connection code copied to clipboard!', 'intelligensi-connector' ) ); ?>');
}

function generateNewToken() {
	if (!confirm('<?php echo esc_js( __( 'Generate a new connection code? The old code will stop working.', 'intelligensi-connector' ) ); ?>')) {
		return;
	}

	fetch(intelligensiData.restUrl + '/connect', {
		method: 'POST',
		headers: {
			'X-WP-Nonce': intelligensiData.nonce,
		},
	})
	.then(response => response.json())
	.then(data => {
		if (data.success) {
			location.reload();
		}
	});
}
</script>
