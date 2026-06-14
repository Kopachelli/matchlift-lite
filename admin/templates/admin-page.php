<?php
/**
 * Admin page template.
 *
 * @package MatchLift
 *
 * @var array  $settings  Global settings.
 * @var array  $tabs      slug => label.
 * @var string $active    Active tab slug.
 * @var array  $campaigns Paginated campaigns { forms, total, pages, current_page }.
 * @var bool   $is_pro    Whether a Pro tier is active.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$base_url = admin_url( 'edit.php?post_type=give_forms&page=' . MATCHLIFT_MENU_SLUG );
?>
<div class="wrap matchlift-wrap">

	<div class="matchlift-header">
		<div>
			<h1 class="matchlift-title">
				<span class="matchlift-logo" aria-hidden="true">▲</span>
				<?php esc_html_e( 'MatchLift', 'matchlift' ); ?>
				<span class="matchlift-edition"><?php echo $is_pro ? esc_html__( 'Pro', 'matchlift' ) : esc_html__( 'Lite', 'matchlift' ); ?></span>
			</h1>
			<p class="matchlift-tagline"><?php esc_html_e( 'Show donors the full impact of every match.', 'matchlift' ); ?></p>
		</div>
		<?php if ( ! $is_pro ) : ?>
			<a class="button button-primary matchlift-cta" href="https://matchlift.dev/pricing/" target="_blank" rel="noopener">
				<?php esc_html_e( 'Upgrade to Pro', 'matchlift' ); ?>
			</a>
		<?php endif; ?>
	</div>

	<h2 class="nav-tab-wrapper matchlift-tabs">
		<?php foreach ( $tabs as $slug => $label ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'tab', $slug, $base_url ) ); ?>"
				class="nav-tab <?php echo $active === $slug ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</h2>

	<div class="matchlift-notice" id="matchlift-notice" role="status" aria-live="polite"></div>

	<?php if ( 'campaigns' === $active ) : ?>

		<div class="matchlift-panel">
			<div class="matchlift-toolbar">
				<div class="matchlift-bulk">
					<label class="screen-reader-text" for="matchlift-bulk-action"><?php esc_html_e( 'Bulk action', 'matchlift' ); ?></label>
					<select id="matchlift-bulk-action">
						<option value="-1"><?php esc_html_e( 'Bulk actions', 'matchlift' ); ?></option>
						<option value="enable"><?php esc_html_e( 'Enable match display', 'matchlift' ); ?></option>
						<option value="disable"><?php esc_html_e( 'Disable match display', 'matchlift' ); ?></option>
					</select>
					<button type="button" class="button" id="matchlift-bulk-apply"><?php esc_html_e( 'Apply', 'matchlift' ); ?></button>
				</div>
				<div class="matchlift-search">
					<label class="screen-reader-text" for="matchlift-search"><?php esc_html_e( 'Search campaigns', 'matchlift' ); ?></label>
					<input type="search" id="matchlift-search" placeholder="<?php esc_attr_e( 'Search campaigns…', 'matchlift' ); ?>">
				</div>
			</div>

			<table class="widefat striped matchlift-table">
				<thead>
					<tr>
						<td class="check-column"><input type="checkbox" id="matchlift-check-all" aria-label="<?php esc_attr_e( 'Select all', 'matchlift' ); ?>"></td>
						<th><?php esc_html_e( 'Campaign', 'matchlift' ); ?></th>
						<th class="matchlift-col-status"><?php esc_html_e( 'Match display', 'matchlift' ); ?></th>
						<th class="matchlift-col-mult"><?php esc_html_e( 'Multiplier', 'matchlift' ); ?></th>
					</tr>
				</thead>
				<tbody id="matchlift-rows">
					<?php if ( empty( $campaigns['forms'] ) ) : ?>
						<tr><td colspan="4" class="matchlift-empty"><?php esc_html_e( 'No GiveWP forms found. Create a donation form to get started.', 'matchlift' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $campaigns['forms'] as $form ) : ?>
							<?php $c_enabled = MatchLift_Campaign::is_enabled( $form->ID ); ?>
							<tr data-campaign-id="<?php echo esc_attr( $form->ID ); ?>">
								<th scope="row" class="check-column">
									<input type="checkbox" class="matchlift-row-check" value="<?php echo esc_attr( $form->ID ); ?>" aria-label="<?php echo esc_attr( $form->post_title ); ?>">
								</th>
								<td class="matchlift-col-title">
									<a href="<?php echo esc_url( get_edit_post_link( $form->ID ) ); ?>"><strong><?php echo esc_html( $form->post_title ? $form->post_title : __( '(no title)', 'matchlift' ) ); ?></strong></a>
									<div class="row-actions"><span class="matchlift-id">#<?php echo esc_html( $form->ID ); ?></span></div>
								</td>
								<td class="matchlift-col-status">
									<label class="matchlift-switch">
										<input type="checkbox" class="matchlift-toggle" data-campaign-id="<?php echo esc_attr( $form->ID ); ?>" <?php checked( $c_enabled ); ?>>
										<span class="matchlift-slider"></span>
									</label>
								</td>
								<td class="matchlift-col-mult">
									<?php MatchLift_Admin::render_campaign_controls( $form->ID, MatchLift_Campaign::get( $form->ID ) ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<div class="matchlift-pagination" id="matchlift-pagination" data-pages="<?php echo esc_attr( $campaigns['pages'] ); ?>" data-current="1"></div>
		</div>

		<?php if ( ! $is_pro ) : ?>
			<?php require MATCHLIFT_DIR . 'admin/templates/upsell.php'; ?>
		<?php endif; ?>

	<?php elseif ( 'settings' === $active ) : ?>

		<div class="matchlift-panel matchlift-settings">
			<form id="matchlift-settings-form" onsubmit="return false;">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable MatchLift', 'matchlift' ); ?></th>
						<td>
							<label><input type="checkbox" name="enabled" <?php checked( ! empty( $settings['enabled'] ) ); ?>> <?php esc_html_e( 'Display matched totals on the front end', 'matchlift' ); ?></label>
							<p class="description"><?php esc_html_e( 'Master switch. When off, GiveWP displays its normal amounts everywhere.', 'matchlift' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="matchlift-multiplier"><?php esc_html_e( 'Global multiplier', 'matchlift' ); ?></label></th>
						<td>
							<input type="number" id="matchlift-multiplier" name="multiplier" min="0.1" max="100" step="0.1" value="<?php echo esc_attr( $settings['multiplier'] ); ?>" class="small-text">
							<span>&times;</span>
							<p class="description">
								<?php esc_html_e( 'Applied to every enabled campaign (e.g. 2 = double, 3 = triple).', 'matchlift' ); ?>
								<?php if ( ! $is_pro ) : ?>
									<a href="https://matchlift.dev/pricing/" target="_blank" rel="noopener"><?php esc_html_e( 'Need a different multiplier per campaign? Go Pro.', 'matchlift' ); ?></a>
								<?php endif; ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="matchlift-currency"><?php esc_html_e( 'Currency symbol', 'matchlift' ); ?></label></th>
						<td>
							<input type="text" id="matchlift-currency" name="currency_symbol" maxlength="8" value="<?php echo esc_attr( $settings['currency_symbol'] ); ?>" class="small-text" placeholder="<?php echo esc_attr( function_exists( 'give_currency_symbol' ) ? give_currency_symbol() : '$' ); ?>">
							<p class="description"><?php esc_html_e( 'Leave blank to use the symbol from your GiveWP currency settings.', 'matchlift' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Debug mode', 'matchlift' ); ?></th>
						<td>
							<label><input type="checkbox" name="debug" <?php checked( ! empty( $settings['debug'] ) ); ?>> <?php esc_html_e( 'Log to the browser console and PHP error log', 'matchlift' ); ?></label>
						</td>
					</tr>
					<?php
					/**
					 * Inject extra global settings rows (Pro: license, defaults, etc.).
					 *
					 * @since 1.0.0
					 * @param array $settings Current settings.
					 */
					do_action( 'matchlift/admin/after_global_fields', $settings );
					?>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary" id="matchlift-save-settings"><?php esc_html_e( 'Save changes', 'matchlift' ); ?></button>
				</p>
			</form>
		</div>

	<?php else : ?>
		<?php
		/**
		 * Render a Pro-registered tab body.
		 *
		 * @since 1.0.0
		 * @param array $settings Current settings.
		 */
		do_action( 'matchlift/admin/render_tab_' . $active, $settings );
		?>
	<?php endif; ?>

</div>
