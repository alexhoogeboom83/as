<?php

namespace App;
add_action('wp_enqueue_scripts', function () {
    $manifest_path = get_template_directory() . '/dist/assets.json';
    $version = indrukwekkend_get_theme_version();

    if (defined('WP_DEBUG') && WP_DEBUG === true) {
        $version = time();
    }
    if (file_exists($manifest_path)) {
        $manifest = json_decode(file_get_contents($manifest_path), true);
        if (isset($manifest['scripts/main.js'])) {
            wp_enqueue_script(
                'theme',
                get_template_directory_uri() . '/dist/' . $manifest['scripts/main.js'],
                [],
                null,
                [
                    'in_footer' => true,
                    'strategy' => 'defer',
                ]
            );
        }
        if (isset($manifest['styles/main.css'])) {
            wp_enqueue_style(
                'theme',
                get_template_directory_uri() . '/dist/' . $manifest['styles/main.css'],
                [],
                null
            );
        }
    } else {
        wp_enqueue_script(
            'theme',
            get_template_directory_uri() . '/dist/scripts/main.js',
            [],
            $version,
            [
                'in_footer' => true,
                'strategy' => 'defer',
            ]
        );
        wp_enqueue_style('theme', get_template_directory_uri() . '/dist/styles/main.css', [], $version);
    }

    if (is_single() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
}, 100);

add_action('wp_head', function () {
    $base = get_template_directory_uri() . '/assets/fonts';

    // Variable fonts from theme.json, used above the fold.
    $fonts = [
        $base . '/Roboto/roboto.ttf',
        $base . '/Oswald/oswald.ttf',
    ];

    foreach ($fonts as $font) {
        printf(
            '<link rel="preload" href="%s" as="font" type="font/ttf" crossorigin="anonymous">' . "\n",
            esc_url($font)
        );
    }
}, 1);

add_action('after_setup_theme', function () {
    add_theme_support( 'wp-block-styles' );
    register_nav_menus([
        'primary_navigation' => __('Primary Navigation', 'indrukwekkend'),
        'top_navigation' => __('Top Navigation', 'indrukwekkend'),
    ]);
    add_theme_support( 'responsive-embeds' );
    remove_theme_support( 'core-block-patterns' );
}, 20);

add_action('enqueue_block_editor_assets', function () {
    $manifest_path = get_template_directory() . '/dist/assets.json';
    $version = indrukwekkend_get_theme_version();

    if (defined('WP_DEBUG') && WP_DEBUG === true) {
        $version = time();
    }

    if (file_exists($manifest_path)) {
        $manifest = json_decode(file_get_contents($manifest_path), true);

        if (isset($manifest['styles/style-editor.css'])) {
            wp_enqueue_style(
                'theme-editor',
                get_template_directory_uri() . '/dist/' . $manifest['styles/style-editor.css'],
                [],
                null
            );
            return;
        }
    }

    // fallback (dev / zonder manifest)
    wp_enqueue_style(
        'theme-editor',
        get_template_directory_uri() . '/dist/styles/style-editor.css',
        [],
        $version
    );
});

add_action('wp_print_styles', function () {
   if ( !is_user_logged_in() ) {
    wp_deregister_style( 'dashicons' ); 
   }

}, 100);

function indrukwekkend_get_theme_version() {
    $theme_info = wp_get_theme( get_template() );
    return $theme_info->get( 'Version' );
}
