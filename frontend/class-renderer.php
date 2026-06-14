<?php
/**
 * Frontend renderer.
 *
 * Wraps GiveWP display components (Multi-Form Goals progress bar, donor wall,
 * goal shortcode) in a `.matchlift-scope` element carrying the resolved
 * multiplier + currency, so the frontend script can visually multiply the
 * displayed amounts. Display only: the donation form's own amount buttons and
 * payment fields are never touched.
 *
 * @package MatchLift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MatchLift_Renderer
 */
class MatchLift_Renderer {

	/**
	 * Whether at least one scope wrapper was emitted on this page.
	 *
	 * @var bool
	 */
	private $needs_script = false;

	/**
	 * Constructor: hook the render paths + script enqueue.
	 */
	public function __construct() {
		// Shortcodes (also catches Elementor widgets that call do_shortcode()).
		add_filter( 'do_shortcode_tag', array( $this, 'filter_shortcode' ), 10, 3 );

		// Gutenberg blocks.
		add_filter( 'render_block_give/progress-bar', array( $this, 'filter_progress_bar_block' ), 10, 2 );
		add_filter( 'render_block_give/donor-wall', array( $this, 'filter_donor_wall_block' ), 10, 2 );

		// The DW4Elementor "Give Multi Form Goal" widget calls the shortcode's
		// renderCallback() directly, bypassing do_shortcode(), so it needs its own hook.
		add_filter( 'elementor/widget/render_content', array( $this, 'filter_elementor_widget' ), 10, 2 );

		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_script' ) );
		add_action( 'wp_footer', array( $this, 'maybe_enqueue_script' ), 5 );
	}

	/**
	 * Filter GiveWP shortcode output.
	 *
	 * @param string       $output Shortcode HTML.
	 * @param string       $tag    Shortcode tag.
	 * @param array|string $attr   Attributes ('' when none).
	 * @return string
	 */
	public function filter_shortcode( $output, $tag, $attr ) {
		$handled = array( 'give_multi_form_goal', 'give_donor_wall', 'give_goal' );
		if ( ! in_array( $tag, $handled, true ) ) {
			return $output;
		}

		$attr = is_array( $attr ) ? $attr : array();

		switch ( $tag ) {
			case 'give_multi_form_goal':
				$ids = $this->parse_id_list( isset( $attr['ids'] ) ? $attr['ids'] : '' );
				return $this->maybe_wrap( $output, $ids, $attr, '', true, 'progress-bar', 'shortcode' );

			case 'give_donor_wall':
				$ids      = $this->parse_id_list( isset( $attr['form_id'] ) ? $attr['form_id'] : '' );
				$tax_attr = array(
					'tags'       => isset( $attr['tags'] ) ? $attr['tags'] : '',
					'categories' => isset( $attr['cats'] ) ? $attr['cats'] : '',
				);
				return $this->maybe_wrap( $output, $ids, $tax_attr, 'slug', true, 'donor-wall', 'shortcode' );

			case 'give_goal':
			default:
				$ids = $this->parse_id_list( isset( $attr['id'] ) ? $attr['id'] : '' );
				return $this->maybe_wrap( $output, $ids, array(), '', false, 'goal', 'shortcode' );
		}
	}

