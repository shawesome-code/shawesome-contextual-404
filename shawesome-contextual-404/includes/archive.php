<?php
/**
 * Show the matching archive with a notice instead of a 404 page.
 *
 * Used if a post type or a term rule is set to a notice, see
 * shawesome_c404_match().
 *
 * @package shawesome-contextual-404
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query var that marks the archive of a 404, contains the notice.
 */
define( 'SHAWESOME_C404_ARCHIVE_VAR', 'shawesome_c404_archive' );

/**
 * Re-run the main query of a 404 with the query vars of the matching archive.
 * The status stays 404, the browser keeps the URL.
 *
 * @param array $found Match, see shawesome_c404_find_match().
 * @return bool Whether the archive is shown.
 */
function shawesome_c404_show_archive( $found ) {
	global $wp_query;

	if ( ! $found['notice'] ) {
		return false;
	}

	// The pagination of the archive links to /<404 path>/page/2/.
	$wp_query->query(
		$found['archive'] + array(
			'paged'                    => (int) get_query_var( 'paged' ),
			SHAWESOME_C404_ARCHIVE_VAR => shawesome_c404_translate( $found['notice'] ),
		)
	);

	if ( ! $wp_query->have_posts() ) {
		$wp_query->set_404();
		return false;
	}

	shawesome_c404_woocommerce_block_templates();
	// Rendered before the <head>, which prints the styles of its blocks.
	shawesome_c404_notice_content();

	header( 'X-Robots-Tag: noindex' );
	if ( ! shawesome_c404_rank_math_robots() ) {
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}

	add_action( 'woocommerce_before_main_content', 'shawesome_c404_print_notice', 30 );
	add_filter( 'render_block_core/query-title', 'shawesome_c404_prepend_notice' );
	add_action( 'loop_start', 'shawesome_c404_loop_start_notice' );
	add_action( 'wp_enqueue_scripts', 'shawesome_c404_enqueue_notice' );

	// SEO plugins read the query within 'wp_head' and would print the canonical
	// URL of the archive, themes need the archive while scripts are enqueued.
	shawesome_c404_report_archive();
	add_action( 'wp_head', 'shawesome_c404_report_archive_404', PHP_INT_MIN );
	add_action( 'wp_enqueue_scripts', 'shawesome_c404_report_archive', PHP_INT_MIN );
	add_action( 'wp_enqueue_scripts', 'shawesome_c404_report_archive_404', PHP_INT_MAX );
	add_action( 'wp_head', 'shawesome_c404_report_archive', PHP_INT_MAX );

	return true;
}

/**
 * Switch the conditional tags between the archive and a plain 404.
 * SEO plugins check for archives before they check for a 404, so all other
 * tags have to be off.
 *
 * @param bool $is_404 Whether to report a 404. The first call has to be false,
 *                     it keeps the tags of the archive.
 */
function shawesome_c404_set_archive_is_404( $is_404 ) {
	global $wp_query;
	static $tags = null;

	if ( null === $tags ) {
		$tags = array_filter(
			get_object_vars( $wp_query ),
			function ( $name ) {
				return 0 === strpos( $name, 'is_' );
			},
			ARRAY_FILTER_USE_KEY
		);
	}

	foreach ( $tags as $name => $value ) {
		$wp_query->$name = $is_404 ? 'is_404' === $name : $value;
	}
}

/**
 * Report a 404 instead of the archive.
 */
function shawesome_c404_report_archive_404() {
	shawesome_c404_set_archive_is_404( true );
}

/**
 * Report the archive.
 */
function shawesome_c404_report_archive() {
	shawesome_c404_set_archive_is_404( false );
}

/**
 * Content of the notice, rendered once: Elementor, blocks or classic editor.
 * Not with the filter 'the_content', to which other plugins add sharing
 * buttons, related posts and the like.
 *
 * @return string HTML.
 */
function shawesome_c404_notice_content() {
	static $content = null;

	if ( null !== $content ) {
		return $content;
	}

	$notice_id = (int) get_query_var( SHAWESOME_C404_ARCHIVE_VAR );

	if ( shawesome_c404_elementor_enqueue_styles( $notice_id ) ) {
		$content = trim( \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $notice_id, true ) );
		return $content;
	}

	$content = (string) get_post_field( 'post_content', $notice_id );
	$content = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );
	$content = do_shortcode( shortcode_unautop( wptexturize( $content ) ) );
	$content = trim( wp_filter_content_tags( $content, 'shawesome_c404_notice' ) );

	return $content;
}

/**
 * Notice above the archive, printed once.
 *
 * @return string HTML, empty after the first call or without content.
 */
function shawesome_c404_notice() {
	static $printed = false;

	if ( $printed || '' === shawesome_c404_notice_content() ) {
		return '';
	}
	$printed = true;

	ob_start();
	?>
	<section class="sc404-notice" aria-label="<?php esc_attr_e( 'Page not available', 'shawesome-contextual-404' ); ?>">
		<div class="sc404-notice__body">
			<?php echo shawesome_c404_notice_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered post content. ?>
		</div>
		<button type="button" class="sc404-notice__close" aria-label="<?php esc_attr_e( 'Dismiss notice', 'shawesome-contextual-404' ); ?>" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Print the notice: WooCommerce, after the breadcrumb.
 */
function shawesome_c404_print_notice() {
	echo shawesome_c404_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shawesome_c404_notice().
}

/**
 * Put the notice before the archive title of a block theme.
 *
 * @param string $content Block HTML.
 * @return string
 */
function shawesome_c404_prepend_notice( $content ) {
	return shawesome_c404_notice() . $content;
}

/**
 * Print the notice before the loop of the main query: classic themes.
 *
 * @param WP_Query $query Query.
 */
function shawesome_c404_loop_start_notice( $query ) {
	if ( $query->is_main_query() ) {
		shawesome_c404_print_notice();
	}
}

/**
 * Default styles of the notice, which follow the font and the text color of
 * the theme: values of the custom properties --sc404-* in notice.css.
 *
 * @return array<string, string> Property without the prefix => CSS value.
 */
function shawesome_c404_notice_styles() {
	return array(
		'bg'        => 'color-mix(in srgb, currentColor 6%, transparent)',
		'border'    => 'color-mix(in srgb, currentColor 24%, transparent)',
		'color'     => 'currentColor',
		'accent'    => 'currentColor', // Link underline, focus ring.
		'radius'    => '4px',
		'padding'   => '0.875em 1em',
		'gap'       => '0.75em',
		'margin'    => '0 0 1.5em',
		'max-width' => 'none',
	);
}

/**
 * Style and close button of the notice.
 */
function shawesome_c404_enqueue_notice() {
	wp_enqueue_style( 'shawesome-c404-notice', plugins_url( 'notice.css', __FILE__ ), array(), SHAWESOME_C404_VERSION );

	$css = '';
	foreach ( shawesome_c404_notice_styles() as $name => $value ) {
		$css .= '--sc404-' . $name . ':' . $value . ';';
	}
	// Without specificity, so that a theme can override the defaults.
	wp_add_inline_style( 'shawesome-c404-notice', ':where(.sc404-notice){' . $css . '}' );

	wp_enqueue_script(
		'shawesome-c404-notice',
		plugins_url( 'notice.js', __FILE__ ),
		array(),
		SHAWESOME_C404_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
