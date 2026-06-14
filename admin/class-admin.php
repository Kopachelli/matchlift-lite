<?php
/**
 * Admin UI: menu, assets, page rendering, and the Pro extension points.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MatchLift_Admin
 */
class MatchLift_Admin {

	/**
	 * Hook suffix of our settings page.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . MATCHLIFT_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Register the submenu under GiveWP's Donations menu.
	 */
	public function add_menu() {
		$this->hook_suffix = add_submenu_page(
			'edit.php?post_type=give_forms',
			__( 'MatchLift — Match Display', 'matchlift' ),
			__( 'MatchLift', 'matchlift' ),
			'manage_options',
			MATCHLIFT_MENU_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS/JS only on our page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'matchlift-admin', MATCHLIFT_URL . 'assets/css/admin.css', array(), MATCHLIFT_VERSION );
		wp_enqueue_script( 'matchlift-admin', MATCHLIFT_URL . 'assets/js/admin.js', array( 'jquery' ), MATCHLIFT_VERSION, true );

		wp_localize_script(
			'matchlift-admin',
			'MatchLiftAdmin',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'matchlift_admin' ),
				'isPro'      => matchlift_is_pro(),
				'upgradeUrl' => 'https://matchlift.dev/pricing/',
				'strings'    => array(
					'saved'      => __( 'Saved.', 'matchlift' ),
					'error'      => __( 'Something went wrong. Please try again.', 'matchlift' ),
					'loading'    => __( 'Loading…', 'matchlift' ),
					'bulkSelect' => __( 'Choose a bulk action and select at least one campaign.', 'matchlift' ),
					'noForms'    => __( 'No GiveWP forms found.', 'matchlift' ),
				),
			)
		);

		/**
		 * Fires when MatchLift admin assets are enqueued, so Pro can enqueue its own.
		 *
		 * @since 1.0.0
		 * @param string $hook Page hook.
		 */
		do_action( 'matchlift/admin/enqueue_assets', $hook );
	}

	/**
	 * Add a quick "Settings" (and "Upgrade") link on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'edit.php?post_type=give_forms&page=' . MATCHLIFT_MENU_SLUG ) ),
			esc_html__( 'Settings', 'matchlift' )
		);
		array_unshift( $links, $settings );

		if ( ! matchlift_is_pro() ) {
			$links[] = sprintf(
				'<a href="%s" style="color:#1a7f5a;font-weight:600" target="_blank" rel="noopener">%s</a>',
				esc_url( 'https://matchlift.dev/pricing/' ),
				esc_html__( 'Go Pro', 'matchlift' )
			);
		}
		return $links;
	}

	/**
	 * The available admin tabs (Pro adds Analytics, Sponsors, etc.).
	 *
	 * @return array<string,string> slug => label.
	 */
	private function tabs() {
		$tabs = array(
			'campaigns' => __( 'Campaigns', 'matchlift' ),
			'settings'  => __( 'Global Settings', 'matchlift' ),
		);
		/**
		 * Filter the admin tabs.
		 *
		 * @since 1.0.0
		 * @param array $tabs slug => label.
		 */
		return apply_filters( 'matchlift/admin/tabs', $tabs );
	}

	/**
	 * Render the settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! matchlift_is_givewp_active() ) {
			echo wp_kses_post( matchlift_givewp_not_active_notice() );
			return;
		}

		$settings  = matchlift_get_settings();
		$tabs      = $this->tabs();
		$active     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'campaigns'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $tabs[ $active ] ) ) {
			$active = 'campaigns';
		}
		$campaigns = matchlift_get_give_forms_paginated( 1, 20 );
		$is_pro    = matchlift_is_pro();

		include MATCHLIFT_DIR . 'admin/templates/admin-page.php';
	}

	/**
	 * Render one campaign row's per-campaign controls cell.
	 *
	 * In Lite this is the global multiplier (read-only) plus a Pro hint. Pro
	 * replaces it with editable per-campaign multiplier + schedule controls.
	 *
	 * @param int   $form_id  Form ID.
	 * @param array $settings Campaign settings.
	 */
	public static function render_campaign_controls( $form_id, $settings ) {
		/**
		 * Let Pro own this cell. If anything hooks in, Lite renders nothing here.
		 *
		 * @since 1.0.0
		 * @param int   $form_id  Form ID.
		 * @param array $settings Campaign settings.
		 */
		if ( has_action( 'matchlift/admin/campaign_row_controls' ) ) {
			do_action( 'matchlift/admin/campaign_row_controls', $form_id, $settings );
			return;
		}

		$global = matchlift_get_multiplier();
		printf(
			'<span class="matchlift-mult-readonly" title="%s">%s&times;</span> <a class="matchlift-pro-hint" href="%s" target="_blank" rel="noopener">%s</a>',
			esc_attr__( 'Lite applies one global multiplier to every enabled campaign. Upgrade to set a different multiplier per campaign.', 'matchlift' ),
			esc_html( rtrim( rtrim( number_format( (float) $global, 2, '.', '' ), '0' ), '.' ) ),
			esc_url( 'https://matchlift.dev/pricing/' ),
			esc_html__( 'Per-campaign → Pro', 'matchlift' )
		);
	}
}
