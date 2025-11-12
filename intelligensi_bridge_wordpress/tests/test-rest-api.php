<?php
/**
 * REST API Tests
 *
 * TDD London School: Mock-first testing of REST endpoints,
 * authentication, permissions, and response formats.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi\Tests;

use Intelligensi\REST_API;
use Intelligensi\Token_Manager;
use WP_REST_Request;
use WP_REST_Server;
use WP_UnitTestCase;

/**
 * Test REST API endpoints
 */
class Test_REST_API extends WP_UnitTestCase {

	/**
	 * REST API instance
	 *
	 * @var REST_API
	 */
	private $rest_api;

	/**
	 * Token manager instance
	 *
	 * @var Token_Manager
	 */
	private $token_manager;

	/**
	 * WordPress admin user ID
	 *
	 * @var int
	 */
	private $admin_id;

	/**
	 * WordPress editor user ID
	 *
	 * @var int
	 */
	private $editor_id;

	/**
	 * Set up test environment
	 */
	public function setUp(): void {
		parent::setUp();

		// Create test users
		$this->admin_id = $this->factory->user->create( array(
			'role' => 'administrator',
		) );

		$this->editor_id = $this->factory->user->create( array(
			'role' => 'editor',
		) );

		// Initialize components
		$this->token_manager = new Token_Manager();
		$this->rest_api = new REST_API( $this->token_manager );

		// Register routes
		rest_get_server()->register_routes();
		$this->rest_api->register_routes();

		// Clean slate
		delete_option( 'intelligensi_connector_token' );
		delete_option( 'intelligensi_connector_token_expires' );
		delete_option( 'intelligensi_connector_settings' );
	}

	/**
	 * Clean up after tests
	 */
	public function tearDown(): void {
		parent::tearDown();
		delete_option( 'intelligensi_connector_token' );
		delete_option( 'intelligensi_connector_token_expires' );
		delete_option( 'intelligensi_connector_settings' );
	}

