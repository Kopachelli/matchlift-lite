<?php
/**
 * Pro upsell card (shown in Lite only).
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="matchlift-upsell">
	<div class="matchlift-upsell__body">
		<h2><?php esc_html_e( 'Run smarter matching campaigns with MatchLift Pro', 'matchlift' ); ?></h2>
		<ul class="matchlift-upsell__list">
			<li><?php esc_html_e( 'A different multiplier for every campaign (2×, 3×, custom)', 'matchlift' ); ?></li>
			<li><?php esc_html_e( 'Scheduled match windows — auto on/off by date', 'matchlift' ); ?></li>
			<li><?php esc_html_e( '“Matched by [Sponsor]” badges & labels', 'matchlift' ); ?></li>
			<li><?php esc_html_e( 'Match caps, multi-currency & recurring-gift match display', 'matchlift' ); ?></li>
			<li><?php esc_html_e( 'Match-impact analytics + priority support & auto-updates', 'matchlift' ); ?></li>
		</ul>
		<a class="button button-primary button-hero" href="https://matchlift.dev/pricing/" target="_blank" rel="noopener">
			<?php esc_html_e( 'See Pro plans', 'matchlift' ); ?>
		</a>
		<p class="matchlift-upsell__guarantee"><?php esc_html_e( '14-day money-back guarantee. Nonprofit discount available.', 'matchlift' ); ?></p>
	</div>
</div>
