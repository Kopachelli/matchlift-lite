<?php
/**
 * Uninstall handler.
 *
 * Data is preserved by default (so reinstalling keeps your setup). To remove all
 * MatchLift data on uninstall, either define MATCHLIFT_REMOVE_DATA_ON_UNINSTALL
 * as true in wp-config.php, or set 'remove_data' => true in matchlift_settings.
 *
 * @package MatchLift
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$matchlift_settings   = get_option( 'matchlift_settings', array() );
$matchlift_opt_in_cfg = defined( 'MATCHLIFT_REMOVE_DATA_ON_UNINSTALL' ) && MATCHLIFT_REMOVE_DATA_ON_UNINSTALL;
$matchlift_opt_in_db  = is_array( $matchlift_settings ) && ! empty( $matchlift_settings['remove_data'] );

if ( ! $matchlift_opt_in_cfg && ! $matchlift_opt_in_db ) {
	return;
}

delete_option( 'matchlift_settings' );
delete_option( 'matchlift_settings_user_touched' );
delete_option( 'matchlift_migrated_legacy' );

// Remove per-campaign meta (Lite only — Pro cleans up its own meta).
delete_post_meta_by_key( '_matchlift_campaign' );
