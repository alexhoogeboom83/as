<?php

if ( function_exists( 'register_block_style' ) ) {
	function as_register_block_styles() {
		// Columns
		register_block_style(
			'core/columns',
			array(
				'name'  => 'animatie',
				'label' => esc_html__( 'Animatie', 'as' ),
			)
		);

		// Media-Text
		register_block_style(
			'core/media-text',
			array(
				'name'  => 'overlap',
				'label' => esc_html__( 'Uitsteken onder', 'as' ),
			)
		);

		register_block_style(
			'core/media-text',
			array(
				'name'  => 'overlaptop',
				'label' => esc_html__( 'Uitsteken boven', 'as' ),
			)
		);
	}
	add_action( 'init', 'as_register_block_styles' );
}
