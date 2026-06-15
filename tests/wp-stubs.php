<?php
/**
 * Minimal, dependency-free in-memory stubs for the WordPress / GiveWP functions
 * and constants required by the MatchLift Lite logic files:
 *
 *   includes/functions.php
 *   includes/class-settings.php
 *   includes/class-campaign.php
 *   includes/api.php
 *
 * These are NOT production code. They exist only so the pure logic above can be
 * exercised by tests/logic-tests.php without a running WordPress install.
 *
 * Backing stores:
 *   $GLOBALS['_ml_options'] : array  -> get_option / update_option / add_option
 *   $GLOBALS['_ml_meta']    : array  -> get/update/delete_post_meta (keyed by post id)
 *   $GLOBALS['_ml_filters'] : array  -> add_filter / apply_filters
 *   $GLOBALS['_ml_actions'] : array  -> add_action / do_action / has_action
 *
 * @package MatchLift\Tests
 */

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------
if ( ! defined( 'ABSPATH' ) ) {
	// The logic files `exit` unless ABSPATH is defined. Point it at the plugin
	// root so the guard passes; the value itself is never dereferenced here.
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

// ---------------------------------------------------------------------------
// Backing stores + reset helper
// ---------------------------------------------------------------------------
$GLOBALS['_ml_options'] = array();
$GLOBALS['_ml_meta']    = array();
$GLOBALS['_ml_filters'] = array();
$GLOBALS['_ml_actions'] = array();

/**
 * Reset all in-memory stores to a clean slate between test cases.
 */
function ml_test_reset() {
	$GLOBALS['_ml_options'] = array();
	$GLOBALS['_ml_meta']    = array();
	$GLOBALS['_ml_filters'] = array();
	$GLOBALS['_ml_actions'] = array();
}

// ---------------------------------------------------------------------------
// Options API
// ---------------------------------------------------------------------------
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $name, $default = false ) {
		return array_key_exists( $name, $GLOBALS['_ml_options'] )
			? $GLOBALS['_ml_options'][ $name ]
			: $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $name, $value ) {
		// Mirror WP: returns false when value is unchanged, true otherwise.
		if ( array_key_exists( $name, $GLOBALS['_ml_options'] )
			&& $GLOBALS['_ml_options'][ $name ] === $value ) {
			return false;
		}
		$GLOBALS['_ml_options'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	function add_option( $name, $value = '' ) {
		if ( array_key_exists( $name, $GLOBALS['_ml_options'] ) ) {
			return false;
		}
		$GLOBALS['_ml_options'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $name ) {
		if ( ! array_key_exists( $name, $GLOBALS['_ml_options'] ) ) {
			return false;
		}
		unset( $GLOBALS['_ml_options'][ $name ] );
		return true;
	}
}

// ---------------------------------------------------------------------------
// Post meta API
// ---------------------------------------------------------------------------
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $key = '', $single = false ) {
		$post_id = (int) $post_id;
		if ( ! isset( $GLOBALS['_ml_meta'][ $post_id ][ $key ] ) ) {
			// WP returns '' for single, array() otherwise, when nothing stored.
			return $single ? '' : array();
		}
		$value = $GLOBALS['_ml_meta'][ $post_id ][ $key ];
		return $single ? $value : array( $value );
	}
}

if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $post_id, $key, $value ) {
		$post_id = (int) $post_id;
		if ( ! isset( $GLOBALS['_ml_meta'][ $post_id ] ) ) {
			$GLOBALS['_ml_meta'][ $post_id ] = array();
		}
		$GLOBALS['_ml_meta'][ $post_id ][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( $post_id, $key ) {
		$post_id = (int) $post_id;
		if ( ! isset( $GLOBALS['_ml_meta'][ $post_id ][ $key ] ) ) {
			return false;
		}
		unset( $GLOBALS['_ml_meta'][ $post_id ][ $key ] );
		return true;
	}
}

// ---------------------------------------------------------------------------
// Hook registry: filters
// ---------------------------------------------------------------------------
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['_ml_filters'][ $hook ][] = array(
			'callback'      => $callback,
			'priority'      => (int) $priority,
			'accepted_args' => (int) $accepted_args,
		);
		// Keep deterministic priority ordering (stable, low -> high).
		usort(
			$GLOBALS['_ml_filters'][ $hook ],
			function ( $a, $b ) {
				return $a['priority'] <=> $b['priority'];
			}
		);
		return true;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value, ...$args ) {
		if ( empty( $GLOBALS['_ml_filters'][ $hook ] ) ) {
			return $value;
		}
		foreach ( $GLOBALS['_ml_filters'][ $hook ] as $entry ) {
			$accepted = $entry['accepted_args'];
			// First arg is always the filtered value; pad/truncate the rest.
			$call_args = array_merge( array( $value ), $args );
			$call_args = array_slice( $call_args, 0, max( 1, $accepted ) );
			$value     = call_user_func_array( $entry['callback'], $call_args );
		}
		return $value;
	}
}

if ( ! function_exists( 'remove_all_filters' ) ) {
	function remove_all_filters( $hook ) {
		unset( $GLOBALS['_ml_filters'][ $hook ] );
		return true;
	}
}

