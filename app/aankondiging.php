<?php

namespace App;

add_action('acf/init', __NAMESPACE__ . '\\register_aankondiging_instellingen');
add_action('wp_body_open', __NAMESPACE__ . '\\render_aankondiging');

function register_aankondiging_instellingen(): void
{
	if (!function_exists('acf_add_options_page') || !function_exists('acf_add_local_field_group')) {
		return;
	}

	acf_add_options_page([
		'page_title' => __('Aankondiging', 'as'),
		'menu_title' => __('Aankondiging', 'as'),
		'menu_slug' => 'aankondiging',
		'capability' => 'edit_pages',
		'redirect' => false,
		'icon_url' => 'dashicons-megaphone',
		'position' => 3,
		'update_button' => __('Opslaan', 'as'),
	]);

	acf_add_local_field_group([
		'key' => 'group_as_aankondiging',
		'title' => __('Aankondiging', 'as'),
		'fields' => [
			[
				'key' => 'field_as_aankondiging_tonen',
				'label' => __('Tonen', 'as'),
				'name' => 'aankondiging_tonen',
				'type' => 'true_false',
				'instructions' => __('Zet de balk bovenaan elke pagina aan. De balk scrolt mee en blijft niet plakken.', 'as'),
				'ui' => 1,
				'ui_on_text' => __('Aan', 'as'),
				'ui_off_text' => __('Uit', 'as'),
			],
			[
				'key' => 'field_as_aankondiging_titel',
				'label' => __('Titel', 'as'),
				'name' => 'aankondiging_titel',
				'type' => 'text',
				'conditional_logic' => aankondiging_veld_logic(),
			],
			[
				'key' => 'field_as_aankondiging_omschrijving',
				'label' => __('Omschrijving', 'as'),
				'name' => 'aankondiging_omschrijving',
				'type' => 'textarea',
				'rows' => 2,
				'new_lines' => '',
				'conditional_logic' => aankondiging_veld_logic(),
			],
			[
				'key' => 'field_as_aankondiging_knop',
				'label' => __('Knop', 'as'),
				'name' => 'aankondiging_knop',
				'type' => 'link',
				'instructions' => __('Knoptekst en link. Laat leeg als er geen knop nodig is.', 'as'),
				'return_format' => 'array',
				'conditional_logic' => aankondiging_veld_logic(),
			],
		],
		'location' => [
			[
				[
					'param' => 'options_page',
					'operator' => '==',
					'value' => 'aankondiging',
				],
			],
		],
		'position' => 'normal',
		'style' => 'default',
		'label_placement' => 'top',
		'active' => true,
	]);
}

function aankondiging_veld_logic(): array
{
	return [
		[
			[
				'field' => 'field_as_aankondiging_tonen',
				'operator' => '==',
				'value' => '1',
			],
		],
	];
}

function render_aankondiging(): void
{
	if (is_admin() || !function_exists('get_field') || !get_field('aankondiging_tonen', 'option')) {
		return;
	}

	$titel = trim((string) get_field('aankondiging_titel', 'option'));
	$tekst = trim((string) get_field('aankondiging_omschrijving', 'option'));
	$knop = get_field('aankondiging_knop', 'option');
	$url = '';
	$label = '';
	$target = '';

	if (is_array($knop)) {
		$url = isset($knop['url']) ? trim((string) $knop['url']) : '';
		$label = isset($knop['title']) ? trim((string) $knop['title']) : '';
		$target = isset($knop['target']) ? trim((string) $knop['target']) : '';
	}

	if ($titel === '' && $tekst === '' && $url === '') {
		return;
	}

	if ($url !== '' && $label === '') {
		$label = __('Meer informatie', 'as');
	}

	echo '<div class="aankondiging" role="region" aria-label="' . esc_attr__('Aankondiging', 'as') . '">';
	echo '<div class="aankondiging-binnen">';

	if ($titel !== '') {
		echo '<p class="aankondiging-titel">' . esc_html($titel) . '</p>';
	}

	if ($tekst !== '') {
		echo '<p class="aankondiging-tekst">' . esc_html($tekst) . '</p>';
	}

	if ($url !== '') {
		$rel = $target === '_blank' ? ' rel="noopener noreferrer"' : '';
		$target_attr = $target !== '' ? ' target="' . esc_attr($target) . '"' : '';

		echo '<a class="aankondiging-knop" href="' . esc_url($url) . '"' . $target_attr . $rel . '>' . esc_html($label) . '</a>';
	}

	echo '</div></div>';
}
