<?php 

namespace indrukwekkendimages;
add_action( 'init', __NAMESPACE__ . '\add_custom_image_sizes' );
add_filter( 'image_size_names_choose', __NAMESPACE__ . '\custom_sizes' );

function add_custom_image_sizes() {
	add_image_size( 'vierkant', 600, 600, array( 'center', 'center' ) ); 
	add_image_size( 'rechthoek', 600, 400, array( 'center', 'center' ) );
}

function custom_sizes( $sizes ) {
	return array_merge( $sizes, array(
		'vierkant' => __('Vierkant'),
		'rechthoek' => __('Rechtboek'),
	) );
}

?>