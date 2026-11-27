<?php

namespace App;

const ERVARING_OMSCHRIJVING = 'ervaring_omschrijving';
const ERVARING_BEDRIJF = 'ervaring_bedrijf';
const ERVARING_PROGRAMMA = 'ervaring_programma';
const ERVARING_PROGRAMMA_NAAM = 'ervaring_programma_naam';

add_action('init', __NAMESPACE__ . '\\register_ervaringen');
add_action('init', __NAMESPACE__ . '\\register_ervaring_meta');
add_action('init', __NAMESPACE__ . '\\register_ervaringen_block');
add_action('add_meta_boxes', __NAMESPACE__ . '\\add_ervaring_meta_box');
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_ervaring_admin');
add_action('save_post_ervaring', __NAMESPACE__ . '\\save_ervaring');
add_filter('enter_title_here', __NAMESPACE__ . '\\ervaring_title_placeholder', 10, 2);

function register_ervaringen(): void
{
	register_post_type(
		'ervaring',
		[
			'labels' => [
				'name' => __('Ervaringen', 'as'),
				'singular_name' => __('Ervaring', 'as'),
				'add_new' => __('Nieuw toevoegen', 'as'),
				'add_new_item' => __('Nieuwe ervaring', 'as'),
				'edit_item' => __('Ervaring bewerken', 'as'),
				'new_item' => __('Nieuwe ervaring', 'as'),
				'search_items' => __('Zoek ervaringen', 'as'),
				'not_found' => __('Geen ervaringen gevonden', 'as'),
				'not_found_in_trash' => __('Geen ervaringen in de prullenbak', 'as'),
				'all_items' => __('Alle ervaringen', 'as'),
				'menu_name' => __('Ervaringen', 'as'),
				'featured_image' => __('Uitgelichte afbeelding', 'as'),
				'set_featured_image' => __('Uitgelichte afbeelding instellen', 'as'),
				'remove_featured_image' => __('Uitgelichte afbeelding verwijderen', 'as'),
				'use_featured_image' => __('Als uitgelichte afbeelding gebruiken', 'as'),
			],
			'public' => false,
			'publicly_queryable' => false,
			'exclude_from_search' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_in_admin_bar' => false,
			'show_in_rest' => true,
			'has_archive' => false,
			'rewrite' => false,
			'query_var' => false,
			'menu_icon' => 'dashicons-format-quote',
			'menu_position' => 23,
			'supports' => ['title', 'thumbnail', 'revisions'],
		]
	);
}

function register_ervaring_meta(): void
{
	$can_edit = static function (bool $allowed, string $meta_key, $post_id): bool {
		return current_user_can('edit_post', (int) $post_id);
	};

	register_post_meta('ervaring', ERVARING_OMSCHRIJVING, [
		'type' => 'string',
		'single' => true,
		'show_in_rest' => true,
		'revisions_enabled' => true,
		'description' => __('Omschrijving', 'as'),
		'auth_callback' => $can_edit,
		'sanitize_callback' => 'wp_kses_post',
	]);

	register_post_meta('ervaring', ERVARING_BEDRIJF, [
		'type' => 'string',
		'single' => true,
		'show_in_rest' => true,
		'revisions_enabled' => true,
		'description' => __('Bedrijf', 'as'),
		'auth_callback' => $can_edit,
		'sanitize_callback' => 'sanitize_text_field',
	]);

	register_post_meta('ervaring', ERVARING_PROGRAMMA, [
		'type' => 'integer',
		'single' => true,
		'show_in_rest' => true,
		'revisions_enabled' => true,
		'description' => __('Programma', 'as'),
		'auth_callback' => $can_edit,
		'sanitize_callback' => __NAMESPACE__ . '\\sanitize_ervaring_programma',
	]);

	register_post_meta('ervaring', ERVARING_PROGRAMMA_NAAM, [
		'type' => 'string',
		'single' => true,
		'show_in_rest' => true,
		'revisions_enabled' => true,
		'description' => __('Eigen programmanaam', 'as'),
		'auth_callback' => $can_edit,
		'sanitize_callback' => 'sanitize_text_field',
	]);
}

