<?php
/**
 * Show the matching archive with a notice instead of a 404 page.
 *
 * Prototype: enabled with the filter 'shawesome_c404_show_archive', fixed
 * notice text. Settings per post type and term rule and the notices tab
 * follow.
 *
 * @package shawesome-contextual-404
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query var that marks the archive of a 404.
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

	/**
	 * Filters whether a 404 shows the matching archive with a notice instead
	 * of the 404 page.
	 *
	 * @param bool  $show  Whether to show the archive.
	 * @param array $found Match, see shawesome_c404_find_match().
	 */
	if ( ! $found['archive'] || ! apply_filters( 'shawesome_c404_show_archive', false, $found ) ) {
		return false;
	}

	// The pagination of the archive links to /<404 path>/page/2/.
	$wp_query->query(
		$found['archive'] + array(
			'paged'                    => (int) get_query_var( 'paged' ),
			SHAWESOME_C404_ARCHIVE_VAR => 1,
		)
	);

	if ( ! $wp_query->have_posts() ) {
		$wp_query->set_404();
		return false;
	}

	shawesome_c404_woocommerce_block_templates();

	header( 'X-Robots-Tag: noindex' );
	if ( ! shawesome_c404_rank_math_robots() ) {
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}

	add_action( 'woocommerce_before_main_content', 'shawesome_c404_print_notice', 30 );
	add_filter( 'render_block_core/query-title', 'shawesome_c404_prepend_notice' );
	add_action( 'loop_start', 'shawesome_c404_loop_start_notice' );
	add_action( 'wp_enqueue_scripts', 'shawesome_c404_enqueue_notice' );

	return true;
}

/**
 * Notice above the archive, printed once.
 *
 * @return string HTML, empty after the first call.
 */
function shawesome_c404_notice() {
	static $printed = false;

	if ( $printed ) {
		return '';
	}
	$printed = true;

	$object = get_queried_object();
	if ( $object instanceof WP_Term ) {
		$name = $object->name;
		$url  = get_term_link( $object );
	} else {
		$name = post_type_archive_title( '', false );
		$url  = get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
	}

	ob_start();
	?>
	<section class="sc404-notice" aria-label="<?php esc_attr_e( 'Page not available', 'shawesome-contextual-404' ); ?>">
		<svg class="sc404-notice__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
		<div class="sc404-notice__body">
			<p>
				<?php
				/* translators: %s: name of the archive, e.g. a product category. */
				echo esc_html( sprintf( __( 'The page you were looking for is no longer available. Here is more from %s.', 'shawesome-contextual-404' ), $name ) );
				?>
			</p>
			<p class="sc404-notice__links">
				<?php if ( is_string( $url ) ) : ?>
					<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Show all', 'shawesome-contextual-404' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'shawesome-contextual-404' ); ?></a>
			</p>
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
 * Style and close button of the notice.
 */
function shawesome_c404_enqueue_notice() {
	wp_enqueue_style( 'shawesome-c404-notice', plugins_url( 'notice.css', __FILE__ ), array(), SHAWESOME_C404_VERSION );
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
