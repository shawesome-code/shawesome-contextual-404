<?php
/**
 * Find the 404 page of a request.
 *
 * Order: path rules, term rules, taxonomy archives, query vars left by the
 * rewrite rules, rewrite slugs of the post types, parent pages, the default
 * page. Remembered posts (removed.php) add their terms and post type. On sites with the permalink
 * structure /%postname%/ a URL such as /xyz says nothing about what was
 * requested, so it ends up at the default page.
 *
 * @package Shawesome_Contextual_404
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Requested path without slashes, language prefix and upper case.
 *
 * @return string
 */
function shawesome_c404_get_path() {
	global $wp;

	return shawesome_c404_strip_language( shawesome_c404_normalize_path( (string) $wp->request ), shawesome_c404_current_language() );
}

/**
 * Path as the rules see it: decoded, lower case, without slashes around it.
 *
 * @param string $path Path relative to the home URL.
 * @return string
 */
function shawesome_c404_normalize_path( $path ) {
	return strtolower( trim( rawurldecode( $path ), '/' ) );
}

/**
 * Remove a language prefix from a path.
 *
 * @param string $path     Normalized path.
 * @param string $language Language slug, empty for none.
 * @return string
 */
function shawesome_c404_strip_language( $path, $language ) {
	$language = strtolower( $language );

	if ( '' !== $language && shawesome_c404_path_is_within( $path, $language ) ) {
		$path = ltrim( substr( $path, strlen( $language ) ), '/' );
	}

	return $path;
}

/**
 * Whether a path equals a prefix or lies below it.
 *
 * @param string $path   Path.
 * @param string $prefix Prefix without slashes.
 * @return bool
 */
function shawesome_c404_path_is_within( $path, $prefix ) {
	return $path === $prefix || 0 === strpos( $path, $prefix . '/' );
}

/**
 * Regular expression of a path rule. The control character as delimiter
 * lets the pattern contain every usual delimiter unescaped; it is removed
 * from patterns on saving.
 *
 * @param string $pattern Pattern without delimiters.
 * @return string
 */
function shawesome_c404_regex( $pattern ) {
	return "\x01" . $pattern . "\x01i";
}

/**
 * Whether the pattern of a path rule is a valid regular expression.
 *
 * @param string $pattern Pattern without delimiters.
 * @return bool
 */