function register_ervaringen_block(): void
{
	$script = get_template_directory() . '/assets/scripts/ervaringen-block.js';

	wp_register_script(
		'as-ervaringen-block',
		get_template_directory_uri() . '/assets/scripts/ervaringen-block.js',
		['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-i18n', 'wp-server-side-render'],
		file_exists($script) ? (string) filemtime($script) : null,
		true
	);

	register_block_type(
		'as/ervaringen',
		[
			'api_version' => 3,
			'title' => __('Ervaringen', 'as'),
			'description' => __('Toon een of meer ervaringen op deze pagina.', 'as'),
			'category' => 'text',
			'icon' => 'format-quote',
			'keywords' => [__('ervaring', 'as'), __('review', 'as')],
			'attributes' => [
				'ids' => [
					'type' => 'array',
					'default' => [],
					'items' => [
						'type' => 'number',
					],
				],
			],
			'supports' => [
				'html' => false,
				'align' => ['wide', 'full'],
				'multiple' => true,
			],
			'editor_script' => 'as-ervaringen-block',
			'render_callback' => __NAMESPACE__ . '\\render_ervaringen_block',
		]
	);
}

function ervaring_title_placeholder(string $placeholder, \WP_Post $post): string
{
	if ($post->post_type === 'ervaring') {
		return __('Titel', 'as');
	}

	return $placeholder;
}

function enqueue_ervaring_admin(string $hook): void
{
	if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
		return;
	}

	$screen = get_current_screen();
	if (!$screen || $screen->post_type !== 'ervaring') {
		return;
	}

	wp_enqueue_editor();

	wp_register_style('as-ervaring-admin', false, [], false);
	wp_enqueue_style('as-ervaring-admin');
	wp_add_inline_style('as-ervaring-admin', '
		#ervaring-gegevens .description { margin-top: 0; }
		#ervaring-gegevens .ervaring-veld { margin: 0 0 1.25rem; }
		#ervaring-gegevens .ervaring-label { display: block; font-weight: 600; margin-bottom: 0.35rem; }
		#ervaring-gegevens input[type="text"],
		#ervaring-gegevens select { width: 100%; max-width: 40rem; }
		#ervaring-gegevens .wp-editor-wrap { max-width: 40rem; }
		#ervaring-gegevens .ervaring-hint { margin: 0.35rem 0 0; }
		#ervaring-programma-eigen[hidden] { display: none; }
	');

	wp_register_script('as-ervaring-admin', false, [], false, true);
	wp_enqueue_script('as-ervaring-admin');
	wp_add_inline_script('as-ervaring-admin', "
		(function () {
			var select = document.getElementById('ervaring_programma');
			var eigen = document.getElementById('ervaring-programma-eigen');
			if (!select || !eigen) {
				return;
			}
			var sync = function () {
				eigen.hidden = select.value !== '';
			};
			select.addEventListener('change', sync);
			sync();
		}());
	");
}

function add_ervaring_meta_box(): void
{
	add_meta_box(
		'ervaring-gegevens',
		__('Ervaring', 'as'),
		__NAMESPACE__ . '\\render_ervaring_meta_box',
		'ervaring',
		'normal',
		'high'
	);
}

function render_ervaring_meta_box(\WP_Post $post): void
{
	wp_nonce_field('ervaring_gegevens', 'ervaring_gegevens_nonce');

	$omschrijving = (string) get_post_meta($post->ID, ERVARING_OMSCHRIJVING, true);
	$bedrijf = (string) get_post_meta($post->ID, ERVARING_BEDRIJF, true);
	$programma_id = (int) get_post_meta($post->ID, ERVARING_PROGRAMMA, true);
	$programma_naam = (string) get_post_meta($post->ID, ERVARING_PROGRAMMA_NAAM, true);
	?>
	<p class="description"><?php esc_html_e('Plaats deze ervaring op een pagina of bericht met het blok Ervaringen. De titel is de naam.', 'as'); ?></p>

	<div class="ervaring-veld">
		<label class="ervaring-label" for="ervaring_omschrijving"><?php esc_html_e('Omschrijving', 'as'); ?></label>
		<?php
		wp_editor($omschrijving, 'ervaring_omschrijving', [
			'textarea_name' => 'ervaring_omschrijving',
			'textarea_rows' => 8,
			'media_buttons' => false,
			'teeny' => false,
			'quicktags' => true,
			'tinymce' => [
				'toolbar1' => 'formatselect,bold,italic,link,unlink,bullist,numlist',
				'toolbar2' => '',
				'block_formats' => 'Paragraaf=p',
			],
		]);
		?>
	</div>

	<div class="ervaring-veld">
		<label class="ervaring-label" for="ervaring_bedrijf"><?php esc_html_e('Bedrijf', 'as'); ?></label>
		<input type="text" id="ervaring_bedrijf" name="ervaring_bedrijf" value="<?php echo esc_attr($bedrijf); ?>">
	</div>

	<div class="ervaring-veld">
		<label class="ervaring-label" for="ervaring_programma"><?php esc_html_e('Gevolgd programma', 'as'); ?></label>
		<select id="ervaring_programma" name="ervaring_programma">
			<option value=""><?php esc_html_e('Geen programma uit de lijst', 'as'); ?></option>
			<?php foreach (ervaring_programmas($programma_id) as $programma) : ?>
				<option value="<?php echo esc_attr((string) $programma->ID); ?>" <?php selected($programma_id, $programma->ID); ?>>
					<?php echo esc_html(ervaring_programma_label($programma)); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="ervaring-veld" id="ervaring-programma-eigen" <?php echo $programma_id > 0 ? 'hidden' : ''; ?>>
		<label class="ervaring-label" for="ervaring_programma_naam"><?php esc_html_e('Eigen programmanaam', 'as'); ?></label>
		<input type="text" id="ervaring_programma_naam" name="ervaring_programma_naam" value="<?php echo esc_attr($programma_naam); ?>">
		<p class="description ervaring-hint"><?php esc_html_e('Vul dit in als het programma niet (meer) in de lijst staat.', 'as'); ?></p>
	</div>
	<?php
}

function save_ervaring(int $post_id): void
{
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}

	if (!isset($_POST['ervaring_gegevens_nonce'])) {
		return;
	}

	$nonce = sanitize_text_field(wp_unslash($_POST['ervaring_gegevens_nonce']));
	if (!wp_verify_nonce($nonce, 'ervaring_gegevens')) {
		return;
	}

	if (!current_user_can('edit_post', $post_id)) {
		return;
	}

	$omschrijving = wp_kses_post(wp_unslash($_POST['ervaring_omschrijving'] ?? ''));
	set_ervaring_string($post_id, ERVARING_OMSCHRIJVING, $omschrijving);
	set_ervaring_string($post_id, ERVARING_BEDRIJF, sanitize_text_field(wp_unslash($_POST['ervaring_bedrijf'] ?? '')));
	$programma_id = sanitize_ervaring_programma(wp_unslash($_POST['ervaring_programma'] ?? ''));
	set_ervaring_programma($post_id, $programma_id);
	set_ervaring_string(
		$post_id,
		ERVARING_PROGRAMMA_NAAM,
		$programma_id > 0 ? '' : sanitize_text_field(wp_unslash($_POST['ervaring_programma_naam'] ?? ''))
	);
	delete_post_meta($post_id, 'ervaring_naam');
}

