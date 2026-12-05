<?php
/**
 * Network admin: 404 log of all sites of a network. Only when the plugin is
 * activated for the network.
 * Settings, 404 pages and counting stay per site.
 *
 * @package Shawesome_Contextual_404
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the plugin is activated for the network, which the network admin
 * needs to load it.
 *
 * @return bool
 */
function shawesome_c404_is_network_active() {
	return is_plugin_active_for_network( plugin_basename( dirname( __DIR__ ) . '/shawesome-contextual-404.php' ) );
}

/**
 * Add the network log to the "shawesome" menu of the network admin, created
 * here unless another shawesome plugin already added it.
 */
function shawesome_c404_network_admin_menu() {
	global $admin_page_hooks;

	if ( ! shawesome_c404_is_network_active() ) {
		return;
	}

	$own_menu = empty( $admin_page_hooks['shawesome'] );
	if ( $own_menu ) {
		add_menu_page( 'shawesome', 'shawesome', 'manage_network_options', 'shawesome', '__return_null', shawesome_c404_menu_icon(), 30 );
	}

	add_submenu_page(
		'shawesome',
		__( 'Contextual 404', 'shawesome-contextual-404' ),
		__( 'Contextual 404', 'shawesome-contextual-404' ),
		'manage_network_options',
		'shawesome-c404-network',
		'shawesome_c404_render_network_page'
	);

	// WordPress repeats a new menu as its first entry; the menu has no page of its own.
	if ( $own_menu ) {
		remove_submenu_page( 'shawesome', 'shawesome' );
	}
}
add_action( 'network_admin_menu', 'shawesome_c404_network_admin_menu' );

/**
 * Log tables of the sites of the network. Sites without a table yet are left
 * out.
 *
 * @return array<int, string> Site ID => table.
 */
function shawesome_c404_network_tables() {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the list of tables must be current.
	$existing = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->base_prefix ) . '%' . $wpdb->esc_like( 'shawesome_c404_log' ) ) );
	$tables   = array();

	foreach ( get_sites(
		array(
			'network_id' => get_current_network_id(),
			'deleted'    => 0,
			'spam'       => 0,
			'number'     => 0,
			'fields'     => 'ids',
		)
	) as $site_id ) {
		$table = $wpdb->get_blog_prefix( (int) $site_id ) . 'shawesome_c404_log';
		if ( in_array( $table, $existing, true ) ) {
			$tables[ (int) $site_id ] = $table;
		}
	}

	return $tables;
}

/**
 * Address of a site without scheme, e.g. example.com/news.
 *
 * @param WP_Site|null $site Site.
 * @return string Domain and path, empty without a site.
 */
function shawesome_c404_site_address( $site ) {
	return $site ? untrailingslashit( $site->domain . $site->path ) : '';
}

/**
 * Errors per site and category, and the most frequent URLs of all sites.
 *
 * @param int $month Month as YYYYMM, 0 for all months.
 * @param int $limit Number of URLs, 0 for none.
 * @return array{sites: array<int, array{categories: array[], hits: int}>, categories: array[], urls: array[]}
 *         Sites with errors, the most frequent first, the categories of all
 *         sites, and rows with site, path, category and hits.
 */
function shawesome_c404_network_statistics( $month, $limit ) {
	$sites      = array();
	$categories = array();
	$urls       = array();

	foreach ( shawesome_c404_network_tables() as $site_id => $table ) {
		$site_categories = shawesome_c404_get_categories( $month, $table );
		$hits            = (int) array_sum( wp_list_pluck( $site_categories, 'hits' ) );

		if ( ! $hits ) {
			continue;
		}

		$categories = array_merge( $categories, $site_categories );

		$sites[ $site_id ] = array(
			'categories' => $site_categories,
			'hits'       => $hits,
		);

		foreach ( $limit ? shawesome_c404_get_urls( $month, $limit, $table ) : array() as $row ) {
			$urls[] = array( 'site' => $site_id ) + $row;
		}
	}

	uasort(
		$sites,
		function ( $a, $b ) {
			return $b['hits'] - $a['hits'];
		}
	);
	usort(
		$urls,
		function ( $a, $b ) {
			return (int) $b['hits'] - (int) $a['hits'];
		}
	);

	return array(
		'sites'      => $sites,
		'categories' => $categories,
		'urls'       => array_slice( $urls, 0, $limit ),
	);
}

/**
 * Render the network log for the month selected with ?month=, the sites
 * paginated with ?paged=.
 */
