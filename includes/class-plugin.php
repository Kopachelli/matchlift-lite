<?php
/**
 * Main plugin orchestrator.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MatchLift_Plugin
 *
 * Loads dependencies and wires up the admin + frontend. Kept deliberately thin;
 * the real work lives in the settings model, the renderer, and the extension API.
 */
final class MatchLift_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var MatchLift_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return MatchLift_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load();
		$this->boot();
	}

	/**
	 * Require dependencies.
	 */
	private function load() {
		require_once MATCHLIFT_DIR . 'includes/class-settings.php';
		require_once MATCHLIFT_DIR . 'includes/class-campaign.php';
		require_once MATCHLIFT_DIR . 'includes/api.php';
		require_once MATCHLIFT_DIR . 'frontend/class-renderer.php';

		if ( is_admin() ) {
			require_once MATCHLIFT_DIR . 'admin/class-admin.php';
			require_once MATCHLIFT_DIR . 'admin/class-ajax.php';
		}
	}

	/**
	 * Instantiate the moving parts.
	 */
	private function boot() {
		new MatchLift_Renderer();

		if ( is_admin() ) {
			new MatchLift_Admin();
			new MatchLift_Ajax();
		}

		/**
		 * Fires once MatchLift has booted. Add-ons (e.g. MatchLift Pro) should
		 * hook here, or earlier on `plugins_loaded` after checking MATCHLIFT_VERSION.
		 *
		 * @since 1.0.0
		 * @param MatchLift_Plugin $plugin The plugin instance.
		 */
		do_action( 'matchlift/loaded', $this );
	}
}
