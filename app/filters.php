<?php

add_filter('body_class', function (array $classes) {
    if ((is_single() || is_page()) && !is_front_page()) {
        $slug = basename(untrailingslashit(parse_url(get_permalink(), PHP_URL_PATH)));
        if ($slug && !in_array($slug, $classes, true)) {
            $classes[] = sanitize_html_class($slug);
        }
    }
    return array_filter($classes);
});

add_filter('excerpt_more', function () {
    return '…';
});

add_filter('script_loader_tag', 'add_defer', 10, 2);

function add_defer($tag, $handle) {
  if($handle !== 'fontawesome') {
    return $tag;
  }

  return str_replace(' src=', ' defer data-search-pseudo-elements src=', $tag);
}

add_filter( 'default_wp_template_part_areas', 'themeslug_template_part_areas' );
function themeslug_template_part_areas( array $areas ) {
	$areas[] = array(
		'area'        => 'sidebar',
		'area_tag'    => 'section',
		'label'       => __( 'Sidebar', 'indrukwekkend' ),
		'description' => __( 'Custom description', 'indrukwekkend' ),
		'icon'        => 'layout'
	);

	return $areas;
}

/**
 * Convert term archive links to plain text labels.
 */
function as_plain_term_links(array $links): array
{
	return array_map(static function (string $link): string {
		return (string) preg_replace(
			'/<a\b[^>]*>(.*?)<\/a>/is',
			'<span class="cat-name">$1</span>',
			$link
		);
	}, $links);
}

/**
 * Organisatietype / specialisaties: plain text on archives/listings; keep links on single.
 */
function as_strip_term_links(array $links): array
{
	if (is_singular('keurmerkhouder')) {
		return $links;
	}

	return as_plain_term_links($links);
}

add_filter('term_links-organisatietype', 'as_strip_term_links');
add_filter('term_links-specialisaties', 'as_strip_term_links');

/**
 * Categories: plain text on blog/listings; keep links on single posts.
 */
add_filter('term_links-category', static function (array $links): array {
	if (is_singular('post')) {
		return $links;
	}

	return as_plain_term_links($links);
});

/**
 * Rank Math breadcrumbs for keurmerkhouder taxonomies and overview pages:
 * Home › Keurmerkhouders › Specialisaties|Organisatietypes › Term
 */
add_filter('rank_math/frontend/breadcrumb/items', static function (array $crumbs, $class): array {
	$map = [
		'specialisaties' => __('Specialisaties', 'indrukwekkend'),
		'organisatietype' => __('Organisatietype', 'indrukwekkend'),
	];

	$home = !empty($crumbs[0])
		? $crumbs[0]
		: [__('Home', 'indrukwekkend'), home_url('/')];

	$archive = get_post_type_archive_link('keurmerkhouder');
	$keurmerkhouders = [__('Keurmerkhouders', 'indrukwekkend'), $archive ?: ''];

	$overview_taxonomy = function_exists('App\\get_keurmerkhouder_tax_overview_taxonomy')
		? \App\get_keurmerkhouder_tax_overview_taxonomy()
		: '';

	if ($overview_taxonomy !== '' && isset($map[$overview_taxonomy])) {
		return [
			$home,
			$keurmerkhouders,
			[$map[$overview_taxonomy], ''],
		];
	}

	$taxonomy = null;
	$tax_label = null;
	foreach ($map as $tax => $label) {
		if (is_tax($tax)) {
			$taxonomy = $tax;
			$tax_label = $label;
			break;
		}
	}

	if (!$taxonomy) {
		return $crumbs;
	}

	$term = get_queried_object();
	if (!$term instanceof \WP_Term) {
		return $crumbs;
	}

	$overview_url = function_exists('App\\get_keurmerkhouder_tax_overview_url')
		? \App\get_keurmerkhouder_tax_overview_url($taxonomy)
		: '';

	$items = [
		$home,
		$keurmerkhouders,
		[$tax_label, $overview_url],
	];

	$ancestors = array_reverse(get_ancestors((int) $term->term_id, $taxonomy));
	foreach ($ancestors as $ancestor_id) {
		$ancestor = get_term((int) $ancestor_id, $taxonomy);
		if ($ancestor instanceof \WP_Term) {
			$link = get_term_link($ancestor);
			$items[] = [$ancestor->name, is_wp_error($link) ? '' : $link];
		}
	}

	$items[] = [$term->name, ''];

	return $items;
}, 20, 2);