function shawesome_c404_render_network_page() {
	if ( ! current_user_can( 'manage_network_options' ) ) {
		return;
	}

	$per_page   = 50;
	$month      = shawesome_c404_selected_month();
	$statistics = shawesome_c404_network_statistics( $month, 100 );
	$categories = $statistics['categories'];
	$segments   = shawesome_c404_chart_segments( $categories );
	$pages      = (int) ceil( count( $statistics['sites'] ) / $per_page );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$paged = isset( $_GET['paged'] ) ? min( max( 1, absint( $_GET['paged'] ) ), max( 1, $pages ) ) : 1;
	$sites = array_slice( $statistics['sites'], ( $paged - 1 ) * $per_page, $per_page, true );
	$max   = $sites ? max( wp_list_pluck( $sites, 'hits' ) ) : 0;
	?>
	<div class="wrap sc404-wrap">
		<?php shawesome_c404_render_title(); ?>

		<div class="sc404-section-head">
			<div>
				<h2><?php esc_html_e( 'Network log', 'shawesome-contextual-404' ); ?></h2>
				<p><?php esc_html_e( 'The 404 errors of all sites of the network. Settings, 404 pages and counting are set per site.', 'shawesome-contextual-404' ); ?></p>
			</div>
			<?php
			shawesome_c404_render_month_select(
				network_admin_url( 'admin.php' ),
				array( 'page' => 'shawesome-c404-network' ),
				$month
			);
			?>
		</div>

		<section class="sc404-card">
			<div class="sc404-card__body">
				<?php shawesome_c404_render_overview( $categories ); ?>
			</div>
		</section>

		<?php if ( $sites ) : ?>
			<section class="sc404-card">
				<?php $title = __( 'Sites', 'shawesome-contextual-404' ); ?>
				<?php shawesome_c404_render_card_head( $title, __( 'Sites with 404 errors, the most frequent first.', 'shawesome-contextual-404' ) ); ?>
				<div class="sc404-table-wrap" tabindex="0" role="region" aria-label="<?php echo esc_attr( $title ); ?>">
					<table class="sc404-urls sc404-sites">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Site', 'shawesome-contextual-404' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Hits', 'shawesome-contextual-404' ); ?></th>
								<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Share', 'shawesome-contextual-404' ); ?></span></th>
								<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'shawesome-contextual-404' ); ?></span></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $sites as $site_id => $site ) : ?>
								<?php $details = get_site( $site_id ); ?>
								<tr>
									<td class="sc404-url"><?php echo esc_html( $details ? $details->blogname : '' ); ?> <code><?php echo esc_html( shawesome_c404_site_address( $details ) ); ?></code></td>
									<td class="sc404-num"><?php echo esc_html( number_format_i18n( $site['hits'] ) ); ?></td>
									<td><div class="sc404-bar" aria-hidden="true"><span style="<?php echo esc_attr( sprintf( 'width:%.3F%%;background:#2271b1', 100 * $site['hits'] / $max ) ); ?>"></span></div></td>
									<td><a href="<?php echo esc_url( get_admin_url( $site_id, 'admin.php?page=shawesome-c404&tab=log&month=' . $month ) ); ?>"><?php esc_html_e( '404 Log', 'shawesome-contextual-404' ); ?></a></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if ( $pages > 1 ) : ?>
					<div class="sc404-card__foot">
						<?php
						echo wp_kses_post(
							(string) paginate_links(
								array(
									'base'    => add_query_arg( 'paged', '%#%' ),
									'current' => $paged,
									'total'   => $pages,
								)
							)
						);
						?>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( $statistics['urls'] ) : ?>
			<section class="sc404-card">
				<?php $title = __( 'Most frequent URLs in the network', 'shawesome-contextual-404' ); ?>
				<?php shawesome_c404_render_card_head( $title, __( 'The 100 most frequent. Frequent URLs in “Default” are candidates for a path rule of their site.', 'shawesome-contextual-404' ) ); ?>
				<div class="sc404-table-wrap" tabindex="0" role="region" aria-label="<?php echo esc_attr( $title ); ?>">
					<table class="sc404-urls sc404-network-urls">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'URL', 'shawesome-contextual-404' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Site', 'shawesome-contextual-404' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Category', 'shawesome-contextual-404' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Hits', 'shawesome-contextual-404' ); ?></th>
								<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'shawesome-contextual-404' ); ?></span></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $statistics['urls'] as $row ) : ?>
								<?php
								$details = get_site( $row['site'] );
								$base    = shawesome_c404_site_address( $details );
								$group   = shawesome_c404_category_group( $row['category'] );
								$color   = isset( $segments[ $group ] ) ? $segments[ $group ]['color'] : '#8c8f94';

								list( $path, $shown ) = shawesome_c404_readable_path( $row['path'] );
								?>
								<tr>
									<td class="sc404-url">
										<?php if ( '' === $row['path'] ) : ?>
											<em><?php esc_html_e( 'Other URLs', 'shawesome-contextual-404' ); ?></em>
										<?php else : ?>
											<code title="<?php echo esc_attr( $base . '/' . $row['path'] ); ?>"><?php echo esc_html( $base . $shown ); ?></code>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $details ? $details->blogname : '' ); ?></td>
									<td><span class="sc404-swatch sc404-swatch--dot" style="<?php echo esc_attr( 'background:' . $color ); ?>" aria-hidden="true"></span><?php echo esc_html( shawesome_c404_category_label( $row['category'] ) ); ?></td>
									<td class="sc404-num"><?php echo esc_html( number_format_i18n( (int) $row['hits'] ) ); ?></td>
									<td>
										<?php if ( '' !== $row['path'] ) : ?>
											<?php
											/* translators: %s: requested path */
											$label = sprintf( __( 'Add a path rule for %s', 'shawesome-contextual-404' ), $base . $shown );
											?>
											<a href="<?php echo esc_url( shawesome_c404_path_rule_url( $path, get_admin_url( $row['site'], 'admin.php?page=shawesome-c404' ) ) ); ?>" class="button button-small" aria-label="<?php echo esc_attr( $label ); ?>"><?php esc_html_e( '+ Path rule', 'shawesome-contextual-404' ); ?></a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Add the dashboard widget to the network admin for super admins, as the
 * network log is theirs.
 */
