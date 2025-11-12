<?php
/**
 * Security Class
 *
 * Provides security features including rate limiting, audit logging,
 * input sanitization, and CSRF protection.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi;

use WP_Error;

/**
 * Security features for connector plugin
 */
class Security {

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
	 * Check rate limit for IP address
	 *
	 * Enforces per-IP rate limiting based on settings.
	 *
	 * @param string $ip IP address to check.
	 * @return bool True if within limit, false if exceeded.
	 */
	public function check_rate_limit( $ip ) {
		$settings = get_option( 'intelligensi_connector_settings', array() );
		$rate_limit = isset( $settings['rate_limit'] ) ? (int) $settings['rate_limit'] : 100;

		// Rate limiting disabled
		if ( 0 === $rate_limit ) {
			return true;
		}

		// Sanitize IP
		$ip = $this->sanitize_ip( $ip );
		if ( empty( $ip ) ) {
			return false;
		}

		// Get current rate limit data
		$rate_data = get_option( 'intelligensi_rate_limit_data', array() );
		$now = time();
		$window_start = $now - 60; // 1 minute window

		// Initialize IP data if needed
		if ( ! isset( $rate_data[ $ip ] ) ) {
			$rate_data[ $ip ] = array();
		}

		// Clean old requests outside time window
		$rate_data[ $ip ] = array_filter(
			$rate_data[ $ip ],
			function( $timestamp ) use ( $window_start ) {
				return $timestamp >= $window_start;
			}
		);

		// Check if limit exceeded
		if ( count( $rate_data[ $ip ] ) >= $rate_limit ) {
			return false;
		}

		// Record this request
		$rate_data[ $ip ][] = $now;
		update_option( 'intelligensi_rate_limit_data', $rate_data );

		return true;
	}

	/**
	 * Log security event
	 *
	 * Records event in audit log with sanitization.
	 *
	 * @param string $event Event type.
	 * @param array  $data  Event data.
	 * @return void
	 */
	public function log_event( $event, $data = array() ) {
		$settings = get_option( 'intelligensi_connector_settings', array() );
		$logging_enabled = isset( $settings['enable_logging'] ) ? $settings['enable_logging'] : true;

		if ( ! $logging_enabled ) {
			return;
		}

		// Sanitize data to prevent XSS
		$sanitized_data = array_map( 'wp_kses_post', $data );

		$log = get_option( 'intelligensi_audit_log', array() );
		$log[] = array(
			'timestamp' => time(),
			'event'     => sanitize_text_field( $event ),
		) + $sanitized_data;

		// Keep only last 50 entries
		$log = array_slice( $log, -50 );

		update_option( 'intelligensi_audit_log', $log );
	}

	/**
	 * Sanitize IP address
	 *
	 * Validates and sanitizes IP address.
	 *
	 * @param string $ip IP address to sanitize.
	 * @return string Sanitized IP or empty string if invalid.
	 */
	public function sanitize_ip( $ip ) {
		// Prevent SQL injection and validate IP format
		$ip = filter_var( $ip, FILTER_VALIDATE_IP );
		return false !== $ip ? $ip : '';
	}

	/**
	 * Validate token format
	 *
	 * Checks if token matches expected IG-{32 chars} format.
	 *
	 * @param string $token Token to validate.
	 * @return bool True if valid format, false otherwise.
	 */
	public function validate_token_format( $token ) {
		if ( empty( $token ) || ! is_string( $token ) ) {
			return false;
		}

		// Must be IG- followed by 32 alphanumeric characters
		return (bool) preg_match( '/^IG-[a-zA-Z0-9]{32}$/', $token );
	}

	/**
	 * Timing-safe token comparison
	 *
	 * Uses hash_equals to prevent timing attacks.
	 *
	 * @param string $token1 First token.
	 * @param string $token2 Second token.
	 * @return bool True if tokens match.
	 */
	public function compare_tokens( $token1, $token2 ) {
		return hash_equals( (string) $token1, (string) $token2 );
	}

	/**
	 * Set security headers
	 *
	 * Adds security-related HTTP headers.
	 *
	 * @return void
	 */
	public function set_security_headers() {
		if ( ! headers_sent() ) {
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Frame-Options: SAMEORIGIN' );
			header( 'X-XSS-Protection: 1; mode=block' );
		}
	}

	/**
	 * Generate CSRF token
	 *
	 * Creates unique token for CSRF protection.
	 *
	 * @return string CSRF token.
	 */
	public function generate_csrf_token() {
		return wp_create_nonce( 'intelligensi_csrf_' . time() );
	}

	/**
	 * Verify CSRF token
	 *
	 * Validates CSRF token.
	 *
	 * @param string $token Token to verify.
	 * @return bool True if valid.
	 */
	public function verify_csrf_token( $token ) {
		// Verify token with various time windows
		for ( $i = 0; $i < 3; $i++ ) {
			$expected = 'intelligensi_csrf_' . ( time() - $i );
			if ( wp_verify_nonce( $token, $expected ) ) {
				return true;
			}
		}
		return false;
	}
}
