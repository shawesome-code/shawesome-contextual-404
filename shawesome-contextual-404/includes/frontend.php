<?php
/**
 * Show the 404 page.
 *
 * The main query is replaced by the 404 page, so that themes, the block
 * editor and Elementor render it like any other page. The status stays 404.
 * While the <head> is printed, the query reports a 404 again, so that
 * WordPress and SEO plugins treat the request as the error it is: no
 * canonical URL, no hreflang, no indexing.
 *
 * @package Shawesome_Contextual_404
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replace the main query by a 404 page.
 *
 * @param int $page_id 404 page.
 * @return bool Whether the page could be loaded.
 */
function shawesome_c404_replace_query( $page_id ) {
	$query = new WP_Query(
		array(
			'p'             => $page_id,
			'post_type'     => SHAWESOME_C404_POST_TYPE,
			'no_found_rows' => true,
			'lang'          => '', // Polylang: the page may be a fallback in another language.
		)
	);

	if ( ! $query->have_posts() ) {
		return false;
	}

	// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- this is the purpose of the function.
	$GLOBALS['wp_query']     = $query;
	$GLOBALS['wp_the_query'] = $query;
	$GLOBALS['post']         = $query->post;
	// phpcs:enable

	setup_postdata( $query->post );

	return true;
}

/**
 * Let the main query report a 404 or the 404 page.
 *
 * @param bool $is_404 Whether to report a 404.
 */
function shawesome_c404_set_is_404( $is_404 ) {
	global $wp_query;

	$wp_query->is_404      = $is_404;
	$wp_query->is_single   = ! $is_404;
	$wp_query->is_singular = ! $is_404;
}

/**
 * Report a 404.
 */
function shawesome_c404_report_404() {
	shawesome_c404_set_is_404( true );
}

/**
 * Report the 404 page.
 */
function shawesome_c404_report_page() {
	shawesome_c404_set_is_404( false );
}

/**
 * Hide the 404 pages and notices from visitors and show the 404 page of a request.
 *
 * Runs last, so that the redirects of WordPress and other plugins and their
 * 404 logs still see the request as a 404.
 */
function shawesome_c404_template_redirect() {
	global $wp_query;

	if ( is_singular( shawesome_c404_own_post_types() ) && ! current_user_can( 'edit_post', get_queried_object_id() ) ) {
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	if ( ! is_404() ) {
		return;
	}

	$path  = shawesome_c404_get_path();
	$match = shawesome_c404_find_match( $path, $wp_query->query, shawesome_c404_get_settings() );

	// Not the request of shawesome_c404_redirect_target().
	if ( 0 !== strpos( $path, SHAWESOME_C404_CHECK_PATH ) ) {
		shawesome_c404_log_request( $path, $match['category'] );
	}

	if ( shawesome_c404_show_archive( $match ) ) {
		return;
	}

	$page_id = shawesome_c404_get_page_id( $match['page'], $path );

	if ( ! $page_id || ! shawesome_c404_replace_query( $page_id ) ) {
		return;
	}

	header( 'X-Robots-Tag: noindex' );
	if ( ! shawesome_c404_rank_math_robots() ) {
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}

	// SEO plugins read the query from the title on, Elementor needs the page
	// while scripts and styles are enqueued, which happens within 'wp_head'.
	add_action( 'wp_head', 'shawesome_c404_report_404', PHP_INT_MIN );
	add_action( 'wp_enqueue_scripts', 'shawesome_c404_report_page', PHP_INT_MIN );
	add_action( 'wp_enqueue_scripts', 'shawesome_c404_report_404', PHP_INT_MAX );
	add_action( 'wp_head', 'shawesome_c404_report_page', PHP_INT_MAX );

	shawesome_c404_elementor_enqueue_styles( $page_id );
}
add_action( 'template_redirect', 'shawesome_c404_template_redirect', PHP_INT_MAX );

/**
 * Prefer the page template over the single post template, which usually
 * shows the date and the author. A theme can still add its own
 * single-shawesome_404.php.
 *
 * @param string[] $templates Template hierarchy.
 * @return string[]
 */
function shawesome_c404_template_hierarchy( $templates ) {
	if ( is_singular( shawesome_c404_own_post_types() ) ) {
		array_unshift( $templates, 'single-' . get_post_type( get_queried_object_id() ) . '.php', 'page.php' );
		// Core already lists the single template, and for block templates the
		// last position of a duplicate counts, which would put it behind page.
		$templates = array_values( array_unique( $templates ) );
	}

	return $templates;
}
add_filter( 'single_template_hierarchy', 'shawesome_c404_template_hierarchy' );