function shawesome_c404_add_network_dashboard_widget() {
	if ( shawesome_c404_is_network_active() && current_user_can( 'manage_network_options' ) ) {
		wp_add_dashboard_widget( 'shawesome_c404_network_statistics', __( '404 Errors', 'shawesome-contextual-404' ), 'shawesome_c404_render_network_dashboard_widget' );
	}
}
add_action( 'wp_network_dashboard_setup', 'shawesome_c404_add_network_dashboard_widget' );

/**
 * Render the network dashboard widget: the current month of all sites, and
 * the 404 errors per site, the most frequent first.
 */
function shawesome_c404_render_network_dashboard_widget() {
	$per_widget = 10;
	$months     = shawesome_c404_months();
	$month      = (int) key( $months );
	$statistics = shawesome_c404_network_statistics( $month, 0 );
	$sites      = array_slice( $statistics['sites'], 0, $per_widget, true );
	$max        = $sites ? max( wp_list_pluck( $sites, 'hits' ) ) : 0;
	?>
	<p><strong><?php echo esc_html( $months[ $month ] ); ?></strong></p>
	<?php shawesome_c404_render_overview( $statistics['categories'] ); ?>
	<?php if ( $sites ) : ?>
		<h3 class="sc404-widget-title"><?php esc_html_e( '404 errors per site', 'shawesome-contextual-404' ); ?></h3>
		<table class="sc404-widget-sites">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Site', 'shawesome-contextual-404' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Share', 'shawesome-contextual-404' ); ?></span></th>
					<th scope="col"><?php esc_html_e( 'Hits', 'shawesome-contextual-404' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $sites as $site_id => $site ) : ?>
					<?php $details = get_site( $site_id ); ?>
					<tr>
						<td class="sc404-url">
							<a href="<?php echo esc_url( get_admin_url( $site_id, 'admin.php?page=shawesome-c404&tab=log&month=' . $month ) ); ?>"><?php echo esc_html( $details ? $details->blogname : '' ); ?></a>
							<code><?php echo esc_html( shawesome_c404_site_address( $details ) ); ?></code>
						</td>
						<td><div class="sc404-bar" aria-hidden="true"><span style="<?php echo esc_attr( sprintf( 'width:%.3F%%;background:#2271b1', 100 * $site['hits'] / $max ) ); ?>"></span></div></td>
						<td class="sc404-num"><?php echo esc_html( number_format_i18n( $site['hits'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( count( $statistics['sites'] ) > $per_widget ) : ?>
			<?php /* translators: 1: number of sites shown, 2: number of sites with 404 errors */ ?>
			<p class="sc404-widget-more"><?php echo esc_html( sprintf( __( 'The %1$s most frequent of %2$s sites with 404 errors.', 'shawesome-contextual-404' ), number_format_i18n( $per_widget ), number_format_i18n( count( $statistics['sites'] ) ) ) ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
	<p><a href="<?php echo esc_url( network_admin_url( 'admin.php?page=shawesome-c404-network' ) ); ?>"><?php esc_html_e( 'View network log', 'shawesome-contextual-404' ); ?></a></p>
	<?php
}