function shawesome_c404_regex_is_valid( $pattern ) {
	return false !== @preg_match( shawesome_c404_regex( $pattern ), '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
}

/**
 * First matching path rule. Regular expressions are matched against the path
 * with a leading slash.
 *
 * @param array[] $rules Path rules.
 * @param string  $path  Requested path.
 * @return array|null Rule, null if none.
 */
function shawesome_c404_match_path_rules( $rules, $path ) {
	foreach ( $rules as $rule ) {
		if ( 'regex' === $rule['type'] ) {
			// A pattern that fails at runtime counts as no match.
			$matches = 1 === @preg_match( shawesome_c404_regex( $rule['pattern'] ), '/' . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} else {
			$matches = shawesome_c404_path_is_within( $path, $rule['pattern'] );
		}

		if ( $matches ) {
			return $rule;
		}
	}

	return null;
}

/**
 * Query vars the rewrite rules give a path, like WP::parse_request() does for
 * a request. Used to test a URL without requesting it.
 *
 * @param string $path Path relative to the home URL, with language prefix.
 * @return array Public query vars.
 */
function shawesome_c404_query_vars_from_path( $path ) {
	global $wp, $wp_rewrite;

	foreach ( (array) $wp_rewrite->wp_rewrite_rules() as $match => $query ) {
		if ( ! preg_match( "#^$match#", $path, $matches ) ) {
			continue;
		}

		// A verbose page rule only applies if the page exists.
		if ( $wp_rewrite->use_verbose_page_rules && preg_match( '/pagename=\$matches\[([0-9]+)\]/', $query, $page_match ) && ! get_page_by_path( $matches[ $page_match[1] ] ) ) {
			continue;
		}

		parse_str( WP_MatchesMapRegex::apply( (string) preg_replace( '!^.+\?!', '', $query ), $matches ), $vars );

		/** This filter is documented in wp-includes/class-wp.php */
		return array_intersect_key( $vars, array_flip( apply_filters( 'query_vars', $wp->public_query_vars ) ) );
	}

	return array();
}

/**
 * Post types the rewrite rules point to.
 *
 * @param array $vars Query vars of the main query before they were parsed.
 * @return string[]
 */
function shawesome_c404_post_types_from_query( $vars ) {
	$post_types = empty( $vars['post_type'] ) ? array() : (array) $vars['post_type'];

	foreach ( shawesome_c404_post_types() as $name => $object ) {
		if ( $object->query_var && isset( $vars[ $object->query_var ] ) ) {
			$post_types[] = $name;
		}
	}

	foreach ( shawesome_c404_taxonomies() as $taxonomy ) {
		if ( isset( $vars[ $taxonomy->query_var ] ) ) {
			$post_types = array_merge( $post_types, $taxonomy->object_type );
		}
	}

	if ( isset( $vars['year'] ) ) {
		$post_types[] = 'post';
	}

	return $post_types;
}

/**
 * Taxonomy whose archive was requested: a taxonomy in the query vars and no
 * single post. /shop/mugs/xyz/ with the product base /shop/%product_cat%/ is
 * a product, not a category.
 *
 * @param array $vars Query vars of the main query before they were parsed.
 * @return string Taxonomy, empty if none.
 */
function shawesome_c404_taxonomy_from_query( $vars ) {
	$singular = array( 'name', 'pagename', 'p', 'page_id', 'attachment' );
	foreach ( shawesome_c404_post_types() as $object ) {
		if ( $object->query_var ) {
			$singular[] = $object->query_var;
		}
	}

	if ( array_intersect_key( $vars, array_flip( $singular ) ) ) {
		return '';
	}

	foreach ( shawesome_c404_taxonomies() as $name => $taxonomy ) {
		if ( isset( $vars[ $taxonomy->query_var ] ) ) {
			return $name;
		}
	}

	return '';
}

/**
 * Existing terms named in the query vars. Of a hierarchical path such as
 * mugs/xyz the deepest existing term counts. Only the first values are
 * checked, as every value is a database query and 404s are often bots.
 *
 * @param array $vars Query vars of the main query before they were parsed.
 * @return WP_Term[]
 */
function shawesome_c404_terms_from_query( $vars ) {
	$terms = array();

	foreach ( shawesome_c404_taxonomies() as $name => $taxonomy ) {
		if ( empty( $vars[ $taxonomy->query_var ] ) || ! is_string( $vars[ $taxonomy->query_var ] ) ) {
			continue;
		}

		// Several terms are separated by "," or "+".
		foreach ( array_slice( (array) preg_split( '/[,+\s]+/', $vars[ $taxonomy->query_var ], -1, PREG_SPLIT_NO_EMPTY ), 0, 3 ) as $value ) {
			$segments = array_slice( explode( '/', (string) $value ), 0, 5 );

			while ( $segments ) {
				$term = get_term_by( 'slug', sanitize_title_for_query( (string) array_pop( $segments ) ), $name );
				if ( $term instanceof WP_Term ) {
					$terms[] = $term;
					break;
				}
			}
		}
	}

	return $terms;
}

/**
 * First term rule whose term is one of the terms or an ancestor of one.
 *
 * @param array[]   $rules Term rules.
 * @param WP_Term[] $terms Terms of the request.
 * @return array|null Rule, null if none.
 */
function shawesome_c404_match_term_rules( $rules, $terms ) {
	foreach ( $rules as $rule ) {
		$term_id = shawesome_c404_translate_term( (int) $rule['term'], $rule['taxonomy'] );

		foreach ( $terms as $term ) {
			if ( $term->taxonomy === $rule['taxonomy'] && ( $term->term_id === $term_id || term_is_ancestor_of( $term_id, $term, $term->taxonomy ) ) ) {
				return $rule;
			}
		}
	}

	return null;
}

/**
 * URL prefixes of the post types, the longest first, so that /shop/news
 * wins over /shop. Placeholders such as %product_cat% end a prefix.
 *
 * @return array<string, string> Prefix => post type.
 */
function shawesome_c404_post_type_prefixes() {
	global $wp_rewrite;

	$front    = trim( (string) $wp_rewrite->front, '/' );
	$prefixes = array();

	foreach ( shawesome_c404_post_types() as $name => $object ) {
		if ( is_array( $object->rewrite ) && ! empty( $object->rewrite['slug'] ) ) {
			$slug = trim( (string) strtok( $object->rewrite['slug'], '%' ), '/' );

			$prefixes[ $slug ] = $name;
			if ( '' !== $front && ! empty( $object->rewrite['with_front'] ) ) {
				$prefixes[ $front . '/' . $slug ] = $name;
			}
		}

		// WooCommerce: /shop/ is the archive of products in /product/.
		if ( is_string( $object->has_archive ) ) {
			$prefixes[ trim( $object->has_archive, '/' ) ] = $name;
		}
	}

	if ( '' !== $front ) {
		$prefixes[ $front ] = 'post';
	}

	unset( $prefixes[''] );
	uksort(
		$prefixes,
		function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);

	return $prefixes;
}

/**
 * Post type whose URL prefix a path starts with.
 *
 * @param string $path Requested path.
 * @return string Post type, empty if none.
 */
function shawesome_c404_post_type_from_path( $path ) {
	foreach ( shawesome_c404_post_type_prefixes() as $prefix => $name ) {
		if ( shawesome_c404_path_is_within( $path, strtolower( $prefix ) ) ) {
			return $name;
		}
	}

	return '';
}

/**
 * Whether a path lies below an existing page. Only the first levels are
 * checked, as every level is a database query and 404s are often bots.
 *
 * @param string $path Requested path.
 * @return bool
 */
function shawesome_c404_has_parent_page( $path ) {
	$segments = array_slice( explode( '/', $path ), 0, 5 );

	for ( $length = count( $segments ) - 1; $length > 0; $length-- ) {
		if ( get_page_by_path( implode( '/', array_slice( $segments, 0, $length ) ) ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Whether an ID belongs to a 404 page.
 *
 * @param int $page_id Post ID.
 * @return bool
 */
function shawesome_c404_is_404_page( $page_id ) {
	return SHAWESOME_C404_POST_TYPE === get_post_type( $page_id );
}

/**
 * Whether a post is a notice.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function shawesome_c404_is_notice( $post_id ) {
	return SHAWESOME_C404_NOTICE_POST_TYPE === get_post_type( $post_id );
}

/**
 * Result of a match. A setting contains the ID of a 404 page or of a notice.
 * With a notice, the archive is shown instead of a 404 page; the default 404
 * page steps in if there is no archive or the notice is not published.
 *
 * @param int    $post_id  Configured 404 page or notice.
 * @param string $category Category of the statistics.
 * @param array  $settings Settings.
 * @param array  $archive  Query vars of the matching archive.
 * @return array{page: int, category: string, notice: int, archive: array}
 *               404 page, 0 if none; notice, 0 to show the 404 page.
 */
function shawesome_c404_match( $post_id, $category, $settings, $archive = array() ) {
	$is_notice = shawesome_c404_is_notice( $post_id );

	return array(
		'page'     => $is_notice ? (int) $settings['fallback'] : $post_id,
		'category' => $category,
		'notice'   => $is_notice && $archive && 'publish' === get_post_status( $post_id ) ? $post_id : 0,
		'archive'  => $archive,
	);
}

/**
 * 404 page configured for a path and the category the statistics count the
 * request in: the path rule or post type that applies, otherwise the default.
 *
 * @param string $path     Requested path.
 * @param array  $vars     Query vars of the main query before they were parsed.
 * @param array  $settings Settings, see shawesome_c404_get_settings().
 * @return array{page: int, category: string, notice: int, archive: array} See
 *               shawesome_c404_match(). Category 'rule:<pattern>',
 *               'term:<id>', 'taxonomy:<name>', 'post_type:<name>' or
 *               'default'.
 */
function shawesome_c404_find_match( $path, $vars, $settings ) {
	$rule = shawesome_c404_match_path_rules( $settings['paths'], $path );
	if ( $rule ) {
		return shawesome_c404_match( (int) $rule['page'], 'rule:' . $rule['pattern'], $settings );
	}

	$removed = $settings['remember'] ? shawesome_c404_find_removed( $vars ) : null;

	if ( $settings['terms'] ) {
		$terms = shawesome_c404_terms_from_query( $vars );
		$rule  = shawesome_c404_match_term_rules( $settings['terms'], $removed ? array_merge( $terms, $removed['terms'] ) : $terms );
		if ( $rule ) {
			$term = get_term( shawesome_c404_translate_term( (int) $rule['term'], $rule['taxonomy'] ), $rule['taxonomy'] );

			return shawesome_c404_match( (int) $rule['page'], 'term:' . $rule['term'], $settings, shawesome_c404_term_archive( $term ) );
		}
	}

	$taxonomy = shawesome_c404_taxonomy_from_query( $vars );
	if ( '' !== $taxonomy && ! empty( $settings['taxonomies'][ $taxonomy ] ) ) {
		return shawesome_c404_match( (int) $settings['taxonomies'][ $taxonomy ], 'taxonomy:' . $taxonomy, $settings );
	}

	$post_types   = $removed ? array( $removed['post_type'] ) : array();
	$post_types   = array_merge( $post_types, shawesome_c404_post_types_from_query( $vars ) );
	$post_types[] = shawesome_c404_post_type_from_path( $path );

	if ( ! empty( $settings['post_types']['page'] ) && shawesome_c404_has_parent_page( $path ) ) {
		$post_types[] = 'page';
	}

	foreach ( $post_types as $post_type ) {
		if ( ! empty( $settings['post_types'][ $post_type ] ) ) {
			$object = get_post_type_object( $post_type );

			return shawesome_c404_match( (int) $settings['post_types'][ $post_type ], 'post_type:' . $post_type, $settings, $object && $object->has_archive ? array( 'post_type' => $post_type ) : array() );
		}
	}

	return shawesome_c404_match( (int) $settings['fallback'], 'default', $settings );
}

/**
 * Query vars of a term archive.
 *
 * @param WP_Term|mixed $term Term.
 * @return array Query vars, empty if the term has no archive.
 */
function shawesome_c404_term_archive( $term ) {
	$taxonomy = $term instanceof WP_Term ? get_taxonomy( $term->taxonomy ) : false;

	return $taxonomy && $taxonomy->query_var ? array( $taxonomy->query_var => $term->slug ) : array();
}

/**
 * Published 404 page to show, in the current language.
 *
 * @param int    $page_id Configured 404 page.
 * @param string $path    Requested path.
 * @return int 404 page, 0 keeps the 404 page of the theme.
 */
function shawesome_c404_get_page_id( $page_id, $path ) {
	/**
	 * Filters the 404 page of a request.
	 *
	 * @param int    $page_id 404 page, 0 keeps the 404 page of the theme.
	 * @param string $path    Requested path without language prefix.
	 */
	$page_id = (int) apply_filters( 'shawesome_c404_page_id', $page_id, $path );

	if ( ! shawesome_c404_is_404_page( $page_id ) || 'publish' !== get_post_status( $page_id ) ) {
		return 0;
	}

	return shawesome_c404_translate( $page_id );
}
