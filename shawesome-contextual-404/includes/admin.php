<?php
/**
 * Admin: settings page under shawesome, the column of the 404 pages and the
 * URL test.
 *
 * @package Shawesome_Contextual_404
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/statistics.php';
require_once __DIR__ . '/shawesome-wordpress-admin/loader.php';

if ( is_multisite() ) {
	require_once __DIR__ . '/network.php';
}

/**
 * URL of the settings page.
 *
 * @param array $args Query arguments.
 * @return string
 */
function shawesome_c404_page_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=shawesome-c404' ) );
}

/**
 * Add the settings page to the shared "shawesome" menu. The lists of 404
 * pages and notices have no menu items of their own, they are reached by tabs.
 */
function shawesome_c404_admin_menu() {
	add_submenu_page(
		'shawesome',
		__( 'Contextual 404', 'shawesome-contextual-404' ),
		__( 'Contextual 404', 'shawesome-contextual-404' ),
		'manage_options',
		'shawesome-c404',
		'shawesome_c404_render_page'
	);
}
add_action( 'admin_menu', 'shawesome_c404_admin_menu' );

/**
 * Load the styles on the plugin page, the lists of 404 pages and
 * notices and the dashboards, and the script on the plugin page.
 */
function shawesome_c404_enqueue_assets() {
	global $plugin_page;

	$screen  = get_current_screen();
	$is_page = in_array( $plugin_page, array( 'shawesome-c404', 'shawesome-c404-network' ), true );
	$file    = dirname( __DIR__ ) . '/shawesome-contextual-404.php';

	if ( ! $is_page && ! ( $screen && in_array( $screen->id, array( 'edit-' . SHAWESOME_C404_POST_TYPE, 'edit-' . SHAWESOME_C404_NOTICE_POST_TYPE, 'dashboard', 'dashboard-network' ), true ) ) ) {
		return;
	}

	wp_enqueue_style( 'shawesome-c404-admin', plugins_url( 'includes/admin.css', $file ), array(), SHAWESOME_C404_VERSION );

	if ( $is_page ) {
		wp_enqueue_script( 'shawesome-c404-admin', plugins_url( 'includes/admin.js', $file ), array( 'jquery', 'jquery-ui-sortable', 'wp-a11y' ), SHAWESOME_C404_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'shawesome_c404_enqueue_assets' );

/**
 * Whether the current admin screen belongs to the 404 pages or notices.
 *
 * @return bool
 */
function shawesome_c404_is_post_type_screen() {
	$screen = get_current_screen();

	return $screen && in_array( $screen->post_type, shawesome_c404_own_post_types(), true );
}

/**
 * Keep the shawesome menu open on the screens of the 404 pages and notices.
 *
 * @param string $parent_file Parent menu item.
 * @return string
 */
function shawesome_c404_parent_file( $parent_file ) {
	return shawesome_c404_is_post_type_screen() ? 'shawesome' : $parent_file;
}
add_filter( 'parent_file', 'shawesome_c404_parent_file' );

/**
 * Highlight the menu item of the plugin on the screens of the 404 pages and notices.
 *
 * @param string|null $submenu_file Submenu item.
 * @return string|null
 */
function shawesome_c404_submenu_file( $submenu_file ) {
	return shawesome_c404_is_post_type_screen() ? 'shawesome-c404' : $submenu_file;
}
add_filter( 'submenu_file', 'shawesome_c404_submenu_file' );

/**
 * Number of 404 pages or notices, without the trash.
 *
 * @param string $post_type Post type.
 * @return int
 */
function shawesome_c404_count_pages( $post_type = SHAWESOME_C404_POST_TYPE ) {
	$counts = (array) wp_count_posts( $post_type );

	unset( $counts['trash'], $counts['auto-draft'] );

	return (int) array_sum( $counts );
}

/**
 * Render the plugin name and the version.
 */
function shawesome_c404_render_title() {
	?>
	<?php // Same text as the plugin name in the header, so it shares its translation. ?>
	<h1><?php esc_html_e( 'shawesome Contextual 404 – Different 404 Pages by Post Type and URL', 'shawesome-contextual-404' ); ?></h1>
	<?php /* translators: %s: version number of the plugin */ ?>
	<p class="sc404-version"><?php echo esc_html( sprintf( __( 'Version %s', 'shawesome-contextual-404' ), SHAWESOME_C404_VERSION ) ); ?></p>
	<?php
}

/**
 * Render the header of all tabs: plugin name, version and tabs.
 *
 * @param string $current Key of the current tab.
 */
function shawesome_c404_render_header( $current ) {
	$tabs    = array(
		'pages'    => array( __( '404 Pages', 'shawesome-contextual-404' ), admin_url( 'edit.php?post_type=' . SHAWESOME_C404_POST_TYPE ) ),
		'notices'  => array( __( 'Notices', 'shawesome-contextual-404' ), admin_url( 'edit.php?post_type=' . SHAWESOME_C404_NOTICE_POST_TYPE ) ),
		'settings' => array( __( 'Settings', 'shawesome-contextual-404' ), shawesome_c404_page_url() ),
		'log'      => array( __( '404 Log', 'shawesome-contextual-404' ), shawesome_c404_page_url( array( 'tab' => 'log' ) ) ),
		'faq'      => array( __( 'FAQ', 'shawesome-contextual-404' ), shawesome_c404_page_url( array( 'tab' => 'faq' ) ) ),
	);
	$counted = array(
		'pages'   => SHAWESOME_C404_POST_TYPE,
		'notices' => SHAWESOME_C404_NOTICE_POST_TYPE,
	);
	shawesome_c404_render_title();
	?>
	<nav class="nav-tab-wrapper sc404-tabs" aria-label="<?php esc_attr_e( 'Contextual 404', 'shawesome-contextual-404' ); ?>">
		<?php foreach ( $tabs as $key => $tab ) : ?>
			<a href="<?php echo esc_url( $tab[1] ); ?>" class="nav-tab<?php echo $key === $current ? ' nav-tab-active' : ''; ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>>
				<?php echo esc_html( $tab[0] ); ?>
				<?php if ( isset( $counted[ $key ] ) ) : ?>
					<span class="sc404-count"><?php echo esc_html( number_format_i18n( shawesome_c404_count_pages( $counted[ $key ] ) ) ); ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}

/**
 * Render the head of a card.
 *
 * @param string        $title       Title.
 * @param string        $description Description, may contain links.
 * @param callable|null $actions     Renders buttons on the right.
 */
function shawesome_c404_render_card_head( $title, $description = '', $actions = null ) {
	?>
	<div class="sc404-card__head">
		<div>
			<h2><?php echo esc_html( $title ); ?></h2>
			<?php if ( '' !== $description ) : ?>
				<p><?php echo wp_kses( $description, array( 'a' => array( 'href' => array() ) ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		if ( $actions ) {
			call_user_func( $actions );
		}
		?>
	</div>
	<?php
}

/**
 * Render the header and a hint above the list of 404 pages.
 */
function shawesome_c404_render_list_header() {
	$screen = get_current_screen();

	if ( ! $screen || 'edit-' . SHAWESOME_C404_POST_TYPE !== $screen->id ) {
		return;
	}
	?>
	<div class="wrap">
		<?php shawesome_c404_render_header( 'pages' ); ?>
		<p class="sc404-hint">
			<?php
			printf(
				/* translators: %s: link to the tab Settings */
				esc_html__( 'Your own content, shown instead of the 404 page of the theme. Where it applies is set under %s.', 'shawesome-contextual-404' ),
				'<a href="' . esc_url( shawesome_c404_page_url() ) . '">' . esc_html__( 'Settings', 'shawesome-contextual-404' ) . '</a>'
			);
			?>
		</p>
	</div>
	<?php
}
add_action( 'all_admin_notices', 'shawesome_c404_render_list_header' );

/**
 * Render the header and a hint above the list of notices.
 */
function shawesome_c404_render_notice_list_header() {
	$screen = get_current_screen();

	if ( ! $screen || 'edit-' . SHAWESOME_C404_NOTICE_POST_TYPE !== $screen->id ) {
		return;
	}
	?>
	<div class="wrap">
		<?php shawesome_c404_render_header( 'notices' ); ?>
		<p class="sc404-hint">
			<?php
			printf(
				/* translators: %s: link to the tab Settings */
				esc_html__( 'Your own short text for an archive that is shown instead of a 404 page. Leave out headings, the title of the archive is the main heading of the page. Where it applies is set under %s.', 'shawesome-contextual-404' ),
				'<a href="' . esc_url( shawesome_c404_page_url() ) . '">' . esc_html__( 'Settings', 'shawesome-contextual-404' ) . '</a>'
			);
			?>
		</p>
	</div>
	<?php
}
add_action( 'all_admin_notices', 'shawesome_c404_render_notice_list_header' );

/**
 * Where each 404 page and notice is used, according to the saved settings.
 *
 * @return array<int, string[]> 404 page or notice => labels.
 */
function shawesome_c404_page_usages() {
	$settings   = shawesome_c404_get_settings();
	$post_types = shawesome_c404_post_types();
	$usages     = array();

	foreach ( $settings['post_types'] as $name => $page ) {
		if ( isset( $post_types[ $name ] ) ) {
			$usages[ (int) $page ][] = $post_types[ $name ]->labels->name;
		}
	}

	foreach ( $settings['taxonomies'] as $name => $page ) {
		$usages[ (int) $page ][] = shawesome_c404_category_label( 'taxonomy:' . $name );
	}

	if ( $settings['fallback'] ) {
		$usages[ (int) $settings['fallback'] ][] = __( 'Default', 'shawesome-contextual-404' );
	}

	foreach ( $settings['terms'] as $rule ) {
		$usages[ (int) $rule['page'] ][] = shawesome_c404_category_label( 'term:' . $rule['term'] );
	}

	foreach ( $settings['paths'] as $rule ) {
		$usages[ (int) $rule['page'] ][] = 'regex' === $rule['type'] ? $rule['pattern'] : '/' . $rule['pattern'] . '/*';
	}

	return $usages;
}

/**
 * Add the column "Used for" to the lists of 404 pages and notices.
 *
 * @param string[] $columns Columns.
 * @return string[]
 */
function shawesome_c404_list_columns( $columns ) {
	$result = array();

	foreach ( $columns as $key => $label ) {
		$result[ $key ] = $label;
		if ( 'title' === $key ) {
			$result['shawesome_c404_usage'] = __( 'Used for', 'shawesome-contextual-404' );
		}
	}

	return $result;
}
add_filter( 'manage_' . SHAWESOME_C404_POST_TYPE . '_posts_columns', 'shawesome_c404_list_columns' );
add_filter( 'manage_' . SHAWESOME_C404_NOTICE_POST_TYPE . '_posts_columns', 'shawesome_c404_list_columns' );

/**
 * Render the column "Used for".
 *
 * @param string $column  Column.
 * @param int    $post_id 404 page or notice.
 */
function shawesome_c404_render_list_column( $column, $post_id ) {
	static $usages = null;

	if ( 'shawesome_c404_usage' !== $column ) {
		return;
	}

	if ( null === $usages ) {
		$usages = shawesome_c404_page_usages();
	}

	if ( empty( $usages[ $post_id ] ) ) {
		printf(
			'<span class="sc404-pill sc404-pill--warning">%s · <a href="%s">%s</a></span>',
			esc_html__( 'Not assigned', 'shawesome-contextual-404' ),
			esc_url( shawesome_c404_page_url() ),
			esc_html__( 'assign', 'shawesome-contextual-404' )
		);
		return;
	}

	foreach ( $usages[ $post_id ] as $label ) {
		echo '<span class="sc404-pill">' . esc_html( $label ) . '</span> ';
	}
}
add_action( 'manage_' . SHAWESOME_C404_POST_TYPE . '_posts_custom_column', 'shawesome_c404_render_list_column', 10, 2 );
add_action( 'manage_' . SHAWESOME_C404_NOTICE_POST_TYPE . '_posts_custom_column', 'shawesome_c404_render_list_column', 10, 2 );

/**
 * Leave out the month filter on the lists of 404 pages and notices, which are
 * few.
 *
 * @param bool   $disable   Whether to leave it out.
 * @param string $post_type Post type of the list.
 * @return bool
 */
function shawesome_c404_disable_months_dropdown( $disable, $post_type ) {
	return in_array( $post_type, shawesome_c404_own_post_types(), true ) ? true : $disable;
}
add_filter( 'disable_months_dropdown', 'shawesome_c404_disable_months_dropdown', 10, 2 );

/**
 * Render the FAQ: questions grouped by topic as cards that expand, and a
 * sidebar with help. The questions match the FAQ in readme.txt, plus which
 * 404 page a URL gets; the guide to good 404 pages is shorter there.
 */
function shawesome_c404_render_faq() {
	$test = shawesome_c404_page_url() . '#sc404-test-url';

	$plugin = function ( $slug, $name ) {
		return '<a href="' . esc_url( 'https://wordpress.org/plugins/' . $slug . '/' ) . '">' . esc_html( $name ) . '</a>';
	};

	$groups = array(
		array(
			'title' => __( 'Troubleshooting', 'shawesome-contextual-404' ),
			'desc'  => __( 'When the wrong 404 page appears', 'shawesome-contextual-404' ),
			'items' => array(
				array(
					'id'   => 'same-page',
					'q'    => __( 'Posts and pages show the same 404 page.', 'shawesome-contextual-404' ),
					'body' => array(
						sprintf(
							/* translators: 1: permalink structure, 2: example permalink structure */
							__( 'With the permalink structure %1$s they cannot be told apart, see “Which 404 page does a URL get?”. Use a prefix for posts, e.g. %2$s.', 'shawesome-contextual-404' ),
							'<code>/%postname%/</code>',
							'<code>/blog/%postname%/</code>'
						),
					),
				),
				array(
					'id'   => 'not-shown',
					'q'    => __( 'A 404 page is not shown.', 'shawesome-contextual-404' ),
					'body' => array( __( 'Only published 404 pages are shown. If an existing redirect applies to the URL, it takes precedence, see “Does it work with redirect plugins?”.', 'shawesome-contextual-404' ) ),
				),
				array(
					'id'     => 'term-rule',
					'q'      => __( 'A term rule does not apply.', 'shawesome-contextual-404' ),
					'body'   => array(
						sprintf(
							/* translators: 1: example URL of a category archive, 2: example product URL with category, 3: product base, 4: example product URL without category */
							__( 'A term rule applies when the term is part of the URL, e.g. %1$s, or %2$s with the product base %3$s, or when the requested post is known: in the trash, a draft, private, or deleted while “Remember the terms of deleted posts” was on. A URL such as %4$s does not contain the category.', 'shawesome-contextual-404' ),
							'<code>/product-category/mugs/xyz</code>',
							'<code>/shop/mugs/xyz</code>',
							'<code>/shop/%product_cat%/</code>',
							'<code>/product/blue-mug</code>'
						),
					),
					'action' => array(
						'url'  => $test,
						'text' => __( 'Test a URL', 'shawesome-contextual-404' ),
					),
				),
			),
		),
		array(
			'title' => __( 'How it works', 'shawesome-contextual-404' ),
			'desc'  => __( 'The order of the checks', 'shawesome-contextual-404' ),
			'items' => array(
				array(
					'id'     => 'order',
					'q'      => __( 'Which 404 page does a URL get?', 'shawesome-contextual-404' ),
					'body'   => array(
						__( 'For a request, the plugin checks in this order:', 'shawesome-contextual-404' ),
						array(
							__( '<strong>Path rules</strong> – a prefix or a regular expression, in the order you entered them.', 'shawesome-contextual-404' ),
							__( '<strong>Term rules</strong> – a term or one of its children in the URL, or the term of a remembered post, in the order you entered them.', 'shawesome-contextual-404' ),
							__( '<strong>Taxonomies</strong> – the archive of a taxonomy with a 404 page of its own.', 'shawesome-contextual-404' ),
							__( '<strong>Query vars</strong> – what the rewrite rules of WordPress recognized: a post type, a taxonomy of a post type, a date, or the post type of a remembered post.', 'shawesome-contextual-404' ),
							/* translators: %s: example URL prefix */
							sprintf( __( '<strong>URL prefixes</strong> – the rewrite slug or the archive of a post type, e.g. %s.', 'shawesome-contextual-404' ), '<code>/shop/</code>' ),
							__( '<strong>Parent pages</strong> – URLs below an existing page belong to the post type Pages.', 'shawesome-contextual-404' ),
							__( '<strong>Default</strong> – the page selected as the default, otherwise the 404 page of your theme.', 'shawesome-contextual-404' ),
						),
						sprintf(
							/* translators: %s: permalink structure */
							__( 'With the permalink structure %s, posts and pages both live in the root. A URL such as /xyz does not reveal what was requested, so the default applies.', 'shawesome-contextual-404' ),
							'<code>/%postname%/</code>'
						),
					),
					'action' => array(
						'url'  => $test,
						'text' => __( 'Test a URL', 'shawesome-contextual-404' ),
					),
				),
				array(
					'id'     => 'archive',
					'q'      => __( 'Can visitors see the archive instead of a 404 page?', 'shawesome-contextual-404' ),
					'body'   => array(
						__( 'Yes, for post types with an archive and for term rules. Create a notice in the tab “Notices” and select it in Settings under “Archive with notice”. The URL and the status 404 stay the same. If the archive is empty or the notice is not published, the default 404 page is shown.', 'shawesome-contextual-404' ),
						__( 'Posts and pages have no archive of this kind, but a term rule works for the categories of posts.', 'shawesome-contextual-404' ),
					),
					'action' => array(
						'url'  => admin_url( 'edit.php?post_type=' . SHAWESOME_C404_NOTICE_POST_TYPE ),
						'text' => __( 'Notices', 'shawesome-contextual-404' ),
					),
				),
				array(
					'id'   => 'deleted',
					'q'    => __( 'Which 404 page do deleted posts get?', 'shawesome-contextual-404' ),
					'body' => array( __( 'With “Remember the terms of deleted posts” turned on, the URL of a deleted post gets the 404 page of its terms and post type, also with the permalink structure /%postname%/. For posts in the trash, drafts and private posts nothing is stored. For published posts deleted permanently, a hash of the slug, the post type, the term IDs and the date are stored, no content. They can be deleted in Settings, optionally they are forgotten after 12 months. Turning it off deletes the stored data.', 'shawesome-contextual-404' ) ),
				),
			),
		),
		array(
			'title' => __( 'Good 404 pages', 'shawesome-contextual-404' ),
			'desc'  => __( 'Suggestions for the content', 'shawesome-contextual-404' ),
			'items' => array(
				array(
					'id'   => 'content',
					'q'    => __( 'What belongs on a 404 page?', 'shawesome-contextual-404' ),
					'body' => array(
						__( 'Suggestions, the most important first:', 'shawesome-contextual-404' ),
						array(
							__( '<strong>What happened</strong> – a clear heading and a short, friendly sentence, without technical terms and without blaming the visitor.', 'shawesome-contextual-404' ),
							__( '<strong>One clear next step</strong> – a button to the matching archive or the shop, plus a link to the home page.', 'shawesome-contextual-404' ),
							__( '<strong>Search</strong> – a search field for visitors who know what they are looking for.', 'shawesome-contextual-404' ),
							__( '<strong>Related content</strong> – the latest posts, products or events, matching the post type of the 404 page.', 'shawesome-contextual-404' ),
							__( '<strong>Categories</strong> – an overview for blogs and shops.', 'shawesome-contextual-404' ),
							__( '<strong>Contact</strong> – a link to the contact page for everyone who still does not find what they need.', 'shawesome-contextual-404' ),
						),
						__( 'Header, navigation and footer come from your theme, you only write the content.', 'shawesome-contextual-404' ),
					),
				),
				array(
					'id'   => 'blocks',
					'q'    => __( 'Which blocks and widgets can I use?', 'shawesome-contextual-404' ),
					'body' => array(
						__( 'Blocks of WordPress: “Buttons”, “Search”, “Query Loop” for posts of a certain post type, “Latest Posts”, “Categories List” and “Tag Cloud”. With WooCommerce also “Product Collection” and “Product Categories List”.', 'shawesome-contextual-404' ),
						__( 'In Elementor, there are the WordPress widgets “Search”, “Recent Posts” and “Categories”, among others.', 'shawesome-contextual-404' ),
					),
				),
				array(
					'id'   => 'examples',
					'q'    => __( 'What could it look like for a shop, a blog or events?', 'shawesome-contextual-404' ),
					'body' => array(
						__( '<strong>Shop:</strong> search, product categories, latest products. For products you no longer sell, the archive with a notice may help more than a 404 page: select a notice for the post type or the category in Settings.', 'shawesome-contextual-404' ),
						__( '<strong>Blog:</strong> search, latest posts, categories.', 'shawesome-contextual-404' ),
						__( '<strong>Events:</strong> a link to the archive, as the requested event may be over, and the next events if your events plugin has a block for them.', 'shawesome-contextual-404' ),
					),
				),
				array(
					'id'   => 'avoid',
					'q'    => __( 'What should I avoid?', 'shawesome-contextual-404' ),
					'body' => array( __( 'Redirecting every 404 error to the home page, hiding that the page is missing, media that play automatically and pop-ups. They leave visitors wondering what happened.', 'shawesome-contextual-404' ) ),
				),
				array(
					'id'     => 'check',
					'q'      => __( 'How do I check my 404 pages?', 'shawesome-contextual-404' ),
					'body'   => array( __( '“Test URL” shows which 404 page a URL gets. Look into the 404 Log from time to time: a URL that is requested often may need a redirect to its new address instead of a 404 page, e.g. with a redirect plugin.', 'shawesome-contextual-404' ) ),
					'action' => array(
						'url'  => $test,
						'text' => __( 'Test a URL', 'shawesome-contextual-404' ),
					),
				),
			),
		),
		array(
			'title' => __( 'Compatibility', 'shawesome-contextual-404' ),
			'desc'  => __( 'Networks, shops, other plugins and removal', 'shawesome-contextual-404' ),
			'items' => array(
				array(
					'id'   => 'multisite',
					'q'    => __( 'Does it work in a multisite network?', 'shawesome-contextual-404' ),
					'body' => array( __( 'Yes. Each site has its own 404 pages, rules and statistics. Activated for the network, the network admin shows a network log of all sites. On uninstall, the data of every site is removed.', 'shawesome-contextual-404' ) ),
				),
				array(
					'id'   => 'woocommerce',
					'q'    => __( 'Does it work with WooCommerce?', 'shawesome-contextual-404' ),
					'body' => array(
						sprintf(
							/* translators: %s: example product base */
							__( 'Yes. Missing products, product categories, tags, brands and attributes and URLs below the shop page get the 404 page of the post type Products, also with the product base %s. Each product taxonomy can have a 404 page of its own, and term rules give a product category its own 404 page, also for deleted products of the category. URLs below Cart, Checkout and My Account belong to Pages, like any URL below an existing page.', 'shawesome-contextual-404' ),
							'<code>/shop/%product_cat%/</code>'
						),
					),
				),
				array(
					'id'   => 'custom-types',
					'q'    => __( 'Does it work with custom post types and taxonomies, e.g. from ACF?', 'shawesome-contextual-404' ),
					'body' => array(
						sprintf(
							/* translators: %s: Advanced Custom Fields, a link to the plugin */
							__( 'Yes. Every public post type and taxonomy appears in Settings, whether it is registered in code, with %s or another plugin. Tested with post types and taxonomies of Advanced Custom Fields. Post types and taxonomies that are not public are not listed.', 'shawesome-contextual-404' ),
							$plugin( 'advanced-custom-fields', 'Advanced Custom Fields' )
						),
					),
				),
				array(
					'id'   => 'redirects',
					'q'    => __( 'Does it work with redirect plugins?', 'shawesome-contextual-404' ),
					'body' => array(
						sprintf(
							/* translators: 1: Redirection, 2: Rank Math SEO, 3: 404 to 301, each a link to the plugin */
							__( 'Yes. Redirects of other plugins take precedence over the 404 pages, and their 404 logs keep working, so an error can appear in both logs. Tested with %1$s, %2$s and %3$s, among others. If a plugin redirects every 404 error, e.g. to the home page, your 404 pages are never shown; “Settings” then usually shows a notice.', 'shawesome-contextual-404' ),
							$plugin( 'redirection', 'Redirection' ),
							$plugin( 'seo-by-rank-math', 'Rank Math SEO' ),
							$plugin( '404-to-301', '404 to 301' )
						),
					),
				),
				array(
					'id'   => 'seo',
					'q'    => __( 'Does it work with SEO plugins?', 'shawesome-contextual-404' ),
					'body' => array(
						sprintf(
							/* translators: 1: Yoast SEO, 2: Rank Math SEO, 3: All in One SEO, each a link to the plugin */
							__( 'Tested with %1$s, %2$s and %3$s: the 404 pages are not in their sitemaps, and the error page, also an archive with notice, gets their title for a 404 error, noindex and no canonical URL.', 'shawesome-contextual-404' ),
							$plugin( 'wordpress-seo', 'Yoast SEO' ),
							$plugin( 'seo-by-rank-math', 'Rank Math SEO' ),
							$plugin( 'all-in-one-seo-pack', 'All in One SEO' )
						),
					),
				),
				array(
					'id'   => 'uninstall',
					'q'    => __( 'What happens on uninstall?', 'shawesome-contextual-404' ),
					'body' => array( __( 'The settings, all 404 pages and notices, the statistics and the remembered deleted posts are deleted.', 'shawesome-contextual-404' ) ),
				),
			),
		),
	);

	$allowed = array(
		'strong' => array(),
		'code'   => array(),
		'a'      => array( 'href' => true ),
	);
	?>
	<div class="sc404-faq">
		<div class="sc404-faq__groups">
			<?php foreach ( $groups as $g => $group ) : ?>
				<section class="sc404-faq__group">
					<header>
						<h2><?php echo esc_html( $group['title'] ); ?></h2>
						<span><?php echo esc_html( $group['desc'] ); ?></span>
					</header>
					<?php foreach ( $group['items'] as $i => $item ) : ?>
						<details class="sc404-faq__item" id="faq-<?php echo esc_attr( $item['id'] ); ?>"<?php echo 0 === $g && 0 === $i ? ' open' : ''; ?>>
							<summary><span class="sc404-faq__icon" aria-hidden="true"></span><span class="sc404-faq__q"><?php echo esc_html( $item['q'] ); ?></span></summary>
							<div class="sc404-faq__body">
								<?php foreach ( $item['body'] as $block ) : ?>
									<?php if ( is_array( $block ) ) : ?>
										<ol>
											<?php foreach ( $block as $step ) : ?>
												<li><?php echo wp_kses( $step, $allowed ); ?></li>
											<?php endforeach; ?>
										</ol>
									<?php else : ?>
										<p><?php echo wp_kses( $block, $allowed ); ?></p>
									<?php endif; ?>
								<?php endforeach; ?>
								<?php if ( ! empty( $item['action'] ) ) : ?>
									<a href="<?php echo esc_url( $item['action']['url'] ); ?>"><?php echo esc_html( $item['action']['text'] ); ?> &rarr;</a>
								<?php endif; ?>
							</div>
						</details>
					<?php endforeach; ?>
				</section>
			<?php endforeach; ?>
		</div>

		<aside class="sc404-faq__help">
			<h2><?php esc_html_e( 'Need more help?', 'shawesome-contextual-404' ); ?></h2>
			<p><?php esc_html_e( 'The field “Test URL” below the path rules shows which 404 page a URL would get, with the values not yet saved.', 'shawesome-contextual-404' ); ?></p>
			<a class="button button-primary" href="<?php echo esc_url( $test ); ?>"><?php esc_html_e( 'Test a URL', 'shawesome-contextual-404' ); ?></a>
			<a href="https://wordpress.org/support/plugin/shawesome-contextual-404/"><?php esc_html_e( 'Support forum', 'shawesome-contextual-404' ); ?></a>
		</aside>
	</div>
	<?php
}

/**
 * Add a "Settings" link to the plugin row in Plugins.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function shawesome_c404_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( shawesome_c404_page_url() ) . '">' . esc_html__( 'Settings', 'shawesome-contextual-404' ) . '</a>' );

	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/shawesome-contextual-404.php' ), 'shawesome_c404_action_links' );

/**
 * Link the plugin on the start page of the shared admin to its page: the
 * network log in the network admin, the settings page elsewhere.
 *
 * @param array<string, string> $pages Plugin file => page slug.
 * @return array<string, string>
 */
function shawesome_c404_admin_pages( $pages ) {
	$pages[ plugin_basename( dirname( __DIR__ ) . '/shawesome-contextual-404.php' ) ] = is_network_admin() ? 'shawesome-c404-network' : 'shawesome-c404';

	return $pages;
}
add_filter( 'shawesome_admin_pages', 'shawesome_c404_admin_pages' );

/**
 * Facts and warnings on the card of the plugin on the start page of the
 * shared admin: the default 404 page, the assignments and the 404 errors of
 * this month. Only in the admin of a site; the network admin would need a
 * query per site.
 *
 * @param array<string, array> $cards Plugin file => facts and warnings.
 * @return array<string, array>
 */
function shawesome_c404_admin_status( $cards ) {
	if ( is_network_admin() ) {
		return $cards;
	}

	$settings = shawesome_c404_get_settings();
	$facts    = array();
	$warnings = array();

	$facts[] = array(
		__( 'Default', 'shawesome-contextual-404' ),
		$settings['fallback'] ? get_the_title( $settings['fallback'] ) : __( 'Theme 404 page', 'shawesome-contextual-404' ),
	);

	$rules = array();
	$count = count( $settings['post_types'] );
	if ( $count ) {
		/* translators: %d: number of post types with their own 404 page */
		$rules[] = sprintf( _n( '%d post type', '%d post types', $count, 'shawesome-contextual-404' ), $count );
	}
	$count = count( $settings['taxonomies'] );
	if ( $count ) {
		/* translators: %d: number of taxonomies with their own 404 page */
		$rules[] = sprintf( _n( '%d taxonomy', '%d taxonomies', $count, 'shawesome-contextual-404' ), $count );
	}
	$count = count( $settings['paths'] );
	if ( $count ) {
		/* translators: %d: number of path rules */
		$rules[] = sprintf( _n( '%d path rule', '%d path rules', $count, 'shawesome-contextual-404' ), $count );
	}
	$count = count( $settings['terms'] );
	if ( $count ) {
		/* translators: %d: number of term rules */
		$rules[] = sprintf( _n( '%d term rule', '%d term rules', $count, 'shawesome-contextual-404' ), $count );
	}
	if ( $rules ) {
		$facts[] = array( __( 'Rules', 'shawesome-contextual-404' ), implode( ', ', $rules ) );
	}

	if ( $settings['logging'] ) {
		$hits    = array_sum( wp_list_pluck( shawesome_c404_get_categories( (int) key( shawesome_c404_months() ) ), 'hits' ) );
		$facts[] = array( __( 'This month', 'shawesome-contextual-404' ), number_format_i18n( $hits ) . ' ' . __( '404 errors', 'shawesome-contextual-404' ) );
	} else {
		$facts[] = array( __( '404 Log', 'shawesome-contextual-404' ), __( 'Off', 'shawesome-contextual-404' ) );
	}

	$redirect_target = shawesome_c404_redirect_target();
	if ( $redirect_target ) {
		/* translators: %s: URL that 404 errors are redirected to. */
		$warnings[] = array( sprintf( __( 'Another plugin redirects 404 errors to %s.', 'shawesome-contextual-404' ), $redirect_target ), __( 'Settings', 'shawesome-contextual-404' ), shawesome_c404_page_url() );
	} elseif ( ! $settings['fallback'] && ! $rules ) {
		$warnings[] = array( __( 'No 404 page assigned yet.', 'shawesome-contextual-404' ), __( 'Set up', 'shawesome-contextual-404' ), shawesome_c404_page_url() );
	}

	$cards[ plugin_basename( dirname( __DIR__ ) . '/shawesome-contextual-404.php' ) ] = array(
		'facts'    => $facts,
		'warnings' => $warnings,
	);

	return $cards;
}
add_filter( 'shawesome_admin_status', 'shawesome_c404_admin_status' );

/**
 * Sanitize a posted path rule.
 *
 * Regular expressions are stored as entered, since sanitize_text_field()
 * would alter them; only invalid UTF-8 and the delimiter are removed.
 *
 * @param array $rule Posted rule.
 * @return array|null Rule, null if it is empty or invalid.
 */
function shawesome_c404_sanitize_path_rule( $rule ) {
	$type    = isset( $rule['type'] ) && 'regex' === $rule['type'] ? 'regex' : 'prefix';
	$pattern = isset( $rule['pattern'] ) ? (string) $rule['pattern'] : '';
	$page    = isset( $rule['page'] ) ? absint( $rule['page'] ) : 0;

	if ( 'regex' === $type ) {
		$pattern = trim( str_replace( array( "\0", "\x01" ), '', wp_check_invalid_utf8( $pattern, true ) ) );
		$valid   = shawesome_c404_regex_is_valid( $pattern );
	} else {
		$pattern = strtolower( trim( rawurldecode( sanitize_text_field( $pattern ) ), '/' ) );
		$valid   = true;
	}

	if ( '' === $pattern || ! $valid || ! shawesome_c404_is_404_page( $page ) ) {
		return null;
	}

	return array(
		'type'    => $type,
		'pattern' => $pattern,
		'page'    => $page,
	);
}

/**
 * Term of a posted term rule, entered by taxonomy and slug.
 *
 * @param array $rule Posted rule.
 * @return WP_Term|null Null if the term does not exist.
 */
function shawesome_c404_term_of_rule( $rule ) {
	$taxonomy = isset( $rule['taxonomy'] ) ? sanitize_key( $rule['taxonomy'] ) : '';
	$slug     = isset( $rule['slug'] ) ? sanitize_title( (string) $rule['slug'] ) : '';
	$term     = '' !== $slug && array_key_exists( $taxonomy, shawesome_c404_taxonomies() ) ? get_term_by( 'slug', $slug, $taxonomy ) : false;

	return $term instanceof WP_Term ? $term : null;
}

/**
 * Sanitize a posted term rule. The term is entered by its slug and stored by
 * its ID, so that renaming it keeps the rule.
 *
 * @param array $rule Posted rule.
 * @return array|null Rule, null if the term does not exist or the 404 page or
 *                    notice is missing.
 */
function shawesome_c404_sanitize_term_rule( $rule ) {
	$term = shawesome_c404_term_of_rule( $rule );
	$page = isset( $rule['page'] ) ? absint( $rule['page'] ) : 0;

	if ( ! $term || ( ! shawesome_c404_is_404_page( $page ) && ! shawesome_c404_is_notice( $page ) ) ) {
		return null;
	}

	return array(
		'taxonomy' => $term->taxonomy,
		'term'     => $term->term_id,
		'page'     => $page,
	);
}

/**
 * Sanitize the posted settings. Rows of the path rules arrive in the order of
 * the form, under keys that only tell them apart.
 *
 * @param array $posted Unslashed form data.
 * @return array{0: array, 1: bool} Settings, and whether a rule with a pattern
 *                                  or a term was removed.
 */
function shawesome_c404_sanitize_settings( $posted ) {
	$posted_types = isset( $posted['post_types'] ) ? (array) $posted['post_types'] : array();
	$posted_taxes = isset( $posted['taxonomies'] ) ? (array) $posted['taxonomies'] : array();
	$posted_paths = isset( $posted['paths'] ) ? (array) $posted['paths'] : array();
	$posted_terms = isset( $posted['terms'] ) ? (array) $posted['terms'] : array();
	$fallback     = isset( $posted['fallback'] ) ? absint( $posted['fallback'] ) : 0;

	$post_types = array();
	foreach ( shawesome_c404_post_types() as $name => $object ) {
		$page = isset( $posted_types[ $name ] ) ? absint( $posted_types[ $name ] ) : 0;
		if ( shawesome_c404_is_404_page( $page ) || ( $object->has_archive && shawesome_c404_is_notice( $page ) ) ) {
			$post_types[ $name ] = $page;
		}
	}

	$taxonomies = array();
	foreach ( array_keys( shawesome_c404_taxonomies() ) as $name ) {
		$page = isset( $posted_taxes[ $name ] ) ? absint( $posted_taxes[ $name ] ) : 0;
		if ( shawesome_c404_is_404_page( $page ) ) {
			$taxonomies[ $name ] = $page;
		}
	}

	$paths   = array();
	$removed = false;
	foreach ( $posted_paths as $posted_rule ) {
		$posted_rule = (array) $posted_rule;
		$rule        = shawesome_c404_sanitize_path_rule( $posted_rule );

		if ( $rule ) {
			$paths[] = $rule;
		} elseif ( ! empty( $posted_rule['pattern'] ) ) {
			$removed = true;
		}
	}

	$terms = array();
	foreach ( $posted_terms as $posted_rule ) {
		$posted_rule = (array) $posted_rule;
		$rule        = shawesome_c404_sanitize_term_rule( $posted_rule );

		if ( $rule ) {
			$terms[] = $rule;
		} elseif ( ! empty( $posted_rule['slug'] ) ) {
			$removed = true;
		}
	}

	$settings = array(
		'post_types' => $post_types,
		'taxonomies' => $taxonomies,
		'fallback'   => shawesome_c404_is_404_page( $fallback ) ? $fallback : 0,
		'paths'      => $paths,
		'terms'      => $terms,
		'remember'   => ! empty( $posted['remember'] ),
		'expire'     => ! empty( $posted['expire'] ),
		'logging'    => ! empty( $posted['logging'] ),
	);

	return array( $settings, $removed );
}

/**
 * Save the settings (posted to admin-post.php?action=shawesome_c404_save).
 */
function shawesome_c404_save_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'shawesome-contextual-404' ) );
	}
	check_admin_referer( 'shawesome_c404_save' );

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in shawesome_c404_sanitize_settings().
	list( $settings, $removed ) = shawesome_c404_sanitize_settings( wp_unslash( $_POST ) );

	update_option( SHAWESOME_C404_OPTION, $settings );
	shawesome_c404_update_removed_table( $settings['remember'] );
	shawesome_c404_expire_removed();

	wp_safe_redirect( shawesome_c404_page_url( array( 'updated' => $removed ? 'invalid' : 'settings' ) ) );
	exit;
}
add_action( 'admin_post_shawesome_c404_save', 'shawesome_c404_save_settings' );

