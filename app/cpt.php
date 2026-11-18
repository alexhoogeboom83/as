<?php

namespace App;

/**
 * Register CPT Keurmerkhouders and taxonomies Organisatietype + Specialisaties.
 */
add_action('init', __NAMESPACE__ . '\\register_keurmerkhouders');

function register_keurmerkhouders(): void
{
	register_post_type(
		'keurmerkhouder',
		[
			'labels' => [
				'name' => __('Keurmerkhouders', 'indrukwekkend'),
				'singular_name' => __('Keurmerkhouder', 'indrukwekkend'),
				'add_new' => __('Nieuwe toevoegen', 'indrukwekkend'),
				'add_new_item' => __('Nieuwe keurmerkhouder', 'indrukwekkend'),
				'edit_item' => __('Keurmerkhouder bewerken', 'indrukwekkend'),
				'new_item' => __('Nieuwe keurmerkhouder', 'indrukwekkend'),
				'view_item' => __('Bekijk keurmerkhouder', 'indrukwekkend'),
				'view_items' => __('Bekijk keurmerkhouders', 'indrukwekkend'),
				'search_items' => __('Zoek keurmerkhouders', 'indrukwekkend'),
				'not_found' => __('Geen keurmerkhouders gevonden', 'indrukwekkend'),
				'not_found_in_trash' => __('Geen keurmerkhouders in de prullenbak', 'indrukwekkend'),
				'all_items' => __('Alle keurmerkhouders', 'indrukwekkend'),
				'archives' => __('Keurmerkhouders archief', 'indrukwekkend'),
				'menu_name' => __('Keurmerkhouders', 'indrukwekkend'),
				'featured_image' => __('Logo', 'indrukwekkend'),
				'set_featured_image' => __('Logo instellen', 'indrukwekkend'),
				'remove_featured_image' => __('Logo verwijderen', 'indrukwekkend'),
				'use_featured_image' => __('Gebruik als logo', 'indrukwekkend'),
			],
			'public' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_rest' => true,
			'has_archive' => 'keurmerkhouders',
			'rewrite' => [
				'slug' => 'keurmerkhouders',
				'with_front' => false,
			],
			'menu_icon' => 'dashicons-awards',
			'menu_position' => 20,
			// title = bedrijfsnaam, editor/excerpt = tekst, thumbnail = logo
			'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions'],
			'taxonomies' => ['organisatietype', 'specialisaties'],
		]
	);

	// Hoofdcategorie: type organisatie (Leverancier, Onderzoeksbureau, …).
	register_taxonomy(
		'organisatietype',
		['keurmerkhouder'],
		[
			'labels' => [
				'name' => __('Organisatietypes', 'indrukwekkend'),
				'singular_name' => __('Organisatietype', 'indrukwekkend'),
				'search_items' => __('Zoek organisatietypes', 'indrukwekkend'),
				'all_items' => __('Alle organisatietypes', 'indrukwekkend'),
				'parent_item' => __('Bovenliggend organisatietype', 'indrukwekkend'),
				'parent_item_colon' => __('Bovenliggend organisatietype:', 'indrukwekkend'),
				'edit_item' => __('Organisatietype bewerken', 'indrukwekkend'),
				'update_item' => __('Organisatietype bijwerken', 'indrukwekkend'),
				'add_new_item' => __('Nieuw organisatietype toevoegen', 'indrukwekkend'),
				'new_item_name' => __('Nieuw organisatietype', 'indrukwekkend'),
				'menu_name' => __('Organisatietypes', 'indrukwekkend'),
			],
			'public' => true,
			'hierarchical' => true,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_rest' => true,
			'rewrite' => [
				'slug' => 'keurmerkhouders/organisatietype',
				'with_front' => false,
			],
		]
	);

	register_taxonomy(
		'bureau',
		['keurmerkhouder'],
		[
			'labels' => [
				'name' => __('Grootte bureau', 'indrukwekkend'),
				'singular_name' => __('Grootte bureau', 'indrukwekkend'),
				'search_items' => __('Zoek grootte bureau', 'indrukwekkend'),
				'all_items' => __('Alle groottes', 'indrukwekkend'),
				'parent_item' => __('Bovenliggend grootte', 'indrukwekkend'),
				'parent_item_colon' => __('Bovenliggend grootte:', 'indrukwekkend'),
				'edit_item' => __('Grootte bewerken', 'indrukwekkend'),
				'update_item' => __('Grootte bijwerken', 'indrukwekkend'),
				'add_new_item' => __('Nieuw grootte toevoegen', 'indrukwekkend'),
				'new_item_name' => __('Nieuw grootte', 'indrukwekkend'),
				'menu_name' => __('Grootte bureau', 'indrukwekkend'),
			],
			'public' => true,
			'hierarchical' => true,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_rest' => true,
			'rewrite' => [
				'slug' => 'keurmerkhouders/bureau',
				'with_front' => false,
			],
		]
	);

	// Fijnmaziger: specialisaties binnen een organisatietype.
	register_taxonomy(
		'specialisaties',
		['keurmerkhouder'],
		[
			'labels' => [
				'name' => __('Specialisaties', 'indrukwekkend'),
				'singular_name' => __('Specialisatie', 'indrukwekkend'),
				'search_items' => __('Zoek specialisaties', 'indrukwekkend'),
				'all_items' => __('Alle specialisaties', 'indrukwekkend'),
				'parent_item' => __('Bovenliggende specialisatie', 'indrukwekkend'),
				'parent_item_colon' => __('Bovenliggende specialisatie:', 'indrukwekkend'),
				'edit_item' => __('Specialisatie bewerken', 'indrukwekkend'),
				'update_item' => __('Specialisatie bijwerken', 'indrukwekkend'),
				'add_new_item' => __('Nieuwe specialisatie toevoegen', 'indrukwekkend'),
				'new_item_name' => __('Nieuwe specialisatie', 'indrukwekkend'),
				'menu_name' => __('Specialisaties', 'indrukwekkend'),
			],
			'public' => true,
			'hierarchical' => true,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_rest' => true,
			'rewrite' => [
				'slug' => 'keurmerkhouders/specialisaties',
				'with_front' => false,
			],
		]
	);

	// Fijnmaziger: regio binnen een organisatietype.
	register_taxonomy(
		'regio',
		['keurmerkhouder'],
		[
			'labels' => [
				'name' => __('Regio', 'indrukwekkend'),
				'singular_name' => __('Regio', 'indrukwekkend'),
				'search_items' => __('Zoek regio', 'indrukwekkend'),
				'all_items' => __('Alle regios', 'indrukwekkend'),
				'parent_item' => __('Bovenliggende regio', 'indrukwekkend'),
				'parent_item_colon' => __('Bovenliggende regio:', 'indrukwekkend'),
				'edit_item' => __('Regio bewerken', 'indrukwekkend'),
				'update_item' => __('regio bijwerken', 'indrukwekkend'),
				'add_new_item' => __('Nieuwe regio toevoegen', 'indrukwekkend'),
				'new_item_name' => __('Nieuwe regio', 'indrukwekkend'),
				'menu_name' => __('Regio', 'indrukwekkend'),
			],
			'public' => true,
			'hierarchical' => true,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_rest' => true,
			'rewrite' => [
				'slug' => 'keurmerkhouders/regio',
				'with_front' => false,
			],
		]
	);
}

