<?php
/**
 * Multilingual plugins: Polylang and WPML. WPML reads the post type from
 * wpml-config.xml. Elementor. All in One SEO. Rank Math.
 *
 * @package Shawesome_Contextual_404
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current language as used in URLs.
 *
 * @return string Language slug, empty without a multilingual plugin.
 */
function shawesome_c404_current_language() {
	if ( function_exists( 'pll_current_language' ) ) {
		return (string) pll_current_language();
	}

	return (string) apply_filters( 'wpml_current_language', '' );
}

/**
 * Language slugs as used in URLs.
 *
 * @return string[] Empty without a multilingual plugin.
 */
function shawesome_c404_languages() {
	if ( function_exists( 'pll_languages_list' ) ) {
		return (array) pll_languages_list( array( 'fields' => 'slug' ) );
	}

	return array_keys( (array) apply_filters( 'wpml_active_languages', array() ) );
}

/**
 * Default language as used in URLs.
 *
 * @return string Language slug, empty without a multilingual plugin.
 */
function shawesome_c404_default_language() {
	if ( function_exists( 'pll_default_language' ) ) {
		return (string) pll_default_language();
	}

	return (string) apply_filters( 'wpml_default_language', '' );
}

/**
 * Translation of a 404 page or a notice.
 *
 * @param int    $page_id  404 page or notice.
 * @param string $language Language slug, empty for the current language.
 * @return int The published translation, otherwise the page itself.
 */
function shawesome_c404_translate( $page_id, $language = '' ) {
	if ( function_exists( 'pll_get_post' ) ) {
		$translated = (int) pll_get_post( $page_id, $language );
	} else {
		$translated = (int) apply_filters( 'wpml_object_id', $page_id, get_post_type( $page_id ), true, '' === $language ? null : $language );
	}

	return 'publish' === get_post_status( $translated ) ? $translated : $page_id;
}

/**
 * Translation of a term in the current language.
 *
 * @param int    $term_id  Term ID.
 * @param string $taxonomy Taxonomy.
 * @return int The translation, otherwise the term itself.
 */
function shawesome_c404_translate_term( $term_id, $taxonomy ) {
	if ( function_exists( 'pll_get_term' ) ) {
		$translated = (int) pll_get_term( $term_id );
	} else {
		$translated = (int) apply_filters( 'wpml_object_id', $term_id, $taxonomy, true );
	}

	return $translated ? $translated : $term_id;
}

/**
 * Make the 404 pages and notices translatable in Polylang.
 *
 * @param string[] $post_types Translatable post types.
 * @return string[]
 */
function shawesome_c404_polylang_post_types( $post_types ) {
	foreach ( shawesome_c404_own_post_types() as $post_type ) {
		$post_types[ $post_type ] = $post_type;
	}

	return $post_types;
}
add_filter( 'pll_get_post_types', 'shawesome_c404_polylang_post_types' );

/**
 * Let the Polylang language switcher link to the home page of a language, as
 * the URLs of 404 pages are of no use to visitors.
 *
 * @param string $url  Translation URL.
 * @param string $slug Language slug.
 * @return string
 */
function shawesome_c404_polylang_translation_url( $url, $slug ) {
	return is_singular( SHAWESOME_C404_POST_TYPE ) && function_exists( 'pll_home_url' ) ? pll_home_url( $slug ) : $url;
}
add_filter( 'pll_translation_url', 'shawesome_c404_polylang_translation_url', 10, 2 );

/**
 * Let the WPML language switcher link to the home page of a language.
 *
 * @param array $languages Languages by code.
 * @return array
 */
function shawesome_c404_wpml_languages( $languages ) {
	if ( is_singular( SHAWESOME_C404_POST_TYPE ) ) {
		foreach ( array_keys( (array) $languages ) as $code ) {
			$languages[ $code ]['url'] = apply_filters( 'wpml_permalink', home_url( '/' ), $code );
		}
	}

	return $languages;
}
add_filter( 'icl_ls_languages', 'shawesome_c404_wpml_languages' );

/**
 * Load the Elementor styles of the 404 page or the notice in the <head>.
 * Elementor decides this at 'template_redirect', before the plugin replaces
 * the query.
 *
 * @param int $post_id 404 page or notice.
 * @return bool Whether it is built with Elementor.
 */
function shawesome_c404_elementor_enqueue_styles( $post_id ) {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return false;
	}

	$document = \Elementor\Plugin::$instance->documents->get( $post_id );

	if ( $document && $document->is_built_with_elementor() ) {
		add_action( 'wp_enqueue_scripts', array( \Elementor\Plugin::$instance->frontend, 'enqueue_styles' ), \Elementor\Frontend::ENQUEUED_STYLES_PRIORITY );
		return true;
	}

	return false;
}

/**
 * Keep the 404 pages and notices out of the sitemap of All in One SEO, which takes every
 * viewable post type.
 *
 * @param int[] $ids Excluded post IDs.
 * @return int[]
 */
function shawesome_c404_aioseo_sitemap_exclude_posts( $ids ) {
	$pages = get_posts(
		array(
			'post_type'   => shawesome_c404_own_post_types(),
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
			'lang'        => '', // Polylang: all languages.
		)
	);

	return array_merge( (array) $ids, $pages );
}
add_filter( 'aioseo_sitemap_exclude_posts', 'shawesome_c404_aioseo_sitemap_exclude_posts' );

/**
 * Whether Rank Math prints the robots meta tag. It removes the one of
 * WordPress and sets noindex on 404 errors itself.
 *
 * @return bool
 */
function shawesome_c404_rank_math_robots() {
	return function_exists( 'rank_math' ) && isset( rank_math()->head );
}

/**
 * Let WooCommerce choose its block template for the archive of a 404 again.
 * It decides this at 'template_redirect', before the archive replaces the
 * query, see shawesome_c404_show_archive().
 */
function shawesome_c404_woocommerce_block_templates() {
	global $wp_filter;

	if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() || ! isset( $wp_filter['template_redirect'] ) ) {
		return;
	}

	foreach ( $wp_filter['template_redirect']->callbacks as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$function = $callback['function'];
			if ( is_array( $function ) && $function[0] instanceof \Automattic\WooCommerce\Blocks\Templates\AbstractTemplate && 'render_block_template' === $function[1] ) {
				call_user_func( $function );
			}
		}
	}
}
