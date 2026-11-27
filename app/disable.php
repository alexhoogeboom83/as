<?php

namespace App;

/**
 * Comments and blog posts stay out of the site and the admin.
 * Pages, programma's and case studies are unchanged.
 */

add_filter('register_post_type_args', static function (array $args, string $post_type): array {
	if ($post_type !== 'post') {
		return $args;
	}

	$args['public'] = false;
	$args['publicly_queryable'] = false;
	$args['show_ui'] = false;
	$args['show_in_menu'] = false;
	$args['show_in_admin_bar'] = false;
	$args['show_in_nav_menus'] = false;
	$args['show_in_rest'] = false;
	$args['exclude_from_search'] = true;
	$args['has_archive'] = false;
	$args['rewrite'] = false;

	return $args;
}, 0, 2);

add_filter('register_taxonomy_args', static function (array $args, string $taxonomy): array {
	if (!in_array($taxonomy, ['category', 'post_tag'], true)) {
		return $args;
	}

	$args['public'] = false;
	$args['publicly_queryable'] = false;
	$args['show_ui'] = false;
	$args['show_in_menu'] = false;
	$args['show_in_nav_menus'] = false;
	$args['show_in_rest'] = false;
	$args['show_admin_column'] = false;
	$args['rewrite'] = false;

	return $args;
}, 0, 2);

add_action('init', static function (): void {
	foreach (get_post_types() as $post_type) {
		remove_post_type_support($post_type, 'comments');
		remove_post_type_support($post_type, 'trackbacks');
	}
}, 100);

add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('comments_array', '__return_empty_array', 10);
add_filter('feed_links_show_comments_feed', '__return_false');
add_filter('pre_option_default_comment_status', static fn (): string => 'closed');
add_filter('pre_option_default_ping_status', static fn (): string => 'closed');

add_filter('wp_headers', static function (array $headers): array {
	unset($headers['X-Pingback']);

	return $headers;
});

add_filter('xmlrpc_methods', static function (array $methods): array {
	unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);

	return $methods;
});

add_filter('rest_endpoints', static function (array $endpoints): array {
	unset($endpoints['/wp/v2/comments'], $endpoints['/wp/v2/posts']);

	return $endpoints;
});

add_action('admin_menu', static function (): void {
	remove_menu_page('edit-comments.php');
	remove_menu_page('edit.php');
}, 999);

add_action('wp_dashboard_setup', static function (): void {
	remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
	remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
	remove_meta_box('dashboard_recent_drafts', 'dashboard', 'side');
});

add_action('admin_bar_menu', static function (\WP_Admin_Bar $bar): void {
	$bar->remove_node('comments');
	$bar->remove_node('new-post');
}, 999);

add_action('admin_init', static function (): void {
	global $pagenow;

	$blocked = ['edit-comments.php', 'comment.php', 'options-discussion.php'];
	if (in_array($pagenow, $blocked, true)) {
		wp_safe_redirect(admin_url());
		exit;
	}

	$post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';

	if (in_array($pagenow, ['edit.php', 'post-new.php'], true) && ($post_type === '' || $post_type === 'post')) {
		wp_safe_redirect(admin_url());
		exit;
	}

	if ($pagenow === 'post.php' && isset($_GET['post'])) {
		$post = get_post(absint(wp_unslash($_GET['post'])));
		if ($post instanceof \WP_Post && $post->post_type === 'post') {
			wp_safe_redirect(admin_url());
			exit;
		}
	}
});

add_action('template_redirect', static function (): void {
	if (is_comment_feed()) {
		wp_safe_redirect(home_url('/'), 301);
		exit;
	}
}, 1);