/**
 * Delete the statistics (posted to admin-post.php?action=shawesome_c404_clear_log).
 */
function shawesome_c404_clear_statistics() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'shawesome-contextual-404' ) );
	}
	check_admin_referer( 'shawesome_c404_clear_log' );

	shawesome_c404_clear_log();

	wp_safe_redirect(
		shawesome_c404_page_url(
			array(
				'tab'     => 'log',
				'updated' => 'cleared',
			)
		)
	);
	exit;
}
add_action( 'admin_post_shawesome_c404_clear_log', 'shawesome_c404_clear_statistics' );

/**
 * Forget the remembered deleted posts (posted to
 * admin-post.php?action=shawesome_c404_clear_removed).
 */
function shawesome_c404_clear_removed_posts() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'shawesome-contextual-404' ) );
	}
	check_admin_referer( 'shawesome_c404_clear_removed', 'shawesome_c404_removed_nonce' );

	if ( shawesome_c404_get_settings()['remember'] ) {
		shawesome_c404_clear_removed();
	}

	wp_safe_redirect( shawesome_c404_page_url( array( 'updated' => 'removed' ) ) );
	exit;
}
add_action( 'admin_post_shawesome_c404_clear_removed', 'shawesome_c404_clear_removed_posts' );

/**
 * Describe which 404 page a URL gets: the same resolver as on the front end,
 * with the given settings. The URL is assumed to be a 404.
 *
 * @param string $url      URL or path.
 * @param array  $settings Settings, see shawesome_c404_get_settings().
 * @return string Not escaped.
 */
