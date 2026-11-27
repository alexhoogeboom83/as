<?php
$sage_error = static function ($message, $title = '') {
	if (wp_doing_ajax()) {
		wp_die($message, $title);
	}

	trigger_error(wp_strip_all_tags($title . ' ' . $message), E_USER_ERROR);
};

array_map(function ($file) use ($sage_error) {
	$file = "/app/{$file}.php";
	if (!locate_template($file, true, true)) {
		$sage_error(
    sprintf(
        __( 'Error locating <code>%s</code> for inclusion.', 'as' ),
        $file
    ),
    __( 'File not found', 'as' )
);
	}
}, [ 'setup', 'acf', 'cpt', 'programma', 'case-study', 'ervaring', 'aankondiging', 'filters', 'disable', 'block-styles', 'custom-templates', 'shortcodes', 'images']);

// Custom login screen
function qot_login() {
	$logo = esc_url(get_template_directory_uri() . '/dist/images/logo.png');
	echo '<style type="text/css">
		body { background: #fff; }
		.login h1 a {
			background-image: url("' . $logo . '") !important;
			height: 150px !important;
			width: 220px !important;
			background-size: 220px auto !important;
		}
		.login form {
			background: #f4f4f4;
			border-width: 2px;
			border-color: #3f88c5;
			border-radius: 4px;
		}
	</style>';
}
add_action('login_head', 'qot_login');

add_filter('login_headerurl', function () {
	return home_url('/');
});

add_filter('login_headertext', function () {
	return get_bloginfo('name');
});

// Allow SVG
function cc_mime_types($mimes) {
	$mimes['svg'] = 'image/svg+xml';
	return $mimes;
}
add_filter('upload_mimes', 'cc_mime_types');

// Disable comment moderation mails
remove_action('comment_post', 'wp_notify_moderator');

// Smush script asynchroon of uitstellen
add_filter( 'script_loader_tag', function( $tag, $handle, $src ) {
  if ( 'smush-lazy-load' === $handle ) {
      return '<script src="' . esc_url( $src ) . '" defer></script>';
  }
  return $tag;
}, 10, 3 );