	/**
	 * Test: /connect endpoint is registered
	 */
	public function test_connect_endpoint_registered() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/intelligensi/v1/connect', $routes );
	}

	/**
	 * Test: /connect generates token for admin
	 */
	public function test_connect_endpoint_generates_token_for_admin() {
		wp_set_current_user( $this->admin_id );

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/connect' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );

		$data = $response->get_data();
		$this->assertArrayHasKey( 'success', $data );
		$this->assertTrue( $data['success'] );
		$this->assertArrayHasKey( 'data', $data );
		$this->assertArrayHasKey( 'token', $data['data'] );
		$this->assertStringStartsWith( 'IG-', $data['data']['token'] );
	}

	/**
	 * Test: /connect returns site info
	 */
	public function test_connect_endpoint_returns_site_info() {
		wp_set_current_user( $this->admin_id );

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/connect' );
		$response = rest_get_server()->dispatch( $request );

		$data = $response->get_data();
		$this->assertArrayHasKey( 'site_info', $data );
		$this->assertArrayHasKey( 'url', $data['site_info'] );
		$this->assertArrayHasKey( 'name', $data['site_info'] );
		$this->assertArrayHasKey( 'version', $data['site_info'] );
		$this->assertArrayHasKey( 'rest_url', $data['site_info'] );
	}

	/**
	 * Test: /connect requires admin permission
	 */
	public function test_connect_endpoint_requires_admin_permission() {
		wp_set_current_user( $this->editor_id );

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/connect' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 403, $response->get_status() );
	}

	/**
	 * Test: /connect requires authentication
	 */
	public function test_connect_endpoint_requires_authentication() {
		wp_set_current_user( 0 ); // Logged out

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/connect' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 403, $response->get_status() );
	}

	/**
	 * Test: /verify endpoint is registered
	 */
	public function test_verify_endpoint_registered() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/intelligensi/v1/verify', $routes );
	}

	/**
	 * Test: /verify validates correct token
	 */
	public function test_verify_endpoint_validates_token() {
		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/verify' );
		$request->set_param( 'token', $token );

		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );

		$data = $response->get_data();
		$this->assertTrue( $data['success'] );
		$this->assertArrayHasKey( 'site_info', $data );
		$this->assertArrayHasKey( 'capabilities', $data );
		$this->assertArrayHasKey( 'content_summary', $data );
	}

	/**
	 * Test: /verify rejects invalid token
	 */
	public function test_verify_endpoint_rejects_invalid_token() {
		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/verify' );
		$request->set_param( 'token', 'IG-invalidtoken12345678901234' );

		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 401, $response->get_status() );
	}

	/**
	 * Test: /verify returns WordPress capabilities
	 */
	public function test_verify_endpoint_returns_capabilities() {
		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/verify' );
		$request->set_param( 'token', $token );

		$response = rest_get_server()->dispatch( $request );
		$data = $response->get_data();

		$capabilities = $data['capabilities'];
		$this->assertArrayHasKey( 'hasRESTAPI', $capabilities );
		$this->assertArrayHasKey( 'hasBlockEditor', $capabilities );
		$this->assertArrayHasKey( 'supportsMediaSourceURL', $capabilities );
		$this->assertArrayHasKey( 'hasBatchAPI', $capabilities );
		$this->assertArrayHasKey( 'version', $capabilities );
	}

	/**
	 * Test: /status endpoint is registered
	 */
	public function test_status_endpoint_registered() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/intelligensi/v1/status', $routes );
	}

	/**
	 * Test: /status requires Bearer token authentication
	 */
	public function test_status_endpoint_requires_bearer_token() {
		$request = new WP_REST_Request( 'GET', '/intelligensi/v1/status' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 403, $response->get_status() );
	}

	/**
	 * Test: /status accepts valid Bearer token
	 */
	public function test_status_endpoint_accepts_bearer_token() {
		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		$request = new WP_REST_Request( 'GET', '/intelligensi/v1/status' );
		$request->set_header( 'Authorization', 'Bearer ' . $token );

		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );

		$data = $response->get_data();
		$this->assertArrayHasKey( 'connected', $data );
		$this->assertArrayHasKey( 'expires_in', $data );
		$this->assertTrue( $data['connected'] );
	}

	/**
	 * Test: /preview endpoint is registered
	 */
	public function test_preview_endpoint_registered() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/intelligensi/v1/preview', $routes );
	}

	/**
	 * Test: /preview requires authentication
	 */
	public function test_preview_endpoint_requires_auth() {
		$request = new WP_REST_Request( 'GET', '/intelligensi/v1/preview' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 403, $response->get_status() );
	}

	/**
	 * Test: /preview returns content summary
	 */
	public function test_preview_endpoint_returns_content_summary() {
		// Create test content
		$this->factory->post->create_many( 5 );

		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		$request = new WP_REST_Request( 'GET', '/intelligensi/v1/preview' );
		$request->set_header( 'Authorization', 'Bearer ' . $token );

		$response = rest_get_server()->dispatch( $request );
		$data = $response->get_data();

		$this->assertArrayHasKey( 'preview', $data );
		$this->assertArrayHasKey( 'posts', $data['preview'] );
		$this->assertArrayHasKey( 'pages', $data['preview'] );
		$this->assertArrayHasKey( 'media', $data['preview'] );
	}

	/**
	 * Test: /migrate endpoint is registered
	 */
	public function test_migrate_endpoint_registered() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/intelligensi/v1/migrate', $routes );
	}

	/**
	 * Test: /migrate requires authentication
	 */
	public function test_migrate_endpoint_requires_auth() {
		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/migrate' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 403, $response->get_status() );
	}

	/**
	 * Test: /migrate logs migration start
	 */
	public function test_migrate_endpoint_logs_start() {
		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/migrate' );
		$request->set_header( 'Authorization', 'Bearer ' . $token );
		$request->set_param( 'nodes', array( 'node1', 'node2', 'node3' ) );

		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );

		// Check migration was logged
		$last_migration = get_option( 'intelligensi_last_migration' );
		$this->assertNotFalse( $last_migration );
	}

	/**
	 * Test: /disconnect endpoint is registered
	 */
	public function test_disconnect_endpoint_registered() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/intelligensi/v1/disconnect', $routes );
	}

	/**
	 * Test: /disconnect requires admin permission
	 */
	public function test_disconnect_endpoint_requires_admin() {
		wp_set_current_user( $this->editor_id );

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/disconnect' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 403, $response->get_status() );
	}

	/**
	 * Test: /disconnect revokes token
	 */
	public function test_disconnect_endpoint_revokes_token() {
		$this->token_manager->generate_token();
		wp_set_current_user( $this->admin_id );

		$this->assertNotFalse( get_option( 'intelligensi_connector_token' ) );

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/disconnect' );
		$response = rest_get_server()->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );
		$this->assertFalse( get_option( 'intelligensi_connector_token' ) );
	}

	/**
	 * Test: Content summary includes post counts
	 */
	public function test_content_summary_includes_post_counts() {
		$this->factory->post->create_many( 10 );

		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/verify' );
		$request->set_param( 'token', $token );

		$response = rest_get_server()->dispatch( $request );
		$data = $response->get_data();

		$summary = $data['content_summary'];
		$this->assertGreaterThanOrEqual( 10, $summary['posts']['total'] );
	}

	/**
	 * Test: Bearer token extraction handles different formats
	 */
	public function test_bearer_token_extraction_formats() {
		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		// Test "Bearer TOKEN" format
		$request = new WP_REST_Request( 'GET', '/intelligensi/v1/status' );
		$request->set_header( 'Authorization', 'Bearer ' . $token );

		$response = rest_get_server()->dispatch( $request );
		$this->assertEquals( 200, $response->get_status() );
	}

	/**
	 * Test: Expired token rejected on authenticated endpoints
	 */
	public function test_authenticated_endpoints_reject_expired_token() {
		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		// Manually expire token
		update_option( 'intelligensi_connector_token_expires', time() - 100 );

		$request = new WP_REST_Request( 'GET', '/intelligensi/v1/status' );
		$request->set_header( 'Authorization', 'Bearer ' . $token );

		$response = rest_get_server()->dispatch( $request );
		$this->assertEquals( 403, $response->get_status() );
	}

	/**
	 * Test: All endpoints return proper JSON structure
	 */
	public function test_endpoints_return_valid_json() {
		$token_result = $this->token_manager->generate_token();
		$token = $token_result['token'];

		$request = new WP_REST_Request( 'POST', '/intelligensi/v1/verify' );
		$request->set_param( 'token', $token );

		$response = rest_get_server()->dispatch( $request );
		$data = $response->get_data();

		// Should be valid JSON-serializable array
		$json = wp_json_encode( $data );
		$this->assertNotFalse( $json );
		$this->assertIsString( $json );
	}

	/**
	 * Test: Namespace is correct
	 */
	public function test_namespace_is_intelligensi_v1() {
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/intelligensi/v1/connect', $routes );
		$this->assertArrayHasKey( '/intelligensi/v1/verify', $routes );
		$this->assertArrayHasKey( '/intelligensi/v1/status', $routes );
		$this->assertArrayHasKey( '/intelligensi/v1/preview', $routes );
		$this->assertArrayHasKey( '/intelligensi/v1/migrate', $routes );
		$this->assertArrayHasKey( '/intelligensi/v1/disconnect', $routes );
	}
}
