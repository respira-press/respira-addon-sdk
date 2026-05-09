<?php
/**
 * Plugin Name: Respira Hello (example)
 * Description: Minimal example add-on demonstrating the Respira Add-on SDK.
 * Version: 0.1.0
 * Author: Respira
 * License: GPLv2 or later
 *
 * Requires Respira core v7.1.0+ (the SDK is bundled with core from that version on).
 *
 * @package RespiraHelloAddon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The SDK loader function is registered by Respira core. If it isn't there,
// the user hasn't installed Respira (or has an older core); the add-on
// should fail gracefully with an admin notice rather than fatal.
add_action( 'plugins_loaded', function () {
	if ( ! function_exists( 'respira_register_addon' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>Respira Hello add-on requires Respira core v7.1.0 or newer.</p></div>';
		} );
		return;
	}

	respira_register_addon( __DIR__ . '/respira-addon.json', RespiraHelloAddon::class );
} );

if ( class_exists( '\Respira\Sdk\Respira_Addon_Base' ) ) {
	class RespiraHelloAddon extends \Respira\Sdk\Respira_Addon_Base {

		public function register_tools(): array {
			return [
				new \Respira\Sdk\ToolDescriptor(
					name:        'respira_hello_ping',
					description: 'Returns the current WordPress site URL. Useful for verifying the add-on is wired correctly.',
					schema:      [ 'type' => 'object', 'properties' => new \stdClass() ],
					scope:       'read:site',
					risk_level:  'low',
					handler:     [ $this, 'handle_ping' ]
				),
			];
		}

		public function handle_ping( array $params, \Respira\Sdk\RequestContext $ctx ): \Respira\Sdk\ToolResponse {
			return new \Respira\Sdk\ToolResponse( [
				'site_url'    => home_url(),
				'addon_slug'  => $this->manifest()['slug'],
				'addon_ver'   => $this->manifest()['version'],
				'pong_at'     => gmdate( 'c' ),
			] );
		}
	}
}
