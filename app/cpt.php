<?php

namespace App;

/**
 * Register the Programma's custom post type.
 */
add_action('init', __NAMESPACE__ . '\\register_programmas');
add_action('init', __NAMESPACE__ . '\\register_case_studies');

function register_programmas(): void
{
	register_post_type(
		'programma',
		[
			'labels' => [
				'name' => __('Programma\'s', 'as'),
				'singular_name' => __('Programma', 'as'),
				'add_new' => __('Nieuw toevoegen', 'as'),
				'add_new_item' => __('Nieuw programma', 'as'),
				'edit_item' => __('Programma bewerken', 'as'),
				'new_item' => __('Nieuw programma', 'as'),
				'view_item' => __('Bekijk programma', 'as'),
				'view_items' => __('Bekijk programma\'s', 'as'),
				'search_items' => __('Zoek programma\'s', 'as'),
				'not_found' => __('Geen programma\'s gevonden', 'as'),
				'not_found_in_trash' => __('Geen programma\'s in de prullenbak', 'as'),
				'all_items' => __('Alle programma\'s', 'as'),
				'archives' => __('Programma\'s', 'as'),
				'menu_name' => __('Programma\'s', 'as'),
				'featured_image' => __('Hoofdafbeelding', 'as'),
				'set_featured_image' => __('Hoofdafbeelding instellen', 'as'),
				'remove_featured_image' => __('Hoofdafbeelding verwijderen', 'as'),
				'use_featured_image' => __('Als hoofdafbeelding gebruiken', 'as'),
			],
			'public' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_rest' => true,
			'has_archive' => 'programmas',
			'rewrite' => [
				'slug' => 'programmas',
				'with_front' => false,
			],
			'menu_icon' => 'dashicons-calendar-alt',
			'menu_position' => 21,
			'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions'],
		]
	);
}

function register_case_studies(): void
{
	register_post_type(
		'case_study',
		[
			'labels' => [
				'name' => __('Case studies', 'as'),
				'singular_name' => __('Case study', 'as'),
				'add_new' => __('Nieuw toevoegen', 'as'),
				'add_new_item' => __('Nieuwe case study', 'as'),
				'edit_item' => __('Case study bewerken', 'as'),
				'new_item' => __('Nieuwe case study', 'as'),
				'view_item' => __('Bekijk case study', 'as'),
				'view_items' => __('Bekijk case studies', 'as'),
				'search_items' => __('Zoek case studies', 'as'),
				'not_found' => __('Geen case studies gevonden', 'as'),
				'not_found_in_trash' => __('Geen case studies in de prullenbak', 'as'),
				'all_items' => __('Alle case studies', 'as'),
				'archives' => __('Case studies', 'as'),
				'menu_name' => __('Case studies', 'as'),
			],
			'public' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'show_in_rest' => true,
			'has_archive' => 'case-studies',
			'rewrite' => [
				'slug' => 'case-studies',
				'with_front' => false,
			],
			'menu_icon' => 'dashicons-portfolio',
			'menu_position' => 22,
			'supports' => ['title', 'editor', 'excerpt', 'revisions'],
		]
	);
}

add_action('init', static function (): void {
	if (get_option('as_cpt_rewrite_version') === '2') {
		return;
	}

	flush_rewrite_rules(false);
	update_option('as_cpt_rewrite_version', '2');
}, 20);
