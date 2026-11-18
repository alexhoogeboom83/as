<?php

if ( function_exists( 'register_block_style' ) ) {
	function indrukwekkend_register_block_styles() {
		// Columns
		register_block_style(
			'core/columns',
			array(
				'name'  => 'animatie',
				'label' => esc_html__( 'Animatie', 'indrukwekkend' ),
			)
		);

		// Media-Text
		register_block_style(
			'core/media-text',
			array(
				'name'  => 'overlap',
				'label' => esc_html__( 'Uitsteken onder', 'indrukwekkend' ),
			)
		);

		register_block_style(
			'core/media-text',
			array(
				'name'  => 'overlaptop',
				'label' => esc_html__( 'Uitsteken boven', 'indrukwekkend' ),
			)
		);
	}
	add_action( 'init', 'indrukwekkend_register_block_styles' );
}
