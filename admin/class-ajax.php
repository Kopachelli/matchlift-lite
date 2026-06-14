<?php
/**
 * Admin AJAX handlers.
 *
 * Every handler verifies the `matchlift_admin` nonce and the `manage_options`
 * capability before doing anything.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MatchLift_Ajax
 */
class MatchLift_Ajax {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_matchlift_toggle_campaign', array( $this, 'toggle_campaign' ) );
		add_action( 'wp_ajax_matchlift_bulk', array( $this, 'bulk' ) );
		add_action( 'wp_ajax_matchlift_get_campaigns', array( $this, 'get_campaigns' ) );
		add_action( 'wp_ajax_matchlift_save_settings', array( $this, 'save_settings' ) );
	}

	/**
	 * Shared guard. Dies with a JSON error if the request is not authorized.
	 */
	private function guard() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! matchlift_verify_ajax_nonce( $nonce, 'matchlift_admin' ) ) {
			matchlift_send_json_response( false, __( 'Security check failed.', 'matchlift' ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			matchlift_send_json_response( false, __( 'You are not allowed to do this.', 'matchlift' ) );
		}
	}

	/**
	 * Toggle a single campaign on/off.
	 */
	public function toggle_campaign() {
		$this->guard();

		$form_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		$enabled = isset( $_POST['enabled'] ) ? filter_var( wp_unslash( $_POST['enabled'] ), FILTER_VALIDATE_BOOLEAN ) : false;

		if ( ! $form_id || 'give_forms' !== get_post_type( $form_id ) ) {
			matchlift_send_json_response( false, __( 'Invalid campaign.', 'matchlift' ) );
		}

		$ok = MatchLift_Campaign::set_enabled( $form_id, $enabled );
		matchlift_send_json_response(
			$ok,
			$ok ? __( 'Saved.', 'matchlift' ) : __( 'Could not save.', 'matchlift' ),
			array(
				'campaign_id' => $form_id,
				'enabled'     => $enabled,
			)
		);
	}

	/**
	 * Bulk enable/disable selected campaigns. (Lite supports enable/disable only;
	 * Pro adds "set multiplier" and other bulk actions.)
	 */
	public function bulk() {
		$this->guard();

		$action = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : '';
		$ids    = isset( $_POST['campaign_ids'] ) && is_array( $_POST['campaign_ids'] )
			? array_map( 'absint', wp_unslash( $_POST['campaign_ids'] ) )
			: array();
		$ids    = array_filter( $ids );

		if ( empty( $ids ) ) {
			matchlift_send_json_response( false, __( 'No campaigns selected.', 'matchlift' ) );
		}

		if ( 'enable' === $action || 'disable' === $action ) {
			$result = MatchLift_Campaign::bulk_set_enabled( $ids, 'enable' === $action );
			matchlift_send_json_response(
				true,
				sprintf(
					/* translators: 1: success count, 2: failure count */
					__( '%1$d updated, %2$d failed.', 'matchlift' ),
					$result['success'],
					$result['failure']
				),
				$result
			);
		}

		/**
		 * Let Pro handle additional bulk actions (e.g. set_multiplier, schedule).
		 *
		 * @since 1.0.0
		 * @param string $action Bulk action slug.
		 * @param int[]  $ids    Selected form IDs.
		 */
		if ( has_action( 'matchlift/admin/bulk_action' ) ) {
			do_action( 'matchlift/admin/bulk_action', $action, $ids );
			return; // The Pro handler is expected to send its own JSON response.
		}

		matchlift_send_json_response( false, __( 'Unknown bulk action. Per-campaign multipliers and scheduling are a Pro feature.', 'matchlift' ) );
	}

	/**
	 * Paginated/searchable campaign list.
	 */
	public function get_campaigns() {
		$this->guard();

		$page     = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
		$per_page = isset( $_POST['per_page'] ) ? min( 100, max( 1, absint( $_POST['per_page'] ) ) ) : 20;
		$search   = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

		$result    = matchlift_get_give_forms_paginated( $page, $per_page, $search );
		$campaigns = array_map(
			function ( $form ) {
				return array(
					'id'       => $form->ID,
					'title'    => $form->post_title,
					'enabled'  => MatchLift_Campaign::is_enabled( $form->ID ),
					'editLink' => get_edit_post_link( $form->ID, 'raw' ),
				);
			},
			$result['forms']
		);

		matchlift_send_json_response(
			true,
			'',
			array(
				'campaigns'  => $campaigns,
				'pagination' => array(
					'total'        => $result['total'],
					'pages'        => $result['pages'],
					'current_page' => $result['current_page'],
				),
			)
		);
	}

	/**
	 * Save global settings.
	 */
	public function save_settings() {
		$this->guard();

		$data = isset( $_POST['settings'] ) && is_array( $_POST['settings'] )
			? wp_unslash( $_POST['settings'] )
			: array();

		if ( isset( $data['multiplier'] ) && (float) $data['multiplier'] < 0.1 ) {
			matchlift_send_json_response( false, __( 'Multiplier must be at least 0.1.', 'matchlift' ) );
		}

		$ok = MatchLift_Settings::update( $data );
		matchlift_send_json_response(
			$ok,
			$ok ? __( 'Settings saved.', 'matchlift' ) : __( 'Could not save settings.', 'matchlift' ),
			array( 'settings' => matchlift_get_settings() )
		);
	}
}
