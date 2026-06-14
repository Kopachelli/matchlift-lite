<?php
/**
 * Per-campaign (GiveWP form) settings model.
 *
 * In Lite, a campaign stores only its on/off flag — the multiplier is global.
 * MatchLift Pro adds per-campaign multipliers, schedules, currency, sponsors and
 * caps in its own `_matchlift_pro_campaign` meta and overrides via the
 * `matchlift/multiplier`, `matchlift/is_enabled` and related filters.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MatchLift_Campaign
 */
class MatchLift_Campaign {

	const META_KEY = '_matchlift_campaign';

	const DEFAULTS = array(
		'enabled'      => false,
		'last_updated' => null,
	);

	/**
	 * Get a campaign's settings.
	 *
	 * @param int $form_id GiveWP form ID.
	 * @return array
	 */
	public static function get( $form_id ) {
		$settings = get_post_meta( (int) $form_id, self::META_KEY, true );
		if ( empty( $settings ) || ! is_array( $settings ) ) {
			return self::DEFAULTS;
		}
		return wp_parse_args( $settings, self::DEFAULTS );
	}

	/**
	 * Is matching display toggled on for this campaign (raw flag, pre-filter)?
	 *
	 * @param int $form_id GiveWP form ID.
	 * @return bool
	 */
	public static function is_enabled( $form_id ) {
		$settings = self::get( $form_id );
		return ! empty( $settings['enabled'] );
	}

	/**
	 * Set the enabled flag for a campaign (merge-save with read-back).
	 *
	 * @param int  $form_id GiveWP form ID.
	 * @param bool $enabled Enabled.
	 * @return bool
	 */
	public static function set_enabled( $form_id, $enabled ) {
		$form_id  = (int) $form_id;
		$settings = array_merge(
			self::get( $form_id ),
			array(
				'enabled'      => (bool) $enabled,
				'last_updated' => current_time( 'mysql' ),
			)
		);

		$result = update_post_meta( $form_id, self::META_KEY, $settings );
		$ok     = false !== $result;

		if ( ! $ok ) {
			$current = get_post_meta( $form_id, self::META_KEY, true );
			$ok      = is_array( $current ) && $current == $settings; // phpcs:ignore WordPress.PHP.StrictComparisons.LooseComparison
		}

		if ( $ok ) {
			/** @see PRODUCT-ARCHITECTURE.md §4.3 */
			do_action( 'matchlift/campaign/saved', $form_id, $settings );
		}

		return $ok;
	}

	/**
	 * Delete a campaign's settings.
	 *
	 * @param int $form_id GiveWP form ID.
	 * @return bool
	 */
	public static function delete( $form_id ) {
		return delete_post_meta( (int) $form_id, self::META_KEY );
	}

	/**
	 * IDs of all campaigns with matching display toggled on.
	 *
	 * @return int[]
	 */
	public static function get_enabled_ids() {
		global $wpdb;

		$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				self::META_KEY,
				'%' . $wpdb->esc_like( 's:7:"enabled";b:1' ) . '%'
			)
		);

		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	/**
	 * Bulk enable/disable a set of campaigns (Lite bulk capability).
	 *
	 * @param int[] $form_ids Form IDs.
	 * @param bool  $enabled  Enabled.
	 * @return array{success:int,failure:int}
	 */
	public static function bulk_set_enabled( array $form_ids, $enabled ) {
		$success = 0;
		$failure = 0;
		foreach ( $form_ids as $id ) {
			if ( self::set_enabled( (int) $id, $enabled ) ) {
				++$success;
			} else {
				++$failure;
			}
		}
		return array(
			'success' => $success,
			'failure' => $failure,
		);
	}
}
