<?php

namespace App;
 add_action( 'init', __NAMESPACE__ . '\page_register_template' );
 function page_register_template() {

  $template = array(

		array( 'core/columns', array('align' => 'wide'), array(
			array( 'core/column', array('width'=>'65%'), array(

					array( 'core/paragraph', array(
						'placeholder' => 'Intro tekst'
					) ),
					array( 'core/columns', array(), array(
						array( 'core/column', array(), array(
              array( 'core/list', array(
                'textColor' => 'secondary',
                'placeholder' => 'Intro tekst'
              ) ),

              array( 'core/paragraph', array(
                'content' => '<strong>Heb je vragen?'
              ) ),
						) ),
						array( 'core/column', array(), array(
              array( 'core/post-featured-image', array() ),
						) ),
				) )
			) ),
			array( 'core/column', array(), array(
					array( 'core/paragraph', array(
							'content' => 'Vul het formulier in en ontdek wat AS jou te bieden heeft.'
					) ),
          array( 'gravityforms/form', array(
              'formId' => 2,
              'title' => false,
          ) ),
          array( 'as/pdf-koppeling', array() ),
			) ),
		) ),
	);
 
   $post_type_object = get_post_type_object( 'whitepaper' );
 
   if ($post_type_object) {
     $post_type_object->template = $template;
   }
 }

?>