/**
 * Single posts: drop category crumbs (avoids Home › Nieuws › Nieuws › Title).
 * Keep the blog/nieuws page crumb; remove /category/... links.
 */
add_filter('rank_math/frontend/breadcrumb/items', static function (array $crumbs, $class): array {
	if (!is_singular('post')) {
		return $crumbs;
	}

	$category_base = trim((string) get_option('category_base', 'category'), '/');
	if ($category_base === '') {
		$category_base = 'category';
	}

	$filtered = [];
	foreach ($crumbs as $crumb) {
		$url = isset($crumb[1]) ? (string) $crumb[1] : '';
		$path = $url !== '' ? (string) wp_parse_url($url, PHP_URL_PATH) : '';

		if ($path !== '' && preg_match('#/(?:' . preg_quote($category_base, '#') . ')/#', trailingslashit($path))) {
			continue;
		}

		$filtered[] = $crumb;
	}

	return array_values($filtered);
}, 30, 2);

/**
 * Blog pagination: make "Nieuws" link to the news index (/nieuws/).
 */
add_filter('rank_math/frontend/breadcrumb/items', static function (array $crumbs, $class): array {
	if (!is_home()) {
		return $crumbs;
	}

	$posts_page_id = (int) get_option('page_for_posts');
	$nieuws_url = $posts_page_id > 0
		? (string) get_permalink($posts_page_id)
		: home_url('/nieuws/');

	if ($nieuws_url === '') {
		return $crumbs;
	}

	foreach ($crumbs as $i => $crumb) {
		$label = isset($crumb[0]) ? (string) $crumb[0] : '';

		if (strcasecmp($label, 'Nieuws') !== 0) {
			continue;
		}

		// Always link to the news index (not the current /pagina/N/ URL).
		$crumbs[$i][1] = $nieuws_url;
	}

	return $crumbs;
}, 35, 2);

/**
 * Use Dutch pagination slug: /pagina/2/ instead of /page/2/.
 */
add_action('init', static function (): void {
	global $wp_rewrite;
	$wp_rewrite->pagination_base = 'pagina';
}, 1);

/**
 * Blog posts under /nieuws/{slug}/ (matches breadcrumb + /nieuws/ archive link).
 */
add_action('init', static function (): void {
	$desired = '/nieuws/%postname%/';
	$version = '2';

	if (
		get_option('as_nieuws_permalinks_version') === $version
		&& get_option('permalink_structure') === $desired
	) {
		return;
	}

	update_option('permalink_structure', $desired);
	update_option('as_nieuws_permalinks_version', $version);
	flush_rewrite_rules(false);
}, 30);

/**
 * 301 /page/N/ → /pagina/N/ (old pagination URLs).
 */
add_action('template_redirect', static function (): void {
	if (is_admin() || wp_doing_ajax()) {
		return;
	}

	$path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
	if (!preg_match('#^(.*?)/page/([0-9]+)/?$#', $path, $matches)) {
		return;
	}

	$target = user_trailingslashit($matches[1] . '/pagina/' . $matches[2]);
	wp_safe_redirect(home_url($target), 301);
	exit;
}, 5);

/**
 * 301 old root-level post URLs (/slug/) to /nieuws/slug/.
 */
add_action('template_redirect', static function (): void {
	if (!is_404() || is_admin() || wp_doing_ajax() || is_preview()) {
		return;
	}

	$path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
	if ($path === '' || str_contains($path, '/')) {
		return;
	}

	$reserved = [
		'nieuws',
		'keurmerkhouders',
		'wp-admin',
		'wp-content',
		'wp-includes',
		'wp-json',
		'feed',
		'comments',
		'author',
		'category',
		'tag',
		'page',
		'pagina',
	];
	if (in_array($path, $reserved, true)) {
		return;
	}

	$post = get_page_by_path($path, OBJECT, 'post');
	if (!$post instanceof \WP_Post || $post->post_status !== 'publish') {
		return;
	}

	wp_safe_redirect(get_permalink($post), 301);
	exit;
});

