<?php
/**
 * Dependency-free logic test harness for MatchLift Lite.
 *
 * Runs the plugin's *pure* logic files against minimal in-memory WordPress
 * stubs (tests/wp-stubs.php). It deliberately does NOT load matchlift.php
 * (the bootstrap), admin/ or frontend/ classes — those call add_action /
 * add_shortcode at file scope and need a live WP.
 *
 * Run:  php tests/logic-tests.php
 * Exit: 0 only when every assertion passes.
 *
 * @package MatchLift\Tests
 */

error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

require __DIR__ . '/wp-stubs.php';

// Constants the logic files expect.
if ( ! defined( 'MATCHLIFT_VERSION' ) ) {
	define( 'MATCHLIFT_VERSION', '1.0.0' );
}

// ---------------------------------------------------------------------------
// Require ONLY the pure logic files (order matters: classes depend on
// functions.php helpers; api.php depends on the campaign class + helpers).
// ---------------------------------------------------------------------------
$inc = dirname( __DIR__ ) . '/includes';
require $inc . '/functions.php';
require $inc . '/class-settings.php';
require $inc . '/class-campaign.php';
require $inc . '/api.php';

// ---------------------------------------------------------------------------
// Tiny assertion runner.
// ---------------------------------------------------------------------------
$GLOBALS['_ml_pass'] = 0;
$GLOBALS['_ml_fail'] = 0;

/**
 * Render a value for failure messages.
 *
 * @param mixed $v Value.
 * @return string
 */
function ml_show( $v ) {
	if ( is_bool( $v ) ) {
		return $v ? 'true' : 'false';
	}
	if ( null === $v ) {
		return 'null';
	}
	if ( is_array( $v ) || is_object( $v ) ) {
		return json_encode( $v );
	}
	return (string) $v;
}

/**
 * Strict-equality assertion.
 *
 * @param string $name     Test name.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 */
function ml_assert_same( $name, $expected, $actual ) {
	if ( $expected === $actual ) {
		++$GLOBALS['_ml_pass'];
		echo 'PASS ' . $name . "\n";
	} else {
		++$GLOBALS['_ml_fail'];
		echo 'FAIL ' . $name . ' expected ' . ml_show( $expected ) . ' got ' . ml_show( $actual ) . "\n";
	}
}

/**
 * Float assertion with epsilon tolerance.
 *
 * @param string $name     Test name.
 * @param float  $expected Expected value.
 * @param float  $actual   Actual value.
 */
function ml_assert_float( $name, $expected, $actual ) {
	if ( is_numeric( $actual ) && abs( (float) $expected - (float) $actual ) < 1e-9 ) {
		++$GLOBALS['_ml_pass'];
		echo 'PASS ' . $name . "\n";
	} else {
		++$GLOBALS['_ml_fail'];
		echo 'FAIL ' . $name . ' expected ' . ml_show( $expected ) . ' got ' . ml_show( $actual ) . "\n";
	}
}

// ===========================================================================
// TESTS
// ===========================================================================

// --- matchlift_get_multiplier default is 2 (no option stored) --------------
ml_test_reset();
ml_assert_float( 'matchlift_get_multiplier default 2', 2.0, matchlift_get_multiplier() );

// --- default settings: enabled true, multiplier 2 --------------------------
ml_test_reset();
$defaults = matchlift_default_settings();
ml_assert_same( 'matchlift_default_settings enabled true', true, $defaults['enabled'] );
ml_assert_float( 'matchlift_default_settings multiplier 2', 2.0, $defaults['multiplier'] );

// --- get_multiplier reads a stored option ----------------------------------
ml_test_reset();
update_option( 'matchlift_settings', array( 'multiplier' => 3.5 ) );
ml_assert_float( 'matchlift_get_multiplier reads stored option', 3.5, matchlift_get_multiplier() );

// --- get_multiplier falls back to 2 when stored value <= 0 -----------------
ml_test_reset();
update_option( 'matchlift_settings', array( 'multiplier' => 0 ) );
ml_assert_float( 'matchlift_get_multiplier falls back when <= 0', 2.0, matchlift_get_multiplier() );

// --- MatchLift_Settings::sanitize clamps multiplier to [0.1, 100] -----------
ml_test_reset();
$clamped_hi = MatchLift_Settings::sanitize( array( 'multiplier' => 9999 ) );
ml_assert_float( 'sanitize clamps multiplier high to 100', 100.0, $clamped_hi['multiplier'] );

$clamped_lo = MatchLift_Settings::sanitize( array( 'multiplier' => 0.0001 ) );
ml_assert_float( 'sanitize clamps multiplier low to 0.1', 0.1, $clamped_lo['multiplier'] );

