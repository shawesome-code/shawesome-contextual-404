=== shawesome Contextual 404 – Different 404 Pages by Post Type and URL ===
Contributors: shawesome
Tags: 404, error page, post type, not found, multilingual
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows a different 404 page depending on the requested URL: by post type, by taxonomy or by your own path rules.

== Description ==

A missing product should lead to the shop, a missing blog post to the blog. shawesome Contextual 404 shows the 404 page that fits the requested URL.

**404 pages**

Create 404 pages under *shawesome → Contextual 404* in the tab *404 Pages*, with the block editor or with Elementor. The column *Used for* shows where each page applies. They use the page template of your theme, so the title is shown as a heading. They have no public URL and are not part of the sitemaps of WordPress.

**Assign them**

In the tab *Settings* you assign a 404 page to every public post type, to the archives of its taxonomies if you like, and a default for everything else. Term rules give a term such as a product category a 404 page of its own. For a request, the plugin checks in this order:

1. **Path rules** – a prefix or a regular expression, in the order you entered them.
2. **Term rules** – a term or one of its children in the URL, or the term of a remembered post, in the order you entered them.
3. **Taxonomies** – the archive of a taxonomy with a 404 page of its own.
4. **Query vars** – what the rewrite rules of WordPress recognized: a post type, a taxonomy of a post type, a date, or the post type of a remembered post.
5. **URL prefixes** – the rewrite slug or the archive of a post type, e.g. `/shop/`.
6. **Parent pages** – URLs below an existing page belong to the post type Pages.
7. **Default** – the page selected as the default, otherwise the 404 page of your theme.

With the permalink structure `/%postname%/`, posts and pages both live in the root. A URL such as `/xyz` does not reveal what was requested, so the default applies.

The field *Test URL* below the path rules shows which 404 page a URL would get, with the values not yet saved.

**Archive with notice**

Instead of a 404 page, visitors can see the matching archive with a short notice above it, e.g. the category "Mugs" for a mug you no longer sell. Write the notice in the tab *Notices*, with the block editor or with Elementor, and select it in *Settings* for a post type with an archive or in a term rule. The URL and the status 404 stay the same, there is no redirect. Visitors can close the notice. If the archive is empty or the notice is not published, the default 404 page is shown.

**Deleted posts**

With *Remember the terms of deleted posts* turned on, the URL of a deleted post gets the 404 page of its terms and post type, e.g. a deleted product of the category "Mugs". Posts in the trash, drafts and private posts are recognized without stored data. For published posts deleted permanently, a hash of the slug, the post type, the term IDs and the date are stored in a table of their own, no content. Only posts deleted after turning it on are known. *Settings* shows how many posts are remembered and can delete them. With *Forget deleted posts after 12 months* turned on, older entries are no longer used and are deleted. Turning the option off deletes the table.

**Search engines**

The response keeps the status 404 and carries an `X-Robots-Tag: noindex` header. While the `<head>` is printed, WordPress reports a 404, so that SEO plugins handle the request as an error page.

**Languages**

404 pages and notices can be translated with Polylang. Select one in any language, the plugin shows its translation in the current language. Language prefixes are not part of the paths in your rules. The language switcher leads to the home page of a language.

**Statistics**

The plugin counts 404 errors per month, by the path rule, term rule, taxonomy or post type that applied, otherwise as "Default". A dashboard widget shows the current month as a bar by category, the tab *404 Log* shows the last 12 months, together or one by one, with the most frequent URLs. Older months are deleted.

Only the path of a URL is stored, percent-encoded and without its query string, together with a counter. IP addresses, user agents and referrers are not stored. A month holds up to 1,000 rows; beyond that, new URLs are only counted by category. Requests answered by a page cache do not reach WordPress and are not counted.

Counting can be switched off in the tab *Settings*. The statistics can be deleted in the tab *404 Log*.

**Network log**

In a multisite network, activated for the network, *Network Admin → shawesome → Contextual 404* shows the 404 errors of all sites together: the bar by category, the sites with the most errors, and the most frequent URLs with a shortcut to a new path rule of their site. A widget on the network dashboard shows the current month of all sites and the 404 errors per site. Settings, 404 pages and counting stay per site.

