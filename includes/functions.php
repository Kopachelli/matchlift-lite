<?php
/**
 * Helper functions.
 *
 * Loaded both very early (for activation + GiveWP detection) and during the
 * normal request, so it must not assume the rest of the plugin is loaded.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default global settings.
 *
 * @return array
 */
function matchlift_default_settings() {
	return array(
		'enabled'         => true,
		'multiplier'      => 2.0,
		'currency_symbol' => '',
		'debug'           => false,
		'version'         => defined( 'MATCHLIFT_VERSION' ) ? MATCHLIFT_VERSION : '1.0.0',
	);
}

/**
 * Get global settings merged with defaults.
 *
 * @return array
 */
function matchlift_get_settings() {
	$stored = get_option( 'matchlift_settings', array() );
	return wp_parse_args( is_array( $stored ) ? $stored : array(), matchlift_default_settings() );
}

/**
 * Is the plugin globally enabled?
 *
 * @return bool
 */
function matchlift_is_enabled() {
	$settings = matchlift_get_settings();
	return ! empty( $settings['enabled'] );
}

/**
 * Global base multiplier (the value Lite applies; Pro overrides per-campaign).
 *
 * @return float
 */
function matchlift_get_multiplier() {
	$settings = matchlift_get_settings();
	$value    = isset( $settings['multiplier'] ) ? (float) $settings['multiplier'] : 2.0;
	return $value > 0 ? $value : 2.0;
}

/**
 * Configured currency symbol. Falls back to GiveWP's own symbol, then empty.
 *
 * @return string
 */
function matchlift_get_currency_symbol() {
	$settings = matchlift_get_settings();
	$symbol   = isset( $settings['currency_symbol'] ) ? (string) $settings['currency_symbol'] : '';

	if ( '' === $symbol && function_exists( 'give_currency_symbol' ) ) {
		$symbol = (string) give_currency_symbol();
	}

	return $symbol;
}

/**
 * Is debug logging enabled?
 *
 * @return bool
 */
function matchlift_is_debug() {
	$settings = matchlift_get_settings();
	return ! empty( $settings['debug'] );
}

/**
 * Write a debug message to the PHP error log when debug mode is on.
 *
 * @param string $message Message.
 * @param mixed  $context Optional context, JSON-encoded.
 */
function matchlift_debug_log( $message, $context = null ) {
	if ( ! matchlift_is_debug() ) {
		return;
	}
	$line = '[MatchLift] ' . $message;
	if ( null !== $context ) {
		$line .= ' | ' . wp_json_encode( $context );
	}
	error_log( $line ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
}

/**
 * Is GiveWP active? Detected by runtime footprint so multisite network
 * activation and renamed plugin folders are handled.
 *
 * @return bool
 */
function matchlift_is_givewp_active() {
	return defined( 'GIVE_VERSION' ) || class_exists( 'Give' ) || function_exists( 'Give' );
}

/**
 * Is MatchLift Pro active?
 *
 * @return bool
 */
function matchlift_is_pro_active() {
	return defined( 'MATCHLIFT_PRO_VERSION' );
}

/**
 * Admin notice HTML shown when GiveWP is missing.
 *
 * @return string
 */
function matchlift_givewp_not_active_notice() {
	if ( matchlift_is_givewp_active() ) {
		return '';
	}
	return sprintf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		wp_kses(
			__( '<strong>MatchLift</strong> needs <strong>GiveWP</strong> to be installed and active. Install and activate GiveWP to start displaying matched totals.', 'matchlift' ),
			array( 'strong' => array() )
		)
	);
}

/**
 * All published GiveWP forms.
 *
 * @return WP_Post[]
 */
