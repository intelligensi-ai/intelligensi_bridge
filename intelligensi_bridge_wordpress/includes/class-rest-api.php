<?php
/**
 * REST API Class
 *
 * Registers custom REST API endpoints for Intelligensi.ai connector.
 * Handles connection, verification, status, preview, migration, and disconnection.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * REST API endpoint handlers
 */
class REST_API {

	/**
	 * REST API namespace
	 *
	 * @var string
	 */
	private $namespace = 'intelligensi/v1';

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
	}

	/**
	 * Register REST API routes
	 *
	 * @return void
	 */
	public function register_routes() {
		// Generate/get connection token
		register_rest_route(
			$this->namespace,
			'/connect',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'connect' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
			)
		);

		// Verify token (for Intelligensi.ai backend)
		register_rest_route(
			$this->namespace,
			'/verify',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'verify' ),
				'permission_callback' => '__return_true', // Token-based auth
			)
		);

		// Get connection status
		register_rest_route(
			$this->namespace,
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'status' ),
				'permission_callback' => array( $this, 'verify_token_header' ),
			)
		);

		// Migration preview
		register_rest_route(
			$this->namespace,
			'/preview',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'preview' ),
				'permission_callback' => array( $this, 'verify_token_header' ),
			)
		);

		// Execute migration
		register_rest_route(
			$this->namespace,
			'/migrate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'migrate' ),
				'permission_callback' => array( $this, 'verify_token_header' ),
			)
		);

		// Disconnect
		register_rest_route(
			$this->namespace,
			'/disconnect',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'disconnect' ),
				'permission_callback' => array( $this, 'check_admin_permission' ),
			)
		);
	}

	/**
	 * Generate connection token (WordPress admin only)
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function connect( $request ) {
		$token_info = $this->token_manager->generate_token();

		return rest_ensure_response(
			array(
				'success'   => true,
				'data'      => $token_info,
				'site_info' => array(
					'url'      => get_site_url(),
					'name'     => get_bloginfo( 'name' ),
					'version'  => get_bloginfo( 'version' ),
					'rest_url' => get_rest_url(),
				),
			)
		);
	}

	/**
	 * Verify token and return site capabilities
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response object or error.
	 */
	public function verify( $request ) {
		$token = $request->get_param( 'token' );

		$verification = $this->token_manager->verify_token( $token );
		if ( is_wp_error( $verification ) ) {
			return $verification;
		}

		// Detect WordPress capabilities
		$capabilities = $this->detect_capabilities();

		return rest_ensure_response(
			array(
				'success'         => true,
				'site_info'       => array(
					'url'      => get_site_url(),
					'name'     => get_bloginfo( 'name' ),
					'version'  => get_bloginfo( 'version' ),
					'rest_url' => get_rest_url(),
				),
				'capabilities'    => $capabilities,
				'content_summary' => $this->get_content_summary(),
			)
		);
	}

	/**
	 * Get connection status
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function status( $request ) {
		$token_info = $this->token_manager->get_token_info();

		return rest_ensure_response(
			array(
				'connected'      => ! $token_info['is_expired'],
				'expires_in'     => $token_info['expires_in'],
				'last_migration' => get_option( 'intelligensi_last_migration', null ),
			)
		);
	}

	/**
	 * Preview migration data
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function preview( $request ) {
		return rest_ensure_response(
			array(
				'success' => true,
				'preview' => $this->get_content_summary(),
			)
		);
	}

	/**
	 * Execute migration (delegates to existing WordPress REST API)
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function migrate( $request ) {
		$nodes = $request->get_param( 'nodes' );

		// Log migration start
		$this->log_migration_start( is_array( $nodes ) ? count( $nodes ) : 0 );

		// Use native WordPress REST API for actual content creation
		// This endpoint is a wrapper for authentication/logging
		return rest_ensure_response(
			array(
				'success'      => true,
				'message'      => __( 'Migration delegated to WordPress REST API', 'intelligensi-connector' ),
				'instructions' => __( 'Use /wp-json/wp/v2/posts with batch API', 'intelligensi-connector' ),
			)
		);
	}

	/**
	 * Disconnect site
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function disconnect( $request ) {
		$this->token_manager->revoke_token();

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => __( 'Site disconnected successfully', 'intelligensi-connector' ),
			)
		);
	}

	/**
	 * Check if current user has admin permission
	 *
	 * @return bool True if user can manage options.
	 */
	public function check_admin_permission() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Verify token from Authorization header
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool True if token is valid.
	 */
	public function verify_token_header( $request ) {
		$auth_header = $request->get_header( 'authorization' );
		if ( ! $auth_header ) {
			return false;
		}

		// Extract token from "Bearer IG-xxxxx"
		$token = str_replace( 'Bearer ', '', $auth_header );
		$verification = $this->token_manager->verify_token( $token );

		return ! is_wp_error( $verification );
	}

	/**
	 * Detect WordPress capabilities
	 *
	 * @return array Capabilities information.
	 */
	private function detect_capabilities() {
		global $wp_version;

		$version_parts = explode( '.', $wp_version );
		$major = (int) $version_parts[0];
		$minor = isset( $version_parts[1] ) ? (int) $version_parts[1] : 0;

		return array(
			'hasRESTAPI'              => version_compare( $wp_version, '4.7', '>=' ),
			'hasBlockEditor'          => version_compare( $wp_version, '5.0', '>=' ),
			'supportsMediaSourceURL'  => version_compare( $wp_version, '5.3', '>=' ),
			'hasBatchAPI'             => version_compare( $wp_version, '5.6', '>=' ),
			'hasApplicationPasswords' => version_compare( $wp_version, '5.6', '>=' ),
			'batchMaxRequests'        => version_compare( $wp_version, '5.6', '>=' ) ? 25 : 0,
			'version'                 => $wp_version,
			'major'                   => $major,
			'minor'                   => $minor,
		);
	}

	/**
	 * Get content summary
	 *
	 * @return array Content summary.
	 */
	private function get_content_summary() {
		$post_counts = wp_count_posts();
		$media_count = wp_count_attachments();

		return array(
			'posts'      => array(
				'total'     => (int) $post_counts->publish + (int) $post_counts->draft,
				'published' => (int) $post_counts->publish,
				'draft'     => (int) $post_counts->draft,
			),
			'pages'      => array(
				'total' => (int) wp_count_posts( 'page' )->publish,
			),
			'media'      => array(
				'total'  => array_sum( (array) $media_count ),
				'images' => ( isset( $media_count['image/jpeg'] ) ? (int) $media_count['image/jpeg'] : 0 ) +
							( isset( $media_count['image/png'] ) ? (int) $media_count['image/png'] : 0 ),
			),
			'taxonomies' => $this->count_taxonomies(),
			'post_types' => array_keys( get_post_types( array( 'public' => true ) ) ),
		);
	}

	/**
	 * Count taxonomy terms
	 *
	 * @return array Taxonomy term counts.
	 */
	private function count_taxonomies() {
		$counts = array();
		$taxonomies = get_taxonomies( array( 'public' => true ) );

		foreach ( $taxonomies as $taxonomy ) {
			$counts[ $taxonomy ] = wp_count_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
		}

		return $counts;
	}

	/**
	 * Log migration start
	 *
	 * @param int $node_count Number of nodes to migrate.
	 * @return void
	 */
	private function log_migration_start( $node_count ) {
		$log = get_option( 'intelligensi_connector_migration_log', array() );
		$log[] = array(
			'timestamp'  => time(),
			'node_count' => $node_count,
			'status'     => 'started',
		);

		// Keep last 50 entries
		update_option( 'intelligensi_connector_migration_log', array_slice( $log, -50 ) );
		update_option( 'intelligensi_last_migration', time() );
	}
}