**FAQ**

The tab *FAQ* explains which 404 page a URL gets and answers the questions of the FAQ.

**For developers**

* Filter `shawesome_c404_page_id` – change the 404 page of a request.
* Filter `shawesome_c404_log_limit` – change the number of rows a month holds.
* Template `single-shawesome_404.php` in a theme – replaces the page template for 404 pages.
* Custom properties `--sc404-*` on `.sc404-notice` in the CSS of a theme – change the colors and spacing of the notice.
* All callbacks are named functions and can be removed with `remove_action()` / `remove_filter()`.

== Installation ==

1. Upload the folder `shawesome-contextual-404` to `/wp-content/plugins/` (or upload the ZIP via *Plugins → Add New*).
2. Activate the plugin.
3. Create your 404 pages under *shawesome → Contextual 404* in the tab *404 Pages*.
4. Assign them in the tab *Settings*.

== Frequently Asked Questions ==

= Posts and pages show the same 404 page. =

With the permalink structure `/%postname%/` they cannot be told apart, see the description. Use a prefix for posts, e.g. `/blog/%postname%/`.

= A 404 page is not shown. =

Only published 404 pages are shown. If an existing redirect applies to the URL, it takes precedence, see "Does it work with redirect plugins?".

= A term rule does not apply. =

A term rule applies when the term is part of the URL, e.g. `/product-category/mugs/xyz`, or `/shop/mugs/xyz` with the product base `/shop/%product_cat%/`, or when the requested post is known: in the trash, a draft, private, or deleted while "Remember the terms of deleted posts" was on. A URL such as `/product/blue-mug` does not contain the category. The field *Test URL* shows which 404 page a URL gets.

= Which 404 page do deleted posts get? =

With "Remember the terms of deleted posts" turned on, the URL of a deleted post gets the 404 page of its terms and post type, also with the permalink structure `/%postname%/`. For posts in the trash, drafts and private posts nothing is stored. For published posts deleted permanently, a hash of the slug, the post type, the term IDs and the date are stored, no content. They can be deleted in *Settings*, optionally they are forgotten after 12 months. Turning it off deletes the stored data.

= What makes a good 404 page? =

Say what happened in a short, friendly sentence and offer one clear next step, e.g. a button to the matching archive. A search field, related content, categories and a link to the contact page help visitors to go on. The tab *FAQ* has more suggestions, with blocks and examples for shops, blogs and events.

= Can visitors see the archive instead of a 404 page? =

Yes, for post types with an archive and for term rules. Create a notice in the tab *Notices* and select it in *Settings* under "Archive with notice". The URL and the status 404 stay the same. If the archive is empty or the notice is not published, the default 404 page is shown. Posts and pages have no archive of this kind, but a term rule works for the categories of posts.

= Does it work in a multisite network? =

Yes. Each site has its own 404 pages, rules and statistics. Activated for the network, the network admin shows a network log of all sites. On uninstall, the data of every site is removed.

= Does it work with WooCommerce? =

Yes. Missing products, product categories, tags, brands and attributes and URLs below the shop page get the 404 page of the post type Products, also with the product base `/shop/%product_cat%/`. Each product taxonomy can have a 404 page of its own, and term rules give a product category its own 404 page, also for deleted products of the category. URLs below Cart, Checkout and My Account belong to Pages, like any URL below an existing page.

= Does it work with custom post types and taxonomies, e.g. from ACF? =

