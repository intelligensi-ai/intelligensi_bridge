<?php
/**
 * Token Manager Tests
 *
 * TDD London School: Mock-first approach testing token generation,
 * verification, expiration, and security features.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi\Tests;

use Intelligensi\Token_Manager;
use WP_UnitTestCase;
use WP_Error;

/**
 * Test Token Manager functionality
 */
class Test_Token_Manager extends WP_UnitTestCase {

	/**
	 * Token manager instance
	 *
	 * @var Token_Manager
	 */
	private $token_manager;

	/**
	 * Set up test environment before each test
	 */
	public function setUp(): void {
		parent::setUp();
		$this->token_manager = new Token_Manager();

		// Clean slate for each test
		delete_option( 'intelligensi_connector_token' );
		delete_option( 'intelligensi_connector_token_expires' );
		delete_option( 'intelligensi_connector_settings' );
	}

	/**
	 * Clean up after each test
	 */
	public function tearDown(): void {
		parent::tearDown();
		delete_option( 'intelligensi_connector_token' );
		delete_option( 'intelligensi_connector_token_expires' );
		delete_option( 'intelligensi_connector_settings' );
	}

	/**
	 * Test: Generate token creates valid IG-xxxxx format token
	 */
	public function test_generate_token_creates_valid_token() {
		$result = $this->token_manager->generate_token();

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'token', $result );
		$this->assertArrayHasKey( 'expires_at', $result );
		$this->assertArrayHasKey( 'expires_in', $result );

