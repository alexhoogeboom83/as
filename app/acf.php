<?php

namespace App;
add_filter(
    'acf/settings/save_json',
    function ($path) {
        $targetDir = get_template_directory() . '/acf-json';
        return (file_exists($targetDir) && is_dir($targetDir)) ? $targetDir : $path;
    }
);
add_filter(
    'acf/settings/load_json',
    function ($paths) {
        $paths[] = get_stylesheet_directory() . '/acf-json';
        return $paths;
    }
);

function tt3child_register_acf_blocks() {
    register_block_type( __DIR__ . '/blocks/plaats' );
}

add_action( 'init', __NAMESPACE__ . '\tt3child_register_acf_blocks' );

?>