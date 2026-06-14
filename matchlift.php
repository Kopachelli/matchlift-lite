<?php
/**
 * Plugin Name:       MatchLift Lite — Donation Match Display for GiveWP
 * Plugin URI:        https://matchlift.dev/
 * Description:       Show donors the full impact of every match. Visually multiplies the donation totals GiveWP displays (progress bar, goal, donor wall) for matching-gift campaigns — display only, real transactions are never changed.
 * Version:           1.0.0
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * Author:            MatchLift
 * Author URI:        https://matchlift.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       matchlift
 * Domain Path:       /languages
 *
 * MatchLift is an independent add-on. It is not affiliated with, endorsed by, or
 * sponsored by GiveWP or StellarWP. "GiveWP" is a trademark of its respective owner
 * and is used here only to describe compatibility.
 *
 * @package MatchLift
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------
define( 'MATCHLIFT_VERSION', '1.0.0' );
define( 'MATCHLIFT_FILE', __FILE__ );
define( 'MATCHLIFT_DIR', plugin_dir_path( __FILE__ ) );
define( 'MATCHLIFT_URL', plugin_dir_url( __FILE__ ) );
define( 'MATCHLIFT_BASENAME', plugin_basename( __FILE__ ) );
define( 'MATCHLIFT_MENU_SLUG', 'matchlift' );

// ---------------------------------------------------------------------------
// Activation / deactivation
//
// These must be registered at file-load time: during the activation request
// plugins_loaded has already fired, so registering them inside the delayed
// boot callback below would never run.
// ---------------------------------------------------------------------------
require_once MATCHLIFT_DIR . 'includes/functions.php';

register_activation_hook( __FILE__, 'matchlift_activate' );
register_deactivation_hook( __FILE__, 'matchlift_deactivate' );

/**
 * Activation: seed defaults and migrate any legacy (Double Donation Display) data.
 */
function matchlift_activate() {
	if ( ! get_option( 'matchlift_settings' ) ) {
		add_option(
			'matchlift_settings',
			array(
				'enabled'         => true,
				'multiplier'      => 2.0,
				'currency_symbol' => '',
				'debug'           => false,
				'version'         => MATCHLIFT_VERSION,
			)
		);
	}

	matchlift_maybe_migrate_legacy();
	flush_rewrite_rules();
}

/**
 * Deactivation.
 */
function matchlift_deactivate() {
	flush_rewrite_rules();
}

// ---------------------------------------------------------------------------
// Boot
// ---------------------------------------------------------------------------
add_action(
	'plugins_loaded',
	function () {
		// Run a deferred migration in case the plugin was updated (not freshly activated).
		matchlift_maybe_migrate_legacy();

		if ( ! matchlift_is_givewp_active() ) {
			add_action(
				'admin_notices',
				function () {
					echo wp_kses_post( matchlift_givewp_not_active_notice() );
				}
			);
			return;
		}

		require_once MATCHLIFT_DIR . 'includes/class-plugin.php';
		matchlift();
	}
);

/**
 * Main plugin instance accessor.
 *
 * @return MatchLift_Plugin
 */
function matchlift() {
	return MatchLift_Plugin::instance();
}