function matchlift_get_give_forms() {
	return get_posts(
		array(
			'post_type'      => 'give_forms',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/**
 * Paginated GiveWP forms with optional search.
 *
 * @param int    $page     Page number.
 * @param int    $per_page Per page.
 * @param string $search   Search term.
 * @return array{forms:WP_Post[],total:int,pages:int,current_page:int}
 */
function matchlift_get_give_forms_paginated( $page = 1, $per_page = 20, $search = '' ) {
	$args = array(
		'post_type'      => 'give_forms',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $per_page,
		'paged'          => max( 1, (int) $page ),
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	if ( '' !== $search ) {
		$args['s'] = $search;
	}
	$query = new WP_Query( $args );
	return array(
		'forms'        => $query->posts,
		'total'        => (int) $query->found_posts,
		'pages'        => (int) $query->max_num_pages,
		'current_page' => max( 1, (int) $page ),
	);
}

/**
 * Verify an admin AJAX nonce.
 *
 * @param string $nonce  Nonce value.
 * @param string $action Action.
 * @return bool
 */
function matchlift_verify_ajax_nonce( $nonce, $action = 'matchlift_admin' ) {
	return (bool) wp_verify_nonce( $nonce, $action );
}

/**
 * Send a standard JSON AJAX response and exit.
 *
 * @param bool   $success Success flag.
 * @param string $message Human message.
 * @param array  $data    Extra payload.
 */
function matchlift_send_json_response( $success, $message, $data = array() ) {
	wp_send_json(
		array(
			'success' => (bool) $success,
			'message' => $message,
			'data'    => $data,
		)
	);
}

/**
 * One-time migration from the legacy "Double Donation Display" plugin.
 *
 * Copies legacy global settings + per-campaign enabled flags forward under the
 * MatchLift keys. Legacy keys are never deleted. A per-campaign multiplier (if
 * the legacy install set one) is copied into the Pro meta key so a later
 * MatchLift Pro install inherits it. Runs at most once.
 */
function matchlift_maybe_migrate_legacy() {
	if ( get_option( 'matchlift_migrated_legacy' ) ) {
		return;
	}

	$legacy_global = get_option( 'dddp_global_settings' );
	$did_something = false;

	if ( is_array( $legacy_global ) && ! get_option( 'matchlift_settings_user_touched' ) ) {
		$current = matchlift_get_settings();
		$mapped  = array(
			'enabled'         => isset( $legacy_global['plugin_enabled'] ) ? (bool) $legacy_global['plugin_enabled'] : $current['enabled'],
			'multiplier'      => isset( $legacy_global['default_multiplier'] ) ? (float) $legacy_global['default_multiplier'] : $current['multiplier'],
			'currency_symbol' => isset( $legacy_global['currency_symbol'] ) ? (string) $legacy_global['currency_symbol'] : $current['currency_symbol'],
			'debug'           => isset( $legacy_global['debug_mode'] ) ? (bool) $legacy_global['debug_mode'] : $current['debug'],
			'version'         => MATCHLIFT_VERSION,
		);
		update_option( 'matchlift_settings', wp_parse_args( $mapped, $current ) );
		$did_something = true;
	}

	// Per-campaign legacy meta -> MatchLift meta.
	$forms = get_posts(
		array(
			'post_type'      => 'give_forms',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_dddp_campaign_settings', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);
	foreach ( $forms as $form_id ) {
		$legacy = get_post_meta( $form_id, '_dddp_campaign_settings', true );
		if ( ! is_array( $legacy ) ) {
			continue;
		}
		if ( '' === get_post_meta( $form_id, '_matchlift_campaign', true ) ) {
			update_post_meta(
				$form_id,
				'_matchlift_campaign',
				array(
					'enabled'      => ! empty( $legacy['enabled'] ),
					'last_updated' => current_time( 'mysql' ),
				)
			);
			$did_something = true;
		}
		// Preserve a legacy per-campaign multiplier for a future Pro install.
		if ( isset( $legacy['multiplier'] ) && '' === get_post_meta( $form_id, '_matchlift_pro_campaign', true ) ) {
			update_post_meta(
				$form_id,
				'_matchlift_pro_campaign',
				array( 'multiplier' => (float) $legacy['multiplier'] )
			);
		}
	}

	update_option( 'matchlift_migrated_legacy', $did_something ? time() : 1 );
}
