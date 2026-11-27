<?php

namespace App;

const CASE_KLANT_NAAM = 'case_klant_naam';
const CASE_KLANT_BEDRIJF = 'case_klant_bedrijf';
const CASE_KLANT_FOTO = 'case_klant_foto';

add_action('init', __NAMESPACE__ . '\\register_case_klant_meta');
add_action('add_meta_boxes', __NAMESPACE__ . '\\add_case_klant_meta_box');
add_action('save_post_case_study', __NAMESPACE__ . '\\save_case_klant');
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_case_klant_admin');
add_shortcode('case-klant', __NAMESPACE__ . '\\shortcode_case_klant');

function register_case_klant_meta(): void
{
	$can_edit = static function (bool $allowed, string $meta_key, $post_id): bool {
		return current_user_can('edit_post', (int) $post_id);
	};

	foreach ([
		CASE_KLANT_NAAM => __('Naam klant', 'as'),
		CASE_KLANT_BEDRIJF => __('Bedrijf klant', 'as'),
	] as $key => $description) {
		register_post_meta('case_study', $key, [
			'type' => 'string',
			'single' => true,
			'show_in_rest' => true,
			'revisions_enabled' => true,
			'description' => $description,
			'auth_callback' => $can_edit,
			'sanitize_callback' => 'sanitize_text_field',
		]);
	}

	register_post_meta('case_study', CASE_KLANT_FOTO, [
		'type' => 'integer',
		'single' => true,
		'show_in_rest' => true,
		'revisions_enabled' => true,
		'description' => __('Foto klant', 'as'),
		'auth_callback' => $can_edit,
		'sanitize_callback' => __NAMESPACE__ . '\\sanitize_case_klant_foto',
	]);
}

function enqueue_case_klant_admin(string $hook): void
{
	if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
		return;
	}

	$screen = get_current_screen();
	if (!$screen || $screen->post_type !== 'case_study') {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script(
		'as-case-klant-admin',
		get_template_directory_uri() . '/assets/scripts/case-study-admin.js',
		[],
		(string) filemtime(get_template_directory() . '/assets/scripts/case-study-admin.js'),
		true
	);

	wp_register_style('as-case-klant-admin', false, [], false);
	wp_enqueue_style('as-case-klant-admin');
	wp_add_inline_style('as-case-klant-admin', '
		#case-klant .case-klant-veld { margin: 0 0 1.25rem; }
		#case-klant .case-klant-label { display: block; font-weight: 600; margin-bottom: 0.35rem; }
		#case-klant input[type="text"] { width: 100%; max-width: 40rem; }
		#case-klant .case-klant-preview img { display: block; width: 8rem; height: 8rem; object-fit: cover; margin-bottom: 0.5rem; }
		#case-klant .description { margin: 0.35rem 0 0; }
	');
}

function add_case_klant_meta_box(): void
{
	add_meta_box(
		'case-klant',
		__('Klant', 'as'),
		__NAMESPACE__ . '\\render_case_klant_meta_box',
		'case_study',
		'normal',
		'high'
	);
}

function render_case_klant_meta_box(\WP_Post $post): void
{
	wp_nonce_field('case_klant', 'case_klant_nonce');

	$naam = (string) get_post_meta($post->ID, CASE_KLANT_NAAM, true);
	$bedrijf = (string) get_post_meta($post->ID, CASE_KLANT_BEDRIJF, true);
	$foto = sanitize_case_klant_foto(get_post_meta($post->ID, CASE_KLANT_FOTO, true));
	$preview = $foto > 0 ? wp_get_attachment_image($foto, 'medium', false, ['alt' => '']) : '';
	?>
	<div class="case-klant-veld">
		<label class="case-klant-label" for="case_klant_naam"><?php esc_html_e('Naam klant', 'as'); ?></label>
		<input type="text" id="case_klant_naam" name="case_klant_naam" value="<?php echo esc_attr($naam); ?>">
	</div>

	<div class="case-klant-veld">
		<label class="case-klant-label" for="case_klant_foto"><?php esc_html_e('Foto klant', 'as'); ?></label>
		<div class="case-klant-preview" id="case-klant-preview"><?php echo $preview; ?></div>
		<input type="hidden" id="case_klant_foto" name="case_klant_foto" value="<?php echo $foto > 0 ? esc_attr((string) $foto) : ''; ?>">
		<button type="button" class="button" id="case-klant-kies"><?php esc_html_e('Foto kiezen', 'as'); ?></button>
		<button type="button" class="button-link-delete" id="case-klant-verwijder" <?php echo $foto > 0 ? '' : 'hidden'; ?>><?php esc_html_e('Foto verwijderen', 'as'); ?></button>
	</div>

	<div class="case-klant-veld">
		<label class="case-klant-label" for="case_klant_bedrijf"><?php esc_html_e('Bedrijf klant', 'as'); ?></label>
		<input type="text" id="case_klant_bedrijf" name="case_klant_bedrijf" value="<?php echo esc_attr($bedrijf); ?>">
	</div>
	<?php
}

function save_case_klant(int $post_id): void
{
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}

	if (!isset($_POST['case_klant_nonce'])) {
		return;
	}

	$nonce = sanitize_text_field(wp_unslash($_POST['case_klant_nonce']));
	if (!wp_verify_nonce($nonce, 'case_klant')) {
		return;
	}

	if (!current_user_can('edit_post', $post_id)) {
		return;
	}

	set_case_klant_string($post_id, CASE_KLANT_NAAM, sanitize_text_field(wp_unslash($_POST['case_klant_naam'] ?? '')));
	set_case_klant_string($post_id, CASE_KLANT_BEDRIJF, sanitize_text_field(wp_unslash($_POST['case_klant_bedrijf'] ?? '')));

	$foto = sanitize_case_klant_foto(wp_unslash($_POST['case_klant_foto'] ?? ''));
	if ($foto < 1) {
		delete_post_meta($post_id, CASE_KLANT_FOTO);
		return;
	}

	update_post_meta($post_id, CASE_KLANT_FOTO, $foto);
}

