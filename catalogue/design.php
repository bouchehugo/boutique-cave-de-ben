<?php
/**
 * Applique l'identité de La Cave de Ben : thème enfant, logo, icône du site, ménage du contenu par défaut.
 * Avant : le dossier theme/cave-de-ben du dépôt doit être dans wp-content/themes (copie ou lien).
 *   wp eval-file chemin/vers/catalogue/design.php
 */

require_once ABSPATH . 'wp-admin/includes/image.php';

function cave_media_png( $chemin, $titre ) {
	$existant = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_cave_source', 'meta_value' => basename( $chemin ), 'fields' => 'ids' ) );
	if ( $existant ) {
		return (int) $existant[0];
	}
	$envoi = wp_upload_bits( basename( $chemin ), null, file_get_contents( $chemin ) );
	if ( ! empty( $envoi['error'] ) ) {
		WP_CLI::error( $envoi['error'] );
	}
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $titre, 'post_status' => 'inherit' ), $envoi['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $envoi['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $titre );
	update_post_meta( $id, '_cave_source', basename( $chemin ) );
	return (int) $id;
}

$charte = dirname( __DIR__ ) . '/charte/';

if ( ! wp_get_theme( 'cave-de-ben' )->exists() ) {
	WP_CLI::error( 'Le thème cave-de-ben n\'est pas dans wp-content/themes.' );
}
switch_theme( 'cave-de-ben' );
WP_CLI::log( 'Thème « La Cave de Ben » activé.' );

$logo  = cave_media_png( $charte . 'logo.png', 'Logo La Cave de Ben' );
$icone = cave_media_png( $charte . 'icone.png', 'Icône La Cave de Ben' );
update_option( 'site_logo', $logo );
update_option( 'site_icon', $icone );
update_option( 'woocommerce_email_header_image', wp_get_attachment_url( $logo ) );
WP_CLI::log( 'Logo, icône du site et en-tête des e-mails en place.' );

// contenu de démonstration de WordPress
foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
	$p = get_page_by_path( $slug, OBJECT, $type );
	if ( $p ) {
		wp_trash_post( $p->ID );
	}
}
// on retire aussi le commentaire de démo
foreach ( get_comments( array( 'author_email' => 'wapuu@wordpress.example' ) ) as $c ) {
	wp_delete_comment( $c->comment_ID, true );
}

// catégorie par défaut vide : on la renomme pour qu'elle ne fasse pas tache
$defaut = get_term( (int) get_option( 'default_product_cat' ), 'product_cat' );
if ( $defaut && ! is_wp_error( $defaut ) ) {
	wp_update_term( $defaut->term_id, 'product_cat', array( 'name' => 'Divers', 'slug' => 'divers' ) );
}

// une image par catégorie (affichées sur l'accueil)
$images_cat = array( 'vins-rouges' => 'bordeaux-sup.jpg', 'vins-blancs-roses' => 'chablis.jpg', 'bulles-coffrets' => 'coffret.jpg' );
foreach ( $images_cat as $slug => $fichier ) {
	$terme = get_term_by( 'slug', $slug, 'product_cat' );
	$img   = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_cave_source', 'meta_value' => $fichier, 'fields' => 'ids' ) );
	if ( $terme && $img ) {
		update_term_meta( $terme->term_id, 'thumbnail_id', $img[0] );
	}
}
WP_CLI::log( 'Images des catégories en place.' );

// Stripe : formulaire de carte classique (le paiement est confirmé au retour sur le site, sans webhook,
// ce qui marche en local) et paiements express (Amazon Pay, Link) masqués pour garder une page simple
$stripe = get_option( 'woocommerce_stripe_settings', array() );
if ( $stripe ) {
	$stripe['optimized_checkout_element'] = 'no';
	$stripe['express_checkout']           = 'no';
	$stripe['payment_request']            = 'no';
	update_option( 'woocommerce_stripe_settings', $stripe );
	WP_CLI::log( 'Stripe : formulaire de carte classique, sans paiement express.' );
}

WP_CLI::success( 'Identité appliquée.' );