function shawesome_c404_describe_url( $url, $settings ) {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

	if ( 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}

	$request  = shawesome_c404_normalize_path( $path );
	$segment  = strtok( $request, '/' );
	$language = false !== $segment && in_array( $segment, array_map( 'strtolower', shawesome_c404_languages() ), true ) ? $segment : '';
	$vars     = shawesome_c404_query_vars_from_path( $request );
	$match    = shawesome_c404_find_match( shawesome_c404_strip_language( $request, $language ), $vars, $settings );
	// Without a language prefix, the URL is in the default language.
	$language = '' !== $language ? $language : shawesome_c404_default_language();

	if ( $match['notice'] && shawesome_c404_archive_has_posts( $match['archive'], isset( $vars['paged'] ) ? (int) $vars['paged'] : 0 ) ) {
		/* translators: %s: title of the notice */
		$page = sprintf( __( 'Archive with notice: %s', 'shawesome-contextual-404' ), get_the_title( shawesome_c404_translate( $match['notice'], $language ) ) );
	} else {
		$page = $match['page'] ? get_the_title( shawesome_c404_translate( $match['page'], $language ) ) : __( 'Theme 404 page', 'shawesome-contextual-404' );
	}

	return sprintf(
		/* translators: 1: category such as "Posts" or "Rule: shop", 2: title of the 404 page or "Archive with notice: Sold out" */
		__( '%1$s → %2$s', 'shawesome-contextual-404' ),
		shawesome_c404_category_label( $match['category'] ),
		$page
	);
}

