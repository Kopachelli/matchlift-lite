<?php
/**
 * Global settings model.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MatchLift_Settings
 *
 * Thin wrapper around the `matchlift_settings` option with sanitize + read-back
 * save (update_option() returns false when the value is unchanged, which is not
 * an error).
 */
class MatchLift_Settings {

	const OPTION = 'matchlift_settings';

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get() {
		return matchlift_get_settings();
	}

	/**
	 * Sanitize a partial settings array.
	 *
	 * @param array $data Raw input.
	 * @return array Sanitized values (only keys present in $data).
	 */
	public static function sanitize( array $data ) {
		$clean = array();

		if ( isset( $data['enabled'] ) ) {
			$clean['enabled'] = filter_var( $data['enabled'], FILTER_VALIDATE_BOOLEAN );
		}
		if ( isset( $data['multiplier'] ) ) {
			$clean['multiplier'] = min( 100.0, max( 0.1, (float) $data['multiplier'] ) );
		}
		if ( isset( $data['currency_symbol'] ) ) {
			// Allow up to 8 chars; symbols only, no markup.
			$clean['currency_symbol'] = sanitize_text_field( wp_unslash( $data['currency_symbol'] ) );
			if ( function_exists( 'mb_substr' ) ) {
				$clean['currency_symbol'] = mb_substr( $clean['currency_symbol'], 0, 8 );
			}
		}
		if ( isset( $data['debug'] ) ) {
			$clean['debug'] = filter_var( $data['debug'], FILTER_VALIDATE_BOOLEAN );
		}

		return $clean;
	}

	/**
	 * Merge-save a partial settings array.
	 *
	 * @param array $data Partial settings.
	 * @return bool True on success (including "unchanged").
	 */
	public static function update( array $data ) {
		$merged            = array_merge( self::get(), self::sanitize( $data ) );
		$merged['version'] = MATCHLIFT_VERSION;

		update_option( self::OPTION, $merged );
		// Flag that a human has configured settings (suppresses legacy auto-migration overwrite).
		update_option( 'matchlift_settings_user_touched', 1 );

		$stored = get_option( self::OPTION );
		$ok     = is_array( $stored ) && $stored == $merged; // phpcs:ignore WordPress.PHP.StrictComparisons.LooseComparison

		if ( $ok ) {
			/** @see PRODUCT-ARCHITECTURE.md §4.3 */
			do_action( 'matchlift/settings/saved', 'global', $merged );
		}

		return $ok;
	}
}
