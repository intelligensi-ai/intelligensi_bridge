<?php
/**
 * Plugin Name: Intelligensi.ai Connector
 * Plugin URI: https://intelligensi.ai/wordpress-plugin
 * Description: Connect your WordPress site to Intelligensi.ai for AI-powered content migration
 * Version: 1.0.0
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * Author: Intelligensi.ai
 * Author URI: https://intelligensi.ai
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: intelligensi-connector
 * Domain Path: /languages
 *
 * @package Intelligensi_Connector
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'INTELLIGENSI_VERSION', '1.0.0' );
define( 'INTELLIGENSI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'INTELLIGENSI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'INTELLIGENSI_PLUGIN_FILE', __FILE__ );

/**
 * Autoloader for plugin classes
 *
 * @param string $class Class name to load.
 * @return void
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'Intelligensi\\';
		$base_dir = INTELLIGENSI_PLUGIN_DIR . 'includes/';

		$len = strlen( $prefix );
		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class, $len );
		$file = $base_dir . 'class-' . strtolower( str_replace( '\\', '-', $relative_class ) ) . '.php';

		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

/**
 * Initialize plugin on plugins_loaded hook
 *
 * @return void
 */
function intelligensi_connector_init() {
	// Load text domain for i18n.
	load_plugin_textdomain(
		'intelligensi-connector',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);

	// Initialize connector.
	$connector = new Intelligensi\Connector();
	$connector->init();
}
add_action( 'plugins_loaded', 'intelligensi_connector_init' );

/**
 * Plugin activation hook
 *
 * @return void
 */
function intelligensi_connector_activate() {
	// Generate initial token.
	$token = 'IG-' . wp_generate_password( 32, false, false );
	update_option( 'intelligensi_connector_token', $token );
	update_option( 'intelligensi_connector_token_expires', time() + 3600 );

	// Default settings.
	$settings = array(
		'token_expiry'   => 3600,          // 1 hour
		'rate_limit'     => 100,           // requests per minute
		'ip_whitelist'   => array(),       // empty = allow all
		'enable_logging' => true,
		'auto_cleanup'   => true,
	);
	update_option( 'intelligensi_connector_settings', $settings );

	// Flush rewrite rules to ensure REST API routes are registered.
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'intelligensi_connector_activate' );

/**
 * Plugin deactivation hook
 *
 * @return void
 */
function intelligensi_connector_deactivate() {
	// Optionally clean up tokens.
	$settings = get_option( 'intelligensi_connector_settings', array() );
	if ( isset( $settings['auto_cleanup'] ) && $settings['auto_cleanup'] ) {
		delete_option( 'intelligensi_connector_token' );
		delete_option( 'intelligensi_connector_token_expires' );
	}

	// Flush rewrite rules.
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'intelligensi_connector_deactivate' );

/**
 * Plugin uninstall (cleanup all data)
 * Note: This should be in uninstall.php for WordPress.org submission
 *
 * @return void
 */
function intelligensi_connector_uninstall() {
	// Delete all plugin options.
	delete_option( 'intelligensi_connector_token' );
	delete_option( 'intelligensi_connector_token_expires' );
	delete_option( 'intelligensi_connector_settings' );
	delete_option( 'intelligensi_connector_migration_log' );
	delete_option( 'intelligensi_last_migration' );
	delete_option( 'intelligensi_rate_limit_data' );
	delete_option( 'intelligensi_audit_log' );
}
register_uninstall_hook( __FILE__, 'intelligensi_connector_uninstall' );
