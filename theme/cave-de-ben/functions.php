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