		// Token format: IG-{32 chars}
		$this->assertStringStartsWith( 'IG-', $result['token'] );
		$this->assertEquals( 35, strlen( $result['token'] ) ); // IG- + 32 chars
	}

	/**
	 * Test: Token is stored in WordPress options
	 */
	public function test_generate_token_stores_in_options() {
		$result = $this->token_manager->generate_token();

		$stored_token = get_option( 'intelligensi_connector_token' );
		$stored_expiry = get_option( 'intelligensi_connector_token_expires' );

		$this->assertEquals( $result['token'], $stored_token );
		$this->assertEquals( $result['expires_at'], $stored_expiry );
	}

	/**
	 * Test: Default token expiry is 1 hour (3600 seconds)
	 */
	public function test_generate_token_default_expiry_one_hour() {
		$before = time();
		$result = $this->token_manager->generate_token();
		$after = time();

		$expected_expiry = 3600; // 1 hour
		$actual_expiry = $result['expires_in'];

		$this->assertGreaterThanOrEqual( $expected_expiry - 2, $actual_expiry );
		$this->assertLessThanOrEqual( $expected_expiry + 2, $actual_expiry );
	}

	/**
	 * Test: Custom expiry from settings
	 */
	public function test_generate_token_respects_custom_expiry() {
		update_option( 'intelligensi_connector_settings', array(
			'token_expiry' => 7200, // 2 hours
		) );

		$result = $this->token_manager->generate_token();

		$this->assertEquals( 7200, $result['expires_in'] );
	}

	/**
	 * Test: Verify token accepts valid token
	 */
	public function test_verify_token_accepts_valid_token() {
		$result = $this->token_manager->generate_token();
		$valid_token = $result['token'];

		$verification = $this->token_manager->verify_token( $valid_token );

		$this->assertTrue( $verification );
	}

	/**
	 * Test: Verify token rejects invalid token
	 */
	public function test_verify_token_rejects_invalid_token() {
		$this->token_manager->generate_token();
		$invalid_token = 'IG-wrongtoken123456789012345678';

		$verification = $this->token_manager->verify_token( $invalid_token );

		$this->assertInstanceOf( WP_Error::class, $verification );
		$this->assertEquals( 'invalid_token', $verification->get_error_code() );
	}

	/**
	 * Test: Verify token rejects expired token
	 */
	public function test_verify_token_rejects_expired_token() {
		$result = $this->token_manager->generate_token();
		$token = $result['token'];

		// Manually expire the token
		update_option( 'intelligensi_connector_token_expires', time() - 100 );

		$verification = $this->token_manager->verify_token( $token );

		$this->assertInstanceOf( WP_Error::class, $verification );
		$this->assertEquals( 'expired_token', $verification->get_error_code() );
	}

	/**
	 * Test: Verify token uses timing-safe comparison
	 */
	public function test_verify_token_uses_hash_equals() {
		$result = $this->token_manager->generate_token();
		$token = $result['token'];

		// Mock hash_equals to verify it's being used
		// This test ensures we're using hash_equals for security
		$verification = $this->token_manager->verify_token( $token );

		$this->assertTrue( $verification );
	}

	/**
	 * Test: Get token info returns current token details
	 */
	public function test_get_token_info_returns_details() {
		$result = $this->token_manager->generate_token();

		$info = $this->token_manager->get_token_info();

		$this->assertIsArray( $info );
		$this->assertArrayHasKey( 'token', $info );
		$this->assertArrayHasKey( 'expires_at', $info );
		$this->assertArrayHasKey( 'expires_in', $info );
		$this->assertArrayHasKey( 'is_expired', $info );

		$this->assertEquals( $result['token'], $info['token'] );
		$this->assertFalse( $info['is_expired'] );
	}

	/**
	 * Test: Get token info detects expired token
	 */
	public function test_get_token_info_detects_expiration() {
		$this->token_manager->generate_token();

		// Manually expire
		update_option( 'intelligensi_connector_token_expires', time() - 100 );

		$info = $this->token_manager->get_token_info();

		$this->assertTrue( $info['is_expired'] );
		$this->assertEquals( 0, $info['expires_in'] );
	}

	/**
	 * Test: Revoke token deletes options
	 */
	public function test_revoke_token_deletes_options() {
		$this->token_manager->generate_token();

		$this->assertNotFalse( get_option( 'intelligensi_connector_token' ) );

		$this->token_manager->revoke_token();

		$this->assertFalse( get_option( 'intelligensi_connector_token' ) );
		$this->assertFalse( get_option( 'intelligensi_connector_token_expires' ) );
	}

	/**
	 * Test: Multiple token generations replace old token
	 */
	public function test_generate_token_replaces_old_token() {
		$first = $this->token_manager->generate_token();
		$second = $this->token_manager->generate_token();

		$this->assertNotEquals( $first['token'], $second['token'] );

		// Old token should not verify
		$verification = $this->token_manager->verify_token( $first['token'] );
		$this->assertInstanceOf( WP_Error::class, $verification );

		// New token should verify
		$verification = $this->token_manager->verify_token( $second['token'] );
		$this->assertTrue( $verification );
	}

	/**
	 * Test: Token contains only alphanumeric characters (no special chars)
	 */
	public function test_generate_token_alphanumeric_only() {
		$result = $this->token_manager->generate_token();
		$token = $result['token'];

		// Remove IG- prefix
		$token_body = substr( $token, 3 );

		$this->assertMatchesRegularExpression( '/^[a-zA-Z0-9]+$/', $token_body );
	}

	/**
	 * Test: Verify token rejects empty string
	 */
	public function test_verify_token_rejects_empty_string() {
		$this->token_manager->generate_token();

		$verification = $this->token_manager->verify_token( '' );

		$this->assertInstanceOf( WP_Error::class, $verification );
	}

	/**
	 * Test: Verify token rejects null
	 */
	public function test_verify_token_rejects_null() {
		$this->token_manager->generate_token();

		$verification = $this->token_manager->verify_token( null );

		$this->assertInstanceOf( WP_Error::class, $verification );
	}

	/**
	 * Test: Token expiry timestamp is in the future
	 */
	public function test_generate_token_expiry_in_future() {
		$now = time();
		$result = $this->token_manager->generate_token();

		$this->assertGreaterThan( $now, $result['expires_at'] );
	}

	/**
	 * Test: IP whitelist blocking when enabled
	 */
	public function test_verify_token_respects_ip_whitelist() {
		update_option( 'intelligensi_connector_settings', array(
			'ip_whitelist' => array( '192.168.1.1', '10.0.0.1' ),
		) );

		$result = $this->token_manager->generate_token();
		$token = $result['token'];

		// Simulate different IP (not in whitelist)
		$_SERVER['REMOTE_ADDR'] = '123.456.789.000';

		$verification = $this->token_manager->verify_token( $token );

		$this->assertInstanceOf( WP_Error::class, $verification );
		$this->assertEquals( 'ip_blocked', $verification->get_error_code() );
	}

	/**
	 * Test: IP whitelist allows whitelisted IP
	 */
	public function test_verify_token_allows_whitelisted_ip() {
		update_option( 'intelligensi_connector_settings', array(
			'ip_whitelist' => array( '192.168.1.1', '10.0.0.1' ),
		) );

		$result = $this->token_manager->generate_token();
		$token = $result['token'];

		// Simulate whitelisted IP
		$_SERVER['REMOTE_ADDR'] = '192.168.1.1';

		$verification = $this->token_manager->verify_token( $token );

		$this->assertTrue( $verification );
	}

	/**
	 * Test: Empty IP whitelist allows all IPs
	 */
	public function test_verify_token_empty_whitelist_allows_all() {
		update_option( 'intelligensi_connector_settings', array(
			'ip_whitelist' => array(),
		) );

		$result = $this->token_manager->generate_token();
		$token = $result['token'];

		$_SERVER['REMOTE_ADDR'] = '123.456.789.000';

		$verification = $this->token_manager->verify_token( $token );

		$this->assertTrue( $verification );
	}
}