function ervaring_programma_html(int $programma_id, string $eigen_naam = ''): string
{
	$programma_id = sanitize_ervaring_programma($programma_id);
	$programma = $programma_id > 0 ? get_post($programma_id) : null;
	$naam = '';

	if ($programma instanceof \WP_Post && $programma->post_status === 'publish') {
		$titel = trim(get_the_title($programma));
		$permalink = get_permalink($programma);

		if ($titel !== '') {
			$naam = esc_html($titel);
			if (is_string($permalink) && $permalink !== '') {
				$naam = '<a href="' . esc_url($permalink) . '">' . $naam . '</a>';
			}
		}
	}

	if ($naam === '') {
		$eigen_naam = trim($eigen_naam);
		if ($eigen_naam === '') {
			return '';
		}
		$naam = esc_html($eigen_naam);
	}

	return '<p class="ervaring__programma">' . esc_html__('Programma:', 'as') . ' ' . $naam . '</p>';
}

function ervaring_omschrijving_html(string $tekst): string
{
	$tekst = trim($tekst);

	if ($tekst === '' || trim(wp_strip_all_tags($tekst)) === '') {
		return '';
	}

	if (!preg_match('/<(p|ul|ol|h[1-6]|blockquote)\b/i', $tekst)) {
		$tekst = wpautop($tekst);
	}

	return wp_kses_post($tekst);
}