function set_case_klant_string(int $post_id, string $key, string $value): void
{
	if ($value === '') {
		delete_post_meta($post_id, $key);
		return;
	}

	update_post_meta($post_id, $key, $value);
}

function sanitize_case_klant_foto(mixed $value): int
{
	$id = absint(is_scalar($value) ? (string) $value : 0);

	if ($id < 1 || !wp_attachment_is_image($id)) {
		return 0;
	}

	return $id;
}

function shortcode_case_klant(mixed $atts = []): string
{
	$atts = shortcode_atts(['deel' => ''], is_array($atts) ? $atts : [], 'case-klant');
	$post_id = get_the_ID();

	if (!$post_id || get_post_type($post_id) !== 'case_study') {
		return '';
	}

	return case_klant_html($post_id, $atts['deel'] === 'kaart');
}

function case_klant_html(int $post_id, bool $link = false): string
{
	$naam = (string) get_post_meta($post_id, CASE_KLANT_NAAM, true);
	$bedrijf = (string) get_post_meta($post_id, CASE_KLANT_BEDRIJF, true);
	$foto = case_klant_foto_html($post_id);

	if ($naam === '' && $bedrijf === '' && $foto === '') {
		return '';
	}

	if ($link && $foto !== '') {
		$permalink = get_permalink($post_id);
		if (is_string($permalink) && $permalink !== '') {
			$foto = '<a href="' . esc_url($permalink) . '">' . $foto . '</a>';
		}
	}

	$html = '<div class="case-klant">';
	$html .= $foto;
	$html .= '<div class="case-klant__tekst">';

	if ($naam !== '') {
		$html .= '<p class="case-klant__naam">' . esc_html($naam) . '</p>';
	}

	if ($bedrijf !== '') {
		$html .= '<p class="case-klant__bedrijf">' . esc_html($bedrijf) . '</p>';
	}

	$html .= '</div></div>';

	return $html;
}

function case_klant_foto_html(int $post_id): string
{
	$foto = sanitize_case_klant_foto(get_post_meta($post_id, CASE_KLANT_FOTO, true));

	if ($foto < 1) {
		return '';
	}

	$alt = (string) get_post_meta($foto, '_wp_attachment_image_alt', true);
	$naam = (string) get_post_meta($post_id, CASE_KLANT_NAAM, true);
	$image = wp_get_attachment_image($foto, 'medium', false, [
		'alt' => $alt !== '' ? $alt : $naam,
		'loading' => 'lazy',
	]);

	return is_string($image) ? $image : '';
}
