/**
 * Admin JavaScript for Intelligensi.ai Connector
 *
 * @package Intelligensi_Connector
 */

(function($) {
	'use strict';

	/**
	 * Initialize admin functionality
	 */
	$(document).ready(function() {
		// Token copy functionality is handled inline in settings.php
		// This file is for additional admin features

		// Auto-refresh token expiry countdown
		updateExpiryCountdown();
		setInterval(updateExpiryCountdown, 60000); // Update every minute
	});

	/**
	 * Update expiry countdown display
	 */
	function updateExpiryCountdown() {
		var $expiry = $('.intelligensi-token-expiry');
		if ($expiry.length) {
			// This would require passing expiry timestamp from PHP
			// Implementation depends on requirements
		}
	}

})(jQuery);