$clamped_neg = MatchLift_Settings::sanitize( array( 'multiplier' => -50 ) );
ml_assert_float( 'sanitize clamps negative multiplier to 0.1', 0.1, $clamped_neg['multiplier'] );

$clamped_ok = MatchLift_Settings::sanitize( array( 'multiplier' => 2.5 ) );
ml_assert_float( 'sanitize leaves in-range multiplier untouched', 2.5, $clamped_ok['multiplier'] );

// --- MatchLift_Settings::sanitize trims currency symbol to 8 chars ----------
ml_test_reset();
$cur = MatchLift_Settings::sanitize( array( 'currency_symbol' => 'ABCDEFGHIJKL' ) );
ml_assert_same( 'sanitize trims currency to 8 chars', 'ABCDEFGH', $cur['currency_symbol'] );
ml_assert_same( 'sanitize trimmed currency length is 8', 8, mb_strlen( $cur['currency_symbol'] ) );

$cur_short = MatchLift_Settings::sanitize( array( 'currency_symbol' => 'R' ) );
ml_assert_same( 'sanitize leaves short currency symbol untouched', 'R', $cur_short['currency_symbol'] );

// --- sanitize coerces booleans ---------------------------------------------
ml_test_reset();
$bools = MatchLift_Settings::sanitize( array( 'enabled' => '1', 'debug' => '0' ) );
ml_assert_same( 'sanitize enabled "1" -> true', true, $bools['enabled'] );
ml_assert_same( 'sanitize debug "0" -> false', false, $bools['debug'] );

// --- sanitize only returns keys present in input ---------------------------
ml_test_reset();
$partial = MatchLift_Settings::sanitize( array( 'multiplier' => 2 ) );
ml_assert_same( 'sanitize returns only present keys', array( 'multiplier' ), array_keys( $partial ) );

// --- MatchLift_Campaign default: enabled = false ---------------------------
ml_test_reset();
$camp_defaults = MatchLift_Campaign::get( 123 );
ml_assert_same( 'MatchLift_Campaign default enabled false', false, $camp_defaults['enabled'] );
ml_assert_same( 'MatchLift_Campaign default is_enabled false', false, MatchLift_Campaign::is_enabled( 123 ) );

// --- MatchLift_Campaign reads stored meta ----------------------------------
ml_test_reset();
update_post_meta( 55, '_matchlift_campaign', array( 'enabled' => true ) );
ml_assert_same( 'MatchLift_Campaign reads enabled meta', true, MatchLift_Campaign::is_enabled( 55 ) );

// --- MatchLift_Campaign::set_enabled round-trips ---------------------------
ml_test_reset();
$set_ok = MatchLift_Campaign::set_enabled( 77, true );
ml_assert_same( 'MatchLift_Campaign::set_enabled returns true', true, $set_ok );
ml_assert_same( 'MatchLift_Campaign::set_enabled persists', true, MatchLift_Campaign::is_enabled( 77 ) );

// --- matchlift_resolve_multiplier returns global when no filter ------------
ml_test_reset();
update_option( 'matchlift_settings', array( 'multiplier' => 2.0 ) );
ml_assert_float( 'resolve_multiplier returns global (no filter)', 2.0, matchlift_resolve_multiplier( 10 ) );

// --- an overriding add_filter on matchlift/multiplier changes it -----------
ml_test_reset();
update_option( 'matchlift_settings', array( 'multiplier' => 2.0 ) );
add_filter(
	'matchlift/multiplier',
	function ( $multiplier, $form_id, $context ) {
		return 5.0;
	},
	10,
	3
);
ml_assert_float( 'resolve_multiplier honors matchlift/multiplier filter', 5.0, matchlift_resolve_multiplier( 10 ) );

// --- filter receives the correct form_id -----------------------------------
ml_test_reset();
update_option( 'matchlift_settings', array( 'multiplier' => 2.0 ) );
$seen_form_id = null;
add_filter(
	'matchlift/multiplier',
	function ( $multiplier, $form_id, $context ) use ( &$seen_form_id ) {
		$seen_form_id = $form_id;
		return $multiplier;
	},
	10,
	3
);
matchlift_resolve_multiplier( 4242 );
ml_assert_same( 'matchlift/multiplier filter receives form_id', 4242, $seen_form_id );

