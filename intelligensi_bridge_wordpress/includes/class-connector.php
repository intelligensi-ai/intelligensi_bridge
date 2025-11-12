<?php
/**
 * Main Connector Class
 *
 * Initializes all plugin components and coordinates between them.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi;

/**
 * Main connector initialization
 */
class Connector {

	/**
	 * Token manager instance
	 *
	 * @var Token_Manager
	 */
	private $token_manager;

	/**
	 * REST API instance
	 *
	 * @var REST_API
	 */
	private $rest_api;

	/**
	 * Admin interface instance
	 *
	 * @var Admin
	 */
	private $admin;

	/**
	 * Security instance
	 *
	 * @var Security
	 */
	private $security;

	/**
	 * Initialize plugin components
	 *
	 * @return void
	 */
	public function init() {
		// Initialize core components
		$this->token_manager = new Token_Manager();
		$this->security = new Security( $this->token_manager );
		$this->rest_api = new REST_API( $this->token_manager );

		// Initialize admin interface
		if ( is_admin() ) {
			$this->admin = new Admin( $this->token_manager );
		}

		// Register REST API endpoints
		add_action( 'rest_api_init', array( $this->rest_api, 'register_routes' ) );

		// Set security headers
		add_action( 'send_headers', array( $this->security, 'set_security_headers' ) );
	}
}