/**
 * Seed default organisatietype terms (once).
 */
add_action('init', __NAMESPACE__ . '\\seed_organisatietype_terms', 30);

function seed_organisatietype_terms(): void
{
	if (get_option('as_organisatietype_seeded') === '1') {
		return;
	}

	if (!taxonomy_exists('organisatietype')) {
		return;
	}

	$terms = [
		[
			'name' => 'Leveranciers',
			'slug' => 'leveranciers',
			'description' => 'Web, software, platforms en apps',
		],
		[
			'name' => 'Onderzoeksbureaus',
			'slug' => 'onderzoeksbureaus',
			'description' => 'Audits',
		],
		[
			'name' => 'Productiepartijen',
			'slug' => 'productiepartijen',
			'description' => 'Documenten en communicatie',
		],
		[
			'name' => 'Advies- en projectmanagementbureaus',
			'slug' => 'advies-en-projectmanagementbureaus',
			'description' => '',
		],
		[
			'name' => 'Opleiders',
			'slug' => 'opleiders',
			'description' => '',
		],
	];

	foreach ($terms as $term) {
		if (!term_exists($term['slug'], 'organisatietype')) {
			wp_insert_term(
				$term['name'],
				'organisatietype',
				[
					'slug' => $term['slug'],
					'description' => $term['description'],
				]
			);
		}
	}

	update_option('as_organisatietype_seeded', '1');
}

