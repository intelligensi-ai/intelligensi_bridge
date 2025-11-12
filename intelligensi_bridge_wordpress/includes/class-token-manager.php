<?php
/**
 * Token Manager Class
 *
 * Handles generation, verification, and management of connection tokens.
 * Uses WordPress options API for storage and hash_equals for timing-safe comparison.
 *
 * @package Intelligensi_Connector
 */

namespace Intelligensi;

use WP_Error;

/**
 * Manages connection tokens for WordPress site authentication
 */
class Token_Manager {

	/**
	 * Option name for storing token
	 *
	 * @var string
	 */
	private $option_name = 'intelligensi_connector_token';

	/**
	 * Option name for storing token expiry timestamp
	 *
	 * @var string
	 */
	private $expiry_option = 'intelligensi_connector_token_expires';

	/**
	 * Generate new connection token
	 *
	 * Creates a secure token in format IG-{32 alphanumeric chars}
	 * and stores it in WordPress options with expiration timestamp.
	 *
	 * @return array {
	 *     Token information.
	 *
	 *     @type string $token       The generated token (IG-xxxxx format)
	 *     @type int    $expires_at  Unix timestamp when token expires
	 *     @type int    $expires_in  Seconds until expiration
	 * }
	 */
	public function generate_token() {
		// Generate secure token: IG- + 32 alphanumeric characters
		$token = 'IG-' . wp_generate_password( 32, false, false );

		// Get expiry from settings (default: 1 hour)
		$settings = get_option( 'intelligensi_connector_settings', array() );
		$expiry_seconds = isset( $settings['token_expiry'] ) ? $settings['token_expiry'] : 3600;
		$expires_at = time() + $expiry_seconds;

		// Store token and expiry
		update_option( $this->option_name, $token );
		update_option( $this->expiry_option, $expires_at );

		return array(
			'token'      => $token,
			'expires_at' => $expires_at,
			'expires_in' => $expiry_seconds,
		);
	}

	/**
	 * Verify token validity
	 *
	 * Checks token match, expiration, and IP whitelist (if enabled).
	 * Uses hash_equals for timing-safe comparison.
	 *
	 * @param string $provided_token Token to verify.
	 * @return bool|WP_Error True if valid, WP_Error if invalid/expired/blocked.
	 */
	public function verify_token( $provided_token ) {
		// Validate input
		if ( empty( $provided_token ) || ! is_string( $provided_token ) ) {
			return new WP_Error(
				'invalid_token',
				__( 'Invalid connection token', 'intelligensi-connector' ),
				array( 'status' => 401 )
			);
		}

		$stored_token = get_option( $this->option_name );
		$expires = get_option( $this->expiry_option, 0 );

		// Check token match using timing-safe comparison
		if ( ! hash_equals( (string) $stored_token, (string) $provided_token ) ) {
			return new WP_Error(
				'invalid_token',
				__( 'Invalid connection token', 'intelligensi-connector' ),
				array( 'status' => 401 )
			);
		}

		// Check expiration
		if ( time() > $expires ) {
			return new WP_Error(
				'expired_token',
				__( 'Connection token expired', 'intelligensi-connector' ),
				array( 'status' => 401 )
			);
		}

		// Check IP whitelist (if enabled)
		$settings = get_option( 'intelligensi_connector_settings', array() );
		if ( ! empty( $settings['ip_whitelist'] ) && is_array( $settings['ip_whitelist'] ) ) {
			$client_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';

			if ( ! in_array( $client_ip, $settings['ip_whitelist'], true ) ) {
				return new WP_Error(
					'ip_blocked',
					__( 'IP address not whitelisted', 'intelligensi-connector' ),
					array( 'status' => 403 )
				);
			}
		}

		return true;
	}

	/**
	 * Get current token information
	 *
	 * Returns token details including expiration status.
	 *
	 * @return array {
	 *     Token information.
	 *
	 *     @type string $token       Current token
	 *     @type int    $expires_at  Expiration timestamp
	 *     @type int    $expires_in  Seconds until expiration (0 if expired)
	 *     @type bool   $is_expired  Whether token is expired
	 * }
	 */
	public function get_token_info() {
		$token = get_option( $this->option_name );
		$expires = get_option( $this->expiry_option, 0 );
		$now = time();
		$is_expired = $now > $expires;

		return array(
			'token'      => $token,
			'expires_at' => $expires,
			'expires_in' => max( 0, $expires - $now ),
			'is_expired' => $is_expired,
		);
	}

	/**
	 * Revoke current token
	 *
	 * Deletes token and expiry from WordPress options.
	 *
	 * @return void
	 */
	public function revoke_token() {
		delete_option( $this->option_name );
		delete_option( $this->expiry_option );
	}
}
