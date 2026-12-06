<?php
/**
 * Remember deleted posts, so that their URLs still get the 404 page of their
 * terms and post type (setting "remember", off by default).
 *
 * Only permanently deleted posts need a table of their own: posts in the
 * trash, drafts and private posts keep their slug and terms, and renamed
 * posts are redirected by WordPress. The table holds a hash of the slug, the
 * post type, the term IDs and the date of deletion, no content. It exists
 * while the setting is on and is dropped when it is turned off. With the
 * setting "expire", rows older than SHAWESOME_C404_REMOVED_LIFETIME are
 * ignored and deleted whenever a row is written or the settings are saved.
 *
 * @package Shawesome_Contextual_404
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- a lookup table of its own, read on 404 errors only.

define( 'SHAWESOME_C404_REMOVED_LIFETIME', YEAR_IN_SECONDS );

/**
 * Name of the table.
 *
 * @return string
 */
function shawesome_c404_removed_table() {
	global $wpdb;

	return $wpdb->prefix . 'shawesome_c404_removed';
}

/**
 * Create the table, or drop it with its data.
 *
 * @param bool $remember Whether deleted posts are remembered.
 */
function shawesome_c404_update_removed_table( $remember ) {
	global $wpdb;

	if ( ! $remember ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', shawesome_c404_removed_table() ) );
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = shawesome_c404_removed_table();
	$collate = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE {$table} (
			hash binary(16) NOT NULL,
			post_type varchar(20) NOT NULL,
			terms text NOT NULL,
			removed datetime NOT NULL,
			PRIMARY KEY  (hash,post_type),
			KEY removed (removed)
		) {$collate};"
	);
}

/**
 * Public taxonomies of a post type.
 *
 * @param string $post_type Post type.
 * @return string[]
 */
function shawesome_c404_post_type_taxonomies( $post_type ) {
	return array_keys(
		array_filter(
			shawesome_c404_taxonomies(),
			function ( $taxonomy ) use ( $post_type ) {
				return in_array( $post_type, $taxonomy->object_type, true );
			}
		)
	);
}

/**
 * Remember a published post that is deleted permanently, also from the
 * trash. Its terms are still assigned at this point.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function shawesome_c404_remember_post( $post_id, $post ) {
	global $wpdb;

	if ( ! shawesome_c404_get_settings()['remember'] || ! array_key_exists( $post->post_type, shawesome_c404_post_types() ) ) {
		return;
	}

	$trashed = 'trash' === $post->post_status;
	$status  = $trashed ? get_post_meta( $post_id, '_wp_trash_meta_status', true ) : $post->post_status;
	$slug    = $trashed ? (string) get_post_meta( $post_id, '_wp_desired_post_slug', true ) : $post->post_name;

	if ( 'publish' !== $status || '' === $slug ) {
		return;
	}

	$terms = wp_get_object_terms( $post_id, shawesome_c404_post_type_taxonomies( $post->post_type ), array( 'fields' => 'ids' ) );

	$wpdb->query(
		$wpdb->prepare(
			'REPLACE INTO %i (hash, post_type, terms, removed) VALUES (UNHEX(%s), %s, %s, %s)',
			shawesome_c404_removed_table(),
			md5( $slug ),
			$post->post_type,
			is_array( $terms ) ? implode( ',', $terms ) : '',
			current_time( 'mysql', true )
		)
	);

	shawesome_c404_expire_removed();
}
add_action( 'before_delete_post', 'shawesome_c404_remember_post', 10, 2 );

/**
 * Forget a deleted post when a post with its slug is published.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Old status.
 * @param WP_Post $post       Post.
 */
function shawesome_c404_forget_post( $new_status, $old_status, $post ) {
	global $wpdb;

	if ( 'publish' !== $new_status || '' === $post->post_name || ! shawesome_c404_get_settings()['remember'] ) {
		return;
	}

	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE hash = UNHEX(%s) AND post_type = %s', shawesome_c404_removed_table(), md5( $post->post_name ), $post->post_type ) );
}
add_action( 'transition_post_status', 'shawesome_c404_forget_post', 10, 3 );