add_filter('enter_title_here', static function (string $title, \WP_Post $post): string {
	if ($post->post_type === 'keurmerkhouder') {
		return __('Bedrijfsnaam', 'indrukwekkend');
	}

	return $title;
}, 10, 2);

/**
 * Flush rewrite rules once after CPT registration changes.
 */
add_action('after_switch_theme', static function (): void {
	register_keurmerkhouders();
	flush_rewrite_rules();
});

add_action('init', static function (): void {
	$version = '8';
	if (get_option('as_cpt_version') === $version) {
		return;
	}

	flush_rewrite_rules(false);
	update_option('as_cpt_version', $version);
}, 20);

/**
 * Taxonomy overview pages: /keurmerkhouders/specialisaties/ and /keurmerkhouders/organisatietype/
 * These are aliases of the keurmerkhouder archive (FacetWP) with a custom title/breadcrumb.
 */
function keurmerkhouder_tax_overview_map(): array
{
	return [
		'specialisaties' => [
			'label' => __('Specialisaties', 'indrukwekkend'),
			'path' => 'keurmerkhouders/specialisaties',
		],
		'organisatietype' => [
			'label' => __('Organisatietype', 'indrukwekkend'),
			'path' => 'keurmerkhouders/organisatietype',
		],
	];
}

function get_keurmerkhouder_tax_overview_url(string $taxonomy): string
{
	$map = keurmerkhouder_tax_overview_map();
	if (!isset($map[$taxonomy])) {
		return '';
	}

	return home_url('/' . $map[$taxonomy]['path'] . '/');
}

function get_keurmerkhouder_tax_overview_taxonomy(): string
{
	$taxonomy = (string) get_query_var('keurmerkhouder_tax_overview');
	$map = keurmerkhouder_tax_overview_map();

	return isset($map[$taxonomy]) ? $taxonomy : '';
}

/**
 * Explicit rewrite rules so nested tax URLs are not swallowed by the CPT single rule.
 */
add_action('init', static function (): void {
	foreach (keurmerkhouder_tax_overview_map() as $taxonomy => $config) {
		$path = preg_quote($config['path'], '/');

		// 'top' prepends: add lowest-priority rules first so pagination wins over term.
		// Overview = CPT archive + overview flag (keeps FacetWP / Query block working).
		add_rewrite_rule(
			'^' . $path . '/?$',
			'index.php?post_type=keurmerkhouder&keurmerkhouder_tax_overview=' . $taxonomy,
			'top'
		);
		add_rewrite_rule(
			'^' . $path . '/(.+?)/?$',
			'index.php?' . $taxonomy . '=$matches[1]',
			'top'
		);
		add_rewrite_rule(
			'^' . $path . '/(.+?)/page/?([0-9]{1,})/?$',
			'index.php?' . $taxonomy . '=$matches[1]&paged=$matches[2]',
			'top'
		);
	}
}, 11);

add_filter('query_vars', static function (array $vars): array {
	$vars[] = 'keurmerkhouder_tax_overview';

	return $vars;
});

add_action('parse_query', static function (\WP_Query $query): void {
	if (empty($query->query_vars['keurmerkhouder_tax_overview'])) {
		return;
	}

	$query->is_home = false;
	$query->is_page = false;
	$query->is_singular = false;
	$query->is_tax = false;
	$query->is_404 = false;
	$query->is_archive = true;
	$query->is_post_type_archive = true;
	$query->query_vars['post_type'] = 'keurmerkhouder';
});

