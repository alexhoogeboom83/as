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
                'content' => '<strong>Heb je vragen? </strong><br><strong>Neem contact op met een expert!&nbsp;</strong><br><strong><a href="tel:0800 0200431">0800 0200431</a></strong>'
              ) ),
						) ),
						array( 'core/column', array(), array(
              array( 'core/post-featured-image', array() ),
						) ),
				) )
			) ),
			array( 'core/column', array(), array(
					array( 'core/paragraph', array(
							'content' => 'Vul het formulier in en ontdek wat Intercel jou te bieden heeft.'
					) ),
          array( 'gravityforms/form', array(
              'formId' => 2,
              'title' => false,
          ) ),
          array( 'indrukwekkend/pdf-koppeling', array() ),
			) ),
		) ),
	);
 
   $post_type_object = get_post_type_object( 'whitepaper' );
 
   if ($post_type_object) {
     $post_type_object->template = $template;
   }
 }

?>
