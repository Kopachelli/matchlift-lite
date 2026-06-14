<?php
/**
 * MatchLift extension API.
 *
 * These resolver functions are the *only* place the renderer reads "what
 * multiplier / currency / enabled state applies to this form". Each wraps a
 * documented filter so add-ons (MatchLift Pro, or any developer) can override
 * behavior without forking core. The filter names are a frozen public contract;
 * see PRODUCT-ARCHITECTURE.md §4.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve whether matching display is active for a form right now.
 *
 * Lite returns the per-campaign on/off flag. Pro layers schedule windows and
 * match caps on top via the `matchlift/is_enabled` filter.
 *
 * @param int   $form_id GiveWP form ID.
 * @param array $context { component, source, ids }.
 * @return bool
 */
function matchlift_resolve_enabled( $form_id, array $context = array() ) {
	$enabled = MatchLift_Campaign::is_enabled( $form_id );

	/**
	 * Filter whether matching display is active for a form.
	 *
	 * @since 1.0.0
	 * @param bool  $enabled Raw per-campaign flag.
	 * @param int   $form_id Form ID.
	 * @param array $context Render context.
	 */
	return (bool) apply_filters( 'matchlift/is_enabled', $enabled, (int) $form_id, $context );
}

/**
 * Resolve the multiplier for a form.
 *
 * Lite returns the single global multiplier. Pro returns the per-campaign value
 * (schedule-aware) via the `matchlift/multiplier` filter.
 *
 * @param int   $form_id GiveWP form ID.
 * @param array $context Render context.
 * @return float
 */
function matchlift_resolve_multiplier( $form_id, array $context = array() ) {
	$multiplier = matchlift_get_multiplier();

	/**
	 * Filter the multiplier applied to a form's displayed amounts.
	 *
	 * @since 1.0.0
	 * @param float $multiplier Global multiplier.
	 * @param int   $form_id    Form ID.
	 * @param array $context    Render context.
	 */
	$multiplier = (float) apply_filters( 'matchlift/multiplier', $multiplier, (int) $form_id, $context );

	return $multiplier > 0 ? $multiplier : 1.0;
}

/**
 * Resolve the currency symbol for a form.
 *
 * @param int $form_id GiveWP form ID.
 * @return string
 */
function matchlift_resolve_currency_symbol( $form_id ) {
	$symbol = matchlift_get_currency_symbol();

	/**
	 * Filter the currency symbol used when re-formatting a form's amounts.
	 *
	 * @since 1.0.0
	 * @param string $symbol  Global symbol.
	 * @param int    $form_id Form ID.
	 */
	return (string) apply_filters( 'matchlift/currency_symbol', $symbol, (int) $form_id );
}

/**
 * Resolve extra data-attributes baked onto the .matchlift-scope wrapper.
 *
 * Lite returns none. Pro adds sponsor / label / cap attributes consumed by its
 * frontend transforms. Keys are dash-cased *without* the `data-ml-` prefix
 * (e.g. `sponsor` becomes `data-ml-sponsor`).
 *
 * @param int   $form_id GiveWP form ID.
 * @param array $context Render context.
 * @return array<string,string>
 */
function matchlift_resolve_scope_attributes( $form_id, array $context = array() ) {
	/**
	 * Filter extra scope wrapper attributes.
	 *
	 * @since 1.0.0
	 * @param array $attrs   Map of unprefixed-key => value.
	 * @param int   $form_id Form ID.
	 * @param array $context Render context.
	 */
	$attrs = apply_filters( 'matchlift/scope_attributes', array(), (int) $form_id, $context );
	return is_array( $attrs ) ? $attrs : array();
}

/**
 * Whether a Pro tier is present (used to gate upgrade UI in Lite).
 *
 * @return bool
 */
function matchlift_is_pro() {
	/**
	 * Filter whether a Pro tier is present.
	 *
	 * @since 1.0.0
	 * @param bool $is_pro Defaults to MATCHLIFT_PRO_VERSION presence.
	 */
	return (bool) apply_filters( 'matchlift/is_pro', matchlift_is_pro_active() );
}