add_action('pre_get_posts', static function (\WP_Query $query): void {
	if (is_admin() || !$query->is_main_query()) {
		return;
	}

	if (!empty($query->query_vars['keurmerkhouder_tax_overview'])) {
		$query->set('post_type', 'keurmerkhouder');
		return;
	}

	if ($query->is_tax(['organisatietype', 'specialisaties'])) {
		$query->set('post_type', 'keurmerkhouder');
	}
});

add_filter('pre_handle_404', static function ($preempt, \WP_Query $query) {
	if (!empty($query->query_vars['keurmerkhouder_tax_overview'])) {
		return true;
	}

	return $preempt;
}, 10, 2);

/**
 * Taxonomy overview URLs: use the keurmerkhouders archive template.
 * Individual term archives keep the normal taxonomy template hierarchy
 * (e.g. a Gutenberg "Toont taxonomie: Specialisatie" template).
 */
add_filter('template_include', static function (string $template): string {
	if (get_keurmerkhouder_tax_overview_taxonomy() === '') {
		return $template;
	}

	$templates = [
		'archive-keurmerkhouder.php',
		'archive.php',
		'index.php',
	];

	$located = locate_template($templates);

	return locate_block_template($located, 'archive-keurmerkhouder', $templates) ?: $template;
}, 99);

/**
 * Let FacetWP treat overview URLs as a valid main listing query.
 */
add_filter('facetwp_is_main_query', static function ($is_main_query, $query) {
	if ($query instanceof \WP_Query && $query->is_main_query() && !empty($query->query_vars['keurmerkhouder_tax_overview'])) {
		return true;
	}

	return $is_main_query;
}, 10, 2);

add_filter('body_class', static function (array $classes): array {
	$taxonomy = get_keurmerkhouder_tax_overview_taxonomy();
	if ($taxonomy === '') {
		return $classes;
	}

	$classes[] = 'keurmerkhouder-tax-overview';
	$classes[] = 'keurmerkhouder-tax-overview--' . sanitize_html_class($taxonomy);
	$classes[] = 'post-type-archive';
	$classes[] = 'post-type-archive-keurmerkhouder';

	return $classes;
});

add_filter('document_title_parts', static function (array $parts): array {
	$taxonomy = get_keurmerkhouder_tax_overview_taxonomy();
	if ($taxonomy === '') {
		return $parts;
	}

	$map = keurmerkhouder_tax_overview_map();
	$parts['title'] = $map[$taxonomy]['label'];

	return $parts;
});

add_filter('get_the_archive_title', static function (string $title): string {
	$overview = get_keurmerkhouder_tax_overview_taxonomy();
	if ($overview !== '') {
		return keurmerkhouder_tax_overview_map()[$overview]['label'];
	}

	if (is_tax('organisatietype') || is_tax('specialisaties')) {
		$term = get_queried_object();
		if ($term instanceof \WP_Term) {
			return $term->name;
		}
	}

	return $title;
});

add_filter('get_the_archive_title_prefix', static function (string $prefix): string {
	if (
		get_keurmerkhouder_tax_overview_taxonomy() !== ''
		|| is_tax('organisatietype')
		|| is_tax('specialisaties')
		|| is_post_type_archive('keurmerkhouder')
	) {
		return '';
	}

	return $prefix;
});

/**
 * Contact / NAW details on single keurmerkhouder.
 * Usage: [keurmerkhouder_gegevens]
 */
add_shortcode('keurmerkhouder_gegevens', __NAMESPACE__ . '\\render_keurmerkhouder_details');

/**
 * Normalize Dutch postcodes to "1234 AB" (space + uppercase).
 */
function format_dutch_postcode(string $postcode): string
{
	$normalized = strtoupper((string) preg_replace('/\s+/', '', trim($postcode)));

	if (preg_match('/^(\d{4})([A-Z]{2})$/', $normalized, $matches)) {
		return $matches[1] . ' ' . $matches[2];
	}

	return strtoupper(trim($postcode));
}

