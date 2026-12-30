![shawesome Contextual 404 – Different 404 Pages by Post Type and URL](.wordpress-org/banner-1544x500.png)

# shawesome Contextual 404 – Different 404 Pages by Post Type and URL

Shows a different 404 page depending on the requested URL: by post type, by taxonomy or by your own path rules.

By [shawesome](https://shawesome.de/) · Open source under the [GNU General Public License v2 or later](LICENSE).

## How it works

404 pages are a post type of their own, edited with the block editor or Elementor. They have no public URL and are not part of the sitemaps of WordPress. The page of a request is resolved in this order:

1. **Path rules** – a prefix or a regular expression, maintained in the admin
2. **Term rules** – a term or one of its children in the URL, or the term of a remembered deleted post
3. **Taxonomies** – the archive of a taxonomy with a 404 page of its own
4. **Query vars** – the post type, taxonomy or date the rewrite rules recognized, or the post type of a remembered deleted post
5. **URL prefixes** – the rewrite slug or the archive of a post type
6. **Parent pages** – URLs below an existing page belong to the post type Pages
7. **Default** – the page selected as the default, otherwise the 404 page of the theme

With the permalink structure `/%postname%/`, a URL such as `/xyz` does not reveal whether a post or a page was requested, so the default applies. A URL test in the settings runs the same resolver with the unsaved values.

The main query is replaced by the 404 page, so that themes and page builders render it like any other page. The status stays 404, the response carries `X-Robots-Tag: noindex`, and while the `<head>` is printed the query reports a 404, so that SEO plugins handle the request as an error page.

## Archive with notice

A post type with an archive or a term rule can be set to a notice instead of a 404 page. The main query is then replaced by the archive, with the notice above it and without a redirect; the URL and the status 404 stay the same. Notices are a post type of their own, edited like 404 pages. If the archive is empty or the notice is not published, the default 404 page is shown.

## Statistics

404 errors are counted per month, by the path rule, term rule, taxonomy or post type that applied, otherwise as "Default". A dashboard widget shows the current month as a bar by category, the tab *404 Log* shows the last 12 months, together or one by one, with the most frequent URLs.

A table holds one row per month and URL with a counter, so repeated errors do not add rows. Only the percent-encoded path is stored, without query string, IP address, user agent or referrer. A month holds up to 1,000 rows; beyond that, new URLs are only counted by category. Older months are deleted. Counting can be switched off in the settings, the statistics can be deleted in the log.

In a multisite network with the plugin activated for the network, the network admin shows a network log: all sites together by category, the sites with the most errors, and the most frequent URLs with a shortcut to a path rule of their site. A widget on the network dashboard shows the current month of all sites and the 404 errors per site. Settings and counting stay per site.

## Polylang

404 pages and notices are translatable. The translation in the current language is shown, language prefixes are not part of the paths in the rules, and the language switcher leads to the home page of a language.

## For developers

- Filter `shawesome_c404_page_id` – change the 404 page of a request
- Filter `shawesome_c404_log_limit` – number of rows a month holds
- Table `{prefix}shawesome_c404_log` – statistics
- Template `single-shawesome_404.php` in a theme – replaces the page template for 404 pages
- Custom properties `--sc404-*` on `.sc404-notice` in the CSS of a theme – colors and spacing of the notice
- Option `shawesome_c404_settings` – assignments, term rules and path rules

## Requirements

- WordPress 6.4+
- PHP 7.4+

The interface is in English. Translations will come from [translate.wordpress.org](https://translate.wordpress.org/) once the plugin is listed in the directory.

## Installation

Copy the folder `shawesome-contextual-404/` to `wp-content/plugins/` (or upload it as a ZIP) and activate the plugin. See [`readme.txt`](shawesome-contextual-404/readme.txt) for FAQ and changelog.

## Repository layout

- `shawesome-contextual-404/` – the plugin (translation template in `languages/`)
- `.wordpress-org/` – plugin directory assets (banners, icons)

## License

Copyright © shawesome.

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version. See [LICENSE](LICENSE).