function ervaring_programmas(int $selected = 0): array
{
	$posts = get_posts([
		'post_type' => 'programma',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'orderby' => 'title',
		'order' => 'ASC',
		'no_found_rows' => true,
		'update_post_term_cache' => false,
	]);

	$posts = array_values(array_filter($posts, static function ($post): bool {
		return $post instanceof \WP_Post;
	}));

	$ids = array_map(static function (\WP_Post $post): int {
		return (int) $post->ID;
	}, $posts);

	if ($selected > 0 && !in_array($selected, $ids, true)) {
		$current = get_post($selected);
		if ($current instanceof \WP_Post && $current->post_type === 'programma' && $current->post_status !== 'trash') {
			$posts[] = $current;
		}
	}

	return $posts;
}

function ervaring_programma_label(\WP_Post $programma): string
{
	$titel = trim(get_the_title($programma));
	if ($titel === '') {
		$titel = __('(zonder titel)', 'as');
	}

	if ($programma->post_status === 'publish') {
		return $titel;
	}

	$status = get_post_status_object($programma->post_status);

	return $titel . ' (' . ($status->label ?? $programma->post_status) . ')';
}

function sanitize_ervaring_programma(mixed $value): int
{
	$id = absint(is_scalar($value) ? (string) $value : 0);
	$post = $id > 0 ? get_post($id) : null;

	if (!$post instanceof \WP_Post || $post->post_type !== 'programma' || $post->post_status === 'trash') {
		return 0;
	}

	return $id;
}

function set_ervaring_programma(int $post_id, int $programma_id): void
{
	if ($programma_id < 1) {
		delete_post_meta($post_id, ERVARING_PROGRAMMA);
		return;
	}

	update_post_meta($post_id, ERVARING_PROGRAMMA, $programma_id);
}

function set_ervaring_string(int $post_id, string $key, string $value): void
{
	if ($value === '') {
		delete_post_meta($post_id, $key);
		return;
	}

	update_post_meta($post_id, $key, $value);
}

function render_ervaringen_block(array $attributes): string
{
	$ids = [];

	foreach ($attributes['ids'] ?? [] as $id) {
		$id = absint($id);
		if ($id > 0) {
			$ids[] = $id;
		}
	}

	if ($ids === []) {
		return '';
	}

	$items = '';

	foreach ($ids as $id) {
		$items .= render_ervaring_html($id);
	}

	if ($items === '') {
		return '';
	}

	return '<div ' . get_block_wrapper_attributes(['class' => 'ervaringen']) . '>' . $items . '</div>';
}

function render_ervaring_html(int $post_id): string
{
	$post = get_post($post_id);

	if (!$post instanceof \WP_Post || $post->post_type !== 'ervaring' || $post->post_status !== 'publish') {
		return '';
	}

	$titel = trim(get_the_title($post));
	$tekst = ervaring_omschrijving_html((string) get_post_meta($post_id, ERVARING_OMSCHRIJVING, true));
	$bedrijf = trim((string) get_post_meta($post_id, ERVARING_BEDRIJF, true));
	$programma = ervaring_programma_html(
		(int) get_post_meta($post_id, ERVARING_PROGRAMMA, true),
		(string) get_post_meta($post_id, ERVARING_PROGRAMMA_NAAM, true)
	);
	$thumbnail = (int) get_post_thumbnail_id($post);
	$foto = $thumbnail > 0 ? wp_get_attachment_image($thumbnail, 'medium', false, ['class' => 'ervaring__img']) : '';

	if ($titel === '' && $tekst === '' && $bedrijf === '' && $programma === '' && $foto === '') {
		return '';
	}

	$class = 'ervaring' . ($foto !== '' ? ' heeft-foto' : '');
	$html = '<article class="' . esc_attr($class) . '">';

	if ($foto !== '') {
		$html .= '<figure class="ervaring__foto">' . $foto . '</figure>';
	}

	$html .= '<div class="ervaring__inhoud">';

	if ($titel !== '') {
		$html .= '<h3 class="ervaring__titel">' . esc_html($titel) . '</h3>';
	}

	if ($tekst !== '') {
		$html .= '<div class="ervaring__tekst">' . $tekst . '</div>';
	}

	if ($bedrijf !== '') {
		$html .= '<p class="ervaring__persoon"><span class="ervaring__bedrijf">' . esc_html($bedrijf) . '</span></p>';
	}

	if ($programma !== '') {
		$html .= $programma;
	}

	$html .= '</div></article>';

	return $html;
}