/**
 * Whether a page of an archive has published posts. An empty one is not shown.
 *
 * @param array $archive Query vars of the archive.
 * @param int   $paged   Page number, 0 for the first page.
 * @return bool
 */
function shawesome_c404_archive_has_posts( $archive, $paged ) {
	$query = new WP_Query(
		$archive + array(
			'post_status'   => 'publish',
			'paged'         => $paged,
			'fields'        => 'ids',
			'no_found_rows' => true,
		)
	);

	return $query->have_posts();
}

/**
 * Test a URL against the unsaved settings and check the regular expressions
 * (AJAX action shawesome_c404_test, posted with the settings form).
 */
function shawesome_c404_ajax_test() {
	check_ajax_referer( 'shawesome_c404_save' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in shawesome_c404_sanitize_settings().
	list( $settings ) = shawesome_c404_sanitize_settings( wp_unslash( $_POST ) );

	$invalid = array(
		'paths' => array(),
		'terms' => array(),
	);
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only type and pattern are read, the pattern is not output.
	foreach ( isset( $_POST['paths'] ) ? (array) wp_unslash( $_POST['paths'] ) : array() as $key => $rule ) {
		if ( isset( $rule['type'], $rule['pattern'] ) && 'regex' === $rule['type'] && '' !== $rule['pattern'] && ! shawesome_c404_regex_is_valid( (string) $rule['pattern'] ) ) {
			$invalid['paths'][] = (string) $key;
		}
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in shawesome_c404_term_of_rule(), only the key is output.
	foreach ( isset( $_POST['terms'] ) ? (array) wp_unslash( $_POST['terms'] ) : array() as $key => $rule ) {
		if ( ! empty( $rule['slug'] ) && ! shawesome_c404_term_of_rule( (array) $rule ) ) {
			$invalid['terms'][] = (string) $key;
		}
	}

	// A path without a leading slash would be taken for a host, see admin.js.
	$url = isset( $_POST['test_url'] ) ? sanitize_url( wp_unslash( $_POST['test_url'] ) ) : '';

	wp_send_json_success(
		array(
			'result'  => '' === $url ? '' : shawesome_c404_describe_url( $url, $settings ),
			'invalid' => $invalid,
		)
	);
}
add_action( 'wp_ajax_shawesome_c404_test', 'shawesome_c404_ajax_test' );

/**
 * Render a selection of the 404 pages and, where an archive can be shown, the
 * notices.
 *
 * @param string    $name     Field name.
 * @param int       $selected Selected page.
 * @param WP_Post[] $pages    404 pages.
 * @param string    $none     Label of the empty option.
 * @param string    $label    Accessible name, empty if a label element names it.
 * @param string    $id       ID, empty for none.
 * @param WP_Post[] $notices  Notices.
 */
function shawesome_c404_render_select( $name, $selected, $pages, $none, $label = '', $id = '', $notices = array() ) {
	$groups = array(
		__( '404 page', 'shawesome-contextual-404' ) => $pages,
		__( 'Archive with notice', 'shawesome-contextual-404' ) => $notices,
	);
	?>
	<select name="<?php echo esc_attr( $name ); ?>"<?php echo $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?><?php echo $label ? ' aria-label="' . esc_attr( $label ) . '"' : ''; ?>>
		<option value="0"><?php echo esc_html( $none ); ?></option>
		<?php foreach ( array_filter( $groups ) as $group => $posts ) : ?>
			<?php if ( $notices ) : ?>
				<optgroup label="<?php echo esc_attr( $group ); ?>">
			<?php endif; ?>
			<?php foreach ( $posts as $post ) : ?>
				<option value="<?php echo esc_attr( (string) $post->ID ); ?>" <?php selected( $selected, $post->ID ); ?>><?php echo esc_html( get_the_title( $post ) ); ?></option>
			<?php endforeach; ?>
			<?php if ( $notices ) : ?>
				</optgroup>
			<?php endif; ?>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Render a row of the path rules.
 *
 * @param string    $key   Key that tells the row apart, or a placeholder in the template.
 * @param array     $rule  Path rule.
 * @param WP_Post[] $pages 404 pages.
 */
function shawesome_c404_render_path_rule( $key, $rule, $pages ) {
	$name     = 'paths[' . $key . ']';
	$is_regex = 'regex' === $rule['type'];
	?>
	<li class="sc404-rule<?php echo $is_regex ? ' is-regex' : ''; ?>" data-key="<?php echo esc_attr( $key ); ?>">
		<?php shawesome_c404_render_rule_handle(); ?>
		<fieldset class="sc404-segment">
			<legend class="screen-reader-text"><?php esc_html_e( 'Type', 'shawesome-contextual-404' ); ?></legend>
			<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[type]" value="prefix" <?php checked( ! $is_regex ); ?>><span><?php esc_html_e( 'Prefix', 'shawesome-contextual-404' ); ?></span></label>
			<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[type]" value="regex" <?php checked( $is_regex ); ?>><span><?php esc_html_e( 'Regex', 'shawesome-contextual-404' ); ?></span></label>
		</fieldset>
		<span class="sc404-pattern">
			<span class="sc404-pattern__slash" aria-hidden="true">/</span>
			<input type="text" class="code" name="<?php echo esc_attr( $name ); ?>[pattern]" value="<?php echo esc_attr( $rule['pattern'] ); ?>" placeholder="<?php echo esc_attr( $is_regex ? '^/(sale|offers)/' : 'shop/sale' ); ?>" aria-label="<?php esc_attr_e( 'Pattern', 'shawesome-contextual-404' ); ?>" aria-invalid="false">
		</span>
		<?php shawesome_c404_render_select( $name . '[page]', (int) $rule['page'], $pages, __( 'Select page…', 'shawesome-contextual-404' ), __( '404 page', 'shawesome-contextual-404' ) ); ?>
		<?php shawesome_c404_render_rule_actions(); ?>
		<span class="sc404-rule__error" id="<?php echo esc_attr( 'sc404-paths-error-' . $key ); ?>" hidden><?php esc_html_e( 'Invalid regular expression.', 'shawesome-contextual-404' ); ?></span>
	</li>
	<?php
}

/**
 * Render a row of the term rules.
 *
 * @param string    $key        Key that tells the row apart, or a placeholder in the template.
 * @param array     $rule       Term rule.
 * @param WP_Post[] $pages      404 pages.
 * @param string[]  $taxonomies Labels by taxonomy.
 * @param WP_Post[] $notices    Notices.
 */
function shawesome_c404_render_term_rule( $key, $rule, $pages, $taxonomies, $notices ) {
	$name = 'terms[' . $key . ']';
	$term = $rule['term'] ? get_term( (int) $rule['term'], $rule['taxonomy'] ) : null;
	?>
	<li class="sc404-rule sc404-rule--term" data-key="<?php echo esc_attr( $key ); ?>">
		<?php shawesome_c404_render_rule_handle(); ?>
		<select name="<?php echo esc_attr( $name ); ?>[taxonomy]" aria-label="<?php esc_attr_e( 'Taxonomy', 'shawesome-contextual-404' ); ?>">
			<?php foreach ( $taxonomies as $taxonomy => $label ) : ?>
				<option value="<?php echo esc_attr( $taxonomy ); ?>" <?php selected( $rule['taxonomy'], $taxonomy ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<span class="sc404-pattern">
			<input type="text" class="code" name="<?php echo esc_attr( $name ); ?>[slug]" value="<?php echo esc_attr( $term instanceof WP_Term ? $term->slug : '' ); ?>" placeholder="mugs" aria-label="<?php esc_attr_e( 'Slug of the term', 'shawesome-contextual-404' ); ?>" aria-invalid="false">
		</span>
		<?php shawesome_c404_render_select( $name . '[page]', (int) $rule['page'], $pages, __( 'Select…', 'shawesome-contextual-404' ), __( '404 page or notice', 'shawesome-contextual-404' ), '', $notices ); ?>
		<?php shawesome_c404_render_rule_actions(); ?>
		<span class="sc404-rule__error" id="<?php echo esc_attr( 'sc404-terms-error-' . $key ); ?>" hidden><?php esc_html_e( 'Unknown term in this taxonomy.', 'shawesome-contextual-404' ); ?></span>
	</li>
	<?php
}

/**
 * Render the drag handle and the number of a rule.
 */
function shawesome_c404_render_rule_handle() {
	?>
	<span class="dashicons dashicons-menu sc404-handle" title="<?php esc_attr_e( 'Drag to sort', 'shawesome-contextual-404' ); ?>" aria-hidden="true"></span>
	<span class="sc404-rule__number" aria-hidden="true"></span>
	<?php
}

/**
 * Render the buttons of a rule: move up, move down, remove.
 */
function shawesome_c404_render_rule_actions() {
	?>
	<span class="sc404-rule__actions">
		<button type="button" class="button sc404-icon sc404-up" aria-label="<?php esc_attr_e( 'Move up', 'shawesome-contextual-404' ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
		<button type="button" class="button sc404-icon sc404-down" aria-label="<?php esc_attr_e( 'Move down', 'shawesome-contextual-404' ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
		<button type="button" class="button sc404-icon sc404-remove" aria-label="<?php esc_attr_e( 'Remove', 'shawesome-contextual-404' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
	</span>
	<?php
}

/**
 * Render the tab selected with ?tab= and the result of the last action.
 */
function shawesome_c404_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$updated = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : '';
	// phpcs:enable

	if ( ! in_array( $tab, array( 'log', 'faq' ), true ) ) {
		$tab = 'settings';
	}

	$notices = array(
		'settings' => array( 'success', __( 'Settings saved.', 'shawesome-contextual-404' ) ),
		'invalid'  => array( 'warning', __( 'Settings saved. Rules with an invalid regular expression, an unknown term or without a 404 page were removed.', 'shawesome-contextual-404' ) ),
		'cleared'  => array( 'success', __( 'Statistics deleted.', 'shawesome-contextual-404' ) ),
		'removed'  => array( 'success', __( 'Remembered deleted posts deleted.', 'shawesome-contextual-404' ) ),
	);
	?>
	<div class="wrap sc404-wrap">
		<?php shawesome_c404_render_header( $tab ); ?>
		<?php if ( isset( $notices[ $updated ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notices[ $updated ][0] ); ?> is-dismissible"><p><?php echo esc_html( $notices[ $updated ][1] ); ?></p></div>
		<?php endif; ?>
		<?php
		if ( 'log' === $tab ) {
			shawesome_c404_render_log();
		} elseif ( 'faq' === $tab ) {
			shawesome_c404_render_faq();
		} else {
			shawesome_c404_render_settings( 'settings' === $updated || 'invalid' === $updated );
		}
		?>
	</div>
	<?php
}

/**
 * Where another plugin redirects 404 errors to, found by a request to a URL
 * that does not exist. Cached for an hour.
 *
 * @return string Redirect target, empty if 404 errors are not redirected or
 *                the request failed.
 */
function shawesome_c404_redirect_target() {
	$target = get_transient( 'shawesome_c404_redirect_target' );

	if ( false !== $target ) {
		return $target;
	}

	$response = wp_remote_get(
		home_url( '/' . SHAWESOME_C404_CHECK_PATH . strtolower( wp_generate_password( 12, false ) ) ),
		array(
			'redirection' => 0,
			'timeout'     => 5,
			/** This filter is documented in wp-includes/class-wp-http-streams.php */
			'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
		)
	);

	$code     = (int) wp_remote_retrieve_response_code( $response );
	$location = wp_remote_retrieve_header( $response, 'location' );
	$target   = $code >= 300 && $code < 400 ? (string) ( is_array( $location ) ? end( $location ) : $location ) : '';

	set_transient( 'shawesome_c404_redirect_target', $target, HOUR_IN_SECONDS );

	return $target;
}

/**
 * Render the settings.
 *
 * A rule and a test URL can be handed over with ?rule= and ?test= (from the
 * log); they are added to the form unsaved.
 *
 * @param bool $saved Whether the settings were just saved.
 */
function shawesome_c404_render_settings( $saved ) {
	$settings = shawesome_c404_get_settings();
	$query    = array(
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => 'title',
		'order'       => 'ASC',
		'lang'        => '', // Polylang: every language, translations are resolved on output.
	);
	$pages    = get_posts( array( 'post_type' => SHAWESOME_C404_POST_TYPE ) + $query );
	$notices  = get_posts( array( 'post_type' => SHAWESOME_C404_NOTICE_POST_TYPE ) + $query );

	$descriptions = array(
		'post' => __( 'Categories, tags, date archives and post URLs the permalink structure identifies, e.g. /2026/10/xyz.', 'shawesome-contextual-404' ),
		'page' => __( 'URLs below an existing page, e.g. /about/xyz.', 'shawesome-contextual-404' ),
	);

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only, the form is not saved by it.
	$prefill_rule = isset( $_GET['rule'] ) ? sanitize_text_field( wp_unslash( $_GET['rule'] ) ) : '';
	$prefill_test = isset( $_GET['test'] ) ? sanitize_text_field( wp_unslash( $_GET['test'] ) ) : '';
	// phpcs:enable

	$empty_rule = array(
		'type'    => 'prefix',
		'pattern' => '',
		'page'    => 0,
	);

	// Each taxonomy is listed under the first of its post types.
	$post_types      = shawesome_c404_post_types();
	$taxonomies      = shawesome_c404_taxonomies();
	$type_taxonomies = array();
	$taxonomy_labels = array();
	foreach ( $taxonomies as $name => $taxonomy ) {
		$types = array_values( array_intersect( $taxonomy->object_type, array_keys( $post_types ) ) );

		$type_taxonomies[ $types[0] ][ $name ] = $types;
		/* translators: 1: taxonomy, e.g. Categories, 2: post type, e.g. Posts */
		$taxonomy_labels[ $name ] = sprintf( __( '%1$s (%2$s)', 'shawesome-contextual-404' ), $taxonomy->labels->name, $post_types[ $types[0] ]->labels->name );
	}

	$empty_term_rule = array(
		'taxonomy' => '',
		'term'     => 0,
		'page'     => 0,
	);

	$redirect_target = shawesome_c404_redirect_target();
	?>
	<?php if ( $redirect_target ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php
			printf(
				/* translators: %s: URL that 404 errors are redirected to. */
				esc_html__( 'Another plugin redirects 404 errors to %s. Your 404 pages are not shown and the errors are not counted.', 'shawesome-contextual-404' ),
				'<code>' . esc_html( $redirect_target ) . '</code>'
			);
			?>
		</p></div>
	<?php endif; ?>
	<?php if ( ! $pages ) : ?>
		<div class="notice notice-info inline"><p>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . SHAWESOME_C404_POST_TYPE ) ); ?>"><?php esc_html_e( 'Create your first 404 page', 'shawesome-contextual-404' ); ?></a>
		</p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=shawesome_c404_save' ) ); ?>" id="sc404-settings" autocomplete="off" data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-prefill-rule="<?php echo esc_attr( $prefill_rule ); ?>" data-moved="<?php /* translators: 1: new position of a rule, 2: number of rules */ echo esc_attr( __( 'Rule moved to position %1$s of %2$s.', 'shawesome-contextual-404' ) ); ?>">
		<?php wp_nonce_field( 'shawesome_c404_save' ); ?>

		<section class="sc404-card">
			<?php shawesome_c404_render_card_head( __( '1 · By post type', 'shawesome-contextual-404' ), __( 'Applies to URLs below the URL prefix, the archive and the taxonomies of a post type. A taxonomy can have a 404 page of its own for its archives. For a post type with an archive, a notice can be selected instead: visitors then see the archive with the notice, or the default 404 page if the archive is empty.', 'shawesome-contextual-404' ) ); ?>
			<div class="sc404-types">
				<div class="sc404-type-group">
					<div class="sc404-type">
						<div>
							<label for="sc404-type-fallback"><?php esc_html_e( 'Default', 'shawesome-contextual-404' ); ?></label>
							<p><?php esc_html_e( 'Everything that cannot be assigned to a post type – with the permalink structure /%postname%/ e.g. /xyz.', 'shawesome-contextual-404' ); ?></p>
						</div>
						<?php shawesome_c404_render_select( 'fallback', (int) $settings['fallback'], $pages, __( 'Theme 404 page', 'shawesome-contextual-404' ), '', 'sc404-type-fallback' ); ?>
					</div>
				</div>
				<?php
				$prefixes = shawesome_c404_post_type_prefixes();
				foreach ( $post_types as $name => $object ) :
					$prefix = array_search( $name, $prefixes, true );
					if ( isset( $descriptions[ $name ] ) ) {
						$description = $descriptions[ $name ];
					} elseif ( false !== $prefix ) {
						/* translators: %s: URL prefix of the post type, e.g. events. */
						$description = sprintf( __( 'URLs below the URL prefix, the archive and the taxonomies, e.g. /%s/xyz.', 'shawesome-contextual-404' ), $prefix );
					} else {
						$description = __( 'URLs below the URL prefix, the archive and the taxonomies.', 'shawesome-contextual-404' );
					}
					?>
					<div class="sc404-type-group">
						<div class="sc404-type">
							<div>
								<label for="sc404-type-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $object->labels->name ); ?></label>
								<p><?php echo esc_html( $description ); ?></p>
							</div>
							<?php shawesome_c404_render_select( 'post_types[' . $name . ']', isset( $settings['post_types'][ $name ] ) ? (int) $settings['post_types'][ $name ] : 0, $pages, __( 'Same as “Default”', 'shawesome-contextual-404' ), '', 'sc404-type-' . $name, $object->has_archive ? $notices : array() ); ?>
						</div>
						<?php if ( isset( $type_taxonomies[ $name ] ) ) : ?>
						<div class="sc404-type-taxonomies">
							<?php
							foreach ( $type_taxonomies[ $name ] as $taxonomy => $types ) :
								$slug = is_array( $taxonomies[ $taxonomy ]->rewrite ) && ! empty( $taxonomies[ $taxonomy ]->rewrite['slug'] ) ? trim( $taxonomies[ $taxonomy ]->rewrite['slug'], '/' ) : '';
								/* translators: %s: URL prefix of the taxonomy, e.g. category. */
								$description = '' !== $slug ? sprintf( __( 'Archives, e.g. /%s/xyz.', 'shawesome-contextual-404' ), $slug ) : __( 'Archives.', 'shawesome-contextual-404' );
								if ( count( $types ) > 1 ) {
									/* translators: %s: list of post types, e.g. Events */
									$description .= ' ' . sprintf( __( 'Also used by %s.', 'shawesome-contextual-404' ), wp_sprintf_l( '%l', wp_list_pluck( array_intersect_key( $post_types, array_flip( array_slice( $types, 1 ) ) ), 'label' ) ) );
								}
								?>
							<div class="sc404-type sc404-type--taxonomy">
								<div>
									<label for="sc404-taxonomy-<?php echo esc_attr( $taxonomy ); ?>"><?php echo esc_html( $taxonomies[ $taxonomy ]->labels->name ); ?></label>
									<p><?php echo esc_html( $description ); ?></p>
								</div>
								<?php
								/* translators: %s: post type, e.g. Products */
								shawesome_c404_render_select( 'taxonomies[' . $taxonomy . ']', isset( $settings['taxonomies'][ $taxonomy ] ) ? (int) $settings['taxonomies'][ $taxonomy ] : 0, $pages, sprintf( __( 'Same as “%s”', 'shawesome-contextual-404' ), $object->labels->name ), '', 'sc404-taxonomy-' . $taxonomy );
								?>
							</div>
							<?php endforeach; ?>
						</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="sc404-card">
			<?php
			shawesome_c404_render_card_head(
				__( '2 · By term', 'shawesome-contextual-404' ),
				__( 'Take precedence over taxonomies and post types. A rule applies to the archive of the term and its children, to URLs that contain the term, e.g. /shop/mugs/xyz, and to remembered posts of the term. With a notice, visitors see the archive of the term, or the default 404 page if it is empty. Checked from top to bottom – the first match wins.', 'shawesome-contextual-404' ),
				function () {
					echo '<button type="button" class="button" id="sc404-add-term" data-add="sc404-terms">' . esc_html__( '+ Add rule', 'shawesome-contextual-404' ) . '</button>';
				}
			);
			?>
			<p class="sc404-empty"<?php echo $settings['terms'] ? ' hidden' : ''; ?>>
				<?php
				printf(
					/* translators: 1: example slug of a term, 2: example URL */
					esc_html__( 'No rules yet. Example: the product category %1$s also applies to %2$s.', 'shawesome-contextual-404' ),
					'<code>mugs</code>',
					'<code>/product-category/mugs/xyz</code>'
				);
				?>
			</p>
			<ol class="sc404-rules" id="sc404-terms" data-name="terms" data-template="sc404-term-template">
				<?php
				foreach ( $settings['terms'] as $index => $rule ) {
					shawesome_c404_render_term_rule( (string) $index, $rule, $pages, $taxonomy_labels, $notices );
				}
				?>
			</ol>
			<template id="sc404-term-template">
				<?php shawesome_c404_render_term_rule( '__key__', $empty_term_rule, $pages, $taxonomy_labels, $notices ); ?>
			</template>
		</section>

		<section class="sc404-card">
			<?php
			shawesome_c404_render_card_head(
				__( '3 · Path rules', 'shawesome-contextual-404' ),
				__( 'Take precedence over all other settings. Checked from top to bottom – the first match wins. The language prefix is not part of the path.', 'shawesome-contextual-404' ),
				function () {
					echo '<button type="button" class="button" id="sc404-add-rule" data-add="sc404-rules">' . esc_html__( '+ Add rule', 'shawesome-contextual-404' ) . '</button>';
				}
			);
			?>
			<p class="sc404-empty"<?php echo $settings['paths'] ? ' hidden' : ''; ?>>
				<?php
				printf(
					/* translators: 1: example prefix, 2: example path, 3: example regular expression */
					esc_html__( 'No rules yet. Example: the prefix %1$s matches %2$s and everything below it; the regular expression %3$s is entered without delimiters and ignores case.', 'shawesome-contextual-404' ),
					'<code>shop</code>',
					'<code>/shop</code>',
					'<code>^/(sale|offers)/</code>'
				);
				?>
			</p>
			<ol class="sc404-rules" id="sc404-rules" data-name="paths" data-template="sc404-rule-template">
				<?php
				foreach ( $settings['paths'] as $index => $rule ) {
					shawesome_c404_render_path_rule( (string) $index, $rule, $pages );
				}
				?>
			</ol>
			<template id="sc404-rule-template">
				<?php shawesome_c404_render_path_rule( '__key__', $empty_rule, $pages ); ?>
			</template>
			<div class="sc404-card__foot sc404-test">
				<label for="sc404-test-url"><?php esc_html_e( 'Test URL', 'shawesome-contextual-404' ); ?></label>
				<input type="text" class="code" id="sc404-test-url" name="test_url" value="<?php echo esc_attr( $prefill_test ); ?>" placeholder="/shop/xyz">
				<output class="sc404-result" for="sc404-test-url" aria-live="polite"></output>
			</div>
		</section>

		<section class="sc404-card">
			<?php shawesome_c404_render_card_head( __( '4 · Deleted posts', 'shawesome-contextual-404' ) ); ?>
			<div class="sc404-card__body">
				<label><input type="checkbox" name="remember" value="1" <?php checked( $settings['remember'] ); ?>> <?php esc_html_e( 'Remember the terms of deleted posts', 'shawesome-contextual-404' ); ?></label>
				<p class="description"><?php esc_html_e( 'The URL of a deleted post then gets the 404 page of its terms and post type. Stores a hash of the slug, the post type, the term IDs and the date of published posts deleted from now on. Posts in the trash, drafts and private posts are recognized without stored data. Turning it off deletes the stored data.', 'shawesome-contextual-404' ); ?></p>
				<label class="sc404-option"><input type="checkbox" name="expire" value="1" <?php checked( $settings['expire'] ); ?>> <?php esc_html_e( 'Forget deleted posts after 12 months', 'shawesome-contextual-404' ); ?></label>
				<?php if ( $settings['remember'] ) : ?>
					<p class="sc404-removed">
						<?php
						$count = shawesome_c404_count_removed();
						/* translators: %s: number of remembered deleted posts */
						echo esc_html( sprintf( _n( '%s deleted post remembered.', '%s deleted posts remembered.', $count, 'shawesome-contextual-404' ), number_format_i18n( $count ) ) );
						?>
						<?php if ( $count ) : ?>
							<button type="submit" form="sc404-clear-removed" class="button sc404-button-danger" data-confirm="<?php esc_attr_e( 'Delete the remembered deleted posts? This cannot be undone.', 'shawesome-contextual-404' ); ?>"><?php esc_html_e( 'Delete stored data', 'shawesome-contextual-404' ); ?></button>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</div>
		</section>

		<section class="sc404-card">
			<?php shawesome_c404_render_card_head( __( '5 · Statistics', 'shawesome-contextual-404' ) ); ?>
			<div class="sc404-card__body">
				<label><input type="checkbox" name="logging" value="1" <?php checked( $settings['logging'] ); ?>> <?php esc_html_e( 'Count 404 errors', 'shawesome-contextual-404' ); ?></label>
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to the tab 404 Log */
						esc_html__( 'Stores URL and category per month for the %s. No IP addresses.', 'shawesome-contextual-404' ),
						'<a href="' . esc_url( shawesome_c404_page_url( array( 'tab' => 'log' ) ) ) . '">' . esc_html__( '404 Log', 'shawesome-contextual-404' ) . '</a>'
					);
					?>
				</p>
			</div>
		</section>

		<div class="sc404-savebar">
			<span class="sc404-status" data-dirty="<?php esc_attr_e( 'Unsaved changes', 'shawesome-contextual-404' ); ?>"><?php $saved ? esc_html_e( 'Saved', 'shawesome-contextual-404' ) : esc_html_e( 'No changes', 'shawesome-contextual-404' ); ?></span>
			<a href="<?php echo esc_url( shawesome_c404_page_url() ); ?>" class="sc404-discard" hidden><?php esc_html_e( 'Discard', 'shawesome-contextual-404' ); ?></a>
			<?php submit_button( __( 'Save Changes', 'shawesome-contextual-404' ), 'primary', 'submit', false ); ?>
		</div>
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=shawesome_c404_clear_removed' ) ); ?>" id="sc404-clear-removed" hidden>
		<?php wp_nonce_field( 'shawesome_c404_clear_removed', 'shawesome_c404_removed_nonce', false ); ?>
	</form>
	<?php
}