// ---------------------------------------------------------------------------
// Hook registry: actions
// ---------------------------------------------------------------------------
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['_ml_actions'][ $hook ][] = array(
			'callback'      => $callback,
			'priority'      => (int) $priority,
			'accepted_args' => (int) $accepted_args,
		);
		return true;
	}
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( $hook, ...$args ) {
		if ( empty( $GLOBALS['_ml_actions'][ $hook ] ) ) {
			return;
		}
		foreach ( $GLOBALS['_ml_actions'][ $hook ] as $entry ) {
			$call_args = array_slice( $args, 0, $entry['accepted_args'] );
			call_user_func_array( $entry['callback'], $call_args );
		}
	}
}

if ( ! function_exists( 'has_action' ) ) {
	function has_action( $hook, $callback = false ) {
		if ( empty( $GLOBALS['_ml_actions'][ $hook ] ) ) {
			return false;
		}
		if ( false === $callback ) {
			return true;
		}
		foreach ( $GLOBALS['_ml_actions'][ $hook ] as $entry ) {
			if ( $entry['callback'] === $callback ) {
				return $entry['priority'];
			}
		}
		return false;
	}
}

// ---------------------------------------------------------------------------
// Sanitizers / escapers / i18n (passthrough-ish)
// ---------------------------------------------------------------------------
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		$str = (string) $str;
		// Strip tags, collapse whitespace, trim — like WP's behavior, minus the
		// percent-encoding details which the logic under test does not rely on.
		$str = wp_strip_all_tags( $str );
		$str = preg_replace( '/[\r\n\t ]+/', ' ', $str );
		return trim( $str );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $str, $remove_breaks = false ) {
		$str = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $str );
		$str = strip_tags( $str );
		if ( $remove_breaks ) {
			$str = preg_replace( '/[\r\n\t ]+/', ' ', $str );
		}
		return trim( $str );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		if ( is_array( $value ) ) {
			return array_map( 'wp_unslash', $value );
		}
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return (string) $url;
	}
}

if ( ! function_exists( 'wp_kses' ) ) {
	function wp_kses( $string, $allowed_html = array(), $allowed_protocols = array() ) {
		// The logic only passes <strong>; keep it simple and faithful enough.
		return (string) $string;
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $string ) {
		return (string) $string;
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( '_e' ) ) {
	function _e( $text, $domain = 'default' ) {
		echo $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) {
		return esc_html( $text );
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = 'default' ) {
		return esc_attr( $text );
	}
}

if ( ! function_exists( '_n' ) ) {
	function _n( $single, $plural, $number, $domain = 'default' ) {
		return 1 === (int) $number ? $single : $plural;
	}
}

if ( ! function_exists( 'number_format_i18n' ) ) {
	function number_format_i18n( $number, $decimals = 0 ) {
		return number_format( (float) $number, (int) $decimals );
	}
}

// ---------------------------------------------------------------------------
// Numeric / array helpers
// ---------------------------------------------------------------------------
if ( ! function_exists( 'absint' ) ) {
	function absint( $maybeint ) {
		return abs( (int) $maybeint );
	}
}

if ( ! function_exists( 'wp_parse_args' ) ) {
	function wp_parse_args( $args, $defaults = array() ) {
		if ( is_object( $args ) ) {
			$args = get_object_vars( $args );
		} elseif ( ! is_array( $args ) ) {
			$args = array();
		}
		// WP semantics: $args overrides $defaults for matching keys.
		return array_merge( $defaults, $args );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		return json_encode( $data, $options, $depth );
	}
}

// ---------------------------------------------------------------------------
// Misc WP runtime functions touched by the logic files
// ---------------------------------------------------------------------------
if ( ! function_exists( 'current_time' ) ) {
	function current_time( $type = 'mysql', $gmt = 0 ) {
		if ( 'timestamp' === $type || 'U' === $type ) {
			return time();
		}
		return gmdate( 'Y-m-d H:i:s' );
	}
}

if ( ! function_exists( 'wp_verify_nonce' ) ) {
	function wp_verify_nonce( $nonce, $action = -1 ) {
		// Treat any non-empty nonce as valid for tests.
		return '' === (string) $nonce ? false : 1;
	}
}

if ( ! function_exists( 'wp_send_json' ) ) {
	function wp_send_json( $response, $status_code = null ) {
		// Capture instead of echoing + dying so tests can inspect it.
		$GLOBALS['_ml_last_json'] = $response;
		throw new RuntimeException( 'wp_send_json:' . wp_json_encode( $response ) );
	}
}

if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		// No posts in the in-memory store by default.
		return isset( $GLOBALS['_ml_posts'] ) ? $GLOBALS['_ml_posts'] : array();
	}
}

if ( ! function_exists( 'flush_rewrite_rules' ) ) {
	function flush_rewrite_rules( $hard = true ) {
		return null;
	}
}

if ( ! function_exists( 'error_log' ) ) {
	// error_log is a PHP builtin; never redefined. Listed here only for clarity.
	// (Intentionally no body.)
}