/**
 * Oldest date of deletion that still counts, in UTC.
 *
 * @return string Date in MySQL format, the zero date if rows do not expire.
 */
function shawesome_c404_removed_cutoff() {
	return shawesome_c404_get_settings()['expire'] ? gmdate( 'Y-m-d H:i:s', time() - SHAWESOME_C404_REMOVED_LIFETIME ) : '0000-00-00 00:00:00';
}

/**
 * Delete expired rows, if rows expire.
 */
function shawesome_c404_expire_removed() {
	global $wpdb;

	$settings = shawesome_c404_get_settings();

	if ( $settings['remember'] && $settings['expire'] ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE removed < %s', shawesome_c404_removed_table(), shawesome_c404_removed_cutoff() ) );
	}
}

/**
 * Number of remembered posts.
 *
 * @return int
 */
function shawesome_c404_count_removed() {
	global $wpdb;

	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', shawesome_c404_removed_table() ) );
}

/**
 * Forget all remembered posts. The table stays.
 */
function shawesome_c404_clear_removed() {
	global $wpdb;

	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', shawesome_c404_removed_table() ) );
}

/**
 * Slug and possible post types of a request for a single post.
 *
 * @param array $vars Query vars of the main query before they were parsed.
 * @return array{0: string, 1: string[]}|null Slug as stored in post_name,
 *                                             null if no post was requested.
 */
function shawesome_c404_slug_from_query( $vars ) {
	$post_types = shawesome_c404_post_types();

	foreach ( $post_types as $name => $object ) {
		if ( $object->query_var && ! empty( $vars[ $object->query_var ] ) && is_string( $vars[ $object->query_var ] ) ) {
			return array( sanitize_title_for_query( wp_basename( $vars[ $object->query_var ] ) ), array( $name ) );
		}
	}

	// With /%postname%/ the post type is unknown.
	foreach ( array( 'name', 'pagename' ) as $var ) {
		if ( ! empty( $vars[ $var ] ) && is_string( $vars[ $var ] ) ) {
			return array( sanitize_title_for_query( wp_basename( $vars[ $var ] ) ), array_keys( $post_types ) );
		}
	}

	return null;
}

/**
 * Post type and terms of a requested post that is not published (any more):
 * in the trash, a draft, private or deleted permanently.
 *
 * @param array $vars Query vars of the main query before they were parsed.
 * @return array{post_type: string, terms: WP_Term[]}|null Null if unknown.
 */
function shawesome_c404_find_removed( $vars ) {
	global $wpdb;

	$request = shawesome_c404_slug_from_query( $vars );

	if ( ! $request || '' === $request[0] ) {
		return null;
	}

	list( $slug, $post_types ) = $request;

	$posts = get_posts(
		array(
			'post_type'     => $post_types,
			'post_status'   => array( 'trash', 'draft', 'pending', 'private' ),
			'post_name__in' => array( $slug, $slug . '__trashed' ),
			'numberposts'   => 1,
			'no_found_rows' => true,
			'lang'          => '', // Polylang: every language.
		)
	);

	if ( $posts ) {
		$terms = wp_get_object_terms( $posts[0]->ID, shawesome_c404_post_type_taxonomies( $posts[0]->post_type ) );

		return array(
			'post_type' => $posts[0]->post_type,
			'terms'     => is_array( $terms ) ? $terms : array(),
		);
	}

	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_type, terms FROM %i WHERE hash = UNHEX(%s) AND removed >= %s', shawesome_c404_removed_table(), md5( $slug ), shawesome_c404_removed_cutoff() ) );

	foreach ( (array) $rows as $row ) {
		if ( in_array( $row->post_type, $post_types, true ) ) {
			$terms = array_map( 'get_term', array_filter( array_map( 'intval', explode( ',', $row->terms ) ) ) );

			return array(
				'post_type' => $row->post_type,
				'terms'     => array_filter(
					$terms,
					function ( $term ) {
						return $term instanceof WP_Term;
					}
				),
			);
		}
	}

	return null;
}