Yes. Every public post type and taxonomy appears in *Settings*, whether it is registered in code, with [Advanced Custom Fields](https://wordpress.org/plugins/advanced-custom-fields/) or another plugin. Tested with post types and taxonomies of Advanced Custom Fields. Post types and taxonomies that are not public are not listed.

= Does it work with redirect plugins? =

Yes. Redirects of other plugins take precedence over the 404 pages, and their 404 logs keep working, so an error can appear in both logs. Tested with [Redirection](https://wordpress.org/plugins/redirection/), [Rank Math SEO](https://wordpress.org/plugins/seo-by-rank-math/) and [404 to 301](https://wordpress.org/plugins/404-to-301/), among others. If a plugin redirects every 404 error, e.g. to the home page, your 404 pages are never shown; *Settings* then usually shows a notice.

= Does it work with SEO plugins? =

Tested with [Yoast SEO](https://wordpress.org/plugins/wordpress-seo/), [Rank Math SEO](https://wordpress.org/plugins/seo-by-rank-math/) and [All in One SEO](https://wordpress.org/plugins/all-in-one-seo-pack/): the 404 pages are not in their sitemaps, and the error page, also an archive with notice, gets their title for a 404 error, noindex and no canonical URL.

= What happens on uninstall? =

The settings, all 404 pages and notices, the statistics and the remembered deleted posts are deleted.

== Screenshots ==

1. The list of 404 pages with the column "Used for".
2. Settings: a 404 page for every public post type, its taxonomies and a default, term rules, path rules by prefix or regular expression with the URL test showing which 404 page a URL gets, and the option for deleted posts.
3. 404 Log: errors by category and the most frequent URLs, with a shortcut to a new path rule.
4. FAQ: which 404 page a URL gets, and answers to common questions.
5. Network log: the 404 errors of all sites of a multisite network, the sites with the most errors and the most frequent URLs.
6. Dashboard widget with the 404 errors of the current month.
7. Network dashboard widget with the 404 errors of the current month, in total and per site.
8. Front end: the 404 page of a path rule for a shop URL.
9. Front end: the 404 page for posts.
10. Front end: the 404 page for pages.

== Changelog ==

= 1.4.0 =
* Archive with notice: instead of a 404 page, visitors can see the matching archive with a notice above it, e.g. the product category of a deleted product. Set per post type with an archive and per term rule; the URL and the status 404 stay the same.
* Tab Notices: the notices are edited like the 404 pages, with the block editor or Elementor, and can be translated with Polylang.
* The URL test shows whether a URL gets a 404 page or an archive with notice.
* Start page in the "shawesome" menu: the plugins by shawesome, for this one with the default 404 page, the rules and the 404 errors of the month.
* FAQ: suggestions for good 404 pages and how the archive with notice works.

= 1.3.1 =
* Block themes: a template of your own for 404 pages (`single-shawesome_404.html`) is now used instead of the page template.

= 1.3.0 =
* 404 pages per taxonomy: the archives of a taxonomy, e.g. product categories, can get a 404 page of their own.
* Term rules: a term and its children get a 404 page of their own, e.g. the product category "Mugs", in its archive and in URLs that contain it.
* Deleted posts (optional): the URL of a deleted post gets the 404 page of its terms and post type. Posts in the trash, drafts and private posts are recognized without stored data; for permanently deleted posts a hash of the slug, the post type, the term IDs and the date are stored. Settings shows how many are stored and can delete them; optionally they are forgotten after 12 months.
* Settings: one row per post type with its taxonomies, the defaults are highlighted.
* Settings: an invalid rule shows a message that screen readers announce, and moving a rule announces its new position.
* FAQ: deleted posts, term rules, custom post types and taxonomies (e.g. from ACF), WooCommerce brands.

= 1.2.2 =
* Redirect plugins see the 404 error before the 404 page is shown: their 404 logs and redirects that only apply to 404 errors work again (e.g. Redirection).
* A notice in Settings when another plugin redirects every 404 error, so that the 404 pages are never shown.
* The 404 pages are no longer listed in the sitemap of All in One SEO.
* With Rank Math SEO, the 404 page has a single robots meta tag.
* FAQ: how the plugin works with redirect and SEO plugins.

= 1.2.0 =
* Network log: in a multisite network, activated for the network, the network admin shows the 404 errors of all sites together.
* Network dashboard widget with the 404 errors of the current month, in total and per site.
* The month in the 404 log is chosen with the button "Show" instead of on change.
* Tab FAQ on the plugin screens: which 404 page a URL gets and the questions of the FAQ.
* The tables of the 404 log no longer widen the page on narrow screens.

= 1.1.0 =
* The 404 log shows URLs with non-ASCII characters decoded (for example /café-menu instead of /caf%C3%A9-menu).
* Links to the WordPress.org plugin page and the reviews in the plugin row.
* FAQ: how the plugin works with WooCommerce.

= 1.0.0 =
* Initial release.