function render_keurmerkhouder_details(): string
{
	if (!is_singular('keurmerkhouder') || !function_exists('get_field')) {
		return '';
	}

	$post_id = get_the_ID();
	$adres = trim((string) get_field('adres', $post_id));
	$postcode = format_dutch_postcode((string) get_field('postcode', $post_id));
	$woonplaats = trim((string) get_field('woonplaats', $post_id));
	$telefoon = trim((string) get_field('telefoonnnummer', $post_id));
	$email = trim((string) get_field('email', $post_id));
	$kvk = trim((string) get_field('kvk', $post_id));
	$website = trim((string) get_field('website', $post_id));

	$parts = [];

	if ($adres !== '') {
		$parts[] = sprintf(
			'<p class="keurmerkhouder-details__address">%s</p>',
			esc_html($adres)
		);
	}

	$plaatsregel = trim($postcode . ' ' . $woonplaats);
	if ($plaatsregel !== '') {
		$parts[] = sprintf(
			'<p class="keurmerkhouder-details__place">%s</p>',
			esc_html($plaatsregel)
		);
	}

	if ($telefoon !== '') {
		$tel_href = (string) preg_replace('/[^\d+]/', '', $telefoon);
		$parts[] = sprintf(
			'<p class="keurmerkhouder-details__phone"><a href="%1$s">%2$s</a></p>',
			esc_url('tel:' . $tel_href),
			esc_html($telefoon)
		);
	}

	if ($email !== '') {
		$parts[] = sprintf(
			'<p class="keurmerkhouder-details__email"><a href="%1$s">%2$s</a></p>',
			esc_url('mailto:' . $email),
			esc_html($email)
		);
	}

	if ($kvk !== '') {
		$parts[] = sprintf(
			'<p class="keurmerkhouder-details__kvk">KVK: %s</p>',
			esc_html($kvk)
		);
	}

	if ($website !== '') {
		$parts[] = sprintf(
			'<div class="wp-block-buttons keurmerkhouder-details__website"><div class="wp-block-button is-style-outline is-style-outline--5"><a class="wp-block-button__link has-contrast-color has-novenair-background-color has-text-color has-background has-link-color wp-element-button" href="%1$s" rel="noopener noreferrer" target="_blank">%2$s</a></div></div>',
			esc_url($website),
			esc_html__('Bekijk website', 'indrukwekkend')
		);
	}

	if (has_post_thumbnail($post_id)) {
		$image = get_the_post_thumbnail(
			$post_id,
			'medium',
			[
				'alt' => get_the_title($post_id),
			]
		);

		if ($image) {
			if ($website !== '') {
				$parts[] = sprintf(
					'<figure class="wp-block-post-featured-image keurmerkhouder-details__logo"><a class="keurmerkhouder-logo-link" href="%1$s" rel="noopener noreferrer" target="_blank">%2$s</a></figure>',
					esc_url($website),
					$image
				);
			} else {
				$parts[] = sprintf(
					'<figure class="wp-block-post-featured-image keurmerkhouder-details__logo">%s</figure>',
					$image
				);
			}
		}
	}

	if (!$parts) {
		return '';
	}

	return '<div class="keurmerkhouder-details">' . implode('', $parts) . '</div>';
}

/**
 * FacetWP-compatible listing for keurmerkhouders.
 * Usage: [keurmerkhouders_lijst]
 */
add_shortcode('keurmerkhouders_lijst', __NAMESPACE__ . '\\render_keurmerkhouders_list');