	/**
	 * Filter the give/progress-bar block.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public function filter_progress_bar_block( $content, $block ) {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$ids   = array_filter( array_map( 'absint', (array) ( isset( $attrs['ids'] ) ? $attrs['ids'] : array() ) ) );
		return $this->maybe_wrap( $content, $ids, $attrs, '', true, 'progress-bar', 'block' );
	}

	/**
	 * Filter the give/donor-wall block. Form IDs live in `formID`; the `ids`
	 * attribute holds donor IDs and must not be used here.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public function filter_donor_wall_block( $content, $block ) {
		$attrs    = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$ids      = array_filter( array_map( 'absint', (array) ( isset( $attrs['formID'] ) ? $attrs['formID'] : array() ) ) );
		$tax_attr = array(
			'tags'       => isset( $attrs['tags'] ) ? $attrs['tags'] : '',
			'categories' => isset( $attrs['categories'] ) ? $attrs['categories'] : '',
		);
		return $this->maybe_wrap( $content, $ids, $tax_attr, 'slug', true, 'donor-wall', 'block' );
	}

	/**
	 * Filter the DW4Elementor "Give Multi Form Goal" widget output.
	 *
	 * @param string $content Widget HTML.
	 * @param object $widget  Elementor widget instance.
	 * @return string
	 */
	public function filter_elementor_widget( $content, $widget ) {
		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) ) {
			return $content;
		}
		if ( 'Give Multi Form Goal' !== $widget->get_name() ) {
			return $content;
		}
		// Never rewrite inside the Elementor editor.
		if ( class_exists( '\Elementor\Plugin' )
			&& \Elementor\Plugin::$instance->editor
			&& \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return $content;
		}

		$settings = $widget->get_settings_for_display();
		$ids      = $this->parse_id_list( isset( $settings['ids'] ) ? (string) $settings['ids'] : '' );
		$attr     = array(
			'tags'       => isset( $settings['tags'] ) ? $settings['tags'] : '',
			'categories' => isset( $settings['categories'] ) ? $settings['categories'] : '',
		);
		return $this->maybe_wrap( $content, $ids, $attr, '', true, 'progress-bar', 'elementor' );
	}

	/**
	 * Wrap component output in a multiplier scope when an enabled campaign applies.
	 *
	 * @param string $output    Component HTML.
	 * @param array  $ids       Candidate form IDs.
	 * @param array  $attr      Original attributes (tags/categories fallback).
	 * @param string $tax_field Taxonomy term field ('' = term_id, 'slug').
	 * @param bool   $all_forms Whether "no ids + no taxonomy" means all forms.
	 * @param string $component Component name for $context.
	 * @param string $source    Render source for $context.
	 * @return string
	 */
	private function maybe_wrap( $output, array $ids, array $attr, $tax_field = '', $all_forms = false, $component = '', $source = '' ) {
		if ( ! is_string( $output ) || '' === $output || is_admin() ) {
			return $output;
		}
		if ( ! matchlift_is_enabled() ) {
			return $output;
		}
		// Guard against double-wrapping.
		if ( false !== strpos( $output, 'matchlift-scope' ) ) {
			return $output;
		}

		$context = array(
			'component' => $component,
			'source'    => $source,
			'ids'       => $ids,
		);

		$tags       = $this->parse_term_list( isset( $attr['tags'] ) ? $attr['tags'] : '' );
		$categories = $this->parse_term_list( isset( $attr['categories'] ) ? $attr['categories'] : '' );

		if ( ! empty( $ids ) ) {
			$form_id = $this->resolve_enabled_form_id( $ids, $context );
		} elseif ( ! empty( $tags ) || ! empty( $categories ) ) {
			$form_id = $this->resolve_from_taxonomy( $tags, $categories, $tax_field, $context );
		} elseif ( $all_forms ) {
			$form_id = $this->resolve_any_enabled_form_id( $context );
		} else {
			$form_id = null;
		}

		if ( ! $form_id ) {
			return $output;
		}

		$multiplier = matchlift_resolve_multiplier( $form_id, $context );
		$currency   = matchlift_resolve_currency_symbol( $form_id );
		$extra      = matchlift_resolve_scope_attributes( $form_id, $context );

		matchlift_debug_log(
			'Wrapping component in multiplier scope',
			array(
				'form_id'    => $form_id,
				'multiplier' => $multiplier,
				'component'  => $component,
			)
		);

		$this->needs_script = true;
		if ( wp_script_is( 'matchlift-frontend', 'registered' ) ) {
			wp_enqueue_script( 'matchlift-frontend' );
		}

		return $this->wrap( $output, $form_id, $multiplier, $currency, $extra );
	}

	/**
	 * Build the scope wrapper HTML.
	 *
	 * @param string $output     Inner HTML.
	 * @param int    $form_id    Form ID.
	 * @param float  $multiplier Multiplier.
	 * @param string $currency   Currency symbol.
	 * @param array  $extra      Extra unprefixed data attributes.
	 * @return string
	 */
	private function wrap( $output, $form_id, $multiplier, $currency, array $extra ) {
		$data = '';
		foreach ( $extra as $key => $value ) {
			$key   = preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) $key ) );
			if ( '' === $key ) {
				continue;
			}
			$data .= sprintf( ' data-ml-%s="%s"', $key, esc_attr( (string) $value ) );
		}

		// display:contents keeps the wrapper from generating a layout box.
		return sprintf(
			'<div class="matchlift-scope" style="display:contents" data-ml-multiplier="%s" data-ml-currency="%s" data-ml-form-id="%s"%s>%s</div>',
			esc_attr( (string) $multiplier ),
			esc_attr( (string) $currency ),
			esc_attr( (string) $form_id ),
			$data,
			$output
		);
	}

	/**
	 * Parse a comma-separated ID list into ints.
	 *
	 * @param mixed $value Raw value.
	 * @return int[]
	 */
	private function parse_id_list( $value ) {
		if ( is_array( $value ) ) {
			return array_values( array_filter( array_map( 'absint', $value ) ) );
		}
		return array_values( array_filter( array_map( 'absint', explode( ',', (string) $value ) ) ) );
	}

	/**
	 * First candidate form ID that resolves as enabled.
	 *
	 * @param int[] $ids     Candidate IDs.
	 * @param array $context Render context.
	 * @return int|null
	 */
	private function resolve_enabled_form_id( array $ids, array $context ) {
		foreach ( $ids as $id ) {
			if ( matchlift_resolve_enabled( (int) $id, $context ) ) {
				return (int) $id;
			}
		}
		return null;
	}

	/**
	 * Resolve an enabled form from tags/categories, mirroring GiveWP's queries.
	 *
	 * @param array  $tags       Tag terms.
	 * @param array  $categories Category terms.
	 * @param string $tax_field  Term field ('' = term_id, 'slug').
	 * @param array  $context    Render context.
	 * @return int|null
	 */
	private function resolve_from_taxonomy( array $tags, array $categories, $tax_field, array $context ) {
		if ( empty( $tags ) && empty( $categories ) ) {
			return null;
		}
		$tax_query = array( 'relation' => 'AND' );
		if ( ! empty( $tags ) ) {
			$clause = array(
				'taxonomy' => 'give_forms_tag',
				'terms'    => $tags,
			);
			if ( '' !== $tax_field ) {
				$clause['field'] = $tax_field;
			}
			$tax_query[] = $clause;
		}
		if ( ! empty( $categories ) ) {
			$clause = array(
				'taxonomy' => 'give_forms_category',
				'terms'    => $categories,
			);
			if ( '' !== $tax_field ) {
				$clause['field'] = $tax_field;
			}
			$tax_query[] = $clause;
		}
		$query = new WP_Query(
			array(
				'post_type'      => 'give_forms',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			)
		);
		return $this->resolve_enabled_form_id( array_map( 'intval', $query->posts ), $context );
	}

	/**
	 * First enabled campaign site-wide (for components in "all forms" mode).
	 *
	 * @param array $context Render context.
	 * @return int|null
	 */
	private function resolve_any_enabled_form_id( array $context ) {
		foreach ( MatchLift_Campaign::get_enabled_ids() as $id ) {
			$id = (int) $id;
			if ( 'publish' === get_post_status( $id ) && matchlift_resolve_enabled( $id, $context ) ) {
				return $id;
			}
		}
		return null;
	}

	/**
	 * Parse a comma-separated term list (IDs or slugs).
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	private function parse_term_list( $value ) {
		if ( is_array( $value ) ) {
			return array_values( array_filter( array_map( 'trim', $value ) ) );
		}
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ) ) );
	}

	/**
	 * Register (not enqueue) the frontend script + its config.
	 */
	public function register_frontend_script() {
		if ( ! matchlift_is_enabled() ) {
			return;
		}

		wp_register_script(
			'matchlift-frontend',
			MATCHLIFT_URL . 'frontend/matchlift-frontend.js',
			array(),
			MATCHLIFT_VERSION,
			true
		);

		/**
		 * Filter the config localized to the frontend script. Add-ons may append keys.
		 *
		 * @since 1.0.0
		 * @param array $config Config map.
		 */
		$config = apply_filters(
			'matchlift/frontend_config',
			array(
				'version'      => MATCHLIFT_VERSION,
				'debug'        => matchlift_is_debug(),
				'thousandsSep' => function_exists( 'give_get_price_thousand_separator' ) ? give_get_price_thousand_separator() : ',',
				'decimalSep'   => function_exists( 'give_get_price_decimal_separator' ) ? give_get_price_decimal_separator() : '.',
			)
		);

		wp_localize_script( 'matchlift-frontend', 'MatchLiftConfig', $config );

		/**
		 * Fires after the core frontend script is registered, so add-ons can
		 * register their own scripts depending on `matchlift-frontend`.
		 *
		 * @since 1.0.0
		 */
		do_action( 'matchlift/enqueue_frontend' );
	}

	/**
	 * Safety net: enqueue from the footer if a scope was emitted before the
	 * lazy enqueue ran.
	 */
	public function maybe_enqueue_script() {
		if ( $this->needs_script
			&& wp_script_is( 'matchlift-frontend', 'registered' )
			&& ! wp_script_is( 'matchlift-frontend', 'enqueued' ) ) {
			wp_enqueue_script( 'matchlift-frontend' );
		}
	}
}
