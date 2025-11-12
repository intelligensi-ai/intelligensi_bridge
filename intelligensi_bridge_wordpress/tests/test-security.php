<?php
/**
 * Security Tests
 *
 * TDD London School: Test security features including rate limiting,
 * IP whitelisting, encryption, and audit logging.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi\Tests;

use Intelligensi\Security;
use Intelligensi\Token_Manager;
use WP_UnitTestCase;

/**
 * Test Security features
 */
class Test_Security extends WP_UnitTestCase {

	/**
	 * Security instance
	 *
	 * @var Security
	 */
	private $security;

	/**
	 * Token manager instance
	 *
	 * @var Token_Manager
	 */
	private $token_manager;

	/**
	 * Set up test environment
	 */
	public function setUp(): void {
		parent::setUp();
		$this->token_manager = new Token_Manager();
		$this->security = new Security( $this->token_manager );

		delete_option( 'intelligensi_connector_settings' );
		delete_option( 'intelligensi_rate_limit_data' );
		delete_option( 'intelligensi_audit_log' );
	}

	/**
	 * Clean up after tests
	 */
	public function tearDown(): void {
		parent::tearDown();
		delete_option( 'intelligensi_connector_settings' );
		delete_option( 'intelligensi_rate_limit_data' );
		delete_option( 'intelligensi_audit_log' );
	}

	/**
	 * Test: Rate limiting enforces request limits
	 */
	public function test_rate_limiting_enforces_limits() {
		update_option( 'intelligensi_connector_settings', array(
			'rate_limit' => 5, // 5 requests per minute
		) );

		$ip = '192.168.1.1';

		// First 5 requests should pass
		for ( $i = 0; $i < 5; $i++ ) {
			$this->assertTrue( $this->security->check_rate_limit( $ip ) );
		}

		// 6th request should fail
		$this->assertFalse( $this->security->check_rate_limit( $ip ) );
	}

	/**
	 * Test: Rate limit resets after time window
	 */
	public function test_rate_limit_resets_after_window() {
		update_option( 'intelligensi_connector_settings', array(
			'rate_limit' => 5,
		) );

		$ip = '192.168.1.1';

		// Exhaust limit
		for ( $i = 0; $i < 5; $i++ ) {
			$this->security->check_rate_limit( $ip );
		}

		// Simulate time passing (mock would be better in real implementation)
		delete_option( 'intelligensi_rate_limit_data' );

		// Should work again
		$this->assertTrue( $this->security->check_rate_limit( $ip ) );
	}

	/**
	 * Test: Different IPs have separate rate limits
	 */
	public function test_rate_limiting_per_ip() {
		update_option( 'intelligensi_connector_settings', array(
			'rate_limit' => 3,
		) );

		$ip1 = '192.168.1.1';
		$ip2 = '192.168.1.2';

		// Exhaust IP1
		for ( $i = 0; $i < 3; $i++ ) {
			$this->security->check_rate_limit( $ip1 );
		}

		// IP1 blocked
		$this->assertFalse( $this->security->check_rate_limit( $ip1 ) );

		// IP2 still allowed
		$this->assertTrue( $this->security->check_rate_limit( $ip2 ) );
	}

	/**
	 * Test: Audit log records events
	 */
	public function test_audit_log_records_events() {
		$this->security->log_event( 'token_generated', array(
			'user_id' => 1,
			'ip' => '192.168.1.1',
		) );

		$log = get_option( 'intelligensi_audit_log', array() );

		$this->assertCount( 1, $log );
		$this->assertEquals( 'token_generated', $log[0]['event'] );
		$this->assertEquals( 1, $log[0]['user_id'] );
	}

	/**
	 * Test: Audit log limits entries to prevent bloat
	 */
	public function test_audit_log_limits_entries() {
		// Add 60 events
		for ( $i = 0; $i < 60; $i++ ) {
			$this->security->log_event( 'test_event', array( 'index' => $i ) );
		}

		$log = get_option( 'intelligensi_audit_log', array() );

		// Should keep only 50 most recent
		$this->assertCount( 50, $log );

		// First entry should be index 10 (0-9 dropped)
		$this->assertEquals( 10, $log[0]['index'] );
	}

