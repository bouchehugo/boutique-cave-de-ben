<?php
/**
 * Thème La Cave de Ben : on charge juste notre feuille de style en plus de celle du thème parent.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'cave-de-ben',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( 'Version' )
	);
} );

/**
 * Sécurité : la liste des utilisateurs n'est plus visible dans l'API REST pour les visiteurs.
 * Sans ça, /wp-json/wp/v2/users donne les identifiants de connexion à n'importe qui.
 */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );

/**
 * E-mails WooCommerce : titres en serif bordeaux et prix en doré, comme sur le site.
 */
add_filter( 'woocommerce_email_styles', function ( $css ) {
	return $css . '
		h1, h2, h3 { color: #6B1E2E !important; font-family: Georgia, "Times New Roman", serif !important; }
		.amount { color: #B08D57; font-weight: bold; }
		#template_footer, #template_footer p { color: #6E6560 !important; }
	';
} );