function render_keurmerkhouders_list(): string
{
	$paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));

	$query = new \WP_Query(
		[
			'post_type' => 'keurmerkhouder',
			'post_status' => 'publish',
			'posts_per_page' => 12,
			'paged' => $paged,
			'orderby' => 'title',
			'order' => 'ASC',
			'facetwp' => true,
		]
	);

	ob_start();
	?>
	<div class="facetwp-template keurmerkhouders-list">
		<?php if ($query->have_posts()) : ?>
			<ul class="keurmerkhouders-list__items">
				<?php
				while ($query->have_posts()) :
					$query->the_post();
					$post_id = get_the_ID();
					$woonplaats = function_exists('get_field') ? (string) get_field('woonplaats', $post_id) : '';
					$website = function_exists('get_field') ? (string) get_field('website', $post_id) : '';
					$organisatietypes = get_the_terms($post_id, 'organisatietype');
					$specialisaties = get_the_terms($post_id, 'specialisaties');
					?>
					<li class="keurmerkhouders-list__item" data-post-id="<?php echo esc_attr((string) $post_id); ?>">
						<article <?php post_class('keurmerkhouder-card'); ?>>
							<a class="keurmerkhouder-card__link" href="<?php the_permalink(); ?>">
								<?php if (has_post_thumbnail()) : ?>
									<span class="keurmerkhouder-card__logo">
										<?php the_post_thumbnail('medium', ['alt' => get_the_title()]); ?>
									</span>
								<?php endif; ?>

								<span class="keurmerkhouder-card__body">
									<h3 class="keurmerkhouder-card__title"><?php the_title(); ?></h3>

									<?php if (is_array($organisatietypes) && $organisatietypes) : ?>
										<span class="keurmerkhouder-card__types">
											<?php echo esc_html(implode(', ', wp_list_pluck($organisatietypes, 'name'))); ?>
										</span>
									<?php endif; ?>

									<?php if (has_excerpt() || get_the_content()) : ?>
										<span class="keurmerkhouder-card__excerpt">
											<?php echo esc_html(wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 28)); ?>
										</span>
									<?php endif; ?>

									<?php if (is_array($specialisaties) && $specialisaties) : ?>
										<span class="keurmerkhouder-card__tags">
											<?php echo esc_html(implode(' · ', wp_list_pluck($specialisaties, 'name'))); ?>
										</span>
									<?php endif; ?>

									<?php if ($woonplaats) : ?>
										<span class="keurmerkhouder-card__place"><?php echo esc_html($woonplaats); ?></span>
									<?php endif; ?>
								</span>
							</a>

							<?php if ($website) : ?>
								<p class="keurmerkhouder-card__website">
									<a href="<?php echo esc_url($website); ?>" rel="noopener noreferrer" target="_blank">
										<?php esc_html_e('Website', 'indrukwekkend'); ?>
									</a>
								</p>
							<?php endif; ?>
						</article>
					</li>
				<?php endwhile; ?>
			</ul>
		<?php else : ?>
			<p class="keurmerkhouders-list__empty">
				<?php esc_html_e('Geen keurmerkhouders gevonden voor deze filters.', 'indrukwekkend'); ?>
			</p>
		<?php endif; ?>
	</div>
	<?php
	wp_reset_postdata();

	return (string) ob_get_clean();
}

/**
 * Link the featured image (logo) on single keurmerkhouder to the ACF website field.
 */
add_filter('render_block_core/post-featured-image', __NAMESPACE__ . '\\link_keurmerkhouder_featured_image', 10, 1);

function link_keurmerkhouder_featured_image(string $content): string
{
	if ($content === '' || !is_singular('keurmerkhouder') || !function_exists('get_field')) {
		return $content;
	}

	$website = trim((string) get_field('website', get_the_ID()));
	if ($website === '') {
		return $content;
	}

	$href = esc_url($website);
	$open = sprintf(
		'<a class="keurmerkhouder-logo-link" href="%s" rel="noopener noreferrer" target="_blank">',
		$href
	);

	// Already linked (e.g. block "Link to post"): replace with website URL + target.
	if (preg_match('#<a\b[^>]*>#i', $content)) {
		$content = (string) preg_replace(
			'#<a\b([^>]*)>#i',
			$open,
			$content,
			1
		);

		return $content;
	}

	// Wrap figure contents in the website link.
	return (string) preg_replace(
		'#(<figure\b[^>]*>)(.*?)(</figure>)#is',
		'$1' . $open . '$2</a>$3',
		$content,
		1
	);
}