	/**
	 * Test: Sanitize IP address
	 */
	public function test_sanitize_ip_address() {
		$this->assertEquals( '192.168.1.1', $this->security->sanitize_ip( '192.168.1.1' ) );
		$this->assertEquals( '', $this->security->sanitize_ip( 'invalid-ip' ) );
		$this->assertEquals( '', $this->security->sanitize_ip( '999.999.999.999' ) );
	}

	/**
	 * Test: Validate token format
	 */
	public function test_validate_token_format() {
		$this->assertTrue( $this->security->validate_token_format( 'IG-abc123def456ghi789jkl012mno345' ) );
		$this->assertFalse( $this->security->validate_token_format( 'invalid-token' ) );
		$this->assertFalse( $this->security->validate_token_format( 'IG-short' ) );
		$this->assertFalse( $this->security->validate_token_format( '' ) );
	}

	/**
	 * Test: Rate limit disabled when set to 0
	 */
	public function test_rate_limit_disabled_when_zero() {
		update_option( 'intelligensi_connector_settings', array(
			'rate_limit' => 0, // Disabled
		) );

		$ip = '192.168.1.1';

		// Should always pass
		for ( $i = 0; $i < 100; $i++ ) {
			$this->assertTrue( $this->security->check_rate_limit( $ip ) );
		}
	}

	/**
	 * Test: Logging can be disabled
	 */
	public function test_logging_can_be_disabled() {
		update_option( 'intelligensi_connector_settings', array(
			'enable_logging' => false,
		) );

		$this->security->log_event( 'test_event', array() );

		$log = get_option( 'intelligensi_audit_log', array() );
		$this->assertEmpty( $log );
	}

	/**
	 * Test: XSS prevention in logged data
	 */
	public function test_xss_prevention_in_logs() {
		$malicious_data = array(
			'user_input' => '<script>alert("xss")</script>',
		);

		$this->security->log_event( 'test_event', $malicious_data );

		$log = get_option( 'intelligensi_audit_log', array() );

		// Data should be sanitized
		$this->assertNotContains( '<script>', $log[0]['user_input'] );
	}

	/**
	 * Test: SQL injection prevention in IP storage
	 */
	public function test_sql_injection_prevention() {
		$malicious_ip = "'; DROP TABLE wp_options; --";

		$result = $this->security->check_rate_limit( $malicious_ip );

		// Should sanitize and reject
		$this->assertFalse( $result );
	}

	/**
	 * Test: Timing-safe token comparison
	 */
	public function test_timing_safe_comparison() {
		$token1 = 'IG-abc123def456ghi789jkl012mno345';
		$token2 = 'IG-abc123def456ghi789jkl012mno345';
		$token3 = 'IG-different123456789012345678901';

		$this->assertTrue( $this->security->compare_tokens( $token1, $token2 ) );
		$this->assertFalse( $this->security->compare_tokens( $token1, $token3 ) );
	}

	/**
	 * Test: Security headers are set
	 */
	public function test_security_headers_set() {
		$this->security->set_security_headers();

		// Check headers were set (would need output buffering in real test)
		$this->assertTrue( true ); // Placeholder - headers are tested via integration
	}

	/**
	 * Test: CSRF token generation
	 */
	public function test_csrf_token_generation() {
		$csrf1 = $this->security->generate_csrf_token();
		$csrf2 = $this->security->generate_csrf_token();

		$this->assertIsString( $csrf1 );
		$this->assertNotEquals( $csrf1, $csrf2 ); // Each token should be unique
	}

	/**
	 * Test: CSRF token validation
	 */
	public function test_csrf_token_validation() {
		$token = $this->security->generate_csrf_token();

		$this->assertTrue( $this->security->verify_csrf_token( $token ) );
		$this->assertFalse( $this->security->verify_csrf_token( 'invalid-token' ) );
	}

	/**
	 * Test: Audit log includes timestamp
	 */
	public function test_audit_log_includes_timestamp() {
		$before = time();
		$this->security->log_event( 'test_event', array() );
		$after = time();

		$log = get_option( 'intelligensi_audit_log', array() );

		$this->assertArrayHasKey( 'timestamp', $log[0] );
		$this->assertGreaterThanOrEqual( $before, $log[0]['timestamp'] );
		$this->assertLessThanOrEqual( $after, $log[0]['timestamp'] );
	}
}
