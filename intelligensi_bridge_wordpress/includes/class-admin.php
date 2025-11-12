<?php
/**
 * Admin UI Class
 *
 * Handles WordPress admin interface for the connector plugin.
 * Provides settings page for managing connection tokens.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi;

/**
 * Admin interface handler
 */
class Admin {

	/**
	 * Token manager instance
	 *
	 * @var Token_Manager
	 */
	private $token_manager;

	/**
	 * Constructor
	 *
	 * @param Token_Manager $token_manager Token manager instance.
	 */
	public function __construct( $token_manager ) {
		$this->token_manager = $token_manager;

		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add admin menu page
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'Intelligensi.ai Connector', 'intelligensi-connector' ),
			__( 'Intelligensi.ai', 'intelligensi-connector' ),
			'manage_options',
			'intelligensi-connector',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_intelligensi-connector' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'intelligensi-admin',
			INTELLIGENSI_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			INTELLIGENSI_VERSION
		);

		wp_enqueue_script(
			'intelligensi-admin',
			INTELLIGENSI_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			INTELLIGENSI_VERSION,
			true
		);

		wp_localize_script(
			'intelligensi-admin',
			'intelligensiData',
			array(
				'restUrl' => rest_url( 'intelligensi/v1' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/**
	 * Render settings page
	 *
	 * @return void
	 */
	public function render_settings_page() {
		$token_info = $this->token_manager->get_token_info();
		$settings = get_option( 'intelligensi_connector_settings', array() );

		include INTELLIGENSI_PLUGIN_DIR . 'admin/views/settings.php';
	}
}