// --- resolve_multiplier floor: a filter returning <= 0 falls back to 1 -----
ml_test_reset();
update_option( 'matchlift_settings', array( 'multiplier' => 2.0 ) );
add_filter(
	'matchlift/multiplier',
	function ( $multiplier, $form_id, $context ) {
		return 0;
	},
	10,
	3
);
ml_assert_float( 'resolve_multiplier floors filtered <= 0 to 1', 1.0, matchlift_resolve_multiplier( 10 ) );

// --- matchlift_resolve_enabled honors matchlift/is_enabled filter ----------
// Campaign is OFF by default; filter forces it ON.
ml_test_reset();
ml_assert_same( 'resolve_enabled default false (no filter)', false, matchlift_resolve_enabled( 9 ) );

ml_test_reset();
add_filter(
	'matchlift/is_enabled',
	function ( $enabled, $form_id, $context ) {
		return true;
	},
	10,
	3
);
ml_assert_same( 'resolve_enabled honors matchlift/is_enabled filter (off->on)', true, matchlift_resolve_enabled( 9 ) );

// Campaign is ON; filter forces it OFF.
ml_test_reset();
update_post_meta( 9, '_matchlift_campaign', array( 'enabled' => true ) );
add_filter(
	'matchlift/is_enabled',
	function ( $enabled, $form_id, $context ) {
		return false;
	},
	10,
	3
);
ml_assert_same( 'resolve_enabled honors filter (on->off)', false, matchlift_resolve_enabled( 9 ) );

// --- matchlift_is_pro honors matchlift/is_pro filter -----------------------
ml_test_reset();
ml_assert_same( 'matchlift_is_pro default false', false, matchlift_is_pro() );

ml_test_reset();
add_filter(
	'matchlift/is_pro',
	function ( $is_pro ) {
		return true;
	},
	10,
	1
);
ml_assert_same( 'matchlift_is_pro honors filter', true, matchlift_is_pro() );

// --- legacy-migration mapping: dddp_global_settings -> matchlift_settings ---
ml_test_reset();
update_option(
	'dddp_global_settings',
	array(
		'plugin_enabled'     => false,
		'default_multiplier' => 4,
		'currency_symbol'    => 'R',
		'debug_mode'         => true,
	)
);
matchlift_maybe_migrate_legacy();
$migrated = get_option( 'matchlift_settings' );

ml_assert_same( 'legacy migration maps plugin_enabled -> enabled', false, $migrated['enabled'] );
ml_assert_float( 'legacy migration maps default_multiplier -> multiplier', 4.0, $migrated['multiplier'] );
ml_assert_same( 'legacy migration maps currency_symbol', 'R', $migrated['currency_symbol'] );
ml_assert_same( 'legacy migration maps debug_mode -> debug', true, $migrated['debug'] );
ml_assert_same( 'legacy migration stamps version', MATCHLIFT_VERSION, $migrated['version'] );

// --- migration sets the migrated flag and is idempotent --------------------
ml_assert_same(
	'legacy migration sets matchlift_migrated_legacy',
	true,
	(bool) get_option( 'matchlift_migrated_legacy' )
);

// Second run must NOT re-migrate (flag already set): change legacy, re-run,
// settings should stay as first migration.
update_option(
	'dddp_global_settings',
	array(
		'plugin_enabled'     => true,
		'default_multiplier' => 9,
		'currency_symbol'    => '$',
		'debug_mode'         => false,
	)
);
matchlift_maybe_migrate_legacy();
$after = get_option( 'matchlift_settings' );
ml_assert_float( 'legacy migration is idempotent (multiplier unchanged)', 4.0, $after['multiplier'] );

// --- migration respects the "user touched" guard --------------------------
// If a human has saved settings, legacy global mapping must be skipped.
ml_test_reset();
update_option( 'matchlift_settings_user_touched', 1 );
update_option(
	'dddp_global_settings',
	array(
		'plugin_enabled'     => false,
		'default_multiplier' => 7,
		'currency_symbol'    => '€',
		'debug_mode'         => true,
	)
);
matchlift_maybe_migrate_legacy();
$touched = get_option( 'matchlift_settings', array() );
// No mapping happened -> 'multiplier' from legacy (7) must NOT be present.
$multiplier_after_guard = is_array( $touched ) && isset( $touched['multiplier'] )
	? (float) $touched['multiplier']
	: matchlift_get_multiplier();
ml_assert_float( 'legacy migration skipped when user_touched set', 2.0, $multiplier_after_guard );

// ===========================================================================
// SUMMARY
// ===========================================================================
$passed = $GLOBALS['_ml_pass'];
$failed = $GLOBALS['_ml_fail'];

echo "\nRESULT: {$passed} passed, {$failed} failed\n";

exit( 0 === $failed ? 0 : 1 );
