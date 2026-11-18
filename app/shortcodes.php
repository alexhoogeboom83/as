<?php
function sub_pagina_att($atts) {
  //set default, deze kan als variabele overgenomen worden in de shortcode
    $default = array(
        'page_id' => get_the_ID(),
        'excerpt' => true,
        'thumbnail' => true,
    );


    //sttribuut is of de default, of het ingevulde attr.
    $a = shortcode_atts($default, $atts);
    //argumenten voor de WPQuery
    $args = array (
       'post_parent' => $a['page_id'],
       'post_type'   => 'page'
    );

    $the_loop = '';
    $the_query = new WP_Query( $args );
    
    // The Loop
    if ( $the_query->have_posts() ) {
  
      while ( $the_query->have_posts() ) {
          $the_query->the_post();

          //inclusive design: https://inclusive-components.design/cards/
          $the_loop .= '<li class="card">';
          
            //image
            if ($a['thumbnail'] == 'true' && has_post_thumbnail() ) {
              $the_loop .= '<div class="img">' . get_the_post_thumbnail(
                get_the_ID(),
                'medium',
                array(
                  'loading' => 'lazy',
                )
              ) . '</div>';
            }

            //text
            $the_loop .= '<div class="text">';
              $the_loop .= '<h3><a href="' . get_the_permalink() . '">'. get_the_title() .'</a></h3>';
              //optionele samenvatting
              if ($a['excerpt'] == 'true' ) {
                $the_loop .= '<p>'. get_the_excerpt( ) . '</p>';
              }

            $the_loop .= '</div>';

          $the_loop .= '</li>';

      }

    } else {
      // no posts found
    }

    /* Restore original Post Data */
    wp_reset_postdata();

    return  
      '<div class="cards"><ul>' 
        . $the_loop .
      '</ul></div>';
}

add_shortcode('sub-paginas', 'sub_pagina_att');

function indrukwekkend_header_menu_shortcode($atts) {
  $atts = shortcode_atts(
    array(
      'location' => '',
      'class' => '',
      'label' => '',
    ),
    $atts
  );

  if (empty($atts['location'])) {
    return '';
  }

  $classes = trim('header-nav ' . $atts['class']);
  $aria_label = $atts['label'] ?: ucwords(str_replace('_', ' ', $atts['location']));

  if (!has_nav_menu($atts['location'])) {
    if ('primary_navigation' !== $atts['location']) {
      return '';
    }

    $fallback_items = wp_list_pages(
      array(
        'title_li' => '',
        'depth' => 1,
        'echo' => false,
      )
    );

    if (empty($fallback_items)) {
      return '';
    }

    return sprintf(
      '<nav class="%1$s" aria-label="%2$s"><ul class="header-nav__list">%3$s</ul></nav>',
      esc_attr($classes),
      esc_attr($aria_label),
      $fallback_items
    );
  }

  return wp_nav_menu(
    array(
      'theme_location' => $atts['location'],
      'container' => 'nav',
      'container_class' => $classes,
      'container_aria_label' => $aria_label,
      'menu_class' => 'header-nav__list',
      'echo' => false,
      'fallback_cb' => false,
      'depth' => 2,
    )
  );
}

add_shortcode('header-menu', 'indrukwekkend_header_menu_shortcode');
